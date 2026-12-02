<?php
declare(strict_types=1);

require_once __DIR__ . '/../../app/config/app.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/helpers/csrf.php';
require_once __DIR__ . '/../../app/controllers/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /login.php');
    exit;
}

// CSRF Token စစ်ဆေးခြင်း
if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    $_SESSION['login_error'] = 'တောင်းဆိုမှု မမှန်ကန်ပါ။ ပြန်လည်ကြိုးစားပါ။';
    header('Location: /login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['login_error'] = 'အသုံးပြုသူအမည်နှင့် စကားဝှက် ဖြည့်သွင်းပါ။';
    header('Location: /login.php');
    exit;
}

try {
    $auth = new AuthController($pdo);

    if ($auth->login($username, $password)) {
        header('Location: /dashboard.php');
        exit;
    }

    $_SESSION['login_error'] = 'အသုံးပြုသူအမည် သို့မဟုတ် စကားဝှက် မှားယွင်းနေပါသည်။';

} catch (Throwable $e) {
    error_log('BCMS Login Error: ' . $e->getMessage());

    $_SESSION['login_error'] = 'စနစ်အတွင်း အမှားတစ်ခု ဖြစ်ပွားနေပါသည်။';
}

header('Location: /login.php');
exit;
