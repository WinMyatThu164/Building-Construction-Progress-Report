<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ProgressReportController.php';
require_once __DIR__ . '/../../app/helpers/progress_reports.php';

AuthMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$idValue = $_POST['report_id'] ?? null;
$id = is_scalar($idValue) ? filter_var((string) $idValue, FILTER_VALIDATE_INT) : false;
$csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;

try {
    if ($id === false || $id <= 0) {
        throw new InvalidArgumentException('progress_report_not_found');
    }
    $controller = new ProgressReportController($pdo);
    $controller->delete((int) $id, $csrfToken);
    progressStoreFlash('success', 'progress_deleted');
} catch (InvalidArgumentException $exception) {
    progressStoreFlash('error', $exception->getMessage());
} catch (Throwable $exception) {
    error_log('Progress report deletion failed: ' . $exception->getMessage());
    progressStoreFlash('error', 'progress_operation_failed');
}

header('Location: /progress-reports/index.php');
exit;
