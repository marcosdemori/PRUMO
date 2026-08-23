@extends('layouts.platform')
@section('title','Financeiro SaaS')
@section('page-title','Financeiro SaaS')
@section('content')
<section class="panel"><h2>Financeiro SaaS PRUMO</h2><div class="stats-grid"><div class="stat-card">Pagas: {{ $summary['paid'] }}</div><div class="stat-card">Pendentes: {{ $summary['pending'] }}</div><div class="stat-card">Vencidas: {{ $summary['overdue'] }}</div></div></section>
<section class="panel mt-panel"><div class="panel-head"><h2>Faturas recentes</h2></div><div class="table-wrap"><table><thead><tr><th>Empresa</th><th>Vencimento</th><th>Valor</th><th>Situação</th></tr></thead><tbody>@forelse($invoices as $invoice)<tr><td>{{ $invoice->company?->name ?? 'Empresa removida' }}</td><td>{{ $invoice->due_date?->format('d/m/Y') ?? '—' }}</td><td>R$ {{ number_format((float)$invoice->amount,2,',','.') }}</td><td>{{ \App\Support\UiLabel::status($invoice->status) }}</td></tr>@empty<tr><td colspan="4"><div class="empty">Nenhuma fatura registrada.</div></td></tr>@endforelse</tbody></table></div></section>
@endsection
