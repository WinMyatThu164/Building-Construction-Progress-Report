<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ProgressReportController.php';
require_once __DIR__ . '/../../app/helpers/progress_reports.php';

AuthMiddleware::check();

$controller = new ProgressReportController($pdo);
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
$projectId = $readId('project_id');
$buildingId = $readId('building_id');
$reportType = is_scalar($_GET['report_type'] ?? null)
    ? (string) $_GET['report_type']
    : '';
if (!in_array($reportType, ['weekly', 'monthly'], true)) {
    $reportType = '';
}
$reportDate = is_scalar($_GET['report_date'] ?? null)
    ? trim((string) $_GET['report_date'])
    : '';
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
    'report_date' => $reportDate,
];
$result = $controller->getList($filters, $page);
$projects = $controller->getProjects();
$buildings = $controller->getBuildings();
$csrfToken = csrfToken();
$flash = progressTakeFlash();
$queryParams = array_filter([
    'search' => $search,
    'project_id' => $projectId ?: null,
    'building_id' => $buildingId ?: null,
    'report_type' => $reportType,
    'report_date' => $reportDate,
], static fn (mixed $value): bool => $value !== null && $value !== '');
$hasFilters = $queryParams !== [];
$adminName = progressEscape($_SESSION['admin_name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="<?= progressEscape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= progressEscape(__t('progress_report_list')) ?> | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects-list.css?v=20261215-actions-1">
    <link rel="stylesheet" href="/assets/css/progress.css?v=1">
    <script src="/assets/js/progress.js?v=1" defer></script>
</head>
<body class="dashboard-page projects-list-page progress-page">
<div class="app-layout">
    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>
    <div class="main-wrapper">
        <header class="topbar">
            <div class="page-heading">
                <h1><?= progressEscape(__t('progress_report_list')) ?></h1>
                <p class="page-subtitle"><?= progressEscape(__t('progress_history_protected')) ?></p>
            </div>
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role"><?= progressEscape(__t('administrator')) ?></div>
                </div>
            </div>
        </header>
        <main class="content projects-list-content progress-page-content">
            <div class="progress-page-heading">
                <div class="progress-breadcrumb">
                    <a href="/projects/index.php"><?= progressEscape(__t('projects')) ?></a>
                    <span>/</span>
                    <span><?= progressEscape(__t('progress_report_list')) ?></span>
                </div>
                <a class="progress-primary-button" href="/progress-reports/create.php">
                    <?= progressEscape(__t('create_progress_report')) ?>
                </a>
            </div>

            <?php if ($flash !== null): ?>
                <div class="progress-alert <?= ($flash['type'] ?? '') === 'success' ? 'success' : 'error' ?>" role="status">
                    <?= progressEscape(__t((string) $flash['key'])) ?>
                </div>
            <?php endif; ?>

            <section class="progress-panel">
                <form class="progress-filter-form" method="get" action="/progress-reports/index.php" data-progress-filter>
                    <div class="progress-filter-search">
                        <label for="progress_search"><?= progressEscape(__t('search')) ?></label>
                        <input id="progress_search" type="search" name="search" value="<?= progressEscape($search) ?>" placeholder="<?= progressEscape(__t('search_progress_reports')) ?>">
                    </div>
                    <div>
                        <label for="progress_project"><?= progressEscape(__t('progress_project')) ?></label>
                        <select id="progress_project" name="project_id" data-progress-project>
                            <option value=""><?= progressEscape(__t('all_projects')) ?></option>
                            <?php foreach ($projects as $project): ?>
                                <option value="<?= (int) $project['id'] ?>" <?= $projectId === (int) $project['id'] ? 'selected' : '' ?>>
                                    <?= progressEscape($project['project_code'] . ' - ' . $project['project_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="progress_building"><?= progressEscape(__t('progress_building')) ?></label>
                        <select id="progress_building" name="building_id" data-progress-building>
                            <option value=""><?= progressEscape(__t('all_buildings')) ?></option>
                            <?php foreach ($buildings as $building): ?>
                                <option value="<?= (int) $building['id'] ?>" data-project-id="<?= (int) $building['project_id'] ?>" <?= $buildingId === (int) $building['id'] ? 'selected' : '' ?>>
                                    <?= progressEscape($building['building_code'] . ' - ' . $building['building_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="progress_type"><?= progressEscape(__t('progress_report_type')) ?></label>
                        <select id="progress_type" name="report_type">
                            <option value=""><?= progressEscape(__t('all_progress_types')) ?></option>
                            <option value="weekly" <?= $reportType === 'weekly' ? 'selected' : '' ?>><?= progressEscape(__t('progress_type_weekly')) ?></option>
                            <option value="monthly" <?= $reportType === 'monthly' ? 'selected' : '' ?>><?= progressEscape(__t('progress_type_monthly')) ?></option>
                        </select>
                    </div>
                    <div>
                        <label for="progress_date"><?= progressEscape(__t('progress_report_date')) ?></label>
                        <input id="progress_date" type="date" name="report_date" value="<?= progressEscape($reportDate) ?>">
                    </div>
                    <div class="progress-filter-actions">
                        <button class="progress-primary-button" type="submit"><?= progressEscape(__t('filter_progress_reports')) ?></button>
                        <?php if ($hasFilters): ?>
                            <a class="progress-secondary-button" href="/progress-reports/index.php"><?= progressEscape(__t('clear_filters')) ?></a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="progress-table-wrapper">
                    <table class="progress-table">
                        <thead>
                            <tr>
                                <th><?= progressEscape(__t('progress_report_date')) ?></th>
                                <th><?= progressEscape(__t('progress_project')) ?></th>
                                <th><?= progressEscape(__t('progress_building')) ?></th>
                                <th><?= progressEscape(__t('period')) ?></th>
                                <th><?= progressEscape(__t('previous_progress')) ?></th>
                                <th><?= progressEscape(__t('current_progress')) ?></th>
                                <th><?= progressEscape(__t('actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result['reports'] === []): ?>
                                <tr><td class="progress-empty" colspan="7"><?= progressEscape(__t($hasFilters ? 'no_progress_reports_match_filters' : 'no_progress_reports')) ?></td></tr>
                            <?php else: ?>
                                <?php foreach ($result['reports'] as $report): ?>
                                    <?php [$statusClass, $statusLabel] = progressStatusLabel((float) $report['completion_percentage']); ?>
                                    <tr>
                                        <td><?= progressEscape($report['report_date']) ?></td>
                                        <td><strong><?= progressEscape($report['project_code']) ?></strong><br><?= progressEscape($report['project_name']) ?></td>
                                        <td><strong><?= progressEscape($report['building_code']) ?></strong><br><?= progressEscape($report['building_name']) ?></td>
                                        <td><?= progressEscape(progressTypeLabel($report['report_type'])) ?></td>
                                        <td><?= $report['previous_completion_percentage'] === null ? '-' : progressEscape(number_format((float) $report['previous_completion_percentage'], 2) . '%') ?></td>
                                        <td><span class="progress-status-badge status-<?= progressEscape($statusClass) ?>"><?= progressEscape(number_format((float) $report['completion_percentage'], 2) . '% - ' . $statusLabel) ?></span></td>
                                        <td>
                                            <div class="progress-row-actions">
                                                <a href="/progress-reports/view.php?id=<?= (int) $report['id'] ?>"><?= progressEscape(__t('view_progress_report')) ?></a>
                                                <a href="/progress-reports/edit.php?id=<?= (int) $report['id'] ?>"><?= progressEscape(__t('edit_progress_report')) ?></a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($result['pages'] > 1): ?>
                    <nav class="progress-pagination" aria-label="<?= progressEscape(__t('progress_report_list')) ?>">
                        <?php for ($pageNumber = 1; $pageNumber <= $result['pages']; $pageNumber++): ?>
                            <?php $pageQuery = http_build_query($queryParams + ['page' => $pageNumber]); ?>
                            <a href="/progress-reports/index.php?<?= progressEscape($pageQuery) ?>" class="<?= $pageNumber === $result['page'] ? 'active' : '' ?>">
                                <?= $pageNumber ?>
                            </a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>
</body>
</html>
