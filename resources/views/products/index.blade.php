@extends('layouts.app')
@section('title', 'Produtos | PRUMO')
@section('page-title', 'Produtos e estoque')
@section('content')
<div class="split-layout products-layout">
<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">ESTOQUE</p><h2>{{ $products->count() }} produto{{ $products->count()===1?'':'s' }}</h2></div></div>
    <div class="product-list">
    @forelse($products as $product)
        @php($low=(float)$product->stock_quantity <= (float)$product->minimum_stock)
        <details class="product-stock-card {{ $low ? 'low-stock' : '' }}">
            <summary>
                <div><span class="stock-dot"></span><strong>{{ $product->name }}</strong><small>{{ $product->sku ?: 'Sem SKU' }} · venda R$ {{ number_format((float)$product->sale_price,2,',','.') }}</small></div>
                <div class="stock-number"><strong>{{ rtrim(rtrim(number_format((float)$product->stock_quantity,3,',','.'),'0'),',') }}</strong><small>{{ $low ? 'estoque baixo' : 'em estoque' }}</small></div>
            </summary>
            <div class="product-stock-detail">
                <form method="post" action="{{ route('products.stock.adjust',$product) }}" class="inline-stock-form">@csrf
                    <label>Ajuste<input name="quantity" type="number" step="0.001" placeholder="Ex: 5 ou -2" required></label>
                    <label>Motivo<input name="reason" maxlength="180" placeholder="Compra, perda, inventário..." required></label>
                    <button class="btn ghost">Aplicar ajuste</button>
                </form>
                @if($product->movements->isNotEmpty())
                <div class="stock-history"><strong>Últimos movimentos</strong>@foreach($product->movements as $movement)<small>{{ $movement->created_at->format('d/m H:i') }} · {{ $movement->quantity>0?'+':'' }}{{ rtrim(rtrim(number_format((float)$movement->quantity,3,',','.'),'0'),',') }} · {{ $movement->reason }}</small>@endforeach</div>
                @endif
            </div>
        </details>
    @empty <div class="empty large">Cadastre os produtos vendidos na barbearia.</div> @endforelse
    </div>
</section>
<aside class="panel form-panel">
    <div class="panel-head"><div><p class="eyebrow">NOVO</p><h2>Produto</h2></div></div>
    <form method="post" action="{{ route('products.store') }}" class="stack-form">@csrf
        <label>Nome<input name="name" maxlength="150" required value="{{ old('name') }}" placeholder="Ex: Pomada Matte"></label>
        <label>SKU<input name="sku" maxlength="80" value="{{ old('sku') }}" placeholder="Opcional"></label>
        <div class="form-row"><label>Preço de venda<input name="sale_price" type="number" min="0" step="0.01" required value="{{ old('sale_price') }}"></label><label>Custo<input name="cost_price" type="number" min="0" step="0.01" value="{{ old('cost_price',0) }}"></label></div>
        <div class="form-row"><label>Estoque inicial<input name="stock_quantity" type="number" min="0" step="0.001" value="{{ old('stock_quantity',0) }}"></label><label>Estoque mínimo<input name="minimum_stock" type="number" min="0" step="0.001" value="{{ old('minimum_stock',0) }}"></label></div>
        <button class="btn primary full">Cadastrar produto</button>
    </form>
</aside>
</div>
@endsection
