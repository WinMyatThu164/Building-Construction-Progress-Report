<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/models/Project.php';
require_once __DIR__ . '/../../app/controllers/ProjectController.php';

AuthMiddleware::check();

$controller = new ProjectController($pdo);

function editEscape(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$projectId || $projectId < 1) {
    header('Location: /projects/index.php');
    exit;
}

$project = $controller->find((int)$projectId);

if (!$project) {
    header('Location: /projects/index.php?notfound=1');
    exit;
}

if (empty($_SESSION['project_edit_csrf'])) {
    $_SESSION['project_edit_csrf'] = bin2hex(random_bytes(32));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['project_edit_csrf'], $token)
    ) {
        $errors[] = 'လုံခြုံရေးအတည်ပြုချက် မမှန်ကန်ပါ။';
    } else {

        try {

            $controller->update(
                (int)$projectId,
                $_POST
            );

            header(
                'Location: /projects/show.php?id=' .
                $projectId .
                '&updated=1'
            );
            exit;

        } catch (InvalidArgumentException $e) {

            $errors[] = $e->getMessage();

        } catch (Throwable $e) {

            error_log('Project Update Error: ' . $e->getMessage());

            $errors[] = 'လုပ်ငန်းပြင်ဆင်ရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။';
        }
    }

    // Preserve submitted values when validation fails.
    foreach ($_POST as $key => $value) {
        if ($key !== 'csrf_token' && !is_array($value)) {
            $project[$key] = $value;
        }
    }

    $project['returned_to_department'] =
        isset($_POST['returned_to_department']) ? 1 : 0;
}

$adminName = editEscape($_SESSION['admin_name'] ?? 'Admin');

$fields = [
    'project_code',
    'project_name',
    'work_category',
    'construction_type',
    'engineering_type',
    'building_count',
    'floors',
    'area_size',
    'area_unit',
    'building_style',
    'ministry_org',
    'executing_body',
    'fiscal_year',
    'completion_percentage',
    'location',
    'state_region',
    'district',
    'township',
    'town',
    'village',
    'longitude',
    'latitude',
    'remarks',
    'project_status',
    'foundation_type',
    'project_width',
    'project_length',
    'project_height',
    'floor_height',
    'room_layout',
    'awarding_ministry',
    'awarding_department',
    'start_date',
    'end_date',
    'approval_order',
    'estimated_cost_millions',
    'work_value',
    'budget_type',
    'fund_type',
    'tender_system',
    'compliance_checked',
    'proposed_fund',
    'approved_amount_millions',
    'funding_organization',
    'fund_title',
    'returned_to_department',
    'developer_type',
    'developer_name',
    'pic_name',
    'pic_position',
    'pic_address',
    'pic_phone',
    'pic_email'
];

foreach ($fields as $field) {
    if (!array_key_exists($field, $project)) {
        $project[$field] = '';
    }
}

