<section class="panel narrow">
    <h1>Create your account</h1>
    <p>One account per person. Your mobile number is how the factory confirms who you are when you collect a reward.</p>
    <form method="post" action="<?= e(url('/register')) ?>" class="stack">
        <?= csrf_field() ?>
        <label>Full name
            <input name="name" value="<?= e($old['name'] ?? '') ?>" autocomplete="name" minlength="2" maxlength="80" required autofocus>
        </label>
        <label>Mobile number
            <input type="tel" name="phone" value="<?= e($old['phone'] ?? '') ?>" autocomplete="tel" placeholder="98765 43210" required>
        </label>
        <label>Email
            <input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" maxlength="190" required>
        </label>
        <label>Password
            <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
            <small>At least 8 characters.</small>
        </label>
        <button class="btn btn-big">Create account</button>
    </form>
    <p>Already registered? <a href="<?= e(url('/login')) ?>">Sign in</a></p>
</section>
