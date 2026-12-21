<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/AttachmentController.php';

AuthMiddleware::check();

$idValue = $_GET['id'] ?? null;
$id = is_scalar($idValue)
    ? filter_var((string) $idValue, FILTER_VALIDATE_INT)
    : false;

if ($id === false || $id <= 0) {
    http_response_code(404);
    exit;
}

$controller = new AttachmentController($pdo);
$attachment = $controller->find((int) $id);
$file = $attachment === null ? null : $controller->getSafeFile($attachment);

if (
    $file === null
    || !in_array(
        $file['mime'],
        ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
        true
    )
) {
    http_response_code(404);
    exit;
}

header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Type: ' . $file['mime']);
header('Content-Length: ' . (string) filesize($file['path']));
header('Content-Disposition: inline');

readfile($file['path']);
exit;
