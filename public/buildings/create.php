<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/BuildingController.php';
require_once __DIR__ . '/../../app/controllers/ProjectController.php';

AuthMiddleware::check();

$language = $_SESSION['language'] ?? 'my';
$isMyanmar = $language === 'my';

$buildingController = new BuildingController($pdo);
$projectController = new ProjectController($pdo);

$projects = $projectController->index();
$errors = [];

$formData = [
    'project_id' => '',
    'building_name' => '',
    'building_type' => '',
    'length' => '',
    'width' => '',
    'total_height' => '',
    'floor_height' => '',
    'planned_room_count' => '',
    'estimated_budget' => '',
    'organization_type' => 'company',
    'organization_name' => '',
    'description' => '',
    'building_status' => 'planning',
];

function buildingCreateEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function buildingCreateText(string $myanmar, string $english): string
{
    global $isMyanmar;

    return $isMyanmar ? $myanmar : $english;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($formData as $key => $defaultValue) {
        $value = $_POST[$key] ?? $defaultValue;

        $formData[$key] = is_scalar($value)
            ? trim((string) $value)
            : $defaultValue;
    }

    try {
        $buildingId = $buildingController->create(
            $_POST,
            isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
                ? $_POST['csrf_token']
                : null
        );

        header('Location: /buildings/index.php?created=1');
        exit;
    } catch (InvalidArgumentException $exception) {
        $errors[] = match ($exception->getMessage()) {
            'invalid_floor_calculation' => __t('invalid_floor_calculation'),
            'invalid_planned_room_count' => __t('invalid_planned_room_count'),
            default => buildingCreateText(
                'ဖြည့်သွင်းထားသော အချက်အလက်များကို ပြန်လည်စစ်ဆေးပေးပါ။',
                'Please review the information you entered.'
            ),
        };
    } catch (RuntimeException $exception) {
        $errors[] = buildingCreateText(
            'Building သိမ်းဆည်းရာတွင် ပြဿနာရှိနေပါသည်။ ပြန်လည်စစ်ဆေးပေးပါ။',
            'Unable to save the building. Please check your information and try again.'
        );
    } catch (Throwable $exception) {
        error_log('Building creation failed: ' . $exception->getMessage());

        $errors[] = buildingCreateText(
            'စနစ်ပိုင်းဆိုင်ရာ အမှားတစ်ခု ဖြစ်ပွားနေပါသည်။ နောက်တစ်ကြိမ် ကြိုးစားပေးပါ။',
            'A system error occurred. Please try again.'
        );
    }
}

$csrfToken = csrfToken();

$pageTitle = buildingCreateText(
    'အဆောက်အဦးအသစ် ထည့်သွင်းရန်',
    'Create Building'
);
?>
<!DOCTYPE html>
<html lang="<?= $isMyanmar ? 'my' : 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= buildingCreateEscape($pageTitle) ?> | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css?v=20261211-2">
    <link rel="stylesheet" href="/assets/css/building-create.css?v=2">
    <script src="/assets/js/building-floor-count.js?v=1" defer></script>
