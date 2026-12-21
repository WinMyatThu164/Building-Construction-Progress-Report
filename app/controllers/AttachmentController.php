<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/Attachment.php';
require_once __DIR__ . '/../helpers/csrf.php';

class AttachmentController
{
    private Attachment $attachmentModel;

    private const MAX_FILE_SIZE = 10485760;

    private const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    public function __construct(private PDO $pdo)
    {
        $this->attachmentModel = new Attachment($pdo);
    }

    public function getReports(): array
    {
        return $this->attachmentModel->getReports();
    }

    public function getList(array $filters, int $page, int $pageSize = 15): array
    {
        $page = max(1, $page);
        $total = $this->attachmentModel->countList($filters);
        $pages = max(1, (int) ceil($total / $pageSize));
        $page = min($page, $pages);

        return [
            'attachments' => $this->attachmentModel->getList(
                $filters,
                $pageSize,
                ($page - 1) * $pageSize
            ),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function find(int $id): ?array
    {
        return $id > 0 ? $this->attachmentModel->findById($id) : null;
    }

    public function getByReportId(int $reportId): array
    {
        return $reportId > 0
            ? $this->attachmentModel->getByReportId($reportId)
            : [];
    }

    public function validateFiles(mixed $files): array
    {
        if (!is_array($files)) {
            return [];
        }

        $names = $files['name'] ?? null;
        $types = $files['type'] ?? null;
        $tmpNames = $files['tmp_name'] ?? null;
        $errors = $files['error'] ?? null;
        $sizes = $files['size'] ?? null;

        if (!is_array($names)) {
            if (
                isset($files['tmp_name'])
                && is_string($files['tmp_name'])
            ) {
                $names = [$files['name'] ?? ''];
                $tmpNames = [$files['tmp_name']];
                $errors = [$files['error'] ?? UPLOAD_ERR_OK];
                $sizes = [$files['size'] ?? 0];
            } else {
                return [];
            }
        }

        $validated = [];

        foreach ($names as $index => $name) {
            $file = [
                'name' => (string) $name,
                'tmp_name' => (string) ($tmpNames[$index] ?? ''),
                'error' => (int) ($errors[$index] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int) ($sizes[$index] ?? 0),
            ];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException(
                    $file['error'] === UPLOAD_ERR_INI_SIZE
                    || $file['error'] === UPLOAD_ERR_FORM_SIZE
                        ? 'invalid_attachment_size'
                        : 'invalid_upload'
                );
            }

            $validated[] = $this->validateIntegratedFile($file);
        }

        return $validated;
    }

    public function storeValidatedFiles(
        int $reportId,
        array $validatedFiles
    ): void {
        if (
            $reportId <= 0
            || !$this->attachmentModel->reportExists($reportId)
        ) {
            throw new InvalidArgumentException('invalid_progress_report');
        }

        $storageDirectory = APP_ROOT . '/storage/attachments';

        if (
            !is_dir($storageDirectory)
            && !mkdir($storageDirectory, 0700, true)
        ) {
            throw new RuntimeException('attachment_storage_error');
        }

        $storedPaths = [];

        try {
            foreach ($validatedFiles as $file) {
                $storedName = bin2hex(random_bytes(16)) . '.' . $file['extension'];
                $storedPath = APP_ROOT . '/storage/attachments/' . $storedName;

                if (!move_uploaded_file($file['tmp_name'], $storedPath)) {
                    throw new RuntimeException('attachment_storage_error');
                }

                $storedPaths[] = $storedPath;

                $this->attachmentModel->create([
                    'progress_report_id' => $reportId,
                    'file_name' => mb_substr($file['original_name'], 0, 255),
                    'file_path' => $storedPath,
                    'file_type' => $file['mime'],
                    'file_size' => $file['size'],
                ]);
            }
        } catch (Throwable $exception) {
            foreach ($storedPaths as $storedPath) {
                @unlink($storedPath);
            }
            throw $exception;
        }
    }

    public function upload(array $file, mixed $reportId, ?string $csrfToken): int
    {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('invalid_csrf_token');
        }

        $reportId = $this->parsePositiveId($reportId);

        if (
            $reportId === null
            || !$this->attachmentModel->reportExists($reportId)
        ) {
            throw new InvalidArgumentException('invalid_progress_report');
        }

        $this->validateUploadArray($file);

        if (!is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException('invalid_upload');
        }

        $size = (int) $file['size'];

        if ($size <= 0 || $size > self::MAX_FILE_SIZE) {
            throw new InvalidArgumentException('invalid_attachment_size');
        }

        $originalName = basename((string) $file['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if ($originalName === '' || $extension === '') {
            throw new InvalidArgumentException('invalid_attachment_name');
        }

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

        if (!in_array($extension, $allowedExtensions, true)) {
            throw new InvalidArgumentException('invalid_attachment_type');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (
            !is_string($mimeType)
            || !isset(self::ALLOWED_TYPES[$mimeType])
        ) {
            throw new InvalidArgumentException('invalid_attachment_type');
        }

        $mimeExtension = self::ALLOWED_TYPES[$mimeType];

        if (
            $mimeExtension === 'jpg'
            && !in_array($extension, ['jpg', 'jpeg'], true)
        ) {
            throw new InvalidArgumentException('invalid_attachment_type');
        }

        if ($mimeExtension !== 'jpg' && $extension !== $mimeExtension) {
            throw new InvalidArgumentException('invalid_attachment_type');
        }

        $storageDirectory = APP_ROOT . '/storage/attachments';

        if (!is_dir($storageDirectory) && !mkdir($storageDirectory, 0700, true)) {
            throw new RuntimeException('attachment_storage_error');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $mimeExtension;
        $storedPath = $storageDirectory . '/' . $storedName;

        if (!move_uploaded_file($file['tmp_name'], $storedPath)) {
            throw new RuntimeException('attachment_storage_error');
        }

        try {
            $attachmentId = $this->attachmentModel->create([
                'progress_report_id' => $reportId,
                'file_name' => mb_substr($originalName, 0, 255),
                'file_path' => $storedPath,
                'file_type' => $mimeType,
                'file_size' => $size,
            ]);
        } catch (Throwable $exception) {
            @unlink($storedPath);
            throw $exception;
        }

        return $attachmentId;
    }

    public function delete(int $id, ?string $csrfToken): bool
    {
        if (!verifyCsrfToken($csrfToken)) {
            throw new RuntimeException('invalid_csrf_token');
        }

        $attachment = $id > 0
            ? $this->attachmentModel->findById($id)
            : null;

        if ($attachment === null) {
            throw new InvalidArgumentException('attachment_not_found');
        }

        $deleted = $this->attachmentModel->delete($id);

        if ($deleted) {
            $storageRoot = realpath(APP_ROOT . '/storage/attachments');
            $storedPath = realpath((string) $attachment['file_path']);

            if (
                $storageRoot !== false
                && $storedPath !== false
                && str_starts_with($storedPath, $storageRoot . DIRECTORY_SEPARATOR)
            ) {
                @unlink($storedPath);
            }
        }

        return $deleted;
    }

    public function getSafeFile(array $attachment): ?array
    {
        $storageRoot = realpath(APP_ROOT . '/storage/attachments');
        $storedPath = realpath((string) $attachment['file_path']);

        if (
            $storageRoot === false
            || $storedPath === false
            || !str_starts_with(
                $storedPath,
                $storageRoot . DIRECTORY_SEPARATOR
            )
            || !is_file($storedPath)
        ) {
            return null;
        }

        return [
            'path' => $storedPath,
            'mime' => (string) $attachment['file_type'],
        ];
    }

    private function validateIntegratedFile(array $file): array
    {
        if (
            $file['name'] === ''
            || $file['tmp_name'] === ''
            || !is_uploaded_file($file['tmp_name'])
        ) {
            throw new InvalidArgumentException('invalid_upload');
        }

        $size = (int) $file['size'];

        if ($size <= 0 || $size > self::MAX_FILE_SIZE) {
            throw new InvalidArgumentException('invalid_attachment_size');
        }

        $originalName = basename($file['name']);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

        if (
            $originalName === ''
            || $extension === ''
            || !in_array($extension, $allowedExtensions, true)
        ) {
            throw new InvalidArgumentException('invalid_attachment_type');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (
            !is_string($mimeType)
            || !isset(self::ALLOWED_TYPES[$mimeType])
        ) {
            throw new InvalidArgumentException('invalid_attachment_type');
        }

        $mimeExtension = self::ALLOWED_TYPES[$mimeType];

        if (
            ($mimeExtension === 'jpg'
                && !in_array($extension, ['jpg', 'jpeg'], true))
            || ($mimeExtension !== 'jpg' && $extension !== $mimeExtension)
        ) {
            throw new InvalidArgumentException('invalid_attachment_type');
        }

        return [
            'tmp_name' => $file['tmp_name'],
            'original_name' => mb_substr($originalName, 0, 255),
            'extension' => $mimeExtension,
            'mime' => $mimeType,
            'size' => $size,
        ];
    }

    private function validateUploadArray(array $file): void
    {
        if (
            !isset($file['tmp_name'], $file['name'], $file['size'])
            || !is_string($file['tmp_name'])
            || !is_string($file['name'])
            || !is_int($file['size'])
        ) {
            throw new InvalidArgumentException('invalid_upload');
        }

        if (
            (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)
            !== UPLOAD_ERR_OK
        ) {
            throw new InvalidArgumentException(
                (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)
                === UPLOAD_ERR_INI_SIZE
                    || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE)
                    === UPLOAD_ERR_FORM_SIZE
                        ? 'invalid_attachment_size'
                        : 'invalid_upload'
            );
        }
    }

    private function parsePositiveId(mixed $value): ?int
    {
        if (!is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        if (!preg_match('/^[1-9]\d*$/D', $value)) {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT);

        return $id !== false && $id > 0 ? $id : null;
    }
}
