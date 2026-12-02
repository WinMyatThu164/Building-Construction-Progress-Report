<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/models/Project.php';
require_once __DIR__ . '/../../app/controllers/ProjectController.php';

AuthMiddleware::check();

$controller = new ProjectController($pdo);

function deleteEscape(mixed $value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $projectId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
}

if (!$projectId || $projectId < 1) {
    header('Location: /projects/index.php');
    exit;
}

$project = $controller->find((int)$projectId);

if (!$project) {
    header('Location: /projects/index.php?notfound=1');
    exit;
}

if (empty($_SESSION['project_delete_csrf'])) {
    $_SESSION['project_delete_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['project_delete_csrf'], $token)
    ) {
        $error = 'လုံခြုံရေးအတည်ပြုချက် မမှန်ကန်ပါ။';
    } else {

        try {

            $controller->delete((int)$projectId);

            unset($_SESSION['project_delete_csrf']);

            header('Location: /projects/index.php?deleted=1');
            exit;

        } catch (Throwable $e) {

            error_log('Project Delete Error: ' . $e->getMessage());

            $error = 'လုပ်ငန်းဖျက်ရာတွင် အမှားဖြစ်ပွားခဲ့ပါသည်။';
        }
    }
}

$adminName = deleteEscape($_SESSION['admin_name'] ?? 'Admin');

?>
<!DOCTYPE html>
<html lang="my">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>လုပ်ငန်းဖျက်ရန် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">

    <style>

        .delete-content {
            max-width: 850px;
            padding: 35px;
            margin: auto;
        }

        .delete-panel {
            background: white;
            border: 1px solid #e5e8ed;
            border-radius: 12px;
            padding: 35px;
            box-shadow: 0 5px 25px rgba(0,0,0,.035);
        }

        .delete-icon {
            width: 65px;
            height: 65px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: #fff0ef;
            color: #c0392b;
            font-size: 30px;
            margin-bottom: 20px;
        }

        .delete-warning {
            padding: 16px;
            background: #fff8e9;
            border-left: 4px solid #b89550;
            margin: 22px 0;
            font-size: 13px;
            line-height: 1.8;
        }

        .project-info {
            background: #f8f9fb;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
            line-height: 2;
            font-size: 13px;
        }

        .delete-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        .delete-actions button,
        .delete-actions a {
            padding: 12px 20px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
        }

        .confirm-delete {
            background: #c0392b;
            color: white;
        }

        .cancel-delete {
            background: #edf0f3;
            color: #333;
        }

    </style>

</head>

<body>

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">

            <div>
                <div class="page-heading">လုပ်ငန်းဖျက်ရန်</div>
                <div class="page-subtitle">
                    Delete Project
                </div>
            </div>

            <div class="admin-profile">
                <div class="avatar">A</div>

                <div>
                    <div class="admin-name"><?= $adminName ?></div>
                    <div class="admin-role">
                        Administrator Account
                    </div>
                </div>
            </div>

        </header>

        <main class="content delete-content">

            <div class="project-breadcrumb">
                <a href="/dashboard.php">Dashboard</a>
                <span>/</span>
                <a href="/projects/index.php">လုပ်ငန်းများ</a>
                <span>/</span>
                <strong>ဖျက်ရန်</strong>
            </div>

            <section class="delete-panel">

                <div class="delete-icon">!</div>

                <h2>ဤလုပ်ငန်းကို ဖျက်မှာ သေချာပါသလား။</h2>

                <p>
                    ဖျက်ပြီးသွားပါက ပြန်လည်ရယူရန် မဖြစ်နိုင်ပါ။
                </p>

                <?php if ($error !== ''): ?>
                    <div class="form-alert error-alert">
                        <?= deleteEscape($error) ?>
                    </div>
                <?php endif; ?>

                <div class="project-info">

                    <div>
                        <strong>လုပ်ငန်းကုဒ် :</strong>
                        <?= deleteEscape($project['project_code']) ?>
                    </div>

                    <div>
                        <strong>လုပ်ငန်းအမည် :</strong>
                        <?= deleteEscape($project['project_name']) ?>
                    </div>

                    <div>
                        <strong>အမျိုးအစား :</strong>
                        <?= deleteEscape($project['work_category']) ?>
                    </div>

                    <div>
                        <strong>ဘဏ္ဍာနှစ် :</strong>
                        <?= deleteEscape($project['fiscal_year']) ?>
                    </div>

                </div>

                <div class="delete-warning">
                    <strong>သတိပြုရန်</strong><br>
                    Database Foreign Key တွင် ON DELETE CASCADE
                    သတ်မှတ်ထားပါက ဆက်စပ် Budget၊ Developer၊
                    Review၊ Decision နှင့် အခြားဆက်စပ်မှတ်တမ်းများပါ
                    ဖျက်သိမ်းနိုင်ပါသည်။
                </div>

                <form method="POST">

                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int)$projectId ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= deleteEscape($_SESSION['project_delete_csrf']) ?>"
                    >

                    <div class="delete-actions">

                        <a
                            href="/projects/show.php?id=<?= (int)$projectId ?>"
                            class="cancel-delete"
                        >
                            မဖျက်တော့ပါ
                        </a>

                        <button
                            type="submit"
                            class="confirm-delete"
                        >
                            လုပ်ငန်းကို ဖျက်မည်
                        </button>

                    </div>

                </form>

            </section>

        </main>

    </div>

</div>

</body>
</html>
