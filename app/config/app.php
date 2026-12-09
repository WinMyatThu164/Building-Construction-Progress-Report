<?php
declare(strict_types=1);

define('APP_NAME', 'BCMS');
define('APP_URL', 'http://localhost:8080');
define('APP_ROOT', dirname(__DIR__, 2));

date_default_timezone_set('Asia/Yangon');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('BCMS_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

$supportedLanguages = ['my', 'en'];
$language = $_SESSION['language'] ?? 'my';
if (!in_array($language, $supportedLanguages, true)) {
    $language = 'my';
    $_SESSION['language'] = $language;
}

$translations = [
    'my' => [
        'main_menu' => 'ပင်မမီနူး',
        'dashboard' => 'Dashboard',
        'projects' => 'လုပ်ငန်းများ',
        'data_management' => 'အချက်အလက်စီမံခန့်ခွဲမှု',
        'refine' => 'Refine အချက်အလက်ပြုပြင်ခြင်း',
        'reports' => 'အစီရင်ခံစာနှင့် သုံးသပ်ချက်',
        'decisions' => 'စီမံခန့်ခွဲမှုဆုံးဖြတ်ချက်',
        'location_system' => 'တည်နေရာနှင့် စနစ်',
        'location' => 'လုပ်ငန်းတည်နေရာ',
        'logout' => 'ထွက်ရန်',
        'language' => 'ဘာသာစကား',
        'myanmar' => 'မြန်မာ',
        'english' => 'English',
        'project_detail' => 'လုပ်ငန်းအသေးစိတ်',
        'back' => 'နောက်သို့',
        'edit' => 'ပြင်ရန်',
        'delete' => 'ဖျက်ရန်',
        'workflow_title' => 'လုပ်ငန်းဆောင်ရွက်မှု အဆင့် ၄ ဆင့်',
        'next_stage' => 'နောက်အဆင့်သို့ ဆက်သွားမည်',
    ],
    'en' => [
        'main_menu' => 'Main Menu',
        'dashboard' => 'Dashboard',
        'projects' => 'Projects',
        'data_management' => 'Data Management',
        'refine' => 'Refine Data',
        'reports' => 'Reports & Analysis',
        'decisions' => 'Management Decisions',
        'location_system' => 'Location & System',
        'location' => 'Project Locations',
        'logout' => 'Logout',
        'language' => 'Language',
        'myanmar' => 'Myanmar',
        'english' => 'English',
        'project_detail' => 'Project Details',
        'back' => 'Back',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'workflow_title' => '4-Stage Project Workflow',
        'next_stage' => 'Proceed to Next Stage',
        'welcome' => 'Welcome',
        'dashboard_description' => 'Monitor project management statuses from here.',
        'total_projects' => 'Total Projects',
        'ongoing_projects' => 'Ongoing Projects',
        'completed_projects' => 'Completed Projects',
        'pending_decisions' => 'Pending Decisions',
        'quick_actions' => 'Quick Actions',
        'quick_actions_description' => 'Actions for project management',
        'add_project' => 'Add New Project',
        'project_list' => 'View Project List',
        'go_refine' => 'Go to Refine',
        'recent_projects' => 'Recently Added Projects',
        'recent_projects_description' => 'The 5 most recently registered projects',
        'view_all' => 'View All',
        'no_projects' => 'There are currently no project records.',
        'project_code' => 'Project Code',
        'project_name' => 'Project Name',
        'status' => 'Status',
        'completion' => 'Completion',
        'created_date' => 'Created Date',
    ],
];

function __t(string $key): string
{
    global $language, $translations;

    return $translations[$language][$key]
        ?? $translations['my'][$key]
        ?? $key;
}
