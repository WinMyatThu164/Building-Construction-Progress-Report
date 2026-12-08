<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';

AuthMiddleware::check();

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? '-'), ENT_QUOTES, 'UTF-8');
}

$inspectionId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$inspectionId || $inspectionId < 1) {
    header('Location: /projects/index.php');
    exit;
}

// Inspection Details
$stmt = $pdo->prepare("
    SELECT
        si.id,
        si.project_id,
        si.inspection_date,
        si.inspector_name,
        si.inspection_status,
        si.general_notes,
        si.created_at,
        p.project_code,
        p.project_name
    FROM site_inspections si
    INNER JOIN projects p ON p.id = si.project_id
    WHERE si.id = :id
    LIMIT 1
");

$stmt->execute(['id' => $inspectionId]);
$inspection = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$inspection) {
    header('Location: /projects/index.php?notfound=1');
    exit;
}

// Observations
$observationStmt = $pdo->prepare("
    SELECT
        id,
        observation_type,
        title,
        description,
        recommendation,
        resolution_status,
        created_at
    FROM site_observations
    WHERE inspection_id = :inspection_id
    ORDER BY id ASC
");

$observationStmt->execute(['inspection_id' => $inspectionId]);
$observations = $observationStmt->fetchAll(PDO::FETCH_ASSOC);
// Inspection Attachments
$attachmentStmt = $pdo->prepare("
    SELECT
        id,
        file_name,
        stored_name,
        file_type,
        file_size,
        description,
        created_at
    FROM attachments
    WHERE inspection_id = :inspection_id
    ORDER BY id DESC
");

$attachmentStmt->execute(['inspection_id' => $inspectionId]);
$attachments = $attachmentStmt->fetchAll(PDO::FETCH_ASSOC);

$typeLabels = [
    'site_condition' => 'လုပ်ငန်းခွင်အခြေအနေ',
    'issue' => 'ပြဿနာ',
    'finding' => 'တွေ့ရှိချက်',
];

$statusLabels = [
    'pending' => 'စစ်ဆေးရန်ကျန်ရှိ',
    'completed' => 'ပြီးစီး',
    'needs_attention' => 'အထူးဂရုပြုရန်',
];

$resolutionLabels = [
    'open' => 'မဖြေရှင်းရသေး',
    'in_progress' => 'ဖြေရှင်းနေဆဲ',
    'resolved' => 'ဖြေရှင်းပြီး',
];
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Inspection အသေးစိတ် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">

    <style>
        .inspection-content {
            max-width: 1100px;
            margin: auto;
            padding: 28px;
        }

        .inspection-card {
            background: #fff;
            border: 1px solid #e5e8ed;
            border-radius: 10px;
            margin-bottom: 22px;
            overflow: hidden;
        }

        .inspection-card-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e5e8ed;
        }

        .inspection-card-body {
            padding: 24px;
        }

        .inspection-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .inspection-field label {
            display: block;
            color: #737b88;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .inspection-field div {
            color: #252b35;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .observation-card {
            border: 1px solid #e5e8ed;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 16px;
            background: #fafafa;
        }

        .observation-card:last-child {
            margin-bottom: 0;
        }

        .observation-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .observation-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }

        .observation-meta span {
            background: #eef0f3;
            color: #394150;
            padding: 6px 10px;
            border-radius: 5px;
            font-size: 12px;
        }

        .observation-description {
            white-space: pre-wrap;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .inspection-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 20px;
        }

        .inspection-btn {
            display: inline-block;
            padding: 11px 18px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
        }

        .primary {
            background: #b89550;
            color: #fff;
        }

        .secondary {
            background: #eef0f3;
            color: #333;
        }

        .danger {
            background: #fff0ef;
            color: #c0392b;
            border: 0;
            cursor: pointer;
        }

        .inspection-alert {
            padding: 14px 18px;
            margin-bottom: 18px;
            border-radius: 7px;
            background: #edf8ef;
            color: #28723a;
        }

        .empty-message {
            color: #737b88;
            text-align: center;
            padding: 25px;
        }

        .attachment-card {
            border: 1px solid #e5e8ed;
            border-radius: 8px;
            padding: 18px;
            margin-bottom: 14px;
            background: #fafafa;
        }

        .attachment-card:last-child {
            margin-bottom: 0;
        }

        .attachment-name {
            font-size: 15px;
            font-weight: 600;
            overflow-wrap: anywhere;
            margin-bottom: 10px;
        }

        .attachment-description {
            color: #737b88;
            font-size: 13px;
            margin-top: 10px;
            white-space: pre-wrap;
        }

        @media (max-width: 600px) {
            .inspection-content {
                padding: 15px;
            }

            .inspection-grid {
                grid-template-columns: 1fr;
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
                <div class="page-heading">Site Inspection အသေးစိတ်</div>
                <div class="page-subtitle">
                    လုပ်ငန်းခွင်စစ်ဆေးမှုနှင့် တွေ့ရှိချက်များ
                </div>
            </div>
        </header>

        <main class="inspection-content">

            <?php if (isset($_GET['updated'])): ?>
                <div class="inspection-alert" role="status">
                    Inspection မှတ်တမ်းကို ပြင်ဆင်ပြီးပါပြီ။
                </div>
            <?php endif; ?>

            <!-- Inspection Information -->
            <section class="inspection-card">
                <div class="inspection-card-header">
                    <h3>စစ်ဆေးမှုအချက်အလက်</h3>
                </div>

                <div class="inspection-card-body">
                    <div class="inspection-grid">

                        <div class="inspection-field">
                            <label>Inspection ID</label>
                            <div>#<?= e($inspection['id']) ?></div>
                        </div>

                        <div class="inspection-field">
                            <label>စစ်ဆေးသည့်ရက်စွဲ</label>
                            <div><?= e($inspection['inspection_date']) ?></div>
                        </div>

                        <div class="inspection-field">
                            <label>စီမံကိန်းအမည်</label>
                            <div><?= e($inspection['project_name']) ?></div>
                        </div>

                        <div class="inspection-field">
                            <label>Project Code</label>
                            <div><?= e($inspection['project_code']) ?></div>
                        </div>

                        <div class="inspection-field">
                            <label>စစ်ဆေးသူ</label>
                            <div><?= e($inspection['inspector_name']) ?></div>
                        </div>

                        <div class="inspection-field">
                            <label>စစ်ဆေးမှုအခြေအနေ</label>
                            <div>
                                <?= e($statusLabels[$inspection['inspection_status']] ?? $inspection['inspection_status']) ?>
                            </div>
                        </div>

                        <div class="inspection-field">
                            <label>မှတ်တမ်းဖန်တီးသည့်အချိန်</label>
                            <div><?= e($inspection['created_at']) ?></div>
                        </div>

                        <div class="inspection-field">
                            <label>Observation အရေအတွက်</label>
                            <div><?= count($observations) ?></div>
                        </div>

                    </div>

                    <div style="margin-top:22px;">
                        <div class="inspection-field">
                            <label>အထွေထွေမှတ်ချက်</label>
                            <div class="observation-description">
                                <?= e($inspection['general_notes'] ?: 'မှတ်ချက်မရှိပါ') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Observations -->
            <section class="inspection-card">
                <div class="inspection-card-header">
                    <h3>တွေ့ရှိချက်များနှင့် လုပ်ငန်းခွင်အခြေအနေများ</h3>
                </div>

                <div class="inspection-card-body">

                    <?php if (empty($observations)): ?>
                        <div class="empty-message">
                            Observation မှတ်တမ်းမရှိသေးပါ။
                        </div>
                    <?php else: ?>

                        <?php foreach ($observations as $index => $observation): ?>
                            <article class="observation-card">

                                <div class="observation-title">
                                    <?= ($index + 1) ?>.
                                    <?= e($observation['title']) ?>
                                </div>

                                <div class="observation-meta">
                                    <span>
                                        <?= e($typeLabels[$observation['observation_type']] ?? $observation['observation_type']) ?>
                                    </span>

                                    <span>
                                        <?= e($resolutionLabels[$observation['resolution_status']] ?? $observation['resolution_status']) ?>
                                    </span>
                                </div>

                                <div class="inspection-field">
                                    <label>ဖော်ပြချက်</label>
                                    <div class="observation-description">
                                        <?= e($observation['description']) ?>
                                    </div>
                                </div>

                                <div class="inspection-field" style="margin-top:18px;">
                                    <label>အကြံပြုချက်</label>
                                    <div class="observation-description">
                                        <?= e($observation['recommendation'] ?: 'အကြံပြုချက်မရှိပါ') ?>
                                    </div>
                                </div>

                            </article>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>
            </section>

            <!-- Inspection Attachments -->
            <section class="inspection-card">
                <div class="inspection-card-header">
                    <h3>ပူးတွဲဖိုင်များ</h3>
                </div>

                <div class="inspection-card-body">

                    <?php if (empty($attachments)): ?>
                        <div class="empty-message">
                            ပူးတွဲဖိုင်မရှိသေးပါ။
                        </div>
                    <?php else: ?>

                        <?php foreach ($attachments as $attachment): ?>
                            <article class="attachment-card">

                                <div class="attachment-name">
                                    <?= e($attachment['file_name']) ?>
                                </div>

                                <div class="observation-meta">
                                    <span>
                                        <?= e(strtoupper(pathinfo($attachment['file_name'], PATHINFO_EXTENSION))) ?>
                                    </span>

                                    <span>
                                        <?= number_format((int)$attachment['file_size'] / 1024, 2) ?> KB
                                    </span>

                                    <span>
                                        <?= e($attachment['created_at']) ?>
                                    </span>
                                </div>

                                <?php if (!empty($attachment['description'])): ?>
                                    <div class="attachment-description">
                                        <?= e($attachment['description']) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="inspection-actions">
                                    <a
                                        href="/inspections/download.php?id=<?= (int)$attachment['id'] ?>"
                                        class="inspection-btn primary"
                                    >
                                        Download
                                    </a>
                                </div>

                            </article>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>
            </section>

            <!-- Actions -->
            <div class="inspection-actions">

                <a
                    href="/projects/show.php?id=<?= (int)$inspection['project_id'] ?>"
                    class="inspection-btn secondary"
                >
                    စီမံကိန်းအသေးစိတ်သို့
                </a>

                <a
                    href="/inspections/index.php?project_id=<?= (int)$inspection['project_id'] ?>"
                    class="inspection-btn secondary"
                >
                    Inspection စာရင်းသို့
                </a>

                <a
                    href="/inspections/create.php?project_id=<?= (int)$inspection['project_id'] ?>"
                    class="inspection-btn primary"
                >
                    + ထည့်ရန်
                </a>

                <a
                    href="/inspections/edit.php?id=<?= (int)$inspectionId ?>"
                    class="inspection-btn secondary"
                >
                    ပြင်ဆင်ရန်
                </a>

                <form
                    action="/inspections/delete.php"
                    method="POST"
                    onsubmit="return confirm('ဤ Inspection မှတ်တမ်းကို ဖျက်ရန် သေချာပါသလား။');"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrfToken()) ?>"
                    >

                    <input
                        type="hidden"
                        name="inspection_id"
                        value="<?= (int)$inspectionId ?>"
                    >

                    <button type="submit" class="inspection-btn danger">
                        ဖျက်ရန်
                    </button>
                </form>

            </div>

        </main>
    </div>
</div>
</body>
</html>
