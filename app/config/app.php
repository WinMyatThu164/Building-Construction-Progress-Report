<?php
declare(strict_types=1);

define('APP_NAME', 'BCMS');
define('APP_URL', 'http://localhost:8080');
define('APP_ROOT', dirname(__DIR__, 2));

date_default_timezone_set('Asia/Yangon');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('BCMS_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}
