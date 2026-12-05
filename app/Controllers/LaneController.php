<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\Audit;

final class LaneController
{
    private const LANES = [
        'hospitality'    => ['label' => 'Hospitality',     'role' => 'hospitality_leader',    'perm' => 'hospitality'],
        'care'           => ['label' => 'Care & Follow-Up','role' => 'care_leader',           'perm' => 'care'],
        'administration' => ['label' => 'Administration',  'role' => 'administration_leader', 'perm' => 'administration'],
        'outreach'       => ['label' => 'Outreach',        'role' => 'outreach_leader',       'perm' => 'outreach'],
    ];

    private static function laneForUser(): ?string
    {
        $role = Auth::user()['role'] ?? '';
        foreach (self::LANES as $lane => $cfg) {
            if ($role === $cfg['role']) return $lane;
        }
        return null; // overseer/leadership/etc. may view any lane
    }

    public function show(string $lane): void
    {
        Auth::require(self::LANES[$lane]['perm'] ?? 'dashboard');
        $own = self::laneForUser();
        if ($own !== null && $own !== $lane) {
            http_response_code(403);
            (new View())->render('errors/403', ['title' => 'Access denied'], 'app');
            exit;
        }

        $stats = [
            'tasks_open' => (int) Database::scalar("SELECT COUNT(*) FROM lane_tasks WHERE lane=? AND status IN ('open','in_progress')", [$lane]),
            'tasks_overdue' => (int) Database::scalar("SELECT COUNT(*) FROM lane_tasks WHERE lane=? AND status IN ('open','in_progress') AND due_date<CURDATE()", [$lane]),
            'tasks_done' => (int) Database::scalar("SELECT COUNT(*) FROM lane_tasks WHERE lane=? AND status='completed'", [$lane]),
            'shifts_week' => (int) Database::scalar("SELECT COUNT(*) FROM lane_shifts WHERE lane=? AND shift_date>=DATE_SUB(CURDATE(),INTERVAL 7 DAY)", [$lane]),
            'reports' => (int) Database::scalar("SELECT COUNT(*) FROM lane_reports WHERE lane=?", [$lane]),
        ];

        // Lane-specific KPIs.
        $extra = [];
        if ($lane === 'care') {
            $extra['followups_pending'] = (int) Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status IN ('pending','scheduled')");
            $extra['followups_overdue'] = (int) Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status IN ('pending','scheduled') AND due_date<CURDATE()");
            $extra['visitors_open'] = (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE status NOT IN ('became_member','followup_completed','do_not_contact')");
        } elseif ($lane === 'outreach') {
            $extra['activities_month'] = (int) Database::scalar("SELECT COUNT(*) FROM outreach_activities WHERE MONTH(activity_date)=MONTH(CURDATE())");
            $extra['new_connections'] = (int) Database::scalar("SELECT COALESCE(SUM(new_connections),0) FROM outreach_activities WHERE MONTH(activity_date)=MONTH(CURDATE())");
            $extra['reached_total'] = (int) Database::scalar("SELECT COALESCE(SUM(participants),0) FROM outreach_activities");
        } elseif ($lane === 'hospitality') {
            $extra['greeters_scheduled'] = (int) Database::scalar("SELECT COUNT(*) FROM lane_shifts WHERE lane='hospitality' AND shift_date>=CURDATE() AND status='scheduled'");
            $extra['services_upcoming'] = (int) Database::scalar("SELECT COUNT(*) FROM events WHERE event_date>=CURDATE()");
        } elseif ($lane === 'administration') {
            $extra['members_total'] = (int) Database::scalar("SELECT COUNT(*) FROM members WHERE status='active' AND deleted_at IS NULL");
            $extra['users_active'] = (int) Database::scalar("SELECT COUNT(*) FROM users WHERE is_active=1");
            $extra['pending_approvals'] = (int) Database::scalar("SELECT COUNT(*) FROM academy_progressions WHERE status='requested'");
        }

        (new View())->render('lane/show', [
            'title' => self::LANES[$lane]['label'], 'lane' => $lane,
            'label' => self::LANES[$lane]['label'], 'stats' => $stats, 'extra' => $extra,
            'tasks' => Database::all(
                "SELECT t.*, u.name AS assignee FROM lane_tasks t LEFT JOIN users u ON u.id=t.assigned_to
                 WHERE t.lane=? ORDER BY FIELD(t.status,'open','in_progress','completed','cancelled'), t.due_date LIMIT 100", [$lane]),
            'shifts' => Database::all(
                "SELECT s.*, u.name AS person FROM lane_shifts s LEFT JOIN users u ON u.id=s.user_id
                 WHERE s.lane=? ORDER BY s.shift_date DESC LIMIT 30", [$lane]),
            'reports' => Database::all('SELECT r.*, u.name AS by_name FROM lane_reports r LEFT JOIN users u ON u.id=r.submitted_by WHERE r.lane=? ORDER BY r.report_date DESC LIMIT 15', [$lane]),
            'staff' => Database::all('SELECT id,name FROM users WHERE is_active=1 ORDER BY name'),
        ], 'app');
    }

    public function saveTask(string $lane): void
    {
        Auth::require(self::LANES[$lane]['perm'] ?? 'dashboard');
        $this->guardLane($lane);
        $id = (int) ($_POST['task_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title !== '') {
            if ($id) {
                Database::run('UPDATE lane_tasks SET title=?, description=?, assigned_to=?, due_date=?, priority=?, status=?, completed_at=IF(?="completed",NOW(),NULL) WHERE id=? AND lane=?',
                    [$title, trim((string)($_POST['description']??'')) ?: null, (int)($_POST['assigned_to']??0) ?: null,
                     trim((string)($_POST['due_date']??'')) ?: null, in_array($_POST['priority']??'',['low','normal','high','urgent'],true)?$_POST['priority']:'normal',
                     in_array($_POST['status']??'',['open','in_progress','completed','cancelled'],true)?$_POST['status']:'open',
                     $_POST['status'] ?? '', $id, $lane]);
            } else {
                Database::run('INSERT INTO lane_tasks (lane,title,description,assigned_to,due_date,priority,status,created_by) VALUES (?,?,?,?,?,?,?,?)',
                    [$lane, $title, trim((string)($_POST['description']??'')) ?: null, (int)($_POST['assigned_to']??0) ?: null,
                     trim((string)($_POST['due_date']??'')) ?: null, in_array($_POST['priority']??'',['low','normal','high','urgent'],true)?$_POST['priority']:'normal', 'open', Auth::user()['id'] ?? null]);
            }
            Audit::log('lane_task_saved', $lane, "Task '{$title}' saved");
            flash('success', 'Task saved.');
        }
        header('Location: ' . url('/' . $lane)); exit;
    }

    public function saveShift(string $lane): void
    {
        Auth::require(self::LANES[$lane]['perm'] ?? 'dashboard');
        $this->guardLane($lane);
        $date = trim((string) ($_POST['shift_date'] ?? ''));
        $person = trim((string) ($_POST['person_name'] ?? ''));
        $uid = (int) ($_POST['user_id'] ?? 0) ?: null;
        if ($date !== '' && ($person !== '' || $uid)) {
            Database::run('INSERT INTO lane_shifts (lane,user_id,person_name,shift_date,role,status,notes,created_by) VALUES (?,?,?,?,?,?,?,?)',
                [$lane, $uid, $person ?: null, $date, trim((string)($_POST['role']??'')) ?: null,
                 in_array($_POST['status']??'',['scheduled','attended','missed','excused'],true)?$_POST['status']:'scheduled',
                 trim((string)($_POST['notes']??'')) ?: null, Auth::user()['id'] ?? null]);
            Audit::log('lane_shift', $lane, "Shift {$date} for " . ($person ?: "user #{$uid}"));
            flash('success', 'Shift scheduled.');
        }
        header('Location: ' . url('/' . $lane)); exit;
    }

    public function saveReport(string $lane): void
    {
        Auth::require(self::LANES[$lane]['perm'] ?? 'dashboard');
        $this->guardLane($lane);
        $title = trim((string) ($_POST['title'] ?? ''));
        $date = trim((string) ($_POST['report_date'] ?? '')) ?: date('Y-m-d');
        if ($title !== '') {
            Database::run('INSERT INTO lane_reports (lane,report_date,title,summary,metrics,submitted_by) VALUES (?,?,?,?,?,?)',
                [$lane, $date, $title, trim((string)($_POST['summary']??'')) ?: null,
                 trim((string)($_POST['metrics']??'')) ?: null, Auth::user()['id'] ?? null]);
            Audit::log('lane_report', $lane, "Report '{$title}' filed");
            flash('success', 'Report filed.');
        }
        header('Location: ' . url('/' . $lane)); exit;
    }

    private function guardLane(string $lane): void
    {
        $own = self::laneForUser();
        if ($own !== null && $own !== $lane) {
            http_response_code(403);
            (new View())->render('errors/403', ['title' => 'Access denied'], 'app');
            exit;
        }
    }
}
