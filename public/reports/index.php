<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ReportController.php';

AuthMiddleware::check();

$controller = new ReportController($pdo);

$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

$label = static function (string $english, string $myanmar) use ($language): string {
    return $language === 'en' ? $english : $myanmar;
};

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
            && ($errors['warning_count'] !== 0 || $errors['error_count'] !== 0)
        )
    ) {
        return '';
    }

    return $date;
};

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

$period = is_scalar($_GET['period'] ?? null)
    ? (string) $_GET['period']
    : 'monthly';

if (!in_array($period, ['weekly', 'monthly'], true)) {
    $period = 'monthly';
}

$projects = $controller->getProjects();
$buildings = $controller->getBuildings($projectId);

$validBuildingIds = array_map(
    static fn (array $building): int => (int) $building['id'],
    $buildings
);

if ($buildingId > 0 && !in_array($buildingId, $validBuildingIds, true)) {
    $buildingId = 0;
}

$filters = [
    'project_id' => $projectId,
    'building_id' => $buildingId,
    'report_type' => $reportType,
    'start_date' => $startDate,
    'end_date' => $endDate,
];

$summary = $controller->getSummary($filters);
$buildingProgress = $controller->getBuildingProgress($filters);
$periodAnalysis = $controller->getPeriodAnalysis($filters, $period);
$reportRows = $controller->getReportRows($filters, 500);

$queryParams = array_filter([
    'project_id' => $projectId ?: null,
    'building_id' => $buildingId ?: null,
    'report_type' => $reportType,
    'start_date' => $startDate,
    'end_date' => $endDate,
    'period' => $period,
], static fn (mixed $value): bool => $value !== null && $value !== '');

$hasFilters = $queryParams !== [];
$exportQuery = http_build_query($queryParams);
$adminName = $escape($_SESSION['admin_name'] ?? 'Admin');

$progressLabel = static function (mixed $value): string {
    return number_format((float) $value, 2) . '%';
};

$periodTitle = $period === 'weekly'
    ? $label('Weekly Analysis', 'အပတ်စဉ် သုံးသပ်ချက်')
    : $label('Monthly Analysis', 'လစဉ် သုံးသပ်ချက်');

