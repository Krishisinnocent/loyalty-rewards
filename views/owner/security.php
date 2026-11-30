<div class="page-head"><h1>Fraud monitor</h1></div>
<div class="split split-even">
    <section class="panel">
        <h2>Networks with refused codes this week</h2>
        <?php if ($risky === []): ?>
            <p class="empty">No refused codes in the last 7 days.</p>
        <?php else: ?>
            <div class="scroll">
                <table>
                    <thead><tr><th>Network</th><th class="num">Refused</th><th class="num">Accounts</th><th>Last seen</th></tr></thead>
                    <tbody>
                    <?php foreach ($risky as $row): ?>
                        <tr><td><?= e($row['ip_address']) ?></td><td class="num"><?= (int) $row['refused'] ?></td><td class="num"><?= (int) $row['accounts'] ?></td><td><?= e(nice_datetime($row['last_seen'])) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <section class="panel">
        <h2>Networks shared by several customers</h2>
        <?php if ($shared === []): ?>
            <p class="empty">No network has been used by more than one customer in 30 days.</p>
        <?php else: ?>
            <div class="scroll">
                <table>
                    <thead><tr><th>Network</th><th>Customers</th><th class="num">Claims</th></tr></thead>
                    <tbody>
                    <?php foreach ($shared as $row): ?>
                        <tr><td><?= e($row['ip_address']) ?></td><td><?= e($row['names']) ?></td><td class="num"><?= (int) $row['claims'] ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<section class="panel">
    <h2>Latest attempts that were not accepted straight away</h2>
    <?php if ($attempts === []): ?>
        <p class="empty">Nothing unusual yet.</p>
    <?php else: ?>
        <div class="scroll">
            <table>
                <thead><tr><th>Date</th><th>Customer</th><th>Result</th><th>Code ending</th><th>Network</th></tr></thead>
                <tbody>
                <?php foreach ($attempts as $row): ?>
                    <tr>
                        <td><?= e(nice_datetime($row['created_at'])) ?></td>
                        <td><a href="<?= e(url('/owner/customer', ['id' => $row['user_id']])) ?>"><?= e($row['name']) ?></a></td>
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
