<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ProjectController.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';

AuthMiddleware::check();

$projectController = new ProjectController($pdo);
$deleteError = '';
$deleteSuccess = '';
$projectTranslations = [
    'my' => [
        'title' => 'စီမံကိန်းများ',
        'description' => 'ဆောက်လုပ်ရေးစီမံကိန်းများ၏ အချက်အလက်များကို စီမံခန့်ခွဲရန်။',
        'administrator' => 'အုပ်ချုပ်သူ',
        'project_list' => 'စီမံကိန်းစာရင်း',
        'registered_projects' => 'မှတ်ပုံတင်ထားသော စီမံကိန်းများအားလုံး',
        'total' => 'စုစုပေါင်း',
        'search_placeholder' => 'စီမံကိန်းအမည်၊ Code၊ တည်နေရာဖြင့် ရှာဖွေရန်...',
        'search' => 'ရှာဖွေရန်',
        'add_project' => 'စီမံကိန်းအသစ်ထည့်ရန်',
        'clear' => 'ပြန်လည်ရှင်းလင်းရန်',
        'number' => 'စဉ်',
        'project_code' => 'စီမံကိန်း Code',
        'project_name' => 'စီမံကိန်းအမည်',
        'state_region' => 'တိုင်းဒေသကြီး / ပြည်နယ်',
        'township' => 'မြို့နယ်',
        'fiscal_year' => 'ဘဏ္ဍာနှစ်',
        'department' => 'ဦးစီးဌာန',
        'buildings' => 'အဆောက်အအုံ',
        'status' => 'အခြေအနေ',
        'actions' => 'လုပ်ဆောင်ချက်',
        'planning' => 'စီစဉ်ဆဲ',
        'ongoing' => 'ဆောင်ရွက်ဆဲ',
        'completed' => 'ပြီးစီး',
        'on_hold' => 'ယာယီရပ်ဆိုင်း',
        'cancelled' => 'ပယ်ဖျက်',
        'view' => 'ကြည့်ရန်',
        'update' => 'ပြင်ရန်',
        'delete' => 'ဖျက်ရန်',
        'no_match' => 'ရှာဖွေမှုနှင့် ကိုက်ညီသော စီမံကိန်းမရှိပါ။',
        'no_projects' => 'စီမံကိန်းစာရင်း မရှိသေးပါ။',
        'confirm_delete' => 'ဖျက်ရန် အတည်ပြုပါ',
        'confirm_message' => 'ဤစီမံကိန်းကို ဖျက်ရန် သေချာပါသလား။',
        'location' => 'တည်နေရာ',
        'cancel' => 'မဖျက်တော့ပါ',
        'delete_project' => 'စီမံကိန်း ဖျက်ရန်',
        'delete_success' => 'စီမံကိန်းကို အောင်မြင်စွာ ဖျက်ပြီးပါပြီ။',
        'delete_error' => 'ဆက်စပ်အချက်အလက်များ ရှိနေခြင်း သို့မဟုတ် CSRF အမှားကြောင့် ဖျက်၍မရပါ။',
        'invalid_request' => 'တောင်းဆိုမှု မမှန်ကန်ပါ။',
        'system_error' => 'စနစ်ပိုင်းဆိုင်ရာ အမှားတစ်ခု ဖြစ်ပွားနေပါသည်။',
    ],

    'en' => [
        'title' => 'Projects',
        'description' => 'Manage and monitor registered construction projects.',
        'administrator' => 'Administrator',
        'project_list' => 'Project List',
        'registered_projects' => 'All Registered Projects',
        'total' => 'Total',
        'search_placeholder' => 'Search by project name, code, location or department...',
        'search' => 'Search',
        'add_project' => 'Add New Project',
        'clear' => 'Clear',
        'number' => 'No.',
        'project_code' => 'Project Code',
        'project_name' => 'Project Name',
        'state_region' => 'State / Region',
        'township' => 'Township',
        'fiscal_year' => 'Fiscal Year',
        'department' => 'Responsible Department',
        'buildings' => 'Buildings',
        'status' => 'Status',
        'actions' => 'Actions',
        'planning' => 'Planning',
        'ongoing' => 'Ongoing',
        'completed' => 'Completed',
        'on_hold' => 'On Hold',
        'cancelled' => 'Cancelled',
        'view' => 'View',
        'update' => 'Update',
        'delete' => 'Delete',
        'no_match' => 'No projects match your search.',
        'no_projects' => 'No project records found.',
        'confirm_delete' => 'Confirm Deletion',
        'confirm_message' => 'Are you sure you want to delete this project?',
        'location' => 'Location',
        'cancel' => 'Cancel',
        'delete_project' => 'Delete Project',
        'delete_success' => 'Project deleted successfully.',
        'delete_error' => 'Unable to delete this project because related records exist or security verification failed.',
        'invalid_request' => 'Invalid request.',
        'system_error' => 'A system error occurred. Please try again.',
    ],
];

