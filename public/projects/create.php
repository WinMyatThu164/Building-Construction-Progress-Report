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

        foreach ([
            'estimated_cost_millions',
            'work_value',
            'proposed_fund',
            'approved_amount_millions'
        ] as $field) {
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

                <div class="wizard-steps"
                     role="tablist"
                     aria-label="Project form pages">

                    <div class="wizard-step active"
                         id="project-tab-1"
                         data-step="1"
                         role="tab"
                         tabindex="0"
                         aria-selected="true"
                         aria-controls="project-page-1">
                        <span class="step-number">01</span>
                        <div>
                            <strong>လုပ်ငန်းအချက်အလက်</strong>
                            <small>Project Information</small>
                        </div>
                    </div>

                    <div class="wizard-step"
                         id="project-tab-2"
                         data-step="2"
                         role="tab"
                         tabindex="0"
                         aria-selected="false"
                         aria-controls="project-page-2">
                        <span class="step-number">02</span>
                        <div>
                            <strong>ဘတ်ဂျက်အချက်အလက်</strong>
                            <small>Budget Information</small>
                        </div>
                    </div>

                    <div class="wizard-step"
                         id="project-tab-3"
                         data-step="3"
                         role="tab"
                         tabindex="0"
                         aria-selected="false"
                         aria-controls="project-page-3">
                        <span class="step-number">03</span>
                        <div>
                            <strong>ဆောင်ရွက်သူအချက်အလက်</strong>
                            <small>Developer Information</small>
                        </div>
                    </div>

                </div>

                <form method="POST" action="/projects/create.php" id="projectWizard" novalidate>

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e(csrfToken()) ?>">

                    <!-- အဆင့် ၁ -->

                    <section class="wizard-panel active"
                             id="project-page-1"
                             data-panel="1"
                             role="tabpanel"
                             aria-labelledby="project-tab-1">

                        <h3>အဆင့် ၁ - လုပ်ငန်းအချက်အလက် (Project Information)</h3>

                        <div class="form-columns">

                            <div class="form-column">
                                <div class="form-group">
                                    <label>လုပ်ငန်းခေါင်းစဉ် <small>(Project Title)</small> <span>*</span></label>
                                    <input type="text"
                                           name="project_name"
                                           maxlength="255"
                                           value="<?= e($old['project_name'] ?? '') ?>"
                                           required>
                                </div>

                                <div class="form-group">
                                    <label>ခရိုင် <small>(District)</small></label>
                                    <input type="text"
                                           name="district"
                                           value="<?= e($old['district'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>မြို့နယ် <small>(Township)</small></label>
                                    <input type="text"
                                           name="township"
                                           value="<?= e($old['township'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>စီမံကိန်းစတင်သည့် ဘဏ္ဍာနှစ် <small>(Financial Year)</small> <span>*</span></label>
                                    <select name="fiscal_year" required>
                                        <?php foreach ([
                                            '၂၀၁၇/၁၈',
                                            '၂၀၁၈/၁၉',
                                            '၂၀၁၉/၂၀',
                                            '၂၀၂၀/၂၁',
                                            '၂၀၂၁/၂၂',
                                            '၂၀၂၂/၂၃',
                                            '၂၀၂၃/၂၄',
                                            '၂၀၂၄/၂၅',
                                            '၂၀၂၅/၂၆',
                                            '၂၀၂၆/၂၇'
                                        ] as $option): ?>
                                            <option value="<?= e($option) ?>"
                                                <?= ($old['fiscal_year'] ?? '၂၀၁၇/၁၈') === $option ? 'selected' : '' ?>>
                                                <?= e($option) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>ဆောက်လုပ်သည့်အဖွဲ့အစည်း <small>(Construction Organization/Agency)</small> <span>*</span></label>
                                    <input type="text"
                                           name="ministry_org"
                                           maxlength="255"
                                           value="<?= e($old['ministry_org'] ?? '') ?>"
                                           required>
                                </div>

                                <div class="form-group">
                                    <label>လုပ်ငန်းအပ်နှံသည့်ဦးစီးဌာန <small>(Client Department)</small></label>
                                    <input type="text"
                                           name="awarding_department"
                                           value="<?= e($old['awarding_department'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>လောင်ဂျီတွဒ် <small>(Longitude)</small></label>
                                    <input type="text"
                                           inputmode="decimal"
                                           name="longitude"
                                           value="<?= e($old['longitude'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-column">
                                <div class="form-group">
                                    <label>ပြည်နယ်/တိုင်း <small>(State/Region)</small></label>
                                    <select name="state_region">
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
                                            <option value="<?= e($option) ?>"
                                                <?= ($old['state_region'] ?? 'ကချင်ပြည်နယ်') === $option ? 'selected' : '' ?>>
                                                <?= e($option) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>မြို့ <small>(Town)</small></label>
                                    <input type="text"
                                           name="town"
                                           value="<?= e($old['town'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>ကျေးရွာ <small>(Village)</small></label>
                                    <input type="text"
                                           name="village"
                                           value="<?= e($old['village'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>ဆောင်ရွက်မှုပုံစံ <small>(Implementation Method/Type)</small></label>
                                    <select name="tender_system" required>
                                        <option value="NONE"
                                            <?= ($old['tender_system'] ?? 'NONE') === 'NONE' ? 'selected' : '' ?>>
                                            --- NONE ---
                                        </option>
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

                                <div class="form-group">
                                    <label>လုပ်ငန်းအပ်နှံသည့်ဝန်ကြီးဌာန <small>(Client Ministry)</small></label>
                                    <select name="awarding_ministry">
                                        <?php foreach ([
                                            'ပြည်ထောင်စုလွှတ်တော်',
                                            'ဆောက်လုပ်ရေးဝန်ကြီးဌာန',
                                            'ပညာရေးဝန်ကြီးဌာန',
                                            'ကျန်းမာရေးဝန်ကြီးဌာန',
                                            'လျှပ်စစ်စွမ်းအားဝန်ကြီးဌာန',
                                            'အခြား'
                                        ] as $option): ?>
                                            <option value="<?= e($option) ?>"
                                                <?= ($old['awarding_ministry'] ?? 'ပြည်ထောင်စုလွှတ်တော်') === $option ? 'selected' : '' ?>>
                                                <?= e($option) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>လတ္တီတွဒ် <small>(Latitude)</small></label>
                                    <input type="text"
                                           inputmode="decimal"
                                           name="latitude"
                                           value="<?= e($old['latitude'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>မှတ်ချက် <small>(Remarks/Notes)</small></label>
                                    <textarea name="remarks"
                                              rows="3"><?= e($old['remarks'] ?? '') ?></textarea>
                                </div>
                            </div>

                            <div class="form-extra-fields">
                                <h4>အခြားမဖြစ်မနေလိုအပ်သော အချက်အလက်များ
                                    <small>(Additional required information)</small>
                                </h4>

                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>လုပ်ငန်းကုဒ် <small>(Project Code)</small> <span>*</span></label>
                                        <input type="text"
                                               name="project_code"
                                               maxlength="50"
                                               value="<?= e($old['project_code'] ?? '') ?>"
                                               placeholder="ဥပမာ - BCMS-001"
                                               required>
                                    </div>

                                    <div class="form-group">
                                        <label>လုပ်ငန်းအမျိုးအစား <small>(Project Category)</small> <span>*</span></label>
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
                                        <label>အဆောက်အဦအမျိုးအစား <small>(Construction Type)</small> <span>*</span></label>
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
                                </div>
                            </div>
                        </div>

                    </section>

                    <!-- အဆင့် ၂ -->

                    <section class="wizard-panel"
                             id="project-page-2"
                             data-panel="2"
                             role="tabpanel"
                             aria-labelledby="project-tab-2">

                        <h3>အဆင့် ၂ - ဘတ်ဂျက်အချက်အလက် (Budget Information)</h3>

                        <div class="form-columns">

                            <div class="form-column">
                                <div class="form-group">
                                    <label>အဆိုပြုရန်ပုံငွေ <small>(Proposed Fund)</small></label>
                                    <input type="text"
                                           inputmode="decimal"
                                           name="proposed_fund"
                                           value="<?= e($old['proposed_fund'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>လုပ်ငန်းတန်ဖိုး <small>(Project Value / Cost)</small></label>
                                    <input type="text"
                                           inputmode="decimal"
                                           name="work_value"
                                           value="<?= e($old['work_value'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>ဘဏ္ဍာငွေအမျိုးအစား <small>(Fund Type)</small> <span>*</span></label>
                                    <select name="fund_type" required>
                                        <option value="NONE"
                                            <?= ($old['fund_type'] ?? 'NONE') === 'NONE' ? 'selected' : '' ?>>
                                            --- NONE ---
                                        </option>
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
                                    <label>ရန်ပုံငွေအမျိုးအစား <small>(Budget / Fund Category)</small> <span>*</span></label>
                                    <select name="budget_type" required>
                                        <option value="NONE"
                                            <?= ($old['budget_type'] ?? 'NONE') === 'NONE' ? 'selected' : '' ?>>
                                            --- NONE ---
                                        </option>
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
                                    <label>ရန်ပုံငွေခေါင်းစဉ် <small>(Budget Head)</small></label>
                                    <select name="fund_title">
                                        <option value="NONE"
                                            <?= ($old['fund_title'] ?? 'NONE') === 'NONE' ? 'selected' : '' ?>>
                                            --- NONE ---
                                        </option>
                                        <?php foreach ([
                                            'နိုင်ငံတော်ဘတ်ဂျက်',
                                            'ပြည်ထောင်စုရန်ပုံငွေ',
                                            'တိုင်းဒေသကြီးရန်ပုံငွေ',
                                            'အခြား'
                                        ] as $option): ?>
                                            <option value="<?= e($option) ?>"
                                                <?= ($old['fund_title'] ?? '') === $option ? 'selected' : '' ?>>
                                                <?= e($option) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="form-column">
                                <div class="form-group">
                                    <label>ခွင့်ပြုငွေ (ကျပ်သန်း) <small>(Approved Amount)</small></label>
                                    <input type="text"
                                           inputmode="decimal"
                                           name="approved_amount_millions"
                                           value="<?= e($old['approved_amount_millions'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>ဘဏ္ဍာငွေရယူသည့်အဖွဲ့အစည်း <small>(Funding Receiving Organization/Agency)</small></label>
                                    <input type="text"
                                           name="funding_organization"
                                           value="<?= e($old['funding_organization'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label class="checkbox-label returned-project-label">
                                        <input type="checkbox"
                                               name="returned_to_department"
                                               value="1"
                                               <?= isset($old['returned_to_department']) ? 'checked' : '' ?>>
                                        သက်ဆိုင်ရာသို့လုပ်ငန်းပြန်အပ်သည်
                                        <small>(Handed back / Returned project)</small>
                                    </label>
                                </div>
                            </div>

                        </div>

                    </section>

                    <!-- အဆင့် ၃ -->

                    <section class="wizard-panel"
                             id="project-page-3"
                             data-panel="3"
                             role="tabpanel"
                             aria-labelledby="project-tab-3">

                        <h3>အဆင့် ၃ - ဆောင်ရွက်သူအချက်အလက် (Developer Information)</h3>

                        <div class="form-columns">

                            <div class="form-column">
                                <div class="form-group">
                                    <label>ဆောင်ရွက်မှုပုံစံ <small>(Implementation Method/Type)</small> <span>*</span></label>
                                    <select name="developer_type" required>
                                        <option value="NONE"
                                            <?= ($old['developer_type'] ?? 'NONE') === 'NONE' ? 'selected' : '' ?>>
                                            --- NONE ---
                                        </option>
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
                                    <label>တာဝန်ခံအမည် <small>(Responsible Person Name)</small></label>
                                    <input type="text"
                                           name="pic_name"
                                           value="<?= e($old['pic_name'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>တာဝန်ခံလိပ်စာ <small>(Responsible Person Address)</small></label>
                                    <input type="text"
                                           name="pic_address"
                                           value="<?= e($old['pic_address'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>တာဝန်ခံဖုန်း <small>(Responsible Person Phone)</small></label>
                                    <input type="text"
                                           name="pic_phone"
                                           maxlength="30"
                                           value="<?= e($old['pic_phone'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-column">
                                <div class="form-group">
                                    <label>ဆောက်လုပ်သည့်အဖွဲ့အစည်း <small>(Construction Organization/Agency)</small> <span>*</span></label>
                                    <input type="text"
                                           name="developer_name"
                                           value="<?= e($old['developer_name'] ?? '') ?>"
                                           required>
                                </div>

                                <div class="form-group">
                                    <label>တာဝန်ခံရာထူး <small>(Responsible Person Position/Title)</small></label>
                                    <input type="text"
                                           name="pic_position"
                                           value="<?= e($old['pic_position'] ?? '') ?>">
                                </div>

                                <div class="form-group">
                                    <label>တာဝန်ခံအီးမေး <small>(Responsible Person Email)</small></label>
                                    <input type="text"
                                           name="pic_email"
                                           value="<?= e($old['pic_email'] ?? '') ?>">
                                </div>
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
