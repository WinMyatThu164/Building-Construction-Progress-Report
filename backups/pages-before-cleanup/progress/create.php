<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';

AuthMiddleware::check();

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$projectId = filter_input(INPUT_GET, 'project_id', FILTER_VALIDATE_INT);

if (!$projectId || $projectId < 1) {
    header('Location: /projects/index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.project_code,
        p.project_name,
        p.completion_percentage,
        d.developer_type,
        d.developer_name,
        d.pic_name,
        d.pic_position,
        d.pic_phone,
        d.pic_email
    FROM projects p
    LEFT JOIN project_developers d
        ON d.project_id = p.id
    WHERE p.id = :id
");
$stmt->execute(['id' => $projectId]);
$project = $stmt->fetch();

if (!$project) {
    header('Location: /projects/index.php?notfound=1');
    exit;
}

?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>လုပ်ငန်းတိုးတက်မှု မှတ်တမ်းထည့်ရန် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">

    <style>
        .progress-content {
            max-width: 1100px;
            margin: auto;
            padding: 28px;
        }

        .progress-card {
            background: white;
            border: 1px solid #e5e8ed;
            border-radius: 11px;
            margin-bottom: 22px;
            overflow: hidden;
        }

        .progress-card-header {
            padding: 22px 25px;
            border-bottom: 1px solid #e5e8ed;
        }

        .progress-card-body {
            padding: 25px;
        }

        .progress-form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            margin-bottom: 9px;
            color: #394150;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #dfe3e8;
            border-radius: 7px;
            font-size: 13px;
            box-sizing: border-box;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .progress-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .progress-btn {
            padding: 12px 20px;
            border-radius: 7px;
            border: none;
            text-decoration: none;
            font-size: 13px;
            cursor: pointer;
        }

        .progress-btn.primary {
            background: #173a63;
            color: white;
        }

        .progress-btn.secondary {
            background: #eef0f3;
            color: #333;
        }

        @media(max-width: 600px) {
            .progress-form-grid {
                grid-template-columns: 1fr;
            }

            .progress-content {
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
                <div class="page-heading">လုပ်ငန်းတိုးတက်မှု မှတ်တမ်း</div>
                <div class="page-subtitle">
                    Building Construction Management System
                </div>
            </div>
        </header>

        <main class="content progress-content">

            <section class="progress-card">

                <div class="progress-card-header">
                    <h3>လုပ်ငန်းအချက်အလက်</h3>
                </div>

                <div class="progress-card-body">
                    <p>
                        လုပ်ငန်းကုဒ် :
                        <strong><?= e($project['project_code']) ?></strong>
                    </p>

                    <p>
                        လုပ်ငန်းအမည် :
                        <strong><?= e($project['project_name']) ?></strong>
                    </p>

                    <p>
                        လက်ရှိပြီးစီးမှု :
                        <strong>
                            <?= number_format(
                                (float)$project['completion_percentage'],
                                2
                            ) ?>%
                        </strong>
                    </p>
                </div>

            </section>

            <section class="progress-card">

                <div class="progress-card-header">
                    <h3>ဆောင်ရွက်သည့်အဖွဲ့ အချက်အလက်များ</h3>
                </div>

                <div class="progress-card-body">
                    <div class="progress-form-grid">

                        <div class="form-group">
                            <label>ဆောင်ရွက်မှုပုံစံ</label>
                            <input type="text" readonly
                                value="<?= e($project['developer_type'] ?? '-') ?>">
                        </div>

                        <div class="form-group">
                            <label>ဆောင်ရွက်သည့်အဖွဲ့အမည်</label>
                            <input type="text" readonly
                                value="<?= e($project['developer_name'] ?? '-') ?>">
                        </div>

                        <div class="form-group">
                            <label>တာဝန်ခံအမည်</label>
                            <input type="text" readonly
                                value="<?= e($project['pic_name'] ?? '-') ?>">
                        </div>

                        <div class="form-group">
                            <label>တာဝန်ခံရာထူး</label>
                            <input type="text" readonly
                                value="<?= e($project['pic_position'] ?? '-') ?>">
                        </div>

                        <div class="form-group">
                            <label>ဖုန်းနံပါတ်</label>
                            <input type="text" readonly
                                value="<?= e($project['pic_phone'] ?? '-') ?>">
                        </div>

                        <div class="form-group">
                            <label>အီးမေးလ်</label>
                            <input type="text" readonly
                                value="<?= e($project['pic_email'] ?? '-') ?>">
                        </div>

                    </div>
                </div>

            </section>

            <section class="progress-card">

                <div class="progress-card-header">
                    <h3>တိုးတက်မှုမှတ်တမ်းအသစ် ထည့်သွင်းရန်</h3>
                </div>

                <div class="progress-card-body">

                    <form action="/progress/store.php" method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrfToken()) ?>"
                        >

                        <input
                            type="hidden"
                            name="project_id"
                            value="<?= (int)$projectId ?>"
                        >

                        <div class="progress-form-grid">

                            <div class="form-group">
                                <label>မှတ်တမ်းရက်စွဲ *</label>

                                <input
                                    type="date"
                                    name="progress_date"
                                    value="<?= date('Y-m-d') ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label>လုပ်ငန်းပြီးစီးမှု (%) *</label>

                                <input
                                    type="number"
                                    name="progress_percentage"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    value="<?= e($project['completion_percentage']) ?>"
                                    required
                                >
                            </div>

                            <div class="form-group full">
                                <label>ဆောင်ရွက်ပြီးစီးမှု အသေးစိတ်</label>

                                <textarea
                                    name="progress_description"
                                    placeholder="ယနေ့ဆောင်ရွက်ခဲ့သော လုပ်ငန်းအခြေအနေများကို ရေးသားပါ..."
                                ></textarea>
                            </div>

                            <div class="form-group full">
                                <label>မှတ်ချက်</label>

                                <textarea
                                    name="progress_remarks"
                                    placeholder="လိုအပ်သော မှတ်ချက်များ ရေးသားပါ..."
                                ></textarea>
                            </div>

                        </div>

                        <div class="progress-actions">

                            <button
                                type="submit"
                                class="progress-btn primary"
                            >
                                မှတ်တမ်းသိမ်းဆည်းရန်
                            </button>

                            <a
                                href="/projects/show.php?id=<?= (int)$projectId ?>"
                                class="progress-btn secondary"
                            >
                                နောက်သို့
                            </a>

                        </div>

                    </form>

                </div>

            </section>

        </main>

    </div>

</div>

</body>
</html>
