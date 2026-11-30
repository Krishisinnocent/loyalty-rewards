<?php
declare(strict_types=1);

// php -l checks one file at a time, so it misses clashes between a class and
// its parent. Loading every class does catch them.
test('every class loads and every route points to a real method', function (): void {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH . '/src/Controllers', FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        check(class_exists('App\\Controllers\\' . $file->getBasename('.php')), 'Cannot load ' . $file);
    }
    foreach (require BASE_PATH . '/src/routes.php' as $route => [$class, $method, $who]) {
        check(method_exists($class, $method), "$route points to a missing method");
        check(in_array($who, ['any', 'guest', 'customer', 'owner'], true), "$route has an unknown role");
        if (strpos($route, ' /owner') !== false) {
            equals('owner', $who, "$route must be owner only.");
        }
    }
});
