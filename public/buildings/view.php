<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/BuildingController.php';
require_once __DIR__ . '/../../app/controllers/FloorController.php';
require_once __DIR__ . '/../../app/controllers/RoomController.php';
require_once __DIR__ . '/../../app/helpers/building_floors.php';
require_once __DIR__ . '/../../app/helpers/rooms.php';

AuthMiddleware::check();

$language = $_SESSION['language'] ?? 'my';
$isMyanmar = $language === 'my';

$buildingController = new BuildingController($pdo);
$floorController = new FloorController($pdo);
$roomController = new RoomController($pdo);

$id = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT
);

$building = $id !== false && $id !== null && $id > 0
    ? $buildingController->find((int) $id)
    : null;
$floors = $building !== null
    ? $floorController->getByBuildingId((int) $building['id'])
    : [];
$registeredRoomCount = $building !== null
    ? $roomController->countByBuildingId((int) $building['id'])
    : 0;
$roomCountsByFloor = $building !== null
    ? $roomController->getCountsByFloorForBuilding((int) $building['id'])
    : [];

function buildingViewEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function buildingViewText(string $myanmar, string $english): string
{
    global $isMyanmar;

    return $isMyanmar ? $myanmar : $english;
}

function buildingViewValue(mixed $value, string $suffix = ''): string
{
    if ($value === null || $value === '') {
        return __t('not_specified');
    }

    $formatted = is_numeric($value)
        ? number_format((float) $value, 2)
        : (string) $value;

    return buildingViewEscape($formatted . $suffix);
}

function buildingViewStatus(string $status): string
{
    return match ($status) {
        'planning' => __t('planning'),
        'ongoing' => __t('ongoing'),
        'completed' => __t('completed'),
        'on_hold' => __t('on_hold'),
        'cancelled' => __t('cancelled'),
        default => buildingViewEscape($status),
    };
}

function buildingViewStatusClass(string $status): string
{
    return match ($status) {
        'planning' => 'status-planning',
        'ongoing' => 'status-ongoing',
        'completed' => 'status-completed',
        'on_hold' => 'status-on-hold',
        'cancelled' => 'status-cancelled',
        default => 'status-default',
    };
}

$pageTitle = __t('building_details');

if ($building !== null) {
    $pageTitle = (string) $building['building_name'];
}

$createdDate = __t('not_specified');

if (!empty($building['created_at'])) {
    $timestamp = strtotime((string) $building['created_at']);

    if ($timestamp !== false) {
        $createdDate = date('d M Y, h:i A', $timestamp);
    }
}

$organizationType = match ($building['organization_type'] ?? '') {
    'company' => __t('company'),
    'special_team' => __t('special_team'),
    default => $building['organization_type'] ?? __t('not_specified'),
};

$status = (string) ($building['building_status'] ?? '');
?>

<!DOCTYPE html>
<html lang="<?= buildingViewEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= buildingViewEscape($pageTitle) ?> | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">
    <link rel="stylesheet" href="/assets/css/building-view.css?v=1">
    <link rel="stylesheet" href="/assets/css/floors.css?v=1">
</head>

