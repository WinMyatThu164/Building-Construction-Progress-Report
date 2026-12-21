<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/RoomController.php';
require_once __DIR__ . '/../../app/helpers/rooms.php';

AuthMiddleware::check();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$idValue = $_POST['room_id'] ?? null;
$id = is_scalar($idValue) ? filter_var((string) $idValue, FILTER_VALIDATE_INT) : false;

if ($id === false || $id <= 0) {
    roomStoreFlash('error', 'room_not_found');
    header('Location: /rooms/index.php');
    exit;
}

$formFields = [
    'building_id',
    'floor_id',
    'room_number',
    'room_name',
    'room_type',
    'room_area',
    'room_status',
];
$formData = [];

foreach ($formFields as $field) {
    $value = $_POST[$field] ?? '';
    $formData[$field] = is_scalar($value) ? trim((string) $value) : '';
}

$controller = new RoomController($pdo);
$csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
    ? $_POST['csrf_token']
    : null;

try {
    $controller->update((int) $id, $_POST, $csrfToken);
    roomStoreFlash('success', 'room_updated');
    header('Location: /rooms/view.php?id=' . (int) $id);
    exit;
} catch (InvalidArgumentException $exception) {
    $_SESSION['room_edit_state'][(int) $id] = [
        'data' => $formData,
        'error' => $exception->getMessage(),
    ];
    header('Location: /rooms/edit.php?id=' . (int) $id);
    exit;
} catch (RuntimeException $exception) {
    if ($exception->getMessage() !== 'invalid_csrf_token') {
        error_log('Room update failed: ' . $exception->getMessage());
    }

    $_SESSION['room_edit_state'][(int) $id] = [
        'data' => $formData,
        'error' => match ($exception->getMessage()) {
            'invalid_csrf_token' => 'invalid_csrf_token',
            'room_number_generation_failed' => 'room_number_generation_failed',
            default => 'room_operation_failed',
        },
    ];
    header('Location: /rooms/edit.php?id=' . (int) $id);
    exit;
} catch (Throwable $exception) {
    error_log('Room update failed: ' . $exception->getMessage());
    $_SESSION['room_edit_state'][(int) $id] = [
        'data' => $formData,
        'error' => 'room_operation_failed',
    ];
    header('Location: /rooms/edit.php?id=' . (int) $id);
    exit;
}
