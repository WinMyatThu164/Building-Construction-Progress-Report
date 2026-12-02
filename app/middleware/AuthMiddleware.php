<?php
declare(strict_types=1);

class AuthMiddleware
{
    public static function check(): void
    {
        if (empty($_SESSION['admin_id'])) {
            header('Location: /login.php');
            exit;
        }
    }

    public static function guest(): void
    {
        if (!empty($_SESSION['admin_id'])) {
            header('Location: /dashboard.php');
            exit;
        }
    }
}
