@extends('layouts.app')

@section('title', 'Financeiro | PRUMO')
@section('page-title', 'Financeiro')

@section('top-actions')
<div class="finance-top-actions">
    @if(in_array(auth()->user()->role, ['owner', 'admin'], true))
        <a class="btn ghost" href="{{ route('finance.commissions') }}">Comissões</a>
    @endif
    <a class="btn ghost" href="{{ route('finance.report') }}">Relatório</a>
</div>
@endsection

@section('content')
@php
    $methodLabels = [
        'cash' => 'Dinheiro',
        'pix' => 'PIX',
        'debit_card' => 'Débito',
        'credit_card' => 'Crédito',
        'bank_transfer' => 'Transferência',
        'other' => 'Outro',
    ];
@endphp

<div class="stats-grid finance-stats">
    <article class="stat-card">
        <span>Recebido hoje</span>
        <strong>R$ {{ number_format((float) $todayPayments->sum(), 2, ',', '.') }}</strong>
        <small>{{ $todayPayments->count() }} forma(s) de pagamento</small>
    </article>
    <article class="stat-card">
        <span>Contas a pagar</span>
        <strong>R$ {{ number_format($pendingPayables, 2, ',', '.') }}</strong>
        <small>{{ $overdueCount }} conta(s) vencida(s)</small>
    </article>
    <article class="stat-card">
        <span>Contas a receber</span>
        <strong>R$ {{ number_format($pendingReceivables, 2, ',', '.') }}</strong>
        <small>títulos ainda pendentes</small>
    </article>
    <article class="stat-card">
        <span>Comissões pendentes</span>
        <strong>R$ {{ number_format($pendingCommissions, 2, ',', '.') }}</strong>
        <small>
            @if(in_array(auth()->user()->role, ['owner', 'admin'], true))
                <a class="table-link" href="{{ route('finance.commissions') }}">ver repasses →</a>
            @else
                controle da equipe
            @endif
        </small>
    </article>
</div>

