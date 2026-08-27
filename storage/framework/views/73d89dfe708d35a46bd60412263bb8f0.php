<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="theme-color" content="#111315">
<title>Agendar | <?php echo e($company->name); ?> · PRUMO</title>
<link rel="icon" href="<?php echo e(asset('favicon.svg')); ?>" type="image/svg+xml"><link rel="stylesheet" href="<?php echo e(asset('css/prumo.css')); ?>?v=<?php echo e(rawurlencode(config('prumo.version'))); ?>">
</head>
<body class="booking-body">
<div class="booking-shell">
<header class="booking-brand"><a href="<?php echo e(route('landing')); ?>" class="brand"><span class="brand-mark"><i></i></span><span>PRUMO</span></a><small>Sua barbearia sob controle.</small></header>
<main class="booking-card">
    <div class="booking-intro"><p class="eyebrow">AGENDAMENTO ONLINE</p><h1><?php echo e($company->name); ?></h1><p><?php echo e($profile?->booking_intro ?: ($profile?->tagline ?: 'Escolha serviço, profissional e um horário livre. Sem ligação e sem espera.')); ?></p><?php if($profile && ($profile->city || $profile->public_phone)): ?><div class="booking-company-meta"><?php if($profile->city): ?><span><?php echo e($profile->city); ?><?php echo e($profile->state ? ' · '.$profile->state : ''); ?></span><?php endif; ?> <?php if($profile->public_phone): ?><span><?php echo e($profile->public_phone); ?></span><?php endif; ?></div><?php endif; ?></div>
    <?php if(session('booking_success')): ?><div class="booking-success"><strong>✓ Tudo certo.</strong><span><?php echo e(session('booking_success')); ?></span><small>A barbearia recebeu seu horário.</small></div><?php endif; ?>
    <?php if($errors->any()): ?><div class="flash error"><strong>Confira os dados:</strong><ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($error); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul></div><?php endif; ?>
    <?php if($googleEnabled && ! $googleClient): ?>
        <a class="google-auth-btn" href="<?php echo e(route('booking.google.redirect', ['company'=>$company->slug])); ?>" aria-label="Continuar com Google">
            <svg viewBox="0 0 24 24" aria-hidden="true" width="18" height="18"><path fill="#4285F4" d="M21.6 12.23c0-.71-.06-1.23-.2-1.78H12v3.37h5.52a4.72 4.72 0 0 1-2.05 3.09l-.02.11 2.98 2.31.21.02c1.94-1.79 2.96-4.43 2.96-7.12Z"/><path fill="#34A853" d="M12 22c2.7 0 4.96-.89 6.61-2.42l-3.15-2.44c-.84.57-1.97.97-3.46.97a6.01 6.01 0 0 1-5.68-4.15l-.11.01-3.1 2.4-.04.1A9.99 9.99 0 0 0 12 22Z"/><path fill="#FBBC05" d="M6.32 13.96A6.2 6.2 0 0 1 6 12c0-.68.12-1.34.31-1.96l-.01-.13-3.14-2.44-.1.05A10 10 0 0 0 2 12c0 1.61.38 3.14 1.06 4.48l3.26-2.52Z"/><path fill="#EA4335" d="M12 5.89c1.88 0 3.15.81 3.88 1.49l2.8-2.73C16.96 3.04 14.7 2 12 2a9.99 9.99 0 0 0-8.94 5.52l3.25 2.52A6.03 6.03 0 0 1 12 5.89Z"/></svg>
            <span>Preencher com Google</span>
        </a>
    <?php elseif($googleClient): ?>
        <div class="booking-google-linked">Conectado como <strong><?php echo e($googleClient['name']); ?></strong> (<?php echo e($googleClient['email']); ?>)</div>
    <?php endif; ?>

    <form method="get" class="booking-picker">
        <label>Serviço<select name="service_id" required onchange="this.form.submit()"><option value="">Escolha</option><?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($service->id); ?>" <?php if($selectedService?->id===$service->id): echo 'selected'; endif; ?>><?php echo e($service->name); ?> · <?php echo e($service->duration_minutes); ?> min · R$ <?php echo e(number_format((float)$service->price,2,',','.')); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
        <label>Profissional<select name="professional_id" required onchange="this.form.submit()"><option value="">Escolha</option><?php $__currentLoopData = $professionals; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $professional): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($professional->id); ?>" <?php if($selectedProfessional?->id===$professional->id): echo 'selected'; endif; ?>><?php echo e($professional->name); ?><?php if($professional->reviews_count): ?> · ★ <?php echo e(number_format((float)$professional->reviews_avg_rating,1,',','.')); ?><?php endif; ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></label>
        <label>Data<input type="date" name="date" min="<?php echo e(now()->toDateString()); ?>" value="<?php echo e($date->toDateString()); ?>" onchange="this.form.submit()"></label>
    </form>

    <?php if($selectedProfessional && $selectedService): ?>
        <div class="booking-slots"><div class="slot-title"><strong>Horários disponíveis</strong><span><?php echo e($date->format('d/m/Y')); ?> · <?php echo e($selectedProfessional->name); ?></span></div>
        <?php if($slots->isEmpty()): ?><div class="empty">Sem horários livres nesta data. Tente outro dia.</div><?php else: ?>
            <div class="slot-grid"><?php $__currentLoopData = $slots; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $slot): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><button type="button" data-slot="<?php echo e($slot->format('Y-m-d\TH:i')); ?>"><?php echo e($slot->format('H:i')); ?></button><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
        <?php endif; ?></div>
    <?php endif; ?>

    <?php if($selectedProfessional && $selectedService && $slots->isNotEmpty()): ?>
    <form method="post" action="<?php echo e(route('booking.store', ['company'=>$company->slug])); ?>" class="booking-client-form" id="booking-client-form"><?php echo csrf_field(); ?>
        <input type="hidden" name="professional_id" value="<?php echo e($selectedProfessional->id); ?>"><input type="hidden" name="service_id" value="<?php echo e($selectedService->id); ?>"><input type="hidden" name="scheduled_at" id="booking-slot" required>
        <div class="selected-slot" id="selected-slot">Selecione um horário acima</div>
        <div class="form-row"><label>Seu nome<input name="name" value="<?php echo e(old('name', $googleClient['name'] ?? '')); ?>" required maxlength="120" autocomplete="name"></label><label>WhatsApp<input name="phone" value="<?php echo e(old('phone')); ?>" required maxlength="30" inputmode="tel" autocomplete="tel"></label></div>
        <label>E-mail <small>(opcional)</small><input type="email" name="email" value="<?php echo e(old('email', $googleClient['email'] ?? '')); ?>" autocomplete="email"></label>
        <label>Observação <small>(opcional)</small><textarea name="notes" rows="2" maxlength="500"><?php echo e(old('notes')); ?></textarea></label>
        <label class="check-row booking-consent"><input type="checkbox" name="marketing_opt_in" value="1"> Quero receber avisos de retorno, aniversário e novidades da barbearia.</label>
        <button class="btn primary full" id="booking-submit" disabled>Confirmar agendamento</button>
    </form>
    <?php endif; ?>
    <?php if($automationSettings->enabled && $automationSettings->waitlist_enabled && $selectedService): ?>
    <section class="booking-waitlist"><div class="slot-title"><strong>Não achou o horário ideal?</strong><span>Entre na lista de espera e avisamos quando surgir uma vaga compatível.</span></div>
    <form method="post" action="<?php echo e(route('booking.waitlist.store',['company'=>$company->slug])); ?>" class="booking-client-form"><?php echo csrf_field(); ?>
        <input type="hidden" name="service_id" value="<?php echo e($selectedService->id); ?>"><input type="hidden" name="professional_id" value="<?php echo e($selectedProfessional?->id); ?>">
        <div class="form-row"><label>Seu nome<input name="name" value="<?php echo e(old('name', $googleClient['name'] ?? '')); ?>" required maxlength="120" autocomplete="name"></label><label>WhatsApp<input name="phone" value="<?php echo e(old('phone')); ?>" required maxlength="30" inputmode="tel" autocomplete="tel"></label></div>
        <label>E-mail <small>(opcional)</small><input type="email" name="email" value="<?php echo e(old('email', $googleClient['email'] ?? '')); ?>" autocomplete="email"></label>
        <div class="form-row"><label>De<input type="date" name="desired_from" min="<?php echo e(now()->toDateString()); ?>" value="<?php echo e($date->toDateString()); ?>" required></label><label>Até<input type="date" name="desired_until" min="<?php echo e($date->toDateString()); ?>" value="<?php echo e($date->copy()->addDays(7)->toDateString()); ?>" required></label></div>
        <label>Melhor período<select name="day_period"><option value="any">Qualquer horário</option><option value="morning">Manhã</option><option value="afternoon">Tarde</option><option value="evening">Noite</option></select></label>
        <label>Observação<textarea name="notes" rows="2" maxlength="500"></textarea></label>
        <label class="check-row booking-consent"><input type="checkbox" name="marketing_opt_in" value="1"> Também quero receber novidades e lembretes de retorno.</label>
        <button class="btn ghost full">Entrar na lista de espera</button>
    </form></section>
    <?php endif; ?>
</main>
<footer class="booking-footer">Tecnologia <a href="<?php echo e(route('landing')); ?>"><strong>PRUMO</strong></a> · Gestão para barbearias</footer>
</div>
<script>
document.querySelectorAll('[data-slot]').forEach(button=>button.addEventListener('click',()=>{document.querySelectorAll('[data-slot]').forEach(b=>b.classList.remove('selected'));button.classList.add('selected');document.getElementById('booking-slot').value=button.dataset.slot;document.getElementById('selected-slot').textContent='Horário selecionado: '+button.textContent;document.getElementById('booking-submit').disabled=false;}));
</script>
</body>
</html>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\booking\show.blade.php ENDPATH**/ ?>