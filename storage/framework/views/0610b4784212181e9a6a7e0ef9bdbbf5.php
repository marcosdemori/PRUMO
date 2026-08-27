<?php $__env->startSection('title', 'Financeiro | PRUMO'); ?>
<?php $__env->startSection('page-title', 'Financeiro'); ?>

<?php $__env->startSection('top-actions'); ?>
<div class="finance-top-actions">
    <?php if(in_array(auth()->user()->role, ['owner', 'admin'], true)): ?>
        <a class="btn ghost" href="<?php echo e(route('finance.commissions')); ?>">Comissões</a>
    <?php endif; ?>
    <a class="btn ghost" href="<?php echo e(route('finance.report')); ?>">Relatório</a>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<?php
    $methodLabels = [
        'cash' => 'Dinheiro',
        'pix' => 'PIX',
        'debit_card' => 'Débito',
        'credit_card' => 'Crédito',
        'bank_transfer' => 'Transferência',
        'other' => 'Outro',
    ];
?>

<div class="stats-grid finance-stats">
    <article class="stat-card">
        <span>Recebido hoje</span>
        <strong>R$ <?php echo e(number_format((float) $todayPayments->sum(), 2, ',', '.')); ?></strong>
        <small><?php echo e($todayPayments->count()); ?> forma(s) de pagamento</small>
    </article>
    <article class="stat-card">
        <span>Contas a pagar</span>
        <strong>R$ <?php echo e(number_format($pendingPayables, 2, ',', '.')); ?></strong>
        <small><?php echo e($overdueCount); ?> conta(s) vencida(s)</small>
    </article>
    <article class="stat-card">
        <span>Contas a receber</span>
        <strong>R$ <?php echo e(number_format($pendingReceivables, 2, ',', '.')); ?></strong>
        <small>títulos ainda pendentes</small>
    </article>
    <article class="stat-card">
        <span>Comissões pendentes</span>
        <strong>R$ <?php echo e(number_format($pendingCommissions, 2, ',', '.')); ?></strong>
        <small>
            <?php if(in_array(auth()->user()->role, ['owner', 'admin'], true)): ?>
                <a class="table-link" href="<?php echo e(route('finance.commissions')); ?>">ver repasses →</a>
            <?php else: ?>
                controle da equipe
            <?php endif; ?>
        </small>
    </article>
</div>

