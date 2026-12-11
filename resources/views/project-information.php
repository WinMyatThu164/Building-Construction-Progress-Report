<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';
require_once __DIR__ . '/../../app/models/Project.php';
require_once __DIR__ . '/../../app/controllers/ProjectController.php';

AuthMiddleware::check();

if (!isset($informationSection, $informationPage) ||
    !in_array($informationSection, ['budget', 'developer'], true) ||
    !in_array($informationPage, ['index', 'create'], true)) {
    http_response_code(404);
    exit('Information page not found.');
}

$section = require APP_ROOT . '/public/' . $informationSection . '/config.php';
$projectModel = new Project($pdo);
$controller = new ProjectController($pdo);
$errors = [];
$project = null;
$isCreateMode = $informationPage === 'create';

$rawProjectId = $_GET['id'] ?? $_POST['project_id'] ?? null;
$projectId = $rawProjectId === null || !is_scalar($rawProjectId)
    ? null
    : filter_var((string) $rawProjectId, FILTER_VALIDATE_INT);

if ($rawProjectId !== null &&
    (!is_scalar($rawProjectId) || $projectId === false || $projectId < 1)) {
    $errors[] = 'လုပ်ငန်းကို မှန်ကန်စွာ ရွေးချယ်ပေးပါ။';
    $projectId = null;
}

