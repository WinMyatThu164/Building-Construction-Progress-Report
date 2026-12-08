<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';

AuthMiddleware::check();

function fail(string $message, int $status = 422): never
{
    http_response_code($status);
    exit($message);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /projects/index.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    fail('Invalid security token.', 403);
}

$inspectionId = filter_var(
    $_POST['inspection_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$inspectionId || $inspectionId < 1) {
    fail('Invalid inspection ID.');
}

$inspectionDate = trim((string)($_POST['inspection_date'] ?? ''));
$inspectorName = trim((string)($_POST['inspector_name'] ?? ''));
$inspectionStatus = $_POST['inspection_status'] ?? '';
$generalNotes = trim((string)($_POST['general_notes'] ?? ''));
$observations = $_POST['observations'] ?? [];

$date = DateTime::createFromFormat('!Y-m-d', $inspectionDate);

if (!$date || $date->format('Y-m-d') !== $inspectionDate) {
    fail('Invalid inspection date.');
}

if ($inspectorName === '' || mb_strlen($inspectorName) > 150) {
    fail('Invalid inspector name.');
}

if (!in_array($inspectionStatus, [
    'pending',
    'completed',
    'needs_attention'
], true)) {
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

    if (!in_array($type, [
        'site_condition',
        'issue',
        'finding'
    ], true)) {
        fail('Invalid observation type.');
    }

    if (!in_array($status, [
        'open',
        'in_progress',
        'resolved'
    ], true)) {
        fail('Invalid resolution status.');
    }

    if ($title === '' || mb_strlen($title) > 255) {
        fail('Invalid observation title.');
    }

    if (
        $description === '' ||
        mb_strlen($description) > 10000 ||
        mb_strlen($recommendation) > 10000
    ) {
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

try {

    $pdo->beginTransaction();

    $checkStmt = $pdo->prepare("
        SELECT id, project_id
        FROM site_inspections
        WHERE id = :id
        FOR UPDATE
    ");

    $checkStmt->execute([
        'id' => $inspectionId
    ]);

    $inspection = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$inspection) {
        throw new RuntimeException('Inspection not found.');
    }

    $updateStmt = $pdo->prepare("
        UPDATE site_inspections
        SET
            inspection_date = :inspection_date,
            inspector_name = :inspector_name,
            inspection_status = :inspection_status,
            general_notes = :general_notes
        WHERE id = :id
    ");

    $updateStmt->execute([
        'inspection_date' => $inspectionDate,
        'inspector_name' => $inspectorName,
        'inspection_status' => $inspectionStatus,
        'general_notes' => $generalNotes !== ''
            ? $generalNotes
            : null,
        'id' => $inspectionId
    ]);

    // Replace existing observations with submitted observations.
    $deleteStmt = $pdo->prepare("
        DELETE FROM site_observations
        WHERE inspection_id = :inspection_id
    ");

    $deleteStmt->execute([
        'inspection_id' => $inspectionId
    ]);

    if ($validatedObservations !== []) {

        $insertStmt = $pdo->prepare("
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

            $insertStmt->execute([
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
        'Location: /inspections/show.php?id=' .
        $inspectionId . '&updated=1'
    );
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Inspection Update Error: ' . $e->getMessage());

    http_response_code(500);
    exit('Inspection could not be updated.');
}
