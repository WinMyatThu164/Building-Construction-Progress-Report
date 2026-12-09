<?php

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';

AuthMiddleware::check();

function reportEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function reportProjectStatus($status): string
{
    $statuses = [
        'planned' => 'စီစဉ်ဆဲ',
        'ongoing' => 'ဆောင်ရွက်ဆဲ',
        'completed' => 'ပြီးစီး',
        'on_hold' => 'ခေတ္တရပ်ဆိုင်း',
        'cancelled' => 'ပယ်ဖျက်',
    ];

    return $statuses[$status] ?? 'မသတ်မှတ်ရသေး';
}

function reportObservationType($type): string
{
    $types = [
        'site_condition' => 'လုပ်ငန်းခွင်အခြေအနေ',
        'issue' => 'ပြဿနာ',
        'finding' => 'တွေ့ရှိချက်',
    ];

    return $types[$type] ?? $type;
}

$reportError = null;

$summary = [
    'projects' => 0,
    'inspections' => 0,
    'observations' => 0,
    'progress' => 0,
];

$inspectionStats = [];
$observationStats = [];
$projects = [];
$recentProgress = [];
$filterProjects = [];

// Read and validate filter values.
$selectedProjectId = isset($_GET['project_id']) && ctype_digit((string)$_GET['project_id'])
    ? (int)$_GET['project_id']
    : 0;

$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo = trim((string)($_GET['date_to'] ?? ''));

$allowedInspectionStatuses = ['pending', 'completed', 'needs_attention'];
$allowedObservationTypes = ['site_condition', 'issue', 'finding'];
$allowedResolutionStatuses = ['open', 'in_progress', 'resolved'];

$selectedInspectionStatus = in_array($_GET['inspection_status'] ?? '', $allowedInspectionStatuses, true)
    ? (string)$_GET['inspection_status']
    : '';

$selectedObservationType = in_array($_GET['observation_type'] ?? '', $allowedObservationTypes, true)
    ? (string)$_GET['observation_type']
    : '';

$selectedResolutionStatus = in_array($_GET['resolution_status'] ?? '', $allowedResolutionStatuses, true)
    ? (string)$_GET['resolution_status']
    : '';

$isValidReportDate = static function (string $date): bool {
    if ($date === '') {
        return true;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed !== false && $parsed->format('Y-m-d') === $date;
};

if (!$isValidReportDate($dateFrom)) {
    $dateFrom = '';
}

if (!$isValidReportDate($dateTo)) {
    $dateTo = '';
}

if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
}

