<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\Audit;

final class AcademyController
{
    private const LEVELS = [1=>'Babies in Christ',2=>'Foundational Discipleship',3=>'Growing Disciples',4=>'Mature Disciples',5=>'Ministry Leadership & Deployment',6=>'Advanced Ministry Leadership',7=>'Pastoral & Care Foundations',8=>'Discipleship Multiplication',9=>'Apostolic & Prophetic Preparation',10=>'Master Ministry & Legacy'];

    private static function canManage(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership'], true);
    }

    /** Training materials (courses/lessons/videos/PDFs) - Overseer ONLY, except designated exceptions. */
    private static function canManageMaterials(): bool
    {
        $u = Auth::user() ?? [];
        if (($u['role'] ?? '') !== 'apostolic_overseer') return false;
        // Overseer (Derick) AND First Lady (Chantel, id 4) may upload/manage training materials.
        return true;
    }

    /** Scope learners visible to this role. Returns [sql, params] for learner_profiles lp JOIN members m. */
    private function learnerScope(): array
    {
        $role = Auth::user()['role'] ?? '';
        $del = 'm.deleted_at IS NULL';
        switch ($role) {
            case 'member':
                $mid = (int) (Database::scalar('SELECT id FROM members WHERE user_id=?', [Auth::user()['id']]) ?? 0);
                return ["{$del} AND m.id = ?", [$mid]];
            case 'gen12_group_leader':
                $gid = (int) (Database::scalar('SELECT leader_group_id FROM users WHERE id=?', [Auth::user()['id']]) ?? 0);
                return ["{$del} AND m.gen12_group_id = ?", [$gid ?: -1]];
            case 'gen12_head_leader':
                return ["{$del} AND m.gen12_group_id IS NOT NULL", []];
            case 'apostolic_overseer': // Overseer + First Lady only
                return [$del, []];
            default:
                // Admin approves enrolments but CANNOT see progress; no other role sees learner progress.
                return ['1 = 0', []];
        }
    }

    public function index(): void
    {
        Auth::require('academy');

        // Keep automation alerts (incl. 3-day student inactivity) running even without cron:
        // scan at most once every 6 hours when the Overseer opens the Academy.
        if ((Auth::user()['role'] ?? '') === 'apostolic_overseer') {
            try {
                $lastRun = Database::scalar('SELECT MAX(last_run_at) FROM automation_rules');
                if (!$lastRun || strtotime((string) $lastRun) < time() - 21600) {
                    AutomationController::executeScanRules();
                }
            } catch (\Throwable $e) { /* non-fatal */ }
        }

        [$scopeSql, $scopeParams] = $this->learnerScope();

        $learners = Database::all(
            "SELECT lp.*, m.member_no, m.name AS member_name, m.gen12_group_id, g.name AS group_name, m.town, m.region
             FROM learner_profiles lp
             JOIN members m ON m.id = lp.member_id
             LEFT JOIN gen12_groups g ON g.id = m.gen12_group_id
             WHERE {$scopeSql} ORDER BY lp.progress_pct DESC LIMIT 300",
            $scopeParams
        );

        $stats = [
            'total' => count($learners),
            'active' => count(array_filter($learners, fn($l) => in_array($l['status'], ['enrolled','in_progress']))),
            'completed' => count(array_filter($learners, fn($l) => $l['status'] === 'completed')),
            'ready' => count(array_filter($learners, fn($l) => (int)$l['progress_pct'] >= 80 && (int)$l['academy_level'] < 5)),
            'certs_pending' => (int) (Database::scalar("SELECT COUNT(*) FROM academy_certificates WHERE status='pending'") ?? 0),
        ];

        // Inactivity: last learning activity vs thresholds.
        $warn = (int) (Database::scalar("SELECT setting_value FROM academy_settings WHERE setting_key='inactivity_warn_days'") ?? 14);
        $inact = array_filter($learners, function ($l) use ($warn) {
            $last = $l['last_learning_at'] ? strtotime($l['last_learning_at']) : strtotime($l['enrolled_at'] ?? 'now');
            return (time() - $last) > $warn * 86400 && !in_array($l['status'], ['completed'], true);
        });

        (new View())->render('academy/index', [
            'title' => 'GEN12 Academy', 'learners' => $learners, 'stats' => $stats,
            'inactCount' => count($inact), 'inactDays' => $warn,
            'levels' => Database::all('SELECT * FROM academy_levels ORDER BY level_no'),
            'canManage' => self::canManage(),
            'isMember' => (Auth::user()['role'] ?? '') === 'member',
        ], 'app');
    }

