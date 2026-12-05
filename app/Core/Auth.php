<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\Audit;
use App\Services\PasswordPolicy;
use App\Services\Totp;

final class Auth
{
    /** Roles that must enrol in TOTP MFA (privileged accounts). Disabled for now. */
    public const MFA_REQUIRED = [];

    private const MAX_ATTEMPTS   = 5;
    /** Escalating lockout seconds by failure count (10s, 30s, 1m, 2m, 4m, 8m, 15m cap). */
    private const LOCK_STEPS     = [10, 30, 60, 120, 240, 480, 900];
    private const IDLE_MINUTES    = 30;

    // ------------------------------------------------------------------
    // Login flow
    // ------------------------------------------------------------------

    /**
     * Verify credentials. Returns:
     *  'ok'           - fully authenticated
     *  'mfa_required' - password OK, TOTP code needed (session pending set)
     *  'mfa_setup'    - privileged account must enrol MFA first
     *  false          - bad credentials / locked / suspended
     */
    public static function attempt(string $identifier, string $password): string|false
    {
        $identifier = trim($identifier);
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;

        if (self::isLockedOut($identifier, $ip)) {
            Audit::log('login_blocked', 'auth', 'Login blocked - too many attempts', null);
            return false;
        }

        // Email OR username login.
        $user = Database::one(
            'SELECT * FROM users WHERE (email = ? OR username = ?) AND is_active = 1 LIMIT 1',
            [$identifier, $identifier]
        );

        if (!$user || $user['suspended_at'] !== null || !password_verify($password, $user['password_hash'])) {
            self::recordAttempt($identifier, $ip, false);
            Audit::log('login_failed', 'auth', 'Failed login attempt for ' . $identifier);
            return false;
        }

        self::recordAttempt($identifier, $ip, true);

        $pending = [
            'id'    => (int) $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];

        // MFA already enrolled → require the code.
        if ((int) $user['mfa_enabled'] === 1) {
            $_SESSION['mfa_pending'] = $pending;
            return 'mfa_required';
        }

        // Privileged role without MFA → force enrolment before access.
        if (in_array($user['role'], self::MFA_REQUIRED, true)) {
            $_SESSION['mfa_pending'] = $pending;
            $_SESSION['mfa_enroll']  = true;
            return 'mfa_setup';
        }

        self::establishSession($user);
        return 'ok';
    }

    /** Complete login after TOTP verification (or MFA enrolment). */
    public static function completeMfa(string $code): bool
    {
        $pending = $_SESSION['mfa_pending'] ?? null;
        if (!$pending) return false;

        $user = Database::one('SELECT * FROM users WHERE id = ?', [$pending['id']]);
        if (!$user) return false;

        if (!empty($_SESSION['mfa_enroll'])) {
            // First-time enrolment: secret was generated at setup; verify then enable.
            $secret = $_SESSION['mfa_enroll_secret'] ?? null;
            if (!$secret || !Totp::verify($secret, $code)) return false;
            Database::run('UPDATE users SET mfa_secret = ?, mfa_enabled = 1 WHERE id = ?', [$secret, $user['id']]);
            unset($_SESSION['mfa_enroll'], $_SESSION['mfa_enroll_secret']);
        } else {
            if (empty($user['mfa_secret']) || !Totp::verify($user['mfa_secret'], $code)) {
                Audit::log('mfa_failed', 'auth', 'Invalid MFA code', (int) $user['id']);
                return false;
            }
        }

        unset($_SESSION['mfa_pending']);
        self::establishSession($user);
        return true;
    }

    /** Generate (once) a TOTP secret for a pending enrolment. */
    public static function mfaSecretForPending(): ?string
    {
        $pending = $_SESSION['mfa_pending'] ?? null;
        if (!$pending) return null;
        if (empty($_SESSION['mfa_enroll_secret'])) {
            $_SESSION['mfa_enroll_secret'] = Totp::generateSecret();
        }
        return $_SESSION['mfa_enroll_secret'];
    }

    public static function pendingMfa(): ?array
    {
        return $_SESSION['mfa_pending'] ?? null;
    }

