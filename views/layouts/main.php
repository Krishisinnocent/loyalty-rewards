<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/box.svg')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="topbar">
    <div class="wrap topbar-row">
        <a class="brand" href="<?= e(url('/')) ?>"><?= partial('logo') ?><span><?= e($appName) ?></span></a>
        <nav class="topnav" aria-label="Main">
            <?php if ($user === null): ?>
                <a href="<?= e(url('/login')) ?>" <?= $path === '/login' ? 'aria-current="page"' : '' ?>>Sign in</a>
                <a class="btn btn-small" href="<?= e(url('/register')) ?>">Create account</a>
            <?php else: ?>
                <?php if ($user['role'] === 'customer'): ?>
                    <?php foreach (['/claim' => 'Claim a box', '/rewards' => 'Rewards', '/history' => 'History'] as $href => $label): ?>
                        <a href="<?= e(url($href)) ?>" <?= $path === $href || ($href === '/claim' && $path === '/dashboard') ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <a href="<?= e(url('/owner')) ?>">Owner panel</a>
                <?php endif; ?>
                <form method="post" action="<?= e(url('/logout')) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-quiet btn-small">Sign out</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main id="main" class="wrap page">
    <?= partial('flash') ?>
    <?= $content ?>
</main>
<footer class="footer">
    <div class="wrap">One code per box. Points are added once and cannot be transferred.</div>
</footer>
</body>
</html>
