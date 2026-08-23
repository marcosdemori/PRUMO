<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111315">
    <title>Banco local não conectado | PRUMO</title>
    <link rel="icon" href="<?php echo e(asset('favicon.svg')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('css/prumo.css')); ?>?v=<?php echo e(rawurlencode(config('prumo.version'))); ?>">
</head>
<body class="error-body">
<main class="error-card database-error-card">
    <div class="error-brand"><span class="brand-mark"><i></i></span><strong>PRUMO</strong></div>
    <span class="error-code">BANCO LOCAL</span>
    <h1>O MariaDB ainda não está pronto para o PRUMO</h1>
    <p>O PHP não conseguiu autenticar com a credencial configurada no ambiente local. O servidor foi protegido para não continuar operando com uma conexão inválida.</p>
    <div class="database-error-steps">
        <strong>Para corrigir:</strong>
        <ol>
            <li>Feche as janelas antigas do PRUMO, se houver.</li>
            <li>Execute <code>PRUMO.bat</code>.</li>
            <li>Use <strong>[2] Preparar / atualizar banco</strong> ou <strong>[9] SUBIR TUDO</strong>.</li>
            <li>Quando solicitado, informe uma conta administrativa do MariaDB; o PRUMO criará o usuário dedicado <code>prumo_app</code>.</li>
        </ol>
    </div>
    <p class="muted">A senha administrativa não é gravada no .env. Depois do reparo, somente a credencial dedicada do PRUMO permanece configurada.</p>
</main>
</body>
</html>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\errors\database.blade.php ENDPATH**/ ?>