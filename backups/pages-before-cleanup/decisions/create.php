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

$errors = [];

$old = [
    'project_id' => '',
    'decision_title' => '',
    'identified_issue' => '',
    'analysis' => '',
    'decision_description' => '',
    'action_plan' => '',
    'priority' => 'medium',
    'decision_date' => date('Y-m-d'),
    'follow_up_date' => ''
];

$priorityLabels = [
    'low' => 'နိမ့်',
    'medium' => 'အလယ်အလတ်',
    'high' => 'မြင့်',
    'critical' => 'အရေးကြီး'
];

/*
|--------------------------------------------------------------------------
| Load Projects Ready for Make Decision
|--------------------------------------------------------------------------
*/

$projectStmt = $pdo->query("
    SELECT id, project_code, project_name
    FROM projects
    WHERE workflow_status = 'make_decision'
    ORDER BY project_name ASC
");

$projects = $projectStmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Save Decision
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($old as $field => $default) {
        $old[$field] = trim((string)($_POST[$field] ?? $default));
    }

    try {

        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new InvalidArgumentException(
                'လုံခြုံရေးအတည်ပြုချက် မမှန်ကန်ပါ။ စာမျက်နှာကို ပြန်ဖွင့်ပြီး ထပ်မံကြိုးစားပါ။'
            );
        }

        if ($old['project_id'] === '' || !ctype_digit($old['project_id'])) {
            throw new InvalidArgumentException('သက်ဆိုင်ရာလုပ်ငန်းကို ရွေးချယ်ပါ။');
        }

        if ($old['decision_title'] === '') {
            throw new InvalidArgumentException('ဆုံးဖြတ်ချက်ခေါင်းစဉ် ဖြည့်သွင်းပါ။');
        }

        if ($old['decision_description'] === '') {
            throw new InvalidArgumentException('ချမှတ်လိုက်သော ဆုံးဖြတ်ချက်ကို ဖြည့်သွင်းပါ။');
        }

        if (!isset($priorityLabels[$old['priority']])) {
            throw new InvalidArgumentException('ဦးစားပေးအဆင့် မမှန်ကန်ပါ။');
        }

        $decisionDate = DateTime::createFromFormat('!Y-m-d', $old['decision_date']);

        if (!$decisionDate || $decisionDate->format('Y-m-d') !== $old['decision_date']) {
            throw new InvalidArgumentException('ဆုံးဖြတ်သည့်ရက်စွဲ မှန်ကန်စွာ ရွေးချယ်ပါ။');
        }

        if ($old['follow_up_date'] !== '') {

            $followUpDate = DateTime::createFromFormat('!Y-m-d', $old['follow_up_date']);

            if (!$followUpDate || $followUpDate->format('Y-m-d') !== $old['follow_up_date']) {
                throw new InvalidArgumentException('ပြန်လည်စစ်ဆေးမည့်ရက်စွဲ မှန်ကန်စွာ ရွေးချယ်ပါ။');
            }

            if ($followUpDate < $decisionDate) {
                throw new InvalidArgumentException(
                    'ပြန်လည်စစ်ဆေးမည့်ရက်သည် ဆုံးဖြတ်သည့်ရက်ထက် စော၍မရပါ။'
                );
            }
        }

        /*
         * Confirm that the selected project is currently
         * in the Make Decision workflow stage.
         */

        $checkStmt = $pdo->prepare("
            SELECT id
            FROM projects
            WHERE id = :id
              AND workflow_status = 'make_decision'
            LIMIT 1
        ");

        $checkStmt->execute([
            'id' => (int)$old['project_id']
        ]);

        if (!$checkStmt->fetchColumn()) {
            throw new InvalidArgumentException(
                'ရွေးချယ်ထားသောလုပ်ငန်းသည် Make Decision အဆင့်တွင် မရှိသေးပါ။'
            );
        }

        $insertStmt = $pdo->prepare("
            INSERT INTO decisions (
                project_id,
                decision_title,
                identified_issue,
                analysis,
                decision_description,
                action_plan,
                priority,
                decision_date,
                follow_up_date,
                decision_status,
                created_by
            ) VALUES (
                :project_id,
                :decision_title,
                :identified_issue,
                :analysis,
                :decision_description,
                :action_plan,
                :priority,
                :decision_date,
                :follow_up_date,
                'open',
                :created_by
            )
        ");

        $insertStmt->execute([
            'project_id' => (int)$old['project_id'],
            'decision_title' => $old['decision_title'],
            'identified_issue' => $old['identified_issue'] !== ''
                ? $old['identified_issue'] : null,
            'analysis' => $old['analysis'] !== ''
                ? $old['analysis'] : null,
            'decision_description' => $old['decision_description'],
            'action_plan' => $old['action_plan'] !== ''
                ? $old['action_plan'] : null,
            'priority' => $old['priority'],
            'decision_date' => $old['decision_date'],
            'follow_up_date' => $old['follow_up_date'] !== ''
                ? $old['follow_up_date'] : null,
            'created_by' => (int)$_SESSION['admin_id']
        ]);

        header('Location: /decisions/index.php?created=1');
        exit;

    } catch (InvalidArgumentException $e) {

        $errors[] = $e->getMessage();

    } catch (PDOException $e) {

        error_log('BCMS Decision Creation Error: ' . $e->getMessage());
        $errors[] = 'Database ထဲသို့ သိမ်းဆည်းရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။';

    } catch (Throwable $e) {

        error_log('BCMS Decision Error: ' . $e->getMessage());
        $errors[] = 'ဆုံးဖြတ်ချက်သိမ်းဆည်းရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။';
    }
}

$adminName = e($_SESSION['admin_name'] ?? 'Admin');

?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ဆုံးဖြတ်ချက်အသစ် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/decisions.css">
</head>

<body>

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div>
                <div class="page-heading">ဆုံးဖြတ်ချက်အသစ်ထည့်ရန်</div>
                <div class="page-subtitle">Create Management Decision</div>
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
                <strong>အသစ်ထည့်ရန်</strong>
            </div>

            <section class="decision-form-panel">

                <div class="decision-form-header">
                    <h1>စီမံခန့်ခွဲမှု ဆုံးဖြတ်ချက်မှတ်တမ်း</h1>
                    <p>
                        သုံးသပ်ပြီးသော Project အချက်အလက်များအပေါ်
                        အခြေခံ၍ ဆုံးဖြတ်ချက်နှင့် လုပ်ဆောင်မည့်အစီအစဉ်ကို
                        မှတ်တမ်းတင်ပါ။
                    </p>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="decision-alert error">
                        <?php foreach ($errors as $error): ?>
                            <p><?= e($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($projects)): ?>

                    <div class="decision-no-project">
                        <h3>ရွေးချယ်နိုင်သော Project မရှိသေးပါ။</h3>

                        <p>
                            Project တစ်ခုကို Report & Analyze အဆင့်မှ
                            Make Decision အဆင့်သို့ အရင်ပြောင်းပေးပါ။
                        </p>

                        <a href="/projects/index.php" class="decision-back-btn">
                            Project များသို့ ပြန်သွားရန်
                        </a>
                    </div>

                <?php else: ?>

                    <form method="POST" action="/decisions/create.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e(csrfToken()) ?>"
                        >

                        <div class="decision-form-section">
                            <h2>၁။ လုပ်ငန်းနှင့် ဆုံးဖြတ်ချက်အချက်အလက်</h2>

                            <div class="decision-form-grid">

                                <div class="decision-field full-width">
                                    <label for="project_id">
                                        သက်ဆိုင်ရာလုပ်ငန်း <span>*</span>
                                    </label>

                                    <select id="project_id" name="project_id" required>
                                        <option value="">လုပ်ငန်းရွေးချယ်ပါ</option>

                                        <?php foreach ($projects as $project): ?>
                                            <option
                                                value="<?= (int)$project['id'] ?>"
                                                <?= $old['project_id'] === (string)$project['id'] ? 'selected' : '' ?>
                                            >
                                                <?= e($project['project_code']) ?>
                                                - <?= e($project['project_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="decision-field full-width">
                                    <label for="decision_title">
                                        ဆုံးဖြတ်ချက်ခေါင်းစဉ် <span>*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="decision_title"
                                        name="decision_title"
                                        maxlength="255"
                                        value="<?= e($old['decision_title']) ?>"
                                        placeholder="ဆုံးဖြတ်ချက်ခေါင်းစဉ် ဖြည့်သွင်းပါ"
                                        required
                                    >
                                </div>

                                <div class="decision-field full-width">
                                    <label for="identified_issue">
                                        တွေ့ရှိထားသော ပြဿနာ
                                    </label>

                                    <textarea
                                        id="identified_issue"
                                        name="identified_issue"
                                        rows="3"
                                        placeholder="တွေ့ရှိထားသော ပြဿနာများကို ရေးသားပါ"
                                    ><?= e($old['identified_issue']) ?></textarea>
                                </div>

                                <div class="decision-field full-width">
                                    <label for="analysis">
                                        ဆန်းစစ်သုံးသပ်ချက်
                                    </label>

                                    <textarea
                                        id="analysis"
                                        name="analysis"
                                        rows="4"
                                        placeholder="ပြဿနာ၏ အကြောင်းရင်းနှင့် သက်ရောက်မှုများကို သုံးသပ်ပါ"
                                    ><?= e($old['analysis']) ?></textarea>
                                </div>

                                <div class="decision-field full-width">
                                    <label for="decision_description">
                                        ချမှတ်လိုက်သော ဆုံးဖြတ်ချက် <span>*</span>
                                    </label>

                                    <textarea
                                        id="decision_description"
                                        name="decision_description"
                                        rows="4"
                                        placeholder="စီမံခန့်ခွဲမှုမှ ချမှတ်လိုက်သော ဆုံးဖြတ်ချက်ကို ရေးသားပါ"
                                        required
                                    ><?= e($old['decision_description']) ?></textarea>
                                </div>

                                <div class="decision-field full-width">
                                    <label for="action_plan">
                                        လုပ်ဆောင်ရမည့်အစီအစဉ်
                                    </label>

                                    <textarea
                                        id="action_plan"
                                        name="action_plan"
                                        rows="4"
                                        placeholder="ဆောင်ရွက်ရမည့် လုပ်ငန်းစဉ်နှင့် နောက်ဆက်တွဲအစီအစဉ်များ"
                                    ><?= e($old['action_plan']) ?></textarea>
                                </div>

                            </div>
                        </div>

                        <div class="decision-form-section">
                            <h2>၂။ ဦးစားပေးမှုနှင့် အချိန်သတ်မှတ်ချက်</h2>

                            <div class="decision-form-grid">

                                <div class="decision-field">
                                    <label for="priority">
                                        ဦးစားပေးအဆင့် <span>*</span>
                                    </label>

                                    <select id="priority" name="priority" required>
                                        <?php foreach ($priorityLabels as $value => $label): ?>
                                            <option
                                                value="<?= e($value) ?>"
                                                <?= $old['priority'] === $value ? 'selected' : '' ?>
                                            >
                                                <?= e($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="decision-field">
                                    <label for="decision_date">
                                        ဆုံးဖြတ်သည့်ရက် <span>*</span>
                                    </label>

                                    <input
                                        type="date"
                                        id="decision_date"
                                        name="decision_date"
                                        value="<?= e($old['decision_date']) ?>"
                                        required
                                    >
                                </div>

                                <div class="decision-field">
                                    <label for="follow_up_date">
                                        ပြန်လည်စစ်ဆေးမည့်ရက်
                                    </label>

                                    <input
                                        type="date"
                                        id="follow_up_date"
                                        name="follow_up_date"
                                        value="<?= e($old['follow_up_date']) ?>"
                                    >
                                </div>

                            </div>
                        </div>

                        <div class="decision-form-note">
                            သိမ်းဆည်းပြီးပါက ဆုံးဖြတ်ချက်အခြေအနေကို
                            “စတင်ရန်” အဖြစ် သတ်မှတ်ပေးပါမည်။
                        </div>

                        <div class="decision-form-actions">
                            <a href="/decisions/index.php" class="decision-cancel-btn">
                                မလုပ်တော့ပါ
                            </a>

                            <button type="submit" class="decision-save-btn">
                                ဆုံးဖြတ်ချက်သိမ်းဆည်းမည်
                            </button>
                        </div>

                    </form>

                <?php endif; ?>

            </section>

        </main>

    </div>

</div>

</body>
</html>
