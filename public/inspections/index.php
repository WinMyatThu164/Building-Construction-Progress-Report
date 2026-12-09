<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';

AuthMiddleware::check();

function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? '-'),
        ENT_QUOTES,
        'UTF-8'
    );
}

$projectId = filter_input(INPUT_GET, 'project_id', FILTER_VALIDATE_INT);

if (!$projectId || $projectId < 1) {
    header('Location: /projects/index.php');
    exit;
}

$projectStmt = $pdo->prepare("
    SELECT id, project_code, project_name
    FROM projects
    WHERE id = :id
");

$projectStmt->execute(['id' => $projectId]);
$project = $projectStmt->fetch();

if (!$project) {
    header('Location: /projects/index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        si.*,
        COUNT(so.id) AS observation_count,
        COALESCE(SUM(
            CASE WHEN so.resolution_status = 'open'
            THEN 1 ELSE 0 END
        ), 0) AS open_count
    FROM site_inspections si
    LEFT JOIN site_observations so
        ON so.inspection_id = si.id
    WHERE si.project_id = :project_id
    GROUP BY si.id
    ORDER BY si.inspection_date DESC, si.id DESC
");

$stmt->execute(['project_id' => $projectId]);
$inspections = $stmt->fetchAll();

$statusLabels = [
    'pending' => 'စစ်ဆေးရန်ကျန်ရှိ',
    'completed' => 'စစ်ဆေးပြီး',
    'needs_attention' => 'အထူးဂရုပြုရန်လိုအပ်'
];

?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Site Inspection | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">

    <style>
        .inspection-content {
            max-width: 1250px;
            margin: auto;
            padding: 28px;
        }

        .inspection-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .inspection-card {
            background: #fff;
            border: 1px solid #e5e8ed;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 18px;
        }

        .inspection-card h3 {
            margin-top: 0;
        }

        .inspection-meta {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
            color: #667085;
            font-size: 13px;
        }

        .inspection-btn {
            display: inline-block;
            padding: 11px 17px;
            background: #2563eb;
            color: #fff;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
        }

        .inspection-btn.secondary {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .inspection-btn.view {
            background: #facc15;
            color: #713f12;
        }

        .inspection-btn.edit {
            background: #2563eb;
            color: #fff;
        }

        .inspection-btn.danger {
            background: #fff0ef;
            color: #c0392b;
        }

        .inspection-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 18px;
        }

        .inspection-alert {
            padding: 14px 18px;
            margin-bottom: 18px;
            border-radius: 7px;
            background: #edf8ef;
            color: #28723a;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 12px;
        }

        .empty-state {
            text-align: center;
            padding: 45px 15px;
            color: #7b8493;
        }

        @media(max-width: 600px) {
            .inspection-content {
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div>
                <div class="page-heading">Site Inspection မှတ်တမ်းများ</div>
                <div class="page-subtitle">
                    Building Construction Management System
                </div>
            </div>
        </header>

        <main class="content inspection-content">

            <?php if (isset($_GET['deleted'])): ?>
                <div class="inspection-alert" role="status">
                    Inspection မှတ်တမ်းကို ဖျက်ပြီးပါပြီ။
                </div>
            <?php endif; ?>

            <div class="inspection-header">
                <div>
                    <h2><?= e($project['project_name']) ?></h2>
                    <p>လုပ်ငန်းကုဒ်: <?= e($project['project_code']) ?></p>
                </div>

                <div>
                    <a
                        href="/inspections/create.php?project_id=<?= (int)$projectId ?>"
                        class="inspection-btn"
                    >
                        + ထည့်ရန်
                    </a>

                    <a
                        href="/projects/show.php?id=<?= (int)$projectId ?>"
                        class="inspection-btn secondary"
                    >
                        နောက်သို့
                    </a>
                </div>
            </div>

            <?php if (empty($inspections)): ?>

                <div class="inspection-card empty-state">
                    <h3>Inspection မှတ်တမ်း မရှိသေးပါ။</h3>
                    <p>Site Inspection အသစ်တစ်ခု စတင်ထည့်သွင်းနိုင်ပါသည်။</p>
                </div>

            <?php else: ?>

                <?php foreach ($inspections as $inspection): ?>

                    <section class="inspection-card">

                        <h3>
                            Inspection #<?= (int)$inspection['id'] ?>
                        </h3>

                        <div class="inspection-meta">

                            <span>
                                ရက်စွဲ:
                                <?= e(date(
                                    'd-m-Y',
                                    strtotime($inspection['inspection_date'])
                                )) ?>
                            </span>

                            <span>
                                စစ်ဆေးသူ:
                                <?= e($inspection['inspector_name']) ?>
                            </span>

                            <span>
                                တွေ့ရှိချက်:
                                <?= (int)$inspection['observation_count'] ?>
                            </span>

                            <span>
                                ဖြေရှင်းရန်ကျန်:
                                <?= (int)$inspection['open_count'] ?>
                            </span>

                        </div>

                        <p>
                            <span class="status">
                                <?= e(
                                    $statusLabels[
                                        $inspection['inspection_status']
                                    ] ?? 'မသတ်မှတ်ရသေး'
                                ) ?>
                            </span>
                        </p>

                        <?php if (!empty($inspection['general_notes'])): ?>
                            <p>
                                <?= nl2br(e($inspection['general_notes'])) ?>
                            </p>
                        <?php endif; ?>

                        <div class="inspection-actions">
                            <a
                                href="/inspections/show.php?id=<?= (int)$inspection['id'] ?>"
                                class="inspection-btn view"
                            >
                                အသေးစိတ်ကြည့်ရန်
                            </a>
                            <a
                                href="/inspections/edit.php?id=<?= (int)$inspection['id'] ?>"
                                class="inspection-btn edit"
                            >
                                ပြင်ဆင်ရန်
                            </a>
                            <form
                                action="/inspections/delete.php"
                                method="POST"
                                onsubmit="return confirm('ဤ Inspection မှတ်တမ်းကို ဖျက်ရန် သေချာပါသလား။');"
                            >
                                <input type="hidden" name="csrf_token"
                                       value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="inspection_id"
                                       value="<?= (int)$inspection['id'] ?>">
                                <button type="submit" class="inspection-btn danger">
                                    ဖျက်ရန်
                                </button>
                            </form>
                        </div>

                    </section>

                <?php endforeach; ?>

            <?php endif; ?>

        </main>

    </div>
</div>

</body>
</html>