    /** Learner detail: courses, lessons, progress, videos, progression, certs. */
    public function learner(int $memberId): void
    {
        Auth::require('academy');
        [$scopeSql, $scopeParams] = $this->learnerScope();
        $learner = Database::one(
            "SELECT lp.*, m.member_no, m.name AS member_name, m.gen12_group_id, g.name AS group_name, m.town, m.region, m.user_id, m.email AS member_email, pu.email AS portal_email
             FROM learner_profiles lp JOIN members m ON m.id=lp.member_id
             LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id
             LEFT JOIN users pu ON pu.id=m.user_id
             WHERE lp.member_id=? AND ({$scopeSql})",
            array_merge([$memberId], $scopeParams)
        );
        if (!$learner) { http_response_code(404); (new View())->render('errors/404',['title'=>'Learner not found'],'app'); exit; }

        $levelId = (int) ($learner['level_id'] ?? $learner['academy_level']);
        $courses = Database::all(
            "SELECT c.*, l.name AS level_name FROM academy_courses c
             JOIN academy_levels l ON l.id=c.level_id
             WHERE c.level_id=? AND c.status='published' ORDER BY c.id", [$levelId]);

        $courseIds = array_column($courses, 'id');
        $lessons = [];
        if ($courseIds) {
            $in = implode(',', array_map('intval', $courseIds));
            $lessonRows = Database::all("SELECT * FROM academy_lessons WHERE course_id IN ({$in}) AND is_published=1 ORDER BY course_id, sort_order, id");
            $prog = Database::all('SELECT * FROM lesson_progress WHERE member_id=?', [$memberId]);
            $progMap = array_column($prog, null, 'lesson_id');
            foreach ($lessonRows as $ls) { $ls['_progress'] = $progMap[$ls['id']] ?? null; $lessons[$ls['course_id']][] = $ls; }
        }

        // Sequential lock: lessons unlock in order - a lesson is locked until
        // every earlier lesson (by course order then sort_order) is completed.
        $ordered = [];
        foreach ($courses as $c) foreach (($lessons[$c['id']] ?? []) as $ls) $ordered[] = $ls;
        $blocked = false;
        foreach ($ordered as &$ls) {
            $done = ($ls['_progress']['status'] ?? '') === 'completed';
            $ls['_locked'] = $blocked && !$done;
            if (!$done) $blocked = true; // everything after first incomplete is locked
        }
        unset($ls);

        (new View())->render('academy/learner', [
            'title' => $learner['member_name'] . ' - Academy', 'learner' => $learner,
            'courses' => $courses, 'lessons' => $lessons,
            'certs' => Database::all('SELECT * FROM academy_certificates WHERE member_id=? ORDER BY created_at DESC', [$memberId]),
            'progressions' => Database::all('SELECT p.*, u.name AS decider FROM academy_progressions p LEFT JOIN users u ON u.id=p.decided_by WHERE p.member_id=? ORDER BY p.created_at DESC', [$memberId]),
            'activity' => Database::all('SELECT * FROM academy_activity WHERE member_id=? ORDER BY created_at DESC LIMIT 30', [$memberId]),
            'assessments' => Database::all('SELECT * FROM academy_assessments WHERE member_id=? ORDER BY id DESC', [$memberId]),
            'last_login' => Database::scalar('SELECT MAX(s.last_activity) FROM user_sessions s JOIN members m ON m.user_id=s.user_id WHERE m.id=?', [$memberId]),
            'quizBlocked' => (int) Database::scalar("SELECT COUNT(*) FROM lesson_progress WHERE member_id=? AND quiz_attempts>=2 AND (quiz_score IS NULL OR quiz_score<80)", [$memberId]),
            'levels' => Database::all('SELECT * FROM academy_levels ORDER BY level_no'),
            'canManage' => self::canManage(),
            'canApprove' => in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership'], true),
        ], 'app');
    }

    /** Tracking board: every visible student - last login, per-topic video watch + quiz papers. */
    public function tracking(): void
    {
        Auth::require('academy');
        [$scopeSql, $scopeParams] = $this->learnerScope();
        $learners = Database::all(
            "SELECT lp.member_id, lp.academy_level, lp.level_id, lp.status AS lp_status, lp.progress_pct,
                    m.member_no, m.name AS member_name, m.gen12_group_id, g.name AS group_name, m.town,
                    u.last_login_at,
                    (SELECT MAX(s.last_activity) FROM user_sessions s WHERE s.user_id=m.user_id) AS last_seen
             FROM learner_profiles lp JOIN members m ON m.id=lp.member_id
             LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id
             LEFT JOIN users u ON u.id=m.user_id
             WHERE {$scopeSql} ORDER BY m.name LIMIT 300",
            $scopeParams
        );

        $memberIds = array_map('intval', array_column($learners, 'member_id'));

        $courses = Database::all("SELECT id, level_id, title FROM academy_courses WHERE status='published' ORDER BY level_id, id");
        $courseById = array_column($courses, null, 'id');
        $levelCourses = [];
        foreach ($courses as $c) $levelCourses[(int) $c['level_id']][] = (int) $c['id'];

        $lessonsByCourse = [];
        foreach (Database::all('SELECT * FROM academy_lessons WHERE is_published=1 ORDER BY course_id, sort_order, id') as $l)
            $lessonsByCourse[(int) $l['course_id']][] = $l;

        $prog = [];
        if ($memberIds) {
            $in = implode(',', $memberIds);
            foreach (Database::all("SELECT * FROM lesson_progress WHERE member_id IN ({$in})") as $r)
                $prog[(int) $r['member_id']][(int) $r['lesson_id']] = $r;
        }

        foreach ($learners as &$lr) {
            $mid = (int) $lr['member_id'];
            $lvl = (int) ($lr['level_id'] ?: $lr['academy_level']);
            $rows = []; $blocked = false; $passed = 0; $failed = 0; $done = 0; $quizBlocked = 0;
            foreach (($levelCourses[$lvl] ?? []) as $cid) {
                foreach (($lessonsByCourse[$cid] ?? []) as $ls) {
                    $p = $prog[$mid][(int) $ls['id']] ?? null;
                    $isDone = ($p['status'] ?? '') === 'completed';
                    $locked = $blocked && !$isDone;
                    if (!$isDone) $blocked = true; else $done++;
                    $hasPaper = $p && !empty($p['quiz_answers']);
                    $score = ($p && $p['quiz_score'] !== null && $p['quiz_score'] !== '') ? (int) $p['quiz_score'] : null;
                    if ($hasPaper && $score !== null) { $score >= 80 ? $passed++ : $failed++; }
                    if ($p && (int) $p['quiz_attempts'] >= 2 && ($score === null || $score < 80)) $quizBlocked++;
                    $rows[] = ['lesson' => $ls, 'course' => $courseById[$cid] ?? null, 'p' => $p, 'locked' => $locked, 'paper' => (bool) $hasPaper, 'score' => $score];
                }
            }
            $lr['_rows'] = $rows; $lr['_passed'] = $passed; $lr['_failed'] = $failed; $lr['_done'] = $done; $lr['_quizBlocked'] = $quizBlocked;
            $seen = max(strtotime((string) ($lr['last_seen'] ?? '')) ?: 0, strtotime((string) ($lr['last_login_at'] ?? '')) ?: 0);
            $lr['_last_login'] = $seen ?: null;
            $lr['_inactive'] = !$seen || $seen < time() - 3 * 86400;
        }
        unset($lr);

        (new View())->render('academy/tracking', [
            'title' => 'Student Tracking', 'learners' => $learners,
        ], 'app');
    }

    /** Video/lesson progress heartbeat - the ONLY thing that marks progress. */
    public function progress(): void
    {
        Auth::require('academy');
        header('Content-Type: application/json');
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);
        $memberId = (int) ($_POST['member_id'] ?? 0);

        // Members can only report on themselves; staff on learners in scope.
        $role = Auth::user()['role'] ?? '';
        if ($role === 'member') {
            $memberId = (int) (Database::scalar('SELECT id FROM members WHERE user_id=?', [Auth::user()['id']]) ?? 0);
        } else {
            [$s, $p] = $this->learnerScope();
            $ok = Database::scalar("SELECT m.id FROM learner_profiles lp JOIN members m ON m.id=lp.member_id WHERE lp.member_id=? AND ({$s})", array_merge([$memberId], $p));
            if (!$ok) { http_response_code(403); echo json_encode(['error'=>'forbidden']); return; }
        }
        if (!$memberId || !$lessonId) { http_response_code(400); echo json_encode(['error'=>'bad request']); return; }

        // Unpublished topics cannot receive student progress.
        if (($role ?? '') === 'member' && !(int) Database::scalar('SELECT is_published FROM academy_lessons WHERE id=?', [$lessonId])) {
            http_response_code(403); echo json_encode(['error'=>'unpublished','message'=>'This topic is not available.']); return;
        }

        // Sequential gate: reject progress on locked lessons (staff bypass for corrections).
        if (($role ?? '') !== 'apostolic_overseer' && ($role ?? '') !== 'main_leadership') {
            if ($this->isLessonLocked($memberId, $lessonId)) {
                http_response_code(403); echo json_encode(['error'=>'locked','message'=>'Complete the previous lesson first.']); return;
            }
        }

        $pos = max(0, (int) ($_POST['position'] ?? 0));
        $pct = min(100, max(0, (int) ($_POST['pct'] ?? 0)));
        $delta = max(0, (int) ($_POST['delta_sec'] ?? 0));
        $type = (string) ($_POST['type'] ?? 'video');
        $isPdf = $type === 'pdf';

        $row = Database::one('SELECT * FROM lesson_progress WHERE member_id=? AND lesson_id=?', [$memberId, $lessonId]);
        $verified = (int) ($row['verified_watch_sec'] ?? 0);
        $pdfVerified = (int) ($row['pdf_verified_sec'] ?? 0);
        $attempts = (int) ($row['attempts'] ?? 0);
        $status = $row['status'] ?? 'in_progress';

        $ls = Database::one('SELECT * FROM academy_lessons WHERE id=?', [$lessonId]);
        $hasPdf = $ls && ($ls['lesson_type'] === 'pdf' || (bool) preg_match('/\.(pdf|docx)(\?|#|$)/i', implode(' ', array_filter([$ls['pdf_url'] ?? '', $ls['file_path'] ?? '', $ls['content_url'] ?? '', $ls['external_url'] ?? '']))));
        $hasQuiz = (int) Database::scalar('SELECT COUNT(*) FROM lesson_quiz_questions WHERE lesson_id=?', [$lessonId]) > 0 || $hasPdf;
        // PDF must be read for ~10% of the topic duration (min 1 min, max 10 min).
        $pdfNeed = $ls && (int) ($ls['duration_min'] ?? 0) > 0 ? min(600, max(60, (int) $ls['duration_min'] * 6)) : 120;

        if ($isPdf) {
            // PDF read-time tracked separately - quiz stays locked until this is met.
            $pdfVerified += min($delta, 60);
            if ($pdfVerified >= $pdfNeed) {
                $status = $hasQuiz ? 'in_progress' : 'completed';
            }
        } elseif ($type === 'video') {
            // Verified watch time = accumulated playback deltas, capped at lesson duration.
            $verified += min($delta, 30); // ignore >30s jumps (seeking)
            $attempts += (($_POST['started'] ?? '') === '1') ? 1 : 0;
            // Completes at ~100% watched - but if the topic has a quiz, stay in_progress until quiz submitted.
            if ($pct >= 98) {
                $status = $hasQuiz ? 'in_progress' : 'completed';
            }
        } elseif ($pct >= 100 || $type === 'quiz') {
            $score = isset($_POST['score']) ? min(100, max(0, (int) $_POST['score'])) : null;
            Database::run(
                'INSERT INTO lesson_progress (member_id,lesson_id,status,quiz_score,completed_at) VALUES (?,?,?,?,NOW())
                 ON DUPLICATE KEY UPDATE status="completed", quiz_score=VALUES(quiz_score), completed_at=COALESCE(completed_at,NOW())',
                [$memberId, $lessonId, 'completed', $score]
            );
        }

        // Completion gate: must actually consume the material first.
        if ($status === 'completed' || (int) ($_POST['completed'] ?? 0) === 1) {
            if ($isPdf) {
                if ($pdfVerified < $pdfNeed) {
                    http_response_code(422); echo json_encode(['error'=>'incomplete','message'=>'Keep reading the PDF first.']); return;
                }
            } else {
                $needSec = (($ls['duration_min'] ?? 0) * 60 * 0.9);
                $minVerified = $needSec > 0 ? (int) $needSec : 300;
                if ($verified < $minVerified) {
                    http_response_code(422); echo json_encode(['error'=>'incomplete','message'=>'Finish watching the video first.']); return;
                }
            }
        }

        Database::run(
            'INSERT INTO lesson_progress (member_id,lesson_id,status,video_position_sec,video_pct,verified_watch_sec,pdf_verified_sec,attempts,opened_at,last_position_sec)
             VALUES (?,?,?,?,?,?,?,?,NOW(),?)
             ON DUPLICATE KEY UPDATE video_position_sec=VALUES(video_position_sec), video_pct=VALUES(video_pct),
               verified_watch_sec=GREATEST(verified_watch_sec, VALUES(verified_watch_sec)),
               pdf_verified_sec=GREATEST(pdf_verified_sec, VALUES(pdf_verified_sec)), attempts=GREATEST(attempts, VALUES(attempts)),
               last_position_sec=VALUES(last_position_sec),
               opened_at=COALESCE(opened_at, NOW()),
               status=IF(status="completed","completed",VALUES(status))',
            [$memberId, $lessonId, $status, $pos, $pct, $verified, $pdfVerified, $attempts, $pos]
        );

        Database::run('UPDATE learner_profiles SET last_learning_at=NOW(), total_learning_minutes=total_learning_minutes+? WHERE member_id=?',
            [intdiv($delta, 60), $memberId]);
        Database::run('INSERT INTO academy_activity (member_id,lesson_id,action,meta) VALUES (?,?,?,?)',
            [$memberId, $lessonId, 'progress', "{$type} {$pct}% @{$pos}s"]);

        // Recalculate learner progress across all required lessons.
        $this->recalcProgress($memberId);
        echo json_encode(['ok' => true, 'status' => $status]);
    }

