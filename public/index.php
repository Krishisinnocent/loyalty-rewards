<?php
/** Front controller: every page request passes through here. */
declare(strict_types=1);

ini_set('display_errors', '0');

require dirname(__DIR__) . '/src/bootstrap.php';

App\App::run();
