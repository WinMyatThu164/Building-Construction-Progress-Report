<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/models/Project.php';
require_once __DIR__ . '/../../app/models/Report.php';

AuthMiddleware::check();

$projectModel = new Project($pdo);
$reportModel = new Report($pdo);

$mapProjects = $projectModel->getAllWithCoordinates();
$buildingRows = $reportModel->getBuildingProgress();

/*
 * Aggregate all buildings by project.
 * Buildings without a report remain in the denominator and contribute 0%.
 */
$projectProgress = [];

foreach ($buildingRows as $building) {
    $projectId = (int) $building['project_id'];

    if (!isset($projectProgress[$projectId])) {
        $projectProgress[$projectId] = [
            'total_buildings' => 0,
            'reported_buildings' => 0,
            'progress_total' => 0.0,
            'latest_report_date' => null,
        ];
    }

    $projectProgress[$projectId]['total_buildings']++;

    if ($building['report_id'] !== null) {
        $projectProgress[$projectId]['reported_buildings']++;

        $projectProgress[$projectId]['progress_total'] += max(
            0,
            min(100, (float) ($building['completion_percentage'] ?? 0))
        );

        $reportDate = $building['report_date'] ?? null;

        if (
            $reportDate !== null &&
            (
                $projectProgress[$projectId]['latest_report_date'] === null ||
                $reportDate > $projectProgress[$projectId]['latest_report_date']
            )
        ) {
            $projectProgress[$projectId]['latest_report_date'] = $reportDate;
        }
    }
}

foreach ($mapProjects as &$project) {
    $projectId = (int) $project['id'];
    $stats = $projectProgress[$projectId] ?? [
        'total_buildings' => 0,
        'reported_buildings' => 0,
        'progress_total' => 0.0,
        'latest_report_date' => null,
    ];

    $totalBuildings = (int) $stats['total_buildings'];

    $project['total_buildings'] = $totalBuildings;
    $project['reported_buildings'] = (int) $stats['reported_buildings'];
    $project['completion_percentage'] = $totalBuildings > 0
        ? round($stats['progress_total'] / $totalBuildings, 2)
        : 0;
    $project['latest_report_date'] = $stats['latest_report_date'];
}
unset($project);

$adminName = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

$projectCount = count($mapProjects);

$projectsJson = json_encode(
    $mapProjects,
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_AMP |
    JSON_HEX_QUOT |
    JSON_THROW_ON_ERROR
);

$statusKeys = ['planning', 'ongoing', 'completed', 'on_hold', 'cancelled'];
$statusLabels = [];

foreach ($statusKeys as $statusKey) {
    $statusLabels[$statusKey] = __t($statusKey);
}

$mapText = [
    'project_code' => __t('project_code'),
    'project_name' => __t('project_name'),
    'location' => __t('location'),
    'project_status' => __t('project_status'),
    'total_buildings' => __t('total_buildings'),
    'reported_buildings' => __t('reported_buildings'),
    'latest_progress' => __t('map_progress'),
    'latest_report_date' => __t('latest_report_date'),
    'no_report' => __t('no_report'),
    'no_buildings' => __t('no_buildings'),
    'view_details' => __t('map_view_details'),
    'filter' => __t('map_filter'),
    'all_statuses' => __t('all_statuses'),
];

$pageLanguage = in_array($language ?? 'my', ['my', 'en'], true)
    ? $language
    : 'my';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($pageLanguage, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars(__t('map_title'), ENT_QUOTES, 'UTF-8') ?> | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css?v=20261212-map">
    <link rel="stylesheet" href="/assets/css/maps.css?v=20261212-map">

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >
</head>
<body class="dashboard-page maps-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div class="page-heading">
                <h1><?= htmlspecialchars(__t('map_title'), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="page-subtitle">
                    <?= htmlspecialchars(__t('map_description'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role"><?= htmlspecialchars(__t('administrator'), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </header>

        <main class="content maps-content">

            <section class="maps-summary">
                <div class="maps-summary-text">
                    <span class="maps-summary-label">
                        <?= htmlspecialchars(__t('map_projects_count'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <strong><?= number_format($projectCount) ?></strong>
                </div>

                <div class="maps-summary-note">
                    <?= htmlspecialchars(__t('map_coordinates_note'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </section>

            <section class="maps-panel">

                <div class="maps-panel-header">
                    <div>
                        <h2><?= htmlspecialchars(__t('project_locations'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><?= htmlspecialchars(__t('map_marker_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>

                    <div class="maps-toolbar">
                        <label for="mapStatusFilter">
                            <?= htmlspecialchars(__t('map_filter'), ENT_QUOTES, 'UTF-8') ?>
                        </label>
                        <select id="mapStatusFilter">
                            <option value="all">
                                <?= htmlspecialchars(__t('all_statuses'), ENT_QUOTES, 'UTF-8') ?>
                            </option>
                            <?php foreach ($statusKeys as $statusKey): ?>
                                <option value="<?= htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($statusLabels[$statusKey], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button
                            type="button"
                            class="maps-reset-button"
                            id="resetMapView"
                        >
                            <?= htmlspecialchars(__t('view_myanmar'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </div>
                </div>

                <div class="maps-legend">
                    <?php foreach ($statusKeys as $statusKey): ?>
                        <span>
                            <i class="legend-dot <?= htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8') ?>"></i>
                            <?= htmlspecialchars($statusLabels[$statusKey], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endforeach; ?>
                </div>

                <?php if ($projectCount > 0): ?>
                    <div
                        id="projectMap"
                        class="project-map"
                        role="application"
                        aria-label="<?= htmlspecialchars(__t('map_title'), ENT_QUOTES, 'UTF-8') ?>"
                    ></div>
                <?php else: ?>
                    <div class="maps-empty-state">
                        <h3><?= htmlspecialchars(__t('map_empty_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                        <p><?= htmlspecialchars(__t('map_empty_description'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                <?php endif; ?>

            </section>

            <p class="maps-attribution-note">
                <?= htmlspecialchars(__t('map_attribution'), ENT_QUOTES, 'UTF-8') ?>
            </p>

        </main>
    </div>
</div>

<script>
    window.BCMS_PROJECTS = <?= $projectsJson ?>;
    window.BCMS_STATUS_LABELS = <?= json_encode(
        $statusLabels,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    ) ?>;
    window.BCMS_MAP_TEXT = <?= json_encode(
        $mapText,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
    ) ?>;
</script>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>
<script src="/assets/js/maps.js?v=20261212-live-bilingual"></script>

</body>
</html>
