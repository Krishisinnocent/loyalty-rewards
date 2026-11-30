<p><a href="<?= e(url('/owner/customers')) ?>">All customers</a></p>
<div class="page-head">
    <h1><?= e($customer['name']) ?></h1>
    <?= badge($customer['status']) ?>
</div>
<p><?= e($customer['email']) ?>, mobile <?= e($customer['phone']) ?>. Joined <?= e(nice_date($customer['created_at'])) ?> from <?= e($customer['signup_ip']) ?>.</p>
<dl class="stats">
    <div><dt>Balance</dt><dd><?= points($balance) ?></dd></div>
    <div><dt>Earned from boxes</dt><dd><?= points($tier['earned']) ?></dd></div>
    <div><dt>Level</dt><dd><?= e($tier['name']) ?></dd></div>
</dl>
<div class="split split-even">
    <section class="panel">
        <h2>Adjust points</h2>
        <form method="post" action="<?= e(url('/owner/customers/adjust')) ?>" class="stack">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $customer['id'] ?>">
            <label>Points to add (use a minus sign to remove) <input type="number" name="delta" min="-100000" max="100000" required></label>
            <label>Reason, shown to the customer <input name="reason" maxlength="255" required></label>
            <button class="btn">Adjust points</button>
        </form>
    </section>
    <section class="panel">
        <h2>Account access</h2>
        <?php $block = $customer['status'] === 'active'; ?>
        <p><?= $block ? 'Blocking stops sign-in, claims and redemptions at once. Points are kept.' : 'This customer cannot sign in.' ?></p>
        <form method="post" action="<?= e(url('/owner/customers/status')) ?>" <?= $block ? 'data-confirm="Block this customer?"' : '' ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $customer['id'] ?>">
            <input type="hidden" name="status" value="<?= $block ? 'blocked' : 'active' ?>">
            <button class="btn <?= $block ? 'btn-danger' : '' ?>"><?= $block ? 'Block customer' : 'Unblock customer' ?></button>
        </form>
    </section>
</div>
<section class="panel">
    <h2>Points history</h2>
    <?= partial('ledger_table', ['entries' => $entries]) ?>
</section>
<section class="panel">
    <h2>Recent code attempts</h2>
    <?php if ($attempts === []): ?>
        <p class="empty">No attempts yet.</p>
    <?php else: ?>
        <div class="scroll">
            <table>
                <thead><tr><th>Date</th><th>Result</th><th>Code ending</th><th>Network</th></tr></thead>
                <tbody>
                <?php foreach ($attempts as $row): ?>
                    <tr>
                        <td><?= e(nice_datetime($row['created_at'])) ?></td>
                        <td><?= partial('attempt_label', ['outcome' => $row['outcome']]) ?></td>
                        <td><code><?= e($row['code_hint']) ?></code></td>
                        <td><?= e($row['ip_address']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
