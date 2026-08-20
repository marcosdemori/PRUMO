<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$root = dirname(__DIR__);
$autoload = $root.'/vendor/autoload.php';
if (! is_file($autoload)) {
    fwrite(STDERR, "[ERRO] vendor/autoload.php não encontrado. Execute a preparação Web primeiro.\n");
    exit(1);
}

require $autoload;
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$environment = (string) config('app.env', 'local');
$connectionName = (string) config('database.default', 'mysql');
$config = (array) config("database.connections.{$connectionName}", []);

if (! in_array($connectionName, ['mysql', 'mariadb'], true)) {
    echo "[INFO] Driver {$connectionName}; preflight MariaDB ignorado.\n";
    exit(0);
}

if (! extension_loaded('pdo_mysql')) {
    fwrite(STDERR, "[ERRO] Extensão pdo_mysql não está habilitada no PHP.\n");
    exit(3);
}

$url = trim((string) ($config['url'] ?? ''));
$user = (string) ($config['username'] ?? 'root');
$host = (string) ($config['host'] ?? '127.0.0.1');
$port = (string) ($config['port'] ?? '3306');
$database = (string) ($config['database'] ?? 'prumo');

if ($environment === 'local' && $url !== '') {
    fwrite(STDERR, "[AVISO] DB_URL está ativo no ambiente local e pode sobrescrever DB_USERNAME/DB_PASSWORD.\n");
    fwrite(STDERR, "[INFO] O reparo do PRUMO limpará DB_URL e manterá as credenciais locais em DB_* individuais.\n");
    exit(57);
}

if ($environment === 'local' && strtolower($user) === 'root') {
    fwrite(STDERR, "[AVISO] O Laravel ainda está configurado com DB_USERNAME=root.\n");
    fwrite(STDERR, "[INFO] O PRUMO criará/validará o usuário dedicado prumo_app antes de iniciar a Web.\n");
    exit(55);
}

try {
    DB::purge($connectionName);
    $row = DB::connection($connectionName)->selectOne('SELECT CURRENT_USER() AS authenticated_account, DATABASE() AS selected_database');
    $currentUser = (string) ($row->authenticated_account ?? $user);
    $currentDatabase = (string) ($row->selected_database ?? $database);

    echo "[OK] Laravel/PDO conectado ao MariaDB como {$currentUser}, banco {$currentDatabase} ({$host}:{$port}).\n";

    if ($environment === 'local' && strtolower($user) === 'prumo_app' && ! str_starts_with(strtolower($currentUser), 'prumo_app@')) {
        fwrite(STDERR, "[ERRO] O Laravel está configurado como prumo_app, mas o MariaDB autenticou {$currentUser}.\n");
        exit(4);
    }

    exit(0);
} catch (Throwable $e) {
    $message = $e->getMessage();
    fwrite(STDERR, "[ERRO] Falha no preflight Laravel/PDO do banco: {$message}\n");

    if (str_contains($message, 'auth_gssapi_client') || str_contains($message, 'authentication method unknown to the client')) {
        exit(54);
    }

    if (str_contains($message, 'Access denied for user')) {
        exit(56);
    }

    exit(2);
}
