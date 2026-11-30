<div class="page-head">
    <h1>Claims</h1>
    <a class="btn btn-quiet" href="<?= e(url('/owner/claims/export')) ?>">Download all as CSV</a>
</div>
<?= partial('tabs', ['base' => '/owner/claims', 'current' => $status, 'tabs' => ['pending' => 'In review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All']]) ?>

<?php if ($claims === []): ?>
    <p class="empty panel"><?= $status === 'pending' ? 'Nothing to review. Unusual claims are held here until you decide.' : 'No claims to show.' ?></p>
<?php endif; ?>

<ul class="records">
<?php foreach ($claims as $claim): ?>
    <li class="record">
        <div class="record-main">
            <h2><a href="<?= e(url('/owner/customer', ['id' => $claim['user_id']])) ?>"><?= e($claim['name']) ?></a></h2>
            <p><?= e($claim['product_name']) ?>, code ending <code><?= e($claim['code_hint']) ?></code>,
               batch <a href="<?= e(url('/owner/batches/view', ['id' => $claim['batch_id']])) ?>"><?= e($claim['batch_no']) ?></a></p>
            <p><small><?= e(nice_datetime($claim['created_at'])) ?> from <?= e($claim['ip_address']) ?>. Mobile <?= e($claim['phone']) ?></small></p>
            <?php if ($claim['flag_reason']): ?><p class="flag">Held because: <?= e($claim['flag_reason']) ?></p><?php endif; ?>
            <?php if ($claim['batch_status'] === 'voided'): ?><p class="flag flag-bad">This batch has been voided.</p><?php endif; ?>
            <?php if ($claim['review_note']): ?><p><small>Review note: <?= e($claim['review_note']) ?></small></p><?php endif; ?>
        </div>
        <div class="record-side">
            <p class="record-points"><?= points((int) $claim['points']) ?> <small>points</small></p>
            <?= badge($claim['status']) ?>
        </div>
        <?php if ($claim['status'] === 'pending'): ?>
            <form method="post" action="<?= e(url('/owner/claims/review')) ?>" class="record-actions">
                <?= csrf_field() ?>
                <input type="hidden" name="claim_id" value="<?= (int) $claim['id'] ?>">
                <input name="note" maxlength="255" placeholder="Note (required to reject)" aria-label="Review note">
                <button class="btn" name="decision" value="approve">Approve</button>
                <button class="btn btn-danger" name="decision" value="reject">Reject</button>
            </form>
        <?php endif; ?>
    </li>
<?php endforeach; ?>
</ul>
<?= partial('pager', ['pager' => $pager, 'base' => '/owner/claims', 'query' => ['status' => $status]]) ?>
