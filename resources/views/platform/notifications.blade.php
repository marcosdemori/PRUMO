@extends('layouts.app')
@section('title','Comunicações SaaS | PRUMO')
@section('content')
<div class="panel"><div class="panel-head"><h2>Comunicações SaaS</h2></div><table><thead><tr><th>Tipo</th><th>Assunto</th><th>Status</th><th>Data</th></tr></thead><tbody>@forelse($notifications as $n)<tr><td>{{ $n->type }}</td><td>{{ $n->subject }}</td><td>{{ $n->status }}</td><td>{{ $n->created_at?->format('d/m/Y H:i') }}</td></tr>@empty<tr><td colspan="4">Nenhuma comunicação.</td></tr>@endforelse</tbody></table></div>
@endsection