<div class="finance-grid">
    <section class="panel cash-register-panel">
        <div class="panel-head">
            <div>
                <p class="eyebrow">CAIXA</p>
                <h2><?php echo e($currentRegister ? 'Caixa aberto' : 'Caixa fechado'); ?></h2>
            </div>
            <?php if($currentRegister): ?>
                <span class="badge cash-open">aberto <?php echo e($currentRegister->opened_at->format('H:i')); ?></span>
            <?php else: ?>
                <span class="badge">sem sessão</span>
            <?php endif; ?>
        </div>

        <?php if($currentRegister): ?>
            <div class="cash-hero">
                <div>
                    <span>Dinheiro esperado</span>
                    <strong>R$ <?php echo e(number_format($expectedCash, 2, ',', '.')); ?></strong>
                    <small>saldo físico calculado pela sessão</small>
                </div>
                <div>
                    <span>Saldo inicial</span>
                    <strong>R$ <?php echo e(number_format((float) $currentRegister->opening_balance, 2, ',', '.')); ?></strong>
                    <small>aberto por <?php echo e($currentRegister->openedBy?->name ?? 'usuário'); ?></small>
                </div>
            </div>

            <div class="cash-actions-grid">
                <form class="stack-form mini-finance-form" method="post" action="<?php echo e(route('finance.cash.movement')); ?>">
                    <?php echo csrf_field(); ?>
                    <strong>Movimentar dinheiro</strong>
                    <div class="form-row">
                        <label>Tipo
                            <select name="type" required>
                                <option value="supply">Suprimento</option>
                                <option value="withdrawal">Sangria / retirada</option>
                                <option value="expense">Despesa imediata</option>
                            </select>
                        </label>
                        <label>Valor<input type="number" name="amount" min="0.01" step="0.01" required></label>
                    </div>
                    <label>Descrição<input name="description" maxlength="180" required placeholder="Ex.: troco adicional, material de limpeza"></label>
                    <button class="btn ghost" type="submit">Registrar movimentação</button>
                </form>

                <form class="stack-form mini-finance-form close-cash-form" method="post" action="<?php echo e(route('finance.cash.close', $currentRegister)); ?>">
                    <?php echo csrf_field(); ?>
                    <strong>Fechar caixa</strong>
                    <label>Dinheiro contado<input type="number" name="counted_cash_balance" min="0" step="0.01" value="<?php echo e(number_format($expectedCash, 2, '.', '')); ?>" required></label>
                    <label>Observação<textarea name="notes" rows="2" maxlength="1000" placeholder="Opcional"></textarea></label>
                    <button class="btn primary" type="submit">Conferir e fechar</button>
                </form>
            </div>

            <div class="cash-movement-list">
                <strong>Últimas movimentações do caixa</strong>
                <?php $__empty_1 = true; $__currentLoopData = $currentRegister->movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div>
                        <span class="movement-sign <?php echo e($movement->direction === 'in' ? 'positive' : 'negative'); ?>"><?php echo e($movement->direction === 'in' ? '+' : '-'); ?></span>
                        <div>
                            <strong><?php echo e($movement->description); ?></strong>
                            <small><?php echo e($movement->created_at->format('H:i')); ?> · <?php echo e(\App\Support\UiLabel::type($movement->type)); ?></small>
                        </div>
                        <b>R$ <?php echo e(number_format((float) $movement->amount, 2, ',', '.')); ?></b>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="empty">Nenhuma movimentação.</div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="cash-closed-state">
                <span class="cash-lock">$</span>
                <div>
                    <strong>Abra o caixa antes do primeiro atendimento.</strong>
                    <p>Toda comanda finalizada é vinculada a uma sessão de caixa. Dinheiro altera o saldo físico; PIX e cartões ficam na conferência da sessão.</p>
                </div>
            </div>
            <form class="stack-form cash-open-form" method="post" action="<?php echo e(route('finance.cash.open')); ?>">
                <?php echo csrf_field(); ?>
                <div class="form-row">
                    <label>Saldo inicial em dinheiro<input type="number" name="opening_balance" min="0" step="0.01" value="0.00" required></label>
                    <label>Observação<input name="notes" maxlength="1000" placeholder="Opcional"></label>
                </div>
                <button class="btn primary" type="submit">Abrir caixa</button>
            </form>
        <?php endif; ?>
    </section>

    <aside class="panel finance-summary-panel">
        <div class="panel-head">
            <div><p class="eyebrow">HOJE</p><h2>Por forma de pagamento</h2></div>
        </div>
        <div class="payment-method-summary">
            <?php $__currentLoopData = ['cash', 'pix', 'debit_card', 'credit_card', 'bank_transfer', 'other']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $method): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div>
                    <span><?php echo e($methodLabels[$method]); ?></span>
                    <strong>R$ <?php echo e(number_format((float) ($todayPayments[$method] ?? 0), 2, ',', '.')); ?></strong>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <div class="finance-month-box">
            <span>Mês atual</span>
            <div><small>Receitas</small><strong>R$ <?php echo e(number_format($monthRevenue, 2, ',', '.')); ?></strong></div>
            <div><small>Despesas pagas</small><strong>R$ <?php echo e(number_format($monthExpenses, 2, ',', '.')); ?></strong></div>
            <div><small>Comissões pagas</small><strong>R$ <?php echo e(number_format($monthCommissionPaid, 2, ',', '.')); ?></strong></div>
        </div>
    </aside>
</div>