    private static function establishSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'    => (int) $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'role'  => $user['role'],
            'must_change_password' => (int) ($user['must_change_password'] ?? 0),
        ];
        $_SESSION['last_activity'] = time();
        unset($_SESSION['mfa_pending'], $_SESSION['mfa_enroll'], $_SESSION['mfa_enroll_secret']);

        Database::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
        self::trackSession((int) $user['id']);
        Audit::log('login', 'auth', 'User signed in', (int) $user['id']);
    }

    // ------------------------------------------------------------------
    // Session state
    // ------------------------------------------------------------------

    public static function check(): bool
    {
        if (!isset($_SESSION['user']['id'])) return false;

        // Idle timeout.
        $last = $_SESSION['last_activity'] ?? 0;
        if (time() - $last > self::IDLE_MINUTES * 60) {
            self::logout();
            return false;
        }
        $_SESSION['last_activity'] = time();
        return true;
    }

    public static function user(): ?array
    {
        $u = $_SESSION['user'] ?? null;
        // Refresh display fields (name/title) - sessions cached before column
        // additions would otherwise show stale data until re-login.
        if ($u && !array_key_exists('title', $u)) {
            $fresh = Database::one('SELECT name, title FROM users WHERE id = ?', [$u['id'] ?? 0]);
            if ($fresh) { $u = array_merge($u, $fresh); $_SESSION['user'] = $u; }
        }
        return $u;
    }

    public static function logout(): void
    {
        Audit::log('logout', 'auth');
        self::untrackSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /** Periodic session-id rotation (every 30 min of activity). */
    public static function rotateIfDue(): void
    {
        $rotated = $_SESSION['_rotated_at'] ?? 0;
        if (time() - $rotated > 1800) {
            session_regenerate_id(true);
            $_SESSION['_rotated_at'] = time();
        }
    }

    // ------------------------------------------------------------------
    // Rate limiting
    // ------------------------------------------------------------------

    private static function isLockedOut(string $identifier, ?string $ip): bool
    {
        $row = Database::one(
            'SELECT COUNT(*) AS fails, MAX(attempted_at) AS last_fail FROM login_attempts
             WHERE successful = 0 AND attempted_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
               AND (email = ? OR ip_address = ?)',
            [$identifier, $ip]
        );
        $fails = (int) ($row['fails'] ?? 0);
        if ($fails < self::MAX_ATTEMPTS) return false;

        // Escalating lock: each extra failure beyond the threshold increases the wait.
        $step = min($fails - self::MAX_ATTEMPTS, count(self::LOCK_STEPS) - 1);
        $lockSeconds = self::LOCK_STEPS[$step];
        return strtotime((string) $row['last_fail']) + $lockSeconds > time();
    }

    private static function recordAttempt(string $identifier, ?string $ip, bool $success): void
    {
        try {
            Database::run(
                'INSERT INTO login_attempts (email, ip_address, successful) VALUES (?, ?, ?)',
                [$identifier, $ip, $success ? 1 : 0]
            );
        } catch (\Throwable) { /* never block login on logging failure */ }
    }

    // ------------------------------------------------------------------
    // Password reset
    // ------------------------------------------------------------------

    /** Create a reset token. Returns the plain token (to be "emailed"). */
    public static function createPasswordReset(string $email): ?string
    {
        $user = Database::one('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]);
        if (!$user) return null; // do not reveal whether the account exists

        $token = bin2hex(random_bytes(32));
        Database::run(
            'INSERT INTO password_resets (email, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))',
            [$email, hash('sha256', $token)]
        );
        Audit::log('password_reset_requested', 'auth', 'Reset requested for ' . $email, (int) $user['id']);
        return $token;
    }

    /** Consume a reset token and set a new password. */
    public static function resetPassword(string $token, string $newPassword): bool
    {
        if (!PasswordPolicy::isValid($newPassword)) return false;

        $row = Database::one(
            'SELECT * FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()
             ORDER BY id DESC LIMIT 1',
            [hash('sha256', $token)]
        );
        if (!$row) return false;

        $user = Database::one('SELECT id FROM users WHERE email = ?', [$row['email']]);
        if (!$user) return false;

        Database::run('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?',
            [PasswordPolicy::hash($newPassword), $user['id']]);
        Database::run('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [$row['id']]);
        Audit::log('password_reset', 'auth', 'Password reset completed', (int) $user['id']);
        return true;
    }

    // ------------------------------------------------------------------
    // RBAC
    // ------------------------------------------------------------------

    public static function can(string $permission): bool
    {
        $role = self::user()['role'] ?? 'guest';
        $map  = require BASE_PATH . '/config/permissions.php';
        return in_array($permission, $map[$role] ?? [], true) || in_array('*', $map[$role] ?? [], true);
    }

    public static function require(string $permission): void
    {
        if (!self::can($permission)) {
            Audit::log('access_denied', null, 'Denied [' . $permission . ']', self::user()['id'] ?? null);
            http_response_code(403);
            (new View())->render('errors/403', ['title' => 'Access denied'], 'app');
            exit;
        }
    }

    // ------------------------------------------------------------------
    // Device sessions
    // ------------------------------------------------------------------

    private static function trackSession(int $userId): void
    {
        try {
            Database::run(
                'INSERT INTO user_sessions (id, user_id, ip_address, user_agent, last_activity)
                 VALUES (?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE last_activity = NOW()',
                [session_id(), $userId, $_SERVER['REMOTE_ADDR'] ?? null, substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]
            );
        } catch (\Throwable) { /* non-critical */ }
    }

    private static function untrackSession(): void
    {
        try {
            Database::run('DELETE FROM user_sessions WHERE id = ?', [session_id()]);
        } catch (\Throwable) { /* non-critical */ }
    }

    /** All recorded sessions for a user (device management view). */
    public static function sessionsFor(int $userId): array
    {
        return Database::all(
            'SELECT id, ip_address, user_agent, last_activity, created_at
             FROM user_sessions WHERE user_id = ? ORDER BY last_activity DESC',
            [$userId]
        );
    }
}
