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
    'pending' => 'စစ်ဆေးရန်ကျန်ရှိ',
    'under_review' => 'စစ်ဆေးနေဆဲ',
    'needs_correction' => 'ပြင်ဆင်ရန်လိုအပ်',
    'approved' => 'အတည်ပြုပြီး',
    'rejected' => 'ပယ်ချထား',
];

$error = '';

/*
|--------------------------------------------------------------------------
| Save Review
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new RuntimeException(
                'Security token မှားယွင်းနေပါသည်။'
            );
        }

        $projectId = filter_input(
            INPUT_POST,
            'project_id',
            FILTER_VALIDATE_INT
        );

        $status = $_POST['review_status'] ?? '';
        $notes = trim($_POST['review_notes'] ?? '');

        if (!$projectId || $projectId < 1) {
            throw new RuntimeException(
                'Project ID မှားယွင်းနေပါသည်။'
            );
        }

        if (!isset($statusLabels[$status])) {
            throw new RuntimeException(
                'Review Status မှားယွင်းနေပါသည်။'
            );
        }

        if (mb_strlen($notes) > 10000) {
            throw new RuntimeException(
                'မှတ်ချက်သည် စာလုံးရေ ၁၀,၀၀၀ ထက် မကျော်ရပါ။'
            );
        }

        $pdo->beginTransaction();

        /*
         * Lock project to prevent simultaneous workflow updates.
         */
        $stmt = $pdo->prepare(
            'SELECT id, workflow_status
             FROM projects
             WHERE id = :id
             FOR UPDATE'
        );

        $stmt->execute([
            'id' => $projectId
        ]);

        $project = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$project) {
            throw new RuntimeException(
                'Project ကို ရှာမတွေ့ပါ။'
            );
        }

        $workflowStatus = $project['workflow_status'];

        /*
         * Review is only allowed during Refine.
         */
        if ($workflowStatus !== 'refine') {
            throw new RuntimeException(
                'ဤ Project သည် Refine အဆင့်တွင် မရှိပါ။'
            );
        }

        /*
         * Get latest review record.
         */
        $stmt = $pdo->prepare(
            'SELECT id
             FROM data_reviews
             WHERE project_id = :project_id
             ORDER BY id DESC
             LIMIT 1
             FOR UPDATE'
        );

        $stmt->execute([
            'project_id' => $projectId
        ]);

        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {

            $stmt = $pdo->prepare(
                'UPDATE data_reviews
                 SET review_status = :status,
                     review_notes = :notes,
                     reviewed_by = :reviewed_by,
                     reviewed_at = NOW()
                 WHERE id = :id'
            );

            $stmt->execute([
                'status' => $status,
                'notes' => $notes !== '' ? $notes : null,
                'reviewed_by' => (int)$_SESSION['admin_id'],
                'id' => $existing['id'],
            ]);

        } else {

            $stmt = $pdo->prepare(
                'INSERT INTO data_reviews (
                    project_id,
                    review_status,
                    review_notes,
                    reviewed_by,
                    reviewed_at
                )
                VALUES (
                    :project_id,
                    :status,
                    :notes,
                    :reviewed_by,
                    NOW()
                )'
            );

            $stmt->execute([
                'project_id' => $projectId,
                'status' => $status,
                'notes' => $notes !== '' ? $notes : null,
                'reviewed_by' => (int)$_SESSION['admin_id'],
            ]);
        }

        /*
         * Workflow transition is handled separately
         * by advance-workflow.php.
         */

        $pdo->commit();

        header(
            'Location: /refine/index.php?updated=1'
        );
        exit;

    } catch (Throwable $exception) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'BCMS Refine Error: ' .
            $exception->getMessage()
        );

        $error = $exception->getMessage();
    }
}

