<div class="page-head"><h1>Products</h1></div>
<section class="panel">
    <h2>Add a product</h2>
    <?= partial('product_form', ['product' => null]) ?>
</section>
<section class="panel">
    <h2>Your products</h2>
    <p>Changing points affects future claims only.</p>
    <?php if ($products === []): ?><p class="empty">No products yet.</p><?php endif; ?>
    <?php foreach ($products as $product): ?>
        <?= partial('product_form', ['product' => $product]) ?>
    <?php endforeach; ?>
</section>
