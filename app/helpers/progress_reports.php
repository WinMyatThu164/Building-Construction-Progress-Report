<?php
declare(strict_types=1);

function progressEscape(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function progressTypeLabel(string $type): string
{
    return __t($type === 'monthly'
        ? 'progress_type_monthly'
        : 'progress_type_weekly');
}

function progressStatusLabel(float $percentage): array
{
    if ($percentage >= 100) {
        return ['completed', __t('progress_status_completed')];
    }

    if ($percentage <= 0) {
        return ['planning', __t('progress_status_planning')];
    }

    return ['ongoing', __t('progress_status_ongoing')];
}

function progressStoreFlash(string $type, string $key): void
{
    $_SESSION['progress_report_flash'] = [
        'type' => $type,
        'key' => $key,
    ];
}

function progressTakeFlash(): ?array
{
    $flash = $_SESSION['progress_report_flash'] ?? null;
    unset($_SESSION['progress_report_flash']);

    return is_array($flash) ? $flash : null;
}
