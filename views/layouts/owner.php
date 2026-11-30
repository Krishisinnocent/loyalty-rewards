<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e($appName) ?> owner</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/box.svg')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="owner">
<a class="skip" href="#main">Skip to content</a>
<aside class="sidebar">
    <a class="brand" href="<?= e(url('/owner')) ?>"><?= partial('logo') ?><span><?= e($appName) ?></span></a>
    <nav aria-label="Owner">
        <?php
        $links = [
            '/owner' => ['Overview', 0],
            '/owner/claims' => ['Claims', $queue['claims'] ?? 0],
            '/owner/redemptions' => ['Redemptions', $queue['redemptions'] ?? 0],
            '/owner/batches' => ['Batches and codes', 0],
            '/owner/products' => ['Products', 0],
            '/owner/rewards' => ['Rewards', 0],
            '/owner/customers' => ['Customers', 0],
            '/owner/security' => ['Fraud monitor', 0],
            '/owner/activity' => ['Activity log', 0],
        ];
        foreach ($links as $href => [$label, $waiting]):
            $current = $path === $href
                || ($href === '/owner/batches' && strpos($path, '/owner/batches') === 0)
                || ($href === '/owner/customers' && $path === '/owner/customer');
            ?>
            <a href="<?= e(url($href)) ?>" <?= $current ? 'aria-current="page"' : '' ?>>
                <span><?= e($label) ?></span>
                <?php if ($waiting > 0): ?><span class="count" title="<?= $waiting ?> waiting"><?= $waiting ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <form method="post" action="<?= e(url('/logout')) ?>" class="signout">
        <?= csrf_field() ?>
        <button class="btn btn-ghost btn-small">Sign out</button>
    </form>
</aside>
<main id="main" class="workspace">
    <?= partial('flash') ?>
    <?= $content ?>
</main>
</body>
</html>
