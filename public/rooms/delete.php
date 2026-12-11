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
$csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
    ? $_POST['csrf_token']
    : null;

try {
    if ($id === false || $id <= 0) {
        throw new InvalidArgumentException('room_not_found');
    }

    $controller = new RoomController($pdo);
    $controller->delete((int) $id, $csrfToken);
    roomStoreFlash('success', 'room_deleted');
} catch (InvalidArgumentException $exception) {
    roomStoreFlash('error', $exception->getMessage() === 'room_not_found'
        ? 'room_not_found'
        : 'room_delete_error');
} catch (RuntimeException $exception) {
    if ($exception->getMessage() !== 'invalid_csrf_token') {
        error_log('Room deletion failed: ' . $exception->getMessage());
    }

    roomStoreFlash('error', $exception->getMessage() === 'invalid_csrf_token'
        ? 'invalid_csrf_token'
        : 'room_delete_error');
} catch (Throwable $exception) {
    error_log('Room deletion failed: ' . $exception->getMessage());
    roomStoreFlash('error', 'room_delete_error');
}

header('Location: /rooms/index.php');
exit;
