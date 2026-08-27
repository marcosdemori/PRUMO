@extends('layouts.platform')
@section('title','Suporte às assinaturas')
@section('page-title','Suporte às assinaturas')
@section('content')
<section class="panel"><div class="panel-head"><div><h2>Suporte PRUMO</h2><p>{{ $openCount }} chamado(s) aberto(s) ou em atendimento.</p></div></div><div class="table-wrap"><table><thead><tr><th>Empresa</th><th>Assunto</th><th>Prioridade</th><th>Situação</th><th>Data</th></tr></thead><tbody>@forelse($tickets as $ticket)<tr><td>{{ $ticket->company?->name ?? 'Sem empresa' }}</td><td>{{ $ticket->subject }}</td><td>{{ \App\Support\UiLabel::priority($ticket->priority) }}</td><td>{{ \App\Support\UiLabel::status($ticket->status) }}</td><td>{{ $ticket->created_at?->format('d/m/Y H:i') }}</td></tr>@empty<tr><td colspan="5"><div class="empty">Nenhum chamado registrado.</div></td></tr>@endforelse</tbody></table></div></section>
@endsection
