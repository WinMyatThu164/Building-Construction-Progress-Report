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
        $deleteError = 'ဆက်စပ်အချက်အလက်များ ရှိနေခြင်း သို့မဟုတ် CSRF အမှားကြောင့် ဖျက်၍မရပါ။';
    } catch (InvalidArgumentException $exception) {
        $deleteError = 'တောင်းဆိုမှု မမှန်ကန်ပါ။';
    } catch (Throwable $exception) {
        error_log('Project deletion failed: ' . $exception->getMessage());
        $deleteError = 'စနစ်ပိုင်းဆိုင်ရာ အမှားတစ်ခု ဖြစ်ပွားနေပါသည်။';
    }
}

if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $deleteSuccess = 'စီမံကိန်းကို အောင်မြင်စွာ ဖျက်ပြီးပါပြီ။';
}

$csrfToken = csrfToken();
$projects = $projectController->index();

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $searchTerm = strtolower($search);

    $projects = array_filter($projects, static function (array $project) use ($searchTerm): bool {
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
    });

    $projects = array_values($projects);
}

$statusLabels = [
    'planning' => 'စီစဉ်ဆဲ',
    'ongoing' => 'ဆောင်ရွက်ဆဲ',
    'completed' => 'ပြီးစီး',
    'on_hold' => 'ယာယီရပ်ဆိုင်း',
    'cancelled' => 'ပယ်ဖျက်'
];

$adminName = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

function projectEscape(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>စီမံကိန်းများ | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects-list.css">
    <link rel="stylesheet" href="/assets/css/project-delete-modal.css?v=1">
</head>
<body class="dashboard-page projects-list-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div class="page-heading">
                <h1>စီမံကိန်းများ</h1>
                <p class="page-subtitle">
                    ဆောက်လုပ်ရေးစီမံကိန်းများ၏ အချက်အလက်များကို စီမံခန့်ခွဲရန်။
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

        <main class="content projects-list-content">

            <section class="projects-list-panel">

                <?php if ($deleteError !== ''): ?>
                    <div class="delete-alert delete-alert-error" role="alert">
                        <?= projectEscape($deleteError) ?>
                    </div>
                <?php endif; ?>

                <?php if ($deleteSuccess !== ''): ?>
                    <div class="delete-alert delete-alert-success" role="status">
                        <?= projectEscape($deleteSuccess) ?>
                    </div>
                <?php endif; ?>

                <div class="projects-list-header">
                    <div>
                        <h2>စီမံကိန်းစာရင်း</h2>
                        <p>မှတ်ပုံတင်ထားသော စီမံကိန်းများအားလုံး</p>
                    </div>

                    <div class="project-total">
                        စုစုပေါင်း
                        <strong><?= count($projects) ?></strong>
                    </div>
                </div>

                <form method="GET" action="/projects/index.php" class="project-search-form">
                    <input
                        type="search"
                        name="search"
                        value="<?= projectEscape($search) ?>"
                        placeholder="စီမံကိန်းအမည်၊ Code၊ တည်နေရာဖြင့် ရှာဖွေရန်..."
                    >

                    <button type="submit">ရှာဖွေရန်</button>

                    <?php if ($search !== ''): ?>
                        <a href="/projects/index.php" class="clear-search">ပြန်လည်ရှင်းလင်းရန်</a>
                    <?php endif; ?>
                </form>

                <div class="projects-table-wrapper">
                    <table class="projects-table">
                        <thead>
                            <tr>
                                <th>စဉ်</th>
                                <th>စီမံကိန်း Code</th>
                                <th>စီမံကိန်းအမည်</th>
                                <th>တိုင်းဒေသကြီး / ပြည်နယ်</th>
                                <th>မြို့နယ်</th>
                                <th>ဘဏ္ဍာနှစ်</th>
                                <th>ဦးစီးဌာန</th>
                                <th>အဆောက်အအုံ</th>
                                <th>အခြေအနေ</th>
                                <th>လုပ်ဆောင်ချက်</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (empty($projects)): ?>
                                <tr>
                                    <td colspan="10" class="empty-table">
                                        <?= $search !== ''
                                            ? 'ရှာဖွေမှုနှင့် ကိုက်ညီသော စီမံကိန်းမရှိပါ။'
                                            : 'စီမံကိန်းစာရင်း မရှိသေးပါ။' ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($projects as $index => $project): ?>
                                    <?php
                                    $status = $project['project_status'] ?? 'planning';
                                    $statusLabel = $statusLabels[$status] ?? $status;
                                    ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td class="project-code">
                                            <?= projectEscape($project['project_code']) ?>
                                        </td>
                                        <td class="project-name">
                                            <?= projectEscape($project['project_name']) ?>
                                        </td>
                                        <td><?= projectEscape($project['state_region']) ?></td>
                                        <td><?= projectEscape($project['township']) ?></td>
                                        <td><?= projectEscape($project['fiscal_year']) ?></td>
                                        <td><?= projectEscape($project['department_name']) ?></td>
                                        <td class="building-count">
                                            <?= (int) ($project['building_count'] ?? 0) ?>
                                        </td>
                                        <td>
                                            <span class="project-status status-<?= projectEscape($status) ?>">
                                                <?= projectEscape($statusLabel) ?>
                                            </span>
                                        </td>
                                        <td class="project-actions">
                                            <a href="/projects/show.php?id=<?= (int) $project['id'] ?>" class="btn-view">ကြည့်ရန်</a>
                                            <a href="/projects/edit.php?id=<?= (int) $project['id'] ?>" class="btn-edit">ပြင်ရန်</a>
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
                                                ဖျက်ရန်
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

<div class="project-delete-modal-overlay" id="deleteProjectModal" hidden>
    <div
        class="project-delete-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="deleteProjectModalTitle"
        aria-describedby="deleteProjectModalMessage"
    >
        <h2 id="deleteProjectModalTitle">ဖျက်ရန် အတည်ပြုပါ</h2>
        <p class="project-delete-modal-message" id="deleteProjectModalMessage">
            ဤစီမံကိန်းကို ဖျက်မှာ သေချာပါသလား။
        </p>

        <div class="project-delete-details">
            <p>
                <strong>စီမံကိန်း Code</strong>
                <span id="deleteProjectCode">-</span>
            </p>
            <p>
                <strong>စီမံကိန်းအမည်</strong>
                <span id="deleteProjectName">-</span>
            </p>
            <p>
                <strong>တည်နေရာ</strong>
                <span id="deleteProjectLocation">-</span>
            </p>
        </div>

        <form method="POST" action="/projects/index.php" id="deleteProjectForm">
            <input type="hidden" name="delete_project_id" id="deleteProjectId" value="">
            <input type="hidden" name="csrf_token" value="<?= projectEscape($csrfToken) ?>">

            <div class="project-delete-modal-actions">
                <button type="button" class="project-delete-cancel" id="cancelDeleteProject">
                    မဖျက်တော့ပါ
                </button>
                <button type="submit" class="project-delete-confirm">
                    စီမံကိန်း ဖျက်ရန်
                </button>
            </div>
        </form>
    </div>
</div>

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
