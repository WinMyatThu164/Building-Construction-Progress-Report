<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::check();

$attachmentId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$attachmentId || $attachmentId < 1) {
    http_response_code(400);
    exit('Invalid attachment ID.');
}

// Find attachment
$stmt = $pdo->prepare("
    SELECT
        id,
        file_name,
        stored_name,
        file_type
    FROM attachments
    WHERE id = :id
    LIMIT 1
");

$stmt->execute(['id' => $attachmentId]);
$attachment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$attachment) {
    http_response_code(404);
    exit('Attachment not found.');
}

// Validate stored filename
$storedName = basename((string)$attachment['stored_name']);

if (!preg_match('/\A[a-f0-9]{32}\.(jpg|jpeg|png|pdf)\z/i', $storedName)) {
    http_response_code(400);
    exit('Invalid file.');
}

// Locate uploaded file
$uploadDirectory = realpath(__DIR__ . '/../uploads/documents');
$filePath = realpath(__DIR__ . '/../uploads/documents/' . $storedName);

if (
    $uploadDirectory === false ||
    $filePath === false ||
    dirname($filePath) !== $uploadDirectory ||
    !is_file($filePath)
) {
    http_response_code(404);
    exit('File not found.');
}

// Verify actual MIME type
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($filePath);

$allowedTypes = [
    'image/jpeg',
    'image/png',
    'application/pdf',
];

if (!in_array($mimeType, $allowedTypes, true)) {
    http_response_code(403);
    exit('Unsupported file type.');
}

// Download
$downloadName = basename((string)$attachment['file_name']);

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . filesize($filePath));
header(
    'Content-Disposition: attachment; filename="' .
    rawurlencode($downloadName) .
    '"'
);
header('X-Content-Type-Options: nosniff');

readfile($filePath);
exit;