<body class="dashboard-page building-view-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">

            <div class="page-heading">
                <h1><?= buildingViewEscape($pageTitle) ?></h1>

                <p class="page-subtitle">
                    <?= buildingViewText(
                        'အဆောက်အအုံ၏ အသေးစိတ်အချက်အလက်များကို ကြည့်ရှုရန်',
                        'View detailed information about this building.'
                    ) ?>
                </p>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>

                <div>
                    <div class="admin-name">
                        <?= buildingViewEscape($_SESSION['admin_name'] ?? 'Admin') ?>
                    </div>

                    <div class="admin-role">
                        <?= __t('administrator') ?>
                    </div>
                </div>
            </div>

        </header>

        <main class="content building-view-content">

            <div class="building-breadcrumb">
                <a href="/buildings/index.php">
                    <?= __t('building_page_title') ?>
                </a>

                <span>/</span>

                <span><?= __t('building_details') ?></span>
            </div>

            <?php if ($building === null): ?>

                <section class="building-not-found">

                    <div class="not-found-icon">!</div>

                    <h2>
                        <?= buildingViewText(
                            'အဆောက်အအုံကို ရှာမတွေ့ပါ',
                            'Building Not Found'
                        ) ?>
                    </h2>

                    <p>
                        <?= buildingViewText(
                            'တောင်းဆိုထားသော အဆောက်အအုံအချက်အလက် မရှိပါ။ ID ကို ပြန်လည်စစ်ဆေးပါ။',
                            'The requested building could not be found. Please check the building ID.'
                        ) ?>
                    </p>

                    <a href="/buildings/index.php" class="building-back-button">
                        <?= __t('back_to_buildings') ?>
                    </a>

                </section>

            <?php else: ?>

                <section class="building-overview">

                    <div class="building-overview-info">

                        <span class="building-code-label">
                            <?= __t('building_code') ?>
                        </span>

                        <div class="building-code">
                            <?= buildingViewEscape($building['building_code']) ?>
                        </div>

                        <h2>
                            <?= buildingViewEscape($building['building_name']) ?>
                        </h2>

                        <p class="building-project-name">
                            <?= buildingViewEscape($building['project_name']) ?>
                        </p>

                    </div>

                    <div class="building-overview-status">

                        <span class="status-badge <?= buildingViewStatusClass($status) ?>">
                            <?= buildingViewStatus($status) ?>
                        </span>

                    </div>

                </section>

                <div class="building-view-actions">

                    <a href="/buildings/index.php" class="building-back-button">
                        <span aria-hidden="true">&larr;</span>
                        <?= __t('back_to_buildings') ?>
                    </a>

                    <a
                        href="/buildings/edit.php?id=<?= (int) $building['id'] ?>"
                        class="building-edit-button"
                    >
                        <?= __t('edit') ?>
                    </a>

                    <a
                        href="/rooms/index.php?building_id=<?= (int) $building['id'] ?>"
                        class="building-edit-button"
                    >
                        <?= __t('view_rooms') ?>
                    </a>

                </div>

                <div class="building-details-grid">

                    <!-- Building Information -->

                    <section class="building-detail-card">

                        <div class="detail-card-header">
                            <div class="detail-card-icon">B</div>

                            <h3><?= __t('building_details') ?></h3>
                        </div>

                        <div class="detail-card-body">

                            <div class="detail-item">
                                <span><?= __t('building_code') ?></span>
                                <strong>
                                    <?= buildingViewEscape($building['building_code']) ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('building_name') ?></span>
                                <strong>
                                    <?= buildingViewEscape($building['building_name']) ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('building_type') ?></span>
                                <strong>
                                    <?= buildingViewEscape(
                                        $building['building_type'] ?: __t('not_specified')
                                    ) ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('building_status') ?></span>
                                <strong>
                                    <?= buildingViewStatus($status) ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('floor_count') ?></span>
                                <strong>
                                    <?= count($floors) ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('planned_room_count') ?></span>
                                <strong>
                                    <?= $building['planned_room_count'] === null
                                        ? buildingViewEscape(__t('not_specified'))
                                        : (int) $building['planned_room_count'] ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('registered_room_count') ?></span>
                                <strong><?= $registeredRoomCount ?></strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('created_date') ?></span>
                                <strong>
                                    <?= buildingViewEscape($createdDate) ?>
                                </strong>
                            </div>

                        </div>

                    </section>

                    <!-- Project Information -->

                    <section class="building-detail-card">

                        <div class="detail-card-header">
                            <div class="detail-card-icon">P</div>

                            <h3><?= __t('project_information') ?></h3>
                        </div>

                        <div class="detail-card-body">

                            <div class="detail-item">
                                <span><?= __t('project_code') ?></span>
                                <strong>
                                    <?= buildingViewEscape($building['project_code']) ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('project_name') ?></span>
                                <strong>
                                    <?= buildingViewEscape($building['project_name']) ?>
                                </strong>
                            </div>

                        </div>

                    </section>

                    <!-- Dimensions -->

                    <section class="building-detail-card">

                        <div class="detail-card-header">
                            <div class="detail-card-icon">D</div>

                            <h3><?= __t('dimensions') ?></h3>
                        </div>

                        <div class="detail-card-body">

                            <div class="detail-item">
                                <span><?= __t('length') ?></span>
                                <strong>
                                    <?= buildingViewValue($building['length'] ?? null, ' ft') ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('width') ?></span>
                                <strong>
                                    <?= buildingViewValue($building['width'] ?? null, ' ft') ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('total_height') ?></span>
                                <strong>
                                    <?= buildingViewValue($building['total_height'] ?? null, ' ft') ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('floor_height') ?></span>
                                <strong>
                                    <?= buildingViewValue($building['floor_height'] ?? null, ' ft') ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('estimated_budget') ?></span>
                                <strong>
                                    <?= buildingViewValue($building['estimated_budget'] ?? null, ' MMK') ?>
                                </strong>
                            </div>

                        </div>

                    </section>

                    <!-- Organization Information -->

                    <section class="building-detail-card">

                        <div class="detail-card-header">
                            <div class="detail-card-icon">O</div>

                            <h3><?= __t('organization_information') ?></h3>
                        </div>

                        <div class="detail-card-body">

                            <div class="detail-item">
                                <span><?= __t('organization_type') ?></span>
                                <strong>
                                    <?= buildingViewEscape($organizationType) ?>
                                </strong>
                            </div>

                            <div class="detail-item">
                                <span><?= __t('organization_name') ?></span>
                                <strong>
                                    <?= buildingViewEscape(
                                        $building['organization_name'] ?: __t('not_specified')
                                    ) ?>
                                </strong>
                            </div>

                        </div>

                    </section>

                    <!-- Description -->

                    <section class="building-detail-card description-card">

                        <div class="detail-card-header">
                            <div class="detail-card-icon">N</div>

                            <h3><?= __t('description') ?></h3>
                        </div>

                        <div class="description-content">
                            <?= $building['description'] !== null
                                && trim((string) $building['description']) !== ''
                                ? nl2br(buildingViewEscape($building['description']))
                                : buildingViewEscape(__t('not_specified')) ?>
                        </div>

                    </section>

                </div>

                <section class="building-detail-card floor-management-card">
                    <div class="floor-management-header">
                        <div>
                            <h3><?= __t('floor_management') ?></h3>
                            <p><?= __t('floor_synchronization') ?></p>
                        </div>
                        <div class="floor-total">
                            <span><?= __t('total_floors') ?></span>
                            <strong><?= count($floors) ?></strong>
                        </div>
                    </div>

                    <div class="floor-table-wrapper">
                        <table class="floor-table">
                            <thead>
                                <tr>
                                    <th><?= __t('floor_number') ?></th>
                                    <th><?= __t('floor_name') ?></th>
                                    <th><?= __t('registered_room_count') ?></th>
                                    <th><?= __t('actions') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($floors === []): ?>
                                    <tr>
                                        <td colspan="4" class="floor-empty">
                                            <?= __t('no_floors_found') ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($floors as $floor): ?>
                                        <tr>
                                            <td><?= (int) $floor['floor_number'] ?></td>
                                            <td>
                                                <?= buildingViewEscape(
                                                    buildingFloorDisplayName($floor)
                                                ) ?>
                                            </td>
                                            <td><?= (int) ($roomCountsByFloor[(int) $floor['id']] ?? 0) ?></td>
                                            <td>
                                                <a
                                                    class="floor-view-link"
                                                    href="/floors/view.php?building_id=<?= (int) $building['id'] ?>&amp;floor_id=<?= (int) $floor['id'] ?>"
                                                >
                                                    <?= __t('view_floor') ?>
                                                </a>
                                                <a
                                                    class="floor-view-link"
                                                    href="/rooms/index.php?building_id=<?= (int) $building['id'] ?>&amp;floor_id=<?= (int) $floor['id'] ?>"
                                                >
                                                    <?= __t('view_rooms') ?>
                                                </a>
                                                <a
                                                    class="floor-view-link"
                                                    href="/rooms/create.php?building_id=<?= (int) $building['id'] ?>&amp;floor_id=<?= (int) $floor['id'] ?>"
                                                >
                                                    <?= __t('add_room_to_floor') ?>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="floor-management-footer">
                        <a
                            class="building-edit-button"
                            href="/floors/index.php?building_id=<?= (int) $building['id'] ?>"
                        >
                            <?= __t('manage_floors') ?>
                        </a>
                    </div>
                </section>

            <?php endif; ?>

        </main>

    </div>

</div>

</body>
</html>
