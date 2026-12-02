<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/models/Project.php';

AuthMiddleware::check();

$projectModel = new Project($pdo);

function projectEscape(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$statusLabels = [
    'planned' => 'စီစဉ်ဆဲ',
    'ongoing' => 'ဆောင်ရွက်ဆဲ',
    'completed' => 'ပြီးစီး',
    'on_hold' => 'ယာယီရပ်ဆိုင်း',
    'cancelled' => 'ပယ်ဖျက်'
];

$workflowLabels = [
    'draft' => 'မူကြမ်း',
    'collect_store' => 'အချက်အလက်စုဆောင်းခြင်း',
    'pending_review' => 'စစ်ဆေးရန်စောင့်ဆိုင်း',
    'under_review' => 'စစ်ဆေးနေဆဲ',
    'needs_correction' => 'ပြင်ဆင်ရန်လိုအပ်',
    'approved' => 'အတည်ပြုပြီး',
    'rejected' => 'ပယ်ချထား',
    'refine' => 'အချက်အလက်ပြုပြင်ခြင်း',
    'report_analyze' => 'အစီရင်ခံသုံးသပ်ခြင်း',
    'make_decision' => 'ဆုံးဖြတ်ချက်ချမှတ်ခြင်း'
];

$search = trim($_GET['search'] ?? '');

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$totalProjects = $projectModel->countAll($search);
$totalPages = max(1, (int)ceil($totalProjects / $limit));

$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

$projects = $projectModel->getAll(
    $search,
    $limit,
    $offset
);

$adminName = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>လုပ်ငန်းများ | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">

    <style>
        .project-list-content {
            padding: 28px;
            max-width: 1450px;
            margin: auto;
        }

        .project-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .project-search {
            display: flex;
            gap: 8px;
            flex: 1;
            max-width: 500px;
        }

        .project-search input {
            flex: 1;
            min-width: 0;
            padding: 12px;
            border: 1px solid #e5e8ed;
            border-radius: 7px;
        }

        .gold-button {
            display: inline-block;
            background: #b89550;
            color: white;
            padding: 11px 18px;
            border: 0;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
        }

        .gold-button:hover {
            background: #92713a;
        }

        .project-table-panel {
            background: white;
            border: 1px solid #e5e8ed;
            border-radius: 12px;
            overflow: hidden;
        }

        .project-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        .project-table th,
        .project-table td {
            padding: 15px 13px;
            text-align: left;
            border-bottom: 1px solid #edf0f3;
            font-size: 13px;
        }

        .project-table th {
            background: #faf8f3;
            color: #68532e;
            font-weight: 700;
        }

        .project-table tr:hover td {
            background: #fcfbf8;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            background: #f5f0e5;
            color: #8b6d37;
            font-size: 11px;
            white-space: nowrap;
        }

        .action-links {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .action-links a {
            text-decoration: none;
            color: #92713a;
            font-size: 12px;
        }

        .empty-projects {
            text-align: center;
            padding: 55px 20px;
            color: #7b8493;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            padding: 20px;
        }

        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #e5e8ed;
            border-radius: 6px;
            text-decoration: none;
            color: #555;
            font-size: 12px;
        }

        .pagination .current {
            background: #b89550;
            color: white;
        }

        .table-scroll {
            overflow-x: auto;
        }

        @media(max-width: 700px) {
            .project-list-content {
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
                <div class="page-heading">လုပ်ငန်းများ</div>
                <div class="page-subtitle">
                    Building Construction Management System
                </div>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role">Administrator Account</div>
                </div>
            </div>
        </header>

        <main class="content project-list-content">

            <div class="project-toolbar">

                <div>
                    <h2>လုပ်ငန်းစီမံခန့်ခွဲမှု</h2>
                    <p>
                        စုစုပေါင်း လုပ်ငန်း <?= $totalProjects ?> ခု
                    </p>
                </div>

                <a href="/projects/create.php" class="gold-button">
                    + လုပ်ငန်းအသစ်ထည့်ရန်
                </a>

            </div>

            <?php if (isset($_GET['created'])): ?>
                <div class="form-alert success-alert">
                    လုပ်ငန်းအသစ်ကို အောင်မြင်စွာ သိမ်းဆည်းပြီးပါပြီ။
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['updated'])): ?>
                <div class="form-alert success-alert">
                    လုပ်ငန်းအချက်အလက် ပြင်ဆင်ပြီးပါပြီ။
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['deleted'])): ?>
                <div class="form-alert success-alert">
                    လုပ်ငန်းကို ဖျက်ပြီးပါပြီ။
                </div>
            <?php endif; ?>

            <form method="GET" class="project-search">
                <input
                    type="search"
                    name="search"
                    placeholder="လုပ်ငန်းကုဒ်၊ အမည်၊ အဖွဲ့အစည်း ရှာရန်"
                    value="<?= projectEscape($search) ?>"
                >

                <button type="submit" class="gold-button">
                    ရှာဖွေရန်
                </button>

                <?php if ($search !== ''): ?>
                    <a href="/projects/index.php" class="gold-button">
                        ရှင်းလင်းရန်
                    </a>
                <?php endif; ?>
            </form>

            <br>

            <section class="project-table-panel">

                <?php if (!$projects): ?>

                    <div class="empty-projects">
                        <h3>လုပ်ငန်းအချက်အလက် မရှိသေးပါ</h3>
                        <p>လုပ်ငန်းအသစ်ထည့်ရန် ခလုတ်ကို နှိပ်ပါ။</p>
                    </div>

                <?php else: ?>

                    <div class="table-scroll">

                        <table class="project-table">

                            <thead>
                                <tr>
                                    <th>စဉ်</th>
                                    <th>လုပ်ငန်းကုဒ်</th>
                                    <th>လုပ်ငန်းအမည်</th>
                                    <th>လုပ်ငန်းအမျိုးအစား</th>
                                    <th>ဘဏ္ဍာနှစ်</th>
                                    <th>လုပ်ငန်းအခြေအနေ</th>
                                    <th>Workflow</th>
                                    <th>ပြီးစီးမှု</th>
                                    <th>လုပ်ဆောင်ချက်</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php foreach ($projects as $index => $project): ?>

                                <tr>

                                    <td><?= $offset + $index + 1 ?></td>

                                    <td>
                                        <strong>
                                            <?= projectEscape($project['project_code']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= projectEscape($project['project_name']) ?>
                                    </td>

                                    <td>
                                        <?= projectEscape($project['work_category']) ?>
                                    </td>

                                    <td>
                                        <?= projectEscape($project['fiscal_year']) ?>
                                    </td>

                                    <td>
                                        <span class="status-badge">
                                            <?= projectEscape(
                                                $statusLabels[$project['project_status']]
                                                ?? $project['project_status']
                                            ) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <span class="status-badge">
                                            <?= projectEscape(
                                                $workflowLabels[$project['workflow_status']]
                                                ?? $project['workflow_status']
                                            ) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (float)$project['completion_percentage'],
                                            1
                                        ) ?>%
                                    </td>

                                    <td>
                                        <div class="action-links">
                                            <a href="/projects/show.php?id=<?= (int)$project['id'] ?>">
                                                ကြည့်ရန်
                                            </a>

                                            <a href="/projects/edit.php?id=<?= (int)$project['id'] ?>">
                                                ပြင်ရန်
                                            </a>

                                            <a href="/projects/delete.php?id=<?= (int)$project['id'] ?>">
                                                ဖျက်ရန်
                                            </a>
                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <div class="pagination">

                        <?php if ($page > 1): ?>
                            <a href="?search=<?= urlencode($search) ?>&page=<?= $page - 1 ?>">
                                နောက်သို့
                            </a>
                        <?php endif; ?>

                        <span class="current">
                            <?= $page ?> / <?= $totalPages ?>
                        </span>

                        <?php if ($page < $totalPages): ?>
                            <a href="?search=<?= urlencode($search) ?>&page=<?= $page + 1 ?>">
                                ရှေ့သို့
                            </a>
                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>

</div>

</body>
</html>
