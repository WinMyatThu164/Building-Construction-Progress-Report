<?php
declare(strict_types=1);

$currentPath = parse_url(
    $_SERVER['REQUEST_URI'] ?? '/',
    PHP_URL_PATH
) ?: '/';

$isActive = static function (string $path) use ($currentPath): bool {
    if ($path === '/dashboard.php') {
        return $currentPath === $path;
    }

    return str_starts_with($currentPath, $path);
};

?>

<link rel="stylesheet" href="/assets/css/unified-theme.css?v=20261211">

<aside class="sidebar">

    <!-- Brand -->
    <div class="brand">
        <div class="brand-logo">B</div>

        <div>
            <div class="brand-name">BCMS</div>
            <div class="brand-subtitle">
                BUILDING CONSTRUCTION PROGRESS REPORT
            </div>
        </div>
    </div>

    <!-- Dashboard -->
    <div class="menu-heading">
        <?= htmlspecialchars(__t('main_menu'), ENT_QUOTES, 'UTF-8') ?>
    </div>

    <nav class="nav-menu">

        <a href="/dashboard.php"
           class="nav-link <?= $isActive('/dashboard.php') ? 'active' : '' ?>">
            <span class="nav-icon">▦</span>
            <?= htmlspecialchars(__t('dashboard'), ENT_QUOTES, 'UTF-8') ?>
        </a>

    </nav>

    <!-- Information Management -->
    <div class="menu-heading">
        <?= htmlspecialchars(__t('data_management'), ENT_QUOTES, 'UTF-8') ?>
    </div>

    <nav class="nav-menu">

        <a href="/projects/index.php"
           class="nav-link <?= $isActive('/projects/') ? 'active' : '' ?>">
            <span class="nav-icon">▣</span>
            <?= htmlspecialchars(__t('projects'), ENT_QUOTES, 'UTF-8') ?>
        </a>

        <a href="/buildings/index.php"
           class="nav-link <?= $isActive('/buildings/') || $isActive('/floors/') ? 'active' : '' ?>">
            <span class="nav-icon">▤</span>
            <?= htmlspecialchars(__t('buildings'), ENT_QUOTES, 'UTF-8') ?>
        </a>

        <a href="/rooms/index.php"
           class="nav-link <?= $isActive('/rooms/') ? 'active' : '' ?>">
            <span class="nav-icon">▧</span>
            <?= htmlspecialchars(__t('rooms'), ENT_QUOTES, 'UTF-8') ?>
        </a>

    </nav>

    <!-- Progress Management -->
    <div class="menu-heading">
        <?= htmlspecialchars(__t('progress_management'), ENT_QUOTES, 'UTF-8') ?>
    </div>

    <nav class="nav-menu">

        <a href="/progress-reports/index.php"
           class="nav-link <?= $isActive('/progress-reports/') ? 'active' : '' ?>">
            <span class="nav-icon">▧</span>
            <?= htmlspecialchars(__t('progress_reports'), ENT_QUOTES, 'UTF-8') ?>
        </a>

        <a href="/progress-history/index.php"
           class="nav-link <?= $isActive('/progress-history/') ? 'active' : '' ?>">
            <span class="nav-icon">◷</span>
            <?= htmlspecialchars(__t('progress_history'), ENT_QUOTES, 'UTF-8') ?>
        </a>


        <a href="/reports/index.php"
           class="nav-link <?= $isActive('/reports/') ? 'active' : '' ?>">
            <span class="nav-icon">▥</span>
            <?= htmlspecialchars(__t('reports'), ENT_QUOTES, 'UTF-8') ?>
        </a>

    </nav>

    <!-- Location and System -->
    <div class="menu-heading">
        <?= htmlspecialchars(__t('system_menu'), ENT_QUOTES, 'UTF-8') ?>
    </div>

    <nav class="nav-menu">

        <a href="/maps/index.php"
           class="nav-link <?= $isActive('/maps/') ? 'active' : '' ?>">
            <span class="nav-icon">⌖</span>
            <?= htmlspecialchars(__t('location'), ENT_QUOTES, 'UTF-8') ?>
        </a>

        <a href="/logout.php" class="nav-link">
            <span class="nav-icon">⇥</span>
            <?= htmlspecialchars(__t('logout'), ENT_QUOTES, 'UTF-8') ?>
        </a>

    </nav>

    <!-- Language Switch -->
    <div class="language-switch" role="group"
         aria-label="<?= htmlspecialchars(__t('language'), ENT_QUOTES, 'UTF-8') ?>">

        <a href="/change-language.php?lang=my"
           class="<?= $language === 'my' ? 'active' : '' ?>"
           <?= $language === 'my' ? 'aria-current="page"' : '' ?>>
            <span class="language-code" aria-hidden="true">MY</span>
            <?= htmlspecialchars(__t('myanmar'), ENT_QUOTES, 'UTF-8') ?>
        </a>

        <a href="/change-language.php?lang=en"
           class="<?= $language === 'en' ? 'active' : '' ?>"
           <?= $language === 'en' ? 'aria-current="page"' : '' ?>>
            <span class="language-code" aria-hidden="true">EN</span>
            <?= htmlspecialchars(__t('english'), ENT_QUOTES, 'UTF-8') ?>
        </a>

    </div>

</aside>

<script>
window.BCMS_LANGUAGE = <?= json_encode($language) ?>;
</script>
<script src="/assets/js/translations.js" defer></script>
