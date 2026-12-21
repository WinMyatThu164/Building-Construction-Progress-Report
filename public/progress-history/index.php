<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ProgressHistoryController.php';
require_once __DIR__ . '/../../app/helpers/progress_reports.php';

AuthMiddleware::check();

$controller = new ProgressHistoryController($pdo);
$readId = static function (string $key): int {
    $value = $_GET[$key] ?? null;
    if (!is_scalar($value)) {
        return 0;
    }
    $id = filter_var((string) $value, FILTER_VALIDATE_INT);
    return $id !== false && $id > 0 ? $id : 0;
};
$readDate = static function (string $key): string {
    $value = $_GET[$key] ?? '';
    if (!is_scalar($value)) {
        return '';
    }
    $date = trim((string) $value);
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $errors = DateTimeImmutable::getLastErrors();
    if (
        $date === ''
        || $parsed === false
        || $parsed->format('Y-m-d') !== $date
        || (
            $errors !== false
            && (
                $errors['warning_count'] !== 0
                || $errors['error_count'] !== 0
            )
        )
    ) {
        return '';
    }
    return $date;
};

$searchValue = $_GET['search'] ?? '';
$search = is_scalar($searchValue) ? trim((string) $searchValue) : '';
$projectId = $readId('project_id');
$buildingId = $readId('building_id');
$reportType = is_scalar($_GET['report_type'] ?? null)
    ? (string) $_GET['report_type']
    : '';
if (!in_array($reportType, ['weekly', 'monthly'], true)) {
    $reportType = '';
}
$startDate = $readDate('start_date');
$endDate = $readDate('end_date');
if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}
$pageValue = $_GET['page'] ?? 1;
$requestedPage = is_scalar($pageValue)
    ? filter_var((string) $pageValue, FILTER_VALIDATE_INT)
    : false;
$page = $requestedPage !== false && $requestedPage > 0 ? $requestedPage : 1;
$filters = [
    'search' => $search,
    'project_id' => $projectId,
    'building_id' => $buildingId,
    'report_type' => $reportType,
    'start_date' => $startDate,
    'end_date' => $endDate,
];
$history = $controller->getHistory($filters, $page, 15);
$projects = $controller->getProjects();
$buildings = $controller->getBuildings();
$buildingAnalysis = $controller->getBuildingAnalysis($projectId, $buildingId);
$trend = $controller->getTrend($filters, 500);
$queryParams = array_filter([
    'search' => $search,
    'project_id' => $projectId ?: null,
    'building_id' => $buildingId ?: null,
    'report_type' => $reportType,
    'start_date' => $startDate,
    'end_date' => $endDate,
], static fn (mixed $value): bool => $value !== null && $value !== '');
$hasFilters = $queryParams !== [];
$adminName = progressEscape($_SESSION['admin_name'] ?? 'Admin');
$trendLabels = array_map(
    static fn (array $row): string => (string) $row['report_date'],
    $trend
);
$trendValues = array_map(
    static fn (array $row): float => (float) $row['completion_percentage'],
    $trend
);
?>
<!DOCTYPE html>
<html lang="<?= progressEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= progressEscape(__t('progress_history_title')) ?> | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/progress.css?v=2">
    <script src="/assets/js/progress.js?v=2" defer></script>
    <script src="/assets/js/progress-history.js?v=1" defer></script>
