<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/RoomController.php';
require_once __DIR__ . '/../../app/helpers/rooms.php';

AuthMiddleware::check();

$controller = new RoomController($pdo);
$language = $_SESSION['language'] ?? 'my';
$idValue = $_GET['id'] ?? null;
$id = is_scalar($idValue) ? filter_var((string) $idValue, FILTER_VALIDATE_INT) : false;
$room = $id !== false && $id > 0 ? $controller->find((int) $id) : null;
$buildings = $controller->getBuildings();
$floors = $controller->getFloors();
$formData = [
    'building_id' => (string) ($room['building_id'] ?? ''),
    'floor_id' => (string) ($room['floor_id'] ?? ''),
    'room_number' => (string) ($room['room_number'] ?? ''),
    'room_name' => (string) ($room['room_name'] ?? ''),
    'room_type' => (string) ($room['room_type'] ?? 'other'),
    'room_area' => (string) ($room['room_area'] ?? ''),
    'room_status' => (string) ($room['room_status'] ?? 'available'),
];
$errors = [];
$roomId = $room === null ? 0 : (int) $room['id'];
$editState = $_SESSION['room_edit_state'][$roomId] ?? null;

if (isset($_SESSION['room_edit_state'][$roomId])) {
    unset($_SESSION['room_edit_state'][$roomId]);
}

if (is_array($editState)) {
    if (isset($editState['data']) && is_array($editState['data'])) {
        foreach ($formData as $key => $default) {
            $value = $editState['data'][$key] ?? $default;
            $formData[$key] = is_scalar($value) ? trim((string) $value) : $default;
        }
    }

    if (isset($editState['error']) && is_string($editState['error'])) {
        $errors[] = $editState['error'];
    }
}

$csrfToken = csrfToken();
$adminName = roomEscape($_SESSION['admin_name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="<?= roomEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= roomEscape(__t('edit_room')) ?> | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/rooms.css?v=20261215-actions-1">
    <script src="/assets/js/rooms.js?v=2" defer></script>
</head>
<body class="dashboard-page room-page">
<div class="app-layout">
    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>
    <div class="main-wrapper">
        <header class="topbar">
            <div class="page-heading">
                <h1><?= roomEscape(__t('edit_room')) ?></h1>
                <p class="page-subtitle"><?= roomEscape(__t('room_page_description')) ?></p>
            </div>
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role"><?= roomEscape(__t('administrator')) ?></div>
                </div>
            </div>
        </header>

        <main class="content room-page-content">
            <div class="room-breadcrumb">
                <a href="/rooms/index.php"><?= roomEscape(__t('room_list')) ?></a>
                <span>/</span>
                <span><?= roomEscape(__t('edit_room')) ?></span>
            </div>

            <?php if ($room === null): ?>
                <section class="room-panel">
                    <div class="room-alert error" role="alert">
                        <?= roomEscape(__t('room_not_found')) ?>
                    </div>
                    <a class="room-secondary-button" href="/rooms/index.php">
                        <?= roomEscape(__t('room_list')) ?>
                    </a>
                </section>
            <?php else: ?>
                <section class="room-panel room-form-panel">
                    <div class="room-panel-heading">
                        <h2><?= roomEscape(roomDisplayLabel($room)) ?></h2>
                        <p><?= roomEscape(__t('room_page_description')) ?></p>
                    </div>

                    <?php if ($errors !== []): ?>
                        <div class="room-alert error" role="alert">
                            <?php foreach ($errors as $error): ?>
                                <p><?= roomEscape(__t($error)) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="/rooms/update.php">
                        <input type="hidden" name="room_id" value="<?= $roomId ?>">
                        <input type="hidden" name="csrf_token" value="<?= roomEscape($csrfToken) ?>">
                        <?php require APP_ROOT . '/resources/views/rooms/form-fields.php'; ?>
                        <div class="room-form-actions">
                            <a class="room-secondary-button" href="/rooms/view.php?id=<?= $roomId ?>">
                                <?= roomEscape(__t('cancel')) ?>
                            </a>
                            <button class="room-primary-button" type="submit">
                                <?= roomEscape(__t('save')) ?>
                            </button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>
