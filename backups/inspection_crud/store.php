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

$inspectionDate = trim((string)($_POST['inspection_date'] ?? ''));
$inspectorName = trim((string)($_POST['inspector_name'] ?? ''));
$inspectionStatus = $_POST['inspection_status'] ?? '';
$generalNotes = trim((string)($_POST['general_notes'] ?? ''));
$observations = $_POST['observations'] ?? [];

function fail(string $message): never
{
    http_response_code(422);
    exit($message);
}

if (!$projectId || $projectId < 1) {
    fail('Invalid project ID.');
}

$date = DateTime::createFromFormat('!Y-m-d', $inspectionDate);

if (!$date || $date->format('Y-m-d') !== $inspectionDate) {
    fail('Invalid inspection date.');
}

if ($inspectorName === '' || mb_strlen($inspectorName) > 150) {
    fail('Invalid inspector name.');
}

if (!in_array(
    $inspectionStatus,
    ['pending', 'completed', 'needs_attention'],
    true
)) {
    fail('Invalid inspection status.');
}

if (mb_strlen($generalNotes) > 10000) {
    fail('General notes are too long.');
}

if (!is_array($observations) || count($observations) > 50) {
    fail('Invalid observations.');
}

$validatedObservations = [];

foreach ($observations as $observation) {
    if (!is_array($observation)) {
        fail('Invalid observation.');
    }

    $type = $observation['type'] ?? '';
    $status = $observation['status'] ?? '';
    $title = trim((string)($observation['title'] ?? ''));
    $description = trim((string)($observation['description'] ?? ''));
    $recommendation = trim((string)($observation['recommendation'] ?? ''));

    if (!in_array($type, ['site_condition', 'issue', 'finding'], true)) {
        fail('Invalid observation type.');
    }

    if (!in_array($status, ['open', 'in_progress', 'resolved'], true)) {
        fail('Invalid resolution status.');
    }

    if ($title === '' || mb_strlen($title) > 255) {
        fail('Invalid observation title.');
    }

    if ($description === '' ||
        mb_strlen($description) > 10000 ||
        mb_strlen($recommendation) > 10000) {
        fail('Invalid observation description.');
    }

    $validatedObservations[] = [
        'type' => $type,
        'status' => $status,
        'title' => $title,
        'description' => $description,
        'recommendation' => $recommendation
    ];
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

    $inspectionStmt = $pdo->prepare("
        INSERT INTO site_inspections (
            project_id,
            inspection_date,
            inspector_name,
            inspection_status,
            general_notes,
            created_by
        ) VALUES (
            :project_id,
            :inspection_date,
            :inspector_name,
            :inspection_status,
            :general_notes,
            :created_by
        )
    ");

    $inspectionStmt->execute([
        'project_id' => $projectId,
        'inspection_date' => $inspectionDate,
        'inspector_name' => $inspectorName,
        'inspection_status' => $inspectionStatus,
        'general_notes' => $generalNotes !== '' ? $generalNotes : null,
        'created_by' => $adminId
    ]);

    $inspectionId = (int)$pdo->lastInsertId();

    if ($validatedObservations !== []) {
        $observationStmt = $pdo->prepare("
            INSERT INTO site_observations (
                inspection_id,
                observation_type,
                title,
                description,
                recommendation,
                resolution_status
            ) VALUES (
                :inspection_id,
                :observation_type,
                :title,
                :description,
                :recommendation,
                :resolution_status
            )
        ");

        foreach ($validatedObservations as $observation) {
            $observationStmt->execute([
                'inspection_id' => $inspectionId,
                'observation_type' => $observation['type'],
                'title' => $observation['title'],
                'description' => $observation['description'],
                'recommendation' => $observation['recommendation'] !== ''
                    ? $observation['recommendation']
                    : null,
                'resolution_status' => $observation['status']
            ]);
        }
    }

    $pdo->commit();

    header(
        'Location: /projects/show.php?id=' .
        $projectId . '&inspection_created=1'
    );
    exit;

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Inspection Store Error: ' . $e->getMessage());

    http_response_code(500);
    exit('Inspection could not be saved.');
}
