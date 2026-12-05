<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\Audit;

final class LeadershipController
{
    private static function canManage(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer'], true);
    }

    public function index(): void
    {
        Auth::require('leadership');

        $stats = [
            'members' => (int) Database::scalar("SELECT COUNT(*) FROM members WHERE status='active' AND deleted_at IS NULL"),
            'positions' => (int) Database::scalar('SELECT COUNT(*) FROM leadership_positions WHERE is_active=1'),
            'appointments' => (int) Database::scalar("SELECT COUNT(*) FROM leadership_appointments WHERE status='active'"),
            'lanes_active' => (int) Database::scalar("SELECT COUNT(*) FROM leadership_lanes WHERE status='active'"),
            'meetings_upcoming' => (int) Database::scalar("SELECT COUNT(*) FROM leadership_meetings WHERE meeting_date>=CURDATE() AND status='scheduled'"),
            'actions_open' => (int) Database::scalar("SELECT COUNT(*) FROM leadership_actions WHERE status IN ('open','in_progress')"),
            'actions_overdue' => (int) Database::scalar("SELECT COUNT(*) FROM leadership_actions WHERE status IN ('open','in_progress') AND due_date<CURDATE()"),
            'progressions_pending' => (int) Database::scalar("SELECT COUNT(*) FROM academy_progressions WHERE status='requested'"),
            'academy_enrolments' => (int) Database::scalar('SELECT COUNT(*) FROM learner_profiles'),
            'academy_completed' => (int) Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE status='completed'"),
        ];
        $stats['academy_rate'] = $stats['academy_enrolments'] > 0 ? round($stats['academy_completed'] / $stats['academy_enrolments'] * 100) : 0;
        // Leaders/learners needing development: active learners below 50% or inactive.
        $stats['needs_dev'] = (int) Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE status IN ('enrolled','in_progress') AND (progress_pct < 50 OR last_learning_at < DATE_SUB(NOW(), INTERVAL 30 DAY))");

        $charts = [
            'lanes' => Database::all('SELECT name, current_pct, status FROM leadership_lanes ORDER BY name'),
            'academy' => Database::all('SELECT status, COUNT(*) AS total FROM learner_profiles GROUP BY status'),
            'actions' => Database::all("SELECT status, COUNT(*) AS total FROM leadership_actions GROUP BY status"),
            'meetings' => Database::all('SELECT title, meeting_date AS date, venue FROM leadership_meetings WHERE status=\'scheduled\' ORDER BY meeting_date LIMIT 6'),
            'activity' => Database::all("SELECT a.action, a.description, a.created_at, u.name AS user_name FROM audit_log a LEFT JOIN users u ON u.id=a.user_id WHERE a.module IN ('academy','leadership','members') ORDER BY a.id DESC LIMIT 15"),
        ];

        (new View())->render('leadership/index', [
            'title' => 'Main Leadership', 'stats' => $stats, 'charts' => $charts,
            'positions' => Database::all('SELECT p.*, l.name AS lane_name, COUNT(a.id) AS holders FROM leadership_positions p LEFT JOIN leadership_lanes l ON l.id=p.lane_id LEFT JOIN leadership_appointments a ON a.position_id=p.id AND a.status=\'active\' WHERE p.is_active=1 GROUP BY p.id ORDER BY p.id'),
            'appointments' => Database::all("SELECT a.*, p.title AS position, u.name AS leader_name FROM leadership_appointments a JOIN leadership_positions p ON p.id=a.position_id JOIN users u ON u.id=a.user_id WHERE a.status='active' ORDER BY p.title"),
            'meetings' => Database::all('SELECT m.*, u.name AS organizer FROM leadership_meetings m LEFT JOIN users u ON u.id=m.organized_by ORDER BY m.meeting_date DESC LIMIT 10'),
            'actions' => Database::all("SELECT ac.*, u.name AS assignee, m.title AS meeting_title FROM leadership_actions ac LEFT JOIN users u ON u.id=ac.assigned_to LEFT JOIN leadership_meetings m ON m.id=ac.meeting_id ORDER BY ac.due_date IS NULL, ac.due_date LIMIT 20"),
            'staff' => Database::all('SELECT id,name FROM users WHERE is_active=1 ORDER BY name'),
            'performance' => Database::all("SELECT u.id,u.name,u.title,u.role,
                (SELECT COUNT(*) FROM leadership_actions a WHERE a.assigned_to=u.id AND a.status='completed') AS actions_done,
                (SELECT COUNT(*) FROM leadership_actions a WHERE a.assigned_to=u.id) AS actions_total,
                (SELECT COUNT(*) FROM leadership_actions a WHERE a.assigned_to=u.id AND a.status IN ('open','in_progress') AND a.due_date<CURDATE()) AS overdue,
                (SELECT COUNT(*) FROM leadership_reports r WHERE r.user_id=u.id AND r.report_month=DATE_FORMAT(CURDATE(),'%x-W%v')) AS report_this_week,
                (SELECT COUNT(*) FROM leadership_actions a WHERE a.assigned_to=u.id AND a.status='completed' AND a.completed_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')) AS done_this_month,
                (SELECT COUNT(*) FROM leadership_actions a WHERE a.assigned_to=u.id AND a.status='completed' AND a.completed_at>=DATE_SUB(DATE_FORMAT(CURDATE(),'%Y-%m-01'),INTERVAL 1 MONTH) AND a.completed_at<DATE_FORMAT(CURDATE(),'%Y-%m-01')) AS done_last_month
                FROM users u WHERE u.is_active=1 AND u.role NOT IN ('member','visitor') ORDER BY actions_done DESC"),
            'reports' => Database::all('SELECT r.*, u.name AS leader_name FROM leadership_reports r JOIN users u ON u.id=r.user_id ORDER BY r.report_month DESC, r.id DESC LIMIT 20'),
            'canManage' => self::canManage(),
        ], 'app');
    }

    /** Leader submits their monthly accountability report. */
    public function submitReport(): void
    {
        Auth::require('leadership');
        $uid = Auth::user()['id'] ?? 0;
        $week = date('o-\WW', strtotime('monday this week')); // e.g. 2026-W46
        $done = (int) Database::scalar("SELECT COUNT(*) FROM leadership_actions WHERE assigned_to=? AND status='completed'", [$uid]);
        $total = (int) Database::scalar('SELECT COUNT(*) FROM leadership_actions WHERE assigned_to=?', [$uid]);
        Database::run('INSERT INTO leadership_reports (user_id,report_month,summary,actions_completed,actions_total,meetings_attended,status) VALUES (?,?,?,?,?,?,\'submitted\')
            ON DUPLICATE KEY UPDATE summary=VALUES(summary),actions_completed=VALUES(actions_completed),actions_total=VALUES(actions_total),meetings_attended=VALUES(meetings_attended)',
            [$uid,$week,trim((string)($_POST['summary']??''))?:null,$done,$total,(int)($_POST['meetings_attended']??0)]);
        Audit::log('leadership_report','leadership',"Weekly report {$week} by user #{$uid}");
        flash('success','Weekly report submitted.');
        header('Location:'.url('/leadership'));exit;
    }

    public function savePosition(): void
    {
        Auth::require('leadership');
        if (!self::canManage()) { http_response_code(403); exit; }
        $id = (int) ($_POST['position_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title !== '') {
            if ($id) {
                Database::run('UPDATE leadership_positions SET title=?, lane_id=?, description=? WHERE id=?',
                    [$title, (int)($_POST['lane_id']??0) ?: null, trim((string)($_POST['description']??'')) ?: null, $id]);
            } else {
                Database::run('INSERT INTO leadership_positions (title,lane_id,description) VALUES (?,?,?)',
                    [$title, (int)($_POST['lane_id']??0) ?: null, trim((string)($_POST['description']??'')) ?: null]);
            }
            Audit::log('position_saved', 'leadership', "Position '{$title}' saved");
        }
        header('Location: ' . url('/leadership')); exit;
    }

    public function appoint(): void
    {
        Auth::require('leadership');
        if (!self::canManage()) { http_response_code(403); exit; }
        $userId = (int) ($_POST['user_id'] ?? 0);
        $positionId = (int) ($_POST['position_id'] ?? 0);
        if ($userId && $positionId) {
            // End any current active appointment for same user+position, then create new.
            Database::run("UPDATE leadership_appointments SET status='ended', ended_at=CURDATE() WHERE user_id=? AND position_id=? AND status='active'", [$userId, $positionId]);
            Database::run('INSERT INTO leadership_appointments (position_id,user_id,appointed_by,appointed_at,responsibilities,status) VALUES (?,?,?,?,CURDATE(),?,?)',
                [$positionId, $userId, Auth::user()['id'] ?? null, trim((string)($_POST['responsibilities']??'')) ?: null, 'active']);
            Audit::log('leader_appointed', 'leadership', "User #{$userId} appointed to position #{$positionId}");
            flash('success', 'Appointment recorded.');
        }
        header('Location: ' . url('/leadership')); exit;
    }

    public function saveMeeting(): void
    {
        Auth::require('leadership');
        if (!self::canManage()) { http_response_code(403); exit; }
        $id = (int) ($_POST['meeting_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $date = trim((string) ($_POST['meeting_date'] ?? ''));
        if ($title !== '' && $date !== '') {
            if ($id) {
                Database::run('UPDATE leadership_meetings SET title=?, meeting_date=?, meeting_time=?, venue=?, agenda=?, status=? WHERE id=?',
                    [$title, $date, trim((string)($_POST['meeting_time']??'')) ?: null, trim((string)($_POST['venue']??'')) ?: null,
                     trim((string)($_POST['agenda']??'')) ?: null, in_array($_POST['status']??'',['scheduled','held','cancelled'],true)?$_POST['status']:'scheduled', $id]);
            } else {
                Database::run('INSERT INTO leadership_meetings (title,meeting_date,meeting_time,venue,agenda,status,organized_by) VALUES (?,?,?,?,?,?,?)',
                    [$title, $date, trim((string)($_POST['meeting_time']??'')) ?: null, trim((string)($_POST['venue']??'')) ?: null,
                     trim((string)($_POST['agenda']??'')) ?: null, 'scheduled', Auth::user()['id'] ?? null]);
            }
            Audit::log('meeting_saved', 'leadership', "Meeting '{$title}' saved");
            flash('success', 'Meeting saved.');
        }
        header('Location: ' . url('/leadership')); exit;
    }

    public function saveAction(): void
    {
        Auth::require('leadership');
        $id = (int) ($_POST['action_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title !== '') {
            if ($id) {
                Database::run('UPDATE leadership_actions SET title=?, description=?, assigned_to=?, due_date=?, priority=?, status=?, completed_at=IF(?="completed",NOW(),NULL) WHERE id=?',
                    [$title, trim((string)($_POST['description']??'')) ?: null, (int)($_POST['assigned_to']??0) ?: null,
                     trim((string)($_POST['due_date']??'')) ?: null, in_array($_POST['priority']??'',['low','normal','high','urgent'],true)?$_POST['priority']:'normal',
                     in_array($_POST['status']??'',['open','in_progress','completed','cancelled'],true)?$_POST['status']:'open',
                     $_POST['status'] ?? '', $id]);
            } else {
                Database::run('INSERT INTO leadership_actions (title,description,assigned_to,due_date,priority,status,created_by) VALUES (?,?,?,?,?,?,?)',
                    [$title, trim((string)($_POST['description']??'')) ?: null, (int)($_POST['assigned_to']??0) ?: null,
                     trim((string)($_POST['due_date']??'')) ?: null, in_array($_POST['priority']??'',['low','normal','high','urgent'],true)?$_POST['priority']:'normal', 'open', Auth::user()['id'] ?? null]);
            }
            Audit::log('action_saved', 'leadership', "Action '{$title}' saved");
            flash('success', 'Action item saved.');
        }
        header('Location: ' . url('/leadership')); exit;
    }

    /** Leadership development report - leaders with low academy progress. */
    public function development(): void
    {
        Auth::require('leadership');
        $users = Database::all("SELECT id,name,role FROM users WHERE is_active=1 AND role NOT IN ('member','visitor') ORDER BY name");
        $dev = [];
        foreach ($users as $u) {
            $mid = (int) (Database::scalar('SELECT id FROM members WHERE user_id=?', [$u['id']]) ?? 0);
            $lp = $mid ? Database::one('SELECT academy_level, progress_pct, status, last_learning_at FROM learner_profiles WHERE member_id=?', [$mid]) : null;
            $dev[] = ['user' => $u, 'member_id' => $mid, 'learner' => $lp];
        }
        (new View())->render('leadership/development', [
            'title' => 'Leadership Development', 'dev' => $dev,
        ], 'app');
    }

    /** Update a leader's display name + title - greeting/profile update automatically. */
    public function updateLeader(): void
    {
        Auth::require('leadership');
        if (!self::canManage()) { http_response_code(403); exit; }
        $id=(int)($_POST['user_id']??0);
        $name=trim((string)($_POST['name']??''));
        $title=trim((string)($_POST['title']??''));
        if($id && $name!==''){
            Database::run('UPDATE users SET name=?, title=? WHERE id=?',[$name,$title?:null,$id]);
            Audit::log('leader_updated','leadership',"User #{$id} → {$name} ({$title})");
            flash('success','Leader updated - greeting & profiles reflect it automatically.');
        }
        header('Location:'.url('/leadership'));exit;
    }
}
