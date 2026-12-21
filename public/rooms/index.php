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
$readId = static function (string $key): int {
    $value = $_GET[$key] ?? null;

    if (!is_scalar($value)) {
        return 0;
    }

    $id = filter_var((string) $value, FILTER_VALIDATE_INT);

    return $id !== false && $id > 0 ? $id : 0;
};
$searchValue = $_GET['search'] ?? '';
$search = is_scalar($searchValue) ? trim((string) $searchValue) : '';
$buildingId = $readId('building_id');
$floorId = $readId('floor_id');
$statusValue = $_GET['room_status'] ?? '';
$status = is_scalar($statusValue) ? (string) $statusValue : '';

if (!in_array($status, $controller->getStatuses(), true)) {
    $status = '';
}

$pageValue = $_GET['page'] ?? 1;
$requestedPage = is_scalar($pageValue)
    ? filter_var((string) $pageValue, FILTER_VALIDATE_INT)
    : false;
$page = $requestedPage !== false && $requestedPage > 0
    ? $requestedPage
    : 1;
$filters = [
    'search' => $search,
    'building_id' => $buildingId,
    'floor_id' => $floorId,
    'room_status' => $status,
];
$result = $controller->getList($filters, $page);
$buildings = $controller->getBuildings();
$floors = $controller->getFloors();
$csrfToken = csrfToken();
$flash = roomTakeFlash();
$queryParams = array_filter([
    'search' => $search,
    'building_id' => $buildingId ?: null,
    'floor_id' => $floorId ?: null,
    'room_status' => $status,
], static fn (mixed $value): bool => $value !== null && $value !== '');
$hasFilters = $queryParams !== [];
$adminName = roomEscape($_SESSION['admin_name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="<?= roomEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= roomEscape(__t('room_management')) ?> | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects-list.css?v=20261215-actions-1">
    <link rel="stylesheet" href="/assets/css/rooms.css?v=20261215-actions-1">
    <script src="/assets/js/rooms.js?v=2" defer></script>
</head>
<body class="dashboard-page projects-list-page room-page">
<div class="app-layout">
    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="page-heading">
                <h1><?= roomEscape(__t('room_management')) ?></h1>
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

        <main class="content projects-list-content room-page-content">
            <div class="room-page-heading">
                <div class="room-breadcrumb">
                    <a href="/buildings/index.php"><?= roomEscape(__t('buildings')) ?></a>
                    <span>/</span>
                    <span><?= roomEscape(__t('room_list')) ?></span>
                </div>
                <a class="room-primary-button" href="/rooms/create.php">
                    <?= roomEscape(__t('create_room')) ?>
                </a>
            </div>

            <?php if ($flash !== null && isset($flash['key'])): ?>
                <div
                    class="room-alert <?= ($flash['type'] ?? '') === 'success' ? 'success' : 'error' ?>"
                    role="status"
                >
                    <?= roomEscape(__t((string) $flash['key'])) ?>
                </div>
            <?php endif; ?>

            <section class="room-panel">
                <form class="room-filter-form" method="get" action="/rooms/index.php" data-room-filter>
                    <div class="room-filter-search">
                        <label for="room_search"><?= roomEscape(__t('search')) ?></label>
                        <input
                            type="search"
                            id="room_search"
                            name="search"
                            value="<?= roomEscape($search) ?>"
                            placeholder="<?= roomEscape(__t('search_rooms')) ?>"
                        >
                    </div>
                    <div>
                        <label for="filter_building"><?= roomEscape(__t('buildings')) ?></label>
                        <select id="filter_building" name="building_id" data-room-building>
                            <option value=""><?= roomEscape(__t('all_buildings')) ?></option>
                            <?php foreach ($buildings as $building): ?>
                                <option
                                    value="<?= (int) $building['id'] ?>"
                                    <?= $buildingId === (int) $building['id'] ? 'selected' : '' ?>
                                >
                                    <?= roomEscape($building['building_code'] . ' - ' . $building['building_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="filter_floor"><?= roomEscape(__t('floor_name')) ?></label>
                        <select id="filter_floor" name="floor_id" data-room-floor>
                            <option value=""><?= roomEscape(__t('all_floors')) ?></option>
                            <?php foreach ($floors as $floor): ?>
                                <option
                                    value="<?= (int) $floor['id'] ?>"
                                    data-building-id="<?= (int) $floor['building_id'] ?>"
                                    <?= $floorId === (int) $floor['id'] ? 'selected' : '' ?>
                                >
                                    <?= roomEscape(
                                        $floor['building_code'] . ' - ' . $floor['building_name']
                                        . ' / ' . $floor['floor_name']
                                    ) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="filter_status"><?= roomEscape(__t('room_status')) ?></label>
                        <select id="filter_status" name="room_status">
                            <option value=""><?= roomEscape(__t('all_room_statuses')) ?></option>
                            <?php foreach ($controller->getStatuses() as $roomStatus): ?>
                                <option
                                    value="<?= roomEscape($roomStatus) ?>"
                                    <?= $status === $roomStatus ? 'selected' : '' ?>
                                >
                                    <?= roomEscape(roomStatusLabel($roomStatus)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="room-filter-actions">
                        <button class="room-primary-button" type="submit">
                            <?= roomEscape(__t('filter_rooms')) ?>
                        </button>
                        <?php if ($hasFilters): ?>
                            <a class="room-secondary-button" href="/rooms/index.php">
                                <?= roomEscape(__t('clear_filters')) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="room-table-wrapper">
                    <table class="room-table">
                        <thead>
                            <tr>
                                <th><?= roomEscape(__t('room_number')) ?></th>
                                <th><?= roomEscape(__t('room_name')) ?></th>
                                <th><?= roomEscape(__t('buildings')) ?></th>
                                <th><?= roomEscape(__t('floor_name')) ?></th>
                                <th><?= roomEscape(__t('room_type')) ?></th>
                                <th><?= roomEscape(__t('room_area')) ?></th>
                                <th><?= roomEscape(__t('room_status')) ?></th>
                                <th><?= roomEscape(__t('actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result['rooms'] === []): ?>
                                <tr>
                                    <td class="room-empty" colspan="8">
                                        <?= roomEscape(__t(
                                            $hasFilters ? 'no_rooms_match_filters' : 'no_rooms_found'
                                        )) ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($result['rooms'] as $room): ?>
                                    <tr>
                                        <td><strong><?= roomEscape($room['room_number']) ?></strong></td>
                                        <td><?= roomEscape(roomNameDisplay($room['room_name'])) ?></td>
                                        <td>
                                            <span class="room-building-name"><?= roomEscape($room['building_code']) ?></span>
                                            <?= roomEscape($room['building_name']) ?>
                                        </td>
                                        <td><?= roomEscape($room['floor_name']) ?></td>
                                        <td><?= roomEscape(roomTypeLabel($room['room_type'])) ?></td>
                                        <td>
                                            <?= $room['room_area'] === null
                                                ? roomEscape(__t('not_specified'))
                                                : roomEscape(number_format((float) $room['room_area'], 2) . ' ' . __t('room_area_unit')) ?>
                                        </td>
                                        <td>
                                            <span class="room-status-badge status-<?= roomEscape($room['room_status']) ?>">
                                                <?= roomEscape(roomStatusLabel($room['room_status'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="room-row-actions">
                                                <a class="btn-view" href="/rooms/view.php?id=<?= (int) $room['id'] ?>">
                                                    <?= roomEscape(__t('view_room')) ?>
                                                </a>
                                                <a class="btn-edit" href="/rooms/edit.php?id=<?= (int) $room['id'] ?>">
                                                    <?= roomEscape(__t('edit_room')) ?>
                                                </a>
                                                <button
                                                    type="button"
                                                    class="room-delete-trigger btn-delete"
                                                    data-room-id="<?= (int) $room['id'] ?>"
                                                    data-room-label="<?= roomEscape(roomDisplayLabel($room)) ?>"
                                                >
                                                    <?= roomEscape(__t('delete_room')) ?>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($result['pages'] > 1): ?>
                    <nav class="room-pagination" aria-label="<?= roomEscape(__t('room_list')) ?>">
                        <?php for ($pageNumber = 1; $pageNumber <= $result['pages']; $pageNumber++): ?>
                            <?php $pageQuery = http_build_query($queryParams + ['page' => $pageNumber]); ?>
                            <a
                                href="/rooms/index.php?<?= roomEscape($pageQuery) ?>"
                                class="<?= $pageNumber === $result['page'] ? 'active' : '' ?>"
                                <?= $pageNumber === $result['page'] ? 'aria-current="page"' : '' ?>
                            >
                                <?= $pageNumber ?>
                            </a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>

<?php require APP_ROOT . '/resources/views/rooms/delete-modal.php'; ?>
</body>
</html>
