<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/models/Dashboard.php';

AuthMiddleware::check();

function dashboardEscape(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$dashboard = new Dashboard($pdo);
$projectStats = $dashboard->getProjectStats();
$entityStats = $dashboard->getEntityStats();
$overallProgress = $dashboard->getOverallProgress();
$statusDistribution = $dashboard->getProjectStatusDistribution();
$monthlyTrend = $dashboard->getMonthlyProgressTrend(12);
$recentProgressReports = $dashboard->getRecentProgressReports(5);
$recentProjects = $dashboard->getRecentProjects(5);

$statusLabels = [
    'planning' => __t('planning'),
    'ongoing' => __t('ongoing'),
    'completed' => __t('completed'),
    'on_hold' => __t('on_hold'),
    'cancelled' => __t('cancelled'),
];

$chartStatusData = [
    'planning' => (int) $statusDistribution['planning'],
    'ongoing' => (int) $statusDistribution['ongoing'],
    'completed' => (int) $statusDistribution['completed'],
    'on_hold' => (int) $statusDistribution['on_hold'],
    'cancelled' => (int) $statusDistribution['cancelled'],
];

$chartTrendLabels = array_map(
    static fn (array $row): string => (string) $row['month'],
    $monthlyTrend
);
$chartTrendValues = array_map(
    static fn (array $row): float => (float) $row['progress'],
    $monthlyTrend
);

$adminName = dashboardEscape($_SESSION['admin_name'] ?? 'Admin');
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="<?= dashboardEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= dashboardEscape(__t('dashboard')) ?> | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css?v=20261211">
    <script src="/assets/js/dashboard-charts.js?v=1" defer></script>
</head>
<body class="dashboard-page">
<div class="app-layout">
    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>
    <div class="main-wrapper">
        <header class="topbar">
            <div class="page-heading">
                <h1><?= dashboardEscape(__t('dashboard')) ?></h1>
                <p class="page-subtitle"><?= dashboardEscape(__t('dashboard_subtitle')) ?></p>
            </div>
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role"><?= dashboardEscape(__t('administrator')) ?></div>
                </div>
            </div>
        </header>

        <main class="content">
            <section class="welcome-section">
                <div>
                    <h2><?= dashboardEscape(__t('welcome_back')) ?>, <?= $adminName ?></h2>
                    <p><?= dashboardEscape(__t('dashboard_description')) ?></p>
                </div>
                <div class="date-label"><?= dashboardEscape($today) ?></div>
            </section>

            <section class="stats-grid" aria-label="<?= dashboardEscape(__t('dashboard')) ?>">
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label"><?= dashboardEscape(__t('total_projects')) ?></span><span class="stat-icon icon-gold">P</span></div>
                    <div class="stat-number"><?= $projectStats['total'] ?></div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label"><?= dashboardEscape(__t('planning_projects')) ?></span><span class="stat-icon icon-gold">PL</span></div>
                    <div class="stat-number"><?= $projectStats['planning'] ?></div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label"><?= dashboardEscape(__t('ongoing_projects')) ?></span><span class="stat-icon icon-blue">ON</span></div>
                    <div class="stat-number"><?= $projectStats['ongoing'] ?></div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label"><?= dashboardEscape(__t('completed_projects')) ?></span><span class="stat-icon icon-green">OK</span></div>
                    <div class="stat-number"><?= $projectStats['completed'] ?></div>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span class="stat-label"><?= dashboardEscape(__t('total_buildings')) ?></span><span class="stat-icon icon-gold">B</span></div>
                    <div class="stat-number"><?= $entityStats['buildings'] ?></div>
                </article>
                <article class="stat-card dashboard-progress-card">
                    <div class="stat-top"><span class="stat-label"><?= dashboardEscape(__t('overall_progress')) ?></span><span class="stat-icon icon-green">%</span></div>
                    <div class="stat-number"><?= number_format($overallProgress, 2) ?>%</div>
                    <div class="dashboard-progress-track" aria-label="<?= dashboardEscape(__t('overall_progress_description')) ?>">
                        <span style="width: <?= number_format($overallProgress, 2, '.', '') ?>%"></span>
                    </div>
                </article>
            </section>

            <section class="dashboard-chart-grid">
                <article class="panel">
                    <div class="panel-header">
                        <div>
                            <h2 class="panel-title"><?= dashboardEscape(__t('project_status_distribution')) ?></h2>
                            <p class="panel-description"><?= dashboardEscape(__t('total_projects')) ?></p>
                        </div>
                    </div>
                    <div class="dashboard-chart-body">
                        <div class="dashboard-donut" data-status-chart aria-label="<?= dashboardEscape(__t('project_status_distribution')) ?>"></div>
                        <div class="dashboard-chart-legend" data-status-legend></div>
                    </div>
                </article>
                <article class="panel">
                    <div class="panel-header">
                        <div>
                            <h2 class="panel-title"><?= dashboardEscape(__t('monthly_construction_progress')) ?></h2>
                            <p class="panel-description"><?= dashboardEscape(__t('overall_progress_description')) ?></p>
                        </div>
                    </div>
                    <div class="dashboard-line-chart" data-trend-chart aria-label="<?= dashboardEscape(__t('monthly_construction_progress')) ?>"></div>
                </article>
            </section>

            <section class="panel">
                <div class="panel-header">
                    <div>
                        <h2 class="panel-title"><?= dashboardEscape(__t('recent_progress_reports')) ?></h2>
                        <p class="panel-description"><?= dashboardEscape(__t('recent_progress_description')) ?></p>
                    </div>
                    <a href="/progress-reports/index.php" class="action-link secondary"><?= dashboardEscape(__t('view_all')) ?></a>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th><?= dashboardEscape(__t('progress_project')) ?></th>
                                <th><?= dashboardEscape(__t('progress_building')) ?></th>
                                <th><?= dashboardEscape(__t('previous_progress')) ?></th>
                                <th><?= dashboardEscape(__t('current_progress')) ?></th>
                                <th><?= dashboardEscape(__t('progress_report_date')) ?></th>
                                <th><?= dashboardEscape(__t('period')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recentProgressReports === []): ?>
                                <tr><td colspan="6" class="empty-state"><?= dashboardEscape(__t('no_recent_progress')) ?></td></tr>
                            <?php else: ?>
                                <?php foreach ($recentProgressReports as $report): ?>
                                    <tr>
                                        <td><?= dashboardEscape($report['project_name']) ?></td>
                                        <td><a href="/progress-reports/view.php?id=<?= (int) $report['id'] ?>"><?= dashboardEscape($report['building_name']) ?></a></td>
                                        <td><?= $report['previous_completion_percentage'] === null ? '-' : number_format((float) $report['previous_completion_percentage'], 2) . '%' ?></td>
                                        <td><strong><?= number_format((float) $report['completion_percentage'], 2) ?>%</strong></td>
                                        <td><?= dashboardEscape($report['report_date']) ?></td>
                                        <td><?= dashboardEscape($report['report_type'] === 'monthly' ? __t('progress_type_monthly') : __t('progress_type_weekly')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="dashboard-two-column">
                <article class="panel">
                    <div class="panel-header">
                        <div>
                            <h2 class="panel-title"><?= dashboardEscape(__t('recent_projects')) ?></h2>
                            <p class="panel-description"><?= dashboardEscape(__t('recent_projects_description')) ?></p>
                        </div>
                        <a href="/projects/index.php" class="action-link secondary"><?= dashboardEscape(__t('view_all')) ?></a>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th><?= dashboardEscape(__t('project_name')) ?></th>
                                    <th><?= dashboardEscape(__t('location')) ?></th>
                                    <th><?= dashboardEscape(__t('building_count')) ?></th>
                                    <th><?= dashboardEscape(__t('project_status')) ?></th>
                                    <th><?= dashboardEscape(__t('latest_progress')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recentProjects === []): ?>
                                    <tr><td colspan="5" class="empty-state"><?= dashboardEscape(__t('no_recent_projects')) ?></td></tr>
                                <?php else: ?>
                                    <?php foreach ($recentProjects as $project): ?>
                                        <?php
                                        $location = $project['location'] ?: ($project['township'] ?: ($project['district'] ?: $project['state_region']));
                                        $status = (string) ($project['project_status'] ?? 'planning');
                                        ?>
                                        <tr>
                                            <td><a href="/projects/show.php?id=<?= (int) $project['id'] ?>"><?= dashboardEscape($project['project_name']) ?></a></td>
                                            <td><?= dashboardEscape($location) ?: '-' ?></td>
                                            <td><?= (int) $project['building_count'] ?></td>
                                            <td><span class="status status-<?= dashboardEscape($status) ?>"><?= dashboardEscape($statusLabels[$status] ?? $status) ?></span></td>
                                            <td><?= $project['latest_progress'] === null ? '-' : number_format((float) $project['latest_progress'], 2) . '%' ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </article>

            </section>
        </main>
    </div>
</div>
<script>
window.BCMS_DASHBOARD_STATUS = <?= json_encode($chartStatusData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
window.BCMS_DASHBOARD_STATUS_LABELS = <?= json_encode($statusLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
window.BCMS_DASHBOARD_TREND_LABELS = <?= json_encode($chartTrendLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
window.BCMS_DASHBOARD_TREND_VALUES = <?= json_encode($chartTrendValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
window.BCMS_DASHBOARD_NO_DATA = <?= json_encode(__t('no_chart_data'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
</body>
</html>
