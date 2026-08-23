@extends('layouts.platform')
@section('title','Comunicações SaaS | PRUMO')
@section('page-title','Comunicações SaaS')
@section('content')
<div class="panel"><div class="panel-head"><h2>Comunicações SaaS</h2></div><table><thead><tr><th>Tipo</th><th>Assunto</th><th>Situação</th><th>Data</th></tr></thead><tbody>@forelse($notifications as $n)<tr><td>{{ \App\Support\UiLabel::type($n->type) }}</td><td>{{ $n->subject }}</td><td>{{ \App\Support\UiLabel::status($n->status) }}</td><td>{{ $n->created_at?->format('d/m/Y H:i') }}</td></tr>@empty<tr><td colspan="4">Nenhuma comunicação.</td></tr>@endforelse</tbody></table></div>
@endsection
