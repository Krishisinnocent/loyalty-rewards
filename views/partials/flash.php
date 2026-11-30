<?php foreach (\App\Support\Session::pull('flash') ?? [] as [$type, $message]): ?>
    <div class="flash flash-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($message) ?></div>
<?php endforeach; ?>
