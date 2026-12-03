<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Session Authentication, Role Authorization & CSRF Protection
 */
class Auth
{
    private const SESSION_USER_KEY = 'auth_user';
    private const SESSION_ACTIVITY_KEY = 'last_activity';
    private const SESSION_FLASH_KEY = 'flash_messages';

    /**
     * Initialize a secure PHP session and enforce inactivity timeout.
     */
    public static function initSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['SERVER_PORT'] ?? null) == 443);

            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');

            session_name(defined('SESSION_NAME') ? SESSION_NAME : 'STUDYBRIDGE_SESSID');

            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            session_start();
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $lifetime = defined('SESSION_LIFETIME') ? SESSION_LIFETIME : 7200;
            $lastActivity = $_SESSION[self::SESSION_ACTIVITY_KEY] ?? null;

            if ($lastActivity !== null && (time() - (int) $lastActivity) > $lifetime) {
                self::logout();
                self::initSession();
                self::setFlash('warning', 'Your session has expired due to inactivity. Please log in again.');
                return;
            }

            $_SESSION[self::SESSION_ACTIVITY_KEY] = time();
        }
    }

    /**
     * Log in a user and regenerate session ID to prevent session fixation.
     */
    public static function login(array $user): void
    {
        self::initSession();

        if (!headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION[self::SESSION_USER_KEY] = [
            'id'          => (int) $user['id'],
            'email'       => (string) $user['email'],
            'role'        => (string) $user['role'],
            'first_name'  => (string) ($user['first_name'] ?? ''),
            'last_name'   => (string) ($user['last_name'] ?? ''),
            'avatar_path' => $user['avatar_path'] ?? null,
        ];

        $_SESSION[self::SESSION_ACTIVITY_KEY] = time();
    }

    /**
     * Refresh authenticated user details in the current session (e.g., after profile update).
     */
    public static function refreshUser(array $user): void
    {
        if (!self::check()) {
            return;
        }

        $_SESSION[self::SESSION_USER_KEY] = [
            'id'          => (int) $user['id'],
            'email'       => (string) $user['email'],
            'role'        => (string) $user['role'],
            'first_name'  => (string) ($user['first_name'] ?? ''),
            'last_name'   => (string) ($user['last_name'] ?? ''),
            'avatar_path' => $user['avatar_path'] ?? null,
        ];
    }

    /**
     * Destroy the current session securely.
     */
    public static function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    /**
     * Check if a user is currently authenticated.
     */
    public static function check(): bool
    {
        return isset($_SESSION[self::SESSION_USER_KEY]['id']);
    }

    /**
     * Return the authenticated user array or null.
     */
    public static function user(): ?array
    {
        return self::check() ? $_SESSION[self::SESSION_USER_KEY] : null;
    }

    /**
     * Return the authenticated user's ID or null.
     */
    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION[self::SESSION_USER_KEY]['id'] : null;
    }

    /**
     * Return the authenticated user's role or null.
     */
    public static function role(): ?string
    {
        return self::check() ? (string) $_SESSION[self::SESSION_USER_KEY]['role'] : null;
    }

    /**
     * Check if the authenticated user has one of the specified roles.
     */
    public static function hasRole(string|array $roles): bool
    {
        if (!self::check()) {
            return false;
        }

        $allowedRoles = is_array($roles) ? $roles : [$roles];
        return in_array(self::role(), $allowedRoles, true);
    }

    /**
     * Require authentication or redirect to login page.
     */
    public static function requireAuth(): void
    {
        if (!self::check()) {
            self::setFlash('warning', 'Please log in to access that page.');
            self::redirect('/login');
        }
    }

    /**
     * Require specific role(s). Redirects guests to login and unauthorized users to their dashboard.
     */
    public static function requireRole(string|array $roles): void
    {
        self::requireAuth();

        if (!self::hasRole($roles)) {
            self::setFlash('danger', 'Access denied. You do not have permission to view that page.');
            self::redirect(self::dashboardPathForRole((string) self::role()));
        }
    }

    /**
     * Redirect authenticated users away from guest-only pages (login/register).
     */
    public static function requireGuest(): void
    {
        if (self::check()) {
            self::redirect(self::dashboardPathForRole((string) self::role()));
        }
    }

    /**
     * Return default dashboard route for a given role.
     */
    public static function dashboardPathForRole(string $role): string
    {
        return match ($role) {
            'admin'   => '/admin/dashboard',
            'teacher' => '/teacher/dashboard',
            'student' => '/student/dashboard',
            default   => '/',
        };
    }

    /**
     * Generate or return the current session CSRF token.
     */
    public static function csrfToken(): string
    {
        self::initSession();
        $key = defined('CSRF_TOKEN_NAME') ? CSRF_TOKEN_NAME : '_csrf_token';

        if (empty($_SESSION[$key]) || !is_string($_SESSION[$key])) {
            $_SESSION[$key] = bin2hex(random_bytes(32));
        }

        return $_SESSION[$key];
    }

    /**
     * Output an HTML hidden CSRF input field.
     */
    public static function csrfField(): string
    {
        $name = defined('CSRF_TOKEN_NAME') ? CSRF_TOKEN_NAME : '_csrf_token';
        $token = self::csrfToken();
        return '<input type="hidden" name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
            . '" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Verify a submitted CSRF token safely.
     */
    public static function verifyCsrf(?string $submittedToken): bool
    {
        self::initSession();
        $key = defined('CSRF_TOKEN_NAME') ? CSRF_TOKEN_NAME : '_csrf_token';
        $sessionToken = $_SESSION[$key] ?? '';

        if (!is_string($submittedToken) || !is_string($sessionToken) || $sessionToken === '') {
            return false;
        }

        return hash_equals($sessionToken, $submittedToken);
    }

    /**
     * Store a one-time flash message in session.
     */
    public static function setFlash(string $type, string $message): void
    {
        self::initSession();
        $_SESSION[self::SESSION_FLASH_KEY][] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    /**
     * Retrieve and clear all flash messages.
     */
    public static function getFlash(): array
    {
        self::initSession();
        $messages = $_SESSION[self::SESSION_FLASH_KEY] ?? [];
        unset($_SESSION[self::SESSION_FLASH_KEY]);
        return $messages;
    }

    /**
     * Redirect helper using BASE_URL.
     */
    private static function redirect(string $path): void
    {
        $baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        $target = $baseUrl . '/' . ltrim($path, '/');
        header('Location: ' . $target);
        exit;
    }
}