/*
|--------------------------------------------------------------------------
| Get Projects and Collected Data
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        p.id,
        p.project_code,
        p.project_name,
        p.workflow_status,
        p.project_status,
        p.completion_percentage,

        dr.review_status,
        dr.review_notes,
        dr.reviewed_at,

        COALESCE(i.inspection_count, 0)
            AS inspection_count,

        COALESCE(o.observation_count, 0)
            AS observation_count,

        COALESCE(o.open_count, 0)
            AS open_observations,

        COALESCE(a.attachment_count, 0)
            AS attachment_count,

        pr.progress_percentage,
        pr.progress_date

    FROM projects p

    LEFT JOIN data_reviews dr
        ON dr.id = (
            SELECT MAX(dr2.id)
            FROM data_reviews dr2
            WHERE dr2.project_id = p.id
        )

    LEFT JOIN (
        SELECT
            project_id,
            COUNT(*) AS inspection_count
        FROM site_inspections
        GROUP BY project_id
    ) i ON i.project_id = p.id

    LEFT JOIN (
        SELECT
            si.project_id,
            COUNT(so.id) AS observation_count,
            SUM(
                CASE
                    WHEN so.resolution_status = 'open'
                    THEN 1
                    ELSE 0
                END
            ) AS open_count
        FROM site_inspections si
        LEFT JOIN site_observations so
            ON so.inspection_id = si.id
        GROUP BY si.project_id
    ) o ON o.project_id = p.id

    LEFT JOIN (
        SELECT
            project_id,
            COUNT(*) AS attachment_count
        FROM attachments
        GROUP BY project_id
    ) a ON a.project_id = p.id

    LEFT JOIN (
        SELECT
            pr1.project_id,
            pr1.progress_percentage,
            pr1.progress_date
        FROM progress_records pr1
        INNER JOIN (
            SELECT
                project_id,
                MAX(id) AS latest_id
            FROM progress_records
            GROUP BY project_id
        ) latest ON latest.latest_id = pr1.id
    ) pr ON pr.project_id = p.id

    WHERE p.workflow_status = 'refine'

    ORDER BY p.id DESC
";

try {
    $projects = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    error_log(
        'BCMS Refine Project Query Error: ' .
        $exception->getMessage()
    );
    $projects = [];
    $error = 'Refine အချက်အလက်များ ရယူရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။';
}

$csrf = csrfToken();

/*
|--------------------------------------------------------------------------
| Summary Statistics
|--------------------------------------------------------------------------
*/

$totalProjects = count($projects);

$approvedCount = 0;
$correctionCount = 0;
$pendingCount = 0;
$inspectionCount = 0;
$observationCount = 0;

foreach ($projects as $project) {

    $status = $project['review_status'] ?? 'pending';

    if ($status === 'approved') {
        $approvedCount++;
    }

    if ($status === 'needs_correction') {
        $correctionCount++;
    }

    if (in_array(
        $status,
        ['pending', 'under_review'],
        true
    )) {
        $pendingCount++;
    }

    $inspectionCount += (int)$project['inspection_count'];
    $observationCount += (int)$project['observation_count'];
}

?>

