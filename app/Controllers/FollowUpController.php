<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\Audit;

final class FollowUpController
{
    public function index(): void
    {
        Auth::require('followup');

        $tab = (string) ($_GET['tab'] ?? 'due'); // due | overdue | all | done
        $base = "SELECT f.*, v.name AS visitor_name, m.name AS member_name, u.name AS assignee
                  FROM follow_ups f
                  LEFT JOIN visitors v ON v.id = f.visitor_id
                  LEFT JOIN members m ON m.id = f.member_id
                  LEFT JOIN users u ON u.id = f.assigned_to";

        $where = match ($tab) {
            'overdue' => "f.status IN ('pending','scheduled') AND f.due_date < CURDATE()",
            'done'    => "f.status = 'completed'",
            'all'     => '1=1',
            default   => "f.status IN ('pending','scheduled') AND f.due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)",
        };

        $rows = Database::all("{$base} WHERE {$where} ORDER BY f.due_date ASC, f.priority DESC LIMIT 200");

        // Escalation: mark overdue high/urgent tasks as escalated + notify supervisor once.
        $overdue = Database::all(
            "SELECT f.id, f.assigned_to, v.name AS visitor_name, m.name AS member_name
             FROM follow_ups f LEFT JOIN visitors v ON v.id=f.visitor_id LEFT JOIN members m ON m.id=f.member_id
             WHERE f.status IN ('pending','scheduled') AND f.due_date < CURDATE() AND f.escalated = 0"
        );
        foreach ($overdue as $o) {
            Database::run('UPDATE follow_ups SET escalated = 1 WHERE id = ?', [$o['id']]);
            $supervisor = (int) (Database::scalar("SELECT id FROM users WHERE role='apostolic_overseer' LIMIT 1") ?? 0);
            if ($supervisor) {
                Database::run('INSERT INTO notifications (user_id, type, message, link, town) VALUES (?,?,?,?,?)',
                    [$supervisor, 'alert', 'Overdue follow-up: ' . ($o['visitor_name'] ?? $o['member_name'] ?? 'record #' . $o['id']), url('/follow-up?tab=overdue'), Database::scalar('SELECT town FROM members WHERE id=?', [$o['member_id'] ?? 0])]);
            }
        }

        $stats = [
            'due_today' => (int) Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status IN ('pending','scheduled') AND due_date = CURDATE()"),
            'overdue'   => (int) Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status IN ('pending','scheduled') AND due_date < CURDATE()"),
            'pending'   => (int) Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status IN ('pending','scheduled')"),
            'completed' => (int) Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status = 'completed'"),
        ];
        $completion = ($stats['pending'] + $stats['completed']) > 0
            ? round($stats['completed'] / ($stats['pending'] + $stats['completed']) * 100) : 0;

        (new View())->render('followup/index', [
            'title' => 'Follow-Up Centre', 'rows' => $rows, 'stats' => $stats,
            'completion' => $completion, 'tab' => $tab,
            'staff' => Database::all('SELECT id, name FROM users WHERE is_active=1 ORDER BY name'),
        ], 'app');
    }

    /** Update a follow-up task: status, assignee, due date, next action, priority. */
    public function update(int $id): void
    {
        Auth::require('followup');
        $status = in_array($_POST['status'] ?? '', ['pending','scheduled','completed','cancelled'], true) ? $_POST['status'] : 'pending';
        $due = trim((string) ($_POST['due_date'] ?? '')) ?: null;
        $next = trim((string) ($_POST['next_action'] ?? '')) ?: null;
        $prio = in_array($_POST['priority'] ?? '', ['low','normal','high','urgent'], true) ? $_POST['priority'] : 'normal';
        $assignee = ($_POST['assigned_to'] ?? '') !== '' ? (int) $_POST['assigned_to'] : null;

        Database::run(
            'UPDATE follow_ups SET status=?, due_date=?, next_action=?, priority=?, assigned_to=?,
             completed_at = IF(? = "completed", NOW(), completed_at) WHERE id=?',
            [$status, $due, $next, $prio, $assignee, $status, $id]
        );
        Audit::log('followup_updated', 'followup', "Follow-up #{$id} → {$status}");
        flash('success', 'Follow-up updated.');
        header('Location: ' . url('/follow-up'));
        exit;
    }
}
