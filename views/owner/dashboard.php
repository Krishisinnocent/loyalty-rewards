<?php
$rate = $summary['activated'] > 0 ? round($summary['claimed'] / $summary['activated'] * 100) : 0;
?>
<div class="page-head"><h1>Overview</h1></div>

<section class="queue" aria-label="Waiting for you">
    <a class="queue-item <?= $summary['pending_claims'] ? 'is-waiting' : '' ?>" href="<?= e(url('/owner/claims')) ?>">
        <strong><?= $summary['pending_claims'] ?></strong><span>claims to review</span>
    </a>
    <a class="queue-item <?= $summary['open_redemptions'] ? 'is-waiting' : '' ?>" href="<?= e(url('/owner/redemptions')) ?>">
        <strong><?= $summary['open_redemptions'] ?></strong><span>rewards to hand over</span>
    </a>
    <a class="queue-item" href="<?= e(url('/owner/security')) ?>">
        <strong><?= $summary['refused_24h'] ?></strong><span>refused attempts in 24 hours</span>
    </a>
</section>

<dl class="stats">
    <div><dt>Boxes claimed</dt><dd><?= points($summary['claimed']) ?></dd><dd class="sub"><?= $rate ?>% of <?= points($summary['activated']) ?> in active batches</dd></div>
    <div><dt>Customers</dt><dd><?= points($summary['customers']) ?></dd><dd class="sub">registered accounts</dd></div>
    <div><dt>Points outstanding</dt><dd><?= points($summary['outstanding']) ?></dd><dd class="sub">what customers can still spend</dd></div>
    <div><dt>Points redeemed</dt><dd><?= points($summary['spent']) ?></dd><dd class="sub">of <?= points($summary['issued']) ?> issued</dd></div>
</dl>

<section class="panel">
    <h2>Boxes claimed in the last 14 days</h2>
    <?= partial('chart', ['series' => $series]) ?>
</section>

<div class="split split-even">
    <section class="panel">
        <h2>Next claims to review</h2>
        <?php if ($pending === []): ?>
            <p class="empty">Nothing is waiting. Unusual claims will appear here.</p>
        <?php else: ?>
            <ul class="plain-list">
                <?php foreach ($pending as $claim): ?>
                    <li>
                        <div><strong><?= e($claim['name']) ?></strong><small class="block"><?= e($claim['flag_reason']) ?></small></div>
                        <span><?= points((int) $claim['points']) ?> points</span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p><a class="btn" href="<?= e(url('/owner/claims')) ?>">Review claims</a></p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Claim rate by product</h2>
        <?php if ($products === []): ?>
            <p class="empty">Add a product to start. <a href="<?= e(url('/owner/products')) ?>">Go to products</a></p>
        <?php else: ?>
            <div class="scroll">
                <table>
                    <thead><tr><th>Product</th><th class="num">Claimed</th><th>Share of active codes</th></tr></thead>
                    <tbody>
                    <?php foreach ($products as $product):
                        $activated = (int) $product['activated'];
                        $claimed = (int) $product['claimed'];
                        $share = $activated > 0 ? round($claimed / $activated * 100) : 0; ?>
                        <tr>
                            <td><?= e($product['name']) ?></td>
                            <td class="num"><?= $claimed ?> / <?= $activated ?></td>
                            <td class="meter"><progress max="100" value="<?= $share ?>"></progress> <span><?= $share ?>%</span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
