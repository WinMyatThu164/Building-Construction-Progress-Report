<?php
declare(strict_types=1);

// လိုအပ်သော ဖိုင်များ ချိတ်ဆက်ခြင်း
require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';
require_once __DIR__ . '/../../app/models/Project.php';
require_once __DIR__ . '/../../app/controllers/ProjectController.php';

// Admin Login စစ်ဆေးခြင်း
AuthMiddleware::check();

$controller = new ProjectController($pdo);

$errors = [];
$success = false;
$old = [];

function e(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Form တင်သွင်းခြင်း
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $old = $_POST;

    try {

        // CSRF Token စစ်ဆေးခြင်း
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new InvalidArgumentException(
                'လုံခြုံရေးအတည်ပြုချက် မမှန်ကန်ပါ။ စာမျက်နှာကို ပြန်ဖွင့်ပြီး ထပ်မံကြိုးစားပါ။'
            );
        }

        // မဖြစ်မနေဖြည့်ရမည့် အချက်အလက်များ စစ်ဆေးခြင်း
        $requiredFields = [
            'project_code' => 'လုပ်ငန်းကုဒ်',
            'project_name' => 'လုပ်ငန်းအမည်',
            'work_category' => 'လုပ်ငန်းအမျိုးအစား',
            'construction_type' => 'အဆောက်အဦအမျိုးအစား',
            'ministry_org' => 'လုပ်ငန်းဆောင်ရွက်သည့်အဖွဲ့အစည်း',
            'fiscal_year' => 'ဘဏ္ဍာနှစ်',
            'location' => 'လုပ်ငန်းတည်နေရာ',
            'budget_type' => 'ဘဏ္ဍာငွေအမျိုးအစား',
            'fund_type' => 'ရန်ပုံငွေအမျိုးအစား',
            'tender_system' => 'လုပ်ငန်းဆောင်ရွက်သည့်စနစ်',
            'developer_type' => 'ဆောင်ရွက်မှုပုံစံ',
            'developer_name' => 'ဆောင်ရွက်သည့်အဖွဲ့အမည်',
        ];

        foreach ($requiredFields as $field => $label) {
            if (trim((string) ($_POST[$field] ?? '')) === '') {
                throw new InvalidArgumentException(
                    $label . ' ဖြည့်သွင်းပေးပါ။'
                );
            }
        }

        // ကိန်းဂဏန်းအချက်အလက်များ စစ်ဆေးခြင်း
        $buildingCount = filter_var(
            $_POST['building_count'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($buildingCount === false || $buildingCount < 1) {
            throw new InvalidArgumentException(
                'အဆောက်အဦအရေအတွက် အနည်းဆုံး ၁ ခု ရှိရပါမည်။'
            );
        }

        $completion = filter_var(
            $_POST['completion_percentage'] ?? '0',
            FILTER_VALIDATE_FLOAT
        );

        if (
            $completion === false ||
            $completion < 0 ||
            $completion > 100
        ) {
            throw new InvalidArgumentException(
                'လုပ်ငန်းပြီးစီးမှုကို ၀ မှ ၁၀၀ အတွင်း ဖြည့်ပါ။'
            );
        }

        foreach (['floors', 'area_size', 'estimated_cost_millions', 'work_value'] as $field) {
            $value = $_POST[$field] ?? '';

            if ($value !== '' && (!is_numeric($value) || (float) $value < 0)) {
                throw new InvalidArgumentException(
                    'ကိန်းဂဏန်းအချက်အလက်များကို မှန်ကန်စွာ ဖြည့်သွင်းပါ။'
                );
            }
        }

        // GPS တည်နေရာ စစ်ဆေးခြင်း
        $longitude = $_POST['longitude'] ?? '';
        $latitude = $_POST['latitude'] ?? '';

        if ($longitude !== '' && (
            !is_numeric($longitude) ||
            (float) $longitude < -180 ||
            (float) $longitude > 180
        )) {
            throw new InvalidArgumentException(
                'Longitude တန်ဖိုး မမှန်ကန်ပါ။'
            );
        }

        if ($latitude !== '' && (
            !is_numeric($latitude) ||
            (float) $latitude < -90 ||
            (float) $latitude > 90
        )) {
            throw new InvalidArgumentException(
                'Latitude တန်ဖိုး မမှန်ကန်ပါ။'
            );
        }

        // Project, Budget နှင့် Developer သိမ်းဆည်းခြင်း
        $projectId = $controller->create(
            $_POST,
            (int) $_SESSION['admin_id']
        );

        header(
            'Location: /projects/show.php?id=' . $projectId . '&created=1'
        );
        exit;

    } catch (InvalidArgumentException $e) {

        $errors[] = $e->getMessage();

    } catch (PDOException $e) {

        error_log('BCMS Project Creation Error: ' . $e->getMessage());

        if ($e->getCode() === '23000') {
            $errors[] = 'လုပ်ငန်းကုဒ် ထပ်နေခြင်း သို့မဟုတ် Database ဆက်စပ်အချက်အလက် မမှန်ကန်ခြင်း ဖြစ်နိုင်ပါသည်။';
        } else {
            $errors[] = 'Database ထဲသို့ သိမ်းဆည်းရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။';
        }

    } catch (Throwable $e) {

        error_log('BCMS Project Error: ' . $e->getMessage());

        $errors[] = 'လုပ်ငန်းသိမ်းဆည်းရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။ အချက်အလက်များကို ပြန်လည်စစ်ဆေးပါ။';
    }
}

$adminName = e($_SESSION['admin_name'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>လုပ်ငန်းအသစ်ထည့်ရန် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">
</head>

<body>

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div>
                <div class="page-heading">လုပ်ငန်းအသစ်ထည့်ရန်</div>
                <div class="page-subtitle">
                    လုပ်ငန်းအချက်အလက်များကို အဆင့်ဆင့်ဖြည့်သွင်းပါ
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

        <main class="content project-create-content">

            <div class="project-breadcrumb">
                <a href="/dashboard.php">Dashboard</a>
                <span>/</span>
                <a href="/projects/index.php">လုပ်ငန်းများ</a>
                <span>/</span>
                <strong>လုပ်ငန်းအသစ်ထည့်ရန်</strong>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="form-alert error-alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <section class="project-form-panel">

                <div class="form-panel-header">
                    <h2>လုပ်ငန်းမှတ်ပုံတင်ခြင်း</h2>
                    <p>
                        အဆင့် ၃ ဆင့်လုံး ပြည့်စုံမှသာ
                        လုပ်ငန်းအချက်အလက်များကို သိမ်းဆည်းနိုင်ပါမည်။
                    </p>
                </div>

                <!-- အဆင့်ပြညွှန်း -->

                <div class="wizard-steps">

                    <div class="wizard-step active" data-step="1">
                        <span class="step-number">01</span>
                        <div>
                            <strong>လုပ်ငန်းအချက်အလက်</strong>
                            <small>Project Information</small>
                        </div>
                    </div>

                    <div class="wizard-step" data-step="2">
                        <span class="step-number">02</span>
                        <div>
                            <strong>ဘတ်ဂျက်အချက်အလက်</strong>
                            <small>Budget Information</small>
                        </div>
                    </div>

                    <div class="wizard-step" data-step="3">
                        <span class="step-number">03</span>
                        <div>
                            <strong>ဆောင်ရွက်သူအချက်အလက်</strong>
                            <small>Developer Information</small>
                        </div>
                    </div>

                </div>

                <form method="POST" id="projectWizard" novalidate>

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e(csrfToken()) ?>">

                    <!-- အဆင့် ၁ -->

                    <section class="wizard-panel active" data-panel="1">

                        <h3>အဆင့် ၁ - လုပ်ငန်းဆိုင်ရာ အချက်အလက်များ</h3>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>လုပ်ငန်းကုဒ် <span>*</span></label>
                                <input type="text"
                                       name="project_code"
                                       maxlength="50"
                                       value="<?= e($old['project_code'] ?? '') ?>"
                                       placeholder="ဥပမာ - BCMS-001"
                                       required>
                            </div>

                            <div class="form-group">
                                <label>လုပ်ငန်းအမည် <span>*</span></label>
                                <input type="text"
                                       name="project_name"
                                       maxlength="255"
                                       value="<?= e($old['project_name'] ?? '') ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label>လုပ်ငန်းအမျိုးအစား <span>*</span></label>
                                <select name="work_category" required>
                                    <option value="">ရွေးချယ်ပါ</option>
                                    <?php foreach ([
                                        'ကျောင်းဆောက်လုပ်ရေး',
                                        'ဆေးရုံဆောက်လုပ်ရေး',
                                        'ရုံးအဆောက်အဦ',
                                        'လူနေအဆောက်အဦ',
                                        'အခြား'
                                    ] as $option): ?>
                                        <option value="<?= e($option) ?>"
                                            <?= ($old['work_category'] ?? '') === $option ? 'selected' : '' ?>>
                                            <?= e($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>အဆောက်အဦအမျိုးအစား <span>*</span></label>
                                <select name="construction_type" required>
                                    <option value="">ရွေးချယ်ပါ</option>
                                    <?php foreach ([
                                        'အသစ်ဆောက်လုပ်ခြင်း',
                                        'ပြုပြင်တည်ဆောက်ခြင်း',
                                        'တိုးချဲ့ဆောက်လုပ်ခြင်း',
                                        'အခြား'
                                    ] as $option): ?>
                                        <option value="<?= e($option) ?>"
                                            <?= ($old['construction_type'] ?? '') === $option ? 'selected' : '' ?>>
                                            <?= e($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>အင်ဂျင်နီယာ / တည်ဆောက်မှုအမျိုးအစား</label>
                                <input type="text"
                                       name="engineering_type"
                                       value="<?= e($old['engineering_type'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label>အဆောက်အဦအရေအတွက် <span>*</span></label>
                                <input type="number"
                                       name="building_count"
                                       min="1"
                                       value="<?= e($old['building_count'] ?? '1') ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label>အထပ်အရေအတွက်</label>
                                <input type="number"
                                       name="floors"
                                       min="0"
                                       value="<?= e($old['floors'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label>အကျယ်အဝန်း</label>
                                <input type="number"
                                       name="area_size"
                                       min="0"
                                       step="0.01"
                                       value="<?= e($old['area_size'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label>အကျယ်အဝန်းယူနစ်</label>
                                <select name="area_unit">
                                    <option value="">ရွေးချယ်ပါ</option>
                                    <?php foreach (['စတုရန်းပေ', 'စတုရန်းမီတာ', 'ဧက'] as $option): ?>
                                        <option value="<?= e($option) ?>"
                                            <?= ($old['area_unit'] ?? '') === $option ? 'selected' : '' ?>>
                                            <?= e($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>အဆောက်အဦပုံစံ</label>
                                <input type="text"
                                       name="building_style"
                                       value="<?= e($old['building_style'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label>ဆောင်ရွက်သည့်အဖွဲ့အစည်း <span>*</span></label>
                                <input type="text"
                                       name="ministry_org"
                                       maxlength="255"
                                       value="<?= e($old['ministry_org'] ?? '') ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label>အကောင်အထည်ဖော်သည့်အဖွဲ့</label>
                                <input type="text"
                                       name="executing_body"
                                       value="<?= e($old['executing_body'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label>ဘဏ္ဍာနှစ် <span>*</span></label>
                                <select name="fiscal_year" required>
                                    <option value="">ရွေးချယ်ပါ</option>
                                    <?php foreach ([
                                        '2025-2026',
                                        '2026-2027',
                                        '2027-2028',
                                        '2028-2029',
                                        '2029-2030'
                                    ] as $option): ?>
                                        <option value="<?= e($option) ?>"
                                            <?= ($old['fiscal_year'] ?? '') === $option ? 'selected' : '' ?>>
                                            <?= e($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>လုပ်ငန်းပြီးစီးမှု (%)</label>
                                <input type="number"
                                       name="completion_percentage"
                                       min="0"
                                       max="100"
                                       step="0.01"
                                       value="<?= e($old['completion_percentage'] ?? '0') ?>">
                            </div>

                            <div class="form-group full-width">
                                <label>လုပ်ငန်းဆောင်ရွက်သည့်နေရာ <span>*</span></label>
                                <textarea name="location"
                                          rows="3"
                                          required><?= e($old['location'] ?? '') ?></textarea>
                            </div>

                            <div class="form-group">
                                <label>Longitude</label>
                                <input type="number"
                                       name="longitude"
                                       min="-180"
                                       max="180"
                                       step="any"
                                       value="<?= e($old['longitude'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label>Latitude</label>
                                <input type="number"
                                       name="latitude"
                                       min="-90"
                                       max="90"
                                       step="any"
                                       value="<?= e($old['latitude'] ?? '') ?>">
                            </div>

                            <div class="form-group full-width">
                                <label>မှတ်ချက်</label>
                                <textarea name="remarks"
                                          rows="3"><?= e($old['remarks'] ?? '') ?></textarea>
                            </div>

                        </div>

                    </section>

                    <!-- အဆင့် ၂ -->

                    <section class="wizard-panel" data-panel="2">

                        <h3>အဆင့် ၂ - ဘတ်ဂျက်ဆိုင်ရာ အချက်အလက်များ</h3>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>အတည်ပြုမိန့်</label>
                                <input type="text"
                                       name="approval_order"
                                       value="<?= e($old['approval_order'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label>ခန့်မှန်းကုန်ကျစရိတ် (ကျပ်သန်း)</label>
                                <input type="number"
                                       name="estimated_cost_millions"
                                       min="0"
                                       step="0.01"
                                       value="<?= e($old['estimated_cost_millions'] ?? '0') ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label>လုပ်ငန်းတန်ဖိုး (ကျပ်)</label>
                                <input type="number"
                                       name="work_value"
                                       min="0"
                                       step="0.01"
                                       value="<?= e($old['work_value'] ?? '0') ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label>ဘဏ္ဍာငွေအမျိုးအစား <span>*</span></label>
                                <select name="budget_type" required>
                                    <option value="">ရွေးချယ်ပါ</option>
                                    <?php foreach ([
                                        'သာမန်အသုံးစရိတ်',
                                        'ငွေလုံးငွေရင်းအသုံးစရိတ်',
                                        'အခြား'
                                    ] as $option): ?>
                                        <option value="<?= e($option) ?>"
                                            <?= ($old['budget_type'] ?? '') === $option ? 'selected' : '' ?>>
                                            <?= e($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>ရန်ပုံငွေအမျိုးအစား <span>*</span></label>
                                <select name="fund_type" required>
                                    <option value="">ရွေးချယ်ပါ</option>
                                    <?php foreach ([
                                        'နိုင်ငံတော်ဘတ်ဂျက်',
                                        'ပြည်ထောင်စုရန်ပုံငွေ',
                                        'တိုင်းဒေသကြီးရန်ပုံငွေ',
                                        'အခြား'
                                    ] as $option): ?>
                                        <option value="<?= e($option) ?>"
                                            <?= ($old['fund_type'] ?? '') === $option ? 'selected' : '' ?>>
                                            <?= e($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>လုပ်ငန်းဆောင်ရွက်သည့်စနစ် <span>*</span></label>
                                <select name="tender_system" required>
                                    <option value="">ရွေးချယ်ပါ</option>
                                    <?php foreach ([
                                        'တင်ဒါစနစ်',
                                        'တိုက်ရိုက်ဆောင်ရွက်ခြင်း',
                                        'အခြား'
                                    ] as $option): ?>
                                        <option value="<?= e($option) ?>"
                                            <?= ($old['tender_system'] ?? '') === $option ? 'selected' : '' ?>>
                                            <?= e($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group full-width">
                                <label class="checkbox-label">
                                    <input type="checkbox"
                                           name="compliance_checked"
                                           value="1"
                                           <?= isset($old['compliance_checked']) ? 'checked' : '' ?>>
                                    သတ်မှတ်ထားသော လုပ်ထုံးလုပ်နည်းများနှင့်အညီ စစ်ဆေးပြီးဖြစ်သည်။
                                </label>
                            </div>

                        </div>

                    </section>

                    <!-- အဆင့် ၃ -->

                    <section class="wizard-panel" data-panel="3">

                        <h3>အဆင့် ၃ - လုပ်ငန်းဆောင်ရွက်သူ အချက်အလက်များ</h3>

                        <div class="form-grid">

                            <div class="form-group">
                                <label>ဆောင်ရွက်မှုပုံစံ <span>*</span></label>
                                <select name="developer_type" required>
                                    <option value="">ရွေးချယ်ပါ</option>
                                    <?php foreach ([
                                        'အစိုးရအဖွဲ့',
                                        'ပုဂ္ဂလိကကုမ္ပဏီ',
                                        'ကန်ထရိုက်တာ',
                                        'အခြား'
                                    ] as $option): ?>
                                        <option value="<?= e($option) ?>"
                                            <?= ($old['developer_type'] ?? '') === $option ? 'selected' : '' ?>>
                                            <?= e($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>ဆောင်ရွက်သည့်အဖွဲ့အမည် <span>*</span></label>
                                <input type="text"
                                       name="developer_name"
                                       value="<?= e($old['developer_name'] ?? '') ?>"
                                       required>
                            </div>

                            <div class="form-group">
                                <label>တာဝန်ခံအမည်</label>
                                <input type="text"
                                       name="pic_name"
                                       value="<?= e($old['pic_name'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label>တာဝန်ခံရာထူး</label>
                                <input type="text"
                                       name="pic_position"
                                       value="<?= e($old['pic_position'] ?? '') ?>">
                            </div>

                            <div class="form-group full-width">
                                <label>တာဝန်ခံလိပ်စာ</label>
                                <textarea name="pic_address"
                                          rows="3"><?= e($old['pic_address'] ?? '') ?></textarea>
                            </div>

                            <div class="form-group">
                                <label>တာဝန်ခံဖုန်း</label>
                                <input type="tel"
                                       name="pic_phone"
                                       maxlength="30"
                                       value="<?= e($old['pic_phone'] ?? '') ?>">
                            </div>

                        </div>

                        <div class="form-note">
                            <strong>သတိပြုရန်</strong>
                            <p>
                                အချက်အလက်အားလုံး မှန်ကန်ကြောင်း စစ်ဆေးပြီးမှ
                                သိမ်းဆည်းရန် နှိပ်ပါ။
                            </p>
                        </div>

                    </section>

                    <!-- Navigation Buttons -->

                    <div class="wizard-actions">

                        <a href="/projects/index.php"
                           class="btn-cancel">
                            ပယ်ဖျက်ရန်
                        </a>

                        <div class="wizard-action-right">

                            <button type="button"
                                    id="previousStep"
                                    class="btn-previous"
                                    hidden>
                                နောက်သို့
                            </button>

                            <button type="button"
                                    id="nextStep"
                                    class="btn-next">
                                ရှေ့သို့
                            </button>

                            <button type="submit"
                                    id="submitProject"
                                    class="btn-submit"
                                    hidden>
                                လုပ်ငန်းသိမ်းဆည်းရန်
                            </button>

                        </div>

                    </div>

                </form>

            </section>

        </main>

    </div>

</div>

<script src="/assets/js/projects.js"></script>

</body>
</html>
