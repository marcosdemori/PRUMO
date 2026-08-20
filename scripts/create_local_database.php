<?php

$envPath = dirname(__DIR__).'/.env';
if (! is_file($envPath)) {
    fwrite(STDERR, "[ERRO] .env não encontrado.\n");
    exit(1);
}

$values = [];
foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
        continue;
    }
    [$key, $value] = explode('=', $line, 2);
    $values[trim($key)] = trim(trim($value), "\"'");
}

if (($values['APP_ENV'] ?? 'local') !== 'local') {
    echo "[INFO] Criação automática de banco ignorada fora de APP_ENV=local.\n";
    exit(0);
}

$driver = $values['DB_CONNECTION'] ?? 'mysql';
if (! in_array($driver, ['mysql', 'mariadb'], true)) {
    echo "[INFO] Driver {$driver}; criação automática MariaDB ignorada.\n";
    exit(0);
}

$db = $values['DB_DATABASE'] ?? 'prumo';
if (! preg_match('/^[A-Za-z0-9_]+$/', $db)) {
    fwrite(STDERR, "[ERRO] DB_DATABASE contém caracteres não permitidos para criação automática.\n");
    exit(1);
}

$host = $values['DB_HOST'] ?? '127.0.0.1';
$port = (int) ($values['DB_PORT'] ?? 3306);
$user = $values['DB_USERNAME'] ?? 'root';
$pass = $values['DB_PASSWORD'] ?? '';

if (! extension_loaded('pdo_mysql')) {
    fwrite(STDERR, "[ERRO] Extensão pdo_mysql não está habilitada no PHP.\n");
    exit(1);
}

try {
    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "[OK] Banco local `{$db}` disponível.\n";
    exit(0);
} catch (Throwable $e) {
    $message = $e->getMessage();
    fwrite(STDERR, "[AVISO] Não foi possível criar/verificar o banco automaticamente: {$message}\n");

    if (str_contains($message, 'auth_gssapi_client') || str_contains($message, 'authentication method unknown to the client')) {
        fwrite(STDERR, "[INFO] Detectada autenticação GSSAPI/SSPI do MariaDB no Windows.\n");
        fwrite(STDERR, "[INFO] O PRUMO.bat tentará criar um usuário local dedicado compatível com PDO/PHP.\n");
        exit(54);
    }

    fwrite(STDERR, "[INFO] O preflight PDO do PRUMO.bat validará a conexão antes de qualquer migration ou servidor Web.\n");
    exit(2);
}