</head>
<body class="dashboard-page building-create-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div class="page-heading">
                <h1><?= buildingCreateEscape($pageTitle) ?></h1>
                <p class="page-subtitle">
                    <?= buildingCreateText(
                        'ဆောက်လုပ်ရေးအဆောက်အဦး၏ အခြေခံအချက်အလက်များကို ဖြည့်သွင်းပါ။',
                        'Enter the basic information of the construction building.'
                    ) ?>
                </p>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name">
                        <?= buildingCreateEscape($_SESSION['admin_name'] ?? 'Admin') ?>
                    </div>
                    <div class="admin-role">
                        <?= buildingCreateText('အုပ်ချုပ်သူ', 'Administrator') ?>
                    </div>
                </div>
            </div>
        </header>

        <main class="content project-create-content">

            <div class="project-breadcrumb">
                <a href="/buildings/index.php">
                    <?= buildingCreateText('အဆောက်အဦးများ', 'Buildings') ?>
                </a>
                <span>/</span>
                <span>
                    <?= buildingCreateText('အဆောက်အဦးအသစ်', 'New Building') ?>
                </span>
            </div>

            <section class="project-form-panel">

                <div class="form-panel-header">
                    <h2>
                        <?= buildingCreateText('အဆောက်အဦးအချက်အလက်', 'Building Information') ?>
                    </h2>
                    <p>
                        <?= buildingCreateText(
                            'အမှတ်အသား (*) ပါသော အချက်အလက်များကို မဖြစ်မနေ ဖြည့်သွင်းပါ။',
                            'Fields marked with (*) are required.'
                        ) ?>
                    </p>
                </div>

                <?php if ($errors !== []): ?>
                    <div class="form-alert error-alert" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <p><?= buildingCreateEscape($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form
                    id="buildingCreateForm"
                    method="POST"
                    action="/buildings/create.php"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= buildingCreateEscape($csrfToken) ?>"
                    >

                    <div class="form-grid">

                        <div class="form-group full-width">
                            <label for="project_id">
                                <?= buildingCreateText('သက်ဆိုင်ရာ စီမံကိန်း', 'Related Project') ?>
                                <span>*</span>
                            </label>

                            <select id="project_id" name="project_id" required>
                                <option value="">
                                    <?= buildingCreateText('စီမံကိန်း ရွေးချယ်ပါ', 'Select a project') ?>
                                </option>

                                <?php foreach ($projects as $project): ?>
                                    <option
                                        value="<?= (int) $project['id'] ?>"
                                        <?= $formData['project_id'] === (string) $project['id'] ? 'selected' : '' ?>
                                    >
                                        <?= buildingCreateEscape(
                                            $project['project_code'] . ' - ' . $project['project_name']
                                        ) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <?php if ($projects === []): ?>
                                <small>
                                    <?= buildingCreateText(
                                        'စီမံကိန်းမရှိသေးပါ။ Building မထည့်မီ Project အသစ်တစ်ခု ဖန်တီးပါ။',
                                        'No projects found. Please create a project before adding a building.'
                                    ) ?>
                                </small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="building_name">
                                <?= buildingCreateText('လုပ်ငန်းအမည်', 'Building Name') ?>
                                <span>*</span>
                            </label>
                            <input
                                type="text"
                                id="building_name"
                                name="building_name"
                                maxlength="200"
                                value="<?= buildingCreateEscape($formData['building_name']) ?>"
                                placeholder="<?= buildingCreateText('ဥပမာ - လေးထပ်ဆောင်ဆောက်လုပ်ခြင်း', 'e.g. Construction of a Four-Storey Building') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="building_type">
                                <?= buildingCreateText('အဆောက်အဦးအမျိုးအစား', 'Building Type') ?>
                            </label>
                            <input
                                type="text"
                                id="building_type"
                                name="building_type"
                                maxlength="100"
                                value="<?= buildingCreateEscape($formData['building_type']) ?>"
                                placeholder="<?= buildingCreateText('ဥပမာ - ရုံးအဆောက်အဦး', 'e.g. Office Building') ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label for="building_status">
                                <?= buildingCreateText('လုပ်ငန်းအခြေအနေ', 'Building Status') ?>
                                <span>*</span>
                            </label>
                            <select id="building_status" name="building_status" required>
                                <?php
                                $statuses = [
                                    'planning' => ['စီမံကိန်းရေးဆွဲဆဲ', 'Planning'],
                                    'ongoing' => ['ဆောက်လုပ်ဆဲ', 'Ongoing'],
                                    'completed' => ['ပြီးစီး', 'Completed'],
                                    'on_hold' => ['ယာယီရပ်ဆိုင်း', 'On Hold'],
                                    'cancelled' => ['ပယ်ဖျက်', 'Cancelled'],
                                ];
                                ?>
                                <?php foreach ($statuses as $value => $labels): ?>
                                    <option
                                        value="<?= buildingCreateEscape($value) ?>"
                                        <?= $formData['building_status'] === $value ? 'selected' : '' ?>
                                    >
                                        <?= buildingCreateEscape($isMyanmar ? $labels[0] : $labels[1]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="length">
                                <?= buildingCreateText('အလျား (ပေ)', 'Length (ft)') ?>
                            </label>
                            <input
                                type="number"
                                id="length"
                                name="length"
                                min="0"
                                step="0.01"
                                value="<?= buildingCreateEscape($formData['length']) ?>"
                                placeholder="0.00"
                            >
                        </div>

                        <div class="form-group">
                            <label for="width">
                                <?= buildingCreateText('အနံ (ပေ)', 'Width (ft)') ?>
                            </label>
                            <input
                                type="number"
                                id="width"
                                name="width"
                                min="0"
                                step="0.01"
                                value="<?= buildingCreateEscape($formData['width']) ?>"
                                placeholder="0.00"
                            >
                        </div>

                        <div class="form-group">
                            <label for="total_height">
                                <?= buildingCreateText('စုစုပေါင်းအမြင့် (ပေ)', 'Total Height (ft)') ?>
                            </label>
                            <input
                                type="number"
                                id="total_height"
                                name="total_height"
                                min="0.01"
                                step="0.01"
                                required
                                value="<?= buildingCreateEscape($formData['total_height']) ?>"
                                placeholder="0.00"
                            >
                        </div>

                        <div class="form-group">
                            <label for="floor_height">
                                <?= buildingCreateText('တစ်ထပ်အမြင့် (ပေ)', 'Floor Height (ft)') ?>
                            </label>
                            <input
                                type="number"
                                id="floor_height"
                                name="floor_height"
                                min="0.01"
                                step="0.01"
                                required
                                value="<?= buildingCreateEscape($formData['floor_height']) ?>"
                                placeholder="0.00"
                            >
                        </div>

                        <div class="form-group">
                            <label for="calculated_floor_count">
                                <?= buildingCreateEscape(__t('calculated_floor_count')) ?>
                            </label>
                            <input
                                type="number"
                                id="calculated_floor_count"
                                data-max-count="<?= BuildingFloor::MAX_FLOOR_COUNT ?>"
                                readonly
                                aria-describedby="floorCalculationHelp"
                            >
                            <small
                                id="floorCalculationHelp"
                                role="status"
                                data-prompt="<?= buildingCreateEscape(__t('floor_calculation_prompt')) ?>"
                                data-invalid="<?= buildingCreateEscape(__t('invalid_floor_calculation')) ?>"
                                data-maximum="<?= buildingCreateEscape(__t('floor_calculation_maximum')) ?>"
                                data-valid="<?= buildingCreateEscape(__t('floor_count_includes_ground')) ?>"
                            ><?= buildingCreateEscape(__t('floor_calculation_prompt')) ?></small>
                        </div>

                        <div class="form-group">
                            <label for="planned_room_count">
                                <?= buildingCreateEscape(__t('planned_room_count')) ?>
                            </label>
                            <input
                                type="number"
                                id="planned_room_count"
                                name="planned_room_count"
                                min="0"
                                max="65535"
                                step="1"
                                value="<?= buildingCreateEscape($formData['planned_room_count']) ?>"
                            >
                            <small><?= buildingCreateEscape(__t('planned_room_count_help')) ?></small>
                        </div>

                        <div class="form-group">
                            <label for="estimated_budget">
                                <?= buildingCreateText('ခန့်မှန်းကုန်ကျစရိတ် (MMK)', 'Estimated Budget (MMK)') ?>
                            </label>
                            <input
                                type="number"
                                id="estimated_budget"
                                name="estimated_budget"
                                min="0"
                                step="0.01"
                                value="<?= buildingCreateEscape($formData['estimated_budget']) ?>"
                                placeholder="0.00"
                            >
                        </div>

                        <div class="form-group">
                            <label for="organization_type">
                                <?= buildingCreateText('အဖွဲ့အစည်းအမျိုးအစား', 'Organization Type') ?>
                                <span>*</span>
                            </label>
                            <select id="organization_type" name="organization_type" required>
                                <option
                                    value="company"
                                    <?= $formData['organization_type'] === 'company' ? 'selected' : '' ?>
                                >
                                    <?= buildingCreateText('ကုမ္ပဏီ', 'Company') ?>
                                </option>
                                <option
                                    value="special_team"
                                    <?= $formData['organization_type'] === 'special_team' ? 'selected' : '' ?>
                                >
                                    <?= buildingCreateText('အထူးအဖွဲ့', 'Special Team') ?>
                                </option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="organization_name">
                                <?= buildingCreateText('ကုမ္ပဏီ / အဖွဲ့အမည်', 'Company / Team Name') ?>
                                <span>*</span>
                            </label>
                            <input
                                type="text"
                                id="organization_name"
                                name="organization_name"
                                maxlength="200"
                                value="<?= buildingCreateEscape($formData['organization_name']) ?>"
                                placeholder="<?= buildingCreateText('ကုမ္ပဏီ သို့မဟုတ် အဖွဲ့အမည် ဖြည့်ပါ', 'Enter company or team name') ?>"
                                required
                            >
                        </div>

                        <div class="form-group full-width">
                            <label for="description">
                                <?= buildingCreateText('အသေးစိတ်ဖော်ပြချက်', 'Description') ?>
                            </label>
                            <textarea
                                id="description"
                                name="description"
                                rows="4"
                                placeholder="<?= buildingCreateText('အဆောက်အဦးနှင့် ပတ်သက်သော အချက်အလက်များ ဖြည့်သွင်းပါ', 'Enter additional building details') ?>"
                            ><?= buildingCreateEscape($formData['description']) ?></textarea>
                        </div>

                    </div>

                    <p class="form-note">
                        <strong><?= buildingCreateText('မှတ်ချက်', 'Note') ?></strong>
                        <span>
                            <?= buildingCreateText(
                                'အလျား၊ အနံနှင့် ကုန်ကျစရိတ်ကို ရရှိနိုင်သည့် အချက်အလက်အတိုင်း ဖြည့်နိုင်ပြီး အထပ်တွက်ချက်ရန် စုစုပေါင်းအမြင့်နှင့် တစ်ထပ်အမြင့်ကို မဖြစ်မနေ ဖြည့်ပါ။',
                                'Length, width and budget are optional; total height and floor height are required to calculate floors.'
                            ) ?>
                        </span>
                    </p>

                    <div class="wizard-actions">

                        <a href="/buildings/index.php" class="btn-cancel">
                            <?= buildingCreateText('ပယ်ဖျက်ရန်', 'Cancel') ?>
                        </a>

                        <button
                            type="submit"
                            id="submitBuilding"
                            class="btn-submit"
                            <?= $projects === [] ? 'disabled' : '' ?>
                        >
                            <?= buildingCreateText('အဆောက်အဦး သိမ်းဆည်းရန်', 'Save Building') ?>
                        </button>

                    </div>
                </form>

            </section>

        </main>
    </div>
</div>

</body>
</html>
