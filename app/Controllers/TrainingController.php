<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\Audit;

final class TrainingController
{
    /** Independent lane: read-only on Academy, full learner visibility. */
    private static function isLane(): bool
    {
        return in_array(Auth::user()['role'] ?? '', [
            'apostolic_overseer', 'main_leadership', 'discipleship_training',
            'gen12_head_leader', 'academy_instructor',
        ], true);
    }

    private static function canRecommend(): bool
    {
        return in_array(Auth::user()['role'] ?? '', [
            'apostolic_overseer', 'main_leadership', 'discipleship_training',
            'gen12_head_leader', 'gen12_group_leader', 'academy_instructor',
        ], true);
    }

    public function index(): void
    {
        Auth::require('discipleship_training');

        $base = "FROM learner_profiles lp JOIN members m ON m.id=lp.member_id LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id";
        $stats = [
            'total' => (int) Database::scalar("SELECT COUNT(*) {$base}"),
            'active' => (int) Database::scalar("SELECT COUNT(*) {$base} WHERE lp.status IN ('enrolled','in_progress')"),
            'not_started' => (int) Database::scalar("SELECT COUNT(*) {$base} WHERE lp.status='enrolled' AND lp.progress_pct=0"),
            'inactive' => (int) Database::scalar("SELECT COUNT(*) {$base} WHERE lp.status!='completed' AND lp.last_learning_at < DATE_SUB(NOW(), INTERVAL 30 DAY)"),
            'behind' => (int) Database::scalar("SELECT COUNT(*) {$base} WHERE lp.status IN ('enrolled','in_progress') AND lp.progress_pct < 50"),
            'completed' => (int) Database::scalar("SELECT COUNT(*) {$base} WHERE lp.status='completed'"),
            'ready' => (int) Database::scalar("SELECT COUNT(*) {$base} WHERE lp.progress_pct>=80 AND lp.academy_level<5 AND lp.status!='completed'"),
            'certs_pending' => (int) Database::scalar("SELECT COUNT(*) FROM academy_certificates WHERE status='pending'"),
            'certs_issued' => (int) Database::scalar("SELECT COUNT(*) FROM academy_certificates WHERE status IN ('issued','approved')"),
            'avg_watch' => (int) Database::scalar("SELECT COALESCE(AVG(lp2.verified_watch_sec),0) FROM lesson_progress lp2"),
        ];
        $stats['completion_rate'] = $stats['total'] > 0 ? round($stats['completed'] / $stats['total'] * 100) : 0;

        // At-risk learners needing intervention.
        $atRisk = Database::all(
            "SELECT lp.member_id, lp.learner_no, lp.progress_pct, lp.status, lp.last_learning_at, lp.total_learning_minutes,
                    m.member_no, m.name AS member_name, g.name AS group_name
             {$base}
             WHERE lp.status IN ('enrolled','in_progress')
               AND (lp.progress_pct < 50 OR lp.last_learning_at < DATE_SUB(NOW(), INTERVAL 30 DAY) OR lp.last_learning_at IS NULL)
             ORDER BY lp.progress_pct ASC LIMIT 25"
        );

        $charts = [
            'by_level' => Database::all("SELECT lp.academy_level AS level, COUNT(*) AS learners, ROUND(AVG(lp.progress_pct)) AS avg_pct {$base} GROUP BY lp.academy_level ORDER BY lp.academy_level"),
            'by_group' => Database::all("SELECT COALESCE(g.name,'No group') AS group_name, COUNT(*) AS learners, ROUND(AVG(lp.progress_pct)) AS avg_pct {$base} GROUP BY g.id, g.name ORDER BY learners DESC LIMIT 10"),
            'status' => Database::all("SELECT lp.status, COUNT(*) AS total {$base} GROUP BY lp.status"),
            'engagement' => Database::all("SELECT DATE_FORMAT(lp2.updated_at,'%b') AS label, SUM(lp2.verified_watch_sec) AS secs {$base} JOIN lesson_progress lp2 ON lp2.member_id=lp.member_id WHERE lp2.updated_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY YEAR(lp2.updated_at), MONTH(lp2.updated_at) ORDER BY YEAR(lp2.updated_at), MONTH(lp2.updated_at)"),
        ];

        (new View())->render('training/index', [
            'title' => 'Discipleship Training', 'stats' => $stats,
            'atRisk' => $atRisk, 'charts' => $charts,
            'recommendations' => Database::all(
                "SELECT r.*, m.name AS member_name, u.name AS created_name, u2.name AS actioned_name
                 FROM training_recommendations r JOIN members m ON m.id=r.member_id
                 LEFT JOIN users u ON u.id=r.created_by LEFT JOIN users u2 ON u2.id=r.actioned_by
                 ORDER BY FIELD(r.status,'open','actioned','dismissed'), r.created_at DESC LIMIT 30"),
            'members' => Database::all("SELECT m.id, m.member_no, m.name FROM members m JOIN learner_profiles lp ON lp.member_id=m.id ORDER BY m.name LIMIT 500"),
            'canRecommend' => self::canRecommend(),
        ], 'app');
    }

    /** Submit an intervention recommendation / reminder. */
    public function recommend(): void
    {
        Auth::require('discipleship_training');
        if (!self::canRecommend()) { http_response_code(403); exit; }
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $type = in_array($_POST['type'] ?? '', ['intervention','reminder','support','progression_review','report'], true) ? $_POST['type'] : 'intervention';
        if ($memberId && $title !== '') {
            Database::run('INSERT INTO training_recommendations (member_id,type,title,description,priority,created_by) VALUES (?,?,?,?,?,?)',
                [$memberId, $type, $title, trim((string)($_POST['description']??'')) ?: null,
                 in_array($_POST['priority']??'',['low','normal','high','urgent'],true)?$_POST['priority']:'normal',
                 Auth::user()['id'] ?? null]);
            // Notify academy managers so it can be actioned.
            foreach (Database::all("SELECT id FROM users WHERE role IN ('apostolic_overseer','main_leadership')") as $u) {
                Database::run('INSERT INTO notifications (user_id,type,message,link) VALUES (?,?,?,?)',
                    [$u['id'], 'training', "Training {$type}: {$title} (member #{$memberId})", url('/discipleship-training')]);
            }
            Audit::log('training_recommendation', 'discipleship_training', "{$type} for member #{$memberId}: {$title}");
            flash('success', 'Recommendation submitted.');
        }
        header('Location: ' . url('/discipleship-training')); exit;
    }

    /** Mark a recommendation actioned/dismissed (managers + lane). */
    public function resolve(int $id): void
    {
        Auth::require('discipleship_training');
        if (!self::canRecommend()) { http_response_code(403); exit; }
        $status = in_array($_POST['status'] ?? '', ['actioned','dismissed','open'], true) ? $_POST['status'] : 'open';
        Database::run('UPDATE training_recommendations SET status=?, actioned_by=?, actioned_at=NOW(), resolution_notes=? WHERE id=?',
            [$status, Auth::user()['id'] ?? null, trim((string)($_POST['notes']??'')) ?: null, $id]);
        Audit::log('training_recommendation_resolved', 'discipleship_training', "Recommendation #{$id} → {$status}");
        header('Location: ' . url('/discipleship-training')); exit;
    }

    /** Reports: filtered views (group/level/member/leader/inactive/course/video/monthly). */
    public function reports(): void
    {
        Auth::require('discipleship_training');
        $type = (string) ($_GET['type'] ?? 'group');
        $base = "FROM learner_profiles lp JOIN members m ON m.id=lp.member_id LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id LEFT JOIN users u ON u.id=m.user_id";

        $rows = match ($type) {
            'level' => Database::all("SELECT lp.academy_level AS lvl, COUNT(*) AS learners, ROUND(AVG(lp.progress_pct)) AS avg_pct, SUM(lp.status='completed') AS completed {$base} GROUP BY lp.academy_level ORDER BY lp.academy_level"),
            'leader' => Database::all("SELECT COALESCE(u.name,'(member)') AS leader, m.name AS member_name, lp.academy_level, lp.progress_pct, lp.status {$base} WHERE u.role NOT IN ('member') OR u.id IS NULL ORDER BY u.name, lp.progress_pct LIMIT 300"),
            'member' => Database::all("SELECT m.member_no, m.name, lp.learner_no, lp.academy_level, lp.progress_pct, lp.status, lp.total_learning_minutes, lp.last_learning_at {$base} ORDER BY lp.progress_pct DESC LIMIT 300"),
            'inactive' => Database::all("SELECT m.member_no, m.name, lp.academy_level, lp.progress_pct, lp.last_learning_at, lp.total_learning_minutes {$base} WHERE lp.status!='completed' AND (lp.last_learning_at < DATE_SUB(NOW(), INTERVAL 30 DAY) OR lp.last_learning_at IS NULL) ORDER BY lp.last_learning_at LIMIT 200"),
            'course' => Database::all("SELECT c.title, l.name AS level_name, COUNT(DISTINCT lp.member_id) AS learners, ROUND(AVG(lp.progress_pct)) AS avg_pct FROM learner_profiles lp JOIN academy_courses c ON c.level_id=lp.academy_level JOIN academy_levels l ON l.id=c.level_id GROUP BY c.id ORDER BY learners DESC"),
            'video' => Database::all("SELECT l.title, COUNT(lp2.id) AS attempts, SUM(lp2.verified_watch_sec) AS watch_sec, SUM(lp2.status='completed') AS completions FROM academy_lessons l LEFT JOIN lesson_progress lp2 ON lp2.lesson_id=l.id WHERE l.lesson_type='video' GROUP BY l.id ORDER BY watch_sec DESC LIMIT 20"),
            'monthly' => Database::all("SELECT DATE_FORMAT(lp2.updated_at,'%Y-%m') AS month, COUNT(DISTINCT lp2.member_id) AS active_learners, SUM(lp2.verified_watch_sec) AS watch_sec FROM lesson_progress lp2 GROUP BY YEAR(lp2.updated_at), MONTH(lp2.updated_at) ORDER BY month DESC LIMIT 12"),
            default => Database::all("SELECT COALESCE(g.name,'No group') AS group_name, COUNT(*) AS learners, ROUND(AVG(lp.progress_pct)) AS avg_pct, SUM(lp.status='completed') AS completed, SUM(lp.status IN ('enrolled','in_progress') AND (lp.progress_pct<50 OR lp.last_learning_at<DATE_SUB(NOW(),INTERVAL 30 DAY))) AS at_risk {$base} GROUP BY g.id, g.name ORDER BY avg_pct DESC"),
        };

        (new View())->render('training/reports', [
            'title' => 'Training Reports', 'type' => $type, 'rows' => $rows,
            'types' => ['group'=>'By GEN12 group','level'=>'By level','member'=>'Member report','leader'=>'Leader report','inactive'=>'Inactive learners','course'=>'Course completion','video'=>'Video engagement','monthly'=>'Monthly performance'],
        ], 'app');
    }
}
