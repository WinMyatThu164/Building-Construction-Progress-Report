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

$projectId = filter_var($_POST['project_id'] ?? null, FILTER_VALIDATE_INT);
$inspectionDate = trim((string)($_POST['inspection_date'] ?? ''));
$inspectorName = trim((string)($_POST['inspector_name'] ?? ''));
$inspectionStatus = $_POST['inspection_status'] ?? '';
$generalNotes = trim((string)($_POST['general_notes'] ?? ''));
$observations = $_POST['observations'] ?? [];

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

/* Validate uploaded files */

$uploadedFiles = [];

if (isset($_FILES['attachments'])) {
    $files = $_FILES['attachments'];

    if (!is_array($files['name'] ?? null)) {
        fail('Invalid attachment data.');
    }

    if (count($files['name']) > 10) {
        fail('Maximum 10 files are allowed.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($files['name'] as $index => $originalName) {
        $error = $files['error'][$index] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($error !== UPLOAD_ERR_OK) {
            fail('File upload failed.');
        }

        $tmpName = $files['tmp_name'][$index];
        $fileSize = (int)$files['size'][$index];

        if (!is_uploaded_file($tmpName)) {
            fail('Invalid uploaded file.');
        }

        if ($fileSize <= 0 || $fileSize > 5 * 1024 * 1024) {
            fail('Each file must be under 5 MB.');
        }

        $mime = $finfo->file($tmpName);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf'
        ];

        if (!isset($allowedTypes[$mime])) {
            fail('Only JPG, PNG and PDF files are allowed.');
        }

        $uploadedFiles[] = [
            'tmp_name' => $tmpName,
            'file_name' => basename((string)$originalName),
            'file_type' => $mime,
            'file_size' => $fileSize,
            'extension' => $allowedTypes[$mime]
        ];
    }
}

$adminId = (int)$_SESSION['admin_id'];

$uploadDirectory = __DIR__ . '/../uploads/documents';

if (!is_dir($uploadDirectory) &&
    !mkdir($uploadDirectory, 0755, true)) {
    fail('Upload directory could not be created.', 500);
}

$movedFiles = [];

try {
    $pdo->beginTransaction();

    $projectStmt = $pdo->prepare("
        SELECT id FROM projects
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

    /* Save attachment files and database records */

    $attachmentStmt = $pdo->prepare("
        INSERT INTO attachments (
            project_id,
            inspection_id,
            file_name,
            stored_name,
            file_path,
            file_type,
            file_size,
            uploaded_by
        ) VALUES (
            :project_id,
            :inspection_id,
            :file_name,
            :stored_name,
            :file_path,
            :file_type,
            :file_size,
            :uploaded_by
        )
    ");

    foreach ($uploadedFiles as $file) {
        $storedName = bin2hex(random_bytes(16))
            . '.' . $file['extension'];

        $destination = $uploadDirectory . '/' . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('File could not be saved.');
        }

        $movedFiles[] = $destination;

        $attachmentStmt->execute([
            'project_id' => $projectId,
            'inspection_id' => $inspectionId,
            'file_name' => $file['file_name'],
            'stored_name' => $storedName,
            'file_path' => 'uploads/documents/' . $storedName,
            'file_type' => $file['file_type'],
            'file_size' => $file['file_size'],
            'uploaded_by' => $adminId
        ]);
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

    foreach ($movedFiles as $filePath) {
        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    error_log('Inspection Store Error: ' . $e->getMessage());

    http_response_code(500);
    exit('Inspection could not be saved.');
}
