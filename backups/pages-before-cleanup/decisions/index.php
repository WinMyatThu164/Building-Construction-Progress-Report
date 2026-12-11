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
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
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

$selectedStatus = $_GET['status'] ?? '';
$selectedPriority = $_GET['priority'] ?? '';
$search = trim($_GET['search'] ?? '');

if (!isset($statusLabels[$selectedStatus])) {
    $selectedStatus = '';
}

if (!isset($priorityLabels[$selectedPriority])) {
    $selectedPriority = '';
}

if (mb_strlen($search) > 150) {
    $search = mb_substr($search, 0, 150);
}

/*
|--------------------------------------------------------------------------
| Decision Statistics
|--------------------------------------------------------------------------
*/

$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(decision_status = 'open') AS open_count,
        SUM(decision_status = 'in_progress') AS progress_count,
        SUM(decision_status = 'completed') AS completed_count,
        SUM(
            decision_status NOT IN ('completed', 'cancelled')
            AND priority IN ('high', 'critical')
        ) AS urgent_count
    FROM decisions
");

$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| Decision Filters
|--------------------------------------------------------------------------
*/

$where = [];
$params = [];

if ($selectedStatus !== '') {
    $where[] = 'd.decision_status = :status';
    $params['status'] = $selectedStatus;
}

if ($selectedPriority !== '') {
    $where[] = 'd.priority = :priority';
    $params['priority'] = $selectedPriority;
}

if ($search !== '') {
    $where[] = '(
        d.decision_title LIKE :search
        OR p.project_name LIKE :search
        OR p.project_code LIKE :search
    )';

    $params['search'] = '%' . $search . '%';
}

$sql = "
    SELECT
        d.id,
        d.project_id,
        d.decision_title,
        d.priority,
        d.decision_date,
        d.follow_up_date,
        d.decision_status,
        d.created_at,
        p.project_code,
        p.project_name
    FROM decisions d
    INNER JOIN projects p
        ON p.id = d.project_id
";

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= "
    ORDER BY
        CASE d.priority
            WHEN 'critical' THEN 1
            WHEN 'high' THEN 2
            WHEN 'medium' THEN 3
            ELSE 4
        END,
        d.decision_date DESC,
        d.id DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$decisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$adminName = e($_SESSION['admin_name'] ?? 'Admin');

?>

<!DOCTYPE html>
<html lang="my">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>စီမံခန့်ခွဲမှု ဆုံးဖြတ်ချက်များ | BCMS</title>

    <link rel="stylesheet"
          href="/assets/css/dashboard.css?v=20261209-blue">

    <link rel="stylesheet"
          href="/assets/css/decisions.css?v=20261209-blue">

</head>

