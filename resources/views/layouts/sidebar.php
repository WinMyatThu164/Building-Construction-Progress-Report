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

<aside class="sidebar">

    <!-- Brand -->
    <div class="brand">
        <div class="brand-logo">B</div>

        <div>
            <div class="brand-name">BCMS</div>
            <div class="brand-subtitle">
                PROJECT MANAGEMENT SYSTEM
            </div>
        </div>
    </div>

    <!-- Main Menu -->
    <div class="menu-heading">ပင်မမီနူး</div>

    <nav class="nav-menu">

        <a href="/dashboard.php"
           class="nav-link <?= $isActive('/dashboard.php') ? 'active' : '' ?>">
            <span class="nav-icon">▦</span>
            Dashboard
        </a>

        <a href="/projects/index.php"
           class="nav-link <?= $isActive('/projects/') ? 'active' : '' ?>">
            <span class="nav-icon">▣</span>
            လုပ်ငန်းများ
        </a>

    </nav>

    <!-- Review and Analysis -->
    <div class="menu-heading">
        စစ်ဆေးခြင်းနှင့် သုံးသပ်ခြင်း
    </div>

    <nav class="nav-menu">

        <a href="/reviews/index.php"
           class="nav-link <?= $isActive('/reviews/') ? 'active' : '' ?>">
            <span class="nav-icon">✓</span>
            အချက်အလက်စစ်ဆေးခြင်း
        </a>

        <a href="/reports/index.php"
           class="nav-link <?= $isActive('/reports/') ? 'active' : '' ?>">
            <span class="nav-icon">▤</span>
            အစီရင်ခံစာနှင့် သုံးသပ်ချက်
        </a>

        <a href="/decisions/index.php"
           class="nav-link <?= $isActive('/decisions/') ? 'active' : '' ?>">
            <span class="nav-icon">⚖</span>
            စီမံခန့်ခွဲမှုဆုံးဖြတ်ချက်
        </a>

    </nav>

    <!-- Location and System -->
    <div class="menu-heading">
        တည်နေရာနှင့် စနစ်
    </div>

    <nav class="nav-menu">

        <a href="/maps/index.php"
           class="nav-link <?= $isActive('/maps/') ? 'active' : '' ?>">
            <span class="nav-icon">⌖</span>
            လုပ်ငန်းတည်နေရာ
        </a>

        <a href="/logout.php" class="nav-link">
            <span class="nav-icon">⇥</span>
            ထွက်ရန်
        </a>

    </nav>

</aside>
