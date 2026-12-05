<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class MemberPortalController
{
    /** Members only see their own data - resolve member record from user. */
    private static function member(): ?array
    {
        $uid = Auth::user()['id'] ?? 0;
        $m = Database::one("SELECT m.*, g.name AS group_name FROM members m LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id WHERE m.user_id=? AND m.status='active' AND m.deleted_at IS NULL", [$uid]);
        // Portal is Academy-only - member must be enrolled as a learner.
        if ($m && !Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE member_id=? AND status<>'pending'", [$m['id']])) return null;
        return $m;
    }

    /** Member record regardless of enrolment - for Enroll/Pending portal states. */
    private static function memberRecord(): ?array
    {
        $uid = Auth::user()['id'] ?? 0;
        return Database::one("SELECT m.*, g.name AS group_name FROM members m LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id WHERE m.user_id=? AND m.status='active' AND m.deleted_at IS NULL", [$uid]);
    }

    /** Student presses Enroll → pending enrolment + notify Overseer. */
    public function requestEnroll(): void
    {
        Auth::require('dashboard');
        $m = self::memberRecord();
        if (!$m) { flash('error','No member record linked.'); header('Location:'.url('/my-portal')); exit; }
        if (Database::scalar('SELECT COUNT(*) FROM learner_profiles WHERE member_id=?', [$m['id']])) { flash('info','Already enrolled or pending approval.'); header('Location:'.url('/my-portal')); exit; }
        $no='LRN-'.str_pad((string)((int)Database::scalar('SELECT COUNT(*) FROM learner_profiles')+1),4,'0',STR_PAD_LEFT);
        Database::run("INSERT INTO learner_profiles (member_id,learner_no,academy_level,level_id,progress_pct,status,enrolled_at) VALUES (?,?,1,1,0,'pending',NOW())", [$m['id'],$no]);
        $grp = $m['gen12_group_id'] ? Database::one('SELECT g.name, g.leader_id, u.name AS leader_name FROM gen12_groups g LEFT JOIN users u ON u.id=g.leader_id WHERE g.id=?', [$m['gen12_group_id']]) : null;
        $hasLeader = $grp && !empty($grp['leader_id']);
        $flag = $hasLeader ? '' : ' - ⚠ NOT under a GEN12 leader/group - approve or decline';
        $msg = "{$m['name']} ({$m['member_no']}) requested Babies in Christ enrolment - GEN12: ".($grp['name'] ?? 'NONE')." / Leader: ".($hasLeader ? $grp['leader_name'] : 'NONE').$flag;
        foreach (Database::all("SELECT id FROM users WHERE role IN ('apostolic_overseer','administration_leader') AND is_active=1") as $o) {
            Database::run("INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,'academy_enrollment',?,?,?)",
                [$o['id'], $msg, '/academy/enrollments', Database::scalar('SELECT town FROM members WHERE id=?', [$m['id']])]);
        }
        Audit::log('academy_enrollment_requested','academy',"Member {$m['member_no']} self-requested enrolment");
        flash('success','Enrolment requested - awaiting Overseer approval.');
        header('Location:'.url('/my-portal'));exit;
    }

    public function index(): void
    {
        Auth::require('dashboard');
        $m = self::memberRecord();
        $learnerRow = $m ? Database::one('SELECT * FROM learner_profiles WHERE member_id=?', [$m['id']]) : null;
        if (!$m || !$learnerRow) { (new View())->render('portal/enroll',['title'=>'Enroll in Training','member'=>$m], 'app'); return; }
        if (($learnerRow['status'] ?? '') === 'pending') { (new View())->render('portal/pending',['title'=>'Awaiting Approval','member'=>$m], 'app'); return; }
        if (!in_array($learnerRow['status'],['enrolled','in_progress','completed'],true)) { (new View())->render('portal/enroll',['title'=>'Enroll in Training','member'=>$m], 'app'); return; }

        $learner = $learnerRow;
        $levelId = (int)($learner['level_id'] ?? $learner['academy_level'] ?? 1);

        $data = [
            'member'=>$m,
            'events'=>Database::all("SELECT id,title,event_date,start_time,venue,registration_required FROM church_events WHERE status='scheduled' AND event_date>=CURDATE() ORDER BY event_date LIMIT 6"),
            'attendance'=>Database::all("SELECT s.title,s.session_date,s.category,ar.status FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE ar.member_id=? ORDER BY s.session_date DESC LIMIT 10",[$m['id']]),
            'learner'=>$learner,
            // ALL lessons for the student's enrolled level - materials visible even before starting.
            'lessons'=>Database::all("SELECT l.id,l.title,l.lesson_type,l.content_url,l.file_path,l.external_url,c.title AS course_title,lp.status AS lesson_status FROM academy_lessons l JOIN academy_courses c ON c.id=l.course_id LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.member_id=? WHERE c.level_id=? AND c.status='published' AND l.is_published=1 ORDER BY c.id,l.sort_order,l.id LIMIT 60",[$m['id'],$levelId]),
            'certificates'=>Database::all("SELECT * FROM academy_certificates WHERE member_id=? AND status IN ('issued','approved')",[$m['id']]),
            'announcements'=>Database::all("SELECT subject AS title,body,created_at FROM comm_messages WHERE recipient_type='broadcast' ORDER BY id DESC LIMIT 5"),
            'documents'=>Database::all("SELECT id,title,category,file_size,mime,created_at FROM documents WHERE status='active' AND access_level IN ('public','members') ORDER BY created_at DESC LIMIT 10"),
            'notifications'=>Database::all('SELECT message,link,created_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 8',[Auth::user()['id']]),
        ];
        (new View())->render('portal/index',$data,'app');
    }

    public function updateProfile(): void
    {
        $m=self::member(); if(!$m){http_response_code(403);exit;}
        // Members may update only safe fields.
        Database::run('UPDATE members SET phone=?, email=?, address=? WHERE id=?',
            [trim((string)($_POST['phone']??''))?:null, trim((string)($_POST['email']??''))?:null, trim((string)($_POST['address']??''))?:null, $m['id']]);
        Audit::log('member_profile_update','portal',"Member {$m['member_no']} updated own profile");
        flash('success','Profile updated.');
        header('Location:'.url('/my-portal'));exit;
    }

    public function updatePrefs(): void
    {
        $m=self::member(); if(!$m){http_response_code(403);exit;}
        Database::run('UPDATE members SET consent_whatsapp=?, consent_sms=?, consent_email=? WHERE id=?',
            [isset($_POST['consent_whatsapp'])?1:0, isset($_POST['consent_sms'])?1:0, isset($_POST['consent_email'])?1:0, $m['id']]);
        Audit::log('member_prefs','portal',"Member {$m['member_no']} updated comm prefs");
        flash('success','Preferences saved.');
        header('Location:'.url('/my-portal'));exit;
    }

    /** Prayer request - goes to pastoral care queue, not public. */
    /** Dedicated student training page - level, all lessons, sequential unlock. */
    public function training(): void
    {
        Auth::require('academy');
        if ((Auth::user()['role'] ?? '') !== 'member') { header('Location:'.url('/academy')); exit; }
        $m = $this->member();
        $learnerRow = $m ? Database::one('SELECT * FROM learner_profiles WHERE member_id=?', [$m['id']]) : null;
        // No member record or no enrolment at all → show big Enroll button.
        if (!$m || !$learnerRow) {
            (new View())->render('portal/enroll', ['title'=>'Enroll','member'=>$m], 'app'); return;
        }
        // Pending approval → awaiting state.
        if (($learnerRow['status'] ?? '') === 'pending') {
            (new View())->render('portal/pending', ['title'=>'Awaiting Approval','member'=>$m], 'app'); return;
        }
        $learner = $learnerRow;
        $levelId = (int)($learner['level_id'] ?? $learner['academy_level'] ?? 1);
        $levelName = [1=>'Babies in Christ',2=>'Foundational Discipleship',3=>'Growing Disciples',4=>'Mature Disciples',5=>'Ministry Leadership & Deployment'][$levelId] ?? 'Level '.$levelId;
        $courses = Database::all("SELECT * FROM academy_courses WHERE level_id=? AND status='published' ORDER BY id", [$levelId]);
        $courseIds = array_column($courses,'id');
        $lessonsByCourse = [];
        if ($courseIds) {
            $in = implode(',', array_map('intval',$courseIds));
            $rows = Database::all("SELECT l.*, lp.status AS pstatus FROM academy_lessons l LEFT JOIN lesson_progress lp ON lp.lesson_id=l.id AND lp.member_id=? WHERE l.course_id IN ({$in}) AND l.is_published=1 ORDER BY l.course_id,l.sort_order,l.id", [$m['id']]);
            // Sequential lock: everything after first incomplete is locked.
            $blocked = false;
            foreach ($rows as &$r) {
                $done = ($r['pstatus'] ?? '') === 'completed';
                $r['_locked'] = $blocked && !$done;
                if (!$done) $blocked = true;
            }
            unset($r);
            foreach ($rows as $r) $lessonsByCourse[$r['course_id']][] = $r;
        }
        // Latest progression request - drives the next-level Enroll button state.
        $prog = Database::one('SELECT * FROM academy_progressions WHERE member_id=? ORDER BY id DESC LIMIT 1', [$m['id']]);
        $testPass = Database::scalar("SELECT COUNT(*) FROM academy_assessments WHERE member_id=? AND level_id=? AND status='passed'", [$m['id'],$levelId]);
        (new View())->render('portal/training', [
            'title'=>'My Training','member'=>$m,'learner'=>$learner,'levelId'=>$levelId,'levelName'=>$levelName,
            'courses'=>$courses,'lessons'=>$lessonsByCourse,'progression'=>$prog,'testPass'=>(bool)$testPass,
        ], 'app');
    }

    /** True if an earlier published topic in this learner's level is incomplete - topics unlock in order. */
    private function lessonLocked(int $memberId, int $lessonId): bool
    {
        $learner = Database::one('SELECT academy_level, level_id FROM learner_profiles WHERE member_id=?', [$memberId]);
        if (!$learner) return true;
        $levelId = (int) ($learner['level_id'] ?? $learner['academy_level']);
        $courseIds = array_column(Database::all("SELECT id FROM academy_courses WHERE level_id=? AND status='published' ORDER BY id", [$levelId]), 'id');
        if (!$courseIds) return false;
        $in = implode(',', array_map('intval', $courseIds));
        $lessons = Database::all("SELECT id FROM academy_lessons WHERE course_id IN ({$in}) AND is_published=1 ORDER BY course_id, sort_order, id");
        $done = array_map('intval', array_column(Database::all("SELECT lesson_id FROM lesson_progress WHERE member_id=? AND status='completed'", [$memberId]), 'lesson_id'));
        foreach ($lessons as $ls) {
            if ((int)$ls['id'] === $lessonId) return false;
            if (!in_array((int)$ls['id'], $done, true)) return true;
        }
        return false;
    }

    /** True when the lesson's video has been watched through (~98% position + verified watch time). */
    private function videoDone(?array $ls, ?array $prog): bool
    {
        if (!$ls) return true;
        $hasVideo = !empty($ls['video_url']) || ($ls['lesson_type'] === 'video' && !empty($ls['external_url'] ?: ($ls['content_url'] ?: $ls['file_path'])));
        if (!$hasVideo) return true;
        if (($prog['status'] ?? '') === 'completed') return true;
        $needSec = ((int)($ls['duration_min'] ?? 0)) * 60 * 0.9;
        $minV = $needSec > 0 ? (int)$needSec : 300;
        return (int)($prog['video_pct'] ?? 0) >= 98 && (int)($prog['verified_watch_sec'] ?? 0) >= $minV;
    }

    /** True when the lesson has a PDF/document the student must read. */
    private function hasPdfFile(?array $ls): bool
    {
        if (!$ls) return false;
        if (($ls['lesson_type'] ?? '') === 'pdf') return true;
        return (bool) preg_match('/\.(pdf|docx)(\?|#|$)/i', implode(' ', array_filter([
            $ls['pdf_url'] ?? '', $ls['file_path'] ?? '', $ls['content_url'] ?? '', $ls['external_url'] ?? '',
        ])));
    }

    /** True when the PDF has been read long enough (~10% of topic duration, 1-10 min). */
    private function pdfDone(?array $ls, ?array $prog): bool
    {
        if (!$this->hasPdfFile($ls)) return true;
        if (($prog['status'] ?? '') === 'completed') return true;
        $dur = (int) ($ls['duration_min'] ?? 0);
        $need = $dur > 0 ? min(600, max(60, $dur * 6)) : 120;
        return (int) ($prog['pdf_verified_sec'] ?? 0) >= $need;
    }

    /** Submit a topic quiz - required before next topic unlocks. */
    public function submitLessonQuiz(int $lessonId): void
    {
        Auth::require('academy');
        $m = $this->member(); if (!$m) { http_response_code(403); exit; }
        // Topics unlock in order - earlier topics must be completed first.
        if ($this->lessonLocked($m['id'], $lessonId)) { flash('error','Finish the previous topic first - topics unlock in order.'); header('Location:'.url('/my-training')); exit; }
        // Video must be watched 100% before the quiz can be taken.
        $lsRow = Database::one('SELECT lesson_type,duration_min,video_url,external_url,content_url,file_path,pdf_url FROM academy_lessons WHERE id=?', [$lessonId]);
        $lp = Database::one('SELECT * FROM lesson_progress WHERE member_id=? AND lesson_id=?', [$m['id'],$lessonId]);
        if (!$this->videoDone($lsRow, $lp) || !$this->pdfDone($lsRow, $lp)) { flash('error','Finish the video 100% and read the PDF first, then take the quiz.'); header('Location:'.url('/my-portal/lesson/'.$lessonId)); exit; }
        // Max 2 attempts - after that the student is blocked until a leader resets.
        $att = (int)Database::scalar('SELECT quiz_attempts FROM lesson_progress WHERE member_id=? AND lesson_id=?', [$m['id'],$lessonId]);
        if ($att >= 2 && (int)($lp['quiz_score'] ?? 0) < 80) { flash('error','Maximum attempts reached - your leader must reset this quiz.'); header('Location:'.url('/my-portal/lesson/'.$lessonId)); exit; }
        $qs = Database::all('SELECT * FROM lesson_quiz_questions WHERE lesson_id=? ORDER BY sort_order', [$lessonId]);
        if (!$qs) {
            // Score against the learner's private generated paper (attempt-specific).
            $attempt = min(2, $att + 1);
            $paper = \App\Services\QuizGenerator::paperFor($lessonId, $m['id'], $attempt);
            if (empty($paper['questions'])) { flash('error','No quiz available for this topic yet - your leader must upload the PDF material.'); header('Location:'.url('/my-portal/lesson/'.$lessonId)); exit; }
            $score=0; $given=[];
            foreach ($paper['questions'] as $i=>$q) { $pick=(int)($_POST['qgen'.$i]??-1); $given[$i]=$pick; if($pick===(int)$q['correct'])$score++; }
            $pct=(int)round($score/count($paper['questions'])*100);
            $this->finishQuiz($m['id'],$lessonId,$pct,$attempt,$paper['questions'],$given); return;
        }
        $score=0; $given=[];
        foreach ($qs as $i=>$q) { $pick=(int)($_POST['q'.$q['id']]??-1); $given[$q['id']]=$pick; if($pick===(int)$q['correct_index'])$score++; }
        $pct = (int)round($score/count($qs)*100);
        $this->finishQuiz($m['id'],$lessonId,$pct,$att+1,$qs,$given);
    }

    private function finishQuiz(int $memberId,int $lessonId,int $pct,int $attempt=1,$questions=null,$given=null): void
    {
        $answers = $questions ? json_encode(['questions'=>$questions,'given'=>$given??[],'pct'=>$pct,'attempt'=>$attempt]) : null;
        Database::run('UPDATE lesson_progress SET quiz_score=?, quiz_attempts=?, quiz_answers=?, status=IF(?>=80,"completed",status) WHERE member_id=? AND lesson_id=?', [$pct,$attempt,$answers,$pct,$memberId,$lessonId]);
        if ($pct>=80) Database::run("UPDATE lesson_progress SET status='completed', completed_at=COALESCE(completed_at,NOW()) WHERE member_id=? AND lesson_id=? AND status<>'completed'", [$memberId,$lessonId]);
        Audit::log('lesson_quiz','academy',"Member {$memberId} quiz lesson {$lessonId} attempt {$attempt}: {$pct}%");

        // EVERY failed paper is sent to the GEN12 group leader + Overseer (or Admin if no leader)
        // with the student's contact details so they can follow up. 2nd failure = blocked.
        if ($pct<80) {
            $mem = Database::one('SELECT m.name,m.member_no,m.phone,m.email,m.town,m.gen12_group_id,g.leader_id FROM members m LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id WHERE m.id=?', [$memberId]);
            $targets = [];
            if (!empty($mem['leader_id'])) {
                $targets[] = (int)$mem['leader_id'];
                $targets[] = (int)Database::scalar("SELECT id FROM users WHERE role='apostolic_overseer' AND is_active=1 ORDER BY id LIMIT 1");
            } else {
                $targets[] = (int)Database::scalar("SELECT id FROM users WHERE role='administration_leader' AND is_active=1 LIMIT 1");
                $targets[] = (int)Database::scalar("SELECT id FROM users WHERE role='apostolic_overseer' AND is_active=1 ORDER BY id LIMIT 1");
            }
            $targets = array_values(array_unique(array_filter($targets)));
            $final = $attempt >= 2;
            $contact = trim(($mem['phone'] ?? 'no phone') . ' | ' . ($mem['email'] ?? 'no email') . ' | ' . ($mem['town'] ?? 'no town'), ' |');
            foreach($targets as $uid) Database::run("INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,'quiz_failed',?,?,?)",
                [$uid, 'Student failed topic quiz'.($final?' - BLOCKED':'')." - {$mem['name']} ({$mem['member_no']}) scored {$pct}% on attempt {$attempt}/2 - ".($final?'BLOCKED, needs follow-up':'failed, can retry once more')." | Contact: {$contact} | Topic: lesson #{$lessonId}",
                 '/academy/learner/'.$memberId, $mem['town'] ?? null]);
        }

        // Render the marked paper with verdict + next-step button.
        $m = Database::one('SELECT name,member_no FROM members WHERE id=?', [$memberId]);
        $ls = Database::one('SELECT l.*, c.title AS course_title FROM academy_lessons l JOIN academy_courses c ON c.id=l.course_id WHERE l.id=?', [$lessonId]);
        $prog = Database::one('SELECT * FROM lesson_progress WHERE member_id=? AND lesson_id=?', [$memberId, $lessonId]);

        // Normalise questions for the marked-paper review (manual rows + generated papers).
        $review = [];
        foreach (($questions ?? []) as $i => $q) {
            if (is_array($q) && isset($q['q'])) {
                $review[] = ['question'=>$q['q'], 'options'=>$q['options'] ?? [], 'correct'=>(int)($q['correct'] ?? 0), 'given'=>$given[$i] ?? -1];
            } else {
                $opts = json_decode($q['options'] ?? '[]', true) ?: [];
                $review[] = ['question'=>$q['question'] ?? '', 'options'=>$opts, 'correct'=>(int)($q['correct_index'] ?? 0), 'given'=>$given[$q['id'] ?? $i] ?? -1];
            }
        }

        // Next topic link on pass - first published lesson after this one in sequence.
        $nextUrl = null;
        if ($pct >= 80) {
            $learner = Database::one('SELECT academy_level, level_id FROM learner_profiles WHERE member_id=?', [$memberId]);
            $levelId = (int)($learner['level_id'] ?? $learner['academy_level'] ?? 0);
            $courseIds = array_column(Database::all("SELECT id FROM academy_courses WHERE level_id=? AND status='published' ORDER BY id", [$levelId]), 'id');
            if ($courseIds) {
                $in = implode(',', array_map('intval', $courseIds));
                $seq = Database::all("SELECT id FROM academy_lessons WHERE course_id IN ({$in}) AND is_published=1 ORDER BY course_id, sort_order, id");
                $idx = array_search($lessonId, array_map('intval', array_column($seq, 'id')), true);
                if ($idx !== false && isset($seq[$idx + 1])) $nextUrl = url('/my-portal/lesson/' . (int)$seq[$idx + 1]['id']);
            }
            if (!$nextUrl) $nextUrl = url('/my-training');
        }

        $passed = $pct >= 80;
        $blocked = !$passed && $attempt >= 2;
        (new View())->render('portal/quiz', [
            'title' => ($ls['title'] ?? 'Quiz') . ' - Result', 'lesson' => $ls, 'member' => $m, 'prog' => $prog,
            'result' => true, 'pct' => $pct, 'attempt' => $attempt, 'passed' => $passed, 'blocked' => $blocked,
            'review' => $review, 'nextUrl' => $nextUrl,
        ], 'app');
    }

    /** Student requests progression to next level (needs 100% + passed test). */
    public function requestNext(): void
    {
        Auth::require('academy');
        if ((Auth::user()['role'] ?? '') !== 'member') { http_response_code(403); exit; }
        $m = $this->member(); if (!$m) { http_response_code(403); exit; }
        $learner = Database::one('SELECT * FROM learner_profiles WHERE member_id=?', [$m['id']]);
        $levelId = (int)($learner['level_id'] ?? $learner['academy_level'] ?? 1);
        if ((int)($learner['progress_pct'] ?? 0) < 100) { flash('error','Complete all topics first.'); header('Location:'.url('/my-training')); exit; }
        if (!Database::scalar("SELECT COUNT(*) FROM academy_assessments WHERE member_id=? AND level_id=? AND status='passed'", [$m['id'],$levelId])) { flash('error','Pass the level test first.'); header('Location:'.url('/my-training')); exit; }
        if (Database::scalar('SELECT COUNT(*) FROM academy_progressions WHERE member_id=? AND status IN ("pending","approved")', [$m['id']])) { flash('info','Progression already requested/approved.'); header('Location:'.url('/my-training')); exit; }
        $next=$levelId+1;
        Database::run('INSERT INTO academy_progressions (member_id,from_level,to_level,status,requested_by) VALUES (?,?,?,\'pending\',?)', [$m['id'],$levelId,$next,Auth::user()['id']]);
        foreach (Database::all("SELECT id FROM users WHERE role IN ('apostolic_overseer','main_leadership') AND is_active=1") as $o) {
            Database::run("INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,'progression',?,?,?)",
                [$o['id'],"{$m['name']} completed Level {$levelId} - approve progression to Level {$next}",'/academy/progression-queue', Database::scalar('SELECT town FROM members WHERE id=?', [$m['id']])]);
        }
        Audit::log('academy_progression_requested','academy',"Member {$m['member_no']} → level {$next}");
        flash('success','Progression requested - awaiting approval.');
        header('Location:'.url('/my-training'));exit;
    }

    /** Level assessment test - unlocked at 100% topic completion. */
    public function test(): void
    {
        Auth::require('academy');
        $role = Auth::user()['role'] ?? '';
        if (!in_array($role,['member','apostolic_overseer','main_leadership'],true)) { header('Location:'.url('/academy')); exit; }
        $m = self::memberRecord();
        if (!$m) { (new View())->render('errors/403',['title'=>'No member record linked to this account'],'app'); exit; }
        $learner = Database::one('SELECT * FROM learner_profiles WHERE member_id=?', [$m['id']]);
        $levelId = (int)($learner['level_id'] ?? $learner['academy_level'] ?? 1);
        if ((int)($learner['progress_pct'] ?? 0) < 100) { flash('error','Complete all topics before taking the test.'); header('Location:'.url('/my-training')); exit; }
        // Retake allowed once after a fail - blocked after 2 failed attempts until leader resets.
        $failed = (int)Database::scalar("SELECT COUNT(*) FROM academy_assessments WHERE member_id=? AND level_id=? AND status='failed'", [$m['id'],$levelId]);
        $existing = Database::one("SELECT * FROM academy_assessments WHERE member_id=? AND level_id=? ORDER BY id DESC", [$m['id'],$levelId]);
        if ($existing && ($existing['status'] !== 'failed' || $failed >= 2)) { (new View())->render('portal/test_result',['title'=>'Test Result','member'=>$m,'a'=>$existing,'blocked'=>$failed>=2], 'app'); return; }
        // Random question paper for this level (multiple sets supported).
        $papers = Database::all('SELECT DISTINCT paper FROM academy_questions WHERE level_id=?', [$levelId]);
        $paper = $papers ? (int)$papers[array_rand($papers)]['paper'] : 1;
        $questions = Database::all('SELECT * FROM academy_questions WHERE level_id=? AND paper=? ORDER BY sort_order', [$levelId,$paper]);
        (new View())->render('portal/test',['title'=>'Level Test','member'=>$m,'learner'=>$learner,'levelId'=>$levelId,'paper'=>$paper,'questions'=>$questions], 'app');
    }

    public function submitTest(): void
    {
        Auth::require('academy');
        if ((Auth::user()['role'] ?? '') !== 'member') { http_response_code(403); exit; }
        $m = $this->member(); if (!$m) { http_response_code(403); exit; }
        $learner = Database::one('SELECT * FROM learner_profiles WHERE member_id=?', [$m['id']]);
        $levelId = (int)($learner['level_id'] ?? $learner['academy_level'] ?? 1);
        // Same paper selection logic as test() - stored on the attempt.
        $papers = Database::all('SELECT DISTINCT paper FROM academy_questions WHERE level_id=?', [$levelId]);
        $paper = $papers ? (int)$_POST['paper'] ?? (int)$papers[array_rand($papers)]['paper'] : 1;
        $questions = Database::all('SELECT * FROM academy_questions WHERE level_id=? AND paper=? ORDER BY sort_order', [$levelId,$paper]);
        $score=0; $answers=[];
        foreach ($questions as $q) {
            $pick = (int)($_POST['q'.$q['id']] ?? -1);
            $answers[$q['id']]=$pick;
            if ($pick === (int)$q['correct_index']) $score++;
        }
        $total = count($questions);
        Database::run('INSERT INTO academy_assessments (member_id,level_id,paper,score,total,status,answers) VALUES (?,?,?,?,?,?,?)',
            [$m['id'],$levelId,$paper,$score,$total,'pending',json_encode($answers)]);
        Audit::log('academy_test_submitted','academy',"Member {$m['member_no']} level {$levelId} test: {$score}/{$total}");
        flash('success','Test submitted - awaiting Overseer review.');
        header('Location:'.url('/my-training'));exit;
    }

    /** Student-facing lesson view - videos/PDFs at their level only. */
    public function lesson(int $id): void
    {
        $m = $this->member();
        if (!$m) { http_response_code(403); (new View())->render('errors/403',['title'=>'Not enrolled'],'app'); exit; }
        $levelId = (int)(Database::scalar('SELECT COALESCE(level_id,academy_level) FROM learner_profiles WHERE member_id=?', [$m['id']]) ?? 1);
        $ls = Database::one("SELECT l.*, c.title AS course_title, c.level_id FROM academy_lessons l JOIN academy_courses c ON c.id=l.course_id WHERE l.id=? AND c.level_id=? AND c.status='published' AND l.is_published=1", [$id,$levelId]);
        if (!$ls) { http_response_code(404); (new View())->render('errors/404',['title'=>'Lesson not found'],'app'); exit; }
        // Topics unlock in order - earlier topics must be completed (video 100% + quiz passed) first.
        if ($this->lessonLocked($m['id'], $id)) { flash('error','Finish the previous topic first - topics unlock in order.'); header('Location:'.url('/my-training')); exit; }
        $prog = Database::one('SELECT * FROM lesson_progress WHERE member_id=? AND lesson_id=?', [$m['id'], $id]);
        // Quiz lives on its own page now - here we only check whether one can be generated.
        $quiz = Database::all('SELECT * FROM lesson_quiz_questions WHERE lesson_id=? ORDER BY sort_order', [$id]);
        $hasPdf = (bool) preg_match('/\.(pdf|docx)(\?|#|$)/i', (string)($ls['pdf_url'] ?? '') . ' ' . (string)($ls['file_path'] ?? '') . ' ' . (string)($ls['content_url'] ?? ''));
        $quizUnavailable = !$quiz && !$hasPdf;
        $quizDone = $prog && $prog['quiz_score'] !== null && (int)$prog['quiz_score'] >= 80;
        $quizReview = null;
        if ($prog && !empty($prog['quiz_answers'])) { $r=json_decode($prog['quiz_answers'],true); if($r)$quizReview=$r; }
        $quizBlocked = (int)($prog['quiz_attempts'] ?? 0) >= 2 && !$quizDone;
        $activity = Database::all('SELECT created_at, meta FROM academy_activity WHERE member_id=? AND lesson_id=? ORDER BY id DESC LIMIT 30', [$m['id'], $id]);
        (new View())->render('portal/lesson', ['title'=>$ls['title'],'lesson'=>$ls,'member'=>$m,'prog'=>$prog,'activity'=>$activity,'quiz'=>$quiz,'quizDone'=>$quizDone,'quizBlocked'=>$quizBlocked,'quizAttempt'=>(int)($prog['quiz_attempts']??0)+1,'quizReview'=>$quizReview,'quizUnavailable'=>$quizUnavailable??false,'videoDone'=>$this->videoDone($ls,$prog) && $this->pdfDone($ls,$prog)], 'app');
    }

    /** Dedicated quiz paper page - generated from the topic's PDF, separate from video/PDF page. */
    public function quizPaper(int $lessonId): void
    {
        Auth::require('academy');
        $m = $this->member(); if (!$m) { http_response_code(403); exit; }
        if ($this->lessonLocked($m['id'], $lessonId)) { flash('error','Finish the previous topic first - topics unlock in order.'); header('Location:'.url('/my-training')); exit; }
        $levelId = (int)(Database::scalar('SELECT COALESCE(level_id,academy_level) FROM learner_profiles WHERE member_id=?', [$m['id']]) ?? 1);
        $ls = Database::one("SELECT l.*, c.title AS course_title FROM academy_lessons l JOIN academy_courses c ON c.id=l.course_id WHERE l.id=? AND c.level_id=? AND c.status='published' AND l.is_published=1", [$lessonId,$levelId]);
        if (!$ls) { http_response_code(404); (new View())->render('errors/404',['title'=>'Topic not found'],'app'); exit; }
        $prog = Database::one('SELECT * FROM lesson_progress WHERE member_id=? AND lesson_id=?', [$m['id'], $lessonId]);
        if (!$this->videoDone($ls, $prog) || !$this->pdfDone($ls, $prog)) { flash('error','Finish the video 100% and read the PDF first, then take the quiz.'); header('Location:'.url('/my-portal/lesson/'.$lessonId)); exit; }

        // Same paper the submit handler grades: overseer questions if added, else the PDF-generated paper.
        $manual = Database::all('SELECT * FROM lesson_quiz_questions WHERE lesson_id=? ORDER BY sort_order', [$lessonId]);
        $quiz = null; $generated = false;
        if ($manual) {
            $quiz = $manual;
        } else {
            $attempt = min(2, (int)($prog['quiz_attempts'] ?? 0) + 1);
            $paper = \App\Services\QuizGenerator::paperFor($lessonId, $m['id'], $attempt);
            if (!empty($paper['questions'])) {
                $quiz = array_map(fn($i,$q)=>['id'=>'gen'.$i,'question'=>$q['q'],'options'=>json_encode($q['options']),'correct_index'=>$q['correct']], array_keys($paper['questions']), $paper['questions']);
                $generated = true;
            }
        }
        $quizDone = $prog && $prog['quiz_score'] !== null && (int)$prog['quiz_score'] >= 80;
        $quizBlocked = (int)($prog['quiz_attempts'] ?? 0) >= 2 && !$quizDone;
        (new View())->render('portal/quiz', [
            'title' => $ls['title'].' - Quiz', 'lesson' => $ls, 'member' => $m, 'prog' => $prog,
            'quiz' => $quiz, 'generated' => $generated, 'quizDone' => $quizDone,
            'quizBlocked' => $quizBlocked, 'quizAttempt' => (int)($prog['quiz_attempts'] ?? 0) + 1,
            'quizUnavailable' => $quiz === null,
        ], 'app');
    }

    /** Stream an academy video/PDF - portal-only, no direct links, no downloads. */
    public function material(int $id, string $kind): void
    {
        Auth::require('academy');
        $ls = Database::one('SELECT l.*, c.level_id FROM academy_lessons l JOIN academy_courses c ON c.id=l.course_id WHERE l.id=?', [$id]);
        if (!$ls) { http_response_code(404); exit; }
        if ((Auth::user()['role'] ?? '') === 'member') {
            $m = $this->member(); if (!$m) { http_response_code(403); exit; }
            $lvl = (int)(Database::scalar('SELECT COALESCE(level_id,academy_level) FROM learner_profiles WHERE member_id=?', [$m['id']]) ?? 1);
            if ((int)$ls['level_id'] !== $lvl || empty($ls['is_published'])) { http_response_code(403); exit; }
        }
        $candidates = $kind === 'video'
            ? [$ls['video_url'], $ls['file_path'], $ls['pdf_url']]
            : [$ls['pdf_url'], $ls['file_path'], $ls['video_url']];
        $abs = null;
        foreach ($candidates as $c) {
            if ($c && strpos($c, 'assets/uploads/academy/') === 0 && is_file(BASE_PATH . '/' . $c)) { $abs = BASE_PATH . '/' . $c; break; }
        }
        if (!$abs) { http_response_code(404); exit; }
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $mime = ['mp4'=>'video/mp4','webm'=>'video/webm','mov'=>'video/quicktime','m4v'=>'video/mp4','pdf'=>'application/pdf'][$ext] ?? 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($abs));
        header('Content-Disposition: inline'); // inline only - never attachment/download
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Accept-Ranges: none');
        readfile($abs);
        exit;
    }

    public function prayerRequest(): void
    {
        $m=self::member(); if(!$m){http_response_code(403);exit;}
        $topic=trim((string)($_POST['topic']??''));
        if($topic===''){flash('error','Please write your prayer request.');header('Location:'.url('/my-portal'));exit;}
        // Prayer requests go to the member's GEN12 group leader first -
        // leader escalates to Head Leader → department as needed.
        $gid = (int)($m['gen12_group_id'] ?? 0);
        $leader = $gid ? Database::one("SELECT u.id,u.name FROM users u JOIN gen12_groups g ON g.leader_id=u.id WHERE g.id=?", [$gid]) : null;
        if (!$leader) { flash('error','No group leader assigned - contact the church office.'); header('Location:'.url('/my-portal')); exit; }
        Database::run('INSERT INTO internal_messages (sender_user_id,sender_member_id,sender_name,recipient_user_id,recipient_member_id,recipient_label,subject,body) VALUES (?,?,?,?,NULL,?,?,?)',
            [Auth::user()['id']??null, $m['id'], $m['name'], $leader['id'], $leader['name'].' (GEN12 Group Leader)', 'Prayer request', 'From: '.$m['name']." (".$m['member_no'].")\n\n".$topic]);
        Audit::log('prayer_request','portal',"Member {$m['member_no']} → group leader");
        flash('success','Sent to your GEN12 group leader - they will discuss it with you and escalate if needed.');
        header('Location:'.url('/my-portal'));exit;
    }

    /** Register for an upcoming event. */
    public function eventRsvp(int $eventId): void
    {
        $m=self::member(); if(!$m){http_response_code(403);exit;}
        $ev=Database::one("SELECT id FROM church_events WHERE id=? AND status='scheduled' AND registration_required=1",[$eventId]);
        if(!$ev){flash('error','Event not open for registration.');header('Location:'.url('/my-portal'));exit;}
        Database::run("INSERT IGNORE INTO event_rsvps (event_id,member_id) VALUES (?,?)",[$eventId,$m['id']]);
        Audit::log('event_rsvp','portal',"Member {$m['member_no']} registered for event #{$eventId}");
        flash('success','Registered for the event.');
        header('Location:'.url('/my-portal'));exit;
    }

    /** Member's own giving statement. */
    public function giving(): void
    {
        $m=self::member(); if(!$m){http_response_code(403);exit;}
        $rows=Database::all("SELECT income_type,amount,income_date,method,receipt_no FROM finance_income WHERE member_id=? AND status='approved' ORDER BY income_date DESC",[$m['id']]);
        $byType=[];foreach($rows as $r){$byType[$r['income_type']]=($byType[$r['income_type']]??0)+$r['amount'];}
        (new View())->render('portal/giving',['title'=>'My Giving','member'=>$m,'rows'=>$rows,'byType'=>$byType,'total'=>array_sum(array_column($rows,'amount'))],'app');
    }

    /** Message the church office. */
    public function message(): void
    {
        $m=self::member(); if(!$m){http_response_code(403);exit;}
        $msg=trim((string)($_POST['message']??''));
        if($msg===''){flash('error','Message is empty.');header('Location:'.url('/my-portal'));exit;}
        Database::run("INSERT INTO comm_messages (channel,recipient_type,subject,body,status,sent_by,created_at) VALUES ('inapp','staff',?,?, 'queued',?,NOW())",
            ['Message from '.$m['name'].' ('.$m['member_no'].')','From: '.$m['name']."\n\n".$msg,Auth::user()['id']??0]);
        Audit::log('member_message','portal',"Member {$m['member_no']} messaged church office");
        flash('success','Message sent to the church office.');
        header('Location:'.url('/my-portal'));exit;
    }

    /** Change own password - required once after enrolment approval. */
    public function passwordForm(): void
    {
        Auth::require('academy');
        $m = self::member(); if (!$m) { http_response_code(403); exit; }
        (new View())->render('portal/password', ['title'=>'Change Password','member'=>$m], 'app');
    }

    public function changePassword(): void
    {
        Auth::require('academy');
        $m = self::member(); if (!$m) { http_response_code(403); exit; }
        $uid  = (int) Auth::user()['id'];
        $hash = (string) (Database::scalar('SELECT password_hash FROM users WHERE id=?', [$uid]) ?? '');
        $cur  = (string) ($_POST['current_password'] ?? '');
        $new  = (string) ($_POST['new_password'] ?? '');
        $conf = (string) ($_POST['confirm_password'] ?? '');
        $back = function (string $msg) { flash('error', $msg); header('Location:'.url('/my-portal/password')); exit; };
        if ($hash === '' || !password_verify($cur, $hash)) $back('Current password is incorrect.');
        if ($new !== $conf) $back('New passwords do not match.');
        $viol = \App\Services\PasswordPolicy::validate($new);
        if ($viol) $back(implode(' ', $viol));
        Database::run('UPDATE users SET password_hash=?, must_change_password=0 WHERE id=?',
            [\App\Services\PasswordPolicy::hash($new), $uid]);
        $_SESSION['user']['must_change_password'] = 0;
        Audit::log('password_changed', 'portal', 'Member changed own password');
        flash('success', 'Password updated - welcome aboard!');
        header('Location:'.url('/my-portal')); exit;
    }

    public function certificate(int $id): void
    {
        $m=self::member(); if(!$m){http_response_code(403);exit;}
        $cert=Database::one("SELECT * FROM academy_certificates WHERE id=? AND member_id=? AND status IN ('issued','approved')",[$id,$m['id']]);
        if(!$cert){http_response_code(404);exit;}
        Audit::log('cert_download','portal',"Member {$m['member_no']} downloaded cert #{$id}");
        // Simple printable certificate view.
        (new View())->render('portal/certificate',['title'=>'Certificate','cert'=>$cert,'member'=>$m],'app');
    }
}
