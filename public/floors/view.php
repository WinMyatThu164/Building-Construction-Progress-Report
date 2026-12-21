<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/FloorController.php';
require_once __DIR__ . '/../../app/controllers/RoomController.php';
require_once __DIR__ . '/../../app/helpers/building_floors.php';
require_once __DIR__ . '/../../app/helpers/rooms.php';

AuthMiddleware::check();

$buildingId = filter_var(
    $_GET['building_id'] ?? null,
    FILTER_VALIDATE_INT
);
$floorId = filter_var(
    $_GET['floor_id'] ?? null,
    FILTER_VALIDATE_INT
);

$controller = new FloorController($pdo);
$roomController = new RoomController($pdo);
$building = $buildingId !== false && $buildingId !== null && $buildingId > 0
    ? $controller->findBuilding((int) $buildingId)
    : null;
$floor = $building !== null
    && $floorId !== false
    && $floorId !== null
    && $floorId > 0
        ? $controller->findForBuilding((int) $floorId, (int) $building['id'])
        : null;
$rooms = $floor !== null
    ? $roomController->getByFloorId((int) $floor['id'])
    : [];

$adminName = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

function floorDetailEscape(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function floorDetailDate(mixed $value): string
{
    $timestamp = is_string($value) ? strtotime($value) : false;

    return $timestamp === false
        ? __t('not_specified')
        : date('d M Y, h:i A', $timestamp);
}
?>
<!DOCTYPE html>
<html lang="<?= floorDetailEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= floorDetailEscape(__t('floor_details')) ?> | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects-list.css?v=20261215-actions-1">
    <link rel="stylesheet" href="/assets/css/floors.css?v=1">
    <link rel="stylesheet" href="/assets/css/rooms.css?v=20261215-actions-1">
</head>
<body class="dashboard-page projects-list-page floor-page">
<div class="app-layout">
    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="page-heading">
                <h1><?= floorDetailEscape(__t('floor_details')) ?></h1>
                <p class="page-subtitle"><?= floorDetailEscape(__t('floor_management')) ?></p>
            </div>
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role"><?= floorDetailEscape(__t('administrator')) ?></div>
                </div>
            </div>
        </header>

        <main class="content projects-list-content floor-page-content">
            <?php if ($building === null || $floor === null): ?>
                <section class="floor-panel">
                    <h2><?= floorDetailEscape(
                        $building === null
                            ? __t('building_not_found')
                            : __t('floor_not_found')
                    ) ?></h2>
                    <?php if ($building !== null): ?>
                        <a
                            class="floor-back-link"
                            href="/floors/index.php?building_id=<?= (int) $building['id'] ?>"
                        >
                            <?= floorDetailEscape(__t('floor_list')) ?>
                        </a>
                    <?php else: ?>
                        <a class="floor-back-link" href="/buildings/index.php">
                            <?= floorDetailEscape(__t('back_to_buildings')) ?>
                        </a>
                    <?php endif; ?>
                </section>
            <?php else: ?>
                <div class="floor-breadcrumb">
                    <a href="/buildings/index.php">
                        <?= floorDetailEscape(__t('building_page_title')) ?>
                    </a>
                    <span>/</span>
                    <a href="/buildings/view.php?id=<?= (int) $building['id'] ?>">
                        <?= floorDetailEscape($building['building_name']) ?>
                    </a>
                    <span>/</span>
                    <a href="/floors/index.php?building_id=<?= (int) $building['id'] ?>">
                        <?= floorDetailEscape(__t('floor_list')) ?>
                    </a>
                    <span>/</span>
                    <span><?= floorDetailEscape(buildingFloorDisplayName($floor)) ?></span>
                </div>

                <section class="floor-panel">
                    <div class="floor-panel-heading">
                        <div>
                            <h2><?= floorDetailEscape(buildingFloorDisplayName($floor)) ?></h2>
                            <p>
                                <?= floorDetailEscape(__t('building_code')) ?>:
                                <?= floorDetailEscape($building['building_code']) ?>
                                -
                                <?= floorDetailEscape($building['building_name']) ?>
                            </p>
                        </div>
                    </div>

                    <div class="floor-detail-grid">
                        <div class="floor-detail-item">
                            <span><?= floorDetailEscape(__t('floor_number')) ?></span>
                            <strong><?= (int) $floor['floor_number'] ?></strong>
                        </div>
                        <div class="floor-detail-item">
                            <span><?= floorDetailEscape(__t('floor_name')) ?></span>
                            <strong><?= floorDetailEscape(buildingFloorDisplayName($floor)) ?></strong>
                        </div>
                        <div class="floor-detail-item">
                            <span><?= floorDetailEscape(__t('registered_room_count')) ?></span>
                            <strong><?= count($rooms) ?></strong>
                        </div>
                        <div class="floor-detail-item">
                            <span><?= floorDetailEscape(__t('created_date')) ?></span>
                            <strong><?= floorDetailEscape(floorDetailDate($floor['created_at'] ?? null)) ?></strong>
                        </div>
                        <div class="floor-detail-item">
                            <span><?= floorDetailEscape(__t('updated_date')) ?></span>
                            <strong><?= floorDetailEscape(floorDetailDate($floor['updated_at'] ?? null)) ?></strong>
                        </div>
                    </div>

                    <section class="floor-description">
                        <h3><?= floorDetailEscape(__t('floor_description')) ?></h3>
                        <div>
                            <?= !empty($floor['floor_description'])
                                ? nl2br(floorDetailEscape($floor['floor_description']))
                                : floorDetailEscape(__t('not_specified')) ?>
                        </div>
                    </section>

                    <section class="floor-description floor-rooms-section">
                        <div class="floor-rooms-heading">
                            <h3><?= floorDetailEscape(__t('rooms')) ?></h3>
                            <a
                                class="room-primary-button"
                                href="/rooms/create.php?building_id=<?= (int) $building['id'] ?>&amp;floor_id=<?= (int) $floor['id'] ?>"
                            >
                                <?= floorDetailEscape(__t('add_room_to_floor')) ?>
                            </a>
                        </div>
                        <div class="room-table-wrapper">
                            <table class="room-table">
                                <thead>
                                    <tr>
                                        <th><?= floorDetailEscape(__t('room_number')) ?></th>
                                        <th><?= floorDetailEscape(__t('room_name')) ?></th>
                                        <th><?= floorDetailEscape(__t('room_type')) ?></th>
                                        <th><?= floorDetailEscape(__t('room_area')) ?></th>
                                        <th><?= floorDetailEscape(__t('room_status')) ?></th>
                                        <th><?= floorDetailEscape(__t('actions')) ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($rooms === []): ?>
                                        <tr>
                                            <td class="room-empty" colspan="6">
                                                <?= floorDetailEscape(__t('no_rooms_found')) ?>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($rooms as $room): ?>
                                            <tr>
                                                <td><?= floorDetailEscape($room['room_number']) ?></td>
                                                <td><?= floorDetailEscape(roomNameDisplay($room['room_name'])) ?></td>
                                                <td><?= floorDetailEscape(roomTypeLabel($room['room_type'])) ?></td>
                                                <td>
                                                    <?= $room['room_area'] === null
                                                        ? floorDetailEscape(__t('not_specified'))
                                                        : floorDetailEscape(
                                                            number_format((float) $room['room_area'], 2)
                                                            . ' ' . __t('room_area_unit')
                                                        ) ?>
                                                </td>
                                                <td>
                                                    <span class="room-status-badge status-<?= floorDetailEscape($room['room_status']) ?>">
                                                        <?= floorDetailEscape(roomStatusLabel($room['room_status'])) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="room-row-actions">
                                                        <a href="/rooms/view.php?id=<?= (int) $room['id'] ?>">
                                                            <?= floorDetailEscape(__t('view_room')) ?>
                                                        </a>
                                                        <a href="/rooms/edit.php?id=<?= (int) $room['id'] ?>">
                                                            <?= floorDetailEscape(__t('edit_room')) ?>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <p class="floor-automatic-note">
                        <?= floorDetailEscape(__t('floor_synchronization')) ?>
                    </p>

                    <div class="floor-panel-footer">
                        <a
                            class="floor-back-link"
                            href="/floors/index.php?building_id=<?= (int) $building['id'] ?>"
                        >
                            <?= floorDetailEscape(__t('floor_list')) ?>
                        </a>
                        <a
                            class="floor-back-link"
                            href="/buildings/view.php?id=<?= (int) $building['id'] ?>"
                        >
                            <?= floorDetailEscape(__t('back_to_building')) ?>
                        </a>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>
