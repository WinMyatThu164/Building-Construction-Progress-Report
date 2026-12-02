<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /projects/index.php');
    exit;
}

$projectId = filter_input(
    INPUT_POST,
    'project_id',
    FILTER_VALIDATE_INT
);

$csrfToken = $_POST['csrf_token'] ?? '';

if (!$projectId || $projectId < 1) {
    header('Location: /projects/index.php');
    exit;
}

// Verify CSRF
if (
    !is_string($csrfToken) ||
    empty($_SESSION['workflow_csrf']) ||
    !hash_equals($_SESSION['workflow_csrf'], $csrfToken)
) {
    http_response_code(403);
    exit('Security verification failed. Please go back and try again.');
}

// Workflow sequence
$workflow = [
    'collect_store' => 'refine',
    'refine' => 'report_analyze',
    'report_analyze' => 'make_decision'
];

try {

    $pdo->beginTransaction();

    // Lock project record
    $stmt = $pdo->prepare("
        SELECT id, workflow_status
        FROM projects
        WHERE id = :id
        FOR UPDATE
    ");

    $stmt->execute([
        'id' => $projectId
    ]);

    $project = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$project) {
        $pdo->rollBack();

        header('Location: /projects/index.php?notfound=1');
        exit;
    }

    $currentStatus = $project['workflow_status'];

    // Support projects created before workflow update
    if ($currentStatus === 'draft') {
        $currentStatus = 'collect_store';
    }

    // Check next workflow stage
    if (!isset($workflow[$currentStatus])) {

        $pdo->rollBack();

        header(
            'Location: /projects/show.php?id=' .
            $projectId .
            '&workflow_error=1'
        );

        exit;
    }

    $nextStatus = $workflow[$currentStatus];

    // Update workflow
    $update = $pdo->prepare("
        UPDATE projects
        SET workflow_status = :workflow_status
        WHERE id = :id
    ");

    $update->execute([
        'workflow_status' => $nextStatus,
        'id' => $projectId
    ]);

    $pdo->commit();

    header(
        'Location: /projects/show.php?id=' .
        $projectId .
        '&workflow_updated=1'
    );

    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'BCMS Workflow Error: ' . $e->getMessage()
    );

    header(
        'Location: /projects/show.php?id=' .
        $projectId .
        '&workflow_error=1'
    );

    exit;
}
