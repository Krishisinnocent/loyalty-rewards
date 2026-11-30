<form method="post" action="<?= e(url('/owner/products')) ?>" class="edit-row">
    <?= csrf_field() ?>
    <?php if ($product !== null): ?><input type="hidden" name="id" value="<?= (int) $product['id'] ?>"><?php endif; ?>
    <label class="grow">Name <input name="name" maxlength="100" value="<?= e($product['name'] ?? '') ?>" required></label>
    <label>SKU <input name="sku" maxlength="20" pattern="[A-Za-z0-9\-]{2,20}" value="<?= e($product['sku'] ?? '') ?>" required></label>
    <label>Points per box <input type="number" name="points_per_box" min="1" max="10000" value="<?= e($product['points_per_box'] ?? 50) ?>" required></label>
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= $product === null || $product['is_active'] ? 'checked' : '' ?>> Active</label>
    <button class="btn <?= $product === null ? '' : 'btn-quiet' ?>"><?= $product === null ? 'Add product' : 'Save' ?></button>
</form>