try {
    // Projects available in the Project filter.
    $filterProjectsQuery = $pdo->query("
        SELECT id, project_code, project_name
        FROM projects
        WHERE workflow_status = 'report_analyze'
        ORDER BY project_name ASC
    ");

    $filterProjects = $filterProjectsQuery->fetchAll(PDO::FETCH_ASSOC);

    // Project filter conditions.
    $projectConditions = ["p.workflow_status = 'report_analyze'"];
    $projectParams = [];

    if ($selectedProjectId > 0) {
        $projectConditions[] = 'p.id = :project_id';
        $projectParams['project_id'] = $selectedProjectId;
    }

    $projectWhereSql = implode(' AND ', $projectConditions);

    // Inspection filter conditions.
    $inspectionConditions = ["p.workflow_status = 'report_analyze'"];
    $inspectionParams = [];

    if ($selectedProjectId > 0) {
        $inspectionConditions[] = 'p.id = :inspection_project_id';
        $inspectionParams['inspection_project_id'] = $selectedProjectId;
    }

    if ($dateFrom !== '') {
        $inspectionConditions[] = 'si.inspection_date >= :inspection_date_from';
        $inspectionParams['inspection_date_from'] = $dateFrom;
    }

    if ($dateTo !== '') {
        $inspectionConditions[] = 'si.inspection_date <= :inspection_date_to';
        $inspectionParams['inspection_date_to'] = $dateTo;
    }

    if ($selectedInspectionStatus !== '') {
        $inspectionConditions[] = 'si.inspection_status = :inspection_status';
        $inspectionParams['inspection_status'] = $selectedInspectionStatus;
    }

    $inspectionWhereSql = implode(' AND ', $inspectionConditions);

    // Observation filter conditions.
    $observationConditions = ["p.workflow_status = 'report_analyze'"];
    $observationParams = [];

    if ($selectedProjectId > 0) {
        $observationConditions[] = 'p.id = :observation_project_id';
        $observationParams['observation_project_id'] = $selectedProjectId;
    }

    if ($dateFrom !== '') {
        $observationConditions[] = 'si.inspection_date >= :observation_date_from';
        $observationParams['observation_date_from'] = $dateFrom;
    }

    if ($dateTo !== '') {
        $observationConditions[] = 'si.inspection_date <= :observation_date_to';
        $observationParams['observation_date_to'] = $dateTo;
    }

    if ($selectedInspectionStatus !== '') {
        $observationConditions[] = 'si.inspection_status = :observation_inspection_status';
        $observationParams['observation_inspection_status'] = $selectedInspectionStatus;
    }

    if ($selectedObservationType !== '') {
        $observationConditions[] = 'so.observation_type = :observation_type';
        $observationParams['observation_type'] = $selectedObservationType;
    }

    if ($selectedResolutionStatus !== '') {
        $observationConditions[] = 'so.resolution_status = :resolution_status';
        $observationParams['resolution_status'] = $selectedResolutionStatus;
    }

    $observationWhereSql = implode(' AND ', $observationConditions);

    // Summary: projects and current average completion.
    $projectsQuery = $pdo->prepare("
        SELECT
            p.id,
            p.project_code,
            p.project_name,
            p.project_status,
            p.completion_percentage,
            p.location,
            p.start_date,
            p.end_date
        FROM projects p
        WHERE {$projectWhereSql}
        ORDER BY p.updated_at DESC
    ");

    $projectsQuery->execute($projectParams);
    $projects = $projectsQuery->fetchAll(PDO::FETCH_ASSOC);

    $summary['projects'] = count($projects);

    if ($summary['projects'] > 0) {
        $totalProgress = array_sum(array_map(
            static fn($project) => (float)$project['completion_percentage'],
            $projects
        ));

        $summary['progress'] = round($totalProgress / $summary['projects'], 1);
    }

    // Summary: inspections.
    $inspectionQuery = $pdo->prepare("
        SELECT COUNT(si.id)
        FROM site_inspections si
        INNER JOIN projects p ON p.id = si.project_id
        WHERE {$inspectionWhereSql}
    ");

    $inspectionQuery->execute($inspectionParams);
    $summary['inspections'] = (int)$inspectionQuery->fetchColumn();

    // Summary: observations.
    $observationQuery = $pdo->prepare("
        SELECT COUNT(so.id)
        FROM site_observations so
        INNER JOIN site_inspections si ON si.id = so.inspection_id
        INNER JOIN projects p ON p.id = si.project_id
        WHERE {$observationWhereSql}
    ");

    $observationQuery->execute($observationParams);
    $summary['observations'] = (int)$observationQuery->fetchColumn();

    // Chart: inspection status.
    $inspectionStatsQuery = $pdo->prepare("
        SELECT
            si.inspection_status,
            COUNT(*) AS total
        FROM site_inspections si
        INNER JOIN projects p ON p.id = si.project_id
        WHERE {$inspectionWhereSql}
        GROUP BY si.inspection_status
    ");

    $inspectionStatsQuery->execute($inspectionParams);
    $inspectionStats = $inspectionStatsQuery->fetchAll(PDO::FETCH_ASSOC);

    // Chart and table: observation analysis.
    $observationStatsQuery = $pdo->prepare("
        SELECT
            so.observation_type,
            so.resolution_status,
            COUNT(*) AS total
        FROM site_observations so
        INNER JOIN site_inspections si ON si.id = so.inspection_id
        INNER JOIN projects p ON p.id = si.project_id
        WHERE {$observationWhereSql}
        GROUP BY so.observation_type, so.resolution_status
    ");

    $observationStatsQuery->execute($observationParams);
    $observationStats = $observationStatsQuery->fetchAll(PDO::FETCH_ASSOC);

    // Recent progress: project and date filters.
    $progressConditions = ["p.workflow_status = 'report_analyze'"];
    $progressParams = [];

    if ($selectedProjectId > 0) {
        $progressConditions[] = 'p.id = :progress_project_id';
        $progressParams['progress_project_id'] = $selectedProjectId;
    }

    if ($dateFrom !== '') {
        $progressConditions[] = 'pr.progress_date >= :progress_date_from';
        $progressParams['progress_date_from'] = $dateFrom;
    }

    if ($dateTo !== '') {
        $progressConditions[] = 'pr.progress_date <= :progress_date_to';
        $progressParams['progress_date_to'] = $dateTo;
    }

    $progressWhereSql = implode(' AND ', $progressConditions);

    $progressQuery = $pdo->prepare("
        SELECT
            pr.progress_date,
            pr.progress_percentage,
            pr.progress_description,
            p.project_code,
            p.project_name
        FROM progress_records pr
        INNER JOIN projects p ON p.id = pr.project_id
        WHERE {$progressWhereSql}
        ORDER BY pr.progress_date DESC, pr.id DESC
        LIMIT 5
    ");

    $progressQuery->execute($progressParams);
    $recentProgress = $progressQuery->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Report page error: ' . $e->getMessage());
    $reportError = 'အစီရင်ခံစာအချက်အလက်များ ရယူရာတွင် အမှားတစ်ခု ဖြစ်ပွားခဲ့သည်။';
}

require_once APP_ROOT . '/resources/views/layouts/sidebar.php';

?>

<link rel="stylesheet" href="/assets/css/dashboard.css?v=20261209-blue">
<link rel="stylesheet" href="/assets/css/reports.css?v=20261209-blue">

<div class="main-wrapper">

    <header class="topbar">
        <div>
            <h2>အစီရင်ခံစာနှင့် သုံးသပ်ချက်</h2>
            <p>စီမံကိန်းအချက်အလက်များကို စုစည်းလေ့လာခြင်း</p>
        </div>
    </header>

    <main class="content">

        <section class="report-welcome">
            <div>
                <span class="report-eyebrow">REPORT & ANALYZE</span>
                <h1>အစီရင်ခံစာနှင့် အချက်အလက်သုံးသပ်ခြင်း</h1>
                <p>
                    စီမံကိန်းတိုးတက်မှု၊ လုပ်ငန်းခွင်စစ်ဆေးမှုနှင့်
                    တွေ့ရှိချက်များကို စုစည်းသုံးသပ်နိုင်ပါသည်။
                </p>
            </div>

            <button type="button" class="report-print-button" id="reportPrintButton">
                Print / PDF ထုတ်ရန်
            </button>
        </section>

        <?php if ($reportError): ?>
            <div class="report-error">
                <?= reportEscape($reportError) ?>
            </div>
        <?php endif; ?>

        <section class="report-filter-card">
            <div class="report-filter-heading">
                <h2>အစီရင်ခံစာ စစ်ထုတ်ခြင်း</h2>
                <p>စီမံကိန်း၊ ရက်စွဲနှင့် မှတ်တမ်းအခြေအနေများအလိုက် ရွေးချယ်နိုင်ပါသည်။</p>
            </div>

            <form method="GET" action="" class="report-filter-form">

                <div class="report-filter-field">
                    <label for="project_id">စီမံကိန်း</label>
                    <select name="project_id" id="project_id">
                        <option value="">စီမံကိန်းအားလုံး</option>
                        <?php foreach ($filterProjects as $filterProject): ?>
                            <option
                                value="<?= (int)$filterProject['id'] ?>"
                                <?= $selectedProjectId === (int)$filterProject['id'] ? 'selected' : '' ?>
                            >
                                <?= reportEscape($filterProject['project_code'] . ' - ' . $filterProject['project_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="report-filter-field">
                    <label for="date_from">စတင်ရက်စွဲ</label>
                    <input
                        type="date"
                        name="date_from"
                        id="date_from"
                        value="<?= reportEscape($dateFrom) ?>"
                    >
                </div>

                <div class="report-filter-field">
                    <label for="date_to">ပြီးဆုံးရက်စွဲ</label>
                    <input
                        type="date"
                        name="date_to"
                        id="date_to"
                        value="<?= reportEscape($dateTo) ?>"
                    >
                </div>

                <div class="report-filter-field">
                    <label for="inspection_status">စစ်ဆေးမှုအခြေအနေ</label>
                    <select name="inspection_status" id="inspection_status">
                        <option value="">အခြေအနေအားလုံး</option>
                        <option value="pending" <?= $selectedInspectionStatus === 'pending' ? 'selected' : '' ?>>စစ်ဆေးရန်</option>
                        <option value="completed" <?= $selectedInspectionStatus === 'completed' ? 'selected' : '' ?>>ပြီးစီး</option>
                        <option value="needs_attention" <?= $selectedInspectionStatus === 'needs_attention' ? 'selected' : '' ?>>အထူးဂရုပြုရန်</option>
                    </select>
                </div>

                <div class="report-filter-field">
                    <label for="observation_type">တွေ့ရှိချက်အမျိုးအစား</label>
                    <select name="observation_type" id="observation_type">
                        <option value="">အမျိုးအစားအားလုံး</option>
                        <option value="site_condition" <?= $selectedObservationType === 'site_condition' ? 'selected' : '' ?>>လုပ်ငန်းခွင်အခြေအနေ</option>
                        <option value="issue" <?= $selectedObservationType === 'issue' ? 'selected' : '' ?>>ပြဿနာ</option>
                        <option value="finding" <?= $selectedObservationType === 'finding' ? 'selected' : '' ?>>တွေ့ရှိချက်</option>
                    </select>
                </div>

                <div class="report-filter-field">
                    <label for="resolution_status">ဖြေရှင်းမှုအခြေအနေ</label>
                    <select name="resolution_status" id="resolution_status">
                        <option value="">အခြေအနေအားလုံး</option>
                        <option value="open" <?= $selectedResolutionStatus === 'open' ? 'selected' : '' ?>>မဖြေရှင်းရသေး</option>
                        <option value="in_progress" <?= $selectedResolutionStatus === 'in_progress' ? 'selected' : '' ?>>ဆောင်ရွက်ဆဲ</option>
                        <option value="resolved" <?= $selectedResolutionStatus === 'resolved' ? 'selected' : '' ?>>ဖြေရှင်းပြီး</option>
                    </select>
                </div>

                <div class="report-filter-actions">
                    <button type="submit" class="report-filter-apply">
                        စစ်ထုတ်မည်
                    </button>
                    <a href="/reports/index.php" class="report-filter-reset">
                        ပြန်လည်သတ်မှတ်မည်
                    </a>
                </div>

            </form>
        </section>

        <section class="report-summary-grid">

            <article class="report-summary-card">
                <span>အစီရင်ခံနိုင်သော စီမံကိန်း</span>
                <strong><?= number_format($summary['projects']) ?></strong>
                <small>Report & Analyze အဆင့်</small>
            </article>

            <article class="report-summary-card">
                <span>လုပ်ငန်းခွင်စစ်ဆေးမှု</span>
                <strong><?= number_format($summary['inspections']) ?></strong>
                <small>စုစုပေါင်း စစ်ဆေးမှုမှတ်တမ်း</small>
            </article>

            <article class="report-summary-card">
                <span>တွေ့ရှိချက်နှင့် မှတ်တမ်းများ</span>
                <strong><?= number_format($summary['observations']) ?></strong>
                <small>လုပ်ငန်းခွင်အချက်အလက်များ</small>
            </article>

            <article class="report-summary-card">
                <span>ပျမ်းမျှ တိုးတက်မှု</span>
                <strong><?= number_format($summary['progress'], 1) ?>%</strong>
                <small>စီမံကိန်းအားလုံး၏ ပျမ်းမျှ</small>
            </article>

        </section>

        <section class="report-section">
            <div class="report-section-heading">
                <div>
                    <h2>စီမံကိန်းတိုးတက်မှု သုံးသပ်ချက်</h2>
                    <p>စီမံကိန်းတစ်ခုချင်းစီ၏ တိုးတက်မှုရာခိုင်နှုန်း</p>
                </div>
            </div>
            <div class="report-chart-card">
                <canvas id="projectProgressChart"></canvas>
            </div>
        </section>

        <section class="report-chart-grid">
            <article class="report-section">
                <div class="report-section-heading">
                    <div>
                        <h2>လုပ်ငန်းခွင်စစ်ဆေးမှု Chart</h2>
                        <p>စစ်ဆေးမှုအခြေအနေအလိုက် ခွဲခြမ်းစိတ်ဖြာခြင်း</p>
                    </div>
                </div>
                <div class="report-chart-card">
                    <canvas id="inspectionStatusChart"></canvas>
                </div>
            </article>

            <article class="report-section">
                <div class="report-section-heading">
                    <div>
                        <h2>တွေ့ရှိချက်များ Chart</h2>
                        <p>တွေ့ရှိချက်နှင့် ဖြေရှင်းမှုအခြေအနေ</p>
                    </div>
                </div>
                <div class="report-chart-card">
                    <canvas id="observationAnalysisChart"></canvas>
                </div>
            </article>
        </section>

        <section class="report-section">
            <div class="report-section-heading">
                <div>
                    <h2>လုပ်ငန်းခွင်စစ်ဆေးမှု အခြေအနေ</h2>
                    <p>စစ်ဆေးမှုမှတ်တမ်းများကို အခြေအနေအလိုက် ကြည့်ရှုခြင်း</p>
                </div>
            </div>

            <div class="report-analysis-card">
                <?php if (empty($inspectionStats)): ?>
                    <p class="report-empty">စစ်ဆေးမှုမှတ်တမ်း မရှိသေးပါ။</p>
                <?php else: ?>
                    <?php foreach ($inspectionStats as $item): ?>
                        <?php
                        $statusLabels = [
                            'pending' => 'စစ်ဆေးရန်',
                            'completed' => 'ပြီးစီး',
                            'needs_attention' => 'အထူးဂရုပြုရန်',
                        ];

                        $label = $statusLabels[$item['inspection_status']]
                            ?? $item['inspection_status'];

                        $total = (int)$item['total'];
                        $percentage = $summary['inspections'] > 0
                            ? ($total / $summary['inspections']) * 100
                            : 0;
                        ?>
                        <div class="report-bar-row">
                            <div class="report-bar-label">
                                <span><?= reportEscape($label) ?></span>
                                <strong><?= number_format($total) ?></strong>
                            </div>
                            <div class="report-bar-track">
                                <div class="report-bar-fill" style="width: <?= min(100, $percentage) ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <section class="report-section">
            <div class="report-section-heading">
                <div>
                    <h2>တွေ့ရှိချက်များ သုံးသပ်ချက်</h2>
                    <p>လုပ်ငန်းခွင်အခြေအနေ၊ ပြဿနာနှင့် တွေ့ရှိချက်များ</p>
                </div>
            </div>

            <div class="report-table-wrapper">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>အမျိုးအစား</th>
                            <th>ဖြေရှင်းမှုအခြေအနေ</th>
                            <th>အရေအတွက်</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($observationStats)): ?>
                            <tr>
                                <td colspan="3" class="report-empty">
                                    တွေ့ရှိချက်မှတ်တမ်း မရှိသေးပါ။
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($observationStats as $item): ?>
                                <?php
                                $resolutionLabels = [
                                    'open' => 'မဖြေရှင်းရသေး',
                                    'in_progress' => 'ဆောင်ရွက်ဆဲ',
                                    'resolved' => 'ဖြေရှင်းပြီး',
                                ];
                                ?>
                                <tr>
                                    <td><?= reportEscape(reportObservationType($item['observation_type'])) ?></td>
                                    <td><?= reportEscape($resolutionLabels[$item['resolution_status']] ?? $item['resolution_status']) ?></td>
                                    <td><?= number_format((int)$item['total']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="report-section">
            <div class="report-section-heading">
                <div>
                    <h2>စီမံကိန်းအစီရင်ခံစာ</h2>
                    <p>Report & Analyze အဆင့်သို့ ရောက်ရှိနေသော စီမံကိန်းများ</p>
                </div>
            </div>

            <div class="report-table-wrapper">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>စီမံကိန်းကုဒ်</th>
                            <th>စီမံကိန်းအမည်</th>
                            <th>အခြေအနေ</th>
                            <th>တိုးတက်မှု</th>
                            <th>တည်နေရာ</th>
                            <th>အသေးစိတ်</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($projects)): ?>
                            <tr>
                                <td colspan="6" class="report-empty">
                                    အစီရင်ခံနိုင်သော စီမံကိန်း မရှိသေးပါ။
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($projects as $project): ?>
                                <tr>
                                    <td><?= reportEscape($project['project_code']) ?></td>
                                    <td><?= reportEscape($project['project_name']) ?></td>
                                    <td><?= reportEscape(reportProjectStatus($project['project_status'])) ?></td>
                                    <td><?= number_format((float)$project['completion_percentage'], 1) ?>%</td>
                                    <td><?= reportEscape($project['location'] ?: '—') ?></td>
                                    <td>
                                        <a class="report-view-link"
                                           href="/projects/show.php?id=<?= (int)$project['id'] ?>">
                                            ကြည့်ရှုရန်
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="report-section">
            <div class="report-section-heading">
                <div>
                    <h2>နောက်ဆုံး တိုးတက်မှုမှတ်တမ်းများ</h2>
                    <p>စီမံကိန်းတိုးတက်မှု နောက်ဆုံးမှတ်တမ်း ၅ ခု</p>
                </div>
            </div>

            <div class="report-table-wrapper">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>ရက်စွဲ</th>
                            <th>စီမံကိန်း</th>
                            <th>တိုးတက်မှု</th>
                            <th>ဖော်ပြချက်</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentProgress)): ?>
                            <tr>
                                <td colspan="4" class="report-empty">
                                    တိုးတက်မှုမှတ်တမ်း မရှိသေးပါ။
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentProgress as $record): ?>
                                <tr>
                                    <td><?= reportEscape($record['progress_date']) ?></td>
                                    <td><?= reportEscape($record['project_code'] . ' - ' . $record['project_name']) ?></td>
                                    <td><?= number_format((float)$record['progress_percentage'], 1) ?>%</td>
                                    <td><?= reportEscape($record['progress_description'] ?: '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </main>
</div>


<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    if (typeof Chart === 'undefined') {
        console.error('Chart.js could not be loaded.');
        return;
    }

    const projectData = <?= json_encode(
        array_map(static function ($project) {
            return [
                'label' => $project['project_code'] . ' - ' . $project['project_name'],
                'progress' => (float)$project['completion_percentage']
            ];
        }, $projects),
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const inspectionData = <?= json_encode(
        array_map(static function ($item) {
            $labels = [
                'pending' => 'စစ်ဆေးရန်',
                'completed' => 'ပြီးစီး',
                'needs_attention' => 'အထူးဂရုပြုရန်'
            ];

            return [
                'label' => $labels[$item['inspection_status']] ?? $item['inspection_status'],
                'total' => (int)$item['total']
            ];
        }, $inspectionStats),
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const observationData = <?= json_encode(
        $observationStats,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    const navy = '#1d4ed8';
    const blue = '#2563eb';

    // Project Progress Chart
    const projectCanvas = document.getElementById('projectProgressChart');

    if (projectCanvas) {
        new Chart(projectCanvas, {
            type: 'bar',
            data: {
                labels: projectData.map(item => item.label),
                datasets: [{
                    label: 'တိုးတက်မှု (%)',
                    data: projectData.map(item => item.progress),
                    backgroundColor: blue,
                    borderRadius: 6,
                    barThickness: 25
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        beginAtZero: true,
                        max: 100,
                        title: {
                            display: true,
                            text: 'တိုးတက်မှု (%)'
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }

    // Inspection Status Chart
    const inspectionCanvas = document.getElementById('inspectionStatusChart');

    if (inspectionCanvas) {
        new Chart(inspectionCanvas, {
            type: 'doughnut',
            data: {
                labels: inspectionData.map(item => item.label),
                datasets: [{
                    data: inspectionData.map(item => item.total),
                    backgroundColor: [blue, navy, '#8292a8'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

    // Observation Analysis Chart
    const observationCanvas = document.getElementById('observationAnalysisChart');

    if (observationCanvas) {
        const typeLabels = {
            site_condition: 'လုပ်ငန်းခွင်အခြေအနေ',
            issue: 'ပြဿနာ',
            finding: 'တွေ့ရှိချက်'
        };

        const resolutionLabels = {
            open: 'မဖြေရှင်းရသေး',
            in_progress: 'ဆောင်ရွက်ဆဲ',
            resolved: 'ဖြေရှင်းပြီး'
        };

        const observationTypes = [
            ...new Set(observationData.map(item => item.observation_type))
        ];

        const resolutionStatuses = ['open', 'in_progress', 'resolved'];

        const observationDatasets = resolutionStatuses.map((status, index) => ({
            label: resolutionLabels[status],
            data: observationTypes.map(type => {
                const item = observationData.find(
                    row => row.observation_type === type &&
                           row.resolution_status === status
                );

                return item ? Number(item.total) : 0;
            }),
            backgroundColor: [blue, '#8292a8', navy][index],
            borderRadius: 5
        }));

        new Chart(observationCanvas, {
            type: 'bar',
            data: {
                labels: observationTypes.map(
                    type => typeLabels[type] || type
                ),
                datasets: observationDatasets
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        stacked: true
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

    // Prepare report charts before printing.
    const printButton = document.getElementById('reportPrintButton');

    const refreshReportCharts = function () {
        [
            'projectProgressChart',
            'inspectionStatusChart',
            'observationAnalysisChart'
        ].forEach(function (canvasId) {
            const canvas = document.getElementById(canvasId);

            if (canvas) {
                const chart = Chart.getChart(canvas);

                if (chart) {
                    chart.resize();
                    chart.update('none');
                }
            }
        });
    };

    if (printButton) {
        printButton.addEventListener('click', function () {
            refreshReportCharts();

            window.setTimeout(function () {
                window.print();
            }, 250);
        });
    }

    window.addEventListener('beforeprint', refreshReportCharts);
    window.addEventListener('afterprint', refreshReportCharts);

});
</script>