</head>
<body class="dashboard-page progress-page progress-history-page">
<div class="app-layout">
    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>
    <div class="main-wrapper">
        <header class="topbar">
            <div class="page-heading">
                <h1><?= progressEscape(__t('progress_history_title')) ?></h1>
                <p class="page-subtitle"><?= progressEscape(__t('progress_history_subtitle')) ?></p>
            </div>
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role"><?= progressEscape(__t('administrator')) ?></div>
                </div>
            </div>
        </header>
        <main class="content progress-page-content">
            <div class="progress-page-heading">
                <div class="progress-breadcrumb">
                    <a href="/progress-reports/index.php"><?= progressEscape(__t('progress_report_list')) ?></a>
                    <span>/</span>
                    <span><?= progressEscape(__t('progress_history_title')) ?></span>
                </div>
                <a class="progress-secondary-button" href="/progress-reports/index.php">
                    <?= progressEscape(__t('back_to_progress_reports')) ?>
                </a>
            </div>

            <p class="progress-history-notice"><?= progressEscape(__t('history_read_only')) ?></p>

            <section class="progress-panel">
                <form class="progress-filter-form history-filter-form" method="get" action="/progress-history/index.php" data-progress-filter>
                    <div class="progress-filter-search">
                        <label for="history_search"><?= progressEscape(__t('search')) ?></label>
                        <input id="history_search" type="search" name="search" value="<?= progressEscape($search) ?>" placeholder="<?= progressEscape(__t('search_progress_reports')) ?>">
                    </div>
                    <div>
                        <label for="history_project"><?= progressEscape(__t('progress_project')) ?></label>
                        <select id="history_project" name="project_id" data-progress-project>
                            <option value=""><?= progressEscape(__t('all_projects')) ?></option>
                            <?php foreach ($projects as $project): ?>
                                <option value="<?= (int) $project['id'] ?>" <?= $projectId === (int) $project['id'] ? 'selected' : '' ?>>
                                    <?= progressEscape($project['project_code'] . ' - ' . $project['project_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="history_building"><?= progressEscape(__t('progress_building')) ?></label>
                        <select id="history_building" name="building_id" data-progress-building>
                            <option value=""><?= progressEscape(__t('all_buildings')) ?></option>
                            <?php foreach ($buildings as $building): ?>
                                <option value="<?= (int) $building['id'] ?>" data-project-id="<?= (int) $building['project_id'] ?>" <?= $buildingId === (int) $building['id'] ? 'selected' : '' ?>>
                                    <?= progressEscape($building['building_code'] . ' - ' . $building['building_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="history_type"><?= progressEscape(__t('progress_report_type')) ?></label>
                        <select id="history_type" name="report_type">
                            <option value=""><?= progressEscape(__t('all_progress_types')) ?></option>
                            <option value="weekly" <?= $reportType === 'weekly' ? 'selected' : '' ?>><?= progressEscape(__t('progress_type_weekly')) ?></option>
                            <option value="monthly" <?= $reportType === 'monthly' ? 'selected' : '' ?>><?= progressEscape(__t('progress_type_monthly')) ?></option>
                        </select>
                    </div>
                    <div>
                        <label for="history_start"><?= progressEscape(__t('start_date')) ?></label>
                        <input id="history_start" type="date" name="start_date" value="<?= progressEscape($startDate) ?>">
                    </div>
                    <div>
                        <label for="history_end"><?= progressEscape(__t('end_date')) ?></label>
                        <input id="history_end" type="date" name="end_date" value="<?= progressEscape($endDate) ?>">
                    </div>
                    <div class="progress-filter-actions">
                        <button class="progress-primary-button" type="submit"><?= progressEscape(__t('filter_progress_reports')) ?></button>
                        <?php if ($hasFilters): ?>
                            <a class="progress-secondary-button" href="/progress-history/index.php"><?= progressEscape(__t('clear_filters')) ?></a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>

            <?php if ($buildingAnalysis !== []): ?>
                <section class="history-analysis-grid" aria-label="<?= progressEscape(__t('selected_building_analysis')) ?>">
                    <?php foreach ($buildingAnalysis as $analysis): ?>
                        <?php
                        $latest = $analysis['latest_progress'] === null ? null : (float) $analysis['latest_progress'];
                        $previous = $analysis['previous_progress'] === null ? null : (float) $analysis['previous_progress'];
                        $change = (float) $analysis['total_progress_change'];
                        ?>
                        <article class="history-analysis-card">
                            <div>
                                <span><?= progressEscape($analysis['project_name']) ?></span>
                                <h2><?= progressEscape($analysis['building_name']) ?></h2>
                            </div>
                            <dl>
                                <div><dt><?= progressEscape(__t('latest_progress')) ?></dt><dd><?= $latest === null ? '-' : number_format($latest, 2) . '%' ?></dd></div>
                                <div><dt><?= progressEscape(__t('previous_progress')) ?></dt><dd><?= $previous === null ? '-' : number_format($previous, 2) . '%' ?></dd></div>
                                <div><dt><?= progressEscape(__t('total_progress_change')) ?></dt><dd class="<?= $change < 0 ? 'history-change-negative' : 'history-change-positive' ?>"><?= $latest === null ? '-' : (($change >= 0 ? '+' : '') . number_format($change, 2) . '%') ?></dd></div>
                                <div><dt><?= progressEscape(__t('historical_reports')) ?></dt><dd><?= (int) $analysis['report_count'] ?></dd></div>
                                <div><dt><?= progressEscape(__t('last_report_date')) ?></dt><dd><?= $analysis['last_report_date'] === null ? '-' : progressEscape($analysis['last_report_date']) ?></dd></div>
                            </dl>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php else: ?>
                <section class="progress-panel"><p class="progress-empty"><?= progressEscape(__t('no_building_history')) ?></p></section>
            <?php endif; ?>

            <section class="progress-panel history-chart-panel">
                <div class="progress-panel-heading">
                    <h2><?= progressEscape(__t('progress_trend')) ?></h2>
                </div>
                <div class="history-trend-chart" data-history-trend aria-label="<?= progressEscape(__t('progress_trend')) ?>"></div>
            </section>

            <section class="progress-panel">
                <div class="progress-table-wrapper">
                    <table class="progress-table history-table">
                        <thead>
                            <tr>
                                <th><?= progressEscape(__t('progress_report_date')) ?></th>
                                <th><?= progressEscape(__t('progress_project')) ?></th>
                                <th><?= progressEscape(__t('progress_building')) ?></th>
                                <th><?= progressEscape(__t('progress_report_type')) ?></th>
                                <th><?= progressEscape(__t('previous_progress')) ?></th>
                                <th><?= progressEscape(__t('current_progress')) ?></th>
                                <th><?= progressEscape(__t('progress_change')) ?></th>
                                <th><?= progressEscape(__t('submitted_by')) ?></th>
                                <th><?= progressEscape(__t('report_notes')) ?></th>
                                <th><?= progressEscape(__t('actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($history['reports'] === []): ?>
                                <tr><td colspan="10" class="progress-empty"><?= progressEscape(__t($hasFilters ? 'no_progress_history_match' : 'no_progress_history')) ?></td></tr>
                            <?php else: ?>
                                <?php foreach ($history['reports'] as $report): ?>
                                    <?php
                                    $previous = $report['previous_completion_percentage'] === null ? null : (float) $report['previous_completion_percentage'];
                                    $current = (float) $report['completion_percentage'];
                                    $change = $previous === null ? null : $current - $previous;
                                    ?>
                                    <tr>
                                        <td><?= progressEscape($report['report_date']) ?></td>
                                        <td><strong><?= progressEscape($report['project_code']) ?></strong><br><?= progressEscape($report['project_name']) ?></td>
                                        <td><strong><?= progressEscape($report['building_code']) ?></strong><br><?= progressEscape($report['building_name']) ?></td>
                                        <td><?= progressEscape(progressTypeLabel($report['report_type'])) ?></td>
                                        <td><?= $previous === null ? '-' : number_format($previous, 2) . '%' ?></td>
                                        <td><strong><?= number_format($current, 2) ?>%</strong></td>
                                        <td class="<?= $change !== null && $change < 0 ? 'history-change-negative' : 'history-change-positive' ?>">
                                            <?= $change === null ? '-' : (($change >= 0 ? '+' : '') . number_format($change, 2) . '%') ?>
                                        </td>
                                        <td><?= progressEscape($report['submitted_by_name'] ?: __t('administrator')) ?></td>
                                        <td><?= progressEscape($report['notes'] ?: '-') ?></td>
                                        <td><a href="/progress-reports/view.php?id=<?= (int) $report['id'] ?>"><?= progressEscape(__t('view_progress_details')) ?></a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($history['pages'] > 1): ?>
                    <nav class="progress-pagination" aria-label="<?= progressEscape(__t('progress_history_title')) ?>">
                        <?php for ($pageNumber = 1; $pageNumber <= $history['pages']; $pageNumber++): ?>
                            <?php $pageQuery = http_build_query($queryParams + ['page' => $pageNumber]); ?>
                            <a href="/progress-history/index.php?<?= progressEscape($pageQuery) ?>" class="<?= $pageNumber === $history['page'] ? 'active' : '' ?>">
                                <?= $pageNumber ?>
                            </a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>
<script>
window.BCMS_HISTORY_TREND_LABELS = <?= json_encode($trendLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
window.BCMS_HISTORY_TREND_VALUES = <?= json_encode($trendValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
window.BCMS_HISTORY_NO_DATA = <?= json_encode(__t('no_progress_history'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
</body>
</html>
