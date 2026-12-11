<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../app/controllers/ProjectController.php';

AuthMiddleware::check();

$projectController = new ProjectController($pdo);

function dashboardEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Project statistics
$projectStats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(project_status = 'ongoing') AS ongoing,
        SUM(project_status = 'completed') AS completed,
        SUM(project_status = 'planning') AS planning
    FROM projects
")->fetch(PDO::FETCH_ASSOC);

// Building statistics
$buildingStats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(building_status = 'ongoing') AS ongoing,
        SUM(building_status = 'completed') AS completed
    FROM buildings
")->fetch(PDO::FETCH_ASSOC);

// Progress report count
$totalReports = (int) $pdo->query("
    SELECT COUNT(*) FROM progress_reports
")->fetchColumn();

// Recent projects
$recentProjects = array_slice(
    $projectController->index(),
    0,
    5
);

// Latest progress report for each building
$latestProgress = $pdo->query("
    SELECT
        pr.id,
        pr.report_type,
        pr.report_date,
        pr.completion_percentage,
        b.building_code,
        b.building_name,
        p.project_name
    FROM progress_reports pr
    INNER JOIN buildings b ON b.id = pr.building_id
    INNER JOIN projects p ON p.id = b.project_id
    WHERE pr.id = (
        SELECT pr2.id
        FROM progress_reports pr2
        WHERE pr2.building_id = pr.building_id
        ORDER BY pr2.report_date DESC, pr2.id DESC
        LIMIT 1
    )
    ORDER BY pr.report_date DESC, pr.id DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$projectStatusLabels = [
    'planning' => 'စီစဉ်ဆဲ',
    'ongoing' => 'ဆောင်ရွက်ဆဲ',
    'completed' => 'ပြီးစီး',
    'on_hold' => 'ယာယီရပ်ဆိုင်း',
    'cancelled' => 'ပယ်ဖျက်'
];

$adminName = dashboardEscape(
    $_SESSION['admin_name'] ?? 'Admin'
);

$today = date('d-m-Y');
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
</head>
<body class="dashboard-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div class="page-heading">
                <h1>Dashboard</h1>
                <p class="page-subtitle">
                    ဆောက်လုပ်ရေးစီမံကိန်းများ၏ လက်ရှိအခြေအနေ အကျဉ်းချုပ်။
                </p>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role">အုပ်ချုပ်သူ</div>
                </div>
            </div>
        </header>

        <main class="content">

            <section class="welcome-section">
                <div>
                    <h2>ကြိုဆိုပါတယ်၊ <?= $adminName ?></h2>
                    <p>စီမံကိန်းနှင့် အဆောက်အအုံ တိုးတက်မှုများကို စီမံခန့်ခွဲနိုင်ပါသည်။</p>
                </div>
                <div class="date-label">
                    <?= dashboardEscape($today) ?>
                </div>
            </section>

            <section class="stats-grid">

                <article class="stat-card">
                    <div class="stat-top">
                        <span class="stat-label">စုစုပေါင်း စီမံကိန်း</span>
                        <span class="stat-icon icon-gold">P</span>
                    </div>
                    <div class="stat-number">
                        <?= (int) ($projectStats['total'] ?? 0) ?>
                    </div>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span class="stat-label">ဆောင်ရွက်ဆဲ စီမံကိန်း</span>
                        <span class="stat-icon icon-blue">↗</span>
                    </div>
                    <div class="stat-number">
                        <?= (int) ($projectStats['ongoing'] ?? 0) ?>
                    </div>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span class="stat-label">ပြီးစီးသည့် စီမံကိန်း</span>
                        <span class="stat-icon icon-green">✓</span>
                    </div>
                    <div class="stat-number">
                        <?= (int) ($projectStats['completed'] ?? 0) ?>
                    </div>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span class="stat-label">စုစုပေါင်း အဆောက်အအုံ</span>
                        <span class="stat-icon icon-orange">B</span>
                    </div>
                    <div class="stat-number">
                        <?= (int) ($buildingStats['total'] ?? 0) ?>
                    </div>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span class="stat-label">ဆောင်ရွက်ဆဲ အဆောက်အအုံ</span>
                        <span class="stat-icon icon-blue">↗</span>
                    </div>
                    <div class="stat-number">
                        <?= (int) ($buildingStats['ongoing'] ?? 0) ?>
                    </div>
                </article>

                <article class="stat-card">
                    <div class="stat-top">
                        <span class="stat-label">Progress Reports</span>
                        <span class="stat-icon icon-gold">R</span>
                    </div>
                    <div class="stat-number">
                        <?= $totalReports ?>
                    </div>
                </article>

            </section>

            <section class="panel">
                <div class="panel-header">
                    <div>
                        <h2 class="panel-title">နောက်ဆုံး စီမံကိန်းများ</h2>
                        <p class="panel-description">
                            နောက်ဆုံး မှတ်ပုံတင်ထားသော စီမံကိန်း ၅ ခု။
                        </p>
                    </div>
                    <a href="/projects/index.php" class="action-link secondary">
                        အားလုံးကြည့်ရန်
                    </a>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>စီမံကိန်း Code</th>
                                <th>စီမံကိန်းအမည်</th>
                                <th>တည်နေရာ</th>
                                <th>အဆောက်အအုံ</th>
                                <th>အခြေအနေ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentProjects)): ?>
                                <tr>
                                    <td colspan="5" class="empty-state">
                                        စီမံကိန်းစာရင်း မရှိသေးပါ။
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentProjects as $project): ?>
                                    <?php
                                    $status = $project['project_status'] ?? 'planning';
                                    ?>
                                    <tr>
                                        <td><?= dashboardEscape($project['project_code']) ?></td>
                                        <td><?= dashboardEscape($project['project_name']) ?></td>
                                        <td><?= dashboardEscape($project['township'] ?: $project['state_region']) ?></td>
                                        <td><?= (int) ($project['building_count'] ?? 0) ?></td>
                                        <td>
                                            <span class="status status-<?= dashboardEscape($status) ?>">
                                                <?= dashboardEscape($projectStatusLabels[$status] ?? $status) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel">
                <div class="panel-header">
                    <div>
                        <h2 class="panel-title">နောက်ဆုံး အဆောက်အအုံ Progress</h2>
                        <p class="panel-description">
                            အဆောက်အအုံတစ်ခုချင်းစီ၏ နောက်ဆုံး Progress Report။
                        </p>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>စီမံကိန်း</th>
                                <th>အဆောက်အအုံ Code</th>
                                <th>အဆောက်အအုံအမည်</th>
                                <th>Report ရက်စွဲ</th>
                                <th>တိုးတက်မှု</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($latestProgress)): ?>
                                <tr>
                                    <td colspan="5" class="empty-state">
                                        Progress Report မရှိသေးပါ။
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($latestProgress as $report): ?>
                                    <tr>
                                        <td><?= dashboardEscape($report['project_name']) ?></td>
                                        <td><?= dashboardEscape($report['building_code']) ?></td>
                                        <td><?= dashboardEscape($report['building_name']) ?></td>
                                        <td><?= dashboardEscape($report['report_date']) ?></td>
                                        <td>
                                            <strong>
                                                <?= number_format((float) $report['completion_percentage'], 2) ?>%
                                            </strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="quick-actions">
                <a href="/projects/index.php" class="action-link">
                    စီမံကိန်းများ စီမံရန်
                </a>
                <a href="/maps/index.php" class="action-link secondary">
                    Project Locations ကြည့်ရန်
                </a>
            </section>

        </main>
    </div>
</div>

</body>
</html>
