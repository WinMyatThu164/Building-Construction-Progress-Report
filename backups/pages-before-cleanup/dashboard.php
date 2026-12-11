<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';

AuthMiddleware::check();

// Dashboard အတွက် အနှစ်ချုပ်အချက်အလက်များ ရယူခြင်း

$totalProjects = 0;
$ongoingProjects = 0;
$completedProjects = 0;
$pendingReviews = 0;
$recentProjects = [];

try {
    $totalProjects = (int) $pdo->query(
        "SELECT COUNT(*) FROM projects"
    )->fetchColumn();

    $ongoingProjects = (int) $pdo->query(
        "SELECT COUNT(*) FROM projects WHERE project_status = 'ongoing'"
    )->fetchColumn();

    $completedProjects = (int) $pdo->query(
        "SELECT COUNT(*) FROM projects WHERE project_status = 'completed'"
    )->fetchColumn();

    $pendingReviews = (int) $pdo->query(
        "SELECT COUNT(*) FROM projects
         WHERE workflow_status = 'make_decision'"
    )->fetchColumn();

    $stmt = $pdo->query(
        "SELECT id, project_code, project_name,
                project_status, completion_percentage,
                created_at
         FROM projects
         ORDER BY created_at DESC, id DESC
         LIMIT 5"
    );

    $recentProjects = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('BCMS Dashboard Error: ' . $e->getMessage());
}

$adminName = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

$today = date('d-m-Y');

// လုပ်ငန်းအခြေအနေအလိုက် မြန်မာဘာသာပြန်ခြင်း

function projectStatusLabel(string $status): string
{
    global $language;

    if ($language === 'en') {
        return match ($status) {
            'planned' => 'Planned',
            'ongoing' => 'Ongoing',
            'completed' => 'Completed',
            'on_hold' => 'On Hold',
            'cancelled' => 'Cancelled',
            default => 'Not specified',
        };
    }

    return match ($status) {
        'planned' => 'စီစဉ်ဆဲ',
        'ongoing' => 'ဆောင်ရွက်ဆဲ',
        'completed' => 'ပြီးစီး',
        'on_hold' => 'ယာယီရပ်ဆိုင်း',
        'cancelled' => 'ပယ်ဖျက်',
        default => 'မသတ်မှတ်ရသေး',
    };
}
?>
<!DOCTYPE html>
<html lang="<?= $language === 'en' ? 'en' : 'my' ?>">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard | BCMS</title>

    <link rel="stylesheet"
          href="/assets/css/dashboard.css">
</head>

