<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View;

final class AnalyticsController
{
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','discipleship_training','gen12_head_leader','finance_team'], true);
    }
    private static function canFinance(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','finance_team'], true);
    }

    public function index(): void
    {
        Auth::require('reports');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Analytics restricted'],'app'); exit; }
        $period = in_array($_GET['period'] ?? '6m', ['30d','3m','6m','12m','all'], true) ? $_GET['period'] : '6m';
        $months = ['30d'=>1,'3m'=>3,'6m'=>6,'12m'=>12,'all'=>36][$period];
        $dt = new \DateTime('first day of this month'); $dt->modify('-'.($months - 1).' months'); $from = $dt->format('Y-m-d');

        $data = [
            'members_monthly' => Database::all("SELECT DATE_FORMAT(joined_at,'%Y-%m') AS label, COUNT(*) AS total FROM members WHERE deleted_at IS NULL AND joined_at>=? GROUP BY YEAR(joined_at),MONTH(joined_at) ORDER BY label", [$from]),
            'visitors_monthly' => Database::all("SELECT DATE_FORMAT(visit_date,'%Y-%m') AS label, COUNT(*) AS first_time, SUM(is_returning) AS ret FROM visitors WHERE visit_date>=? GROUP BY YEAR(visit_date),MONTH(visit_date) ORDER BY label", [$from]),
            'attendance_monthly' => Database::all("SELECT DATE_FORMAT(s.session_date,'%Y-%m') AS label, COUNT(*) AS total FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE ar.status='present' AND s.session_date>=? GROUP BY YEAR(s.session_date),MONTH(s.session_date) ORDER BY label", [$from]),
            'attendance_cat' => Database::all("SELECT s.category, COUNT(*) AS total FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE ar.status='present' GROUP BY s.category ORDER BY total DESC"),
            'academy_level' => Database::all("SELECT academy_level AS label, COUNT(*) AS learners, ROUND(AVG(progress_pct)) AS avg_pct, ROUND(AVG(total_learning_minutes)/60,1) AS hours FROM learner_profiles GROUP BY academy_level ORDER BY academy_level"),
            'academy_status' => Database::all("SELECT status AS label, COUNT(*) AS total FROM learner_profiles GROUP BY status"),
            'academy_certs' => Database::all("SELECT DATE_FORMAT(issued_at,'%Y-%m') AS label, COUNT(*) AS total FROM academy_certificates WHERE status IN ('issued','approved') GROUP BY YEAR(issued_at),MONTH(issued_at) ORDER BY label"),
            'groups' => Database::all("SELECT g.name AS label, COUNT(m.id) AS members, ROUND(AVG(lp.progress_pct),0) AS avg_progress FROM gen12_groups g LEFT JOIN members m ON m.gen12_group_id=g.id AND m.status='active' AND m.deleted_at IS NULL LEFT JOIN learner_profiles lp ON lp.member_id=m.id GROUP BY g.id ORDER BY members DESC"),
            'followups' => Database::all("SELECT status AS label, COUNT(*) AS total FROM follow_ups GROUP BY status"),
            'outreach' => Database::all("SELECT DATE_FORMAT(activity_date,'%Y-%m') AS label, SUM(participants) AS participants, SUM(new_connections) AS connections FROM outreach_activities WHERE activity_date>=? GROUP BY YEAR(activity_date),MONTH(activity_date) ORDER BY label", [$from]),
            'youth_monthly' => Database::all("SELECT DATE_FORMAT(joined_youth,'%Y-%m') AS label, COUNT(*) AS total FROM youth_profiles WHERE joined_youth>=? GROUP BY YEAR(joined_youth),MONTH(joined_youth) ORDER BY label", [$from]),
            'finance_monthly' => self::canFinance() ? Database::all("SELECT DATE_FORMAT(income_date,'%Y-%m') AS label, SUM(amount) AS income FROM finance_income WHERE status='approved' AND income_date>=? GROUP BY YEAR(income_date),MONTH(income_date) UNION ALL SELECT DATE_FORMAT(expense_date,'%Y-%m'), SUM(amount) FROM finance_expenses WHERE status='approved' AND expense_date>=? GROUP BY YEAR(expense_date),MONTH(expense_date) ORDER BY label", [$from,$from]) : [],
            'finance_cat' => self::canFinance() ? Database::all("SELECT income_type AS label, SUM(amount) AS total FROM finance_income WHERE status='approved' GROUP BY income_type") : [],
            'finance_exp_cat' => self::canFinance() ? Database::all("SELECT category AS label, SUM(amount) AS total FROM finance_expenses WHERE status='approved' GROUP BY category ORDER BY total DESC LIMIT 8") : [],
        ];

        (new View())->render('analytics/index', [
            'title'=>'Advanced Analytics','period'=>$period,'from'=>$from,'analytics'=>$data,
            'canFinance'=>self::canFinance(),
            'periods'=>['30d'=>'Last 30 days','3m'=>'Last 3 months','6m'=>'Last 6 months','12m'=>'Last 12 months','all'=>'All time'],
            'generated'=>date('d M Y H:i'),
        ], 'app');
    }
}


