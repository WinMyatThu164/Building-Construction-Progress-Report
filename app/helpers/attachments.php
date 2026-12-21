<?php
declare(strict_types=1);

function attachmentEscape(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function attachmentFileSize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }

    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1) . ' KB';
    }

    return number_format($bytes / 1048576, 2) . ' MB';
}

function attachmentStoreFlash(string $type, string $key): void
{
    $_SESSION['attachment_flash'] = [
        'type' => $type,
        'key' => $key,
    ];
}

function attachmentTakeFlash(): ?array
{
    $flash = $_SESSION['attachment_flash'] ?? null;
    unset($_SESSION['attachment_flash']);

    return is_array($flash) ? $flash : null;
}
