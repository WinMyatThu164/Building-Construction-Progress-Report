<?php
declare(strict_types=1);

require_once APP_ROOT . '/app/models/Admin.php';

class AuthController
{
    private Admin $adminModel;

    public function __construct(PDO $db)
    {
        $this->adminModel = new Admin($db);
    }

    // Admin Login စစ်ဆေးခြင်း
    public function login(string $username, string $password): bool
    {
        $admin = $this->adminModel->findByUsername($username);

        if (!$admin || !(bool) $admin['is_active']) {
            return false;
        }

        if (!password_verify($password, $admin['password'])) {
            return false;
        }

        // Session ID အသစ်ပြောင်းခြင်း
        session_regenerate_id(true);

        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_name'] = $admin['full_name'];

        // CSRF Token အသစ်ထုတ်ခြင်း
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $this->adminModel->updateLastLogin((int) $admin['id']);

        return true;
    }

    // Admin Logout
    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }
}