<body class="dashboard-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <!-- အပေါ်ပိုင်း Navigation -->

        <header class="topbar">

            <div>
                <div class="page-heading"><?= htmlspecialchars($language === 'en' ? 'Dashboard' : 'Dashboard', ENT_QUOTES, 'UTF-8') ?></div>
                <div class="page-subtitle">
                    Building Construction Management System
                </div>
            </div>

            <div class="admin-profile">

                <div class="avatar">A</div>

                <div>
                    <div class="admin-name">
                        <?= $adminName ?>
                    </div>

                    <div class="admin-role">
                        Administrator Account
                    </div>
                </div>

            </div>

        </header>

        <main class="content dashboard-content">

            <!-- ကြိုဆိုစာသား -->

            <section class="welcome-section dashboard-hero">

                <div>
                    <h2><?= $language === 'en' ? 'Welcome' : 'မင်္ဂလာပါ' ?>၊ <?= $adminName ?></h2>

                    <p>
                        <?= $language === 'en'
                            ? 'Monitor project management statuses from here.'
                            : 'လုပ်ငန်းစီမံခန့်ခွဲမှု အခြေအနေများကို
                        ဤနေရာမှ စောင့်ကြည့်နိုင်ပါသည်။' ?>
                    </p>
                </div>

                <div class="date-label">
                    <?= htmlspecialchars($today, ENT_QUOTES, 'UTF-8') ?>
                </div>

            </section>

            <!-- အနှစ်ချုပ်ကတ်များ -->

            <section class="stats-grid dashboard-stats">

                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-label">
                            <?= $language === 'en' ? 'Total Projects' : 'စုစုပေါင်းလုပ်ငန်း' ?>
                        </div>

                        <div class="stat-icon icon-gold">▣</div>
                    </div>

                    <div class="stat-number">
                        <?= number_format($totalProjects) ?>
                    </div>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-label">
                            <?= $language === 'en' ? 'Ongoing Projects' : 'ဆောင်ရွက်ဆဲလုပ်ငန်း' ?>
                        </div>

                        <div class="stat-icon icon-blue">◷</div>
                    </div>

                    <div class="stat-number">
                        <?= number_format($ongoingProjects) ?>
                    </div>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-label">
                            <?= $language === 'en' ? 'Completed Projects' : 'ပြီးစီးသောလုပ်ငန်း' ?>
                        </div>

                        <div class="stat-icon icon-green">✓</div>
                    </div>

                    <div class="stat-number">
                        <?= number_format($completedProjects) ?>
                    </div>

                </div>

                <div class="stat-card">

                    <div class="stat-top">
                        <div class="stat-label">
                            <?= $language === 'en' ? 'Pending Decisions' : 'ဆုံးဖြတ်ချက်ချရန်ကျန်ရှိမှု' ?>
                        </div>

                        <div class="stat-icon icon-orange">!</div>
                    </div>

                    <div class="stat-number">
                        <?= number_format($pendingReviews) ?>
                    </div>

                </div>

            </section>

            <!-- အမြန်လုပ်ဆောင်ချက်များ -->

            <section class="panel dashboard-panel quick-actions-panel">

                <div class="panel-header">

                    <div>
                        <div class="panel-title">
                            <?= $language === 'en' ? 'Quick Actions' : 'အမြန်လုပ်ဆောင်ရန်' ?>
                        </div>

                        <div class="panel-description">
                            <?= $language === 'en'
                                ? 'Actions for project management'
                                : 'လုပ်ငန်းစီမံခန့်ခွဲမှုအတွက် လုပ်ဆောင်ချက်များ' ?>
                        </div>
                    </div>

                </div>

                <div class="panel-body">

                    <div class="quick-actions">

                        <a href="/projects/create.php"
                           class="action-link">
                            <?= $language === 'en' ? '+ Add New Project' : '+ လုပ်ငန်းအသစ်ထည့်ရန်' ?>
                        </a>

                    </div>

                </div>

            </section>

            <!-- နောက်ဆုံးထည့်သွင်းထားသော လုပ်ငန်းများ -->

            <section class="panel dashboard-panel recent-projects-panel">

                <div class="panel-header">

                    <div>
                        <div class="panel-title">
                            <?= $language === 'en' ? 'Recently Added Projects' : 'နောက်ဆုံးထည့်သွင်းထားသော လုပ်ငန်းများ' ?>
                        </div>

                        <div class="panel-description">
                            <?= $language === 'en'
                                ? 'The 5 most recently registered projects'
                                : 'လတ်တလော မှတ်ပုံတင်ထားသော လုပ်ငန်း ၅ ခု' ?>
                        </div>
                    </div>

                    <a href="/projects/index.php"
                       class="action-link secondary">
                        <?= $language === 'en' ? 'View All' : 'အားလုံးကြည့်ရန်' ?>
                    </a>

                </div>

                <?php if (empty($recentProjects)): ?>

                    <div class="empty-state">
                        <?= $language === 'en'
                            ? 'There are currently no project records. You can add a new project.'
                            : 'လက်ရှိတွင် လုပ်ငန်းမှတ်တမ်း မရှိသေးပါ။
                        လုပ်ငန်းအသစ်တစ်ခု စတင်ထည့်သွင်းနိုင်ပါသည်။' ?>
                    </div>

                <?php else: ?>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th><?= $language === 'en' ? 'Project Code' : 'လုပ်ငန်းကုဒ်' ?></th>
                                    <th><?= $language === 'en' ? 'Project Name' : 'လုပ်ငန်းအမည်' ?></th>
                                    <th><?= $language === 'en' ? 'Status' : 'အခြေအနေ' ?></th>
                                    <th><?= $language === 'en' ? 'Completion' : 'ပြီးစီးမှု' ?></th>
                                    <th><?= $language === 'en' ? 'Created Date' : 'ထည့်သွင်းသည့်ရက်' ?></th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($recentProjects as $project): ?>

                                    <?php
                                    $status = $project['project_status'];
                                    ?>

                                    <tr>

                                        <td>
                                            <?= htmlspecialchars(
                                                $project['project_code'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $project['project_name'],
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="status status-<?= htmlspecialchars(
                                                $status,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>">
                                                <?= projectStatusLabel($status) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= number_format(
                                                (float) $project['completion_percentage'],
                                                1
                                            ) ?>%
                                        </td>

                                        <td>
                                            <?= date(
                                                'd-m-Y',
                                                strtotime($project['created_at'])
                                            ) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</div>

</body>
</html>
