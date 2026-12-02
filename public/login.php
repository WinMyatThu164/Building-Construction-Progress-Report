<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/config/app.php';
require_once __DIR__ . '/../app/helpers/csrf.php';
require_once __DIR__ . '/../app/middleware/AuthMiddleware.php';

AuthMiddleware::guest();

$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="my">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ဝင်ရောက်ရန် | BCMS</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: Arial, sans-serif;
            background: #f5f6f8;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 40px;
            border-radius: 14px;
            box-shadow: 0 8px 35px rgba(0,0,0,.08);
        }

        .logo {
            text-align: center;
            color: #b89545;
            font-size: 32px;
            font-weight: bold;
        }

        h2 {
            text-align: center;
            color: #263244;
        }

        .subtitle {
            text-align: center;
            color: #777;
            font-size: 13px;
            margin-bottom: 30px;
        }

        label {
            display: block;
            margin: 15px 0 8px;
            font-weight: bold;
            color: #394456;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 15px;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border: none;
            border-radius: 7px;
            background: #b89545;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #a17e32;
        }

        .error {
            padding: 12px;
            color: #a52834;
            background: #fce8e9;
            border-radius: 7px;
            font-size: 14px;
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="logo">BCMS</div>

    <h2>စနစ်အတွင်း ဝင်ရောက်ရန်</h2>

    <p class="subtitle">
        အဆောက်အဦနှင့် လုပ်ငန်းစီမံခန့်ခွဲမှုစနစ်
    </p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form action="/auth/login-process.php" method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
        >

        <label>အသုံးပြုသူအမည်</label>

        <input
            type="text"
            name="username"
            required
            autocomplete="username"
        >

        <label>စကားဝှက်</label>

        <input
            type="password"
            name="password"
            required
            autocomplete="current-password"
        >

        <button type="submit">ဝင်ရောက်မည်</button>

    </form>

</div>

</body>
</html>
