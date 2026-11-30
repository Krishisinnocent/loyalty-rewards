<p><a href="<?= e(url('/owner/batches')) ?>">All batches</a></p>
<div class="page-head">
    <h1><?= e($batch['batch_no']) ?></h1>
    <?= badge($batch['status'] === 'active' && $batch['expires_on'] < date('Y-m-d') ? 'expired' : $batch['status']) ?>
</div>
<p><?= e($batch['product_name']) ?>. <?= (int) $batch['quantity'] ?> boxes, codes expire <?= e(nice_date($batch['expires_on'])) ?>.</p>
<?php if ($batch['void_reason']): ?><p class="flag flag-bad">Voided: <?= e($batch['void_reason']) ?></p><?php endif; ?>

<dl class="stats">
    <div><dt>Unused</dt><dd><?= $counts['unused'] ?></dd></div>
    <div><dt>Claimed</dt><dd><?= $counts['claimed'] ?></dd></div>
    <div><dt>Voided</dt><dd><?= $counts['void'] ?></dd></div>
</dl>

<?php if ($canExport): ?>
    <section class="panel panel-attention">
        <h2>Print these codes now</h2>
        <p>The plain codes are not saved in the database. They are available only until you choose Done, sign out, or are idle for 30 minutes.</p>
        <p class="actions">
            <a class="btn" href="<?= e(url('/owner/batches/labels', ['id' => $batch['id']])) ?>" target="_blank" rel="noopener">Print labels with QR codes</a>
            <a class="btn btn-quiet" href="<?= e(url('/owner/batches/csv', ['id' => $batch['id']])) ?>">Download CSV</a>
        </p>
        <form method="post" action="<?= e(url('/owner/batches/discard')) ?>" data-confirm="Have you saved the codes? They cannot be shown again.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $batch['id'] ?>">
            <button class="btn btn-quiet">Done, remove codes</button>
        </form>
    </section>
<?php endif; ?>

<?php if ($batch['status'] !== 'voided'): ?>
    <div class="split split-even">
        <?php if ($batch['status'] === 'draft'): ?>
            <section class="panel">
                <h2>Activate</h2>
                <p>Do this when the boxes leave the factory. Until then, the codes are refused.</p>
                <form method="post" action="<?= e(url('/owner/batches/activate')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $batch['id'] ?>">
                    <button class="btn">Activate batch</button>
                </form>
            </section>
        <?php endif; ?>
        <section class="panel">
            <h2>Void</h2>
            <p>For stolen, damaged or recalled stock. Unused codes stop working. Points already given are kept.</p>
            <form method="post" action="<?= e(url('/owner/batches/void')) ?>" class="stack" data-confirm="Void this batch? This cannot be undone.">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $batch['id'] ?>">
                <label>Reason <input name="reason" maxlength="255" required></label>
                <button class="btn btn-danger">Void batch</button>
            </form>
        </section>
    </div>
<?php endif; ?>

<section class="panel">
    <h2>Claims from this batch</h2>
    <?php if ($claims === []): ?>
        <p class="empty">No box from this batch has been claimed.</p>
    <?php else: ?>
        <div class="scroll">
            <table>
                <thead><tr><th>Date</th><th>Customer</th><th>Code ending</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($claims as $claim): ?>
                    <tr>
                        <td><?= e(nice_datetime($claim['created_at'])) ?></td>
                        <td><a href="<?= e(url('/owner/customer', ['id' => $claim['user_id']])) ?>"><?= e($claim['name']) ?></a></td>
                        <td><code><?= e($claim['code_hint']) ?></code></td>
                        <td><?= badge($claim['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
