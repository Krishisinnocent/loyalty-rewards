<nav class="tabs" aria-label="Filter by status">
    <?php foreach ($tabs as $value => $label): ?>
        <a href="<?= e(url($base, ['status' => $value])) ?>" <?= $current === $value ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
