<h1>Hello, <?= e(strtok($user['name'], ' ')) ?></h1>
<div class="split">
    <section class="slip" aria-labelledby="claim-title">
        <h2 id="claim-title">Claim a box</h2>
        <?php if ($result !== null && $result['status'] === 'approved'): ?>
            <div class="stamp stamp-good" role="status">
                <strong>+<?= points($result['points']) ?> points</strong>
                <span><?= e($result['product']) ?> added to your account</span>
            </div>
        <?php elseif ($result !== null && $result['status'] === 'pending'): ?>
            <div class="stamp stamp-warn" role="status">
                <strong>Held for review</strong>
                <span><?= points($result['points']) ?> points for your <?= e($result['product']) ?> will appear after the factory checks this claim. You do not need to enter the code again.</span>
            </div>
        <?php elseif ($result !== null): ?>
            <div class="stamp stamp-bad" role="alert">
                <strong>Not added</strong>
                <span><?= e($result['message']) ?></span>
            </div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/claim')) ?>">
            <?= csrf_field() ?>
            <label for="code">Code from inside your box</label>
            <input id="code" class="code-input" name="code" value="<?= e($code) ?>" placeholder="XXXX-XXXX-XXXX"
                   maxlength="20" autocomplete="off" autocapitalize="characters" spellcheck="false" required data-code>
            <button class="btn btn-big">Add points</button>
        </form>
    </section>

    <section class="panel balance" aria-labelledby="balance-title">
        <h2 id="balance-title">Your points</h2>
        <p class="big"><?= points($balance) ?></p>
        <?php if ($waiting > 0): ?>
            <p class="note"><?= points($waiting) ?> more points are waiting for review.</p>
        <?php endif; ?>
        <div class="tier">
            <p><span class="medal medal-<?= e(strtolower($tier['name'])) ?>" aria-hidden="true"></span><?= e($tier['name']) ?> member</p>
            <?php if ($tier['next'] !== null): ?>
                <progress max="<?= $tier['ceiling'] - $tier['floor'] ?>" value="<?= $tier['earned'] - $tier['floor'] ?>">
                    <?= $tier['earned'] ?> of <?= $tier['ceiling'] ?>
                </progress>
                <small>Earn <?= points($tier['needed']) ?> more points from boxes to reach <?= e($tier['next']) ?>.</small>
            <?php else: ?>
                <small>You have reached the highest level.</small>
            <?php endif; ?>
        </div>
        <?php if ($nextReward !== null): ?>
            <p><?= points((int) $nextReward['points_cost'] - $balance) ?> points to go for <a href="<?= e(url('/rewards')) ?>"><?= e($nextReward['name']) ?></a>.</p>
        <?php else: ?>
            <p><a href="<?= e(url('/rewards')) ?>">See what you can redeem</a></p>
        <?php endif; ?>
    </section>
</div>

<section class="panel">
    <h2>Recent boxes</h2>
    <?= partial('claim_table', ['claims' => $claims]) ?>
</section>
