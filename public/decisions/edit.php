<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once APP_ROOT . '/app/config/database.php';
require_once APP_ROOT . '/app/middleware/AuthMiddleware.php';
require_once APP_ROOT . '/app/helpers/csrf.php';

AuthMiddleware::check();

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: /decisions/index.php');
    exit;
}

$priorityLabels = [
    'low' => 'နိမ့်',
    'medium' => 'အလယ်အလတ်',
    'high' => 'မြင့်',
    'critical' => 'အရေးကြီး'
];

$errors = [];

$stmt = $pdo->prepare("
    SELECT d.*, p.project_code, p.project_name
    FROM decisions d
    INNER JOIN projects p ON p.id = d.project_id
    WHERE d.id = :id
    LIMIT 1
");
$stmt->execute(['id' => $id]);
$decision = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$decision) {
    http_response_code(404);
    exit('ဆုံးဖြတ်ချက်မှတ်တမ်းကို ရှာမတွေ့ပါ။');
}

$fields = [
    'decision_title',
    'identified_issue',
    'analysis',
    'decision_description',
    'action_plan',
    'priority',
    'decision_date',
    'follow_up_date'
];

$old = [];
foreach ($fields as $field) {
    $old[$field] = (string)($decision[$field] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $field) {
        $old[$field] = trim((string)($_POST[$field] ?? ''));
    }

    try {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new InvalidArgumentException('လုံခြုံရေးအတည်ပြုချက် မမှန်ကန်ပါ။');
        }

        if ($old['decision_title'] === '' || $old['decision_description'] === '') {
            throw new InvalidArgumentException('လိုအပ်သော အချက်အလက်များ ဖြည့်သွင်းပါ။');
        }

        if (mb_strlen($old['decision_title']) > 255) {
            throw new InvalidArgumentException('ခေါင်းစဉ်သည် စာလုံးရေ ၂၅၅ ထက် မကျော်ရပါ။');
        }

        if (!isset($priorityLabels[$old['priority']])) {
            throw new InvalidArgumentException('ဦးစားပေးအဆင့် မမှန်ကန်ပါ။');
        }

        $decisionDate = DateTime::createFromFormat('!Y-m-d', $old['decision_date']);

        if (!$decisionDate || $decisionDate->format('Y-m-d') !== $old['decision_date']) {
            throw new InvalidArgumentException('ဆုံးဖြတ်သည့်ရက်စွဲ မမှန်ကန်ပါ။');
        }

        if ($old['follow_up_date'] !== '') {
            $followUpDate = DateTime::createFromFormat('!Y-m-d', $old['follow_up_date']);

            if (!$followUpDate || $followUpDate->format('Y-m-d') !== $old['follow_up_date']) {
                throw new InvalidArgumentException('ပြန်လည်စစ်ဆေးမည့်ရက် မမှန်ကန်ပါ။');
            }

            if ($followUpDate < $decisionDate) {
                throw new InvalidArgumentException('ပြန်လည်စစ်ဆေးမည့်ရက်သည် ဆုံးဖြတ်သည့်ရက်ထက် စော၍မရပါ။');
            }
        }

        $update = $pdo->prepare("
            UPDATE decisions
            SET decision_title = :decision_title,
                identified_issue = :identified_issue,
                analysis = :analysis,
                decision_description = :decision_description,
                action_plan = :action_plan,
                priority = :priority,
                decision_date = :decision_date,
                follow_up_date = :follow_up_date
            WHERE id = :id
        ");

        $update->execute([
            'decision_title' => $old['decision_title'],
            'identified_issue' => $old['identified_issue'] !== '' ? $old['identified_issue'] : null,
            'analysis' => $old['analysis'] !== '' ? $old['analysis'] : null,
            'decision_description' => $old['decision_description'],
            'action_plan' => $old['action_plan'] !== '' ? $old['action_plan'] : null,
            'priority' => $old['priority'],
            'decision_date' => $old['decision_date'],
            'follow_up_date' => $old['follow_up_date'] !== '' ? $old['follow_up_date'] : null,
            'id' => $id
        ]);

        header('Location: /decisions/view.php?id=' . $id . '&updated=1');
        exit;

    } catch (InvalidArgumentException $e) {
        $errors[] = $e->getMessage();
    } catch (Throwable $e) {
        error_log('BCMS Decision Edit Error: ' . $e->getMessage());
        $errors[] = 'ပြင်ဆင်သိမ်းဆည်းရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။';
    }
}

