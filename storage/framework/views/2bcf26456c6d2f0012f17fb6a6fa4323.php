<?php $__env->startSection('title', 'Produtos | PRUMO'); ?>
<?php $__env->startSection('page-title', 'Produtos e estoque'); ?>
<?php $__env->startSection('content'); ?>
<div class="split-layout products-layout">
<section class="panel">
    <div class="panel-head"><div><p class="eyebrow">ESTOQUE</p><h2><?php echo e($products->count()); ?> produto<?php echo e($products->count()===1?'':'s'); ?></h2></div></div>
    <div class="product-list">
    <?php $__empty_1 = true; $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php ($low=(float)$product->stock_quantity <= (float)$product->minimum_stock); ?>
        <details class="product-stock-card <?php echo e($low ? 'low-stock' : ''); ?>">
            <summary>
                <div><span class="stock-dot"></span><strong><?php echo e($product->name); ?></strong><small><?php echo e($product->sku ?: 'Sem SKU'); ?> · venda R$ <?php echo e(number_format((float)$product->sale_price,2,',','.')); ?></small></div>
                <div class="stock-number"><strong><?php echo e(rtrim(rtrim(number_format((float)$product->stock_quantity,3,',','.'),'0'),',')); ?></strong><small><?php echo e($low ? 'estoque baixo' : 'em estoque'); ?></small></div>
            </summary>
            <div class="product-stock-detail">
                <form method="post" action="<?php echo e(route('products.stock.adjust',$product)); ?>" class="inline-stock-form"><?php echo csrf_field(); ?>
                    <label>Ajuste<input name="quantity" type="number" step="0.001" placeholder="Ex: 5 ou -2" required></label>
                    <label>Motivo<input name="reason" maxlength="180" placeholder="Compra, perda, inventário..." required></label>
                    <button class="btn ghost">Aplicar ajuste</button>
                </form>
                <?php if($product->movements->isNotEmpty()): ?>
                <div class="stock-history"><strong>Últimos movimentos</strong><?php $__currentLoopData = $product->movements; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $movement): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><small><?php echo e($movement->created_at->format('d/m H:i')); ?> · <?php echo e($movement->quantity>0?'+':''); ?><?php echo e(rtrim(rtrim(number_format((float)$movement->quantity,3,',','.'),'0'),',')); ?> · <?php echo e($movement->reason); ?></small><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
                <?php endif; ?>
            </div>
        </details>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?> <div class="empty large">Cadastre os produtos vendidos na barbearia.</div> <?php endif; ?>
    </div>
</section>
<aside class="panel form-panel">
    <div class="panel-head"><div><p class="eyebrow">NOVO</p><h2>Produto</h2></div></div>
    <form method="post" action="<?php echo e(route('products.store')); ?>" class="stack-form"><?php echo csrf_field(); ?>
        <label>Nome<input name="name" maxlength="150" required value="<?php echo e(old('name')); ?>" placeholder="Ex: Pomada Matte"></label>
        <label>SKU<input name="sku" maxlength="80" value="<?php echo e(old('sku')); ?>" placeholder="Opcional"></label>
        <div class="form-row"><label>Preço de venda<input name="sale_price" type="number" min="0" step="0.01" required value="<?php echo e(old('sale_price')); ?>"></label><label>Custo<input name="cost_price" type="number" min="0" step="0.01" value="<?php echo e(old('cost_price',0)); ?>"></label></div>
        <div class="form-row"><label>Estoque inicial<input name="stock_quantity" type="number" min="0" step="0.001" value="<?php echo e(old('stock_quantity',0)); ?>"></label><label>Estoque mínimo<input name="minimum_stock" type="number" min="0" step="0.001" value="<?php echo e(old('minimum_stock',0)); ?>"></label></div>
        <button class="btn primary full">Cadastrar produto</button>
    </form>
</aside>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views/products/index.blade.php ENDPATH**/ ?>