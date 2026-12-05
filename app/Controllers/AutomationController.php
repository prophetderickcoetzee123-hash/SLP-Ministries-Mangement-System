<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class AutomationController
{
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','administration_leader'], true);
    }

    public function index(): void
    {
        Auth::require('settings');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Automation restricted'],'app'); exit; }

        (new View())->render('automation/index', [
            'title'=>'Automation & Workflows',
            'rules'=>Database::all('SELECT * FROM automation_rules ORDER BY area, name'),
            'runs'=>Database::all('SELECT r.*, ru.name AS rule_name, ru.area FROM automation_runs r JOIN automation_rules ru ON ru.id=r.rule_id ORDER BY r.id DESC LIMIT 60'),
            'stats'=>[
                'enabled'=>(int)Database::scalar('SELECT COUNT(*) FROM automation_rules WHERE enabled=1'),
                'disabled'=>(int)Database::scalar('SELECT COUNT(*) FROM automation_rules WHERE enabled=0'),
                'runs_today'=>(int)Database::scalar('SELECT COUNT(*) FROM automation_runs WHERE created_at>=CURDATE()'),
                'failed'=>(int)Database::scalar("SELECT COUNT(*) FROM automation_runs WHERE status='failed'"),
            ],
        ], 'app');
    }

    public function toggle(int $id): void
    {
        Auth::require('settings'); if (!self::allowed()) { http_response_code(403); exit; }
        Database::run('UPDATE automation_rules SET enabled=1-enabled WHERE id=?', [$id]);
        Audit::log('automation_toggled','automation',"Rule #{$id} toggled");
        flash('success','Rule updated.');
        header('Location:'.url('/automation'));exit;
    }

    /** Run all enabled scan-type rules now (safe, deduped). */
    public function run(): void
    {
        Auth::require('settings'); if (!self::allowed()) { http_response_code(403); exit; }
        $ran = self::executeScanRules();
        Audit::log('automation_run','automation',"Manual run - {$ran} actions");
        flash('success',"Automation run complete - {$ran} notifications/actions logged.");
        header('Location:'.url('/automation'));exit;
    }

    /** Insert a notification for a role's users (dedupe via automation_runs). */
    private static function notifyRole(string $role, string $msg, string $link, int $ruleId, string $subjectType, int $subjectId, string $action): bool
    {
        $users = Database::all("SELECT id FROM users WHERE role=? AND is_active=1", [$role]);
        if (in_array($role,['apostolic_overseer'],true)) $users = Database::all("SELECT id FROM users WHERE role='apostolic_overseer' AND is_active=1");
        $inserted=false;
        foreach ($users as $u) {
            if (NotificationController::muted('automation')) continue;
            // Dedupe per rule+subject+action+user via notifications link+type uniqueness is hard; use runs log per subject.
            $exists = Database::scalar("SELECT COUNT(*) FROM automation_runs WHERE rule_id=? AND subject_type=? AND subject_id=? AND action=? AND detail LIKE ?", [$ruleId,$subjectType,$subjectId,$action,'%user'.$u['id'].'%']);
            if ($exists) continue;
            Database::run('INSERT INTO notifications (user_id,type,message,link,is_read,town) VALUES (?,?,?,?,0,?)', [$u['id'],'automation',$msg,$link, ($subjectType==='member' ? Database::scalar('SELECT town FROM members WHERE id=?', [$subjectId]) : null)]);
            Database::run('INSERT INTO automation_runs (rule_id,subject_type,subject_id,action,status,detail) VALUES (?,?,?,?,?,?)', [$ruleId,$subjectType,$subjectId,$action,'success','user'.$u['id']]);
            $inserted=true;
        }
        return $inserted;
    }

    /** Resolve a GEN12 group's leader + assistant to active user ids (leader_id may be a user or member id). */
    private static function groupLeaderUserIds(int $gid): array
    {
        if (!$gid) return [];
        $g = Database::one('SELECT leader_id, assistant_leader_id FROM gen12_groups WHERE id=?', [$gid]);
        if (!$g) return [];
        $uids = [];
        foreach ([$g['leader_id'], $g['assistant_leader_id']] as $lid) {
            if (!$lid) continue;
            $uid = (int) Database::scalar('SELECT id FROM users WHERE id=? AND is_active=1', [$lid]);
            if (!$uid) $uid = (int) Database::scalar('SELECT user_id FROM members WHERE id=?', [$lid]);
            if ($uid) $uids[] = $uid;
        }
        return array_values(array_unique($uids));
    }

    /** Evaluate all enabled daily/weekly scan rules against live data. */
    public static function executeScanRules(): int
    {
        $count=0;
        $rules = Database::all('SELECT * FROM automation_rules WHERE enabled=1 AND trigger_type IN ("daily_scan","weekly_scan","on_request")');
        foreach ($rules as $r) {
            try {
                $did=false;
                switch ($r['code']) {
                    case 'missing_member_info':
                        foreach (Database::all("SELECT id,member_no,name FROM members WHERE status='active' AND deleted_at IS NULL AND (phone IS NULL OR phone='' OR email IS NULL OR email='') LIMIT 20") as $m)
                            $did |= self::notifyRole('administration_leader',"Member {$m['member_no']} {$m['name']} missing contact info",url('/members/'.$m['id']),$r['id'],'member',$m['id'],'missing_info_alert');
                        break;
                    case 'inactive_member':
                        foreach (Database::all("SELECT m.id,m.member_no,m.name FROM members m LEFT JOIN learner_profiles lp ON lp.member_id=m.id WHERE m.status='active' AND m.deleted_at IS NULL AND (lp.last_learning_at IS NULL OR lp.last_learning_at < DATE_SUB(NOW(),INTERVAL 60 DAY)) LIMIT 20") as $m)
                            $did |= self::notifyRole('care_leader',"Member {$m['member_no']} {$m['name']} inactive 60+ days",url('/members/'.$m['id']),$r['id'],'member',$m['id'],'inactive_alert');
                        break;
                    case 'birthday_reminder':
                        foreach (Database::all("SELECT id,member_no,name FROM members WHERE status='active' AND deleted_at IS NULL AND birthday IS NOT NULL AND DAYOFYEAR(birthday)=DAYOFYEAR(CURDATE()) LIMIT 10") as $m)
                            $did |= self::notifyRole('hospitality_leader',"Birthday today: {$m['name']} ({$m['member_no']}) - send greeting (consent checked)",url('/members/'.$m['id']),$r['id'],'member',$m['id'],'birthday_reminder');
                        break;
                    case 'followup_due':
                        foreach (Database::all("SELECT f.id,f.member_id,m.name,m.member_no FROM follow_ups f JOIN members m ON m.id=f.member_id WHERE f.status IN ('pending','scheduled') AND f.due_date<=DATE_ADD(CURDATE(),INTERVAL 2 DAY) LIMIT 20") as $f)
                            $did |= self::notifyRole('care_leader',"Follow-up due: {$f['name']} ({$f['member_no']})",url('/follow-up'),$r['id'],'followup',$f['id'],'followup_due');
                        break;
                    case 'missing_group_report':
                        foreach (Database::all("SELECT id,name FROM gen12_groups WHERE status='active'") as $g) {
                            $has = Database::scalar("SELECT COUNT(*) FROM lane_reports WHERE lane='gen12' AND detail LIKE ? AND created_at>=DATE_SUB(NOW(),INTERVAL 7 DAY)",['%'.$g['name'].'%']);
                            if (!$has) $did |= self::notifyRole('gen12_head_leader',"GEN12 group '{$g['name']}' missing weekly report",url('/gen12-groups'),$r['id'],'group',$g['id'],'missing_report');
                        }
                        break;
                    case 'academy_inactivity':
                        foreach (Database::all("SELECT lp.member_id,m.name,m.member_no FROM learner_profiles lp JOIN members m ON m.id=lp.member_id WHERE lp.status IN ('enrolled','in_progress') AND (lp.last_learning_at IS NULL OR lp.last_learning_at < DATE_SUB(NOW(),INTERVAL 14 DAY)) LIMIT 20") as $l)
                            $did |= self::notifyRole('discipleship_training',"Learner {$l['name']} inactive 14+ days",url('/academy'),$r['id'],'learner',$l['member_id'],'inactivity_alert');
                        break;
                    case 'academy_lesson_reminder':
                        foreach (Database::all("SELECT lp.member_id,m.name,m.member_no FROM learner_profiles lp JOIN members m ON m.id=lp.member_id WHERE lp.progress_pct BETWEEN 1 AND 99 AND lp.last_learning_at < DATE_SUB(NOW(),INTERVAL 7 DAY) LIMIT 15") as $l)
                            $did |= self::notifyRole('gen12_head_leader',"Academy reminder: {$l['name']} has unfinished lessons",url('/academy'),$r['id'],'learner',$l['member_id'],'lesson_reminder');
                        break;
                    case 'student_login_inactivity':
                        // Students enrolled but not logged in for 3+ days (or never) ->
                        // Overseer + that student's GEN12 group leader (Admin if no leader).
                        foreach (Database::all("SELECT lp.member_id,m.name,m.member_no,m.gen12_group_id,m.town,m.user_id,
                                (SELECT MAX(s.last_activity) FROM user_sessions s WHERE s.user_id=m.user_id) AS last_seen,
                                u.last_login_at
                            FROM learner_profiles lp JOIN members m ON m.id=lp.member_id
                            LEFT JOIN users u ON u.id=m.user_id
                            WHERE lp.status IN ('enrolled','in_progress') AND m.deleted_at IS NULL LIMIT 200") as $s) {
                            $seen = max(strtotime((string)($s['last_seen'] ?? '')) ?: 0, strtotime((string)($s['last_login_at'] ?? '')) ?: 0);
                            if ($seen && $seen > time() - 3 * 86400) continue;
                            $targets = array_map('intval', array_column(Database::all("SELECT id FROM users WHERE role='apostolic_overseer' AND is_active=1"), 'id'));
                            $leaders = self::groupLeaderUserIds((int) $s['gen12_group_id']);
                            if ($leaders) $targets = array_merge($targets, $leaders);
                            else $targets = array_merge($targets, array_map('intval', array_column(Database::all("SELECT id FROM users WHERE role='administration_leader' AND is_active=1"), 'id')));
                            $targets = array_values(array_unique(array_filter($targets)));
                            $days = $seen ? (int) round((time() - $seen) / 86400) : null;
                            $msg = "Student inactive - {$s['name']} ({$s['member_no']}) ".($days === null ? 'has NEVER logged into the portal' : "has not logged in for {$days} days").". Please follow up.";
                            $link = '/academy/learner/' . (int) $s['member_id'];
                            $inserted = false;
                            foreach ($targets as $uid) {
                                // Re-alert at most once every 7 days per student per user.
                                if ((int) Database::scalar("SELECT COUNT(*) FROM notifications WHERE user_id=? AND type='academy_inactivity' AND link=? AND created_at > DATE_SUB(NOW(), INTERVAL 7 DAY)", [$uid, $link])) continue;
                                Database::run("INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,'academy_inactivity',?,?,?)",
                                    [$uid, $msg, $link, $s['town'] ?? null]);
                                $inserted = true;
                            }
                            if ($inserted) $did = true;
                        }
                        break;
                    case 'zero_lessons':
                        foreach (Database::all("SELECT lp.member_id,m.name,m.member_no FROM learner_profiles lp JOIN members m ON m.id=lp.member_id WHERE lp.status IN ('enrolled','in_progress') AND lp.enrolled_at < DATE_SUB(NOW(),INTERVAL 3 DAY) AND NOT EXISTS (SELECT 1 FROM lesson_progress x WHERE x.member_id=lp.member_id AND x.status='completed') LIMIT 15") as $l)
                            $did |= self::notifyRole('discipleship_training',"⚠ {$l['name']} enrolled but completed ZERO lessons",url('/academy/learner/'.$l['member_id']),$r['id'],'learner',$l['member_id'],'zero_lessons');
                        break;
                    case 'repeated_fails':
                        foreach (Database::all("SELECT lp.member_id,m.name,m.member_no,COUNT(*) AS fails FROM lesson_progress lp2 JOIN learner_profiles lp ON lp.member_id=lp2.member_id JOIN members m ON m.id=lp.member_id JOIN academy_lessons l ON l.id=lp2.lesson_id WHERE l.pass_score IS NOT NULL AND lp2.quiz_score IS NOT NULL AND lp2.quiz_score < l.pass_score GROUP BY lp.member_id HAVING fails>=2 LIMIT 15") as $l)
                            $did |= self::notifyRole('discipleship_training',"⚠ {$l['name']} failed assessments {$l['fails']}× - needs support",url('/academy/learner/'.$l['member_id']),$r['id'],'learner',$l['member_id'],'repeated_fails');
                        break;
                    case 'stuck_progression':
                        foreach (Database::all("SELECT lp.member_id,m.name,m.member_no FROM learner_profiles lp JOIN members m ON m.id=lp.member_id WHERE lp.progress_pct>=100 AND lp.status='completed' AND NOT EXISTS (SELECT 1 FROM academy_progressions p WHERE p.member_id=lp.member_id AND p.status IN ('approved','requested')) LIMIT 15") as $l)
                            $did |= self::notifyRole('main_leadership',"⏳ {$l['name']} at 100% - progression never requested/approved",url('/academy/progression-queue'),$r['id'],'learner',$l['member_id'],'stuck_progression');
                        break;
                    case 'weekly_prayer':
                        // Fires once per week (Sundays) - queues prayer point to all members & leaders.
                        if (date('w') === '0') {
                            $weekKey = date('o-\WW');
                            $sent = (int)Database::scalar("SELECT COUNT(*) FROM automation_runs WHERE rule_id=? AND action='weekly_prayer' AND subject_id=?", [$r['id'], (int)str_replace('W','',substr($weekKey,-2))]);
                            if (!$sent) {
                                $body = "This week we pray for: strengthened families, youth in their calling, and wisdom for leadership. - SLPM";
                                $recips = Database::all("SELECT id,name,phone,consent_sms,consent_whatsapp FROM members WHERE status='active' AND deleted_at IS NULL AND (consent_sms=1 OR consent_whatsapp=1)");
                                $leaders = Database::all("SELECT id,name,phone FROM users WHERE is_active=1 AND role NOT IN ('member')");
                                $queued = 0;
                                foreach (array_merge($recips,$leaders) as $p) {
                                    if (empty($p['phone'])) continue;
                                    $ch = !empty($p['consent_whatsapp']) ? 'whatsapp' : 'sms';
                                    Database::run("INSERT INTO comm_messages (channel,recipient_type,recipient_label,subject,body,status,created_at) VALUES (?, 'member', ?, 'Weekly Prayer Point', ?, 'queued', NOW())",
                                        [$ch, $p['name'] ?? 'Member', "SLPM Prayer Point - ".date('d M').": {$body}"]);
                                    $queued++;
                                }
                                Database::run("INSERT INTO automation_runs (rule_id,subject_type,subject_id,action,status,detail) VALUES (?,'week',1,'weekly_prayer','success',?)", [$r['id'], "queued {$queued} messages"]);
                                $did = true;
                            }
                        }
                        break;
                    case 'pending_approvals':
                        $n=(int)Database::scalar("SELECT COUNT(*) FROM academy_progressions WHERE status='requested'");
                        if($n>0) $did |= self::notifyRole('main_leadership',"{$n} academy progression request(s) pending approval",url('/academy/progression-queue'),$r['id'],'system',0,'pending_approvals');
                        break;
                    case 'overdue_tasks':
                        $n=(int)Database::scalar("SELECT COUNT(*) FROM lane_tasks WHERE status='open' AND due_date<CURDATE()")+ (int)Database::scalar("SELECT COUNT(*) FROM leadership_actions WHERE status='open' AND due_date<CURDATE()");
                        if($n>0) $did |= self::notifyRole('main_leadership',"{$n} overdue task(s) across lanes/leadership",url('/leadership'),$r['id'],'system',0,'overdue_tasks');
                        break;
                    case 'leadership_meeting':
                        foreach (Database::all("SELECT id,title,meeting_date FROM leadership_meetings WHERE status='scheduled' AND meeting_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 3 DAY)") as $mt)
                            $did |= self::notifyRole('main_leadership',"Leadership meeting '{$mt['title']}' on {$mt['meeting_date']}",url('/leadership'),$r['id'],'meeting',$mt['id'],'meeting_reminder');
                        break;
                    case 'event_reminder':
                        foreach (Database::all("SELECT id,title,event_date FROM church_events WHERE status='scheduled' AND event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY)") as $ev)
                            $did |= self::notifyRole('administration_leader',"Upcoming event: {$ev['title']} ({$ev['event_date']})",url('/calendar'),$r['id'],'event',$ev['id'],'event_reminder');
                        break;
                }
                Database::run('UPDATE automation_rules SET last_run_at=NOW() WHERE id=?',[$r['id']]);
                if ($did) $count++;
            } catch (\Throwable $e) {
                Database::run("INSERT INTO automation_runs (rule_id,action,status,detail) VALUES (?,?,'failed',?)",[$r['id'],'scan_error',substr($e->getMessage(),0,200)]);
            }
        }
        return $count;
    }
}
