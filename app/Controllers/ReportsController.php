<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View;

final class ReportsController
{
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','discipleship_training','gen12_head_leader'], true);
    }

    public function index(): void
    {
        Auth::require('reports');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Reports restricted'],'app'); exit; }

        $raw = $_GET['period'] ?? 'month';
        $period = is_string($raw) && in_array($raw, ['week','month','quarter','year'], true) ? $raw : 'month';
        $days = ['week'=>7,'month'=>30,'quarter'=>90,'year'=>365][$period] ?? 30;
        $from = date('Y-m-d', time() - ($days * 86400));

        $report = [
            'members_new' => (int) Database::scalar('SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND joined_at>=?', [$from]),
            'members_total' => (int) Database::scalar("SELECT COUNT(*) FROM members WHERE status='active' AND deleted_at IS NULL"),
            'visitors' => (int) Database::scalar('SELECT COUNT(*) FROM visitors WHERE visit_date>=?', [$from]),
            'visitors_converted' => (int) Database::scalar('SELECT COUNT(*) FROM visitors WHERE converted_to_member_id IS NOT NULL AND updated_at>=?', [$from]),
            'attendance' => (int) Database::scalar("SELECT COUNT(*) FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE ar.status='present' AND s.session_date>=?", [$from]),
            'academy_active' => (int) Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE status IN ('enrolled','in_progress')"),
            'academy_completed' => (int) Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE status='completed'"),
            'certificates' => (int) Database::scalar("SELECT COUNT(*) FROM academy_certificates WHERE status IN ('issued','approved')"),
            'groups_active' => (int) Database::scalar("SELECT COUNT(*) FROM gen12_groups WHERE status='active'"),
            'youth' => (int) Database::scalar("SELECT COUNT(*) FROM youth_profiles WHERE status='active'"),
            'followups_done' => (int) Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status='completed' AND completed_at>=?", [$from]),
            // Finance metrics only for finance-authorised roles.
            'income' => Auth::can('finance') ? (float) Database::scalar("SELECT COALESCE(SUM(amount),0) FROM finance_income WHERE status='approved' AND income_date>=?", [$from]) : null,
            'expense' => Auth::can('finance') ? (float) Database::scalar("SELECT COALESCE(SUM(amount),0) FROM finance_expenses WHERE status='approved' AND expense_date>=?", [$from]) : null,
        ];

        $charts = [
            'members_by_month' => Database::all("SELECT DATE_FORMAT(joined_at,'%Y-%m') AS label, COUNT(*) AS total FROM members WHERE deleted_at IS NULL AND joined_at>=DATE_SUB(CURDATE(),INTERVAL 12 MONTH) GROUP BY YEAR(joined_at),MONTH(joined_at) ORDER BY label"),
            'attendance_by_cat' => Database::all("SELECT s.category, COUNT(*) AS total FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE ar.status='present' GROUP BY s.category ORDER BY total DESC"),
            'academy_by_level' => Database::all('SELECT academy_level AS lvl, COUNT(*) AS learners, ROUND(AVG(progress_pct)) AS avg_pct FROM learner_profiles GROUP BY academy_level ORDER BY academy_level'),
            'visitors_by_month' => Database::all("SELECT DATE_FORMAT(visit_date,'%Y-%m') AS label, COUNT(*) AS total FROM visitors WHERE visit_date>=DATE_SUB(CURDATE(),INTERVAL 12 MONTH) GROUP BY YEAR(visit_date),MONTH(visit_date) ORDER BY label"),
            'groups' => Database::all('SELECT g.name, COUNT(m.id) AS members FROM gen12_groups g LEFT JOIN members m ON m.gen12_group_id=g.id AND m.status="active" AND m.deleted_at IS NULL GROUP BY g.id ORDER BY members DESC'),
            'finance' => Auth::can('finance') ? Database::all("SELECT DATE_FORMAT(income_date,'%Y-%m') AS label, SUM(amount) AS income FROM finance_income WHERE status='approved' GROUP BY YEAR(income_date),MONTH(income_date) UNION ALL SELECT DATE_FORMAT(expense_date,'%Y-%m'), SUM(amount) FROM finance_expenses WHERE status='approved' GROUP BY YEAR(expense_date),MONTH(expense_date) ORDER BY label") : [],
        ];

        // Church Health scorecard - transparent weighted metrics (no judgement).
        $health = [
            'membership_growth' => min(100, round($report['members_new'] / 10 * 10)),
            'attendance_rate' => (int) Database::scalar("SELECT ROUND(100*SUM(ar.status='present')/COUNT(*)) FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE s.session_date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY)"),
            'academy_engagement' => (int) Database::scalar("SELECT ROUND(100*COUNT(*)/NULLIF((SELECT COUNT(*) FROM learner_profiles),0)) FROM learner_profiles WHERE status IN ('in_progress','completed') OR progress_pct>0"),
            'followup_completion' => (int) Database::scalar("SELECT ROUND(100*SUM(status='completed')/NULLIF(COUNT(*),0)) FROM follow_ups WHERE created_at>=?", [$from]),
            'outreach_activity' => min(100, (int) Database::scalar('SELECT COUNT(*) FROM outreach_activities WHERE activity_date>=?', [$from]) * 10),
        ];
        $health['overall'] = (int) round(array_sum($health) / count($health));
        // 6-month health trend for the scorecard chart.
        $health_trend = [];
        for ($i=5;$i>=0;$i--) {
            $m = date('Y-m', strtotime("first day of -{$i} months"));
            $health_trend[] = [
                'label' => date('M y', strtotime($m.'-01')),
                'members' => (int) Database::scalar('SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND joined_at LIKE ?', [$m.'%']),
                'attendance' => (int) Database::scalar("SELECT COUNT(*) FROM attendance_records WHERE status='present' AND session_id IN (SELECT id FROM attendance_sessions WHERE session_date LIKE ?)", [$m.'%']),
                'academy' => (int) Database::scalar("SELECT COUNT(*) FROM academy_activity WHERE created_at LIKE ?", [$m.'%']),
            ];
        }

        (new View())->render('reports/index', [
            'title'=>'Reports & Analytics','period'=>$period,'from'=>$from,'report'=>$report,'charts'=>$charts,'health'=>$health,'health_trend'=>$health_trend,
        ], 'app');
    }
}
