<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../app/models/Project.php';

AuthMiddleware::check();

$projectModel = new Project($pdo);

$mapProjects = $projectModel->getAllWithCoordinates();

$adminName = htmlspecialchars(
    $_SESSION['admin_name'] ?? 'Admin',
    ENT_QUOTES,
    'UTF-8'
);

$projectCount = count($mapProjects);

$projectsJson = json_encode(
    $mapProjects,
    JSON_HEX_TAG |
    JSON_HEX_APOS |
    JSON_HEX_AMP |
    JSON_HEX_QUOT |
    JSON_THROW_ON_ERROR
);

$statusLabels = [
    'planned' => 'စီစဉ်ဆဲ',
    'ongoing' => 'ဆောင်ရွက်ဆဲ',
    'completed' => 'ပြီးစီး',
    'on_hold' => 'ယာယီရပ်ဆိုင်း',
    'cancelled' => 'ပယ်ဖျက်'
];
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>လုပ်ငန်းတည်နေရာမြေပုံ | BCMS</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css?v=20261209-blue">
    <link rel="stylesheet" href="/assets/css/maps.css?v=20261209-planned-purple">

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >
</head>
<body class="dashboard-page maps-page">

<div class="app-layout">

    <?php require APP_ROOT . '/resources/views/layouts/sidebar.php'; ?>

    <div class="main-wrapper">

        <header class="topbar">
            <div class="page-heading">
                <h1>လုပ်ငန်းတည်နေရာမြေပုံ</h1>
                <p class="page-subtitle">
                    စီမံကိန်းလုပ်ငန်းများ၏ တည်နေရာကို မြေပုံပေါ်တွင် ကြည့်ရှုနိုင်ပါသည်။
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

        <main class="content maps-content">

            <section class="maps-summary">
                <div class="maps-summary-text">
                    <span class="maps-summary-label">မြေပုံတွင် ဖော်ပြထားသော လုပ်ငန်းများ</span>
                    <strong><?= $projectCount ?></strong>
                </div>

                <div class="maps-summary-note">
                    တည်နေရာအချက်အလက် ရှိသောလုပ်ငန်းများကိုသာ ဖော်ပြထားပါသည်။
                </div>
            </section>

            <section class="maps-panel">

                <div class="maps-panel-header">
                    <div>
                        <h2>စီမံကိန်းတည်နေရာများ</h2>
                        <p>Marker ကို နှိပ်ပြီး လုပ်ငန်းအချက်အလက်များ ကြည့်ရှုနိုင်ပါသည်။</p>
                    </div>

                    <button
                        type="button"
                        class="maps-reset-button"
                        id="resetMapView"
                    >
                        Myanmar View
                    </button>
                </div>

                <div class="maps-legend">
                    <span><i class="legend-dot planned"></i> စီစဉ်ဆဲ</span>
                    <span><i class="legend-dot ongoing"></i> ဆောင်ရွက်ဆဲ</span>
                    <span><i class="legend-dot completed"></i> ပြီးစီး</span>
                    <span><i class="legend-dot on-hold"></i> ယာယီရပ်ဆိုင်း</span>
                    <span><i class="legend-dot cancelled"></i> ပယ်ဖျက်</span>
                </div>

                <?php if ($projectCount > 0): ?>
                    <div
                        id="projectMap"
                        class="project-map"
                        role="application"
                        aria-label="စီမံကိန်းတည်နေရာမြေပုံ"
                    ></div>
                <?php else: ?>
                    <div class="maps-empty-state">
                        <h3>မြေပုံတွင် ပြသရန် လုပ်ငန်းမရှိသေးပါ။</h3>
                        <p>
                            လုပ်ငန်းများတွင် Latitude နှင့် Longitude
                            အချက်အလက်များ ထည့်သွင်းထားကြောင်း စစ်ဆေးပါ။
                        </p>
                    </div>
                <?php endif; ?>

            </section>

            <p class="maps-attribution-note">
                မြေပုံအချက်အလက် © OpenStreetMap contributors
            </p>

        </main>
    </div>
</div>

<script>
    window.BCMS_PROJECTS = <?= $projectsJson ?>;
    window.BCMS_STATUS_LABELS = <?= json_encode(
        $statusLabels,
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_AMP |
        JSON_HEX_QUOT |
        JSON_THROW_ON_ERROR
    ) ?>;
</script>

<script
    src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""
></script>
<script src="/assets/js/maps.js?v=20261209-planned-purple"></script>

</body>
</html>
