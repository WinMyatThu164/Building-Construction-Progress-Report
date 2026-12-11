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

function buildingEditEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function buildingEditText(string $myanmar, string $english): string
{
    global $isMyanmar;

    return $isMyanmar ? $myanmar : $english;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

$building = $id && $id > 0
    ? $buildingController->find((int) $id)
    : null;

$errors = [];
$projects = [];

if ($building !== null) {
    $projects = $projectController->index();
}

$formData = [];

$fields = [
    'project_id',
    'building_name',
    'building_type',
    'length',
    'width',
    'total_height',
    'floor_height',
    'planned_room_count',
    'estimated_budget',
    'organization_type',
    'organization_name',
    'description',
    'building_status',
];

if ($building !== null) {
    foreach ($fields as $field) {
        $formData[$field] = (string) ($building[$field] ?? '');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $building !== null) {
    foreach ($fields as $field) {
        $value = $_POST[$field] ?? '';

        $formData[$field] = is_scalar($value)
            ? trim((string) $value)
            : '';
    }

    try {
        $input = $_POST;

        // Preserve the original building code from the database.
        $input['building_code'] = $building['building_code'];

        $buildingController->update(
            (int) $id,
            $input,
            isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
                ? $_POST['csrf_token']
                : null
        );

        header('Location: /buildings/view.php?id=' . (int) $id . '&updated=1');
        exit;
    } catch (InvalidArgumentException $exception) {
        $errors[] = match ($exception->getMessage()) {
            'invalid_floor_calculation' => __t('invalid_floor_calculation'),
            'invalid_planned_room_count' => __t('invalid_planned_room_count'),
            default => buildingEditText(
                'ဖြည့်သွင်းထားသော အချက်အလက်များကို ပြန်လည်စစ်ဆေးပေးပါ။',
                'Please review the information you entered.'
            ),
        };
    } catch (RuntimeException $exception) {
        $errors[] = $exception->getMessage() === 'floor_has_related_records'
            ? __t('floor_has_related_records')
            : buildingEditText(
                'အဆောက်အဦး ပြင်ဆင်ရာတွင် ပြဿနာရှိနေပါသည်။ ပြန်လည်စစ်ဆေးပါ။',
                'Unable to update the building. Please check your information.'
            );
    } catch (Throwable $exception) {
        error_log('Building update failed: ' . $exception->getMessage());

        $errors[] = buildingEditText(
            'စနစ်ပိုင်းဆိုင်ရာ အမှားတစ်ခု ဖြစ်ပွားနေပါသည်။',
            'A system error occurred. Please try again.'
        );
    }
}

$csrfToken = csrfToken();

$pageTitle = buildingEditText(
    'အဆောက်အဦးအချက်အလက် ပြင်ဆင်ရန်',
    'Edit Building'
);
?>
<!DOCTYPE html>
<html lang="<?= $isMyanmar ? 'my' : 'en' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= buildingEditEscape($pageTitle) ?> | BCMS</title>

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
                <h1><?= buildingEditEscape($pageTitle) ?></h1>
                <p class="page-subtitle">
                    <?= buildingEditText(
                        'ရှိပြီးသား အဆောက်အဦးအချက်အလက်များကို ပြင်ဆင်နိုင်ပါသည်။',
                        'Update the existing building information.'
                    ) ?>
                </p>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name">
                        <?= buildingEditEscape($_SESSION['admin_name'] ?? 'Admin') ?>
                    </div>
                    <div class="admin-role">
                        <?= buildingEditText('အုပ်ချုပ်သူ', 'Administrator') ?>
                    </div>
                </div>
            </div>
        </header>

        <main class="content project-create-content">

            <div class="project-breadcrumb">
                <a href="/buildings/index.php">
                    <?= buildingEditText('အဆောက်အဦးများ', 'Buildings') ?>
                </a>
                <span>/</span>
                <span>
                    <?= buildingEditEscape($pageTitle) ?>
                </span>
            </div>

            <?php if ($building === null): ?>

                <section class="project-form-panel">
                    <div class="form-alert error-alert" role="alert">
                        <p>
                            <?= buildingEditText(
                                'တောင်းဆိုထားသော အဆောက်အဦးကို ရှာမတွေ့ပါ။',
                                'The requested building could not be found.'
                            ) ?>
                        </p>
                    </div>

                    <div class="wizard-actions">
                        <a href="/buildings/index.php" class="btn-cancel">
                            <?= buildingEditText(
                                'အဆောက်အဦးစာရင်းသို့ ပြန်သွားရန်',
                                'Back to Buildings'
                            ) ?>
                        </a>
                    </div>
                </section>

            <?php else: ?>

                <section class="project-form-panel">

                    <div class="form-panel-header">
                        <h2>
                            <?= buildingEditText(
                                'အဆောက်အဦးအချက်အလက်',
                                'Building Information'
                            ) ?>
                        </h2>
                        <p>
                            <?= buildingEditText(
                                'အမှတ်အသား (*) ပါသော အချက်အလက်များကို မဖြစ်မနေ ဖြည့်သွင်းပါ။',
                                'Fields marked with (*) are required.'
                            ) ?>
                        </p>
                    </div>

                    <div class="form-group full-width">
                        <label>
                            <?= buildingEditText('အဆောက်အဦးကုဒ်', 'Building Code') ?>
                        </label>
                        <input
                            type="text"
                            value="<?= buildingEditEscape($building['building_code']) ?>"
                            readonly
                        >
                        <small>
                            <?= buildingEditText(
                                'Building Code ကို ပြင်ဆင်၍မရပါ။',
                                'Building Code cannot be changed.'
                            ) ?>
                        </small>
                    </div>

                    <?php if ($errors !== []): ?>
                        <div class="form-alert error-alert" role="alert">
                            <?php foreach ($errors as $error): ?>
                                <p><?= buildingEditEscape($error) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <form
                        id="buildingEditForm"
                        method="POST"
                        action="/buildings/edit.php?id=<?= (int) $id ?>"
                    >
                        <input type="hidden" name="id" value="<?= (int) $id ?>">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= buildingEditEscape($csrfToken) ?>"
                        >

                        <div class="form-grid">

                            <div class="form-group full-width">
                                <label for="project_id">
                                    <?= buildingEditText('သက်ဆိုင်ရာ စီမံကိန်း', 'Related Project') ?>
                                    <span>*</span>
                                </label>

                                <select id="project_id" name="project_id" required>
                                    <option value="">
                                        <?= buildingEditText('စီမံကိန်း ရွေးချယ်ပါ', 'Select a project') ?>
                                    </option>

                                    <?php foreach ($projects as $project): ?>
                                        <option
                                            value="<?= (int) $project['id'] ?>"
                                            <?= $formData['project_id'] === (string) $project['id'] ? 'selected' : '' ?>
                                        >
                                            <?= buildingEditEscape(
                                                $project['project_code'] . ' - ' . $project['project_name']
                                            ) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="building_name">
                                    <?= buildingEditText('လုပ်ငန်းအမည်', 'Building Name') ?>
                                    <span>*</span>
                                </label>
                                <input
                                    type="text"
                                    id="building_name"
                                    name="building_name"
                                    maxlength="200"
                                    value="<?= buildingEditEscape($formData['building_name']) ?>"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="building_type">
                                    <?= buildingEditText('အဆောက်အဦးအမျိုးအစား', 'Building Type') ?>
                                </label>
                                <input
                                    type="text"
                                    id="building_type"
                                    name="building_type"
                                    maxlength="100"
                                    value="<?= buildingEditEscape($formData['building_type']) ?>"
                                >
                            </div>

                            <div class="form-group">
                                <label for="building_status">
                                    <?= buildingEditText('လုပ်ငန်းအခြေအနေ', 'Building Status') ?>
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
                                            value="<?= buildingEditEscape($value) ?>"
                                            <?= $formData['building_status'] === $value ? 'selected' : '' ?>
                                        >
                                            <?= buildingEditEscape($isMyanmar ? $labels[0] : $labels[1]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="length">
                                    <?= buildingEditText('အလျား (ပေ)', 'Length (ft)') ?>
                                </label>
                                <input type="number" id="length" name="length"
                                    min="0" step="0.01"
                                    value="<?= buildingEditEscape($formData['length']) ?>">
                            </div>

                            <div class="form-group">
                                <label for="width">
                                    <?= buildingEditText('အနံ (ပေ)', 'Width (ft)') ?>
                                </label>
                                <input type="number" id="width" name="width"
                                    min="0" step="0.01"
                                    value="<?= buildingEditEscape($formData['width']) ?>">
                            </div>

                            <div class="form-group">
                                <label for="total_height">
                                    <?= buildingEditText('စုစုပေါင်းအမြင့် (ပေ)', 'Total Height (ft)') ?>
                                </label>
                                <input type="number" id="total_height" name="total_height"
                                    min="0.01" step="0.01" required
                                    value="<?= buildingEditEscape($formData['total_height']) ?>">
                            </div>

                            <div class="form-group">
                                <label for="floor_height">
                                    <?= buildingEditText('တစ်ထပ်အမြင့် (ပေ)', 'Floor Height (ft)') ?>
                                </label>
                                <input type="number" id="floor_height" name="floor_height"
                                    min="0.01" step="0.01" required
                                    value="<?= buildingEditEscape($formData['floor_height']) ?>">
                            </div>

                            <div class="form-group">
                                <label for="calculated_floor_count">
                                    <?= buildingEditEscape(__t('calculated_floor_count')) ?>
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
                                    data-prompt="<?= buildingEditEscape(__t('floor_calculation_prompt')) ?>"
                                    data-invalid="<?= buildingEditEscape(__t('invalid_floor_calculation')) ?>"
                                    data-maximum="<?= buildingEditEscape(__t('floor_calculation_maximum')) ?>"
                                    data-valid="<?= buildingEditEscape(__t('floor_count_includes_ground')) ?>"
                                ><?= buildingEditEscape(__t('floor_calculation_prompt')) ?></small>
                            </div>

                            <div class="form-group">
                                <label for="planned_room_count">
                                    <?= buildingEditEscape(__t('planned_room_count')) ?>
                                </label>
                                <input
                                    type="number"
                                    id="planned_room_count"
                                    name="planned_room_count"
                                    min="0"
                                    max="65535"
                                    step="1"
                                    value="<?= buildingEditEscape($formData['planned_room_count']) ?>"
                                >
                                <small><?= buildingEditEscape(__t('planned_room_count_help')) ?></small>
                            </div>

                            <div class="form-group">
                                <label for="estimated_budget">
                                    <?= buildingEditText('ခန့်မှန်းကုန်ကျစရိတ် (MMK)', 'Estimated Budget (MMK)') ?>
                                </label>
                                <input type="number" id="estimated_budget"
                                    name="estimated_budget" min="0" step="0.01"
                                    value="<?= buildingEditEscape($formData['estimated_budget']) ?>">
                            </div>

                            <div class="form-group">
                                <label for="organization_type">
                                    <?= buildingEditText('အဖွဲ့အစည်းအမျိုးအစား', 'Organization Type') ?>
                                    <span>*</span>
                                </label>
                                <select id="organization_type" name="organization_type" required>
                                    <option value="company"
                                        <?= $formData['organization_type'] === 'company' ? 'selected' : '' ?>>
                                        <?= buildingEditText('ကုမ္ပဏီ', 'Company') ?>
                                    </option>
                                    <option value="special_team"
                                        <?= $formData['organization_type'] === 'special_team' ? 'selected' : '' ?>>
                                        <?= buildingEditText('အထူးအဖွဲ့', 'Special Team') ?>
                                    </option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="organization_name">
                                    <?= buildingEditText('ကုမ္ပဏီ / အဖွဲ့အမည်', 'Company / Team Name') ?>
                                    <span>*</span>
                                </label>
                                <input
                                    type="text"
                                    id="organization_name"
                                    name="organization_name"
                                    maxlength="200"
                                    value="<?= buildingEditEscape($formData['organization_name']) ?>"
                                    required
                                >
                            </div>

                            <div class="form-group full-width">
                                <label for="description">
                                    <?= buildingEditText('အသေးစိတ်ဖော်ပြချက်', 'Description') ?>
                                </label>
                                <textarea
                                    id="description"
                                    name="description"
                                    rows="4"
                                ><?= buildingEditEscape($formData['description']) ?></textarea>
                            </div>

                        </div>

                        <p class="form-note">
                            <strong><?= buildingEditText('မှတ်ချက်', 'Note') ?></strong>
                            <span>
                                <?= buildingEditText(
                                    'Building Code ကို မပြောင်းဘဲ အချက်အလက်များကို ပြင်ဆင်နိုင်ပါသည်။ အထပ်အရေအတွက်ကို အမြင့်များမှ အလိုအလျောက် ကိုက်ညှိပါမည်။',
                                    'You can update the building information without changing its Building Code. Floors synchronize automatically with the entered heights.'
                                ) ?>
                            </span>
                        </p>

                        <div class="wizard-actions">

                            <a
                                href="/buildings/view.php?id=<?= (int) $id ?>"
                                class="btn-cancel"
                            >
                                <?= buildingEditText('မပြင်ဆင်တော့ပါ', 'Cancel') ?>
                            </a>

                            <button type="submit" id="updateBuilding" class="btn-submit">
                                <?= buildingEditText('အချက်အလက် ပြင်ဆင်သိမ်းဆည်းရန်', 'Update Building') ?>
                            </button>

                        </div>
                    </form>

                </section>

            <?php endif; ?>

        </main>
    </div>
</div>

</body>
</html>
