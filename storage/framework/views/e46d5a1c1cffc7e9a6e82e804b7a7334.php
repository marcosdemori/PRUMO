<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="theme-color" content="#111315"><title>Criar conta com Google | PRUMO</title><link rel="icon" href="<?php echo e(asset('favicon.svg')); ?>"><link rel="stylesheet" href="<?php echo e(asset('css/prumo.css')); ?>?v=<?php echo e(rawurlencode(config('prumo.version'))); ?>"></head>
<body class="auth-body">
<a class="skip-link" href="#google-register-form">Ir para o formulário</a>
<section class="auth-brand-panel">
    <a class="auth-brand" href="<?php echo e(route('landing')); ?>"><span class="brand-mark large"><i></i></span><span>PRUMO</span></a>
    <h1>Comece sua operação<br><em>no prumo.</em></h1>
    <p>Seu acesso Google já foi validado. Falta apenas identificar sua barbearia para abrir o período de avaliação e iniciar a implantação.</p>
    <div class="auth-pills"><span>Conta verificada</span><span>Período de teste inicial</span><span>Implantação guiada</span></div>
</section>
<section class="auth-form-panel">
    <form class="login-card google-register-card" id="google-register-form" method="post" action="<?php echo e(route('google.register.store')); ?>">
        <?php echo csrf_field(); ?>
        <p class="eyebrow">CADASTRO COM GOOGLE</p><h2>Crie sua conta PRUMO</h2>
        <div class="google-account-preview">
            <?php if($profile['avatar']): ?><img src="<?php echo e($profile['avatar']); ?>" alt="" referrerpolicy="no-referrer"><?php else: ?><span><?php echo e(mb_strtoupper(mb_substr($profile['name'],0,1))); ?></span><?php endif; ?>
            <div><strong><?php echo e($profile['name']); ?></strong><small><?php echo e($profile['email']); ?></small></div>
        </div>
        <?php if($errors->any()): ?><div class="inline-error"><?php echo e($errors->first()); ?></div><?php endif; ?>
        <label>Seu nome<input name="name" value="<?php echo e(old('name',$profile['name'])); ?>" maxlength="120" required autofocus></label>
        <label>Nome da barbearia<input name="company_name" value="<?php echo e(old('company_name')); ?>" maxlength="140" placeholder="Ex.: Barbearia Central" required></label>
        <label class="check google-terms"><input type="checkbox" name="terms" value="1" <?php if(old('terms')): echo 'checked'; endif; ?> required><span>Quero criar uma conta PRUMO usando este e-mail Google.</span></label>
        <button class="btn primary full">Criar conta e iniciar implantação</button>
        <a class="login-back" href="<?php echo e(route('login')); ?>">← Voltar para o acesso</a>
        <small class="demo-note">O PRUMO não armazena sua senha Google nem a chave de acesso.</small>
    </form>
</section>
<?php echo $__env->make('partials.service-worker', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body></html>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\auth\google-register.blade.php ENDPATH**/ ?>