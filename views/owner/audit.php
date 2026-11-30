<div class="page-head"><h1>Activity log</h1></div>
<section class="panel">
    <?php if ($entries === []): ?>
        <p class="empty">Your actions, such as activating a batch or approving a claim, are listed here.</p>
    <?php else: ?>
        <div class="scroll">
            <table>
                <thead><tr><th>Date</th><th>By</th><th>Action</th><th>Details</th><th>Network</th></tr></thead>
                <tbody>
                <?php foreach ($entries as $row): ?>
                    <tr><td><?= e(nice_datetime($row['created_at'])) ?></td><td><?= e($row['name']) ?></td><td><code><?= e($row['action']) ?></code></td><td><?= e($row['details']) ?></td><td><?= e($row['ip_address']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= partial('pager', ['pager' => $pager, 'base' => '/owner/activity']) ?>
    <?php endif; ?>
</section>
