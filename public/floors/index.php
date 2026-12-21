<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/FloorController.php';
require_once __DIR__ . '/../../app/controllers/RoomController.php';
require_once __DIR__ . '/../../app/helpers/building_floors.php';

AuthMiddleware::check();

$buildingId = filter_var(
    $_GET['building_id'] ?? null,
    FILTER_VALIDATE_INT
);

$controller = new FloorController($pdo);
$roomController = new RoomController($pdo);
$building = $buildingId !== false && $buildingId !== null && $buildingId > 0
    ? $controller->findBuilding((int) $buildingId)
    : null;
$floors = $building !== null
    ? $controller->getByBuildingId((int) $building['id'])
    : [];
$roomCountsByFloor = $building !== null
    ? $roomController->getCountsByFloorForBuilding((int) $building['id'])
    : [];

$adminName = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

function floorListEscape(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="<?= floorListEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= floorListEscape(__t('floor_management')) ?> | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects-list.css?v=20261215-actions-1">
    <link rel="stylesheet" href="/assets/css/floors.css?v=1">
</head>
<body class="dashboard-page projects-list-page floor-page">
<div class="app-layout">
    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="page-heading">
                <h1><?= floorListEscape(__t('floor_management')) ?></h1>
                <p class="page-subtitle"><?= floorListEscape(__t('floor_synchronization')) ?></p>
            </div>
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role"><?= floorListEscape(__t('administrator')) ?></div>
                </div>
            </div>
        </header>

        <main class="content projects-list-content floor-page-content">
            <div class="floor-breadcrumb">
                <a href="/buildings/index.php"><?= floorListEscape(__t('building_page_title')) ?></a>
                <span>/</span>
                <?php if ($building !== null): ?>
                    <a href="/buildings/view.php?id=<?= (int) $building['id'] ?>">
                        <?= floorListEscape($building['building_name']) ?>
                    </a>
                    <span>/</span>
                <?php endif; ?>
                <span><?= floorListEscape(__t('floor_list')) ?></span>
            </div>

            <?php if ($building === null): ?>
                <section class="floor-panel">
                    <h2><?= floorListEscape(__t('building_not_found')) ?></h2>
                    <a class="floor-back-link" href="/buildings/index.php">
                        <?= floorListEscape(__t('back_to_buildings')) ?>
                    </a>
                </section>
            <?php else: ?>
                <section class="floor-panel">
                    <div class="floor-context">
                        <div>
                            <span><?= floorListEscape(__t('building_code')) ?></span>
                            <strong><?= floorListEscape($building['building_code']) ?></strong>
                        </div>
                        <div>
                            <span><?= floorListEscape(__t('building_name')) ?></span>
                            <strong><?= floorListEscape($building['building_name']) ?></strong>
                        </div>
                        <div class="floor-total">
                            <span><?= floorListEscape(__t('total_floors')) ?></span>
                            <strong><?= count($floors) ?></strong>
                        </div>
                    </div>

                    <div class="floor-panel-heading">
                        <h2><?= floorListEscape(__t('floor_list')) ?></h2>
                        <p><?= floorListEscape(__t('floor_synchronization')) ?></p>
                    </div>

                    <div class="floor-table-wrapper">
                        <table class="floor-table">
                            <thead>
                                <tr>
                                    <th><?= floorListEscape(__t('floor_number')) ?></th>
                                    <th><?= floorListEscape(__t('floor_name')) ?></th>
                                    <th><?= floorListEscape(__t('registered_room_count')) ?></th>
                                    <th><?= floorListEscape(__t('actions')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($floors === []): ?>
                                    <tr>
                                        <td colspan="4" class="floor-empty">
                                            <?= floorListEscape(__t('no_floors_found')) ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($floors as $floor): ?>
                                        <tr>
                                            <td><?= (int) $floor['floor_number'] ?></td>
                                            <td>
                                                <?= floorListEscape(
                                                    buildingFloorDisplayName($floor)
                                                ) ?>
                                            </td>
                                            <td><?= (int) ($roomCountsByFloor[(int) $floor['id']] ?? 0) ?></td>
                                            <td>
                                                <div class="floor-room-actions">
                                                    <a
                                                        class="floor-view-link"
                                                        href="/floors/view.php?building_id=<?= (int) $building['id'] ?>&amp;floor_id=<?= (int) $floor['id'] ?>"
                                                    >
                                                        <?= floorListEscape(__t('view_floor')) ?>
                                                    </a>
                                                    <a
                                                        class="floor-view-link"
                                                        href="/rooms/index.php?building_id=<?= (int) $building['id'] ?>&amp;floor_id=<?= (int) $floor['id'] ?>"
                                                    >
                                                        <?= floorListEscape(__t('view_rooms')) ?>
                                                    </a>
                                                    <a
                                                        class="floor-view-link"
                                                        href="/rooms/create.php?building_id=<?= (int) $building['id'] ?>&amp;floor_id=<?= (int) $floor['id'] ?>"
                                                    >
                                                        <?= floorListEscape(__t('add_room_to_floor')) ?>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="floor-panel-footer">
                        <a
                            class="floor-back-link"
                            href="/buildings/view.php?id=<?= (int) $building['id'] ?>"
                        >
                            <?= floorListEscape(__t('back_to_building')) ?>
                        </a>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>
