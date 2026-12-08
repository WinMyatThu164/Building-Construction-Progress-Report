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
    SELECT id, project_code, project_name
    FROM projects
    WHERE id = :id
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
    <title>Site Inspection အသစ် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">

    <style>
        .inspection-content {
            max-width: 1100px;
            margin: auto;
            padding: 28px;
        }

        .inspection-card {
            background: white;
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
            gap: 18px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            color: #394150;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #dfe3e8;
            border-radius: 7px;
            box-sizing: border-box;
            font-size: 13px;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .observation-card {
            border: 1px solid #e5e8ed;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 16px;
            background: #fafafa;
        }

        .observation-heading {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            align-items: center;
        }

        .remove-btn {
            color: #c0392b;
            background: #fff0ef;
            border: 0;
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
        }

        .inspection-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .inspection-btn {
            padding: 12px 20px;
            border: 0;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
        }

        .primary {
            background: #b89550;
            color: white;
        }

        .secondary {
            background: #eef0f3;
            color: #333;
        }

        @media(max-width: 600px) {
            .inspection-grid {
                grid-template-columns: 1fr;
            }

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
                <div class="page-heading">Site Inspection အသစ်</div>
                <div class="page-subtitle">
                    Building Construction Management System
                </div>
            </div>
        </header>

        <main class="content inspection-content">

            <form action="/inspections/store.php" method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <input type="hidden" name="project_id"
                       value="<?= (int)$projectId ?>">

                <section class="inspection-card">
                    <div class="inspection-card-header">
                        <h3>၁။ လုပ်ငန်းအချက်အလက်</h3>
                    </div>

                    <div class="inspection-card-body">
                        <p>လုပ်ငန်းကုဒ် :
                            <strong><?= e($project['project_code']) ?></strong>
                        </p>

                        <p>လုပ်ငန်းအမည် :
                            <strong><?= e($project['project_name']) ?></strong>
                        </p>
                    </div>
                </section>

                <section class="inspection-card">
                    <div class="inspection-card-header">
                        <h3>၂။ Site Inspection အချက်အလက်</h3>
                    </div>

                    <div class="inspection-card-body">
                        <div class="inspection-grid">

                            <div class="form-group">
                                <label>စစ်ဆေးသည့်ရက်စွဲ *</label>
                                <input type="date" name="inspection_date"
                                       value="<?= date('Y-m-d') ?>" required>
                            </div>

                            <div class="form-group">
                                <label>စစ်ဆေးသူအမည် *</label>
                                <input type="text" name="inspector_name"
                                       maxlength="150" required>
                            </div>

                            <div class="form-group">
                                <label>စစ်ဆေးမှုအခြေအနေ *</label>
                                <select name="inspection_status" required>
                                    <option value="pending">စစ်ဆေးရန်ကျန်ရှိ</option>
                                    <option value="completed">စစ်ဆေးပြီး</option>
                                    <option value="needs_attention">အထူးဂရုပြုရန်လိုအပ်</option>
                                </select>
                            </div>

                            <div class="form-group full">
                                <label>အထွေထွေစစ်ဆေးချက်</label>
                                <textarea name="general_notes"
                                    maxlength="10000"
                                    placeholder="Site တစ်ခုလုံး၏ အခြေအနေကို ရေးသားပါ..."></textarea>
                            </div>

                        </div>
                    </div>
                </section>

                <section class="inspection-card">
                    <div class="inspection-card-header">
                        <h3>၃။ Site Conditions / Issues / Findings</h3>
                        <p>စစ်ဆေးတွေ့ရှိချက်များကို တစ်ခုထက်ပို၍ ထည့်နိုင်ပါသည်။</p>
                    </div>

                    <div class="inspection-card-body">

                        <div id="observations"></div>

                        <button type="button" class="inspection-btn secondary"
                                onclick="addObservation()">
                            + တွေ့ရှိချက်အသစ်ထည့်ရန်
                        </button>

                    </div>
                </section>

                <div class="inspection-actions">
                    <button type="submit" class="inspection-btn primary">
                        Inspection သိမ်းဆည်းရန်
                    </button>

                    <a href="/projects/show.php?id=<?= (int)$projectId ?>"
                       class="inspection-btn secondary">
                        နောက်သို့
                    </a>
                </div>

            </form>

        </main>
    </div>
</div>

<script>
let observationCount = 0;

function addObservation() {
    const container = document.getElementById('observations');
    const index = observationCount++;

    const card = document.createElement('div');
    card.className = 'observation-card';

    card.innerHTML = `
        <div class="observation-heading">
            <strong>တွေ့ရှိချက် #${index + 1}</strong>
            <button type="button" class="remove-btn"
                onclick="this.closest('.observation-card').remove()">
                ဖယ်ရှားရန်
            </button>
        </div>

        <div class="inspection-grid">

            <div class="form-group">
                <label>အမျိုးအစား *</label>
                <select name="observations[${index}][type]" required>
                    <option value="site_condition">Site Condition</option>
                    <option value="issue">Issue</option>
                    <option value="finding">Finding</option>
                </select>
            </div>

            <div class="form-group">
                <label>ဖြေရှင်းမှုအခြေအနေ *</label>
                <select name="observations[${index}][status]" required>
                    <option value="open">မဖြေရှင်းရသေး</option>
                    <option value="in_progress">ဆောင်ရွက်နေဆဲ</option>
                    <option value="resolved">ဖြေရှင်းပြီး</option>
                </select>
            </div>

            <div class="form-group full">
                <label>ခေါင်းစဉ် *</label>
                <input type="text"
                    name="observations[${index}][title]"
                    maxlength="255" required>
            </div>

            <div class="form-group full">
                <label>အသေးစိတ်ဖော်ပြချက် *</label>
                <textarea name="observations[${index}][description]"
                    maxlength="10000" required></textarea>
            </div>

            <div class="form-group full">
                <label>အကြံပြုချက် / ဖြေရှင်းနည်း</label>
                <textarea name="observations[${index}][recommendation]"
                    maxlength="10000"></textarea>
            </div>

        </div>
    `;

    container.appendChild(card);
}

addObservation();
</script>

</body>
</html>
