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
$buildings = $controller->getBuildings();
$floors = $controller->getFloors();
$formData = [
    'building_id' => '',
    'floor_id' => '',
    'room_number' => '',
    'room_name' => '',
    'room_type' => 'other',
    'room_area' => '',
    'room_status' => 'available',
];
$errors = [];
$savedData = $_SESSION['room_create_data'] ?? null;
$savedError = $_SESSION['room_create_error'] ?? null;
unset($_SESSION['room_create_data'], $_SESSION['room_create_error']);

if (is_array($savedData)) {
    foreach ($formData as $key => $default) {
        $value = $savedData[$key] ?? $default;
        $formData[$key] = is_scalar($value) ? trim((string) $value) : $default;
    }

    if (is_string($savedError) && $savedError !== '') {
        $errors[] = $savedError;
    }
}

$requestedBuildingId = $_GET['building_id'] ?? '';
$requestedFloorId = $_GET['floor_id'] ?? '';

if (is_scalar($requestedBuildingId) && is_scalar($requestedFloorId)) {
    $requestedFloorId = trim((string) $requestedFloorId);

    foreach ($floors as $floor) {
        if (
            (string) $floor['id'] === $requestedFloorId
            && (string) $floor['building_id'] === trim((string) $requestedBuildingId)
        ) {
            $formData['building_id'] = (string) $floor['building_id'];
            $formData['floor_id'] = (string) $floor['id'];
            break;
        }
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
    <title><?= roomEscape(__t('create_room')) ?> | BCMS</title>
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
                <h1><?= roomEscape(__t('create_room')) ?></h1>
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
                <span><?= roomEscape(__t('create_room')) ?></span>
            </div>

            <section class="room-panel room-form-panel">
                <div class="room-panel-heading">
                    <h2><?= roomEscape(__t('room_details')) ?></h2>
                    <p><?= roomEscape(__t('room_page_description')) ?></p>
                </div>

                <?php if ($errors !== []): ?>
                    <div class="room-alert error" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <p><?= roomEscape(__t($error)) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($buildings === []): ?>
                    <div class="room-alert error" role="status">
                        <?= roomEscape(__t('no_buildings_found')) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="/rooms/store.php">
                    <input type="hidden" name="csrf_token" value="<?= roomEscape($csrfToken) ?>">
                    <?php require APP_ROOT . '/resources/views/rooms/form-fields.php'; ?>
                    <div class="room-form-actions">
                        <a class="room-secondary-button" href="/rooms/index.php">
                            <?= roomEscape(__t('cancel')) ?>
                        </a>
                        <button class="room-primary-button" type="submit" <?= $buildings === [] ? 'disabled' : '' ?>>
                            <?= roomEscape(__t('save')) ?>
                        </button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>
</body>
</html>
