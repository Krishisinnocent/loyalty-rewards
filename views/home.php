<section class="hero">
    <div class="hero-text">
        <h1>Open the box. Enter the code. Collect your reward.</h1>
        <p class="lead">Every product from our factory carries its own code inside the packaging. Add it to your account and the points are yours.</p>
        <p class="actions">
            <?php if ($user === null): ?>
                <a class="btn btn-big" href="<?= e(url('/claim')) ?>">Claim a box</a>
                <a class="btn btn-quiet btn-big" href="<?= e(url('/register')) ?>">Create account</a>
            <?php elseif ($user['role'] === 'customer'): ?>
                <a class="btn btn-big" href="<?= e(url('/claim')) ?>">Claim a box</a>
            <?php else: ?>
                <a class="btn btn-big" href="<?= e(url('/owner')) ?>">Open owner panel</a>
            <?php endif; ?>
        </p>
    </div>
    <figure class="carton">
        <div class="tape" aria-hidden="true"></div>
        <div class="label">
            <p class="label-title">Reward code</p>
            <p class="label-code" aria-hidden="true"><span>XXXX</span><span>XXXX</span><span class="foil">&nbsp;</span></p>
            <p>Inside the lid, under the silver strip.</p>
        </div>
        <figcaption>Where to find your code</figcaption>
    </figure>
</section>

<section class="steps" aria-labelledby="how">
    <h2 id="how">How it works</h2>
    <ol>
        <li><h3>Find the code</h3><p>Open your box and scratch the strip inside the lid. Each code belongs to that one box.</p></li>
        <li><h3>Scan or type it</h3><p>Scan the square code with your phone camera, or type the 12 characters yourself.</p></li>
        <li><h3>Choose a reward</h3><p>Spend your points on a reward and collect it at the factory outlet with your voucher.</p></li>
    </ol>
</section>

<?php if ($rewards !== []): ?>
<section aria-labelledby="catalogue">
    <h2 id="catalogue">What your points can get</h2>
    <ul class="shelf">
        <?php foreach ($rewards as $reward): ?>
            <li>
                <strong class="cost"><?= points((int) $reward['points_cost']) ?> <small>points</small></strong>
                <h3><?= e($reward['name']) ?></h3>
                <p><?= e($reward['description']) ?></p>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
