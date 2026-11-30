<div class="page-head"><h1>Batches and codes</h1></div>

<div class="split split-even">
    <section class="panel">
        <h2>New batch</h2>
        <?php if ($products === []): ?>
            <p class="empty">Add an active product first. <a href="<?= e(url('/owner/products')) ?>">Go to products</a></p>
        <?php else: ?>
            <form method="post" action="<?= e(url('/owner/batches')) ?>" class="stack">
                <?= csrf_field() ?>
                <label>Product
                    <select name="product_id" required>
                        <?php foreach ($products as $product): ?>
                            <option value="<?= (int) $product['id'] ?>"><?= e($product['name']) ?> (<?= (int) $product['points_per_box'] ?> points)</option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="pair">
                    <label>Number of boxes
                        <input type="number" name="quantity" min="1" max="<?= \App\Services\BatchService::MAX_QUANTITY ?>" value="24" required>
                    </label>
                    <label>Codes expire on
                        <input type="date" name="expires_on" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= date('Y-m-d', strtotime('+1 year')) ?>" required>
                    </label>
                </div>
                <button class="btn">Create codes</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Check a code</h2>
        <p>For a customer query: see where a code came from and who used it.</p>
        <form method="post" action="<?= e(url('/owner/codes/lookup')) ?>" class="inline-form">
            <?= csrf_field() ?>
            <input class="mono" name="code" placeholder="XXXX-XXXX-XXXX" maxlength="20" aria-label="Box code" autocomplete="off" required data-code>
            <button class="btn">Check</button>
        </form>
        <?php if ($lookup === false): ?>
            <p class="flag flag-bad">No box has this code.</p>
        <?php elseif (is_array($lookup)): ?>
            <dl class="facts">
                <div><dt>Product</dt><dd><?= e($lookup['product_name']) ?></dd></div>
                <div><dt>Batch</dt><dd><a href="<?= e(url('/owner/batches/view', ['id' => $lookup['batch_id']])) ?>"><?= e($lookup['batch_no']) ?></a> <?= badge($lookup['batch_status']) ?></dd></div>
                <div><dt>Expires</dt><dd><?= e(nice_date($lookup['expires_on'])) ?></dd></div>
                <div><dt>Code</dt><dd>ending <code><?= e($lookup['code_hint']) ?></code> <?= badge($lookup['status']) ?></dd></div>
                <?php if ($lookup['claimed_by']): ?>
                    <div><dt>Claimed by</dt><dd><a href="<?= e(url('/owner/customer', ['id' => $lookup['claimed_by']])) ?>"><?= e($lookup['claimed_by_name']) ?></a>, <?= e(nice_datetime($lookup['claimed_at'])) ?></dd></div>
                <?php endif; ?>
            </dl>
            <?php if ($lookup['status'] === 'unused'): ?>
                <form method="post" action="<?= e(url('/owner/codes/void')) ?>" data-confirm="Void this code? This cannot be undone.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="code_id" value="<?= (int) $lookup['id'] ?>">
                    <button class="btn btn-danger">Void this code</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <h2>All batches</h2>
    <?php if ($batches === []): ?>
        <p class="empty">No batches yet.</p>
    <?php else: ?>
        <div class="scroll">
            <table>
                <thead><tr><th>Batch</th><th>Product</th><th class="num">Claimed</th><th>Expires</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($batches as $batch): ?>
                    <tr>
                        <td><a href="<?= e(url('/owner/batches/view', ['id' => $batch['id']])) ?>"><?= e($batch['batch_no']) ?></a></td>
                        <td><?= e($batch['product_name']) ?></td>
                        <td class="num"><?= (int) $batch['claimed'] ?> / <?= (int) $batch['quantity'] ?></td>
                        <td><?= e(nice_date($batch['expires_on'])) ?></td>
                        <td><?= badge($batch['status'] === 'active' && $batch['expires_on'] < date('Y-m-d') ? 'expired' : $batch['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
