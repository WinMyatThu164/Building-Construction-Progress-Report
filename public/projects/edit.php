<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ProjectController.php';

AuthMiddleware::check();

$projectController = new ProjectController($pdo);

$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$projectId || $projectId <= 0) {
    header('Location: /projects/index.php');
    exit;
}

$project = $projectController->find($projectId);

if ($project === null) {
    header('Location: /projects/index.php');
    exit;
}

function projectEditEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$adminName = projectEditEscape(
    $_SESSION['admin_name'] ?? 'Admin'
);

$errors = [];

$editableFields = [
    'project_name',
    'fiscal_year',
    'department_name',
    'state_region',
    'township',
    'latitude',
    'longitude',
    'project_status'
];

$formData = [];

foreach ($editableFields as $field) {
    $formData[$field] = (string) ($project[$field] ?? '');
}

$statesRegions = [
    'Ayeyarwady Region' => 'ဧရာဝတီတိုင်းဒေသကြီး',
    'Bago Region' => 'ပဲခူးတိုင်းဒေသကြီး',
    'Chin State' => 'ချင်းပြည်နယ်',
    'Kachin State' => 'ကချင်ပြည်နယ်',
    'Kayah State' => 'ကယားပြည်နယ်',
    'Kayin State' => 'ကရင်ပြည်နယ်',
    'Magway Region' => 'မကွေးတိုင်းဒေသကြီး',
    'Mandalay Region' => 'မန္တလေးတိုင်းဒေသကြီး',
    'Mon State' => 'မွန်ပြည်နယ်',
    'Naypyidaw Union Territory' => 'နေပြည်တော်',
    'Rakhine State' => 'ရခိုင်ပြည်နယ်',
    'Sagaing Region' => 'စစ်ကိုင်းတိုင်းဒေသကြီး',
    'Shan State' => 'ရှမ်းပြည်နယ်',
    'Tanintharyi Region' => 'တနင်္သာရီတိုင်းဒေသကြီး',
    'Yangon Region' => 'ရန်ကုန်တိုင်းဒေသကြီး'
];

$currentYear = (int) date('Y');
$fiscalYears = [];

for ($year = $currentYear - 2; $year <= $currentYear + 4; $year++) {
    $fiscalYears[] = sprintf('%d-%d', $year, $year + 1);
}

if (
    $formData['fiscal_year'] !== '' &&
    !in_array($formData['fiscal_year'], $fiscalYears, true)
) {
    $fiscalYears[] = $formData['fiscal_year'];
}

sort($fiscalYears);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($editableFields as $field) {
        $value = $_POST[$field] ?? '';

        $formData[$field] = is_scalar($value)
            ? trim((string) $value)
            : '';
    }

    try {
        $updateData = $project;

        foreach ($editableFields as $field) {
            $updateData[$field] = $formData[$field];
        }

        $csrfValue = isset($_POST['csrf_token'])
            && is_string($_POST['csrf_token'])
                ? $_POST['csrf_token']
                : null;

        $projectController->update(
            (int) $projectId,
            $updateData,
            $csrfValue
        );

        header(
            'Location: /projects/show.php?id=' . $projectId . '&updated=1'
        );
        exit;

    } catch (InvalidArgumentException $exception) {
        $errors[] = 'ဖြည့်သွင်းထားသော အချက်အလက်များကို ပြန်လည်စစ်ဆေးပေးပါ။';

    } catch (RuntimeException $exception) {
        $errors[] = 'စီမံကိန်းအချက်အလက် ပြင်ဆင်ရာတွင် ပြဿနာရှိနေပါသည်။ ပြန်လည်စစ်ဆေးပေးပါ။';

    } catch (Throwable $exception) {
        error_log('Project update failed: ' . $exception->getMessage());
        $errors[] = 'စနစ်ပိုင်းဆိုင်ရာ အမှားတစ်ခု ဖြစ်ပွားနေပါသည်။ နောက်တစ်ကြိမ် ကြိုးစားပေးပါ။';
    }
}