<body>

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">

            <div>
                <div class="page-heading">
                    စီမံခန့်ခွဲမှု ဆုံးဖြတ်ချက်များ
                </div>

                <div class="page-subtitle">
                    Management Decision & Action Tracking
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

            <section class="decision-heading">

                <div>
                    <h1>Make Decision</h1>

                    <p>
                        စစ်ဆေးသုံးသပ်ထားသော အချက်အလက်များအပေါ်
                        အခြေခံ၍ စီမံခန့်ခွဲမှု ဆုံးဖြတ်ချက်များ
                        ချမှတ်ပြီး ဆောင်ရွက်မှုများကို မှတ်တမ်းတင်ပါ။
                    </p>
                </div>

                <a href="/decisions/create.php"
                   class="decision-create-btn">
                    + ဆုံးဖြတ်ချက်အသစ်
                </a>

            </section>

            <?php if (isset($_GET['created'])): ?>

                <div class="decision-alert success">
                    ဆုံးဖြတ်ချက်အသစ်ကို အောင်မြင်စွာ
                    သိမ်းဆည်းပြီးပါပြီ။
                </div>

            <?php endif; ?>

            <?php if (isset($_GET['updated'])): ?>

                <div class="decision-alert success">
                    ဆုံးဖြတ်ချက်အချက်အလက်ကို
                    အောင်မြင်စွာ ပြင်ဆင်ပြီးပါပြီ။
                </div>

            <?php endif; ?>

            <?php if (isset($_GET['deleted'])): ?>

                <div class="decision-alert success">
                    ဆုံးဖြတ်ချက်မှတ်တမ်းကို အောင်မြင်စွာ ဖျက်ပြီးပါပြီ။
                </div>

            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>

                <div class="decision-alert error">
                    <?= $_GET['error'] === 'invalid'
                        ? 'ဖျက်ရန် Decision ကို မှန်ကန်စွာ ရွေးချယ်ပါ။'
                        : 'ဆုံးဖြတ်ချက်ဖျက်ရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။'
                    ?>
                </div>

            <?php endif; ?>

            <section class="decision-stats">

                <div class="decision-stat-card">
                    <span>ဆုံးဖြတ်ချက် စုစုပေါင်း</span>
                    <strong><?= (int)($stats['total'] ?? 0) ?></strong>
                    <small>All Decisions</small>
                </div>

                <div class="decision-stat-card open-card">
                    <span>စတင်ရန်ကျန်ရှိ</span>
                    <strong><?= (int)($stats['open_count'] ?? 0) ?></strong>
                    <small>Open</small>
                </div>

                <div class="decision-stat-card progress-card">
                    <span>ဆောင်ရွက်နေဆဲ</span>
                    <strong><?= (int)($stats['progress_count'] ?? 0) ?></strong>
                    <small>In Progress</small>
                </div>

                <div class="decision-stat-card completed-card">
                    <span>ပြီးစီးပြီး</span>
                    <strong><?= (int)($stats['completed_count'] ?? 0) ?></strong>
                    <small>Completed</small>
                </div>

                <div class="decision-stat-card urgent-card">
                    <span>ဦးစားပေးဆောင်ရွက်ရန်</span>
                    <strong><?= (int)($stats['urgent_count'] ?? 0) ?></strong>
                    <small>High / Critical</small>
                </div>

            </section>

            <section class="decision-panel">

                <div class="decision-panel-header">

                    <div>
                        <h2>ဆုံးဖြတ်ချက်မှတ်တမ်းများ</h2>

                        <p>
                            Project အလိုက် ဆုံးဖြတ်ချက်များကို
                            ကြည့်ရှုစီမံနိုင်ပါသည်။
                        </p>
                    </div>

                    <span class="decision-count">
                        <?= count($decisions) ?> Records
                    </span>

                </div>

                <form method="GET" class="decision-filter">

                    <input
                        type="text"
                        name="search"
                        value="<?= e($search) ?>"
                        placeholder="Project အမည် သို့မဟုတ် ဆုံးဖြတ်ချက်ရှာရန်..."
                    >

                    <select name="status">

                        <option value="">အခြေအနေအားလုံး</option>

                        <?php foreach ($statusLabels as $value => $label): ?>

                            <option
                                value="<?= e($value) ?>"
                                <?= $selectedStatus === $value ? 'selected' : '' ?>
                            >
                                <?= e($label) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <select name="priority">

                        <option value="">ဦးစားပေးမှုအားလုံး</option>

                        <?php foreach ($priorityLabels as $value => $label): ?>

                            <option
                                value="<?= e($value) ?>"
                                <?= $selectedPriority === $value ? 'selected' : '' ?>
                            >
                                <?= e($label) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <button type="submit">
                        ရှာဖွေမည်
                    </button>

                    <a href="/decisions/index.php">
                        ပြန်လည်သတ်မှတ်
                    </a>

                </form>

                <div class="decision-table-wrap">

                    <?php if (empty($decisions)): ?>

                        <div class="decision-empty">

                            <div class="empty-icon">◇</div>

                            <h3>ဆုံးဖြတ်ချက်မှတ်တမ်း မရှိသေးပါ။</h3>

                            <p>
                                Project အတွက် ဆုံးဖြတ်ချက်အသစ်
                                စတင်မှတ်တမ်းတင်နိုင်ပါသည်။
                            </p>

                            <a href="/decisions/create.php"
                               class="decision-create-btn">
                                + ဆုံးဖြတ်ချက်အသစ်ထည့်ရန်
                            </a>

                        </div>

                    <?php else: ?>

                        <table class="decision-table">

                            <thead>
                                <tr>
                                    <th>ဆုံးဖြတ်ချက်</th>
                                    <th>Project</th>
                                    <th>ဦးစားပေးမှု</th>
                                    <th>ဆုံးဖြတ်သည့်ရက်</th>
                                    <th>ပြန်လည်စစ်ဆေးမည့်ရက်</th>
                                    <th>အခြေအနေ</th>
                                    <th>လုပ်ဆောင်ချက်</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php foreach ($decisions as $decision): ?>

                                <tr>

                                    <td>
                                        <a
                                            href="/decisions/view.php?id=<?= (int)$decision['id'] ?>"
                                            class="decision-title-link"
                                        >
                                            <?= e($decision['decision_title']) ?>
                                        </a>

                                        <small>
                                            ID: #<?= (int)$decision['id'] ?>
                                        </small>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= e($decision['project_code']) ?>
                                        </strong>

                                        <small>
                                            <?= e($decision['project_name']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <span class="priority-badge <?= e($decision['priority']) ?>">
                                            <?= e($priorityLabels[$decision['priority']] ?? '-') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= e($decision['decision_date']) ?>
                                    </td>

                                    <td>
                                        <?= !empty($decision['follow_up_date'])
                                            ? e($decision['follow_up_date'])
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <span class="status-badge <?= e($decision['decision_status']) ?>">
                                            <?= e($statusLabels[$decision['decision_status']] ?? '-') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="decision-row-actions">

                                            <a
                                                href="/decisions/view.php?id=<?= (int)$decision['id'] ?>"
                                                class="decision-action-btn view"
                                            >ကြည့်ရန်</a>

                                            <a
                                                href="/decisions/edit.php?id=<?= (int)$decision['id'] ?>"
                                                class="decision-action-btn edit"
                                            >ပြင်ရန်</a>

                                            <form
                                                method="POST"
                                                action="/decisions/delete.php"
                                                onsubmit="return confirm('ဤဆုံးဖြတ်ချက်မှတ်တမ်းကို ဖျက်ရန် သေချာပါသလား။');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="id"
                                                    value="<?= (int)$decision['id'] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= e(csrfToken()) ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="decision-action-btn delete"
                                                >ဖျက်ရန်</button>
                                            </form>

                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    <?php endif; ?>

                </div>

            </section>

        </main>

    </div>

</div>

</body>
</html>
