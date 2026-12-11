<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/controllers/ProjectController.php';

AuthMiddleware::check();

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    exit('Method Not Allowed');
}

$projectController = new ProjectController($pdo);

function projectDeleteEscape(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$projectId = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT)
    : filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$projectId || $projectId <= 0) {
    header('Location: /projects/index.php');
    exit;
}

$project = $projectController->find($projectId);

if ($project === null) {
    header('Location: /projects/index.php');
    exit;
}

$adminName = projectDeleteEscape(
    $_SESSION['admin_name'] ?? 'Admin'
);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $csrfValue = isset($_POST['csrf_token'])
            && is_string($_POST['csrf_token'])
                ? $_POST['csrf_token']
                : null;

        $projectController->delete(
            (int) $projectId,
            $csrfValue
        );

        header('Location: /projects/index.php?deleted=1');
        exit;

    } catch (RuntimeException $exception) {
        $errors[] = 'ဆက်စပ်အချက်အလက်များ ရှိနေသောကြောင့် ဤစီမံကိန်းကို ဖျက်၍မရပါ။';

    } catch (InvalidArgumentException $exception) {
        $errors[] = 'တောင်းဆိုမှု မမှန်ကန်ပါ။ ပြန်လည်စစ်ဆေးပေးပါ။';

    } catch (Throwable $exception) {
        error_log('Project deletion failed: ' . $exception->getMessage());
        $errors[] = 'စနစ်ပိုင်းဆိုင်ရာ အမှားတစ်ခု ဖြစ်ပွားနေပါသည်။';
    }
}

$csrfToken = csrfToken();
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>စီမံကိန်း ဖျက်သိမ်းရန် | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">
    <link rel="stylesheet" href="/assets/css/projects.css">
</head>
<body class="dashboard-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div class="page-heading">
                <h1>စီမံကိန်း ဖျက်သိမ်းရန်</h1>
                <p class="page-subtitle">
                    စီမံကိန်းဖျက်သိမ်းမှုကို အတည်ပြုပါ။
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
                <span>ဖျက်သိမ်းရန်</span>
            </div>

            <section class="project-form-panel">

                <div class="form-panel-header">
                    <h2>စီမံကိန်း ဖျက်သိမ်းမှု အတည်ပြုခြင်း</h2>
                    <p>ဖျက်သိမ်းမည့် စီမံကိန်းအချက်အလက်များကို စစ်ဆေးပါ။</p>
                </div>

                <?php if ($errors !== []): ?>
                    <div class="form-alert error-alert" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <p><?= projectDeleteEscape($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div style="padding: 24px; background: #fff7ed; border: 1px solid #fed7aa; border-radius: 10px; margin-bottom: 24px;">
                    <h3 style="color: #c2410c; margin-top: 0;">
                        သတိပေးချက်
                    </h3>
                    <p style="color: #9a3412; margin-bottom: 0;">
                        ဤစီမံကိန်းကို ဖျက်သိမ်းရန် သေချာပါသလား။
                        လုပ်ဆောင်ချက်ကို ပြန်လည်ပြင်ဆင်၍မရနိုင်ပါ။
                    </p>
                </div>

                <div class="form-grid">

                    <div class="form-group">
                        <label>စီမံကိန်း Code</label>
                        <input
                            type="text"
                            value="<?= projectDeleteEscape($project['project_code'] ?? '') ?>"
                            readonly
                        >
                    </div>

                    <div class="form-group">
                        <label>စီမံကိန်းအမည်</label>
                        <input
                            type="text"
                            value="<?= projectDeleteEscape($project['project_name'] ?? '') ?>"
                            readonly
                        >
                    </div>

                    <div class="form-group">
                        <label>တိုင်းဒေသကြီး / ပြည်နယ်</label>
                        <input
                            type="text"
                            value="<?= projectDeleteEscape($project['state_region'] ?? '') ?>"
                            readonly
                        >
                    </div>

                    <div class="form-group">
                        <label>မြို့နယ်</label>
                        <input
                            type="text"
                            value="<?= projectDeleteEscape($project['township'] ?? '') ?>"
                            readonly
                        >
                    </div>

                </div>

                <form
                    method="POST"
                    action="/projects/delete.php"
                    onsubmit="return confirm('ဤစီမံကိန်းကို အပြီးတိုင် ဖျက်သိမ်းရန် သေချာပါသလား။');"
                >
                    <input
                        type="hidden"
                        name="id"
                        value="<?= (int) $projectId ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= projectDeleteEscape($csrfToken) ?>"
                    >

                    <div class="wizard-actions">

                        <a
                            href="/projects/show.php?id=<?= (int) $projectId ?>"
                            class="btn-cancel"
                        >
                            မဖျက်တော့ပါ
                        </a>

                        <button
                            type="submit"
                            class="btn-submit"
                            style="background: #dc2626; border-color: #dc2626;"
                        >
                            စီမံကိန်း ဖျက်သိမ်းရန်
                        </button>

                    </div>
                </form>

            </section>

        </main>
    </div>
</div>

</body>
</html>