?>
<!DOCTYPE html>
<html lang="<?= $escape($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($label('Reports & Export', 'အစီရင်ခံစာနှင့် ထုတ်ယူခြင်း')) ?> | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/reports.css?v=20261212">
</head>
<body class="dashboard-page reports-page">
<div class="app-layout">
    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">
        <header class="topbar">
            <div class="page-heading">
                <h1><?= $escape($label('Reports & Export', 'အစီရင်ခံစာနှင့် ထုတ်ယူခြင်း')) ?></h1>
                <p class="page-subtitle">
                    <?= $escape($label(
                        'Live construction progress reports and project analysis',
                        'ဆောက်လုပ်ရေးလုပ်ငန်း တိုးတက်မှုအစီရင်ခံစာနှင့် စီမံကိန်းသုံးသပ်ချက်'
                    )) ?>
                </p>
            </div>
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role"><?= $escape(__t('administrator')) ?></div>
                </div>
            </div>
        </header>

        <main class="content reports-content">
            <section class="report-welcome">
                <div>
                    <span class="report-eyebrow"><?= $escape($label('REPORT CENTER', 'အစီရင်ခံစာကဏ္ဍ')) ?></span>
                    <h1><?= $escape($label('Construction Progress Overview', 'ဆောက်လုပ်ရေးလုပ်ငန်း တိုးတက်မှုအခြေအနေ')) ?></h1>
                    <p><?= $escape($label(
                        'Review the latest building progress, reporting activity and historical performance.',
                        'အဆောက်အအုံတစ်ခုချင်းစီ၏ နောက်ဆုံးတိုးတက်မှုနှင့် ယခင်အစီရင်ခံစာများကို လေ့လာနိုင်ပါသည်။'
                    )) ?></p>
                </div>
                <button class="report-print-button" type="button" onclick="window.print()">
                    <?= $escape($label('Print / Save PDF', 'ပုံနှိပ် / PDF သိမ်းရန်')) ?>
                </button>
            </section>

            <section class="report-filter-card">
                <div class="report-filter-heading">
                    <div>
                        <h2><?= $escape($label('Report Filters', 'အစီရင်ခံစာ စစ်ထုတ်ရန်')) ?></h2>
                        <p><?= $escape($label(
                            'Choose a project, building or reporting period.',
                            'စီမံကိန်း၊ အဆောက်အအုံနှင့် ရက်စွဲကာလကို ရွေးချယ်ပါ။'
                        )) ?></p>
                    </div>
                </div>

                <form class="report-filter-form" method="get" action="/reports/index.php">
                    <div class="report-filter-field">
                        <label for="report_project"><?= $escape(__t('progress_project')) ?></label>
                        <select id="report_project" name="project_id">
                            <option value=""><?= $escape(__t('all_projects')) ?></option>
                            <?php foreach ($projects as $project): ?>
                                <option value="<?= (int) $project['id'] ?>" <?= $projectId === (int) $project['id'] ? 'selected' : '' ?>>
                                    <?= $escape($project['project_code'] . ' - ' . $project['project_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="report-filter-field">
                        <label for="report_building"><?= $escape(__t('progress_building')) ?></label>
                        <select id="report_building" name="building_id">
                            <option value=""><?= $escape(__t('all_buildings')) ?></option>
                            <?php foreach ($buildings as $building): ?>
                                <option value="<?= (int) $building['id'] ?>" <?= $buildingId === (int) $building['id'] ? 'selected' : '' ?>>
                                    <?= $escape($building['building_code'] . ' - ' . $building['building_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="report-filter-field">
                        <label for="report_type"><?= $escape(__t('progress_report_type')) ?></label>
                        <select id="report_type" name="report_type">
                            <option value=""><?= $escape(__t('all_progress_types')) ?></option>
                            <option value="weekly" <?= $reportType === 'weekly' ? 'selected' : '' ?>><?= $escape(__t('progress_type_weekly')) ?></option>
                            <option value="monthly" <?= $reportType === 'monthly' ? 'selected' : '' ?>><?= $escape(__t('progress_type_monthly')) ?></option>
                        </select>
                    </div>

                    <div class="report-filter-field">
                        <label for="report_start"><?= $escape(__t('start_date')) ?></label>
                        <input id="report_start" type="date" name="start_date" value="<?= $escape($startDate) ?>">
                    </div>

                    <div class="report-filter-field">
                        <label for="report_end"><?= $escape(__t('end_date')) ?></label>
                        <input id="report_end" type="date" name="end_date" value="<?= $escape($endDate) ?>">
                    </div>

                    <input type="hidden" name="period" value="<?= $escape($period) ?>">

                    <div class="report-filter-actions">
                        <button class="report-filter-apply" type="submit">
                            <?= $escape($label('Apply Filters', 'စစ်ထုတ်ရန်')) ?>
                        </button>
                        <a class="report-filter-reset" href="/reports/index.php">
                            <?= $escape(__t('clear_filters')) ?>
                        </a>
                    </div>
                </form>
            </section>

            <section class="report-summary-grid">
                <article class="report-summary-card">
                    <span><?= $escape(__t('overall_progress')) ?></span>
                    <strong><?= $progressLabel($summary['overall_progress']) ?></strong>
                    <small><?= $escape($label('Average latest progress per building', 'အဆောက်အအုံတစ်ခုချင်းစီ၏ နောက်ဆုံးတိုးတက်မှု ပျမ်းမျှ')) ?></small>
                </article>
                <article class="report-summary-card">
                    <span><?= $escape(__t('total_buildings')) ?></span>
                    <strong><?= number_format($summary['total_buildings']) ?></strong>
                    <small><?= $escape($label('Buildings in selected scope', 'ရွေးချယ်ထားသော အဆောက်အအုံများ')) ?></small>
                </article>
                <article class="report-summary-card">
                    <span><?= $escape($label('Reported Buildings', 'အစီရင်ခံစာရှိသော အဆောက်အအုံ')) ?></span>
                    <strong><?= number_format($summary['reported_buildings']) ?></strong>
                    <small><?= $escape($label('Buildings with matching reports', 'သတ်မှတ်ချက်နှင့် ကိုက်ညီသော မှတ်တမ်းရှိသည့် အဆောက်အအုံ')) ?></small>
                </article>
                <article class="report-summary-card">
                    <span><?= $escape($label('Total Progress Reports', 'တိုးတက်မှုအစီရင်ခံစာ စုစုပေါင်း')) ?></span>
                    <strong><?= number_format($summary['total_reports']) ?></strong>
                    <small><?= $escape($label('Matching submitted reports', 'စစ်ထုတ်မှုနှင့် ကိုက်ညီသော အစီရင်ခံစာများ')) ?></small>
                </article>
            </section>

            <section class="report-section">
                <div class="report-section-heading">
                    <div>
                        <h2><?= $escape($label('Latest Building Progress', 'အဆောက်အအုံတစ်ခုချင်းစီ၏ နောက်ဆုံးတိုးတက်မှု')) ?></h2>
                        <p><?= $escape($label(
                            'Latest matching report for each building.',
                            'အဆောက်အအုံတစ်ခုချင်းစီ၏ နောက်ဆုံးကိုက်ညီသော အစီရင်ခံစာ။'
                        )) ?></p>
                    </div>
                </div>

                <div class="report-analysis-card">
                    <?php if ($buildingProgress === []): ?>
                        <p class="report-empty"><?= $escape($label('No building data found for the selected filters.', 'ရွေးချယ်ထားသော စစ်ထုတ်မှုအတွက် အဆောက်အအုံအချက်အလက် မရှိပါ။')) ?></p>
                    <?php else: ?>
                        <?php foreach ($buildingProgress as $building): ?>
                            <?php
                            $percentage = $building['completion_percentage'] === null
                                ? 0.0
                                : max(0.0, min(100.0, (float) $building['completion_percentage']));
                            ?>
                            <div class="report-bar-row">
                                <div class="report-bar-label">
                                    <strong><?= $escape($building['building_code'] . ' - ' . $building['building_name']) ?></strong>
                                    <span><?= $escape($building['project_name']) ?></span>
                                    <b><?= $progressLabel($percentage) ?></b>
                                </div>
                                <div class="report-bar-track" role="progressbar"
                                     aria-valuenow="<?= $escape($percentage) ?>"
                                     aria-valuemin="0" aria-valuemax="100">
                                    <div class="report-bar-fill" style="width: <?= $escape($percentage) ?>%"></div>
                                </div>
                                <small>
                                    <?= $escape($building['report_date'] ?? $label('No report yet', 'အစီရင်ခံစာ မရှိသေးပါ')) ?>
                                    · <?= number_format((int) $building['report_count']) ?>
                                    <?= $escape($label('reports', 'ကြိမ်')) ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="report-section">
                <div class="report-section-heading report-period-heading">
                    <div>
                        <h2><?= $escape($periodTitle) ?></h2>
                        <p><?= $escape($label(
                            'Average reported completion and progress change by period.',
                            'ကာလအလိုက် အစီရင်ခံထားသော တိုးတက်မှုနှင့် ပြောင်းလဲမှု ပျမ်းမျှ။'
                        )) ?></p>
                    </div>
                    <div class="report-period-switch">
                        <a class="<?= $period === 'weekly' ? 'active' : '' ?>"
                           href="/reports/index.php?<?= $escape(http_build_query($queryParams + ['period' => 'weekly'])) ?>">
                            <?= $escape($label('Weekly', 'အပတ်စဉ်')) ?>
                        </a>
                        <a class="<?= $period === 'monthly' ? 'active' : '' ?>"
                           href="/reports/index.php?<?= $escape(http_build_query($queryParams + ['period' => 'monthly'])) ?>">
                            <?= $escape($label('Monthly', 'လစဉ်')) ?>
                        </a>
                    </div>
                </div>

                <div class="report-analysis-card report-period-list">
                    <?php if ($periodAnalysis === []): ?>
                        <p class="report-empty"><?= $escape($label('No period analysis data found.', 'ကာလအလိုက် သုံးသပ်ရန် အချက်အလက် မရှိပါ။')) ?></p>
                    <?php else: ?>
                        <?php foreach ($periodAnalysis as $item): ?>
                            <?php
                            $average = max(0.0, min(100.0, (float) $item['average_progress']));
                            $change = $item['average_progress_change'] === null
                                ? null
                                : (float) $item['average_progress_change'];
                            ?>
                            <div class="report-period-row">
                                <div>
                                    <strong><?= $escape($item['period_key']) ?></strong>
                                    <small>
                                        <?= number_format((int) $item['report_count']) ?>
                                        <?= $escape($label('reports', 'ကြိမ်')) ?>
                                        · <?= number_format((int) $item['building_count']) ?>
                                        <?= $escape($label('buildings', 'အဆောက်အအုံ')) ?>
                                    </small>
                                </div>
                                <div class="report-period-progress">
                                    <div class="report-bar-track">
                                        <div class="report-bar-fill" style="width: <?= $escape($average) ?>%"></div>
                                    </div>
                                    <b><?= $progressLabel($average) ?></b>
                                </div>
                                <span class="<?= $change !== null && $change < 0 ? 'report-change-negative' : 'report-change-positive' ?>">
                                    <?= $change === null ? '-' : (($change >= 0 ? '+' : '') . number_format($change, 2) . '%') ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="report-section">
                <div class="report-section-heading">
                    <div>
                        <h2><?= $escape(__t('historical_reports')) ?></h2>
                        <p><?= $escape($label(
                            'Latest 500 matching historical progress reports.',
                            'စစ်ထုတ်မှုနှင့် ကိုက်ညီသော နောက်ဆုံးအစီရင်ခံစာ ၅၀၀ အထိ။'
                        )) ?></p>
                    </div>
                    <div class="report-export-actions">
                        <a href="/reports/export.php?format=csv<?= $exportQuery !== '' ? '&' . $escape($exportQuery) : '' ?>">
                            <?= $escape($label('Export CSV', 'CSV ထုတ်ယူရန်')) ?>
                        </a>
                        <a href="/reports/export.php?format=xls<?= $exportQuery !== '' ? '&' . $escape($exportQuery) : '' ?>">
                            <?= $escape($label('Export Excel', 'Excel ထုတ်ယူရန်')) ?>
                        </a>
                    </div>
                </div>

                <div class="report-table-wrapper">
                    <table class="report-table">
                        <thead>
                            <tr>
                                <th><?= $escape(__t('progress_report_date')) ?></th>
                                <th><?= $escape(__t('progress_project')) ?></th>
                                <th><?= $escape(__t('progress_building')) ?></th>
                                <th><?= $escape(__t('progress_report_type')) ?></th>
                                <th><?= $escape(__t('previous_progress')) ?></th>
                                <th><?= $escape(__t('current_progress')) ?></th>
                                <th><?= $escape(__t('progress_change')) ?></th>
                                <th><?= $escape(__t('submitted_by')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($reportRows === []): ?>
                                <tr>
                                    <td colspan="8" class="report-empty">
                                        <?= $escape($label('No historical reports found.', 'ယခင်အစီရင်ခံစာ မရှိပါ။')) ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($reportRows as $report): ?>
                                    <?php
                                    $previous = $report['previous_completion_percentage'] === null
                                        ? null
                                        : (float) $report['previous_completion_percentage'];
                                    $current = (float) $report['completion_percentage'];
                                    $change = $previous === null ? null : $current - $previous;
                                    ?>
                                    <tr>
                                        <td><?= $escape($report['report_date']) ?></td>
                                        <td>
                                            <strong><?= $escape($report['project_code']) ?></strong><br>
                                            <?= $escape($report['project_name']) ?>
                                        </td>
                                        <td>
                                            <strong><?= $escape($report['building_code']) ?></strong><br>
                                            <?= $escape($report['building_name']) ?>
                                        </td>
                                        <td><?= $escape($report['report_type'] === 'weekly' ? __t('progress_type_weekly') : __t('progress_type_monthly')) ?></td>
                                        <td><?= $previous === null ? '-' : $progressLabel($previous) ?></td>
                                        <td><strong><?= $progressLabel($current) ?></strong></td>
                                        <td class="<?= $change !== null && $change < 0 ? 'report-change-negative' : 'report-change-positive' ?>">
                                            <?= $change === null ? '-' : (($change >= 0 ? '+' : '') . number_format($change, 2) . '%') ?>
                                        </td>
                                        <td><?= $escape($report['submitted_by_name'] ?: __t('administrator')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <p class="report-footer-note">
                <?= $escape($label(
                    'Report figures are calculated from saved progress report records. This page is read-only.',
                    'အစီရင်ခံစာအချက်အလက်များသည် သိမ်းဆည်းထားသော တိုးတက်မှုမှတ်တမ်းများမှ တွက်ချက်ထားခြင်းဖြစ်ပြီး ဤစာမျက်နှာသည် ကြည့်ရှုရန်သာ ဖြစ်ပါသည်။'
                )) ?>
            </p>
        </main>
    </div>
</div>
</body>
</html>
