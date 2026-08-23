@extends('layouts.app')
@section('title', 'Comandas | PRUMO')
@section('page-title', 'Comandas')
@section('content')
<div class="stats-grid compact-stats">
    <article class="stat-card"><span>Em aberto</span><strong>{{ $orders->getCollection()->where('status','open')->count() }}</strong><small>na página atual</small></article>
    <article class="stat-card"><span>Total em aberto</span><strong>R$ {{ number_format((float)$openTotal,2,',','.') }}</strong><small>aguardando fechamento</small></article>
    <article class="stat-card"><span>Faturamento hoje</span><strong>R$ {{ number_format((float)$todayRevenue,2,',','.') }}</strong><small>comandas fechadas</small></article>
</div>

<section class="panel">
    <div class="panel-head order-list-head">
        <div><p class="eyebrow">ATENDIMENTOS</p><h2>Histórico de comandas</h2></div>
        <div class="filter-pills">
            <a class="{{ $status==='' ? 'active' : '' }}" href="{{ route('orders.index') }}">Todas</a>
            <a class="{{ $status==='open' ? 'active' : '' }}" href="{{ route('orders.index',['status'=>'open']) }}">Abertas</a>
            <a class="{{ $status==='closed' ? 'active' : '' }}" href="{{ route('orders.index',['status'=>'closed']) }}">Finalizadas</a>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Comanda</th><th>Cliente</th><th>Profissional</th><th>Aberta em</th><th>Situação</th><th>Total</th><th></th></tr></thead>
            <tbody>
            @forelse($orders as $order)
                <tr>
                    <td><strong>#{{ str_pad($order->id,4,'0',STR_PAD_LEFT) }}</strong></td>
                    <td>{{ $order->client->name }}</td>
                    <td>{{ $order->professional->name }}</td>
                    <td>{{ optional($order->opened_at)->format('d/m/Y H:i') }}</td>
                    <td><span class="badge order-status-{{ $order->status }}">{{ $order->status==='open' ? 'Em aberto' : ($order->status==='closed' ? 'Finalizada' : 'Cancelada') }}</span></td>
                    <td><strong>R$ {{ number_format((float)$order->total,2,',','.') }}</strong></td>
                    <td><a class="table-link" href="{{ route('orders.show',$order) }}">Abrir →</a></td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="empty">Nenhuma comanda encontrada. Inicie um atendimento pela Agenda.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $orders->links() }}</div>
</section>
@endsection
