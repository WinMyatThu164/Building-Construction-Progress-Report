<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';

AuthMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid security token.');
}

$inspectionId = filter_var(
    $_POST['inspection_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$inspectionId || $inspectionId < 1) {
    http_response_code(422);
    exit('Invalid inspection ID.');
}

try {
    $pdo->beginTransaction();

    $inspectionStmt = $pdo->prepare("
        SELECT id, project_id
        FROM site_inspections
        WHERE id = :id
        FOR UPDATE
    ");
    $inspectionStmt->execute(['id' => $inspectionId]);
    $inspection = $inspectionStmt->fetch(PDO::FETCH_ASSOC);

    if (!$inspection) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Inspection not found.');
    }

    $observationStmt = $pdo->prepare("
        DELETE FROM site_observations
        WHERE inspection_id = :inspection_id
    ");
    $observationStmt->execute(['inspection_id' => $inspectionId]);

    $deleteStmt = $pdo->prepare("
        DELETE FROM site_inspections
        WHERE id = :id
    ");
    $deleteStmt->execute(['id' => $inspectionId]);

    $pdo->commit();

    header(
        'Location: /inspections/index.php?project_id=' .
        (int)$inspection['project_id'] . '&deleted=1'
    );
    exit;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Inspection Delete Error: ' . $e->getMessage());

    http_response_code(500);
    exit('Inspection could not be deleted.');
}
