<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="theme-color" content="#111315"><meta name="description" content="PRUMO: agenda, clientes, comandas, financeiro, relacionamento e mensagens automáticas para barbearias.">
    <title>PRUMO | Sua barbearia sob controle.</title>
    <link rel="icon" href="<?php echo e(asset('favicon.svg')); ?>" type="image/svg+xml"><link rel="manifest" href="<?php echo e(asset('manifest.webmanifest')); ?>"><link rel="stylesheet" href="<?php echo e(asset('css/prumo.css')); ?>?v=<?php echo e(rawurlencode(config('prumo.version'))); ?>">
</head>
<body class="landing-body">
<a class="skip-link" href="#conteudo">Ir para o conteúdo</a>
<header class="landing-header">
    <a href="<?php echo e(route('landing')); ?>" class="landing-logo" aria-label="PRUMO - início"><span class="brand-mark"><i></i></span><strong>PRUMO</strong></a>
    <nav aria-label="Navegação principal"><a href="#produto">Produto</a><a href="#como-funciona">Como funciona</a><a href="#planos">Planos</a><a href="<?php echo e(route('login')); ?>" class="btn ghost">Entrar</a></nav>
</header>
<main id="conteudo">
<section class="landing-hero">
    <div class="landing-hero-copy">
        <span class="landing-kicker">GESTÃO PARA BARBEARIAS</span>
        <h1>Mais organização.<br><em>Mais tempo para atender.</em></h1>
        <p>O PRUMO conecta agenda, clientes, comandas, caixa, financeiro e relacionamento em um único fluxo — sem transformar a rotina da barbearia em um sistema complicado.</p>
        <div class="landing-actions"><a href="#planos" class="btn primary">Conhecer planos</a><a href="#produto" class="btn landing-secondary">Ver o produto</a></div>
        <div class="landing-trust"><span>Agenda online</span><span>Caixa e comissões</span><span>Relacionamento e fidelização</span><span>Web e Android</span></div>
    </div>
    <div class="landing-product" aria-label="Prévia do painel PRUMO">
        <div class="landing-window"><div class="landing-window-top"><span></span><span></span><span></span><strong>PRUMO</strong></div>
            <div class="landing-dashboard-preview"><aside><b>Visão geral</b><span>Agenda</span><span>Clientes</span><span>Comandas</span><span>Financeiro</span></aside><section><small>HOJE</small><h2>Operação no prumo.</h2><div class="preview-kpis"><div><span>Faturamento</span><strong>R$ 2.840</strong></div><div><span>Agenda</span><strong>24</strong></div><div><span>Ocupação</span><strong>86%</strong></div></div><div class="preview-agenda"><b>Próximos horários</b><p><time>14:30</time><span>Marcos · Corte + barba</span></p><p><time>15:30</time><span>João · Corte</span></p><p><time>16:00</time><span>Horário livre</span></p></div></section></div>
        </div>
    </div>
</section>
<section class="landing-section" id="produto">
    <div class="landing-section-head"><span>UM FLUXO SÓ</span><h2>Da agenda ao resultado financeiro.</h2><p>O atendimento não termina quando o barbeiro conclui o corte. O PRUMO conecta cada etapa para reduzir retrabalho e manter os números coerentes.</p></div>
    <div class="landing-feature-grid">
        <article><span>01</span><h3>Agenda inteligente</h3><p>Grade por profissional, horários, bloqueios, encaixes, confirmação, lista de espera e agendamento público.</p></article>
        <article><span>02</span><h3>Atendimento e comanda</h3><p>Registro de chegada, serviços, produtos, pagamento dividido, estoque e comissão dentro do mesmo fechamento.</p></article>
        <article><span>03</span><h3>Caixa e financeiro</h3><p>Abertura e fechamento, contas, sangria, suprimento, repasses e visão mensal da operação.</p></article>
        <article><span>04</span><h3>Relacionamento que usa o histórico</h3><p>Retorno previsto, gasto médio, preferências, fotos privadas, aniversários e clientes para recuperar.</p></article>
        <article><span>05</span><h3>Recorrência</h3><p>Pacotes, clube, fidelidade, cupons e indicação integrados à comanda e ao financeiro.</p></article>
        <article><span>06</span><h3>Automação controlada</h3><p>Lembretes, confirmação e relacionamento com fila auditável e integração de WhatsApp desacoplada do fornecedor.</p></article>
    </div>
</section>
<section class="landing-dark" id="como-funciona"><div class="landing-dark-copy"><span>NO DIA A DIA</span><h2>Computador para gerir.<br>Aplicativo para operar.</h2><p>O proprietário acompanha a operação completa; recepção e barbeiros enxergam apenas o que precisam. A experiência responsiva mantém agenda, clientes e comandas acessíveis durante o atendimento.</p></div><ol class="landing-steps"><li><b>1</b><div><strong>Cliente agenda</strong><span>Site público, confirmação e espera.</span></div></li><li><b>2</b><div><strong>Equipe atende</strong><span>Chegada, comanda e histórico.</span></div></li><li><b>3</b><div><strong>PRUMO fecha</strong><span>Pagamento, estoque, comissão e caixa.</span></div></li><li><b>4</b><div><strong>Relacionamento traz de volta</strong><span>Retorno, fidelidade e automação.</span></div></li></ol></section>
<section class="landing-section" id="planos"><div class="landing-section-head"><span>PLANOS</span><h2>Comece no tamanho da sua operação.</h2><p>Os limites podem ser administrados pela plataforma e evoluem com a barbearia.</p></div>
    <div class="landing-plan-grid">
        <?php $__empty_1 = true; $__currentLoopData = $plans; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $plan): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <article class="landing-plan <?php echo e($loop->index===1 ? 'featured' : ''); ?>"><?php if($loop->index===1): ?><div class="plan-ribbon">Mais completo</div><?php endif; ?><div><span><?php echo e(strtoupper($plan->name)); ?></span><h3>R$ <?php echo e(number_format((float)$plan->monthly_price,2,',','.')); ?><small>/mês</small></h3><p><?php echo e($plan->description); ?></p></div><ul><li><?php echo e($plan->max_branches ?? 'Ilimitadas'); ?> unidade(s)</li><li><?php echo e($plan->max_professionals ?? 'Ilimitados'); ?> profissionais</li><li><?php echo e($plan->max_users ?? 'Ilimitados'); ?> acessos</li><li><?php echo e($plan->max_monthly_appointments ?? 'Ilimitados'); ?> agendamentos/mês</li></ul><a href="<?php echo e(route('login')); ?>" class="btn <?php echo e($loop->index===1 ? 'primary' : 'landing-secondary'); ?> full">Já sou cliente</a></article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <article class="landing-plan landing-plan-empty"><h3>Planos configuráveis</h3><p>A administração do PRUMO pode definir limites e condições por operação.</p></article>
        <?php endif; ?>
    </div>
</section>
<section class="landing-cta"><div><span>PRUMO</span><h2>Sua barbearia sob controle.</h2><p>Uma base única para agenda, operação, relacionamento e gestão.</p></div><a href="<?php echo e(route('login')); ?>" class="btn primary">Entrar no PRUMO</a></section>
</main>
<footer class="landing-footer"><div class="landing-logo"><span class="brand-mark"><i></i></span><strong>PRUMO</strong></div><p>Gestão para barbearias · <?php echo e(config('prumo.production_url')); ?></p><small>© <?php echo e(now()->year); ?> PRUMO. Plataforma PRUMO.</small></footer>
<?php echo $__env->make('partials.service-worker', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body></html>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views/landing/index.blade.php ENDPATH**/ ?>