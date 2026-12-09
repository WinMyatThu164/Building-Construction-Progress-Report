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
    <title>BCMS</title>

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
            padding: 32px;
            font-family: Inter, "Noto Sans Myanmar", "Myanmar Text", Arial, sans-serif;
            color: #172b45;
            background: linear-gradient(135deg, #edf6ff 0%, #dcecff 100%);
            position: relative;
            isolation: isolate;
        }

        body::before,
        body::after {
            content: "";
            position: fixed;
            z-index: -1;
            pointer-events: none;
        }

        body::before {
            width: 440px;
            height: 440px;
            top: -225px;
            right: -85px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .52);
        }

        body::after {
            width: 520px;
            height: 260px;
            left: -210px;
            bottom: -155px;
            border-radius: 50%;
            background: rgba(191, 219, 254, .42);
        }

        .login-card {
            width: 100%;
            max-width: 820px;
            min-height: 520px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            overflow: hidden;
            background: #fff;
            border: 1px solid rgba(255, 255, 255, .9);
            border-radius: 19px;
            box-shadow:
                0 1px 0 rgba(255, 255, 255, .95) inset,
                0 20px 55px rgba(30, 83, 145, .19);
        }

        .brand-panel {
            min-height: 520px;
            position: relative;
            overflow: hidden;
            display: grid;
            place-items: center;
            background: linear-gradient(160deg, #8bc9f6, #d9f0ff 70%);
        }

        .brand-illustration {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
        }

        .brand-lockup {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            flex-direction: column;
            margin-top: -28px;
            color: #07508c;
            text-shadow: 0 2px 8px rgba(255, 255, 255, .56);
        }

        .brand-symbol {
            width: 106px;
            height: 94px;
            margin-bottom: 4px;
        }

        .brand-name {
            font-size: 47px;
            line-height: 1;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .brand-caption {
            margin-top: 11px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.15px;
            text-transform: uppercase;
        }

        .login-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 42px 38px;
            background: rgba(255, 255, 255, .97);
        }

        .login-content {
            width: 100%;
            max-width: 350px;
        }

        .logo {
            display: grid;
            place-items: center;
            width: 78px;
            height: 78px;
            margin: 0 auto 16px;
            border: 1px solid rgba(255, 255, 255, .5);
            border-radius: 21px;
            background: linear-gradient(145deg, #14a8e8, #0879cf);
            box-shadow:
                0 1px 0 rgba(255, 255, 255, .35) inset,
                0 5px 12px rgba(0, 112, 190, .24);
            color: #ffffff;
            font-size: 22px;
            font-weight: 800;
        }

        h2 {
            margin: 0;
            text-align: center;
            color: #142a42;
            font-size: 23px;
            line-height: 1.55;
        }

        .subtitle {
            text-align: center;
            color: #718198;
            font-size: 13px;
            line-height: 1.8;
            margin: 8px 0 28px;
        }

        label {
            display: block;
            margin: 16px 0 8px;
            font-size: 13px;
            font-weight: 700;
            color: #263d56;
        }

        .input-wrap {
            position: relative;
        }

        .input-icon {
            position: absolute;
            top: 50%;
            left: 14px;
            width: 19px;
            height: 19px;
            color: #718198;
            transform: translateY(-50%);
            pointer-events: none;
        }

        .input-wrap input {
            width: 100%;
            height: 46px;
            padding: 0 14px 0 43px;
            border: 1px solid #d6dee7;
            border-radius: 10px;
            background: #fff;
            color: #172b45;
            font: inherit;
            font-size: 14px;
            transition: border-color .2s, box-shadow .2s, background-color .2s;
        }

        .input-wrap input::placeholder {
            color: #a0a9b5;
        }

        .input-wrap input:focus {
            outline: none;
            border-color: #1598dc;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(21, 152, 220, .14);
        }

        .input-wrap.password input {
            padding-right: 48px;
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 7px;
            width: 34px;
            height: 34px;
            min-height: 0;
            display: grid;
            place-items: center;
            padding: 0;
            margin: 0;
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: #718198;
            cursor: pointer;
            transform: translateY(-50%);
            box-shadow: none;
        }

        .password-toggle:hover {
            background: #eef7fc;
            color: #0879cf;
            transform: translateY(-50%);
            box-shadow: none;
        }

        .password-toggle:focus-visible {
            outline: 2px solid #1598dc;
            outline-offset: 1px;
        }

        .password-toggle svg {
            width: 19px;
            height: 19px;
        }

        button {
            width: 100%;
            min-height: 49px;
            margin-top: 19px;
            padding: 12px 16px;
            border: 1px solid #0879cf;
            border-radius: 10px;
            background: linear-gradient(180deg, #0ba4e6, #087bd0);
            color: white;
            font: inherit;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            box-shadow:
                0 1px 0 rgba(255, 255, 255, .24) inset,
                0 3px 8px rgba(0, 112, 190, .2);
            transition: transform .18s, box-shadow .18s, background .18s;
        }

        .submit-button:hover {
            transform: translateY(-1px);
            background: linear-gradient(180deg, #078fd4, #066bb8);
            box-shadow: 0 5px 12px rgba(0, 112, 190, .25);
        }

        .submit-button:focus-visible {
            outline: 3px solid rgba(21, 152, 220, .3);
            outline-offset: 3px;
        }

        .error {
            margin-bottom: 18px;
            padding: 12px 14px;
            color: #a52834;
            background: #fce8e9;
            border: 1px solid #f5c2c7;
            border-radius: 9px;
            font-size: 13px;
            line-height: 1.6;
        }

        @media (max-width: 700px) {
            body {
                padding: 18px;
            }

            .login-card {
                max-width: 440px;
                min-height: 0;
                grid-template-columns: 1fr;
            }

            .brand-panel {
                min-height: 145px;
            }

            .brand-illustration {
                object-position: center 63%;
            }

            .brand-lockup {
                flex-direction: row;
                gap: 10px;
                margin: 0;
            }

            .brand-symbol {
                width: 49px;
                height: 45px;
                margin: 0;
            }

            .brand-name {
                font-size: 31px;
            }

            .brand-caption {
                display: none;
            }

            .login-panel {
                padding: 30px 28px 34px;
            }
        }

        @media (max-width: 420px) {
            body {
                padding: 12px;
            }

            .login-card {
                border-radius: 15px;
            }

            .brand-panel {
                min-height: 118px;
            }

            .login-panel {
                padding: 25px 20px 28px;
            }

            h2 {
                font-size: 20px;
            }
        }
    </style>
</head>

<body>

<div class="login-card">

    <aside class="brand-panel" aria-label="BCMS">
        <svg class="brand-illustration" viewBox="0 0 520 620" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <defs>
                <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#8ec9f4"/>
                    <stop offset="1" stop-color="#e6f6ff"/>
                </linearGradient>
                <linearGradient id="tower" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#c5e8fb"/>
                    <stop offset="1" stop-color="#6eb7e8"/>
                </linearGradient>
            </defs>
            <rect width="520" height="620" fill="url(#sky)"/>
            <g fill="#fff" opacity=".34">
                <path d="M-20 174c6-25 34-33 53-18 10-28 51-29 63 0 26-10 48 7 48 28H-20z"/>
                <path d="M358 154c7-21 34-26 49-11 13-27 53-24 61 5 24-7 46 8 47 29H350z"/>
            </g>
            <g fill="#a9d8f4" opacity=".66">
                <path d="M0 432h48v-89h38v89h24V385h54v-72h33v119h28v-95h46v95h20V350h55v82h28v-50h40v50h40v-91h43v279H0z"/>
            </g>
            <g fill="#d9effc" stroke="#90c8ed" stroke-width="2">
                <path d="M265 350h132v270H265z"/>
                <path d="M245 350l84-54 88 54z"/>
                <path d="M386 328h80v292h-80z"/>
                <path d="M374 328l50-38 49 38z"/>
            </g>
            <g fill="#79b9e5" opacity=".86">
                <path d="M283 374h21v28h-21zm39 0h21v28h-21zm39 0h21v28h-21zm-78 48h21v28h-21zm39 0h21v28h-21zm39 0h21v28h-21zm-78 48h21v28h-21zm39 0h21v28h-21zm39 0h21v28h-21z"/>
                <path d="M400 350h17v24h-17zm32 0h17v24h-17zm-32 43h17v24h-17zm32 0h17v24h-17zm-32 43h17v24h-17zm32 0h17v24h-17z"/>
            </g>
            <g fill="none" stroke="#267db9" stroke-width="4" opacity=".7">
                <path d="M319 286V118m-14 168h31m-17-168h178m-178 0-90 32h268m-178-32 60 32m-60-32-54 32m128-32-46 32m-90-32 9 32m90-32-9 32m90-32-9 32m-175 0v34m-60-34v20m264-20v17"/>
                <path d="M218 150v103m102-82v83m59-83v74m62-74v61"/>
                <path d="M314 118l5-22 6 22m-12 0h12"/>
            </g>
            <g fill="#0b64a4" opacity=".9">
                <path d="M92 360h54v112H92z"/>
                <path d="M101 360l18-25 19 25z"/>
                <path d="M150 386h43v86h-43z"/>
                <path d="M160 386l12-18 12 18z"/>
            </g>
            <g fill="#eaf7ff" opacity=".75">
                <path d="M103 378h9v12h-9zm20 0h9v12h-9zm-20 23h9v12h-9zm20 0h9v12h-9zm38 5h8v11h-8zm15 0h8v11h-8zm-15 20h8v11h-8zm15 0h8v11h-8z"/>
            </g>
            <path d="M0 521c104-27 182 18 274 23 89 5 153-40 246-55v131H0z" fill="#36a2df"/>
            <path d="M0 548c106-20 183 32 282 34 88 2 152-37 238-48v86H0z" fill="#087ac4"/>
            <path d="M0 582c91-7 156 30 242 34H0z" fill="#075a9c"/>
        </svg>

        <div class="brand-lockup">
            <svg class="brand-symbol" viewBox="0 0 120 100" aria-hidden="true">
                <path d="M8 62 47 26l39 36" fill="none" stroke="#07508c" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M34 52v32h29V52" fill="#fff" opacity=".92"/>
                <path d="M72 40h16v44H72zM91 20h18v64H91z" fill="#0874bd"/>
                <path d="M77 49h6v8h-6zm0 14h6v8h-6zm20-32h6v9h-6zm0 15h6v9h-6zm0 15h6v9h-6z" fill="#dff3ff"/>
            </svg>
            <div class="brand-name">BCMS</div>
            <div class="brand-caption">Project Management System</div>
        </div>
    </aside>

    <main class="login-panel">
        <div class="login-content">
            <div class="logo">BCMS</div>
            <p class="subtitle">
                အဆောက်အဦး နှင့် လုပ်ငန်းစီမံခန့်ခွဲမှုစနစ်
            </p>

            <?php if ($error !== ''): ?>
                <div class="error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form action="/auth/login-process.php" method="POST">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"
                >

                <label for="username">အသုံးပြုသူအမည်</label>
                <div class="input-wrap">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M5 20v-1.5a7 7 0 0 1 14 0V20z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                    </svg>
                    <input
                        id="username"
                        type="text"
                        name="username"
                        placeholder="အသုံးပြုသူအမည်"
                        required
                        autocomplete="username"
                    >
                </div>

                <label for="password">စကားဝှက်</label>
                <div class="input-wrap password">
                    <svg class="input-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <rect x="5" y="10" width="14" height="11" rx="2" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M8 10V7a4 4 0 1 1 8 0v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        <path d="M12 14v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="စကားဝှက်"
                        required
                        autocomplete="current-password"
                    >
                    <button
                        class="password-toggle"
                        type="button"
                        aria-label="Show password"
                        aria-pressed="false"
                    >
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.8"/>
                            <circle cx="12" cy="12" r="2.5" stroke="currentColor" stroke-width="1.8"/>
                        </svg>
                    </button>
                </div>

                <button class="submit-button" type="submit">ဝင်ရောက်မည်</button>
            </form>
        </div>
    </main>

</div>

<script>
window.BCMS_LANGUAGE = <?= json_encode($language) ?>;

const passwordInput = document.getElementById('password');
const passwordToggle = document.querySelector('.password-toggle');

passwordToggle.addEventListener('click', function () {
    const showPassword = passwordInput.type === 'password';
    passwordInput.type = showPassword ? 'text' : 'password';
    passwordToggle.setAttribute('aria-pressed', String(showPassword));
    passwordToggle.setAttribute(
        'aria-label',
        showPassword ? 'Hide password' : 'Show password'
    );
});
</script>
<script src="/assets/js/translations.js" defer></script>
</body>
</html>
