<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';

AuthMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /projects/index.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid security token.');
}

$projectId = filter_var(
    $_POST['project_id'] ?? null,
    FILTER_VALIDATE_INT
);

$progressDate = trim((string)($_POST['progress_date'] ?? ''));
$percentage = $_POST['progress_percentage'] ?? '';
$description = trim((string)($_POST['progress_description'] ?? ''));
$remarks = trim((string)($_POST['progress_remarks'] ?? ''));

if (!$projectId || $projectId < 1) {
    exit('Invalid project ID.');
}

$date = DateTime::createFromFormat('!Y-m-d', $progressDate);

if (!$date || $date->format('Y-m-d') !== $progressDate) {
    exit('Invalid progress date.');
}

if (!is_numeric($percentage)) {
    exit('Invalid progress percentage.');
}

$percentage = (float)$percentage;

if ($percentage < 0 || $percentage > 100) {
    exit('Progress percentage must be between 0 and 100.');
}

if (mb_strlen($description) > 10000 || mb_strlen($remarks) > 10000) {
    exit('Description or remarks are too long.');
}

$adminId = (int)$_SESSION['admin_id'];

try {
    $pdo->beginTransaction();

    $projectStmt = $pdo->prepare("
        SELECT id
        FROM projects
        WHERE id = :id
        FOR UPDATE
    ");

    $projectStmt->execute(['id' => $projectId]);

    if (!$projectStmt->fetch()) {
        throw new RuntimeException('Project not found.');
    }

    $insertStmt = $pdo->prepare("
        INSERT INTO progress_records (
            project_id,
            progress_date,
            progress_percentage,
            progress_description,
            progress_remarks,
            created_by
        ) VALUES (
            :project_id,
            :progress_date,
            :progress_percentage,
            :progress_description,
            :progress_remarks,
            :created_by
        )
    ");

    $insertStmt->execute([
        'project_id' => $projectId,
        'progress_date' => $progressDate,
        'progress_percentage' => $percentage,
        'progress_description' => $description !== '' ? $description : null,
        'progress_remarks' => $remarks !== '' ? $remarks : null,
        'created_by' => $adminId
    ]);

    $updateStmt = $pdo->prepare("
        UPDATE projects
        SET completion_percentage = :percentage,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
    ");

    $updateStmt->execute([
        'percentage' => $percentage,
        'id' => $projectId
    ]);

    $pdo->commit();

    header(
        'Location: /projects/show.php?id=' .
        $projectId . '&progress_saved=1'
    );
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Progress Store Error: ' . $e->getMessage());

    http_response_code(500);
    echo 'Progress record could not be saved.';
    exit;
}
