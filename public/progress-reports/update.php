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
if ($id === false || $id <= 0) {
    progressStoreFlash('error', 'progress_report_not_found');
    header('Location: /progress-reports/index.php');
    exit;
}
$fields = ['project_id','building_id','report_type','report_date','completion_percentage','contact_information','notes','work_description','issues','recommendations'];
$formData = [];
foreach ($fields as $field) {
    $value = $_POST[$field] ?? '';
    $formData[$field] = is_scalar($value) ? trim((string) $value) : '';
}
$csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;

try {
    $controller = new ProgressReportController($pdo);
    $controller->update((int) $id, $_POST, $csrfToken);
    progressStoreFlash('success', 'progress_updated');
    header('Location: /progress-reports/view.php?id=' . (int) $id);
} catch (InvalidArgumentException $exception) {
    $_SESSION['progress_edit_state'][(int) $id] = ['data' => $formData, 'error' => $exception->getMessage()];
    header('Location: /progress-reports/edit.php?id=' . (int) $id);
} catch (Throwable $exception) {
    error_log('Progress report update failed: ' . $exception->getMessage());
    $_SESSION['progress_edit_state'][(int) $id] = ['data' => $formData, 'error' => 'progress_operation_failed'];
    header('Location: /progress-reports/edit.php?id=' . (int) $id);
}
exit;
