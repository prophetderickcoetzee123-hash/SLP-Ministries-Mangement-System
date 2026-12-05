<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

final class SecurityController
{
    public function index(): void
    {
        Auth::require('security');

        $roles       = require BASE_PATH . '/config/roles.php';
        $permissions = require BASE_PATH . '/config/permissions.php';
        $nav         = require BASE_PATH . '/config/navigation.php';

        // Build the matrix: module permission → roles allowed.
        $matrix = [];
        foreach ($nav as [$label, $icon, $path, $perm]) {
            if ($perm === 'dashboard') continue;
            $allowed = [];
            foreach ($roles as $roleKey => $roleLabel) {
                $perms = $permissions[$roleKey] ?? [];
                if (in_array('*', $perms, true) || in_array($perm, $perms, true)) {
                    $allowed[] = $roleLabel;
                }
            }
            $matrix[] = ['module' => $label, 'permission' => $perm, 'roles' => $allowed];
        }

        $stats = [
            'users'           => (int) Database::scalar('SELECT COUNT(*) FROM users'),
            'mfa_enrolled'    => (int) Database::scalar('SELECT COUNT(*) FROM users WHERE mfa_enabled = 1'),
            'active_sessions' => (int) Database::scalar('SELECT COUNT(*) FROM user_sessions WHERE last_activity > DATE_SUB(NOW(), INTERVAL 35 MINUTE)'),
            'failed_logins24h'=> (int) Database::scalar('SELECT COUNT(*) FROM login_attempts WHERE successful = 0 AND attempted_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)'),
            'audit_events'    => (int) Database::scalar('SELECT COUNT(*) FROM audit_log'),
        ];

        $recentAudit = Database::all(
            'SELECT a.action, a.module, a.description, a.ip_address, a.created_at, u.name AS user_name
             FROM audit_log a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC LIMIT 12'
        );

        (new View())->render('security/matrix', [
            'title'       => 'Security & Users',
            'roles'       => $roles,
            'permissions' => $permissions,
            'matrix'      => $matrix,
            'stats'       => $stats,
            'recentAudit' => $recentAudit,
        ], 'app');
    }

    /** Overseer-only login tracker - every session + attempt, all users. */
    public function logins(): void
    {
        Auth::require('security');
        if ((Auth::user()['role'] ?? '') !== 'apostolic_overseer') { http_response_code(403); (new View())->render('errors/403',['title'=>'Overseer only'],'app'); exit; }
        (new View())->render('security/logins', [
            'title'=>'Login Tracker',
            'sessions'=>Database::all('SELECT s.*, u.name, u.email, u.role FROM user_sessions s JOIN users u ON u.id=s.user_id ORDER BY s.last_activity DESC LIMIT 200'),
            'attempts'=>Database::all('SELECT * FROM login_attempts ORDER BY attempted_at DESC LIMIT 100'),
        ], 'app');
    }
}
