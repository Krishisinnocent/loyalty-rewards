<section class="panel narrow">
    <h1>Sign in</h1>
    <form method="post" action="<?= e(url('/login')) ?>" class="stack">
        <?= csrf_field() ?>
        <label>Email
            <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="username" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="btn btn-big">Sign in</button>
    </form>
    <p>New here? <a href="<?= e(url('/register')) ?>">Create an account</a></p>
</section>
