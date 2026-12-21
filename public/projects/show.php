<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ProjectController.php';

AuthMiddleware::check();

$projectController = new ProjectController($pdo);

$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$projectId || $projectId <= 0) {
    header('Location: /projects/index.php');
    exit;
}

$project = $projectController->find($projectId);

if ($project === null) {
    header('Location: /projects/index.php');
    exit;
}

function projectShowEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$statusLabels = [
    'planning' => 'စီစဉ်ဆဲ',
    'ongoing' => 'ဆောင်ရွက်ဆဲ',
    'completed' => 'ပြီးစီး',
    'on_hold' => 'ယာယီရပ်ဆိုင်း',
    'cancelled' => 'ပယ်ဖျက်'
];

$status = $project['project_status'] ?? 'planning';
$statusLabel = $statusLabels[$status] ?? 'မသတ်မှတ်ရသေး';

$adminName = projectShowEscape(
    $_SESSION['admin_name'] ?? 'Admin'
);

$projectCode = projectShowEscape($project['project_code'] ?? '');
$projectName = projectShowEscape($project['project_name'] ?? '');

$fields = [
    'စီမံကိန်း Code' => $projectCode,
    'စီမံကိန်းအမည်' => $projectName,
    'ဘဏ္ဍာနှစ်' => projectShowEscape($project['fiscal_year'] ?? ''),
    'ဦးစီးဌာန' => projectShowEscape($project['department_name'] ?? ''),
    'တိုင်းဒေသကြီး / ပြည်နယ်' => projectShowEscape($project['state_region'] ?? ''),
    'မြို့နယ်' => projectShowEscape($project['township'] ?? ''),
    'Latitude' => projectShowEscape($project['latitude'] ?? ''),
    'Longitude' => projectShowEscape($project['longitude'] ?? ''),
    'အဆောက်အအုံ အရေအတွက်' => projectShowEscape($project['building_count'] ?? 0),
];

?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>စီမံကိန်းအသေးစိတ် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects-list.css?v=20261215-actions-1">

    <style>
        .project-detail-content {
            padding: 28px;
        }

        .project-detail-panel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 24px rgba(23, 36, 58, 0.045);
        }

        .project-detail-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
            padding: 25px 28px;
            border-bottom: 1px solid #e2e8f0;
        }

        .project-detail-header h2 {
            margin: 0 0 7px;
            color: #17243a;
            font-size: 19px;
        }

        .project-detail-header p {
            margin: 0;
            color: #7b8493;
            font-size: 13px;
        }

        .project-detail-actions {
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
        }

        .project-detail-actions a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 37px;
            padding: 0 15px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 650;
            text-decoration: none;
        }

        .detail-back {
            color: #1e40af;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
        }

        .detail-edit {
            color: #ffffff;
            background: #2563eb;
            border: 1px solid #2563eb;
        }

        .project-detail-body {
            padding: 28px;
        }

        .project-detail-code {
            margin-bottom: 22px;
            color: #2563eb;
            font-size: 13px;
            font-weight: 750;
        }

        .project-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
        }

        .project-detail-item {
            padding: 17px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            min-width: 0;
        }

        .project-detail-item label {
            display: block;
            margin-bottom: 8px;
            color: #7b8493;
            font-size: 12px;
        }

        .project-detail-item strong {
            display: block;
            color: #1e293b;
            font-size: 14px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .project-detail-status {
            display: inline-flex;
            padding: 6px 13px;
            border-radius: 20px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 700;
        }

        @media (max-width: 600px) {
            .project-detail-content {
                padding: 15px;
            }

            .project-detail-body {
                padding: 18px;
            }

            .project-detail-header {
                padding: 20px;
            }

            .project-detail-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="dashboard-page projects-list-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div class="page-heading">
                <h1>စီမံကိန်းအသေးစိတ်</h1>
                <p class="page-subtitle">
                    စီမံကိန်းအချက်အလက်များကို ကြည့်ရှုရန်။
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

        <main class="content project-detail-content">

            <section class="project-detail-panel">

                <div class="project-detail-header">
                    <div>
                        <h2>စီမံကိန်းအချက်အလက်</h2>
                        <p><?= $projectName ?></p>
                    </div>

                    <div class="project-detail-actions">
                        <a href="/projects/index.php" class="detail-back">
                            စာရင်းသို့ပြန်သွားရန်
                        </a>

                        <a
                            href="/projects/edit.php?id=<?= (int) $projectId ?>"
                            class="detail-edit"
                        >
                            ပြင်ဆင်ရန်
                        </a>

                        <a
                            href="/progress-history/index.php?project_id=<?= (int) $projectId ?>"
                            class="detail-edit"
                        >
                            <?= __t('progress_history') ?>
                        </a>

                    </div>
                </div>

                <div class="project-detail-body">

                    <div class="project-detail-code">
                        <?= $projectCode ?>
                    </div>

                    <div class="project-detail-grid">

                        <?php foreach ($fields as $label => $value): ?>
                            <div class="project-detail-item">
                                <label><?= projectShowEscape($label) ?></label>
                                <strong><?= $value !== '' ? $value : '—' ?></strong>
                            </div>
                        <?php endforeach; ?>

                        <div class="project-detail-item">
                            <label>စီမံကိန်းအခြေအနေ</label>
                            <strong>
                                <span class="project-detail-status">
                                    <?= projectShowEscape($statusLabel) ?>
                                </span>
                            </strong>
                        </div>

                    </div>

                </div>

            </section>

        </main>

    </div>

</div>

</body>
</html>
