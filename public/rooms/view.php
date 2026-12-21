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
$flash = roomTakeFlash();
$csrfToken = csrfToken();
$adminName = roomEscape($_SESSION['admin_name'] ?? 'Admin');

$formatDate = static function (mixed $date): string {
    if (!is_string($date) || $date === '') {
        return roomEscape(__t('not_specified'));
    }

    $timestamp = strtotime($date);

    return $timestamp === false
        ? roomEscape(__t('not_specified'))
        : roomEscape(date('Y-m-d H:i', $timestamp));
};
?>
<!DOCTYPE html>
<html lang="<?= roomEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= roomEscape(__t('room_details')) ?> | BCMS</title>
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
                <h1><?= roomEscape(__t('room_details')) ?></h1>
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
                <div class="room-breadcrumb">
                    <a href="/rooms/index.php"><?= roomEscape(__t('room_list')) ?></a>
                    <span>/</span>
                    <span><?= roomEscape($room['room_number']) ?></span>
                </div>

                <?php if ($flash !== null && isset($flash['key'])): ?>
                    <div
                        class="room-alert <?= ($flash['type'] ?? '') === 'success' ? 'success' : 'error' ?>"
                        role="status"
                    >
                        <?= roomEscape(__t((string) $flash['key'])) ?>
                    </div>
                <?php endif; ?>

                <section class="room-panel room-detail-panel">
                    <div class="room-detail-heading">
                        <div>
                            <span class="room-detail-kicker"><?= roomEscape(__t('room_number')) ?></span>
                            <h2><?= roomEscape(roomDisplayLabel($room)) ?></h2>
                        </div>
                        <span class="room-status-badge status-<?= roomEscape($room['room_status']) ?>">
                            <?= roomEscape(roomStatusLabel($room['room_status'])) ?>
                        </span>
                    </div>

                    <div class="room-detail-actions">
                        <a class="room-secondary-button" href="/rooms/index.php">
                            <?= roomEscape(__t('room_list')) ?>
                        </a>
                        <a class="room-secondary-button" href="/rooms/edit.php?id=<?= (int) $room['id'] ?>">
                            <?= roomEscape(__t('edit_room')) ?>
                        </a>
                        <button
                            type="button"
                            class="room-danger-button room-delete-trigger"
                            data-room-id="<?= (int) $room['id'] ?>"
                            data-room-label="<?= roomEscape(roomDisplayLabel($room)) ?>"
                        >
                            <?= roomEscape(__t('delete_room')) ?>
                        </button>
                    </div>

                    <div class="room-detail-grid">
                        <div class="room-detail-item">
                            <span><?= roomEscape(__t('room_name')) ?></span>
                            <strong><?= roomEscape(roomNameDisplay($room['room_name'])) ?></strong>
                        </div>
                        <div class="room-detail-item">
                            <span><?= roomEscape(__t('buildings')) ?></span>
                            <strong>
                                <a href="/buildings/view.php?id=<?= (int) $room['building_id'] ?>">
                                    <?= roomEscape($room['building_code'] . ' - ' . $room['building_name']) ?>
                                </a>
                            </strong>
                        </div>
                        <div class="room-detail-item">
                            <span><?= roomEscape(__t('floor_name')) ?></span>
                            <strong>
                                <a href="/floors/view.php?building_id=<?= (int) $room['building_id'] ?>&amp;floor_id=<?= (int) $room['floor_id'] ?>">
                                    <?= roomEscape($room['floor_number'] . ' - ' . $room['floor_name']) ?>
                                </a>
                            </strong>
                        </div>
                        <div class="room-detail-item">
                            <span><?= roomEscape(__t('room_type')) ?></span>
                            <strong><?= roomEscape(roomTypeLabel($room['room_type'])) ?></strong>
                        </div>
                        <div class="room-detail-item">
                            <span><?= roomEscape(__t('room_area')) ?></span>
                            <strong>
                                <?= $room['room_area'] === null
                                    ? roomEscape(__t('not_specified'))
                                    : roomEscape(number_format((float) $room['room_area'], 2) . ' ' . __t('room_area_unit')) ?>
                            </strong>
                        </div>
                        <div class="room-detail-item">
                            <span><?= roomEscape(__t('room_status')) ?></span>
                            <strong><?= roomEscape(roomStatusLabel($room['room_status'])) ?></strong>
                        </div>
                        <div class="room-detail-item">
                            <span><?= roomEscape(__t('created_date')) ?></span>
                            <strong><?= $formatDate($room['created_at'] ?? null) ?></strong>
                        </div>
                        <div class="room-detail-item">
                            <span><?= roomEscape(__t('updated_date')) ?></span>
                            <strong><?= $formatDate($room['updated_at'] ?? null) ?></strong>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php if ($room !== null): ?>
    <?php require APP_ROOT . '/resources/views/rooms/delete-modal.php'; ?>
<?php endif; ?>
</body>
</html>
