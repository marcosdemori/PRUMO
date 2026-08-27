<?php $__env->startSection('title','Implantação | PRUMO'); ?>
<?php $__env->startSection('page-title','Implantação'); ?>
<?php $__env->startSection('top-actions'); ?><a href="<?php echo e(route('booking.show',auth()->user()->company->slug)); ?>" target="_blank" rel="noopener" class="btn ghost">Ver agendamento público</a><?php $__env->stopSection(); ?>
<?php $__env->startSection('content'); ?>
<section class="onboarding-hero <?php echo e($state['completed'] ? 'complete' : ''); ?>">
    <div><p class="eyebrow">PRUMO</p><h2><?php echo e($state['completed'] ? 'Barbearia pronta para operar.' : 'Coloque sua operação no prumo.'); ?></h2><p><?php echo e($state['completed'] ? 'A implantação foi concluída. Você pode revisar os dados a qualquer momento.' : 'Finalize os pontos abaixo antes de considerar a implantação comercial concluída.'); ?></p></div>
    <div class="onboarding-progress"><strong><?php echo e($state['percent']); ?>%</strong><span><?php echo e($state['done']); ?>/<?php echo e($state['total']); ?> etapas</span><i><b style="width:<?php echo e($state['percent']); ?>%"></b></i></div>
</section>
<div class="onboarding-layout">
<section class="panel"><div class="panel-head"><div><p class="eyebrow">LISTA DE VERIFICAÇÃO</p><h2>Preparação da barbearia</h2></div></div>
    <div class="commercial-checklist">
    <?php $__currentLoopData = $state['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key=>$item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="<?php echo e($item['done'] ? 'done' : ''); ?>"><span><?php echo e($item['done'] ? '✓' : $loop->iteration); ?></span><div><strong><?php echo e($item['label']); ?></strong><small><?php echo e($item['description']); ?></small></div>
        <?php if(!$item['done']): ?>
            <?php if($key==='branch'): ?><a href="<?php echo e(route('settings.index')); ?>">Configurar</a><?php elseif($key==='professional'): ?><a href="<?php echo e(route('professionals.index')); ?>">Cadastrar</a><?php elseif($key==='service'): ?><a href="<?php echo e(route('services.index')); ?>">Cadastrar</a><?php elseif($key==='schedule'): ?><a href="<?php echo e(route('appointments.index')); ?>">Definir</a><?php endif; ?>
        <?php endif; ?></div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <?php if(!$state['completed']): ?><form method="post" action="<?php echo e(route('onboarding.complete')); ?>" class="onboarding-complete-form"><?php echo csrf_field(); ?><button class="btn primary full" <?php if(!$state['ready']): echo 'disabled'; endif; ?>>Concluir implantação</button><?php if(!$state['ready']): ?><small>O botão será liberado quando todas as etapas estiverem concluídas.</small><?php endif; ?></form><?php endif; ?>
</section>
<section class="panel form-panel"><div class="panel-head"><div><p class="eyebrow">PERFIL PÚBLICO</p><h2>Como o cliente encontra você</h2></div></div>
<form class="stack-form" method="post" action="<?php echo e(route('onboarding.profile.update')); ?>"><?php echo csrf_field(); ?> <?php echo method_field('put'); ?>
    <label>Telefone público<input name="public_phone" value="<?php echo e(old('public_phone',$state['profile']->public_phone)); ?>" required maxlength="30" inputmode="tel"></label>
    <label>WhatsApp<input name="public_whatsapp" value="<?php echo e(old('public_whatsapp',$state['profile']->public_whatsapp)); ?>" maxlength="30" inputmode="tel"></label>
    <label>E-mail público<input type="email" name="public_email" value="<?php echo e(old('public_email',$state['profile']->public_email)); ?>" maxlength="150"></label>
    <div class="form-row"><label>Cidade<input name="city" value="<?php echo e(old('city',$state['profile']->city)); ?>" required maxlength="100"></label><label>UF<input name="state" value="<?php echo e(old('state',$state['profile']->state)); ?>" required maxlength="2" minlength="2" autocapitalize="characters"></label></div>
    <label>Frase curta<input name="tagline" value="<?php echo e(old('tagline',$state['profile']->tagline)); ?>" maxlength="160" placeholder="Ex.: Corte, barba e cuidado no seu estilo."></label>
    <label>Texto do agendamento<textarea name="booking_intro" rows="4" maxlength="600" placeholder="Explique em poucas linhas como funciona o atendimento."><?php echo e(old('booking_intro',$state['profile']->booking_intro)); ?></textarea></label>
    <label class="check"><input type="checkbox" name="booking_enabled" value="1" <?php if($state['profile']->booking_enabled): echo 'checked'; endif; ?>><span>Agendamento online ativo</span></label>
    <button class="btn primary">Salvar perfil</button>
</form>
</section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\onboarding\index.blade.php ENDPATH**/ ?>