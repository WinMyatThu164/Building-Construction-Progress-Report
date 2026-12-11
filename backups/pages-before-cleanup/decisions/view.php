<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once APP_ROOT . '/app/config/database.php';
require_once APP_ROOT . '/app/middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/helpers/csrf.php';

AuthMiddleware::check();

function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? '-'),
        ENT_QUOTES,
        'UTF-8'
    );
}

$decisionId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$decisionId || $decisionId < 1) {
    header('Location: /decisions/index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        d.*,
        p.project_code,
        p.project_name,
        a.full_name AS admin_name
    FROM decisions d
    INNER JOIN projects p
        ON p.id = d.project_id
    LEFT JOIN admins a
        ON a.id = d.created_by
    WHERE d.id = :id
    LIMIT 1
");

$stmt->execute(['id' => $decisionId]);
$decision = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$decision) {
    header('Location: /decisions/index.php?notfound=1');
    exit;
}


$updateMessage = '';
$updateMessageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {

        $updateMessage = 'လုံခြုံရေးအတည်ပြုချက် မမှန်ကန်ပါ။ စာမျက်နှာကို ပြန်ဖွင့်ပြီး ထပ်မံကြိုးစားပါ။';
        $updateMessageType = 'error';

    } else {

        $newStatus = trim((string)($_POST['decision_status'] ?? ''));
        $newOutcome = trim((string)($_POST['outcome'] ?? ''));

        $allowedStatuses = [
            'open',
            'in_progress',
            'completed',
            'cancelled'
        ];

        if (!in_array($newStatus, $allowedStatuses, true)) {

            $updateMessage = 'ရွေးချယ်ထားသော ဆုံးဖြတ်ချက်အခြေအနေ မမှန်ကန်ပါ။';
            $updateMessageType = 'error';

        } elseif (strlen($newOutcome) > 30000) {

            $updateMessage = 'ဆောင်ရွက်မှုရလဒ် စာသားသည် သတ်မှတ်ထားသော အရှည်ထက် ကျော်လွန်နေပါသည်။';
            $updateMessageType = 'error';

        } else {

            try {

                $pdo->beginTransaction();

                // Update decision status and outcome
                $updateStmt = $pdo->prepare("
                    UPDATE decisions
                    SET
                        decision_status = :status,
                        outcome = :outcome
                    WHERE id = :id
                ");

                $updateStmt->execute([
                    'status' => $newStatus,
                    'outcome' => $newOutcome !== '' ? $newOutcome : null,
                    'id' => $decisionId
                ]);

                // Synchronize project status when decision is completed
                if ($newStatus === 'completed') {

                    $projectStmt = $pdo->prepare("
                        UPDATE projects
                        SET project_status = 'completed'
                        WHERE id = :project_id
                    ");

                    $projectStmt->execute([
                        'project_id' => (int)$decision['project_id']
                    ]);
                }

                $pdo->commit();

                $refreshStmt = $pdo->prepare("
                    SELECT decision_status, outcome, updated_at
                    FROM decisions
                    WHERE id = :id
                    LIMIT 1
                ");

                $refreshStmt->execute(['id' => $decisionId]);

                $updatedDecision = $refreshStmt->fetch(PDO::FETCH_ASSOC);

                if ($updatedDecision) {
                    $decision['decision_status'] = $updatedDecision['decision_status'];
                    $decision['outcome'] = $updatedDecision['outcome'];
                    $decision['updated_at'] = $updatedDecision['updated_at'];
                }

                $updateMessage = 'ဆုံးဖြတ်ချက်နှင့် Project ပြီးစီးမှုအခြေအနေကို အောင်မြင်စွာ သိမ်းဆည်းပြီးပါပြီ။';
                $updateMessageType = 'success';

            } catch (PDOException $exception) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }


                error_log('Decision update failed: ' . $exception->getMessage());

                $updateMessage = 'သိမ်းဆည်းရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။ ထပ်မံကြိုးစားပါ။';
                $updateMessageType = 'error';
            }
        }
    }
}

$statusLabels = [
    'open' => 'စတင်ရန်',
    'in_progress' => 'ဆောင်ရွက်နေဆဲ',
    'completed' => 'ပြီးစီး',
    'cancelled' => 'ပယ်ဖျက်ထား'
];

$priorityLabels = [
    'low' => 'နိမ့်',
    'medium' => 'အလယ်အလတ်',
    'high' => 'မြင့်',
    'critical' => 'အရေးကြီး'
];

$adminName = e($_SESSION['admin_name'] ?? 'Admin');

$decisionStatus = $decision['decision_status'];
$priority = $decision['priority'];

?>

<!DOCTYPE html>
<html lang="my">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>ဆုံးဖြတ်ချက်အသေးစိတ် | BCMS</title>

    <link rel="stylesheet"
          href="/assets/css/dashboard.css">

    <link rel="stylesheet"
          href="/assets/css/decisions.css">

</head>

<body>

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">

            <div>
                <div class="page-heading">
                    ဆုံးဖြတ်ချက်အသေးစိတ်
                </div>

                <div class="page-subtitle">
                    Management Decision Details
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

        <main class="content decisions-content">

            <div class="decision-breadcrumb">
                <a href="/dashboard.php">Dashboard</a>
                <span>/</span>
                <a href="/decisions/index.php">ဆုံးဖြတ်ချက်များ</a>
                <span>/</span>
                <strong>အသေးစိတ်</strong>
            </div>

            <section class="decision-detail-panel">

                <div class="decision-detail-header">

                    <div>
                        <span class="decision-detail-id">
                            Decision #<?= (int)$decision['id'] ?>
                        </span>

                        <h1>
                            <?= e($decision['decision_title']) ?>
                        </h1>

                        <p>
                            <?= e($decision['project_code']) ?>
                            -
                            <?= e($decision['project_name']) ?>
                        </p>
                    </div>

                    <div class="decision-detail-badges">

                        <span class="priority-badge <?= e($priority) ?>">
                            <?= e($priorityLabels[$priority] ?? '-') ?>
                        </span>

                        <span class="status-badge <?= e($decisionStatus) ?>">
                            <?= e($statusLabels[$decisionStatus] ?? '-') ?>
                        </span>

                    </div>

                </div>

                <div class="decision-detail-body">

                    <section class="decision-detail-section">

                        <h2>၁။ တွေ့ရှိထားသော ပြဿနာ</h2>

                        <div class="decision-detail-text">
                            <?= nl2br(e($decision['identified_issue'] ?: 'အချက်အလက် မဖြည့်သွင်းထားပါ။')) ?>
                        </div>

                    </section>

                    <section class="decision-detail-section">

                        <h2>၂။ ဆန်းစစ်သုံးသပ်ချက်</h2>

                        <div class="decision-detail-text">
                            <?= nl2br(e($decision['analysis'] ?: 'အချက်အလက် မဖြည့်သွင်းထားပါ။')) ?>
                        </div>

                    </section>

                    <section class="decision-detail-section">

                        <h2>၃။ ချမှတ်လိုက်သော ဆုံးဖြတ်ချက်</h2>

                        <div class="decision-detail-text important">
                            <?= nl2br(e($decision['decision_description'])) ?>
                        </div>

                    </section>

                    <section class="decision-detail-section">

                        <h2>၄။ လုပ်ဆောင်ရမည့်အစီအစဉ်</h2>

                        <div class="decision-detail-text">
                            <?= nl2br(e($decision['action_plan'] ?: 'အချက်အလက် မဖြည့်သွင်းထားပါ။')) ?>
                        </div>

                    </section>

                    <section class="decision-detail-section">

                        <h2>၅။ ဆောင်ရွက်မှုရလဒ်</h2>

                        <div class="decision-detail-text">
                            <?= nl2br(e($decision['outcome'] ?: 'ဆောင်ရွက်မှုရလဒ် မမှတ်တမ်းတင်ရသေးပါ။')) ?>
                        </div>

                    </section>

                    <section class="decision-detail-section decision-update-section">

                        <h2>၆။ ဆုံးဖြတ်ချက်အခြေအနေ ပြင်ဆင်ခြင်း</h2>

                        <?php if ($updateMessage !== ''): ?>
                            <div class="decision-update-alert <?= e($updateMessageType) ?>">
                                <?= e($updateMessage) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST"
                              action="/decisions/view.php?id=<?= (int)$decision['id'] ?>"
                              class="decision-update-form">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e(csrfToken()) ?>"
                            >

                            <div class="decision-update-field">

                                <label for="decision_status">
                                    ဆုံးဖြတ်ချက်အခြေအနေ
                                </label>

                                <select name="decision_status"
                                        id="decision_status"
                                        required>

                                    <option value="open"
                                        <?= $decisionStatus === 'open' ? 'selected' : '' ?>>
                                        စတင်ရန်
                                    </option>

                                    <option value="in_progress"
                                        <?= $decisionStatus === 'in_progress' ? 'selected' : '' ?>>
                                        ဆောင်ရွက်နေဆဲ
                                    </option>

                                    <option value="completed"
                                        <?= $decisionStatus === 'completed' ? 'selected' : '' ?>>
                                        ပြီးစီး
                                    </option>

                                    <option value="cancelled"
                                        <?= $decisionStatus === 'cancelled' ? 'selected' : '' ?>>
                                        ပယ်ဖျက်ထား
                                    </option>

                                </select>

                            </div>

                            <div class="decision-update-field">

                                <label for="outcome">
                                    ဆောင်ရွက်မှုရလဒ်
                                </label>

                                <textarea
                                    name="outcome"
                                    id="outcome"
                                    rows="5"
                                    maxlength="10000"
                                    placeholder="ဆောင်ရွက်မှုရလဒ်ကို ဤနေရာတွင် ဖြည့်သွင်းပါ။"
                                ><?= e($decision['outcome'] ?? '') ?></textarea>

                            </div>

                            <button type="submit"
                                    class="decision-update-btn">
                                ပြင်ဆင်ချက်များ သိမ်းဆည်းရန်
                            </button>

                        </form>

                    </section>

                    <section class="decision-detail-section">

                        <h2>၇။ အချိန်နှင့် စီမံခန့်ခွဲမှုအချက်အလက်</h2>

                        <div class="decision-detail-grid">

                            <div class="decision-detail-item">
                                <span>ဆုံးဖြတ်သည့်ရက်</span>
                                <strong>
                                    <?= e($decision['decision_date']) ?>
                                </strong>
                            </div>

                            <div class="decision-detail-item">
                                <span>ပြန်လည်စစ်ဆေးမည့်ရက်</span>
                                <strong>
                                    <?= e($decision['follow_up_date'] ?: '-') ?>
                                </strong>
                            </div>

                            <div class="decision-detail-item">
                                <span>မှတ်တမ်းတင်သူ</span>
                                <strong>
                                    <?= e($decision['admin_name'] ?: 'Admin') ?>
                                </strong>
                            </div>

                            <div class="decision-detail-item">
                                <span>မှတ်တမ်းတင်သည့်အချိန်</span>
                                <strong>
                                    <?= e($decision['created_at']) ?>
                                </strong>
                            </div>

                            <div class="decision-detail-item">
                                <span>နောက်ဆုံးပြင်ဆင်သည့်အချိန်</span>
                                <strong>
                                    <?= e($decision['updated_at']) ?>
                                </strong>
                            </div>

                        </div>

                    </section>

                </div>

                <div class="decision-detail-actions">

                    <a href="/decisions/index.php"
                       class="decision-cancel-btn">
                        ← ဆုံးဖြတ်ချက်စာရင်းသို့ ပြန်သွားရန်
                    </a>

                    <a href="/projects/show.php?id=<?= (int)$decision['project_id'] ?>"
                       class="decision-back-btn">
                        သက်ဆိုင်ရာ Project ကိုကြည့်ရန်
                    </a>

                </div>

            </section>

        </main>

    </div>

</div>

</body>
</html>
