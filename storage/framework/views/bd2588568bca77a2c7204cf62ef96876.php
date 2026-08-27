<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#111315"><meta name="mobile-web-app-capable" content="yes"><title>Entrar | PRUMO</title><link rel="icon" href="<?php echo e(asset('favicon.svg')); ?>"><link rel="manifest" href="<?php echo e(asset('manifest.webmanifest')); ?>"><link rel="stylesheet" href="<?php echo e(asset('css/prumo.css')); ?>?v=<?php echo e(rawurlencode(config('prumo.version'))); ?>"></head>
<body class="auth-body">
<a class="skip-link" href="#login-form">Ir para o formulário</a>
<section class="auth-brand-panel">
    <a class="auth-brand" href="<?php echo e(route('landing')); ?>"><span class="brand-mark large"><i></i></span><span>PRUMO</span></a>
    <h1>Sua barbearia<br><em>sob controle.</em></h1>
    <p>Agenda, clientes, equipe e gestão em uma experiência simples, rápida e feita para o dia a dia.</p>
    <div class="auth-pills"><span>Organização</span><span>Controle</span><span>Crescimento</span></div>
</section>
<section class="auth-form-panel">
    <form class="login-card" id="login-form" method="post" action="<?php echo e(route('login.store')); ?>">
        <?php echo csrf_field(); ?>
        <p class="eyebrow">ACESSO SEGURO</p><h2>Bem-vindo ao PRUMO</h2><p class="muted">Entre para continuar sua operação.</p>
        <?php if(session('status')): ?><div class="inline-success"><?php echo e(session('status')); ?></div><?php endif; ?> <?php if($errors->any()): ?><div class="inline-error"><?php echo e($errors->first()); ?></div><?php endif; ?>
        <label>E-mail<input type="email" name="email" value="<?php echo e(old('email', app()->environment('local') ? 'admin@prumo.local' : '')); ?>" required autofocus autocomplete="username"></label>
        <label>Senha<input type="password" name="password" value="<?php echo e(app()->environment('local') ? 'Prumo@123' : ''); ?>" required autocomplete="current-password"></label>
        <label class="check"><input type="checkbox" name="remember" value="1"><span>Manter conectado</span></label><a class="login-back" href="<?php echo e(route('password.request')); ?>">Esqueci minha senha</a>
        <button class="btn primary full">Entrar no PRUMO</button>
        <?php if(config('prumo.google_login_enabled') && config('services.google.client_id') && config('services.google.client_secret')): ?>
            <div class="auth-divider"><span>ou</span></div>
            <a class="google-auth-btn" href="<?php echo e(route('google.redirect')); ?>" aria-label="Continuar com Google">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M21.6 12.23c0-.71-.06-1.23-.2-1.78H12v3.37h5.52a4.72 4.72 0 0 1-2.05 3.09l-.02.11 2.98 2.31.21.02c1.94-1.79 2.96-4.43 2.96-7.12Z"/><path fill="#34A853" d="M12 22c2.7 0 4.96-.89 6.61-2.42l-3.15-2.44c-.84.57-1.97.97-3.46.97a6.01 6.01 0 0 1-5.68-4.15l-.11.01-3.1 2.4-.04.1A9.99 9.99 0 0 0 12 22Z"/><path fill="#FBBC05" d="M6.32 13.96A6.2 6.2 0 0 1 6 12c0-.68.12-1.34.31-1.96l-.01-.13-3.14-2.44-.1.05A10 10 0 0 0 2 12c0 1.61.38 3.14 1.06 4.48l3.26-2.52Z"/><path fill="#EA4335" d="M12 5.89c1.88 0 3.15.81 3.88 1.49l2.8-2.73C16.96 3.04 14.7 2 12 2a9.99 9.99 0 0 0-8.94 5.52l3.25 2.52A6.03 6.03 0 0 1 12 5.89Z"/></svg>
                <span>Continuar com Google</span>
            </a>
            <?php if(config('prumo.google_self_registration')): ?><small class="google-auth-note">Primeiro acesso? O cadastro da barbearia continua após validar sua conta Google.</small><?php endif; ?>
        <?php elseif(app()->environment('local')): ?>
            <small class="google-auth-note setup">Acesso com Google ainda não foi habilitado pelo administrador do PRUMO.</small>
        <?php endif; ?>
        <a class="login-back" href="<?php echo e(route('landing')); ?>">← Voltar para o site do PRUMO</a>
        <?php if(app()->environment('local')): ?><small class="demo-note">Barbearia: admin@prumo.local · Prumo@123<br>Plataforma: plataforma@prumo.local · Prumo@123</small><?php endif; ?>
    </form>
</section>
<?php echo $__env->make('partials.service-worker', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></body></html>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views/auth/login.blade.php ENDPATH**/ ?>