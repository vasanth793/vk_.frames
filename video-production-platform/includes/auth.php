<?php
declare(strict_types=1);

/**
 * Authentication, session management, RBAC and CSRF protection.
 */

require_once __DIR__ . '/db.php';

final class Auth
{
    private static ?array $user = null;
    private static ?array $perms = null;

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $cfg = require __DIR__ . '/../config/config.php';
        $sec = $cfg['security'];
        session_name($sec['session_name']);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => (($_SERVER['HTTPS'] ?? '') === 'on') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function attempt(string $email, string $password, bool $remember = false, bool $portalOnly = false): array
    {
        self::assertNotRateLimited($email);
        $user = DB::one('SELECT * FROM users WHERE email = ? AND is_active = 1', [mb_strtolower(trim($email))]);
        $ok = $user && password_verify($password, $user['password_hash']);
        self::logLogin((int) ($user['id'] ?? 0), $ok);
        if (!$ok) {
            self::registerFailure($email);
            throw new RuntimeException('Invalid email or password.');
        }
        if ($portalOnly && (int) $user['role_id'] !== 8) {
            throw new RuntimeException('This login is for client accounts only.');
        }
        // Upgrade legacy hashes transparently.
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
        }
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['last_activity'] = time();
        self::registerSuccess($email);
        DB::update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
        if ($remember) self::issueRememberCookie((int) $user['id']);
        return self::user(true);
    }

    public static function loginById(int $userId): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['user_id'] = $userId;
        $_SESSION['last_activity'] = time();
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 42000, '/');
        }
        if (isset($_COOKIE['vkf_remember'])) {
            setcookie('vkf_remember', '', time() - 42000, '/', secure: false, httponly: true);
        }
        session_regenerate_id(true);
        session_destroy();
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function user(bool $refresh = false): ?array
    {
        if (self::$user !== null && !$refresh) return self::$user;
        self::startSession();
        $id = $_SESSION['user_id'] ?? null;
        if (!$id) return self::tryRememberCookie();
        if ((time() - ($_SESSION['last_activity'] ?? time())) > 60 * 60 * 12) {
            self::logout();
            return null;
        }
        $_SESSION['last_activity'] = time();
        $u = DB::one('SELECT u.*, r.slug AS role_slug, r.name AS role_name
                      FROM users u JOIN roles r ON r.id = u.role_id
                      WHERE u.id = ? AND u.is_active = 1', [(int) $id]);
        if (!$u) { self::logout(); return null; }
        unset($u['password_hash'], $u['remember_token_hash']);
        self::$user = $u;
        return $u;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int) $u['id'] : null;
    }

    public static function isClient(): bool
    {
        $u = self::user();
        return $u !== null && $u['role_slug'] === 'client';
    }

    public static function clientId(): ?int
    {
        $u = self::user();
        return ($u && $u['client_id']) ? (int) $u['client_id'] : null;
    }

    public static function permissions(): array
    {
        if (self::$perms !== null) return self::$perms;
        $u = self::user();
        if (!$u) return self::$perms = [];
        self::$perms = array_column(DB::all(
            'SELECT p.slug FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = ?', [(int) $u['role_id']]), 'slug');
        return self::$perms;
    }

    public static function can(string $permission): bool
    {
        return in_array($permission, self::permissions(), true);
    }

    /** Relative prefix back to the application root from the current script. */
    public static function rootPrefix(): string
    {
        $path = $_SERVER['SCRIPT_NAME'] ?? '/';
        if (str_contains($path, '/modules/')) return '../../';
        if (str_contains($path, '/client-portal/')) return '../';
        if (str_contains($path, '/api/')) return '../';
        return '';
    }

    /** Enforce a permission; JSON context sends 403, pages redirect. */
    public static function requirePermission(string $permission): void
    {
        if (!self::check()) {
            if (self::isApiCall()) json_fail('Authentication required.', 401);
            header('Location: ' . self::rootPrefix() . 'login.php'); exit;
        }
        if (!self::can($permission)) {
            if (self::isApiCall()) json_fail('You do not have permission for this action.', 403);
            http_response_code(403);
            exit('403 — You do not have permission to view this page.');
        }
    }

    public static function requireLogin(): array
    {
        $u = self::user();
        if (!$u) {
            if (self::isApiCall()) json_fail('Authentication required.', 401);
            header('Location: ' . self::rootPrefix() . 'login.php'); exit;
        }
        return $u;
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = random_token(20);
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrf(): void
    {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ($_GET['csrf_token'] ?? ''));
        if (!is_string($sent) || $sent === '' || !hash_equals(self::csrfToken(), $sent)) {
            json_fail('CSRF token missing or invalid.', 419);
        }
    }

    // -------------------------------------------------- remember me
    private static function issueRememberCookie(int $userId): void
    {
        $cfg = require __DIR__ . '/../config/config.php';
        $selector = random_token(16);
        $validator = random_token(32);
        DB::update('users', [
            'remember_selector'  => $selector,
            'remember_token_hash'=> hash('sha256', $validator),
        ], 'id = ?', [$userId]);
        setcookie('vkf_remember', $selector . ':' . $validator, [
            'expires'  => time() + $cfg['security']['remember_lifetime'],
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => (($_SERVER['HTTPS'] ?? '') === 'on'),
        ]);
    }

    private static function tryRememberCookie(): ?array
    {
        $cookie = $_COOKIE['vkf_remember'] ?? null;
        if (!is_string($cookie) || !str_contains($cookie, ':')) return null;
        [$selector, $validator] = explode(':', $cookie, 2);
        $u = DB::one('SELECT id FROM users WHERE remember_selector = ? AND is_active = 1', [$selector]);
        if (!$u || !hash_equals(hash('sha256', $validator), (string) DB::value(
            'SELECT remember_token_hash FROM users WHERE id = ?', [$u['id']]))) {
            return null;
        }
        self::loginById((int) $u['id']);
        return self::user(true);
    }

    // -------------------------------------------------- rate limiting
    private static function assertNotRateLimited(string $email): void
    {
        $cfg = require __DIR__ . '/../config/config.php';
        $window = date('Y-m-d H:i:s', time() - $cfg['security']['login_window_min'] * 60);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $fails = (int) DB::value(
            'SELECT COUNT(*) FROM user_login_history h
             JOIN users u ON u.id = h.user_id
             WHERE h.success = 0 AND h.created_at > ?
               AND (h.ip_address = ? OR u.email = ?)',
            [$window, $ip, mb_strtolower(trim($email))]);
        // Count anonymous failures too (user not found) via IP-only rows.
        $anonFails = (int) DB::value(
            'SELECT COUNT(*) FROM user_login_history
             WHERE success = 0 AND user_id = 0 AND ip_address = ? AND created_at > ?',
            [$ip, $window]);
        if ($fails + $anonFails >= $cfg['security']['login_max_attempts']) {
            throw new RuntimeException('Too many failed attempts. Try again in '
                . $cfg['security']['login_window_min'] . ' minutes.');
        }
    }

    private static function registerFailure(string $email): void
    {
        DB::insert('user_login_history', [
            'user_id'    => 0,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            'success'    => 0,
        ]);
        unset($email);
    }

    private static function registerSuccess(string $email): void
    {
        DB::run('DELETE FROM user_login_history WHERE success = 0 AND ip_address = ?',
            [$_SERVER['REMOTE_ADDR'] ?? '']);
        unset($email);
    }

    private static function logLogin(int $userId, bool $success): void
    {
        DB::insert('user_login_history', [
            'user_id'    => $userId,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
            'success'    => $success ? 1 : 0,
        ]);
    }

    public static function isApiCall(): bool
    {
        return str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
    }
}