$adminName = e($_SESSION['admin_name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ဆုံးဖြတ်ချက်ပြင်ဆင်ရန် | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/decisions.css">
</head>
<body>
<div class="app-layout">
    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>
    <div class="main-wrapper">
        <header class="topbar">
            <div>
                <div class="page-heading">ဆုံးဖြတ်ချက်ပြင်ဆင်ရန်</div>
                <div class="page-subtitle">Edit Management Decision</div>
            </div>
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role">Administrator Account</div>
                </div>
            </div>
        </header>

        <main class="content decisions-content">
            <div class="decision-breadcrumb">
                <a href="/dashboard.php">Dashboard</a>
                <span>/</span>
                <a href="/decisions/index.php">ဆုံးဖြတ်ချက်များ</a>
                <span>/</span>
                <strong>ပြင်ဆင်ရန်</strong>
            </div>

            <section class="decision-form-panel">
                <div class="decision-form-header">
                    <h1>စီမံခန့်ခွဲမှု ဆုံးဖြတ်ချက်ပြင်ဆင်ခြင်း</h1>
                    <p><?= e($decision['project_code']) ?> - <?= e($decision['project_name']) ?></p>
                </div>

                <?php if ($errors): ?>
                    <div class="decision-alert error">
                        <?php foreach ($errors as $error): ?>
                            <p><?= e($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/decisions/edit.php?id=<?= $id ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                    <div class="decision-form-section">
                        <h2>၁။ ဆုံးဖြတ်ချက်အချက်အလက်</h2>
                        <div class="decision-form-grid">
                            <div class="decision-field full-width">
                                <label>ဆုံးဖြတ်ချက်ခေါင်းစဉ် *</label>
                                <input name="decision_title" maxlength="255" required value="<?= e($old['decision_title']) ?>">
                            </div>

                            <div class="decision-field full-width">
                                <label>တွေ့ရှိထားသော ပြဿနာ</label>
                                <textarea name="identified_issue" rows="3"><?= e($old['identified_issue']) ?></textarea>
                            </div>

                            <div class="decision-field full-width">
                                <label>ဆန်းစစ်သုံးသပ်ချက်</label>
                                <textarea name="analysis" rows="4"><?= e($old['analysis']) ?></textarea>
                            </div>

                            <div class="decision-field full-width">
                                <label>ချမှတ်လိုက်သော ဆုံးဖြတ်ချက် *</label>
                                <textarea name="decision_description" rows="4" required><?= e($old['decision_description']) ?></textarea>
                            </div>

                            <div class="decision-field full-width">
                                <label>လုပ်ဆောင်ရမည့်အစီအစဉ်</label>
                                <textarea name="action_plan" rows="4"><?= e($old['action_plan']) ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="decision-form-section">
                        <h2>၂။ ဦးစားပေးမှုနှင့် အချိန်သတ်မှတ်ချက်</h2>
                        <div class="decision-form-grid">
                            <div class="decision-field">
                                <label>ဦးစားပေးအဆင့်</label>
                                <select name="priority" required>
                                    <?php foreach ($priorityLabels as $value => $label): ?>
                                        <option value="<?= e($value) ?>" <?= $old['priority'] === $value ? 'selected' : '' ?>>
                                            <?= e($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="decision-field">
                                <label>ဆုံးဖြတ်သည့်ရက်</label>
                                <input type="date" name="decision_date" required value="<?= e($old['decision_date']) ?>">
                            </div>

                            <div class="decision-field">
                                <label>ပြန်လည်စစ်ဆေးမည့်ရက်</label>
                                <input type="date" name="follow_up_date" value="<?= e($old['follow_up_date']) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="decision-form-note">
                        ဆုံးဖြတ်ချက်အခြေအနေနှင့် Outcome ကို ဤ Form မှ ပြောင်းလဲမည်မဟုတ်ပါ။
                    </div>

                    <div class="decision-form-actions">
                        <a href="/decisions/view.php?id=<?= $id ?>" class="decision-cancel-btn">မလုပ်တော့ပါ</a>
                        <button type="submit" class="decision-save-btn">ပြင်ဆင်ချက်သိမ်းဆည်းမည်</button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</div>
</body>
</html>
