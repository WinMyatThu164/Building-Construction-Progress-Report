<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/config/app.php';

$language = filter_input(
    INPUT_GET,
    'lang',
    FILTER_SANITIZE_STRING
) ?: '';

if (in_array($language, ['my', 'en'], true)) {
    $_SESSION['language'] = $language;
}

$redirect = $_SERVER['HTTP_REFERER'] ?? '/dashboard.php';
$parts = parse_url($redirect);
$isLocal = !isset($parts['host']) ||
    strcasecmp($parts['host'], $_SERVER['HTTP_HOST'] ?? '') === 0;

header('Location: ' . ($isLocal ? $redirect : '/dashboard.php'));
exit;
