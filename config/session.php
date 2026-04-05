<?php
require_once __DIR__ . '/env.php';

if (session_status() === PHP_SESSION_NONE) {
    $isProduction = env('APP_ENV', 'local') === 'production';
    $isHttps      = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                 || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isProduction && $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

class SessionManager {

    public static function isLoggedIn(): bool {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }

    public static function requireAuth(): void {
        if (!self::isLoggedIn()) {
            header('Location: ' . env('APP_BASE', '') . '/login');
            exit();
        }
    }

    public static function getCurrentUserId(): ?int {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    public static function getCurrentUserEmail(): ?string {
        return $_SESSION['email'] ?? null;
    }

    public static function getCurrentUserName(): string {
        return $_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User';
    }

    public static function loginUser(array $userData): void {
        $_SESSION['user_id']    = $userData['id'];
        $_SESSION['username']   = $userData['username'];
        $_SESSION['email']      = $userData['email'];
        $_SESSION['full_name']  = $userData['full_name'];
        $_SESSION['login_time'] = time();
    }

    public static function logoutUser(): void {
        unset(
            $_SESSION['user_id'], $_SESSION['username'],
            $_SESSION['email'],   $_SESSION['full_name'],
            $_SESSION['login_time']
        );
        if (empty($_SESSION)) {
            session_unset();
            session_destroy();
        }
        header('Location: ' . env('APP_BASE', '') . '/login');
        exit();
    }

    public static function isAdminLoggedIn(): bool {
        return isset($_SESSION['admin_id'])
            && isset($_SESSION['is_admin'])
            && $_SESSION['is_admin'] == true;
    }

    public static function requireAdminAuth(): void {
        if (!self::isAdminLoggedIn()) {
            header('Location: ' . env('APP_BASE', '') . '/admin/login');
            exit();
        }
    }

    public static function getCurrentAdminId(): ?int {
        return isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
    }

    public static function getCurrentAdminEmail(): ?string {
        return $_SESSION['admin_email'] ?? null;
    }

    public static function getCurrentAdminName(): string {
        return $_SESSION['admin_name'] ?? 'Admin';
    }

    public static function loginAdmin(array $adminData): void {
        $_SESSION['admin_id']         = $adminData['id'];
        $_SESSION['admin_email']      = $adminData['email'];
        $_SESSION['admin_name']       = $adminData['full_name'] ?? $adminData['username'] ?? 'Admin';
        $_SESSION['is_admin']         = 1;
        $_SESSION['admin_login_time'] = time();
    }

    public static function logoutAdmin(): void {
        unset(
            $_SESSION['admin_id'],   $_SESSION['admin_email'],
            $_SESSION['admin_name'], $_SESSION['is_admin'],
            $_SESSION['admin_login_time']
        );
        if (empty($_SESSION)) {
            session_unset();
            session_destroy();
        }
        header('Location: ' . env('APP_BASE', '') . '/admin/login');
        exit();
    }

    // Expires user and admin sessions after 24 hours of inactivity.
    public static function validateSession(): void {
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 86400)) {
            unset(
                $_SESSION['user_id'],   $_SESSION['username'],
                $_SESSION['email'],     $_SESSION['full_name'],
                $_SESSION['login_time']
            );
        }
        if (isset($_SESSION['admin_login_time']) && (time() - $_SESSION['admin_login_time'] > 86400)) {
            unset(
                $_SESSION['admin_id'],   $_SESSION['admin_email'],
                $_SESSION['admin_name'], $_SESSION['is_admin'],
                $_SESSION['admin_login_time']
            );
        }
    }

    public static function getSessionInfo(): array {
        return [
            'user_logged_in'  => self::isLoggedIn(),
            'admin_logged_in' => self::isAdminLoggedIn(),
            'user_id'         => self::getCurrentUserId(),
            'admin_id'        => self::getCurrentAdminId(),
            'session_id'      => session_id(),
        ];
    }
}

SessionManager::validateSession();
?>
