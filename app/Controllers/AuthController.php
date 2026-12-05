<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\Audit;
use App\Services\PasswordPolicy;
use App\Services\Totp;

final class AuthController
{
    public function showLogin(): void
    {
        (new View())->render('auth/login', [
            'title' => 'Sign in',
            'error' => $_SESSION['_login_error'] ?? null,
        ], 'auth');
        unset($_SESSION['_login_error']);
    }

    public function login(): void
    {
        $id    = trim((string) ($_POST['identifier'] ?? ''));
        $pass  = (string) ($_POST['password'] ?? '');

        if ($id === '' || $pass === '') {
            $this->fail('Email/username and password are required.');
        }

        $result = Auth::attempt($id, $pass);

        if ($result === 'ok') {
            // ONLY students have portals - members must be enrolled Academy students.
            $u = Auth::user();
            if (($u['role'] ?? '') === 'member') {
                $mid = (int) (Database::scalar("SELECT id FROM members WHERE user_id=? AND status='active' AND deleted_at IS NULL", [$u['id'] ?? 0]) ?? 0);
                // Pending students may sign in but only see the "awaiting approval" page -
                // the portal unlocks automatically once the Overseer/Admin approves.
                $enrolled = $mid && Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE member_id=?", [$mid]);
                if (!$enrolled) {
                    Auth::logout();
                    $this->fail('Portal access is for enrolled Academy students only. Ask your leader to enroll you in training.');
                }
            }
            $this->go(url($this->postLoginTarget()));
        }
        if ($result === 'mfa_required' || $result === 'mfa_setup') {
            $this->go(url('/mfa'));
        }

        $this->fail('Invalid credentials or account temporarily locked. Try again later.');
    }

    public function showMfa(): void
    {
        $pending = Auth::pendingMfa();
        if (!$pending) {
            $this->go(url('/login'));
        }

        $enrolling = !empty($_SESSION['mfa_enroll']);
        $secret    = $enrolling ? Auth::mfaSecretForPending() : null;

        (new View())->render('auth/mfa', [
            'title'    => $enrolling ? 'Set up two-factor authentication' : 'Two-factor authentication',
            'pending'  => $pending,
            'enrolling'=> $enrolling,
            'secret'   => $secret,
            'uri'      => $secret ? Totp::provisioningUri($secret, $pending['email']) : null,
            'error'    => $_SESSION['_mfa_error'] ?? null,
        ], 'auth');
        unset($_SESSION['_mfa_error']);
    }

    /** Where to send the user after login - back to the page they originally wanted. */
    private function postLoginTarget(): string
    {
        $target = $_SESSION['redirect_after_login'] ?? null;
        unset($_SESSION['redirect_after_login']);
        if (is_string($target) && str_starts_with($target, '/') && !str_starts_with($target, '//')) {
            return $target;
        }
        return Auth::user()['role'] === 'member' ? '/academy' : '/dashboard';
    }

    public function verifyMfa(): void
    {
        $code = preg_replace('/\s+/', '', (string) ($_POST['code'] ?? ''));

        if (Auth::completeMfa($code)) {
            Audit::log('mfa_completed', 'auth');
            $this->go(url($this->postLoginTarget()));
        }

        $_SESSION['_mfa_error'] = 'Invalid authentication code. Try again.';
        $this->go(url('/mfa'));
    }

    public function showForgot(): void
    {
        (new View())->render('auth/forgot', [
            'title' => 'Reset password',
            'sent'  => $_SESSION['_reset_sent'] ?? false,
        ], 'auth');
        unset($_SESSION['_reset_sent']);
    }

    public function sendReset(): void
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $token = Auth::createPasswordReset($email);

        // Never reveal whether the account exists.
        $_SESSION['_reset_sent'] = true;

        if ($token && env_is_local()) {
            // Dev/local only: surface the reset link since no SMTP is configured.
            flash('info', 'Dev mode - reset link: ' . url('/reset-password?token=' . $token));
        } else {
            Audit::log('password_reset_emailed', 'auth', 'Reset link dispatched for ' . $email);
        }

        $this->go(url('/forgot-password'));
    }

    public function showReset(): void
    {
        (new View())->render('auth/reset', [
            'title' => 'Choose a new password',
            'token' => (string) ($_GET['token'] ?? ''),
            'error' => $_SESSION['_reset_error'] ?? null,
        ], 'auth');
        unset($_SESSION['_reset_error']);
    }

    public function resetPassword(): void
    {
        $token    = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirm  = (string) ($_POST['password_confirm'] ?? '');

        if ($password !== $confirm) {
            $this->resetFail('Passwords do not match.');
        }

        $violations = PasswordPolicy::validate($password);
        if ($violations) {
            $this->resetFail(implode(' ', $violations));
        }

        if (!Auth::resetPassword($token, $password)) {
            $this->resetFail('This reset link is invalid or has expired. Request a new one.');
        }

        flash('success', 'Password updated. Please sign in.');
        $this->go(url('/login'));
    }

    public function logout(): void
    {
        Auth::logout();
        $this->go(url('/login'));
    }

    // ------------------------------------------------------------------

    private function fail(string $message): never
    {
        $_SESSION['_login_error'] = $message;
        $this->go(url('/login'));
    }

    private function resetFail(string $message): never
    {
        $_SESSION['_reset_error'] = $message;
        $this->go(url('/reset-password?token=' . urlencode((string) ($_POST['token'] ?? ''))));
    }

    private function go(string $target): never
    {
        header('Location: ' . $target);
        exit;
    }
}
