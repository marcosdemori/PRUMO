<?php

namespace App\Services;

use RuntimeException;

class BackupService
{
    public function create(int $keep = 14): array
    {
        $connection = config('database.default');
        $db = config("database.connections.{$connection}");
        if (! in_array($db['driver'] ?? null, ['mysql','mariadb'], true)) throw new RuntimeException('Cópia de segurança automática disponível apenas para MySQL/MariaDB.');
        $dir = storage_path('app/private/backups');
        if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) throw new RuntimeException('Não foi possível criar a pasta privada de cópias de segurança.');
        $stamp = now()->format('Ymd_His');
        $sql = "{$dir}/prumo_{$stamp}.sql";
        $manifest = "{$dir}/prumo_{$stamp}.json";
        $command = ['mysqldump','--single-transaction','--quick','--routines','--triggers','--default-character-set=utf8mb4',
            '--host='.(string)$db['host'],'--port='.(string)$db['port'],'--user='.(string)$db['username'],(string)$db['database']];
        $descriptor = [0=>['pipe','r'],1=>['file',$sql,'wb'],2=>['pipe','w']];
        $previousPassword = getenv('MYSQL_PWD');
        putenv('MYSQL_PWD='.(string)($db['password'] ?? ''));
        $process = function_exists('proc_open') ? @proc_open($command, $descriptor, $pipes, base_path()) : false;
        if ($previousPassword === false) putenv('MYSQL_PWD'); else putenv('MYSQL_PWD='.$previousPassword);

        if (is_resource($process)) {
            fclose($pipes[0]); $error = stream_get_contents($pipes[2]); fclose($pipes[2]);
            $code = proc_close($process);
            if ($code !== 0 || ! is_file($sql) || filesize($sql) === 0) {
                @unlink($sql);
                $this->createWithPdo($sql, $db);
            }
        } else {
            $this->createWithPdo($sql, $db);
        }
        $data = ['created_at'=>now()->toIso8601String(),'version'=>config('prumo.version'),'database'=>$db['database'],'file'=>basename($sql),'bytes'=>filesize($sql),'sha256'=>hash_file('sha256',$sql)];
        file_put_contents($manifest, json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
        $this->prune(max(1,$keep));
        return $data + ['path'=>$sql,'manifest'=>$manifest];
    }


    private function createWithPdo(string $file, array $db): void
    {
        try {
            $pdo = new \PDO(
                'mysql:host='.$db['host'].';port='.$db['port'].';dbname='.$db['database'].';charset=utf8mb4',
                $db['username'],
                $db['password'],
                [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
            );

            $handle = fopen($file, 'wb');
            if (! $handle) {
                throw new RuntimeException('Não foi possível criar o arquivo de cópia de segurança.');
            }

            fwrite($handle, "-- PRUMO cópia de segurança PDO ".now()->toIso8601String()."\\n\\n");
            $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

            foreach ($tables as $table) {
                $quoted = '`'.str_replace('`', '``', $table).'`';
                $create = $pdo->query("SHOW CREATE TABLE {$quoted}")->fetch(\PDO::FETCH_ASSOC);
                fwrite($handle, "DROP TABLE IF EXISTS {$quoted};\\n".$create['Create Table'].";\\n");

                $rows = $pdo->query("SELECT * FROM {$quoted}");
                while ($row = $rows->fetch(\PDO::FETCH_ASSOC)) {
                    $values = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row));
                    fwrite($handle, "INSERT INTO {$quoted} VALUES (".implode(',', $values).");\\n");
                }
            }

            fclose($handle);
        } catch (\Throwable $e) {
            @unlink($file);
            throw new RuntimeException('Falha na cópia de segurança compatível com hospedagem: '.$e->getMessage());
        }
    }

    public function restore(string $file): void
    {
        $path = realpath($file) ?: realpath(storage_path('app/private/backups/'.basename($file)));
        $backupDir = realpath(storage_path('app/private/backups'));
        if (! $path || ! $backupDir || ! str_starts_with($path, $backupDir.DIRECTORY_SEPARATOR) || ! str_ends_with(strtolower($path), '.sql')) throw new RuntimeException('Arquivo de cópia de segurança inválido ou fora da pasta privada do PRUMO.');
        $connection = config('database.default'); $db = config("database.connections.{$connection}");
        if (! in_array($db['driver'] ?? null, ['mysql','mariadb'], true)) throw new RuntimeException('Restauração automática disponível apenas para MySQL/MariaDB.');
        $command = ['mysql','--host='.(string)$db['host'],'--port='.(string)$db['port'],'--user='.(string)$db['username'],(string)$db['database']];
        $descriptor = [0=>['file',$path,'rb'],1=>['pipe','w'],2=>['pipe','w']];
        $previousPassword = getenv('MYSQL_PWD'); putenv('MYSQL_PWD='.(string)($db['password']??''));
        $process = @proc_open($command,$descriptor,$pipes,base_path());
        if ($previousPassword === false) putenv('MYSQL_PWD'); else putenv('MYSQL_PWD='.$previousPassword);
        if (! is_resource($process)) throw new RuntimeException('Cliente mysql não encontrado no PATH.');
        stream_get_contents($pipes[1]); fclose($pipes[1]); $error=stream_get_contents($pipes[2]); fclose($pipes[2]);
        $code=proc_close($process); if ($code!==0) throw new RuntimeException('Falha ao restaurar: '.trim($error));
    }

    public function latest(): ?array
    {
        $files = glob(storage_path('app/private/backups/prumo_*.json')) ?: [];
        rsort($files); if (! $files) return null;
        $data = json_decode((string)file_get_contents($files[0]), true); return is_array($data) ? $data : null;
    }

    private function prune(int $keep): void
    {
        $manifests = glob(storage_path('app/private/backups/prumo_*.json')) ?: []; rsort($manifests);
        foreach (array_slice($manifests,$keep) as $manifest) {
            $data=json_decode((string)file_get_contents($manifest),true); if (is_array($data)&&isset($data['file'])) @unlink(dirname($manifest).'/'.$data['file']); @unlink($manifest);
        }
    }
}