$currentLanguage = $language ?? ($_SESSION['language'] ?? 'my');

if (!isset($projectTranslations[$currentLanguage])) {
    $currentLanguage = 'my';
}

$projectT = static function (string $key) use (
    $projectTranslations,
    $currentLanguage
): string {
    return $projectTranslations[$currentLanguage][$key]
        ?? $projectTranslations['my'][$key]
        ?? $key;
};

/*
|--------------------------------------------------------------------------
| Delete Project
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_project_id'])) {
    $deleteId = filter_input(INPUT_POST, 'delete_project_id', FILTER_VALIDATE_INT);

    $csrfValue = isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])
        ? $_POST['csrf_token']
        : null;

    try {
        if (!$deleteId || $deleteId <= 0) {
            throw new InvalidArgumentException('Invalid project ID.');
        }

        $projectController->delete((int) $deleteId, $csrfValue);

        header('Location: /projects/index.php?deleted=1');
        exit;

    } catch (RuntimeException $exception) {
        $deleteError = $projectT('delete_error');

    } catch (InvalidArgumentException $exception) {
        $deleteError = $projectT('invalid_request');

    } catch (Throwable $exception) {
        error_log('Project deletion failed: ' . $exception->getMessage());
        $deleteError = $projectT('system_error');
    }
}

if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $deleteSuccess = $projectT('delete_success');
}

$csrfToken = csrfToken();
$projects = $projectController->index();

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $searchTerm = strtolower($search);

    $projects = array_filter(
        $projects,
        static function (array $project) use ($searchTerm): bool {
            $searchable = [
                $project['project_code'] ?? '',
                $project['project_name'] ?? '',
                $project['department_name'] ?? '',
                $project['state_region'] ?? '',
                $project['township'] ?? '',
                $project['fiscal_year'] ?? ''
            ];

            foreach ($searchable as $value) {
                if (str_contains(strtolower((string) $value), $searchTerm)) {
                    return true;
                }
            }

            return false;
        }
    );

    $projects = array_values($projects);
}

$statusLabels = [
    'planning' => $projectT('planning'),
    'ongoing' => $projectT('ongoing'),
    'completed' => $projectT('completed'),
    'on_hold' => $projectT('on_hold'),
    'cancelled' => $projectT('cancelled')
];

$adminName = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

function projectEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="<?= projectEscape($currentLanguage) ?>">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= projectEscape($projectT('title')) ?> | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects-list.css?v=20261215-actions-1">
    <link rel="stylesheet" href="/assets/css/project-delete-modal.css?v=1">
</head>

<body class="dashboard-page projects-list-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <!-- Page Header -->

        <header class="topbar">

            <div class="page-heading">

                <h1>
                    <?= projectEscape($projectT('title')) ?>
                </h1>

                <p class="page-subtitle">
                    <?= projectEscape($projectT('description')) ?>
                </p>

            </div>

            <div class="admin-profile">

                <div class="avatar">A</div>

                <div>
                    <div class="admin-name"><?= $adminName ?></div>

                    <div class="admin-role">
                        <?= projectEscape($projectT('administrator')) ?>
                    </div>
                </div>

            </div>

        </header>

        <!-- Main Content -->

        <main class="content projects-list-content">

            <section class="projects-list-panel">

                <!-- Delete Error -->

                <?php if ($deleteError !== ''): ?>

                    <div class="delete-alert delete-alert-error" role="alert">
                        <?= projectEscape($deleteError) ?>
                    </div>

                <?php endif; ?>

                <!-- Delete Success -->

                <?php if ($deleteSuccess !== ''): ?>

                    <div class="delete-alert delete-alert-success" role="status">
                        <?= projectEscape($deleteSuccess) ?>
                    </div>

                <?php endif; ?>

                <!-- Project List Header -->

                <div class="projects-list-header">

                    <div>

                        <h2>
                            <?= projectEscape($projectT('project_list')) ?>
                        </h2>

                        <p>
                            <?= projectEscape($projectT('registered_projects')) ?>
                        </p>

                    </div>

                    <div class="project-total">

                        <?= projectEscape($projectT('total')) ?>

                        <strong><?= count($projects) ?></strong>

                    </div>

                </div>

                <!-- Search Form -->

                <form
                    method="GET"
                    action="/projects/index.php"
                    class="project-search-form"
                >

                    <input
                        type="search"
                        name="search"
                        value="<?= projectEscape($search) ?>"
                        placeholder="<?= projectEscape($projectT('search_placeholder')) ?>"
                    >

                    <button type="submit">
                        <?= projectEscape($projectT('search')) ?>
                    </button>

                    <a
                        href="/projects/create.php"
                        class="project-add-button"
                    >
                        <?= projectEscape($projectT('add_project')) ?>
                    </a>

                    <?php if ($search !== ''): ?>

                        <a
                            href="/projects/index.php"
                            class="clear-search"
                        >
                            <?= projectEscape($projectT('clear')) ?>
                        </a>

                    <?php endif; ?>

                </form>

                <!-- Projects Table -->

                <div class="projects-table-wrapper">

                    <table class="projects-table">

                        <thead>

                            <tr>

                                <th><?= projectEscape($projectT('number')) ?></th>

                                <th><?= projectEscape($projectT('project_code')) ?></th>

                                <th><?= projectEscape($projectT('project_name')) ?></th>

                                <th><?= projectEscape($projectT('state_region')) ?></th>

                                <th><?= projectEscape($projectT('township')) ?></th>

                                <th><?= projectEscape($projectT('fiscal_year')) ?></th>

                                <th><?= projectEscape($projectT('department')) ?></th>

                                <th><?= projectEscape($projectT('buildings')) ?></th>

                                <th><?= projectEscape($projectT('status')) ?></th>

                                <th><?= projectEscape($projectT('actions')) ?></th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php if (empty($projects)): ?>

                                <tr>

                                    <td colspan="10" class="empty-table">

                                        <?= projectEscape(
                                            $search !== ''
                                                ? $projectT('no_match')
                                                : $projectT('no_projects')
                                        ) ?>

                                    </td>

                                </tr>

                            <?php else: ?>

                                <?php foreach ($projects as $index => $project): ?>

                                    <?php
                                    $status = $project['project_status'] ?? 'planning';
                                    $statusLabel = $statusLabels[$status] ?? $status;
                                    ?>

                                    <tr>

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>

                                        <td class="project-code">
                                            <?= projectEscape($project['project_code']) ?>
                                        </td>

                                        <td class="project-name">
                                            <?= projectEscape($project['project_name']) ?>
                                        </td>

                                        <td>
                                            <?= projectEscape($project['state_region']) ?>
                                        </td>

                                        <td>
                                            <?= projectEscape($project['township']) ?>
                                        </td>

                                        <td>
                                            <?= projectEscape($project['fiscal_year']) ?>
                                        </td>

                                        <td>
                                            <?= projectEscape($project['department_name']) ?>
                                        </td>

                                        <td class="building-count">
                                            <?= (int) ($project['building_count'] ?? 0) ?>
                                        </td>

                                        <td>

                                            <span class="project-status status-<?= projectEscape($status) ?>">
                                                <?= projectEscape($statusLabel) ?>
                                            </span>

                                        </td>

                                        <td class="project-actions">

                                            <a
                                                href="/projects/show.php?id=<?= (int) $project['id'] ?>"
                                                class="btn-view"
                                            >
                                                <?= projectEscape($projectT('view')) ?>
                                            </a>

                                            <a
                                                href="/projects/edit.php?id=<?= (int) $project['id'] ?>"
                                                class="btn-edit"
                                            >
                                                <?= projectEscape($projectT('update')) ?>
                                            </a>

                                            <button
                                                type="button"
                                                class="btn-delete project-delete-trigger"

                                                data-id="<?= (int) $project['id'] ?>"

                                                data-code="<?= projectEscape($project['project_code'] ?? '') ?>"

                                                data-name="<?= projectEscape($project['project_name'] ?? '') ?>"

                                                data-location="<?= projectEscape(trim(
                                                    (string) ($project['state_region'] ?? '')
                                                    . ' / '
                                                    . (string) ($project['township'] ?? ''),
                                                    ' /'
                                                )) ?>"
                                            >
                                                <?= projectEscape($projectT('delete')) ?>
                                            </button>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

    </div>

</div>

<!-- Delete Confirmation Modal -->

<div
    class="project-delete-modal-overlay"
    id="deleteProjectModal"
    hidden
>

    <div
        class="project-delete-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="deleteProjectModalTitle"
        aria-describedby="deleteProjectModalMessage"
    >

        <h2 id="deleteProjectModalTitle">

            <?= projectEscape($projectT('confirm_delete')) ?>

        </h2>

        <p
            class="project-delete-modal-message"
            id="deleteProjectModalMessage"
        >

            <?= projectEscape($projectT('confirm_message')) ?>

        </p>

        <div class="project-delete-details">

            <p>

                <strong>
                    <?= projectEscape($projectT('project_code')) ?>
                </strong>

                <span id="deleteProjectCode">-</span>

            </p>

            <p>

                <strong>
                    <?= projectEscape($projectT('project_name')) ?>
                </strong>

                <span id="deleteProjectName">-</span>

            </p>

            <p>

                <strong>
                    <?= projectEscape($projectT('location')) ?>
                </strong>

                <span id="deleteProjectLocation">-</span>

            </p>

        </div>

        <form
            method="POST"
            action="/projects/index.php"
            id="deleteProjectForm"
        >

            <input
                type="hidden"
                name="delete_project_id"
                id="deleteProjectId"
                value=""
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= projectEscape($csrfToken) ?>"
            >

            <div class="project-delete-modal-actions">

                <button
                    type="button"
                    class="project-delete-cancel"
                    id="cancelDeleteProject"
                >

                    <?= projectEscape($projectT('cancel')) ?>

                </button>

                <button
                    type="submit"
                    class="project-delete-confirm"
                >

                    <?= projectEscape($projectT('delete_project')) ?>

                </button>

            </div>

        </form>

    </div>

</div>

<!-- Delete Modal JavaScript -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    const modal = document.getElementById('deleteProjectModal');

    const cancelButton = document.getElementById('cancelDeleteProject');

    const deleteButtons = document.querySelectorAll('.project-delete-trigger');

    const projectId = document.getElementById('deleteProjectId');

    const projectCode = document.getElementById('deleteProjectCode');

    const projectName = document.getElementById('deleteProjectName');

    const projectLocation = document.getElementById('deleteProjectLocation');

    let previousFocus = null;

    function closeModal() {

        modal.hidden = true;

        if (previousFocus) {
            previousFocus.focus();
        }

    }

    deleteButtons.forEach(function (button) {

        button.addEventListener('click', function () {

            previousFocus = document.activeElement;

            projectId.value = button.dataset.id || '';

            projectCode.textContent = button.dataset.code || '-';

            projectName.textContent = button.dataset.name || '-';

            projectLocation.textContent = button.dataset.location || '-';

            modal.hidden = false;

            cancelButton.focus();

        });

    });

    cancelButton.addEventListener('click', closeModal);

    modal.addEventListener('click', function (event) {

        if (event.target === modal) {
            closeModal();
        }

    });

    document.addEventListener('keydown', function (event) {

        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }

    });

});
</script>

</body>
</html>
