<?php
declare(strict_types=1);

function roomEscape(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function roomTypeLabel(string $type): string
{
    $key = 'room_type_' . $type;

    return __t($key);
}

function roomStatusLabel(string $status): string
{
    $key = 'room_status_' . $status;

    return __t($key);
}

function roomNameDisplay(mixed $name): string
{
    $name = trim((string) ($name ?? ''));

    return $name === '' ? __t('not_specified') : $name;
}

function roomDisplayLabel(array $room): string
{
    $number = trim((string) ($room['room_number'] ?? ''));

    return $number . ' - ' . roomNameDisplay($room['room_name'] ?? null);
}

function roomTakeFlash(): ?array
{
    $flash = $_SESSION['room_flash'] ?? null;
    unset($_SESSION['room_flash']);

    return is_array($flash) ? $flash : null;
}

function roomStoreFlash(string $type, string $key): void
{
    $_SESSION['room_flash'] = [
        'type' => $type,
        'key' => $key,
    ];
}