<div class="finance-grid">
    <section class="panel cash-register-panel">
        <div class="panel-head">
            <div>
                <p class="eyebrow">CAIXA</p>
                <h2>{{ $currentRegister ? 'Caixa aberto' : 'Caixa fechado' }}</h2>
            </div>
            @if($currentRegister)
                <span class="badge cash-open">aberto {{ $currentRegister->opened_at->format('H:i') }}</span>
            @else
                <span class="badge">sem sessão</span>
            @endif
        </div>

        @if($currentRegister)
            <div class="cash-hero">
                <div>
                    <span>Dinheiro esperado</span>
                    <strong>R$ {{ number_format($expectedCash, 2, ',', '.') }}</strong>
                    <small>saldo físico calculado pela sessão</small>
                </div>
                <div>
                    <span>Saldo inicial</span>
                    <strong>R$ {{ number_format((float) $currentRegister->opening_balance, 2, ',', '.') }}</strong>
                    <small>aberto por {{ $currentRegister->openedBy?->name ?? 'usuário' }}</small>
                </div>
            </div>

            <div class="cash-actions-grid">
                <form class="stack-form mini-finance-form" method="post" action="{{ route('finance.cash.movement') }}">
                    @csrf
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

                <form class="stack-form mini-finance-form close-cash-form" method="post" action="{{ route('finance.cash.close', $currentRegister) }}">
                    @csrf
                    <strong>Fechar caixa</strong>
                    <label>Dinheiro contado<input type="number" name="counted_cash_balance" min="0" step="0.01" value="{{ number_format($expectedCash, 2, '.', '') }}" required></label>
                    <label>Observação<textarea name="notes" rows="2" maxlength="1000" placeholder="Opcional"></textarea></label>
                    <button class="btn primary" type="submit">Conferir e fechar</button>
                </form>
            </div>

            <div class="cash-movement-list">
                <strong>Últimas movimentações do caixa</strong>
                @forelse($currentRegister->movements as $movement)
                    <div>
                        <span class="movement-sign {{ $movement->direction === 'in' ? 'positive' : 'negative' }}">{{ $movement->direction === 'in' ? '+' : '-' }}</span>
                        <div>
                            <strong>{{ $movement->description }}</strong>
                            <small>{{ $movement->created_at->format('H:i') }} · {{ \App\Support\UiLabel::type($movement->type) }}</small>
                        </div>
                        <b>R$ {{ number_format((float) $movement->amount, 2, ',', '.') }}</b>
                    </div>
                @empty
                    <div class="empty">Nenhuma movimentação.</div>
                @endforelse
            </div>
        @else
            <div class="cash-closed-state">
                <span class="cash-lock">$</span>
                <div>
                    <strong>Abra o caixa antes do primeiro atendimento.</strong>
                    <p>Toda comanda finalizada é vinculada a uma sessão de caixa. Dinheiro altera o saldo físico; PIX e cartões ficam na conferência da sessão.</p>
                </div>
            </div>
            <form class="stack-form cash-open-form" method="post" action="{{ route('finance.cash.open') }}">
                @csrf
                <div class="form-row">
                    <label>Saldo inicial em dinheiro<input type="number" name="opening_balance" min="0" step="0.01" value="0.00" required></label>
                    <label>Observação<input name="notes" maxlength="1000" placeholder="Opcional"></label>
                </div>
                <button class="btn primary" type="submit">Abrir caixa</button>
            </form>
        @endif
    </section>

    <aside class="panel finance-summary-panel">
        <div class="panel-head">
            <div><p class="eyebrow">HOJE</p><h2>Por forma de pagamento</h2></div>
        </div>
        <div class="payment-method-summary">
            @foreach(['cash', 'pix', 'debit_card', 'credit_card', 'bank_transfer', 'other'] as $method)
                <div>
                    <span>{{ $methodLabels[$method] }}</span>
                    <strong>R$ {{ number_format((float) ($todayPayments[$method] ?? 0), 2, ',', '.') }}</strong>
                </div>
            @endforeach
        </div>
        <div class="finance-month-box">
            <span>Mês atual</span>
            <div><small>Receitas</small><strong>R$ {{ number_format($monthRevenue, 2, ',', '.') }}</strong></div>
            <div><small>Despesas pagas</small><strong>R$ {{ number_format($monthExpenses, 2, ',', '.') }}</strong></div>
            <div><small>Comissões pagas</small><strong>R$ {{ number_format($monthCommissionPaid, 2, ',', '.') }}</strong></div>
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
                @forelse($entries as $entry)
                    <tr class="{{ $entry->status === 'pending' && $entry->due_date->isPast() ? 'overdue-row' : '' }}">
                        <td><span class="badge {{ $entry->type === 'receivable' ? 'entry-receivable' : 'entry-payable' }}">{{ $entry->type === 'receivable' ? 'Receber' : 'Pagar' }}</span></td>
                        <td><strong>{{ $entry->description }}</strong><small class="table-subtext">{{ $entry->category ?: 'Sem categoria' }}</small></td>
                        <td>{{ $entry->due_date->format('d/m/Y') }}</td>
                        <td>R$ {{ number_format((float) $entry->amount, 2, ',', '.') }}</td>
                        <td><span class="badge">{{ ['pending' => 'Pendente', 'paid' => 'Pago', 'cancelled' => 'Cancelado'][$entry->status] }}</span></td>
                        <td>
                            @if($entry->status === 'pending')
                                <div class="finance-row-actions">
                                    <form method="post" action="{{ route('finance.entries.settle', $entry) }}">
                                        @csrf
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
                                    @if(in_array(auth()->user()->role, ['owner', 'admin'], true))
                                        <form method="post" action="{{ route('finance.entries.cancel', $entry) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="mini-action">Cancelar</button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <small>{{ $entry->paid_at?->format('d/m H:i') ?? '—' }}</small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty">Nenhuma conta cadastrada.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <aside class="panel">
        <div class="panel-head"><div><p class="eyebrow">NOVO LANÇAMENTO</p><h2>Conta a pagar/receber</h2></div></div>
        <form class="stack-form" method="post" action="{{ route('finance.entries.store') }}">
            @csrf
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
                <label>Vencimento<input type="date" name="due_date" value="{{ now()->toDateString() }}" required></label>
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
            @forelse($registerHistory as $register)
                <tr>
                    <td>{{ $register->opened_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $register->closed_at?->format('d/m/Y H:i') ?? 'Em aberto' }}</td>
                    <td>R$ {{ number_format((float) $register->opening_balance, 2, ',', '.') }}</td>
                    <td>{{ $register->expected_cash_balance !== null ? 'R$ '.number_format((float) $register->expected_cash_balance, 2, ',', '.') : '—' }}</td>
                    <td>{{ $register->counted_cash_balance !== null ? 'R$ '.number_format((float) $register->counted_cash_balance, 2, ',', '.') : '—' }}</td>
                    <td class="{{ (float) $register->difference_amount < 0 ? 'text-negative' : ((float) $register->difference_amount > 0 ? 'text-positive' : '') }}">
                        {{ $register->difference_amount !== null ? 'R$ '.number_format((float) $register->difference_amount, 2, ',', '.') : '—' }}
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="empty">Nenhum caixa fechado ainda.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
