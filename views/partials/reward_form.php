<form method="post" action="<?= e(url('/owner/rewards')) ?>" class="edit-row">
    <?= csrf_field() ?>
    <?php if ($reward !== null): ?>
        <input type="hidden" name="id" value="<?= (int) $reward['id'] ?>">
        <input type="hidden" name="stock_seen" value="<?= (int) $reward['stock'] ?>">
    <?php endif; ?>
    <label class="grow">Name <input name="name" maxlength="100" value="<?= e($reward['name'] ?? '') ?>" required></label>
    <label class="grow">Description <input name="description" maxlength="255" value="<?= e($reward['description'] ?? '') ?>"></label>
    <label>Points cost <input type="number" name="points_cost" min="1" max="1000000" value="<?= e($reward['points_cost'] ?? 200) ?>" required></label>
    <label>Stock <input type="number" name="stock" min="0" max="1000000" value="<?= e($reward['stock'] ?? 10) ?>" required></label>
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= $reward === null || $reward['is_active'] ? 'checked' : '' ?>> Visible</label>
    <button class="btn <?= $reward === null ? '' : 'btn-quiet' ?>"><?= $reward === null ? 'Add reward' : 'Save' ?></button>
</form>
