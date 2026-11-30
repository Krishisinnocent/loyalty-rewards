<?php if ($pager['pages'] > 1): ?>
    <nav class="pager" aria-label="Pages">
        <?php if ($pager['page'] > 1): ?>
            <a class="btn btn-quiet btn-small" href="<?= e(url($base, ($query ?? []) + ['page' => $pager['page'] - 1])) ?>">Previous</a>
        <?php endif; ?>
        <span>Page <?= $pager['page'] ?> of <?= $pager['pages'] ?></span>
        <?php if ($pager['page'] < $pager['pages']): ?>
            <a class="btn btn-quiet btn-small" href="<?= e(url($base, ($query ?? []) + ['page' => $pager['page'] + 1])) ?>">Next</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