?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>လုပ်ငန်းပြင်ဆင်ရန် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">

    <style>
        .edit-content {
            max-width: 1250px;
            padding: 28px;
            margin: auto;
        }

        .edit-panel {
            background: white;
            border: 1px solid #e5e8ed;
            border-radius: 12px;
            overflow: hidden;
        }

        .edit-heading {
            padding: 25px 30px;
            border-bottom: 1px solid #e5e8ed;
        }

        .edit-section {
            padding: 25px 30px;
            border-bottom: 1px solid #eee;
        }

        .edit-section h3 {
            color: #92713a;
            margin-top: 0;
            margin-bottom: 22px;
        }

        .edit-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .edit-field {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .edit-field.full {
            grid-column: 1 / -1;
        }

        .edit-field label {
            font-size: 13px;
            font-weight: 600;
        }

        .edit-field input,
        .edit-field select,
        .edit-field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #e5e8ed;
            border-radius: 7px;
            font-family: inherit;
        }

        .edit-field textarea {
            min-height: 90px;
        }

        .edit-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            padding: 25px 30px;
        }

        .edit-actions a,
        .edit-actions button {
            padding: 12px 20px;
            border-radius: 7px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 13px;
        }

        .save-button {
            background: #b89550;
            color: white;
        }

        .cancel-button {
            background: #edf0f3;
            color: #333;
        }

        @media(max-width: 650px) {
            .edit-grid {
                grid-template-columns: 1fr;
            }

            .edit-content {
                padding: 14px;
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
                <div class="page-heading">လုပ်ငန်းပြင်ဆင်ရန်</div>
                <div class="page-subtitle">Edit Project Information</div>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role">Administrator Account</div>
                </div>
            </div>
        </header>

        <main class="content edit-content">

            <div class="project-breadcrumb">
                <a href="/dashboard.php">Dashboard</a>
                <span>/</span>
                <a href="/projects/index.php">လုပ်ငန်းများ</a>
                <span>/</span>
                <strong>ပြင်ဆင်ရန်</strong>
            </div>

            <?php foreach ($errors as $error): ?>
                <div class="form-alert error-alert">
                    <?= editEscape($error) ?>
                </div>
            <?php endforeach; ?>

            <form method="POST" class="edit-panel">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= editEscape($_SESSION['project_edit_csrf']) ?>"
                >

                <div class="edit-heading">
                    <h2>လုပ်ငန်းအချက်အလက် ပြင်ဆင်ခြင်း</h2>
                    <p>
                        လုပ်ငန်းကုဒ်:
                        <strong><?= editEscape($project['project_code']) ?></strong>
                    </p>
                </div>

                <section class="edit-section">

                    <h3>၁။ လုပ်ငန်းအခြေခံအချက်အလက်များ</h3>

                    <div class="edit-grid">

                        <div class="edit-field">
                            <label>လုပ်ငန်းအမည်</label>
                            <input name="project_name" required
                                value="<?= editEscape($project['project_name']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>လုပ်ငန်းအမျိုးအစား</label>
                            <input name="work_category" required
                                value="<?= editEscape($project['work_category']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အဆောက်အဦအမျိုးအစား</label>
                            <input name="construction_type" required
                                value="<?= editEscape($project['construction_type']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အင်ဂျင်နီယာအမျိုးအစား</label>
                            <input name="engineering_type"
                                value="<?= editEscape($project['engineering_type']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အဆောက်အဦအရေအတွက်</label>
                            <input type="number" min="1" name="building_count" required
                                value="<?= editEscape($project['building_count']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အထပ်အရေအတွက်</label>
                            <input type="number" min="0" name="floors"
                                value="<?= editEscape($project['floors']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ဧရိယာအကျယ်အဝန်း</label>
                            <input type="number" min="0" step="0.01" name="area_size"
                                value="<?= editEscape($project['area_size']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ဧရိယာယူနစ်</label>
                            <input name="area_unit"
                                value="<?= editEscape($project['area_unit']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အဆောက်အဦပုံစံ</label>
                            <input name="building_style"
                                value="<?= editEscape($project['building_style']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ဝန်ကြီးဌာန / အဖွဲ့အစည်း</label>
                            <input name="ministry_org" required
                                value="<?= editEscape($project['ministry_org']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အကောင်အထည်ဖော်သည့်အဖွဲ့</label>
                            <input name="executing_body"
                                value="<?= editEscape($project['executing_body']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ဘဏ္ဍာနှစ်</label>
                            <input name="fiscal_year" required
                                value="<?= editEscape($project['fiscal_year']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>လုပ်ငန်းအခြေအနေ</label>
                            <select name="project_status" required>
                                <?php
                                $statuses = [
                                    'planned' => 'စီစဉ်ဆဲ',
                                    'ongoing' => 'ဆောင်ရွက်ဆဲ',
                                    'completed' => 'ပြီးစီး',
                                    'on_hold' => 'ယာယီရပ်ဆိုင်း',
                                    'cancelled' => 'ပယ်ဖျက်'
                                ];
                                ?>
                                <?php foreach ($statuses as $value => $label): ?>
                                    <option value="<?= $value ?>"
                                        <?= $project['project_status'] === $value ? 'selected' : '' ?>>
                                        <?= $label ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="edit-field">
                            <label>ပြီးစီးမှု ရာခိုင်နှုန်း</label>
                            <input type="number" min="0" max="100" step="0.01"
                                name="completion_percentage" required
                                value="<?= editEscape($project['completion_percentage']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အုပ်မြစ်အမျိုးအစား</label>
                            <input name="foundation_type"
                                value="<?= editEscape($project['foundation_type']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အနံ</label>
                            <input type="number" min="0" step="0.01"
                                name="project_width"
                                value="<?= editEscape($project['project_width']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အလျား</label>
                            <input type="number" min="0" step="0.01"
                                name="project_length"
                                value="<?= editEscape($project['project_length']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အမြင့်</label>
                            <input type="number" min="0" step="0.01"
                                name="project_height"
                                value="<?= editEscape($project['project_height']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အထပ်အမြင့်</label>
                            <input type="number" min="0" step="0.01"
                                name="floor_height"
                                value="<?= editEscape($project['floor_height']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>အခန်းဖွဲ့စည်းပုံ</label>
                            <input name="room_layout"
                                value="<?= editEscape($project['room_layout']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>လုပ်ငန်းအပ်နှံသည့်ဝန်ကြီးဌာန</label>
                            <select name="awarding_ministry">
                                <option value="">ရွေးချယ်ပါ</option>
                                <?php foreach ([
                                    'ဆောက်လုပ်ရေးဝန်ကြီးဌာန',
                                    'ပညာရေးဝန်ကြီးဌာန',
                                    'ကျန်းမာရေးဝန်ကြီးဌာန',
                                    'လျှပ်စစ်စွမ်းအားဝန်ကြီးဌာန',
                                    'အခြား'
                                ] as $option): ?>
                                    <option value="<?= editEscape($option) ?>"
                                        <?= $project['awarding_ministry'] === $option ? 'selected' : '' ?>>
                                        <?= editEscape($option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="edit-field">
                            <label>လုပ်ငန်းအပ်နှံသည့်ဦးစီးဌာန</label>
                            <input name="awarding_department"
                                value="<?= editEscape($project['awarding_department']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>လုပ်ငန်းစတင်သည့်နေ့</label>
                            <input type="date" name="start_date"
                                value="<?= editEscape($project['start_date']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>လုပ်ငန်းပြီးဆုံးသည့်နေ့</label>
                            <input type="date" name="end_date"
                                value="<?= editEscape($project['end_date']) ?>">
                        </div>

                    </div>

                </section>

                <section class="edit-section">

                    <h3>၂။ တည်နေရာနှင့် မှတ်ချက်</h3>

                    <div class="edit-grid">

                        <div class="edit-field full">
                            <label>လုပ်ငန်းတည်နေရာ</label>
                            <textarea name="location" required><?= editEscape($project['location']) ?></textarea>
                        </div>

                        <div class="edit-field">
                            <label>ပြည်နယ်/တိုင်း</label>
                            <select name="state_region">
                                <option value="">ရွေးချယ်ပါ</option>
                                <?php foreach ([
                                    'ကချင်ပြည်နယ်',
                                    'ကယားပြည်နယ်',
                                    'ကရင်ပြည်နယ်',
                                    'ချင်းပြည်နယ်',
                                    'မွန်ပြည်နယ်',
                                    'ရခိုင်ပြည်နယ်',
                                    'ရှမ်းပြည်နယ်',
                                    'စစ်ကိုင်းတိုင်းဒေသကြီး',
                                    'တနင်္သာရီတိုင်းဒေသကြီး',
                                    'ပဲခူးတိုင်းဒေသကြီး',
                                    'မကွေးတိုင်းဒေသကြီး',
                                    'မန္တလေးတိုင်းဒေသကြီး',
                                    'ရန်ကုန်တိုင်းဒေသကြီး',
                                    'ဧရာဝတီတိုင်းဒေသကြီး',
                                    'နေပြည်တော်ပြည်ထောင်စုနယ်မြေ'
                                ] as $option): ?>
                                    <option value="<?= editEscape($option) ?>"
                                        <?= $project['state_region'] === $option ? 'selected' : '' ?>>
                                        <?= editEscape($option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="edit-field">
                            <label>ခရိုင်</label>
                            <input name="district"
                                value="<?= editEscape($project['district']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>မြို့နယ်</label>
                            <input name="township"
                                value="<?= editEscape($project['township']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>မြို့</label>
                            <input name="town"
                                value="<?= editEscape($project['town']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ကျေးရွာ</label>
                            <input name="village"
                                value="<?= editEscape($project['village']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>Longitude</label>
                            <input type="number" step="any" name="longitude"
                                value="<?= editEscape($project['longitude']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>Latitude</label>
                            <input type="number" step="any" name="latitude"
                                value="<?= editEscape($project['latitude']) ?>">
                        </div>

                        <div class="edit-field full">
                            <label>မှတ်ချက်</label>
                            <textarea name="remarks"><?= editEscape($project['remarks']) ?></textarea>
                        </div>

                    </div>

                </section>

                <section class="edit-section">

                    <h3>၃။ ဘဏ္ဍာငွေအချက်အလက်များ</h3>

                    <div class="edit-grid">

                        <div class="edit-field">
                            <label>ခွင့်ပြုမိန့်</label>
                            <input name="approval_order"
                                value="<?= editEscape($project['approval_order']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ခန့်မှန်းကုန်ကျစရိတ် (သန်း)</label>
                            <input type="number" min="0" step="0.01"
                                name="estimated_cost_millions"
                                value="<?= editEscape($project['estimated_cost_millions']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>လုပ်ငန်းတန်ဖိုး</label>
                            <input type="number" min="0" step="0.01"
                                name="work_value"
                                value="<?= editEscape($project['work_value']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ဘဏ္ဍာငွေအမျိုးအစား</label>
                            <input name="budget_type" required
                                value="<?= editEscape($project['budget_type']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ရန်ပုံငွေအမျိုးအစား</label>
                            <input name="fund_type" required
                                value="<?= editEscape($project['fund_type']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>တင်ဒါစနစ်</label>
                            <input name="tender_system" required
                                value="<?= editEscape($project['tender_system']) ?>">
                        </div>

                        <div class="edit-field full">
                            <label>
                                <input type="checkbox" name="compliance_checked"
                                    value="1"
                                    <?= (int)$project['compliance_checked'] === 1 ? 'checked' : '' ?>>
                                လုပ်ထုံးလုပ်နည်းနှင့် ကိုက်ညီမှု စစ်ဆေးပြီး
                            </label>
                        </div>

                        <div class="edit-field">
                            <label>အဆိုပြုရန်ပုံငွေ</label>
                            <input type="number" min="0" step="0.01"
                                name="proposed_fund"
                                value="<?= editEscape($project['proposed_fund']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ခွင့်ပြုငွေ (ကျပ်သန်း)</label>
                            <input type="number" min="0" step="0.01"
                                name="approved_amount_millions"
                                value="<?= editEscape($project['approved_amount_millions']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ဘဏ္ဍာငွေရယူသည့်အဖွဲ့အစည်း</label>
                            <input name="funding_organization"
                                value="<?= editEscape($project['funding_organization']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ရန်ပုံငွေခေါင်းစဉ်</label>
                            <select name="fund_title">
                                <option value="">ရွေးချယ်ပါ</option>
                                <?php foreach ([
                                    'နိုင်ငံတော်ဘတ်ဂျက်',
                                    'ပြည်ထောင်စုရန်ပုံငွေ',
                                    'တိုင်းဒေသကြီးရန်ပုံငွေ',
                                    'အခြား'
                                ] as $option): ?>
                                    <option value="<?= editEscape($option) ?>"
                                        <?= $project['fund_title'] === $option ? 'selected' : '' ?>>
                                        <?= editEscape($option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="edit-field full">
                            <label>
                                <input type="checkbox" name="returned_to_department"
                                    value="1"
                                    <?= (int)$project['returned_to_department'] === 1 ? 'checked' : '' ?>>
                                သက်ဆိုင်ရာသို့လုပ်ငန်းပြန်အပ်သည်
                            </label>
                        </div>

                    </div>

                </section>

                <section class="edit-section">

                    <h3>၄။ ဆောင်ရွက်သည့်အဖွဲ့အချက်အလက်များ</h3>

                    <div class="edit-grid">

                        <div class="edit-field">
                            <label>ဆောင်ရွက်မှုပုံစံ</label>
                            <input name="developer_type" required
                                value="<?= editEscape($project['developer_type']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ဆောင်ရွက်သည့်အဖွဲ့အမည်</label>
                            <input name="developer_name" required
                                value="<?= editEscape($project['developer_name']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>တာဝန်ခံအမည်</label>
                            <input name="pic_name"
                                value="<?= editEscape($project['pic_name']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>ရာထူး</label>
                            <input name="pic_position"
                                value="<?= editEscape($project['pic_position']) ?>">
                        </div>

                        <div class="edit-field full">
                            <label>လိပ်စာ</label>
                            <textarea name="pic_address"><?= editEscape($project['pic_address']) ?></textarea>
                        </div>

                        <div class="edit-field">
                            <label>ဖုန်းနံပါတ်</label>
                            <input name="pic_phone"
                                value="<?= editEscape($project['pic_phone']) ?>">
                        </div>

                        <div class="edit-field">
                            <label>တာဝန်ခံအီးမေး</label>
                            <input type="email" name="pic_email"
                                value="<?= editEscape($project['pic_email']) ?>">
                        </div>

                    </div>

                </section>

                <div class="edit-actions">

                    <a href="/projects/show.php?id=<?= (int)$projectId ?>"
                        class="cancel-button">
                        မလုပ်တော့ပါ
                    </a>

                    <button type="submit" class="save-button">
                        ပြင်ဆင်ချက်များ သိမ်းဆည်းရန်
                    </button>

                </div>

            </form>

        </main>

    </div>

</div>

</body>
</html>