<div class="finance-entries-layout">
    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">CONTAS</p><h2>Próximos vencimentos</h2></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Tipo</th><th>Descrição</th><th>Vencimento</th><th>Valor</th><th>Situação</th><th>Ações</th></tr></thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $entries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $entry): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="<?php echo e($entry->status === 'pending' && $entry->due_date->isPast() ? 'overdue-row' : ''); ?>">
                        <td><span class="badge <?php echo e($entry->type === 'receivable' ? 'entry-receivable' : 'entry-payable'); ?>"><?php echo e($entry->type === 'receivable' ? 'Receber' : 'Pagar'); ?></span></td>
                        <td><strong><?php echo e($entry->description); ?></strong><small class="table-subtext"><?php echo e($entry->category ?: 'Sem categoria'); ?></small></td>
                        <td><?php echo e($entry->due_date->format('d/m/Y')); ?></td>
                        <td>R$ <?php echo e(number_format((float) $entry->amount, 2, ',', '.')); ?></td>
                        <td><span class="badge"><?php echo e(['pending' => 'Pendente', 'paid' => 'Pago', 'cancelled' => 'Cancelado'][$entry->status]); ?></span></td>
                        <td>
                            <?php if($entry->status === 'pending'): ?>
                                <div class="finance-row-actions">
                                    <form method="post" action="<?php echo e(route('finance.entries.settle', $entry)); ?>">
                                        <?php echo csrf_field(); ?>
                                        <select name="payment_method" aria-label="Forma de pagamento">
                                            <option value="pix">PIX</option>
                                            <option value="cash">Dinheiro</option>
                                            <option value="debit_card">Débito</option>
                                            <option value="credit_card">Crédito</option>
                                            <option value="bank_transfer">Transferência</option>
                                            <option value="other">Outro</option>
                                        </select>
                                        <button class="mini-action primary">Baixar</button>
                                    </form>
                                    <?php if(in_array(auth()->user()->role, ['owner', 'admin'], true)): ?>
                                        <form method="post" action="<?php echo e(route('finance.entries.cancel', $entry)); ?>">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('PATCH'); ?>
                                            <button class="mini-action">Cancelar</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <small><?php echo e($entry->paid_at?->format('d/m H:i') ?? '—'); ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6"><div class="empty">Nenhuma conta cadastrada.</div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <aside class="panel">
        <div class="panel-head"><div><p class="eyebrow">NOVO LANÇAMENTO</p><h2>Conta a pagar/receber</h2></div></div>
        <form class="stack-form" method="post" action="<?php echo e(route('finance.entries.store')); ?>">
            <?php echo csrf_field(); ?>
            <div class="form-row">
                <label>Tipo
                    <select name="type" required>
                        <option value="payable">Conta a pagar</option>
                        <option value="receivable">Conta a receber</option>
                    </select>
                </label>
                <label>Categoria<input name="category" maxlength="80" placeholder="Aluguel, fornecedor..."></label>
            </div>
            <label>Descrição<input name="description" maxlength="180" required></label>
            <div class="form-row">
                <label>Valor<input type="number" name="amount" min="0.01" step="0.01" required></label>
                <label>Vencimento<input type="date" name="due_date" value="<?php echo e(now()->toDateString()); ?>" required></label>
            </div>
            <label>Observações<textarea name="notes" rows="3" maxlength="1000"></textarea></label>
            <button class="btn primary" type="submit">Cadastrar lançamento</button>
        </form>
    </aside>
</div>

<section class="panel register-history-panel">
    <div class="panel-head"><div><p class="eyebrow">HISTÓRICO</p><h2>Últimos caixas</h2></div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Abertura</th><th>Fechamento</th><th>Inicial</th><th>Esperado</th><th>Contado</th><th>Diferença</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $registerHistory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $register): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><?php echo e($register->opened_at->format('d/m/Y H:i')); ?></td>
                    <td><?php echo e($register->closed_at?->format('d/m/Y H:i') ?? 'Em aberto'); ?></td>
                    <td>R$ <?php echo e(number_format((float) $register->opening_balance, 2, ',', '.')); ?></td>
                    <td><?php echo e($register->expected_cash_balance !== null ? 'R$ '.number_format((float) $register->expected_cash_balance, 2, ',', '.') : '—'); ?></td>
                    <td><?php echo e($register->counted_cash_balance !== null ? 'R$ '.number_format((float) $register->counted_cash_balance, 2, ',', '.') : '—'); ?></td>
                    <td class="<?php echo e((float) $register->difference_amount < 0 ? 'text-negative' : ((float) $register->difference_amount > 0 ? 'text-positive' : '')); ?>">
                        <?php echo e($register->difference_amount !== null ? 'R$ '.number_format((float) $register->difference_amount, 2, ',', '.') : '—'); ?>

                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="6"><div class="empty">Nenhum caixa fechado ainda.</div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views/finance/index.blade.php ENDPATH**/ ?>