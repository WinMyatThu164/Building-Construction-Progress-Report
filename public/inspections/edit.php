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

$inspectionId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$inspectionId || $inspectionId < 1) {
    header('Location: /projects/index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        si.*,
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

$observationStmt = $pdo->prepare("
    SELECT
        id,
        observation_type,
        title,
        description,
        recommendation,
        resolution_status
    FROM site_observations
    WHERE inspection_id = :inspection_id
    ORDER BY id ASC
");

$observationStmt->execute(['inspection_id' => $inspectionId]);
$observations = $observationStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inspection ပြင်ဆင်ရန် | BCMS</title>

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

        .inspection-card-header,
        .inspection-card-body {
            padding: 22px 24px;
        }

        .inspection-card-header {
            border-bottom: 1px solid #e5e8ed;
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
            display: inline-block;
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
                <div class="page-heading">Inspection ပြင်ဆင်ရန်</div>
                <div class="page-subtitle">
                    Building Construction Management System
                </div>
            </div>
        </header>

        <main class="content inspection-content">

            <form action="/inspections/update.php" method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= e(csrfToken()) ?>">

                <input type="hidden" name="inspection_id"
                       value="<?= (int)$inspectionId ?>">

                <section class="inspection-card">
                    <div class="inspection-card-header">
                        <h3>၁။ လုပ်ငန်းအချက်အလက်</h3>
                    </div>

                    <div class="inspection-card-body">
                        <p>လုပ်ငန်းကုဒ်:
                            <strong><?= e($inspection['project_code']) ?></strong>
                        </p>

                        <p>လုပ်ငန်းအမည်:
                            <strong><?= e($inspection['project_name']) ?></strong>
                        </p>
                    </div>
                </section>

                <section class="inspection-card">
                    <div class="inspection-card-header">
                        <h3>၂။ Inspection အချက်အလက်</h3>
                    </div>

                    <div class="inspection-card-body">
                        <div class="inspection-grid">

                            <div class="form-group">
                                <label>စစ်ဆေးသည့်ရက်စွဲ *</label>
                                <input type="date"
                                       name="inspection_date"
                                       value="<?= e($inspection['inspection_date']) ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label>စစ်ဆေးသူအမည် *</label>
                                <input type="text"
                                       name="inspector_name"
                                       maxlength="150"
                                       value="<?= e($inspection['inspector_name']) ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label>စစ်ဆေးမှုအခြေအနေ *</label>

                                <select name="inspection_status" required>
                                    <option value="pending"
                                        <?= $inspection['inspection_status'] === 'pending' ? 'selected' : '' ?>>
                                        စစ်ဆေးရန်ကျန်ရှိ
                                    </option>

                                    <option value="completed"
                                        <?= $inspection['inspection_status'] === 'completed' ? 'selected' : '' ?>>
                                        စစ်ဆေးပြီး
                                    </option>

                                    <option value="needs_attention"
                                        <?= $inspection['inspection_status'] === 'needs_attention' ? 'selected' : '' ?>>
                                        အထူးဂရုပြုရန်လိုအပ်
                                    </option>
                                </select>
                            </div>

                            <div class="form-group full">
                                <label>အထွေထွေစစ်ဆေးချက်</label>

                                <textarea name="general_notes"
                                          maxlength="10000"><?= e($inspection['general_notes']) ?></textarea>
                            </div>

                        </div>
                    </div>
                </section>

                <section class="inspection-card">
                    <div class="inspection-card-header">
                        <h3>၃။ Site Conditions / Issues / Findings</h3>
                        <p>ရှိပြီးသားတွေ့ရှိချက်များကို ပြင်ဆင်နိုင်ပြီး အသစ်ထပ်ထည့်နိုင်ပါသည်။</p>
                    </div>

                    <div class="inspection-card-body">

                        <div id="observations">

                            <?php foreach ($observations as $index => $observation): ?>

                                <div class="observation-card">

                                    <div class="observation-heading">
                                        <strong>တွေ့ရှိချက် #<?= $index + 1 ?></strong>

                                        <button type="button"
                                                class="remove-btn"
                                                onclick="this.closest('.observation-card').remove()">
                                            ဖယ်ရန်
                                        </button>
                                    </div>

                                    <div class="inspection-grid">

                                        <div class="form-group">
                                            <label>အမျိုးအစား *</label>

                                            <select name="observations[<?= $index ?>][type]" required>
                                                <option value="site_condition"
                                                    <?= $observation['observation_type'] === 'site_condition' ? 'selected' : '' ?>>
                                                    Site Condition
                                                </option>

                                                <option value="issue"
                                                    <?= $observation['observation_type'] === 'issue' ? 'selected' : '' ?>>
                                                    Issue
                                                </option>

                                                <option value="finding"
                                                    <?= $observation['observation_type'] === 'finding' ? 'selected' : '' ?>>
                                                    Finding
                                                </option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label>ဖြေရှင်းမှုအခြေအနေ *</label>

                                            <select name="observations[<?= $index ?>][status]" required>
                                                <option value="open"
                                                    <?= $observation['resolution_status'] === 'open' ? 'selected' : '' ?>>
                                                    မဖြေရှင်းရသေး
                                                </option>

                                                <option value="in_progress"
                                                    <?= $observation['resolution_status'] === 'in_progress' ? 'selected' : '' ?>>
                                                    ဆောင်ရွက်နေဆဲ
                                                </option>

                                                <option value="resolved"
                                                    <?= $observation['resolution_status'] === 'resolved' ? 'selected' : '' ?>>
                                                    ဖြေရှင်းပြီး
                                                </option>
                                            </select>
                                        </div>

                                        <div class="form-group full">
                                            <label>ခေါင်းစဉ် *</label>

                                            <input type="text"
                                                   name="observations[<?= $index ?>][title]"
                                                   maxlength="255"
                                                   value="<?= e($observation['title']) ?>"
                                                   required>
                                        </div>

                                        <div class="form-group full">
                                            <label>အသေးစိတ်ဖော်ပြချက် *</label>

                                            <textarea name="observations[<?= $index ?>][description]"
                                                      maxlength="10000"
                                                      required><?= e($observation['description']) ?></textarea>
                                        </div>

                                        <div class="form-group full">
                                            <label>အကြံပြုချက် / ဖြေရှင်းနည်း</label>

                                            <textarea name="observations[<?= $index ?>][recommendation]"
                                                      maxlength="10000"><?= e($observation['recommendation']) ?></textarea>
                                        </div>

                                    </div>
                                </div>

                            <?php endforeach; ?>

                        </div>

                        <button type="button"
                                class="inspection-btn secondary"
                                onclick="addObservation()">
                            + ထည့်ရန်
                        </button>

                    </div>
                </section>

                <div class="inspection-actions">

                    <button type="submit" class="inspection-btn primary">
                        သိမ်းရန်
                    </button>

                    <a href="/inspections/show.php?id=<?= (int)$inspectionId ?>"
                       class="inspection-btn secondary">
                        မပြင်ဆင်တော့ပါ
                    </a>

                </div>

            </form>

        </main>
    </div>
</div>

<script>
let observationCount = <?= count($observations) ?>;

function addObservation() {
    if (observationCount >= 50) {
        alert('တွေ့ရှိချက် အများဆုံး ၅၀ ခုသာ ထည့်နိုင်ပါသည်။');
        return;
    }

    const container = document.getElementById('observations');
    const index = observationCount++;

    const card = document.createElement('div');
    card.className = 'observation-card';

    card.innerHTML = `
        <div class="observation-heading">
            <strong>တွေ့ရှိချက်အသစ်</strong>
            <button type="button" class="remove-btn"
                onclick="this.closest('.observation-card').remove()">
                ဖယ်ရန်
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
</script>

</body>
</html>
