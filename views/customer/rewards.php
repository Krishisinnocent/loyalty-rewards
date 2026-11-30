<div class="page-head">
    <h1>Rewards</h1>
    <p class="pill">You have <strong><?= points($balance) ?></strong> points</p>
</div>
<?php if ($rewards === []): ?>
    <p class="empty">No rewards are listed right now. Your points stay in your account.</p>
<?php endif; ?>
<ul class="shelf">
    <?php foreach ($rewards as $reward):
        $cost = (int) $reward['points_cost'];
        $stock = (int) $reward['stock']; ?>
        <li>
            <strong class="cost"><?= points($cost) ?> <small>points</small></strong>
            <h2><?= e($reward['name']) ?></h2>
            <p><?= e($reward['description']) ?></p>
            <?php if ($stock === 0): ?>
                <button class="btn" disabled>Out of stock</button>
            <?php elseif ($balance < $cost): ?>
                <progress max="<?= $cost ?>" value="<?= max(0, $balance) ?>"><?= $balance ?> of <?= $cost ?></progress>
                <small><?= points($cost - $balance) ?> more points needed</small>
            <?php else: ?>
                <form method="post" action="<?= e(url('/rewards/redeem')) ?>"
                      data-confirm="Spend <?= points($cost) ?> points on <?= e($reward['name']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reward_id" value="<?= (int) $reward['id'] ?>">
                    <input type="hidden" name="request_token" value="<?= bin2hex(random_bytes(16)) ?>">
                    <button class="btn">Redeem</button>
                    <small><?= $stock ?> left</small>
                </form>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>

<section class="panel">
    <h2>Your vouchers</h2>
    <?php if ($redemptions === []): ?>
        <p class="empty">When you redeem a reward, its voucher code appears here.</p>
    <?php else: ?>
        <div class="scroll">
            <table>
                <thead><tr><th>Voucher</th><th>Reward</th><th class="num">Points</th><th>Requested</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($redemptions as $row): ?>
                    <tr>
                        <td><code class="voucher"><?= e($row['voucher_code']) ?></code></td>
                        <td><?= e($row['name']) ?></td>
                        <td class="num"><?= points((int) $row['points_spent']) ?></td>
                        <td><?= e(nice_date($row['created_at'])) ?></td>
                        <td><span><?= badge($row['status']) ?>
                            <?php if ($row['status'] === 'cancelled'): ?><small class="block"><?= e($row['note']) ?> (points returned)</small><?php endif; ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
