<div class="page-head"><h1>Rewards</h1></div>
<section class="panel">
    <h2>Add a reward</h2>
    <?= partial('reward_form', ['reward' => null]) ?>
</section>
<section class="panel">
    <h2>Catalogue</h2>
    <p>Untick Visible to hide a reward without losing its history.</p>
    <?php if ($rewards === []): ?><p class="empty">No rewards yet.</p><?php endif; ?>
    <?php foreach ($rewards as $reward): ?>
        <?= partial('reward_form', ['reward' => $reward]) ?>
    <?php endforeach; ?>
</section>
