<?php
declare(strict_types=1);

function buildingFloorDisplayName(array $floor): string
{
    $number = (int) ($floor['floor_number'] ?? -1);
    $name = trim((string) ($floor['floor_name'] ?? ''));

    $standardNames = [
        0 => ['Ground Floor', 'ground_floor'],
        1 => ['First Floor', 'first_floor'],
        2 => ['Second Floor', 'second_floor'],
        3 => ['Third Floor', 'third_floor'],
        4 => ['Fourth Floor', 'fourth_floor'],
    ];

    if (isset($standardNames[$number]) && $name === $standardNames[$number][0]) {
        return __t($standardNames[$number][1]);
    }

    if ($number > 3 && $name === 'Floor ' . $number) {
        return sprintf(__t('numbered_floor'), $number);
    }

    return $name !== ''
        ? $name
        : sprintf(__t('numbered_floor'), $number);
}