if ($projectId !== null) {
    $project = $controller->find((int) $projectId);

    if ($project === null) {
        $errors[] = 'ရွေးချယ်ထားသော လုပ်ငန်းကို ရှာမတွေ့ပါ။';
        $projectId = null;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? null;
    $hasInvalidField = false;

    foreach ($section['fields'] as $field) {
        $name = $field['name'];
        if (isset($_POST[$name]) && !is_scalar($_POST[$name])) {
            $hasInvalidField = true;
            break;
        }
    }

    if (!is_string($token) || !verifyCsrfToken($token)) {
        $errors[] = 'လုံခြုံရေးအတည်ပြုချက် မမှန်ကန်ပါ။';
    } elseif ($hasInvalidField) {
        $errors[] = 'အချက်အလက်များကို မှန်ကန်စွာ ဖြည့်သွင်းပါ။';
    } elseif ($projectId === null) {
        $errors[] = 'လုပ်ငန်းတစ်ခုကို အရင်ရွေးချယ်ပေးပါ။';
    } else {
        try {
            if ($informationSection === 'budget') {
                $controller->updateBudget((int) $projectId, $_POST);
            } else {
                $controller->updateDeveloper((int) $projectId, $_POST);
            }

            header(
                'Location: ' . $section['index_url'] . '?updated=1'
            );
            exit;
        } catch (InvalidArgumentException $e) {
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Project Information Update Error: ' . $e->getMessage());
            $errors[] = 'အချက်အလက်သိမ်းဆည်းရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။';
        }
    }

    if ($project !== null) {
        foreach ($section['fields'] as $field) {
            $name = $field['name'];
            if ($field['type'] === 'checkbox') {
                $project[$name] = isset($_POST[$name]) ? 1 : 0;
            } elseif (isset($_POST[$name]) && !is_array($_POST[$name])) {
                $project[$name] = $_POST[$name];
            }
        }
    }
}

$searchInput = $_GET['search'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';
$pageInput = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = max(1, $pageInput === false ? 1 : $pageInput);
$pageSize = 10;
$projectCount = $project === null && !$isCreateMode
    ? ($informationSection === 'budget'
        ? $projectModel->countBudgetProjects($search)
        : $projectModel->countDeveloperProjects($search))
    : 0;
$totalPages = max(1, (int) ceil($projectCount / $pageSize));
$page = min($page, $totalPages);
$projects = $project === null && !$isCreateMode
    ? ($informationSection === 'budget'
        ? $projectModel->getBudgetProjects($search, $pageSize, ($page - 1) * $pageSize)
        : $projectModel->getDeveloperProjects($search, $pageSize, ($page - 1) * $pageSize))
    : [];
$availableProjects = $isCreateMode
    ? $projectModel->getAll('', 100, 0)
    : [];

$adminName = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

function informationEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$fieldColumns = array_chunk($section['fields'], (int) ceil(count($section['fields']) / 2));
$pageTitle = $isCreateMode ? $section['form_title'] : $section['title'];
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= informationEscape($pageTitle) ?> | BCMS</title>
    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">
    <style>
        .information-content {
            max-width: 1250px;
            margin: auto;
            padding: 28px;
        }

        .project-list-content {
            max-width: 1450px;
            margin: auto;
            padding: 28px;
        }

        .project-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .project-toolbar h2 {
            margin: 0 0 8px;
        }

        .project-toolbar p {
            margin: 0;
            color: #7b8493;
        }

        .project-search {
            display: flex;
            gap: 8px;
            align-items: center;
            max-width: 620px;
            padding: 6px;
            border: 1px solid #dfe5ec;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
        }

        .project-search input {
            flex: 1;
            min-width: 0;
            height: 42px;
            padding: 0 12px;
            border: 0;
            border-radius: 7px;
            outline: none;
        }

        .project-search input:focus {
            box-shadow: inset 0 0 0 2px #93b4df;
        }

        .project-search .gold-button {
            min-height: 42px;
            white-space: nowrap;
        }

        .project-search .clear-button {
            background: #eef2f7;
            color: #475569;
        }

        .project-search .clear-button:hover {
            background: #e2e8f0;
        }

        .gold-button {
            display: inline-block;
            padding: 11px 18px;
            border: 0;
            border-radius: 7px;
            background: #2563eb;
            color: #fff;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
        }

        .gold-button:hover {
            background: #1d4ed8;
        }

        .project-table-panel {
            overflow: hidden;
            border: 1px solid #e5e8ed;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
        }

        .project-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 620px;
        }

        .project-table th,
        .project-table td {
            padding: 15px 13px;
            border-bottom: 1px solid #edf0f3;
            text-align: left;
            font-size: 13px;
        }

        .project-table th {
            background: #f5f7fa;
            color: #334155;
        }

        .project-table tr:hover td {
            background: #f8fafc;
        }

        .empty-projects {
            padding: 55px 20px;
            color: #7b8493;
            text-align: center;
        }

        .table-scroll {
            overflow-x: auto;
        }

        .project-pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            padding: 20px;
        }

        .project-pagination a,
        .project-pagination span {
            padding: 8px 12px;
            border: 1px solid #e5e8ed;
            border-radius: 6px;
            color: #555;
            text-decoration: none;
            font-size: 12px;
        }

        .project-pagination .current {
            background: #2563eb;
            color: #fff;
        }

        .information-form {
            background: #fff;
            border: 1px solid #e5e8ed;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.035);
        }

        .project-select-link {
            display: inline-block;
            padding: 10px 14px;
            border: 0;
            border-radius: 7px;
            background: #2563eb;
            color: #fff;
            text-decoration: none;
            cursor: pointer;
        }

        .selected-project {
            margin-bottom: 20px;
            padding: 16px 20px;
            background: #eff6ff;
            border-radius: 8px;
        }

        .project-choice {
            margin: 25px 30px 0;
        }

        .project-choice select {
            width: 100%;
            padding: 12px;
            border: 1px solid #e5e8ed;
            border-radius: 7px;
            background: #fff;
            font: inherit;
        }

        .project-choice label {
            display: block;
            margin-bottom: 8px;
        }

        .project-choice button {
            margin-top: 12px;
        }

        .information-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            padding: 20px 28px;
            border-top: 1px solid #e5e8ed;
        }

        .information-actions a,
        .information-actions button {
            padding: 12px 18px;
            border: 0;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
        }

        .information-actions a {
            background: #edf0f3;
            color: #333;
        }

        .information-actions button {
            background: #2563eb;
            color: #fff;
        }

        .information-notice {
            margin-bottom: 18px;
            padding: 14px 18px;
            border-radius: 7px;
            background: #eff6ff;
        }

        .information-notice.error {
            background: #fdecea;
            color: #9c2f25;
        }

        @media (max-width: 650px) {
            .information-content {
                padding: 14px;
            }

            .project-list-content {
                padding: 15px;
            }

            .project-choice {
                margin: 20px 16px 0;
            }

            .form-columns {
                grid-template-columns: 1fr;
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
                <div class="page-heading"><?= informationEscape($pageTitle) ?></div>
                <div class="page-subtitle"><?= informationEscape($section['english']) ?></div>
            </div>
            <div class="admin-profile">
                <div class="avatar">A</div>
                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role">Administrator Account</div>
                </div>
            </div>
        </header>

        <main class="content">
            <?php if ($project === null && !$isCreateMode): ?>
                <div class="project-list-content">
                    <div class="project-toolbar">
                        <div>
                            <h2><?= informationEscape($section['title']) ?> စီမံခန့်ခွဲမှု</h2>
                            <p>စုစုပေါင်း <?= informationEscape($section['count_label']) ?>
                                <?= number_format($projectCount) ?> ခု</p>
                        </div>
                        <a href="<?= informationEscape($section['create_url']) ?>"
                           class="gold-button">
                            + <?= informationEscape($section['create_button']) ?>
                        </a>
                    </div>

                    <?php if (($_GET['updated'] ?? null) === '1'): ?>
                        <div class="information-notice">အချက်အလက်များ သိမ်းဆည်းပြီးပါပြီ။</div>
                    <?php endif; ?>

                    <?php foreach ($errors as $error): ?>
                        <div class="information-notice error"><?= informationEscape($error) ?></div>
                    <?php endforeach; ?>

                    <form method="GET" action="<?= informationEscape($section['index_url']) ?>"
                          class="project-search">
                        <input type="search" name="search"
                               placeholder="<?= informationEscape($section['search_placeholder']) ?>"
                               value="<?= informationEscape($search) ?>">
                        <button type="submit" class="gold-button">ရှာဖွေရန်</button>
                        <?php if ($search !== ''): ?>
                            <a href="<?= informationEscape($section['index_url']) ?>"
                               class="gold-button clear-button">ရှင်းလင်းရန်</a>
                        <?php endif; ?>
                    </form>

                    <br>

                    <section class="project-table-panel">
                        <?php if (!$projects): ?>
                            <div class="empty-projects">
                                <h3><?= informationEscape($section['title']) ?> မှတ်တမ်း မရှိသေးပါ</h3>
                                <p>“<?= informationEscape($section['create_button']) ?>” ခလုတ်ကို နှိပ်ပါ။</p>
                            </div>
                        <?php else: ?>
                            <div class="table-scroll">
                                <table class="project-table">
                                    <thead>
                                        <tr>
                                            <th>စဉ်</th>
                                            <th>လုပ်ငန်းကုဒ်</th>
                                            <th>လုပ်ငန်းအမည်</th>
                                            <th>ဘဏ္ဍာနှစ်</th>
                                            <?php foreach ($section['list_fields'] as $listField): ?>
                                                <th><?= informationEscape($listField['label']) ?></th>
                                            <?php endforeach; ?>
                                            <th>လုပ်ဆောင်ချက်</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($projects as $index => $listProject): ?>
                                            <tr>
                                                <td><?= ($page - 1) * $pageSize + $index + 1 ?></td>
                                                <td><?= informationEscape($listProject['project_code']) ?></td>
                                                <td><?= informationEscape($listProject['project_name']) ?></td>
                                                <td><?= informationEscape($listProject['fiscal_year']) ?></td>
                                                <?php foreach ($section['list_fields'] as $listField): ?>
                                                    <?php
                                                    $listValue = $listProject[$listField['name']] ?? null;
                                                    if (($listField['format'] ?? '') === 'amount') {
                                                        $listValue = $listValue === null || $listValue === ''
                                                            ? '-'
                                                            : number_format((float) $listValue, 2);
                                                    } elseif (($listField['format'] ?? '') === 'returned') {
                                                        $listValue = !empty($listValue)
                                                            ? 'ပြန်အပ်ပြီး'
                                                            : 'မပြန်အပ်ရသေး';
                                                    }
                                                    ?>
                                                    <td><?= informationEscape($listValue) ?></td>
                                                <?php endforeach; ?>
                                                <td>
                                                    <a class="project-select-link"
                                                       href="<?= informationEscape($section['create_url']) ?>?id=<?= (int) $listProject['id'] ?>">
                                                        ပြင်ဆင်ရန်
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <?php if ($totalPages > 1): ?>
                                <?php
                                $previousUrl = $section['index_url'] . '?' . http_build_query([
                                    'search' => $search,
                                    'page' => max(1, $page - 1),
                                ]);
                                $nextUrl = $section['index_url'] . '?' . http_build_query([
                                    'search' => $search,
                                    'page' => min($totalPages, $page + 1),
                                ]);
                                ?>
                                <div class="project-pagination">
                                    <?php if ($page > 1): ?>
                                        <a href="<?= informationEscape($previousUrl) ?>">ယခင်</a>
                                    <?php endif; ?>
                                    <span class="current"><?= $page ?> / <?= $totalPages ?></span>
                                    <?php if ($page < $totalPages): ?>
                                        <a href="<?= informationEscape($nextUrl) ?>">နောက်</a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </section>
                </div>
            <?php else: ?>
                <div class="information-content">
                    <?php if (($_GET['updated'] ?? null) === '1'): ?>
                        <div class="information-notice">အချက်အလက်များ သိမ်းဆည်းပြီးပါပြီ။</div>
                    <?php endif; ?>

                    <?php foreach ($errors as $error): ?>
                        <div class="information-notice error"><?= informationEscape($error) ?></div>
                    <?php endforeach; ?>

                    <?php if ($project !== null && !$isCreateMode): ?>
                        <div class="selected-project">
                            <strong><?= informationEscape($project['project_code']) ?></strong>
                            — <?= informationEscape($project['project_name']) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($isCreateMode): ?>
                        <form method="GET" action="<?= informationEscape($section['create_url']) ?>"
                              class="project-choice">
                            <label for="project_id">
                                သက်ဆိုင်ရာလုပ်ငန်း <small>(Select Project)</small>
                                <span>*</span>
                            </label>
                            <select id="project_id" name="id" required>
                                <option value="">လုပ်ငန်းရွေးချယ်ပါ</option>
                                <?php foreach ($availableProjects as $availableProject): ?>
                                    <option value="<?= (int) $availableProject['id'] ?>"
                                        <?= (int) $projectId === (int) $availableProject['id'] ? 'selected' : '' ?>>
                                        <?= informationEscape($availableProject['project_code']) ?>
                                        — <?= informationEscape($availableProject['project_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="gold-button">လုပ်ငန်းရွေးချယ်ရန်</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($isCreateMode && empty($availableProjects)): ?>
                        <div class="information-notice error">
                            လုပ်ငန်းမှတ်တမ်း မရှိသေးပါ။ <?= informationEscape($section['title']) ?>
                            မထည့်မီ <a href="/projects/create.php">လုပ်ငန်းအခြေခံအချက်အလက်</a> ကို အရင်ထည့်ပါ။
                        </div>
                    <?php endif; ?>

                    <form class="information-form" method="POST"
                          action="<?= informationEscape($section['create_url']) ?><?= $projectId !== null
                              ? '?id=' . (int) $projectId
                              : '' ?>">
                        <div class="form-panel-header">
                            <h2><?= informationEscape($section['form_title']) ?></h2>
                            <p><?= informationEscape($section['english']) ?></p>
                        </div>

                        <input type="hidden" name="csrf_token"
                               value="<?= informationEscape(csrfToken()) ?>">
                        <input type="hidden" name="project_id"
                               value="<?= (int) ($projectId ?? 0) ?>">

                        <div class="wizard-panel active">
                            <div class="form-columns">
                                <?php foreach ($fieldColumns as $column): ?>
                                    <div class="form-column">
                                        <?php foreach ($column as $field): ?>
                                            <?php
                                            $name = $field['name'];
                                            $value = $project[$name] ?? '';
                                            ?>
                                            <div class="form-group">
                                                <?php if ($field['type'] === 'checkbox'): ?>
                                                    <label class="checkbox-label returned-project-label">
                                                        <input type="checkbox" name="<?= informationEscape($name) ?>"
                                                               value="1" <?= (int) $value === 1 ? 'checked' : '' ?>>
                                                        <?= informationEscape($field['label']) ?>
                                                        <small>(<?= informationEscape($field['english']) ?>)</small>
                                                    </label>
                                                <?php else: ?>
                                                    <label for="<?= informationEscape($name) ?>">
                                                        <?= informationEscape($field['label']) ?>
                                                        <small>(<?= informationEscape($field['english']) ?>)</small>
                                                        <?php if (!empty($field['required'])): ?><span>*</span><?php endif; ?>
                                                    </label>
                                                    <?php if ($field['type'] === 'select'): ?>
                                                        <select id="<?= informationEscape($name) ?>"
                                                                name="<?= informationEscape($name) ?>"
                                                                <?= !empty($field['required']) ? 'required' : '' ?>>
                                                            <?php if ((string) $value !== '' &&
                                                                !array_key_exists((string) $value, $field['options'])): ?>
                                                                <option value="<?= informationEscape($value) ?>" selected>
                                                                    <?= informationEscape($value) ?>
                                                                </option>
                                                            <?php endif; ?>
                                                            <?php foreach ($field['options'] as $optionValue => $optionLabel): ?>
                                                                <option value="<?= informationEscape($optionValue) ?>"
                                                                    <?= (string) $value === (string) $optionValue ? 'selected' : '' ?>>
                                                                    <?= informationEscape($optionLabel) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php else: ?>
                                                        <input id="<?= informationEscape($name) ?>"
                                                               type="<?= informationEscape($field['type']) ?>"
                                                               name="<?= informationEscape($name) ?>"
                                                               value="<?= informationEscape($value) ?>"
                                                               <?= $field['type'] === 'number' ? 'min="0" step="any"' : '' ?>
                                                               <?= isset($field['maxlength']) ? 'maxlength="' . (int) $field['maxlength'] . '"' : '' ?>
                                                               <?= !empty($field['required']) ? 'required' : '' ?>>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="information-actions">
                            <a href="<?= $isCreateMode
                                ? informationEscape($section['index_url'])
                                : '/projects/show.php?id=' . (int) $projectId ?>">
                                မလုပ်တော့ပါ
                            </a>
                            <button type="submit"
                                <?= $isCreateMode && $projectId === null ? 'disabled' : '' ?>>
                                <?= informationEscape($section['save']) ?>
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>
</body>
</html>