    /** True if any earlier lesson in the learner's level sequence is incomplete. */
    private function isLessonLocked(int $memberId, int $lessonId): bool
    {
        $learner = Database::one('SELECT academy_level, level_id FROM learner_profiles WHERE member_id=?', [$memberId]);
        if (!$learner) return true;
        $levelId = (int) ($learner['level_id'] ?? $learner['academy_level']);
        $courseIds = array_column(Database::all("SELECT id FROM academy_courses WHERE level_id=? AND status='published' ORDER BY id", [$levelId]), 'id');
        if (!$courseIds) return false;
        $in = implode(',', array_map('intval', $courseIds));
        $lessons = Database::all("SELECT id FROM academy_lessons WHERE course_id IN ({$in}) AND is_published=1 ORDER BY course_id, sort_order, id");
        $done = array_column(Database::all("SELECT lesson_id FROM lesson_progress WHERE member_id=? AND status='completed'", [$memberId]), 'lesson_id');
        foreach ($lessons as $ls) {
            if ((int)$ls['id'] === $lessonId) return false; // reached target - unlocked
            if (!in_array((int)$ls['id'], array_map('intval',$done), true)) return true; // earlier incomplete → locked
        }
        return false;
    }

    /** Recompute learner_profiles.progress_pct from lesson completion. */
    private function recalcProgress(int $memberId): void
    {
        $learner = Database::one('SELECT academy_level, level_id FROM learner_profiles WHERE member_id=?', [$memberId]);
        if (!$learner) return;
        $levelId = (int) ($learner['level_id'] ?? $learner['academy_level']);
        $total = (int) Database::scalar(
            "SELECT COUNT(*) FROM academy_lessons al JOIN academy_courses c ON c.id=al.course_id
             WHERE c.level_id=? AND c.status='published' AND al.is_required=1 AND al.is_published=1", [$levelId]);
        if ($total === 0) return;
        $done = (int) Database::scalar(
            "SELECT COUNT(*) FROM lesson_progress lp JOIN academy_lessons al ON al.id=lp.lesson_id
             JOIN academy_courses c ON c.id=al.course_id
             WHERE lp.member_id=? AND lp.status='completed' AND c.level_id=? AND c.status='published' AND al.is_required=1 AND al.is_published=1", [$memberId, $levelId]);
        $pct = (int) round($done / $total * 100);
        $status = $pct >= 100 ? 'completed' : ($pct > 0 ? 'in_progress' : 'enrolled');
        Database::run('UPDATE learner_profiles SET progress_pct=?, status=? WHERE member_id=?', [$pct, $status, $memberId]);
    }

    /** Overseer reviews a submitted level test - pass/fail. */
    public function reviewAssessment(int $id): void
    {
        Auth::require('academy');
        if ((Auth::user()['role'] ?? '') !== 'apostolic_overseer') { http_response_code(403); exit; }
        $a = Database::one('SELECT * FROM academy_assessments WHERE id=?', [$id]);
        if (!$a) { http_response_code(404); exit; }
        $pass = $a['score'] >= ceil($a['total']*0.8);
        Database::run('UPDATE academy_assessments SET status=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?',
            [$pass?'passed':'failed', Auth::user()['id'], $id]);
        Audit::log('academy_test_reviewed','academy',"Assessment #{$id} → ".($pass?'passed':'failed'));
        // Notify GEN12 group leader + head leader on BOTH pass and fail.
        {
            $mem = Database::one('SELECT m.name,m.member_no,m.gen12_group_id,g.leader_id FROM members m LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id WHERE m.id=?', [$a['member_id']]);
            $answers = json_decode($a['answers'] ?? '[]', true) ?: [];
            $qs = Database::all('SELECT id,question,correct_index FROM academy_questions WHERE level_id=? AND paper=? ORDER BY sort_order', [$a['level_id'], $a['paper'] ?? 1]);
            $paper = '';
            foreach ($qs as $qi=>$q) {
                $opts = json_decode(Database::scalar('SELECT options FROM academy_questions WHERE id=?',[$q['id']]) ?? '[]', true) ?: [];
                $paper .= ($qi+1).'. '.$q['question'].' ['.($opts[$q['correct_index']] ?? '?')."] student:".($opts[$answers[$q['id']]] ?? 'blank')."\n";
            }
            $body = "{$mem['name']} ({$mem['member_no']}) ".($pass?'PASSED':'FAILED')." Level {$a['level_id']} test - {$a['score']}/{$a['total']}.\n\nTEST PAPER:\n".substr($paper,0,1500);
            $targets = array_filter([$mem['leader_id'] ?? 0, (int)Database::scalar("SELECT id FROM users WHERE role='gen12_head_leader' AND is_active=1 LIMIT 1")]);
            foreach ($targets as $uid) {
                Database::run("INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,'test_result',?,?,?)",
                    [$uid, "Student ".($pass?'passed':'failed')." level test - view paper: {$mem['name']} ({$mem['member_no']}) ".($pass?'PASSED':'FAILED')." Level {$a['level_id']} - {$a['score']}/{$a['total']}".($pass?'':' - needs follow-up'), '/academy/assessment/'.$id, Database::scalar('SELECT town FROM members WHERE id=?', [$a['member_id']])]);
            }
            // Notify the student of the result too.
            $suid = (int)Database::scalar('SELECT user_id FROM members WHERE id=?', [$a['member_id']]);
            if ($suid) Database::run("INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,'test_result',?,?,?)",
                [$suid, "Your Level {$a['level_id']} test: {$a['score']}/{$a['total']} - ".($pass?'PASSED':'FAILED').'.', '/my-training', Database::scalar('SELECT town FROM members WHERE id=?', [$a['member_id']])]);
        }
        flash('success','Assessment '.($pass?'PASSED':'FAILED').' - score '.$a['score'].'/'.$a['total']);
        header('Location:'.url('/academy/learner/'.$a['member_id']));exit;
    }

    /** Enroll a member into Academy Level 1 (Babies in Christ). */
    public function enroll(int $memberId): void
    {
        Auth::require('academy');
        if (!in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','administration_leader','gen12_head_leader','gen12_group_leader'], true)) { http_response_code(403); exit; }
        $exists = Database::scalar('SELECT COUNT(*) FROM learner_profiles WHERE member_id=?', [$memberId]);
        if ($exists) { flash('info','Already enrolled.'); header('Location:'.url('/members/'.$memberId)); exit; }
        $no = 'LRN-'.str_pad((string)((int)Database::scalar('SELECT COUNT(*) FROM learner_profiles')+1),4,'0',STR_PAD_LEFT);
        Database::run("INSERT INTO learner_profiles (member_id,learner_no,academy_level,level_id,progress_pct,status,enrolled_at) VALUES (?,?,1,1,0,'pending',NOW())",
            [$memberId,$no]);
        // Notify Overseer + First Lady (all overseer-role accounts) for approval.
        foreach (Database::all("SELECT id FROM users WHERE role='apostolic_overseer' AND is_active=1") as $o) {
            Database::run("INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,'academy_enrollment',?,?,?)", [$o['id'], Database::scalar('SELECT CONCAT(name," (",member_no,")") FROM members WHERE id=?', [$memberId])." requested Babies in Christ enrolment - approve now", '/academy/enrollments', Database::scalar('SELECT town FROM members WHERE id=?', [$memberId])]);
        }
        Audit::log('academy_enrollment_requested','academy',"Member #{$memberId} enrolment pending approval");
        flash('success','Enrolment requested - awaiting Overseer approval.');
        header('Location:'.url('/members/'.$memberId));exit;
    }

    /** View a submitted test paper - Overseer, leaders (scoped), student (own). */
    public function assessment(int $id): void
    {
        Auth::require('academy');
        $a = Database::one('SELECT * FROM academy_assessments WHERE id=?', [$id]);
        if (!$a) { http_response_code(404); exit; }
        $role = Auth::user()['role'] ?? '';
        $uid = Auth::user()['id'] ?? 0;
        // Student sees own paper only after review.
        if ($role === 'member') {
            $mid = (int)Database::scalar('SELECT id FROM members WHERE user_id=?', [$uid]);
            if ($mid !== (int)$a['member_id']) { http_response_code(403); exit; }
        } elseif (!in_array($role,['apostolic_overseer','main_leadership','gen12_head_leader','gen12_group_leader'],true)) { http_response_code(403); exit; }
        $qs = Database::all('SELECT * FROM academy_questions WHERE level_id=? AND paper=? ORDER BY sort_order', [$a['level_id'], $a['paper'] ?? 1]);
        $answers = json_decode($a['answers'] ?? '[]', true) ?: [];
        $mem = Database::one('SELECT name,member_no FROM members WHERE id=?', [$a['member_id']]);
        (new View())->render('academy/assessment', ['title'=>'Test Paper','a'=>$a,'qs'=>$qs,'answers'=>$answers,'mem'=>$mem], 'app');
    }

    /** Leader/Overseer view of a student's topic quiz paper - questions, picks, correct answers. */
    public function quizPaper(int $memberId, int $lessonId): void
    {
        Auth::require('academy');
        // Visibility: student's own GEN12 group leader, GEN12 head leader, Overseer/First Lady.
        // Admin (administration_leader) may view ONLY when the student has no GEN12 group leader.
        [$scopeSql, $scopeParams] = $this->learnerScope();
        $visible = Database::scalar("SELECT COUNT(*) FROM learner_profiles lp JOIN members m ON m.id=lp.member_id WHERE lp.member_id=? AND ({$scopeSql})", array_merge([$memberId], $scopeParams));
        if (!$visible && (Auth::user()['role'] ?? '') === 'administration_leader') {
            $hasLeader = (bool) Database::scalar('SELECT g.leader_id FROM members m LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id WHERE m.id=?', [$memberId]);
            if (!$hasLeader) $visible = 1;
        }
        if (!$visible) { http_response_code(403); exit; }
        $lp = Database::one('SELECT * FROM lesson_progress WHERE member_id=? AND lesson_id=? AND quiz_answers IS NOT NULL ORDER BY quiz_attempts DESC LIMIT 1', [$memberId,$lessonId]);
        if (!$lp) { http_response_code(404); exit; }
        $rv = json_decode($lp['quiz_answers'],true) ?: [];
        $mem = Database::one('SELECT id,name,member_no FROM members WHERE id=?', [$memberId]);
        $ls = Database::one('SELECT title FROM academy_lessons WHERE id=?', [$lessonId]);
        (new View())->render('academy/quiz_paper', ['title'=>'Quiz Paper','rv'=>$rv,'mem'=>$mem,'ls'=>$ls,'lp'=>$lp], 'app');
    }

    /** Admin Head/Team or First Lady resets a student's failed quiz/test attempts. Overseer-only audit. */
    public function resetAttempts(int $memberId): void
    {
        Auth::require('academy');
        if (!in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','administration_leader'], true)) { http_response_code(403); exit; }
        Database::run('UPDATE lesson_progress SET quiz_attempts=0, quiz_score=NULL WHERE member_id=?', [$memberId]);
        Database::run("DELETE FROM academy_assessments WHERE member_id=? AND status='failed'", [$memberId]);
        Audit::log('quiz_reset','academy',"Attempts reset for member #{$memberId} by ".(Auth::user()['name']??Auth::user()['email'])." (".Auth::user()['role'].")");
        flash('success','Quiz/test attempts reset - student can try again.');
        header('Location:'.url('/academy/learner/'.$memberId));exit;
    }

    /** Pending enrolments awaiting Overseer/First Lady approval. */
    public function enrollments(): void
    {
        Auth::require('academy');
        if (!in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','administration_leader'], true)) { http_response_code(403); exit; }
        (new View())->render('academy/enrollments', [
            'title'=>'Enrollment Approvals',
            'pending'=>Database::all("SELECT lp.*, m.name AS member_name, m.member_no, m.phone, m.gen12_group_id,
                    g.name AS group_name, g.leader_id, lu.name AS leader_name
                FROM learner_profiles lp JOIN members m ON m.id=lp.member_id
                LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id
                LEFT JOIN users lu ON lu.id=g.leader_id
                WHERE lp.status='pending' ORDER BY lp.enrolled_at"),
        ], 'app');
    }

    /** Overseer/Admin approves a pending enrolment → activates student + sends login details. */
    public function approveEnrollment(int $memberId): void
    {
        Auth::require('academy');
        if (!in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','administration_leader'], true)) { http_response_code(403); exit; }
        $lp = Database::one("SELECT * FROM learner_profiles WHERE member_id=? AND status='pending'", [$memberId]);
        if (!$lp) { flash('info','No pending enrolment.'); header('Location:'.url('/academy')); exit; }
        Database::run("UPDATE learner_profiles SET status='enrolled' WHERE member_id=?", [$memberId]);

        // Provision the student login: student number (member_no) becomes the username,
        // a temporary password is generated and the student MUST change it at first login.
        $m = Database::one('SELECT * FROM members WHERE id=?', [$memberId]);
        $studentNo = trim((string) ($m['member_no'] ?? '')) ?: (string) $lp['learner_no'];
        $tempPass  = 'SLP-' . strtoupper(bin2hex(random_bytes(3)));
        $uid = (int) ($m['user_id'] ?? 0);
        // If the linked account is a STAFF account (not a member portal), do NOT touch it -
        // create a separate student account instead so staff logins are never hijacked.
        if ($uid && Database::scalar("SELECT role FROM users WHERE id=?", [$uid]) !== 'member') $uid = 0;

        if (!$uid) {
            $email = trim((string) ($m['email'] ?? ''));
            if ($email === '' || !str_contains($email, '@') || Database::scalar('SELECT id FROM users WHERE email=?', [$email])) {
                $email = 'student' . $memberId . '@slpmacademy.na';
                $i = 1;
                while (Database::scalar('SELECT id FROM users WHERE email=?', [$email])) { $email = 'student' . $memberId . '-' . ($i++) . '@slpmacademy.na'; }
            }
            Database::run("INSERT INTO users (name,email,username,password_hash,role,is_active,must_change_password,activated_at) VALUES (?,?,?,?, 'member',1,1,NOW())",
                [$m['name'], $email, $studentNo, password_hash($tempPass, PASSWORD_DEFAULT)]);
            $uid = (int) Database::pdo()->lastInsertId();
            Database::run('UPDATE members SET user_id=? WHERE id=?', [$uid, $memberId]);
        } else {
            // Student number must be unique - suffix if another account already uses it.
            $uname = $studentNo; $i = 1;
            while (Database::scalar('SELECT id FROM users WHERE username=? AND id<>?', [$uname, $uid])) { $uname = $studentNo . '-' . ($i++); }
            Database::run('UPDATE users SET username=?, password_hash=?, must_change_password=1 WHERE id=?',
                [$uname, password_hash($tempPass, PASSWORD_DEFAULT), $uid]);
            $studentNo = $uname;
        }

        Database::run("INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,'academy_welcome',?,?,?)",
            [$uid, "🎓 Welcome {$m['name']}! Your Academy enrolment is APPROVED.\nStudent number: {$studentNo}\nSign in at ".url('/login')." with ID '{$studentNo}' and temporary password '{$tempPass}'.\nYou must set your own password at first login.",
             '/my-portal', $m['town'] ?? null]);

        Audit::log('academy_enrollment_approved','academy',"Member #{$memberId} enrolment approved by ".(Auth::user()['name']??'overseer')." - login {$studentNo} issued");
        flash('success','Enrolment approved - student number and login details sent to the student\'s portal.');
        header('Location:'.url('/academy/learner/'.$memberId));exit;
    }

    /** Overseer/Admin declines a pending enrolment → request removed. */
    public function declineEnrollment(int $memberId): void
    {
        Auth::require('academy');
        if (!in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','administration_leader'], true)) { http_response_code(403); exit; }
        $lp = Database::one("SELECT * FROM learner_profiles WHERE member_id=? AND status='pending'", [$memberId]);
        if (!$lp) { flash('info','No pending enrolment.'); header('Location:'.url('/academy/enrollments')); exit; }
        Database::run("DELETE FROM learner_profiles WHERE member_id=? AND status='pending'", [$memberId]);
        Audit::log('academy_enrollment_declined','academy',"Member #{$memberId} enrolment DECLINED by ".(Auth::user()['name']??Auth::user()['email']));
        flash('success','Enrolment declined.');
        header('Location:'.url('/academy/enrollments'));exit;
    }

    /** Create the student portal login for an APPROVED enrolment. Overseer / Main Leadership / Head Admin only. */
    public function createLogin(int $memberId): void
    {
        Auth::require('academy');
        if (!in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','administration_leader'], true)) { http_response_code(403); exit; }
        $m = Database::one('SELECT * FROM members WHERE id=? AND deleted_at IS NULL', [$memberId]);
        $lp = Database::one('SELECT status FROM learner_profiles WHERE member_id=?', [$memberId]);
        if (!$m || !$lp) { flash('error','Member is not enrolled in the Academy.'); header('Location:'.url('/academy')); exit; }
        if (!in_array($lp['status'], ['enrolled','in_progress','completed'], true)) {
            flash('error','Portal login can only be created after the enrolment is approved.');
            header('Location:'.url('/academy/learner/'.$memberId)); exit;
        }
        if (!empty($m['user_id'])) { flash('info','Student portal login already active.'); header('Location:'.url('/academy/learner/'.$memberId)); exit; }

        $email = trim((string) ($m['email'] ?? ''));
        if ($email === '' || !str_contains($email, '@')) {
            $slug = strtolower((string) preg_replace('/[^a-z]/i', '', explode(' ', (string) $m['name'])[0])) ?: 'student';
            $email = $slug . '@slpmacademy.com';
            $i = 1;
            while (Database::scalar('SELECT id FROM users WHERE email=?', [$email])) { $email = $slug . ($i++) . '@slpmacademy.com'; }
        } elseif (Database::scalar('SELECT id FROM users WHERE email=?', [$email])) {
            flash('error','That email is already used by another account.');
            header('Location:'.url('/academy/learner/'.$memberId)); exit;
        }

        Database::run("INSERT INTO users (name,email,password_hash,role,is_active) VALUES (?,? ,?,'member',1)",
            [$m['name'], $email, password_hash('password123', PASSWORD_DEFAULT)]);
        $uid = (int) Database::pdo()->lastInsertId();
        Database::run('UPDATE members SET user_id=? WHERE id=?', [$uid, $memberId]);
        Audit::log('student_login_created','academy',"Portal login created for {$m['name']} ({$email}) by ".(Auth::user()['name']??Auth::user()['email']));
        flash('success',"Student portal created - login: {$email} / password123");
        header('Location:'.url('/academy/learner/'.$memberId));exit;
    }

    /** Request progression to next level. */
    public function requestProgression(int $memberId): void
    {
        Auth::require('academy');
        $l = Database::one('SELECT * FROM learner_profiles WHERE member_id=?', [$memberId]);
        if (!$l || (int) $l['progress_pct'] < 100) {
            flash('danger', 'Learner must complete 100% of required lessons first.');
            header('Location: ' . url('/academy/learner/' . $memberId)); exit;
        }
        // Must have passed the level test before progressing.
        $passed = Database::scalar("SELECT COUNT(*) FROM academy_assessments WHERE member_id=? AND level_id=? AND status='passed'", [$memberId, (int)$l['academy_level']]);
        if (!$passed) { flash('danger','Level test not passed yet - student must pass the assessment first.'); header('Location:'.url('/academy/learner/'.$memberId)); exit; }
        $next = (int) $l['academy_level'] + 1;
        if ($next > 10) { flash('danger', 'Already at highest level.'); header('Location: ' . url('/academy/learner/' . $memberId)); exit; }
        Database::run('INSERT INTO academy_progressions (member_id,from_level,to_level,status,requested_by) VALUES (?,?,?,?,?)',
            [$memberId, (int) $l['academy_level'], $next, 'requested', Auth::user()['id'] ?? null]);
        Audit::log('academy_progression_requested', 'academy', "Member #{$memberId} → level {$next}");
        flash('success', 'Progression requested - awaiting approval.');
        header('Location: ' . url('/academy/learner/' . $memberId)); exit;
    }

    /** Approve/reject progression (Overseer or Main Leadership only). */
    public function decideProgression(int $id): void
    {
        Auth::require('academy');
        if (!self::canManage()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Approval requires Academy management'],'app'); exit; }
        $decision = in_array($_POST['decision'] ?? '', ['approved','rejected'], true) ? $_POST['decision'] : 'rejected';
        $p = Database::one('SELECT * FROM academy_progressions WHERE id=?', [$id]);
        if (!$p || $p['status'] !== 'requested') { flash('danger','Invalid request.'); header('Location:'.url('/academy')); exit; }
        Database::run('UPDATE academy_progressions SET status=?, decided_by=?, decided_at=NOW(), notes=? WHERE id=?',
            [$decision, Auth::user()['id'] ?? null, trim((string)($_POST['notes']??'')) ?: null, $id]);
        if ($decision === 'approved') {
            Database::run('UPDATE learner_profiles SET academy_level=?, level_id=?, progress_pct=0, status="enrolled" WHERE member_id=?',
                [(int)$p['to_level'], (int)$p['to_level'], (int)$p['member_id']]);
            Database::run('INSERT INTO member_activities (member_id,action,description,user_id) VALUES (?,?,?,?)',
                [$p['member_id'],'academy_level_up',"Progressed to level {$p['to_level']}",Auth::user()['id']??null]);
        }
        Audit::log('academy_progression_'.$decision, 'academy', "Progression #{$id} {$decision}");
        flash('success', 'Progression ' . $decision . '.');
        header('Location: ' . url('/academy')); exit;
    }

    /** Issue certificate (authorised only, after verified completion). */
    public function issueCertificate(int $memberId): void
    {
        Auth::require('academy');
        // Certificates of advancement: Overseer or Main Leadership only.
        if (!in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership'], true)) { http_response_code(403); (new View())->render('errors/403',['title'=>'Certificate issuance requires Overseer or Main Leadership'],'app'); exit; }
        $l = Database::one('SELECT lp.*, m.name FROM learner_profiles lp JOIN members m ON m.id=lp.member_id WHERE lp.member_id=?', [$memberId]);
        if (!$l || (int)$l['progress_pct'] < 100) {
            flash('danger', 'Cannot issue - learner has not completed 100% of requirements.');
            header('Location: ' . url('/academy/learner/' . $memberId)); exit;
        }
        $level = (int) $l['academy_level'];
        $certNo = 'SLPM-ACAD-' . strtoupper(substr(md5($memberId . $level . microtime()), 0, 8));
        $title = self::LEVELS[$level] ?? ('Level ' . $level);
        Database::run(
            'INSERT INTO academy_certificates (member_id,level,title,status,requested_by,approved_by,issued_at) VALUES (?,?,?,?,?,?,CURDATE())',
            [$memberId, $level, $title, 'issued', Auth::user()['id'] ?? null, Auth::user()['id'] ?? null]
        );
        Database::run('INSERT INTO member_activities (member_id,action,description,user_id) VALUES (?,?,?,?)',
            [$memberId, 'certificate_issued', "Certificate {$certNo} - {$title}", Auth::user()['id'] ?? null]);
        Audit::log('certificate_issued', 'academy', "Certificate {$certNo} for member #{$memberId}");
        flash('success', "Certificate {$certNo} issued.");
        header('Location: ' . url('/academy/learner/' . $memberId)); exit;
    }

    /** Manage levels/courses/lessons (Main Leadership + Overseer). */
    public function manage(): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Academy management requires Main Leadership or Overseer'],'app'); exit; }
        (new View())->render('academy/manage', [
            'title' => 'Academy Management',
            'levels' => Database::all('SELECT * FROM academy_levels ORDER BY level_no'),
            'courses' => Database::all('SELECT c.*, l.name AS level_name, (SELECT COUNT(*) FROM academy_lessons WHERE course_id=c.id) AS lesson_count FROM academy_courses c JOIN academy_levels l ON l.id=c.level_id ORDER BY l.level_no, c.id'),
            'lessons' => Database::all('SELECT l.*, c.title AS course_title, (SELECT COUNT(*) FROM lesson_quiz_questions q WHERE q.lesson_id=l.id) AS quiz_count FROM academy_lessons l JOIN academy_courses c ON c.id=l.course_id ORDER BY l.course_id,l.sort_order,l.id'),
        ], 'app');
    }

    public function saveCourse(): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); exit; }
        $id = (int) ($_POST['course_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title !== '') {
            if ($id) {
                Database::run('UPDATE academy_courses SET title=?, description=?, status=? WHERE id=?',
                    [$title, trim((string)($_POST['description']??'')) ?: null, in_array($_POST['status']??'',['draft','published','archived'],true)?$_POST['status']:'draft', $id]);
            } else {
                Database::run('INSERT INTO academy_courses (level_id,title,description,status,created_by) VALUES (?,?,?,?,?)',
                    [(int)$_POST['level_id'], $title, trim((string)($_POST['description']??'')) ?: null, in_array($_POST['status']??'',['draft','published'],true)?$_POST['status']:'draft', Auth::user()['id'] ?? null]);
            }
            Audit::log('academy_course_saved', 'academy', "Course '{$title}' saved");
        }
        header('Location: ' . url('/academy/manage')); exit;
    }

    public function saveLesson(): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); exit; }
        $id = (int) ($_POST['lesson_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $type = in_array($_POST['lesson_type'] ?? '', ['video','pdf','quiz','assignment','reading','presentation','bible_study','practical'], true) ? $_POST['lesson_type'] : 'reading';

        // Handle file upload (video / pdf / document).
        $filePath = null; $fileSize = null;
        if (!empty($_FILES['file']['tmp_name']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
            $f = $_FILES['file'];
            $maxBytes = $type === 'video' ? 300 * 1024 * 1024 : 50 * 1024 * 1024;
            if ($f['size'] > $maxBytes) { flash('danger', 'File too large.'); header('Location: ' . url('/academy/manage')); exit; }
            $mime = mime_content_type($f['tmp_name']);
            $allowed = ['video/mp4'=>'mp4','application/pdf'=>'pdf',
                        'application/vnd.openxmlformats-officedocument.presentationml.presentation'=>'pptx',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx',
                        'image/jpeg'=>'jpg','image/png'=>'png'];
            $ext = $allowed[$mime] ?? null;
            if (!$ext) { flash('danger', 'Unsupported file type.'); header('Location: ' . url('/academy/manage')); exit; }
            $dir = BASE_PATH . '/assets/uploads/academy';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = 'l' . ($id ?: 'new') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
            if (move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
                $filePath = 'assets/uploads/academy/' . $name;
                $fileSize = (int) $f['size'];
            }
        }

        // Companion files: a topic can hold a video AND a pdf.
        foreach (['video_file'=>'video_url','pdf_file'=>'pdf_url'] as $field=>$col) {
            if (!empty($_FILES[$field]['tmp_name']) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                $f=$_FILES[$field]; $max=$field==='video_file'?300*1024*1024:50*1024*1024;
                if($f['size']>$max){flash('danger','File too large.');header('Location: '.url('/academy/manage'));exit;}
                $mime=mime_content_type($f['tmp_name']);
                $allowed=$field==='video_file'?['video/mp4'=>'mp4']:['application/pdf'=>'pdf','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx'];
                $ext=$allowed[$mime]??null;
                if(!$ext){flash('danger','Unsupported file type for '.$field);header('Location: '.url('/academy/manage'));exit;}
                $dir=BASE_PATH.'/assets/uploads/academy'; if(!is_dir($dir))mkdir($dir,0755,true);
                $name='l'.($id?:'new').'_'.bin2hex(random_bytes(5)).'.'.$ext;
                if(move_uploaded_file($f['tmp_name'],$dir.'/'.$name)){
                    $rel='assets/uploads/academy/'.$name;
                    if($id){Database::run("UPDATE academy_lessons SET {$col}=? WHERE id=?",[$rel,$id]);}
                    else{$$col=$rel;}
                }
            }
        }

        if ($title !== '') {
            $contentUrl = trim((string) ($_POST['content_url'] ?? '')) ?: null;
            $externalUrl = trim((string) ($_POST['external_url'] ?? '')) ?: null;
            if ($filePath) { $contentUrl = $filePath; }
            if ($id) {
                Database::run(
                    'UPDATE academy_lessons SET title=?, lesson_type=?, content_url=?, external_url=?, duration_min=?, pass_score=?, is_required=?, description=? WHERE id=?',
                    [$title, $type, $contentUrl, $externalUrl,
                     (int)($_POST['duration_min']??0) ?: null, (int)($_POST['pass_score']??0) ?: null, isset($_POST['is_required'])?1:0, trim((string)($_POST['description']??'')) ?: null, $id]
                );
                if ($filePath) {
                    Database::run('UPDATE academy_lessons SET file_path=?, file_size=? WHERE id=?', [$filePath, $fileSize, $id]);
                }
            } else {
                Database::run('INSERT INTO academy_lessons (course_id,title,lesson_type,content_url,external_url,file_path,file_size,video_url,pdf_url,duration_min,pass_score,is_required,sort_order,description) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                    [(int)$_POST['course_id'], $title, $type, $contentUrl, $externalUrl, $filePath, $fileSize, $video_url ?? null, $pdf_url ?? null,
                     (int)($_POST['duration_min']??0) ?: null, (int)($_POST['pass_score']??0) ?: null, isset($_POST['is_required'])?1:0, (int)($_POST['sort_order']??0), trim((string)($_POST['description']??'')) ?: null]);
            }
        }
        header('Location: ' . url('/academy/manage')); exit;
    }

    /** Add a quiz question to a lesson/topic (Overseer only). */
    public function saveQuizQuestion(): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); exit; }
        $lid=(int)($_POST['lesson_id']??0); $q=trim((string)($_POST['question']??''));
        $opts=array_values(array_filter(array_map('trim',(array)($_POST['options']??[]))));
        $correct=(int)($_POST['correct_index']??0);
        if(!$lid||$q===''||count($opts)<2){flash('error','Question + at least 2 options required.');header('Location:'.url('/academy/manage'));exit;}
        Database::run('INSERT INTO lesson_quiz_questions (lesson_id,question,options,correct_index,sort_order) VALUES (?,?,?,?,?)',
            [$lid,$q,json_encode(array_slice($opts,0,4)),$correct,(int)Database::scalar('SELECT COUNT(*) FROM lesson_quiz_questions WHERE lesson_id=?',[$lid])+1]);
        Audit::log('quiz_question_added','academy',"Quiz Q on lesson #{$lid}");
        flash('success','Quiz question added.');
        header('Location:'.url('/academy/manage'));exit;
    }

    /** Extract readable text from an uploaded PDF (FlateDecode streams + Tj/TJ operators). */
    private static function pdfText(string $relPath): string
    {
        $abs = BASE_PATH . '/' . ltrim($relPath, '/');
        if (!is_file($abs)) return '';
        $raw = file_get_contents($abs);
        if ($raw === false || stripos($raw, '%PDF') !== 0) return '';
        $text = '';
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $ms)) {
            foreach ($ms[1] as $s) {
                $d = @gzuncompress($s);
                if ($d === false) $d = @gzinflate($s);
                if ($d === false) continue;
                // Pull text-showing operators: (str) Tj  and  [(str) ..] TJ
                if (preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)\s*(?:Tj|\'|\")/', $d, $tm))
                    $text .= implode(' ', $tm[1]) . ' ';
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $d, $tm))
                    foreach ($tm[1] as $arr)
                        if (preg_match_all('/\(((?:[^()\\\\]|\\\\.)*)\)/', $arr, $sm))
                            $text .= implode('', $sm[1]) . ' ';
            }
        }
        $text = preg_replace('/\\\\([()\\\\])/', '$1', $text);
        return trim(preg_replace('/\s+/', ' ', $text));
    }

    /** Auto-generate 20 exam-style MCQs (question + 4 answers) from the lesson's uploaded PDF only. */
    public function generateQuiz(): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); exit; }
        $lid = (int)($_POST['lesson_id'] ?? 0);
        $lesson = Database::one('SELECT l.*, c.title AS course_title FROM academy_lessons l JOIN academy_courses c ON c.id=l.course_id WHERE l.id=?', [$lid]);
        if (!$lesson) { flash('error','Topic not found.'); header('Location:'.url('/academy/manage')); exit; }

        $qs = \App\Services\QuizGenerator::paperQuestions($lid);
        if (count($qs) < 3) { flash('error','Not enough PDF content - upload the PDF for this topic first.'); header('Location:'.url('/academy/manage')); exit; }

        // Regenerate: replace the topic's question set with the fresh 20-question paper.
        Database::run('DELETE FROM lesson_quiz_questions WHERE lesson_id=?', [$lid]);
        $sort = 0;
        foreach ($qs as $q) {
            Database::run('INSERT INTO lesson_quiz_questions (lesson_id,question,options,correct_index,sort_order) VALUES (?,?,?,?,?)',
                [$lid, $q['q'], json_encode(array_values($q['options'])), (int)$q['correct'], ++$sort]);
        }

        Audit::log('quiz_generated','academy',"Auto-generated ".count($qs)." quiz Qs on lesson #{$lid} from PDF");
        flash('success', 'Generated '.count($qs).' questions from the PDF - review the paper below.');
        header('Location:'.url('/academy/quiz/'.$lid)); exit;
    }

    /** Overseer preview of a topic's quiz paper - questions with correct answers. */
    public function quizPreview(int $id): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); exit; }
        $lesson = Database::one('SELECT l.*, c.title AS course_title FROM academy_lessons l LEFT JOIN academy_courses c ON c.id=l.course_id WHERE l.id=?', [$id]);
        if (!$lesson) { http_response_code(404); (new View())->render('errors/404',['title'=>'Topic not found'],'app'); exit; }
        (new View())->render('academy/quiz_preview', [
            'title' => $lesson['title'].' - Quiz Paper',
            'lesson' => $lesson,
            'questions' => Database::all('SELECT * FROM lesson_quiz_questions WHERE lesson_id=? ORDER BY sort_order', [$id]),
        ], 'app');
    }

    /** Delete a lesson/topic + its files - Overseer & First Lady ONLY. Student papers are kept as record. */
    public function deleteLesson(int $id): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); exit; }
        $ls = Database::one('SELECT * FROM academy_lessons WHERE id=?', [$id]);
        if ($ls) {
            foreach (['video_url','pdf_url','file_path'] as $col) {
                $f = $ls[$col] ?? null;
                if ($f && strpos($f, 'assets/uploads/academy/') === 0) {
                    $abs = BASE_PATH . '/' . $f;
                    if (is_file($abs)) @unlink($abs);
                }
            }
            Database::run('DELETE FROM lesson_quiz_questions WHERE lesson_id=?', [$id]);
            Database::run('DELETE FROM academy_lessons WHERE id=?', [$id]);
            Audit::log('lesson_deleted','academy',"Lesson '{$ls['title']}' (#{$id}) deleted by ".(Auth::user()['name']??Auth::user()['email']));
            flash('success','Lesson and its materials deleted.');
        }
        header('Location:'.url('/academy/manage')); exit;
    }

    /** Delete a whole course + all its topics, quiz questions and uploaded files (Overseer & First Lady only). */
    public function deleteCourse(int $id): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); exit; }
        $c = Database::one('SELECT * FROM academy_courses WHERE id=?', [$id]);
        if ($c) {
            $lessons = Database::all('SELECT * FROM academy_lessons WHERE course_id=?', [$id]);
            foreach ($lessons as $ls) {
                foreach (['video_url','pdf_url','file_path'] as $col) {
                    $f = $ls[$col] ?? null;
                    if ($f && strpos($f, 'assets/uploads/academy/') === 0) {
                        $abs = BASE_PATH . '/' . $f;
                        if (is_file($abs)) @unlink($abs);
                    }
                }
                Database::run('DELETE FROM lesson_quiz_questions WHERE lesson_id=?', [$ls['id']]);
            }
            Database::run('DELETE FROM academy_lessons WHERE course_id=?', [$id]);
            Database::run('DELETE FROM academy_courses WHERE id=?', [$id]);
            Audit::log('course_deleted','academy',"Course '{$c['title']}' (#{$id}) + ".count($lessons)." topics deleted by ".(Auth::user()['name']??Auth::user()['email']));
            flash('success','Course and all its topics deleted.');
        }
        header('Location:'.url('/academy/manage')); exit;
    }

    /** Remove an attached video or PDF file from a lesson (Overseer & First Lady only). */
    public function removeLessonFile(int $id): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); exit; }
        $kind = ($_POST['kind'] ?? '') === 'pdf' ? 'pdf' : 'video';
        $ls = Database::one('SELECT * FROM academy_lessons WHERE id=?', [$id]);
        if ($ls) {
            $cols = $kind === 'video' ? ['video_url','file_path','content_url'] : ['pdf_url','file_path','content_url'];
            $exts = $kind === 'video' ? ['mp4','webm','mov','m4v','avi','mkv'] : ['pdf','doc','docx'];
            foreach ($cols as $col) {
                $f = $ls[$col] ?? null;
                if (!$f) continue;
                $ext = strtolower(pathinfo(parse_url($f, PHP_URL_PATH) ?: $f, PATHINFO_EXTENSION));
                // Only clear file_path/content_url when they actually hold this kind of file.
                if (in_array($col, ['file_path','content_url'], true) && !in_array($ext, $exts, true)) continue;
                if (strpos($f, 'assets/uploads/academy/') === 0) {
                    $abs = BASE_PATH . '/' . $f;
                    if (is_file($abs)) @unlink($abs);
                }
                Database::run("UPDATE academy_lessons SET {$col}=NULL WHERE id=?", [$id]);
            }
            Audit::log('lesson_file_removed','academy',"{$kind} file removed from lesson #{$id} ('{$ls['title']}') by ".(Auth::user()['name']??Auth::user()['email']));
            flash('success', ucfirst($kind) . ' file removed from lesson.');
        }
        header('Location:'.url('/academy/manage'));exit;
    }

    /** Toggle a lesson/topic published <-> unpublished (Overseer & First Lady only). */
    public function togglePublish(int $id): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); exit; }
        $ls = Database::one('SELECT id,title,is_published FROM academy_lessons WHERE id=?', [$id]);
        if ($ls) {
            $pub = empty($ls['is_published']) ? 1 : 0;
            Database::run('UPDATE academy_lessons SET is_published=? WHERE id=?', [$pub, $id]);
            Audit::log('lesson_'.($pub?'published':'unpublished'),'academy',"Lesson '{$ls['title']}' (#{$id}) ".($pub?'published':'unpublished')." by ".(Auth::user()['name']??Auth::user()['email']));
            flash('success', $pub ? 'Topic published.' : 'Topic unpublished - hidden from students.');
        }
        header('Location:'.url('/academy/manage'));exit;
    }

    /** Delete a quiz question (Overseer only). */
    public function deleteQuizQuestion(int $id): void
    {
        Auth::require('academy');
        if (!self::canManageMaterials()) { http_response_code(403); exit; }
        Database::run('DELETE FROM lesson_quiz_questions WHERE id=?',[$id]);
        header('Location:'.url('/academy/manage'));exit;
    }

    public function progressionQueue(): void
    {
        Auth::require('academy');
        if (!self::canManage()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Requires Academy management'],'app'); exit; }
        (new View())->render('academy/progression', [
            'title' => 'Progression Approvals',
            'requests' => Database::all(
                "SELECT p.*, m.name AS member_name, m.member_no, u.name AS requester
                 FROM academy_progressions p JOIN members m ON m.id=p.member_id
                 LEFT JOIN users u ON u.id=p.requested_by
                 WHERE p.status='requested' ORDER BY p.created_at"
            ),
        ], 'app');
    }
}
