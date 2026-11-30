<div class="page-head"><h1>Redemptions</h1></div>
<form method="get" action="<?= e(url('/owner/redemptions')) ?>" class="inline-form">
    <label for="voucher">Find a voucher</label>
    <input id="voucher" name="voucher" value="<?= e($voucher) ?>" placeholder="RW-XXXXXXXX" maxlength="11">
    <button class="btn">Find</button>
</form>
<?= partial('tabs', ['base' => '/owner/redemptions', 'current' => $status, 'tabs' => ['requested' => 'To hand over', 'fulfilled' => 'Handed over', 'cancelled' => 'Cancelled', 'all' => 'All']]) ?>

<?php if ($redemptions === []): ?>
    <p class="empty panel"><?= $voucher !== '' ? 'No voucher matches that code.' : 'No redemptions to show.' ?></p>
<?php endif; ?>
<ul class="records">
<?php foreach ($redemptions as $row): ?>
    <li class="record">
        <div class="record-main">
            <h2><code class="voucher"><?= e($row['voucher_code']) ?></code> <?= e($row['reward_name']) ?></h2>
            <p><a href="<?= e(url('/owner/customer', ['id' => $row['user_id']])) ?>"><?= e($row['name']) ?></a>, mobile <?= e($row['phone']) ?></p>
            <p><small>Requested <?= e(nice_datetime($row['created_at'])) ?><?= $row['resolved_at'] ? '. Closed ' . e(nice_datetime($row['resolved_at'])) : '' ?></small></p>
            <?php if ($row['note']): ?><p><small>Note: <?= e($row['note']) ?></small></p><?php endif; ?>
        </div>
        <div class="record-side">
            <p class="record-points"><?= points((int) $row['points_spent']) ?> <small>points</small></p>
            <?= badge($row['status']) ?>
        </div>
        <?php if ($row['status'] === 'requested'): ?>
            <form method="post" action="<?= e(url('/owner/redemptions/resolve')) ?>" class="record-actions">
                <?= csrf_field() ?>
                <input type="hidden" name="redemption_id" value="<?= (int) $row['id'] ?>">
                <input name="note" maxlength="255" placeholder="Note (required to cancel)" aria-label="Note">
                <button class="btn" name="decision" value="fulfil">Mark handed over</button>
                <button class="btn btn-danger" name="decision" value="cancel">Cancel and refund</button>
            </form>
        <?php endif; ?>
    </li>
<?php endforeach; ?>
</ul>
<?= partial('pager', ['pager' => $pager, 'base' => '/owner/redemptions', 'query' => ['status' => $status]]) ?>
