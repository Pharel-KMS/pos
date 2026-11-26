<?php
namespace SmartPOS\Core;

final class Auth
{
    public static function check(): bool { return !empty($_SESSION['user']); }
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function id(): ?int { return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null; }
    public static function login(string $email, string $password): bool
    {
        $db = Database::instance();
        $user = $db->row('SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1', [mb_strtolower(trim($email))]);
        if (!$user || !password_verify($password, $user['password_hash'])) return false;
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
        Session::regenerate();
        $db->query('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
        return true;
    }
    public static function logout(): void { Session::destroy(); }
    public static function requireLogin(): void
    {
        if (!self::check()) {
            Session::flash('error', 'Please sign in to continue.');
            redirect(url('/login'));
        }

        // A browser can keep an old PHP session after the database is reinstalled,
        // restored, or a staff account is removed. Never let that stale user id be
        // written into shifts/payments because it would violate foreign keys.
        $id = self::id();
        $user = $id ? Database::instance()->row('SELECT * FROM users WHERE id = ? AND is_active = 1 LIMIT 1', [$id]) : null;
        if (!$user) {
            Session::forget('user');
            Session::flash('error', 'Your sign-in session is no longer valid. Please sign in again.');
            redirect(url('/login'));
        }

        unset($user['password_hash']);
        $_SESSION['user'] = $user;
    }
    public static function hasRole(string ...$roles): bool
    {
        $role = self::user()['role'] ?? '';
        return in_array($role, $roles, true);
    }
    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        if (!self::hasRole(...$roles)) {
            Session::flash('error', 'This workspace is not part of your job.');
            redirect(url('/dashboard'));
        }
    }
    public static function refresh(): void
    {
        if (!self::id()) return;
        $user = Database::instance()->row('SELECT * FROM users WHERE id = ? AND is_active = 1', [self::id()]);
        if (!$user) { self::logout(); return; }
        unset($user['password_hash']);
        $_SESSION['user'] = $user;
    }
}
