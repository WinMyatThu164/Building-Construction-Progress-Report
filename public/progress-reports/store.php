<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ProgressReportController.php';
require_once __DIR__ . '/../../app/controllers/AttachmentController.php';
require_once __DIR__ . '/../../app/helpers/progress_reports.php';

AuthMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$fields = ['project_id','building_id','report_type','report_date','completion_percentage','contact_information','notes','work_description','issues','recommendations'];
$formData = [];
foreach ($fields as $field) {
    $value = $_POST[$field] ?? '';
    $formData[$field] = is_scalar($value) ? trim((string) $value) : '';
}
$adminId = (int) ($_SESSION['admin_id'] ?? 0);
$csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null;

try {
    $progressController = new ProgressReportController($pdo);
    $attachmentController = new AttachmentController($pdo);
    $validatedFiles = $attachmentController->validateFiles(
        $_FILES['attachments'] ?? []
    );

    $pdo->beginTransaction();
    $reportId = $progressController->create($_POST, $adminId, $csrfToken);

    if ($validatedFiles !== []) {
        $attachmentController->storeValidatedFiles(
            $reportId,
            $validatedFiles
        );
    }

    $pdo->commit();
    progressStoreFlash('success', 'progress_created');
    header('Location: /progress-reports/view.php?id=' . $reportId);
    exit;
} catch (InvalidArgumentException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['progress_create_data'] = $formData;
    $_SESSION['progress_create_error'] = $exception->getMessage();
} catch (RuntimeException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['progress_create_data'] = $formData;
    $_SESSION['progress_create_error'] = $exception->getMessage() === 'invalid_csrf_token'
        ? 'invalid_csrf_token'
        : 'progress_operation_failed';
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Progress report creation failed: ' . $exception->getMessage());
    $_SESSION['progress_create_data'] = $formData;
    $_SESSION['progress_create_error'] = 'progress_operation_failed';
}

header('Location: /progress-reports/create.php');
exit;
