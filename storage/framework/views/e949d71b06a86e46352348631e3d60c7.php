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
    <h1>O banco de dados ainda não está pronto para o PRUMO</h1>
    <p>O PRUMO não conseguiu acessar o banco de dados local com segurança. O sistema interrompeu a inicialização para evitar funcionamento incorreto.</p>
    <div class="database-error-steps">
        <strong>Para corrigir:</strong>
        <ol>
            <li>Feche as janelas antigas do PRUMO, se houver.</li>
            <li>Execute <code>PRUMO.bat</code>.</li>
            <li>Use <strong>[2] Preparar / atualizar banco</strong> ou <strong>[9] SUBIR TUDO</strong>.</li>
            <li>Quando solicitado, informe a senha administrativa do banco; o PRUMO fará a configuração necessária automaticamente.</li>
        </ol>
    </div>
    <p class="muted">A senha administrativa não é armazenada pelo PRUMO. Depois do reparo, o sistema utiliza apenas seu acesso próprio e protegido.</p>
</main>
</body>
</html>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\errors\database.blade.php ENDPATH**/ ?>