$csrfToken = csrfToken();
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>စီမံကိန်းအချက်အလက် ပြင်ဆင်ရန် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">
</head>
<body class="dashboard-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div class="page-heading">
                <h1>စီမံကိန်းအချက်အလက် ပြင်ဆင်ရန်</h1>
                <p class="page-subtitle">
                    ရှိပြီးသား စီမံကိန်းအချက်အလက်များကို ပြင်ဆင်ပါ။
                </p>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role">အုပ်ချုပ်သူ</div>
                </div>
            </div>
        </header>

        <main class="content project-create-content">

            <div class="project-breadcrumb">
                <a href="/projects/index.php">စီမံကိန်းများ</a>
                <span>/</span>
                <a href="/projects/show.php?id=<?= (int) $projectId ?>">
                    စီမံကိန်းအသေးစိတ်
                </a>
                <span>/</span>
                <span>ပြင်ဆင်ရန်</span>
            </div>

            <section class="project-form-panel">

                <div class="form-panel-header">
                    <h2>စီမံကိန်းအချက်အလက်</h2>
                    <p>ပြင်ဆင်လိုသော အချက်အလက်များကို ဖြည့်သွင်းပါ။</p>
                </div>

                <?php if ($errors !== []): ?>
                    <div class="form-alert error-alert" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <p><?= projectEditEscape($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form
                    id="projectEditForm"
                    method="POST"
                    action="/projects/edit.php?id=<?= (int) $projectId ?>"
                >
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= projectEditEscape($csrfToken) ?>"
                    >

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label>စီမံကိန်း Code</label>
                        <input
                            type="text"
                            value="<?= projectEditEscape($project['project_code'] ?? '') ?>"
                            readonly
                            style="background: #f1f5f9; color: #64748b; cursor: not-allowed;"
                        >
                        <small>စီမံကိန်း Code ကို အလိုအလျောက် သတ်မှတ်ထားပြီး ပြောင်းလဲ၍မရပါ။</small>
                    </div>

                    <div class="form-grid">

                        <div class="form-group">
                            <label for="project_status">
                                <?= $language === 'en' ? 'Project Status' : 'စီမံကိန်းအခြေအနေ' ?> <span>*</span>
                            </label>
                            <select id="project_status" name="project_status" required>
                                <option value="planning" <?= $formData['project_status'] === 'planning' ? 'selected' : '' ?>>Planned</option>
                                <option value="ongoing" <?= $formData['project_status'] === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
                                <option value="completed" <?= $formData['project_status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="on_hold" <?= $formData['project_status'] === 'on_hold' ? 'selected' : '' ?>>On Hold</option>
                                <option value="cancelled" <?= $formData['project_status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="project_name">
                                စီမံကိန်းခေါင်းစဉ် <span>*</span>
                            </label>
                            <input
                                type="text"
                                id="project_name"
                                name="project_name"
                                maxlength="200"
                                value="<?= projectEditEscape($formData['project_name']) ?>"
                                placeholder="စီမံကိန်းခေါင်းစဉ် ဖြည့်သွင်းပါ"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="state_region">
                                တိုင်းဒေသကြီး / ပြည်နယ် <span>*</span>
                            </label>
                            <select
                                id="state_region"
                                name="state_region"
                                required
                            >
                                <option value="">တိုင်းဒေသကြီး / ပြည်နယ် ရွေးချယ်ပါ</option>

                                <?php foreach ($statesRegions as $value => $label): ?>
                                    <option
                                        value="<?= projectEditEscape($value) ?>"
                                        <?= $formData['state_region'] === $value ? 'selected' : '' ?>
                                    >
                                        <?= projectEditEscape($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="township">
                                မြို့နယ် <span>*</span>
                            </label>
                            <input
                                type="text"
                                id="township"
                                name="township"
                                maxlength="100"
                                value="<?= projectEditEscape($formData['township']) ?>"
                                placeholder="မြို့နယ်အမည် ဖြည့်သွင်းပါ"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="fiscal_year">
                                စီမံကိန်းစတင်သည့် ဘဏ္ဍာနှစ် <span>*</span>
                            </label>
                            <select
                                id="fiscal_year"
                                name="fiscal_year"
                                required
                            >
                                <option value="">ဘဏ္ဍာနှစ် ရွေးချယ်ပါ</option>

                                <?php foreach ($fiscalYears as $year): ?>
                                    <option
                                        value="<?= projectEditEscape($year) ?>"
                                        <?= $formData['fiscal_year'] === $year ? 'selected' : '' ?>
                                    >
                                        <?= projectEditEscape($year) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="department_name">
                                လုပ်ငန်းအပ်နှံသည့် ဦးစီးဌာန <span>*</span>
                            </label>
                            <input
                                type="text"
                                id="department_name"
                                name="department_name"
                                maxlength="200"
                                value="<?= projectEditEscape($formData['department_name']) ?>"
                                placeholder="ဦးစီးဌာနအမည် ဖြည့်သွင်းပါ"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="latitude">Latitude</label>
                            <input
                                type="number"
                                id="latitude"
                                name="latitude"
                                step="any"
                                min="-90"
                                max="90"
                                value="<?= projectEditEscape($formData['latitude']) ?>"
                                placeholder="ဥပမာ - 19.7633000"
                            >
                        </div>

                        <div class="form-group">
                            <label for="longitude">Longitude</label>
                            <input
                                type="number"
                                id="longitude"
                                name="longitude"
                                step="any"
                                min="-180"
                                max="180"
                                value="<?= projectEditEscape($formData['longitude']) ?>"
                                placeholder="ဥပမာ - 96.0785000"
                            >
                        </div>

                    </div>

                    <p class="form-note">
                        မှတ်ချက် - Latitude နှင့် Longitude ဖြည့်သွင်းပါက
                        Project Locations Map တွင် စီမံကိန်းတည်နေရာကို ပြသနိုင်ပါသည်။
                    </p>

                    <div class="wizard-actions">

                        <a
                            href="/projects/show.php?id=<?= (int) $projectId ?>"
                            class="btn-cancel"
                        >
                            မပြင်ဆင်တော့ပါ
                        </a>

                        <button
                            type="submit"
                            id="updateProject"
                            class="btn-submit"
                        >
                            ပြင်ဆင်ချက် သိမ်းဆည်းရန်
                        </button>

                    </div>

                </form>

            </section>

        </main>
    </div>
</div>

<script src="/assets/js/projects.js"></script>

</body>
</html>