<!DOCTYPE html>
<html lang="my">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>အချက်အလက် စစ်ဆေးခြင်း | BCMS</title>

    <link rel="stylesheet"
          href="/assets/css/dashboard.css">

    <link rel="stylesheet"
          href="/assets/css/projects.css">

    <style>

        .refine-content {
            max-width: 1450px;
            margin: 0 auto;
            padding: 28px;
        }

        .refine-heading {
            margin-bottom: 25px;
        }

        .refine-heading h1 {
            margin: 0 0 8px;
            color: #173a63;
            font-size: 24px;
        }

        .refine-heading p {
            margin: 0;
            color: #64748b;
            font-size: 13px;
            line-height: 1.8;
        }

        .refine-summary {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            border: 1px solid #dbe3ec;
            border-radius: 8px;
            padding: 18px;
        }

        .summary-card span {
            display: block;
            color: #64748b;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .summary-card strong {
            font-size: 24px;
            color: #173a63;
        }

        .refine-table-wrap {
            width: 100%;
            max-width: 100%;
            overflow: hidden;
            background: white;
            border-radius: 8px;
            padding: 0;
            border: 1px solid #dbe3ec;
        }

        .refine-table {
            width: 100%;
            display: block;
            border-collapse: separate;
            table-layout: auto;
        }

        .refine-table thead {
            display: block;
        }

        .refine-table thead tr {
            display: grid;
            grid-template-columns:
                minmax(0, 1.1fr)
                minmax(0, 1fr)
                minmax(0, .75fr)
                minmax(0, .9fr)
                minmax(0, 2fr);
        }

        .refine-table tbody {
            display: block;
        }

        .refine-table tbody tr {
            display: grid;
            grid-template-columns:
                minmax(0, 1.1fr)
                minmax(0, 1fr)
                minmax(0, .75fr)
                minmax(0, .9fr)
                minmax(0, 2fr);
            align-items: stretch;
            border-bottom: 1px solid #e7edf4;
        }

        .refine-table th,
        .refine-table td {
            padding: 14px;
            border-bottom: 1px solid #e7edf4;
            text-align: left;
            vertical-align: top;
            overflow-wrap: anywhere;
            min-width: 0;
        }

        .refine-table th {
            background: #edf3f9;
            color: #173a63;
            font-size: 12px;
        }

        .refine-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .refine-table tbody tr:hover td {
            background: #f8fafc;
        }

        .refine-form select,
        .refine-form textarea {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            padding: 10px;
            margin: 6px 0 12px;
            border: 1px solid #dbe3ec;
            border-radius: 6px;
            box-sizing: border-box;
            font-family: inherit;
            color: #1e293b;
            background: #ffffff;
        }

        .refine-form {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }

        .refine-form textarea {
            min-height: 80px;
            resize: vertical;
        }

        .refine-form button {
            background: #173a63;
            color: white;
            border: 1px solid #173a63;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
            width: auto;
            max-width: 100%;
            display: block;
            margin: 0;
        }

        .refine-actions {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 14px;
            width: 100%;
            max-width: 100%;
        }

        .refine-detail-button {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 14px;
            border: 1px solid #cbd7e5;
            border-radius: 6px;
            background: #edf3f9;
            color: #173a63;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .refine-detail-button:hover {
            background: #173a63;
            border-color: #173a63;
            color: #ffffff;
        }

        .refine-form button:hover {
            background: #2b5687;
        }

        .refine-message {
            padding: 13px 16px;
            margin-bottom: 18px;
            border-radius: 6px;
        }

        .refine-success {
            background: #e8f5e9;
            color: #256029;
        }

        .refine-error {
            background: #ffebee;
            color: #b71c1c;
        }

        .review-status {
            display: inline-block;
            padding: 6px 10px;
            background: #edf3f9;
            color: #173a63;
            border: 1px solid #cbd7e5;
            border-radius: 5px;
            font-size: 12px;
            font-weight: 600;
        }

        .review-status.approved {
            background: #e8f5e9;
            color: #256029;
        }

        .review-status.rejected {
            background: #ffebee;
            color: #b71c1c;
        }

        .review-status.needs_correction {
            background: #fff3e0;
            color: #a65b00;
        }

        .review-status.under_review {
            background: #e3f2fd;
            color: #1565c0;
        }

        .project-metrics {
            font-size: 13px;
            line-height: 2;
        }

        .progress-track {
            width: 110px;
            height: 7px;
            background: #eee;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 6px;
        }

        .progress-fill {
            height: 100%;
            background: #173a63;
        }

        .refine-empty {
            padding: 35px;
            text-align: center;
            color: #777;
        }

        @media(max-width: 900px) {
            .refine-summary {
                grid-template-columns: repeat(2, 1fr);
            }

            .refine-table-wrap {
                border: 1px solid #dbe3ec;
                background: #ffffff;
                padding: 12px;
            }

            .refine-table,
            .refine-table tbody,
            .refine-table tr {
                display: block;
                width: 100%;
            }

            .refine-table thead {
                display: none;
            }

            .refine-table tr {
                margin-bottom: 16px;
                border: 1px solid #dbe3ec;
                border-radius: 8px;
                background: #ffffff;
                overflow: hidden;
            }

            .refine-table td {
                display: block;
                width: 100%;
                border-bottom: 1px solid #e7edf4;
            }

            .refine-table td::before {
                display: block;
                margin-bottom: 8px;
                color: #64748b;
                font-size: 11px;
                font-weight: 700;
            }

            .refine-table td:nth-child(1)::before { content: "Project"; }
            .refine-table td:nth-child(2)::before { content: "စုဆောင်းထားသော Data"; }
            .refine-table td:nth-child(3)::before { content: "Progress"; }
            .refine-table td:nth-child(4)::before { content: "Review Status"; }
            .refine-table td:nth-child(5)::before { content: "စစ်ဆေးမှုနှင့် မှတ်ချက်"; }
        }

        @media(max-width: 600px) {
            .refine-content {
                padding: 15px;
            }

            .refine-summary {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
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
                <div class="page-heading">
                    အချက်အလက် စစ်ဆေးခြင်း
                </div>

                <div class="page-subtitle">
                    Project Data Review and Verification
                </div>
            </div>

        </header>

        <main class="content refine-content">

            <div class="refine-heading">

                <h1>Refine</h1>

                <p>
                    Project အချက်အလက်များ၊ Site Inspection၊
                    Observation နှင့် Construction Progress များကို
                    စစ်ဆေးအတည်ပြုပါ။
                </p>

            </div>

            <?php if (isset($_GET['updated'])): ?>

                <div class="refine-message refine-success">
                    စစ်ဆေးမှုအချက်အလက်ကို အောင်မြင်စွာ သိမ်းဆည်းပြီးပါပြီ။
                </div>

            <?php endif; ?>

            <?php if ($error !== ''): ?>

                <div class="refine-message refine-error">
                    <?= e($error) ?>
                </div>

            <?php endif; ?>

            <div class="refine-summary">

                <div class="summary-card">
                    <span>Refine Project စုစုပေါင်း</span>
                    <strong><?= $totalProjects ?></strong>
                </div>

                <div class="summary-card">
                    <span>အတည်ပြုပြီး</span>
                    <strong><?= $approvedCount ?></strong>
                </div>

                <div class="summary-card">
                    <span>ပြင်ဆင်ရန်လိုအပ်</span>
                    <strong><?= $correctionCount ?></strong>
                </div>

                <div class="summary-card">
                    <span>စစ်ဆေးရန်ကျန်ရှိ</span>
                    <strong><?= $pendingCount ?></strong>
                </div>

            </div>

            <div class="refine-table-wrap">

                <?php if (empty($projects)): ?>

                    <div class="refine-empty">
                        Refine အဆင့်တွင် Project မရှိသေးပါ။
                    </div>

                <?php else: ?>

                    <table class="refine-table">

                        <thead>

                            <tr>
                                <th>Project</th>
                                <th>စုဆောင်းထားသော Data</th>
                                <th>Progress</th>
                                <th>Review Status</th>
                                <th>စစ်ဆေးမှုနှင့် မှတ်ချက်</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($projects as $project): ?>

                            <?php

                            $currentStatus =
                                $project['review_status'] ?? 'pending';

                            $progress = (float)(
                                $project['progress_percentage'] ?? 0
                            );

                            $progress = max(
                                0,
                                min(100, $progress)
                            );

                            ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= e($project['project_code']) ?>
                                    </strong>

                                    <br>

                                    <?= e($project['project_name']) ?>

                                </td>

                                <td>

                                    <div class="project-metrics">

                                        Site Inspections:
                                        <strong>
                                            <?= (int)$project['inspection_count'] ?>
                                        </strong>

                                        <br>

                                        Observations:
                                        <strong>
                                            <?= (int)$project['observation_count'] ?>
                                        </strong>

                                        <br>

                                        Open Observations:
                                        <strong>
                                            <?= (int)$project['open_observations'] ?>
                                        </strong>

                                        <br>

                                        Attachments:
                                        <strong>
                                            <?= (int)$project['attachment_count'] ?>
                                        </strong>

                                    </div>

                                </td>

                                <td>

                                    <strong>
                                        <?= number_format($progress, 2) ?>%
                                    </strong>

                                    <div class="progress-track">

                                        <div
                                            class="progress-fill"
                                            style="width: <?= $progress ?>%"
                                        ></div>

                                    </div>

                                    <?php if (!empty($project['progress_date'])): ?>

                                        <small>
                                            <?= e($project['progress_date']) ?>
                                        </small>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <span class="review-status <?= e($currentStatus) ?>">

                                        <?= e(
                                            $statusLabels[$currentStatus]
                                            ?? $currentStatus
                                        ) ?>

                                    </span>

                                    <?php if (!empty($project['reviewed_at'])): ?>

                                        <br><br>

                                        <small>
                                            <?= e($project['reviewed_at']) ?>
                                        </small>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <form
                                        method="POST"
                                        class="refine-form"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= e($csrf) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="project_id"
                                            value="<?= (int)$project['id'] ?>"
                                        >

                                        <label>
                                            စစ်ဆေးမှုအခြေအနေ
                                        </label>

                                        <select
                                            name="review_status"
                                            required
                                        >

                                            <?php foreach ($statusLabels as $value => $label): ?>

                                                <option
                                                    value="<?= e($value) ?>"
                                                    <?= $currentStatus === $value ? 'selected' : '' ?>
                                                >
                                                    <?= e($label) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <label>
                                            စစ်ဆေးမှုမှတ်ချက်
                                        </label>

                                        <textarea
                                            name="review_notes"
                                            maxlength="10000"
                                            placeholder="စစ်ဆေးတွေ့ရှိချက်နှင့် လိုအပ်သော ပြင်ဆင်ချက်များ..."
                                        ><?= e($project['review_notes'] ?? '') ?></textarea>

                                        <div class="refine-actions">
                                            <button type="submit">
                                                သိမ်းဆည်းမည်
                                            </button>

                                            <a class="refine-detail-button"
                                               href="/projects/show.php?id=<?= (int)$project['id'] ?>">
                                                အသေးစိတ်ကြည့်ရန်
                                            </a>
                                        </div>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                <?php endif; ?>

            </div>

        </main>

    </div>

</div>

</body>
</html>
