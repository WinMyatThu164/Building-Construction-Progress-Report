<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/models/Project.php';

AuthMiddleware::check();

function e(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? '-'),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Project ID
$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$projectId || $projectId < 1) {
    header('Location: /projects/index.php');
    exit;
}

// Get Project Details
$projectModel = new Project($pdo);
$project = $projectModel->findById((int)$projectId);

if (!$project) {
    header('Location: /projects/index.php?notfound=1');
    exit;
}

// Progress History
$progressStmt = $pdo->prepare("
    SELECT
        id,
        progress_date,
        progress_percentage,
        progress_description,
        progress_remarks,
        created_by,
        created_at
    FROM progress_records
    WHERE project_id = :project_id
    ORDER BY progress_date DESC, id DESC
");

$progressStmt->execute(['project_id' => $projectId]);
$progressRecords = $progressStmt->fetchAll(PDO::FETCH_ASSOC);

// Site Inspection History
$inspectionStmt = $pdo->prepare("
    SELECT
        si.id,
        si.inspection_date,
        si.inspector_name,
        si.inspection_status,
        si.general_notes,
        COUNT(so.id) AS observation_count,
        COALESCE(SUM(
            CASE WHEN so.resolution_status = 'open'
            THEN 1 ELSE 0 END
        ), 0) AS open_count
    FROM site_inspections si
    LEFT JOIN site_observations so
        ON so.inspection_id = si.id
    WHERE si.project_id = :project_id
    GROUP BY
        si.id,
        si.inspection_date,
        si.inspector_name,
        si.inspection_status,
        si.general_notes
    ORDER BY si.inspection_date DESC, si.id DESC
");

$inspectionStmt->execute(['project_id' => $projectId]);
$inspectionRecords = $inspectionStmt->fetchAll(PDO::FETCH_ASSOC);

$inspectionStatusLabels = $language === 'en'
    ? [
        'pending' => 'Pending',
        'completed' => 'Completed',
        'needs_attention' => 'Needs Attention'
    ]
    : [
        'pending' => 'စစ်ဆေးရန်ကျန်ရှိ',
        'completed' => 'စစ်ဆေးပြီး',
        'needs_attention' => 'အထူးဂရုပြုရန်လိုအပ်'
    ];


// Workflow CSRF
if (empty($_SESSION['workflow_csrf'])) {
    $_SESSION['workflow_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['workflow_csrf'];

$adminName = e($_SESSION['admin_name'] ?? 'Admin');

// Workflow stages
$workflowStages = $language === 'en'
    ? [
        'collect_store' => ['title' => 'Collect & Store', 'subtitle' => 'Collect & Store'],
        'refine' => ['title' => 'Refine', 'subtitle' => 'Refine'],
        'report_analyze' => ['title' => 'Report & Analyze', 'subtitle' => 'Report & Analyze'],
        'make_decision' => ['title' => 'Make Decision', 'subtitle' => 'Make Decision']
    ]
    : [
        'collect_store' => ['title' => 'အချက်အလက်စုဆောင်းခြင်းနှင့် သိမ်းဆည်းခြင်း', 'subtitle' => 'Collect & Store'],
        'refine' => ['title' => 'အချက်အလက်များ ပြန်လည်စစ်ဆေးပြုပြင်ခြင်း', 'subtitle' => 'Refine'],
        'report_analyze' => ['title' => 'အစီရင်ခံစာပြုစုခြင်းနှင့် သုံးသပ်ခြင်း', 'subtitle' => 'Report & Analyze'],
        'make_decision' => ['title' => 'စီမံခန့်ခွဲမှုဆုံးဖြတ်ချက်ချမှတ်ခြင်း', 'subtitle' => 'Make Decision']
    ];

$currentWorkflow = $project['workflow_status'] ?? 'collect_store';
if ($currentWorkflow === 'draft') {
    $currentWorkflow = 'collect_store';
}

$workflowKeys = array_keys($workflowStages);

$currentIndex = array_search(
    $currentWorkflow,
    $workflowKeys,
    true
);

if ($currentIndex === false) {
    $currentIndex = 0;
}

// Decision completion determines whether the full workflow is finished.
$decisionProgressStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(
            CASE
                WHEN decision_status = 'completed' THEN 0
                ELSE 1
            END
        ), 0) AS incomplete
    FROM decisions
    WHERE project_id = :project_id
");

$decisionProgressStmt->execute([
    'project_id' => $projectId
]);

$decisionProgress = $decisionProgressStmt->fetch(PDO::FETCH_ASSOC);

$decisionCount = (int)($decisionProgress['total'] ?? 0);
$incompleteDecisionCount = (int)($decisionProgress['incomplete'] ?? 0);

$workflowFinished = (
    $currentWorkflow === 'make_decision'
    && $decisionCount > 0
    && $incompleteDecisionCount === 0
);

$successMessages = [
    'created' => 'လုပ်ငန်းအသစ်ကို အောင်မြင်စွာ သိမ်းဆည်းပြီးပါပြီ။',
    'updated' => 'လုပ်ငန်းအချက်အလက်များ ပြင်ဆင်ပြီးပါပြီ။',
    'workflow_updated' => 'Workflow အဆင့်ကို အောင်မြင်စွာ ပြောင်းလဲပြီးပါပြီ။',
    'progress_saved' => 'လုပ်ငန်းတိုးတက်မှုမှတ်တမ်းကို အောင်မြင်စွာ သိမ်းဆည်းပြီးပါပြီ။',
    'inspection_created' => 'လုပ်ငန်းခွင်စစ်ဆေးမှုမှတ်တမ်းကို အောင်မြင်စွာ သိမ်းဆည်းပြီးပါပြီ။'
];

$successMessage = '';

foreach ($successMessages as $key => $message) {
    if (isset($_GET[$key])) {
        $successMessage = $message;
        break;
    }
}

$errorMessage = isset($_GET['workflow_error'])
    ? 'Workflow ပြောင်းလဲရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။'
    : '';

$projectStatuses = [
    'planned' => 'စီစဉ်ဆဲ',
    'ongoing' => 'ဆောင်ရွက်ဆဲ',
    'completed' => 'ပြီးစီး',
    'on_hold' => 'ယာယီရပ်ဆိုင်း',
    'cancelled' => 'ပယ်ဖျက်'
];

$projectStatus = $projectStatuses[
    $project['project_status'] ?? ''
] ?? 'မသတ်မှတ်ရသေး';

$createdDate = !empty($project['created_at'])
    ? date('d-m-Y', strtotime($project['created_at']))
    : '-';

?>
<!DOCTYPE html>
<html lang="<?= $language === 'en' ? 'en' : 'my' ?>">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>လုပ်ငန်းအသေးစိတ် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">

    <style>

        .project-detail-content {
            max-width: 1350px;
            margin: auto;
            padding: 28px;
        }

        .detail-breadcrumb {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            font-size: 13px;
            color: #7b8493;
            margin-bottom: 24px;
        }

        .detail-breadcrumb a {
            color: #1d4ed8;
            text-decoration: none;
        }

        .detail-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .detail-header h2 {
            margin: 0 0 8px;
            font-size: 23px;
        }

        .detail-header p {
            margin: 0;
            color: #7b8493;
            font-size: 13px;
        }

        .detail-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .detail-btn {
            padding: 11px 17px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
            border: 1px solid #e5e8ed;
            background: white;
            color: #333;
        }

        .detail-btn.primary {
            background: #2563eb;
            color: white;
            border-color: #2563eb;
        }

        .detail-btn.danger {
            background: #fff0ef;
            color: #c0392b;
            border-color: #f2c5c1;
        }

        .detail-alert {
            padding: 15px 18px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .detail-success {
            background: #eaf7ef;
            color: #25845b;
        }

        .detail-error {
            background: #fff0ef;
            color: #c0392b;
        }

        .detail-card {
            background: white;
            border: 1px solid #e5e8ed;
            border-radius: 11px;
            margin-bottom: 23px;
            overflow: hidden;
            box-shadow: 0 4px 18px rgba(0,0,0,.025);
        }

        .detail-card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e5e8ed;
        }

        .detail-card-header h3 {
            margin: 0;
            font-size: 16px;
        }

        .detail-card-body {
            padding: 25px;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 25px;
        }

        .detail-item {
            min-width: 0;
        }

        .detail-item label {
            display: block;
            color: #7b8493;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .detail-item strong {
            display: block;
            font-size: 13px;
            color: #252b36;
            overflow-wrap: anywhere;
            line-height: 1.7;
        }

        .workflow-list {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
        }

        .workflow-stage {
            border: 1px solid #e5e8ed;
            border-radius: 9px;
            padding: 19px 15px;
            background: #fafbfc;
            min-height: 125px;
        }

        .workflow-stage.completed {
            border-color: #2563eb;
            background: #eff6ff;
        }

        .workflow-stage.current {
            border: 2px solid #2563eb;
            background: #f8fbff;
        }

        .workflow-number {
            width: 30px;
            height: 30px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #e9ebef;
            color: #667085;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 13px;
        }

        .workflow-stage.completed .workflow-number,
        .workflow-stage.current .workflow-number {
            background: #2563eb;
            color: white;
        }

        .workflow-stage strong {
            display: block;
            font-size: 12px;
            line-height: 1.8;
            margin-bottom: 5px;
        }

        .workflow-stage small {
            color: #7b8493;
            font-size: 11px;
        }

        .workflow-action {
            margin-top: 22px;
            padding: 20px;
            background: #eff6ff;
            border-radius: 9px;
        }

        .workflow-action p {
            font-size: 13px;
            line-height: 1.8;
        }

        .workflow-next-btn {
            border: none;
            border-radius: 7px;
            padding: 13px 20px;
            background: #2563eb;
            color: white;
            font-size: 13px;
            cursor: pointer;
        }

        .workflow-next-btn:hover {
            background: #1d4ed8;
        }

        .workflow-finished {
            padding: 15px;
            border-radius: 8px;
            background: #eaf7ef;
            color: #25845b;
            font-size: 13px;
        }

        @media(max-width: 900px) {
            .detail-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .workflow-list {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media(max-width: 550px) {
            .project-detail-content {
                padding: 15px;
            }

            .detail-grid,
            .workflow-list {
                grid-template-columns: 1fr;
            }

            .detail-card-body {
                padding: 18px;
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
                <div class="page-heading"><?= htmlspecialchars(__t('project_detail'), ENT_QUOTES, 'UTF-8') ?></div>

                <div class="page-subtitle">
                    Building Construction Management System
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

        <main class="content project-detail-content">

            <div class="detail-breadcrumb">

                <a href="/dashboard.php">Dashboard</a>

                <span>/</span>

                <a href="/projects/index.php"><?= htmlspecialchars(__t('projects'), ENT_QUOTES, 'UTF-8') ?></a>

                <span>/</span>

                <strong><?= htmlspecialchars(__t('project_detail'), ENT_QUOTES, 'UTF-8') ?></strong>

            </div>

            <?php if ($successMessage !== ''): ?>

                <div class="detail-alert detail-success">
                    <?= e($successMessage) ?>
                </div>

            <?php endif; ?>

            <?php if ($errorMessage !== ''): ?>

                <div class="detail-alert detail-error">
                    <?= e($errorMessage) ?>
                </div>

            <?php endif; ?>

            <!-- Project Header -->

            <section class="detail-header">

                <div>

                    <h2><?= e($project['project_name']) ?></h2>

                    <p>
                        Project Code:
                        <?= e($project['project_code']) ?>
                    </p>

                </div>

                <div class="detail-actions">

                    <a
                        href="/projects/index.php"
                        class="detail-btn"
                    >
                        <?= htmlspecialchars(__t('back'), ENT_QUOTES, 'UTF-8') ?>
                    </a>

                    <a
                        href="/projects/edit.php?id=<?= (int)$projectId ?>"
                        class="detail-btn primary"
                    >
                        <?= htmlspecialchars(__t('edit'), ENT_QUOTES, 'UTF-8') ?>
                    </a>

                    <a
                        href="/projects/delete.php?id=<?= (int)$projectId ?>"
                        class="detail-btn danger"
                    >
                        <?= htmlspecialchars(__t('delete'), ENT_QUOTES, 'UTF-8') ?>
                    </a>

                </div>

            </section>

            <!-- Workflow -->

            <section class="detail-card">

                <div class="detail-card-header">
                    <h3><?= htmlspecialchars(__t('workflow_title'), ENT_QUOTES, 'UTF-8') ?></h3>
                </div>

                <div class="detail-card-body">

                    <div class="workflow-list">

                        <?php foreach ($workflowStages as $key => $stage): ?>

                            <?php
                            $stageIndex = array_search(
                                $key,
                                $workflowKeys,
                                true
                            );

                            $stageClass = '';

                            if ($stageIndex < $currentIndex) {
                                $stageClass = 'completed';
                            } elseif ($stageIndex === $currentIndex) {
                                $stageClass = 'current';
                            }
                            ?>

                            <div class="workflow-stage <?= $stageClass ?>">

                                <div class="workflow-number">

                                    <?= $stageIndex < $currentIndex
                                        ? '✓'
                                        : ($stageIndex + 1) ?>

                                </div>

                                <strong>
                                    <?= e($stage['title']) ?>
                                </strong>

                                <small>
                                    <?= e($stage['subtitle']) ?>
                                </small>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <div class="workflow-action">

                        <?php if ($currentWorkflow === 'make_decision'): ?>

                            <?php if ($workflowFinished): ?>

                                <div class="workflow-finished">
                                    ✓ ဆုံးဖြတ်ချက်အားလုံး ပြီးစီးပါပြီ။
                                    Workflow အဆင့်လေးဆင့်လုံး ပြီးဆုံးသွားပါပြီ။
                                </div>

                            <?php else: ?>

                                <div class="workflow-pending">
                                    <strong>ဆုံးဖြတ်ချက်များ ဆောင်ရွက်ရန် ကျန်ရှိနေပါသေးသည်။</strong>

                                    <p>
                                        စုစုပေါင်း ဆုံးဖြတ်ချက်:
                                        <?= $decisionCount ?> ခု
                                    </p>

                                    <p>
                                        မပြီးသေးသော ဆုံးဖြတ်ချက်:
                                        <?= $incompleteDecisionCount ?> ခု
                                    </p>

                                    <p>
                                        ဆုံးဖြတ်ချက်အားလုံး ပြီးစီးမှသာ
                                        Workflow Complete ဖြစ်ပါမည်။
                                    </p>
                                </div>

                            <?php endif; ?>

                            <div class="workflow-decision-actions">
                                <a href="/decisions/index.php"
                                   class="workflow-next-btn">
                                    ဆုံးဖြတ်ချက်များ ကြည့်ရန် →
                                </a>

                                <a href="/decisions/create.php"
                                   class="detail-btn primary">
                                    + ဆုံးဖြတ်ချက်အသစ် ထည့်ရန်
                                </a>
                            </div>

                        <?php else: ?>

                            <p>
                                လက်ရှိအဆင့်:
                                <strong>
                                    <?= e($workflowStages[$currentWorkflow]['title'] ?? 'အချက်အလက်စုဆောင်းခြင်း') ?>
                                </strong>
                            </p>

                            <form
                                method="POST"
                                action="/projects/advance-workflow.php"
                                onsubmit="return confirm('Workflow ကို နောက်တစ်ဆင့်သို့ ပြောင်းလဲမှာ သေချာပါသလား။');"
                            >

                                <input
                                    type="hidden"
                                    name="project_id"
                                    value="<?= (int)$projectId ?>"
                                >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e($csrfToken) ?>"
                                >

                                <button
                                    type="submit"
                                    class="workflow-next-btn"
                                >
                                    <?= htmlspecialchars(__t('next_stage'), ENT_QUOTES, 'UTF-8') ?> →
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </div>

            </section>

            <!-- Project Information -->

            <section class="detail-card">

                <div class="detail-card-header">
                    <h3>၁။ လုပ်ငန်းအခြေခံအချက်အလက်များ</h3>
                </div>

                <div class="detail-card-body">

                    <div class="detail-grid">

                        <div class="detail-item">
                            <label>လုပ်ငန်းကုဒ်</label>
                            <strong><?= e($project['project_code']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>လုပ်ငန်းအမည်</label>
                            <strong><?= e($project['project_name']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>လုပ်ငန်းအမျိုးအစား</label>
                            <strong><?= e($project['work_category']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>အဆောက်အဦအမျိုးအစား</label>
                            <strong><?= e($project['construction_type']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>Engineering အမျိုးအစား</label>
                            <strong><?= e($project['engineering_type']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>အဆောက်အဦအရေအတွက်</label>
                            <strong><?= e($project['building_count']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>အထပ်အရေအတွက်</label>
                            <strong><?= e($project['floors']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>ဧရိယာအကျယ်အဝန်း</label>
                            <strong>
                                <?= e($project['area_size']) ?>
                                <?= e($project['area_unit']) ?>
                            </strong>
                        </div>

                        <div class="detail-item">
                            <label>Building Style</label>
                            <strong><?= e($project['building_style']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>ဝန်ကြီးဌာန / အဖွဲ့အစည်း</label>
                            <strong><?= e($project['ministry_org']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>ဆောင်ရွက်သည့်အဖွဲ့အစည်း</label>
                            <strong><?= e($project['executing_body']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>ဘဏ္ဍာနှစ်</label>
                            <strong><?= e($project['fiscal_year']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>လုပ်ငန်းအခြေအနေ</label>
                            <strong><?= e($projectStatus) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>လုပ်ငန်းပြီးစီးမှု</label>
                            <strong>
                                <?= e($project['completion_percentage']) ?>%
                            </strong>
                        </div>

                        <div class="detail-item">
                            <label>စတင်သိမ်းဆည်းသည့်ရက်</label>
                            <strong><?= e($createdDate) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>တည်နေရာ</label>
                            <strong><?= e($project['location']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>Longitude</label>
                            <strong><?= e($project['longitude']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>Latitude</label>
                            <strong><?= e($project['latitude']) ?></strong>
                        </div>

                    </div>

                    <?php if (!empty($project['remarks'])): ?>

                        <hr>

                        <div class="detail-item">
                            <label>မှတ်ချက်</label>
                            <strong><?= nl2br(e($project['remarks'])) ?></strong>
                        </div>

                    <?php endif; ?>

                </div>

            </section>

            <!-- Budget Information -->

            <section class="detail-card">

                <div class="detail-card-header">
                    <h3>၂။ ဘဏ္ဍာငွေဆိုင်ရာ အချက်အလက်များ</h3>
                </div>

                <div class="detail-card-body">

                    <div class="detail-grid">

                        <div class="detail-item">
                            <label>အတည်ပြုအမိန့်</label>
                            <strong><?= e($project['approval_order']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>ခန့်မှန်းကုန်ကျစရိတ် (သန်း)</label>
                            <strong>
                                <?= number_format((float)($project['estimated_cost_millions'] ?? 0), 2) ?>
                            </strong>
                        </div>

                        <div class="detail-item">
                            <label>လုပ်ငန်းတန်ဖိုး</label>
                            <strong>
                                <?= number_format((float)($project['work_value'] ?? 0), 2) ?>
                            </strong>
                        </div>

                        <div class="detail-item">
                            <label>ဘဏ္ဍာငွေအမျိုးအစား</label>
                            <strong><?= e($project['budget_type']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>ရန်ပုံငွေအမျိုးအစား</label>
                            <strong><?= e($project['fund_type']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>လုပ်ငန်းဆောင်ရွက်သည့်စနစ်</label>
                            <strong><?= e($project['tender_system']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>စည်းမျဉ်းစည်းကမ်း စစ်ဆေးမှု</label>
                            <strong>
                                <?= !empty($project['compliance_checked'])
                                    ? 'စစ်ဆေးပြီး'
                                    : 'မစစ်ဆေးရသေး' ?>
                            </strong>
                        </div>

                    </div>

                </div>

            </section>

            <!-- Progress History -->

            <section class="detail-card">

                <div class="detail-card-header">
                    <h3>၄။ လုပ်ငန်းတိုးတက်မှု မှတ်တမ်းများ</h3>
                </div>

                <div class="detail-card-body">

                    <div class="detail-actions">
                        <a
                            href="/progress/create.php?project_id=<?= (int)$projectId ?>"
                            class="detail-btn primary"
                        >
                            + တိုးတက်မှုမှတ်တမ်းအသစ်
                        </a>
                    </div>

                    <?php if (empty($progressRecords)): ?>

                        <p>တိုးတက်မှုမှတ်တမ်း မရှိသေးပါ။</p>

                    <?php else: ?>

                        <?php foreach ($progressRecords as $record): ?>

                            <div class="detail-item"
                                 style="padding:18px 0;border-bottom:1px solid #eee;">

                                <strong>
                                    <?= e(date(
                                        'd-m-Y',
                                        strtotime($record['progress_date'])
                                    )) ?>
                                    —
                                    <?= number_format(
                                        (float)$record['progress_percentage'],
                                        2
                                    ) ?>%
                                </strong>

                                <?php if (!empty($record['progress_description'])): ?>
                                    <p>
                                        <?= nl2br(e($record['progress_description'])) ?>
                                    </p>
                                <?php endif; ?>

                                <?php if (!empty($record['progress_remarks'])): ?>
                                    <p>
                                        <strong>မှတ်ချက်:</strong>
                                        <?= nl2br(e($record['progress_remarks'])) ?>
                                    </p>
                                <?php endif; ?>

                                <small>
                                    မှတ်တမ်း ID: #<?= (int)$record['id'] ?>
                                </small>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </section>

            <!-- Site Inspection History -->

            <section class="detail-card">

                <div class="detail-card-header">
                    <h3>၅။ လုပ်ငန်းခွင်စစ်ဆေးမှု မှတ်တမ်းများ</h3>
                </div>

                <div class="detail-card-body">

                    <div class="detail-actions">
                        <a
                            href="/inspections/create.php?project_id=<?= (int)$projectId ?>"
                            class="detail-btn primary"
                        >
                            + စစ်ဆေးမှုမှတ်တမ်းအသစ်
                        </a>

                        <a
                            href="/inspections/index.php?project_id=<?= (int)$projectId ?>"
                            class="detail-btn"
                        >
                            မှတ်တမ်းအားလုံးကြည့်ရန်
                        </a>
                    </div>

                    <?php if (empty($inspectionRecords)): ?>

                        <p>လုပ်ငန်းခွင်စစ်ဆေးမှုမှတ်တမ်း မရှိသေးပါ။</p>

                    <?php else: ?>

                        <?php foreach ($inspectionRecords as $inspection): ?>

                            <div class="detail-item"
                                 style="padding:18px 0;border-bottom:1px solid #eee;">

                                <strong>
                                    <?= e(date(
                                        'd-m-Y',
                                        strtotime($inspection['inspection_date'])
                                    )) ?>
                                    —
                                    <?= e($inspection['inspector_name']) ?>
                                </strong>

                                <p>
                                    စစ်ဆေးမှုအခြေအနေ:
                                    <strong>
                                        <?= e(
                                            $inspectionStatusLabels[
                                                $inspection['inspection_status']
                                            ] ?? 'မသတ်မှတ်ရသေး'
                                        ) ?>
                                    </strong>
                                </p>

                                <p>
                                    တွေ့ရှိချက် စုစုပေါင်း:
                                    <?= (int)$inspection['observation_count'] ?>
                                    |
                                    ဖြေရှင်းရန်ကျန်ရှိ:
                                    <?= (int)$inspection['open_count'] ?>
                                </p>

                                <?php if (!empty($inspection['general_notes'])): ?>
                                    <p>
                                        <strong>အထွေထွေမှတ်ချက်:</strong>
                                        <?= nl2br(e($inspection['general_notes'])) ?>
                                    </p>
                                <?php endif; ?>

                                <small>
                                    စစ်ဆေးမှု ID: #<?= (int)$inspection['id'] ?>
                                </small>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </section>

            <!-- Developer Information -->

            <section class="detail-card">

                <div class="detail-card-header">
                    <h3>၃။ လုပ်ငန်းဆောင်ရွက်သည့်အဖွဲ့ အချက်အလက်များ</h3>
                </div>

                <div class="detail-card-body">

                    <div class="detail-grid">

                        <div class="detail-item">
                            <label>ဆောင်ရွက်မှုပုံစံ</label>
                            <strong><?= e($project['developer_type']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>ဆောင်ရွက်သည့်အဖွဲ့အမည်</label>
                            <strong><?= e($project['developer_name']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>တာဝန်ခံအမည်</label>
                            <strong><?= e($project['pic_name']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>တာဝန်ခံရာထူး</label>
                            <strong><?= e($project['pic_position']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>လိပ်စာ</label>
                            <strong><?= e($project['pic_address']) ?></strong>
                        </div>

                        <div class="detail-item">
                            <label>ဖုန်းနံပါတ်</label>
                            <strong><?= e($project['pic_phone']) ?></strong>
                        </div>

                    </div>

                </div>

            </section>

        </main>

    </div>

</div>

</body>
</html>
