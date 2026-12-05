<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

final class DashboardController
{
    public function index(): void
    {
        Auth::require('dashboard');

        $role = Auth::user()['role'] ?? '';
        if ($role === 'member') {
            $this->memberDashboard();
            return;
        }

        $executive = ['apostolic_overseer','main_leadership','discipleship_training',
                      'hospitality_leader','care_leader','administration_leader','outreach_leader'];
        if (!in_array($role, $executive, true)) {
            $home = [
                'gen12_head_leader'    => '/gen12-groups',
                'gen12_group_leader'   => '/gen12-groups',
                'youth_leader'         => '/youth',
                'sunday_school_leader' => '/sunday-school',
                'finance_team'         => '/finance',
                'pastoral_team'        => '/pastoral',
                'academy_instructor'   => '/academy',
            ][$role] ?? '/dashboard';
            header('Location: ' . url($home));
            exit;
        }

        // Town-scoped view: /dashboard?town=Otjiwarongo
        $town = trim((string) ($_GET['town'] ?? ''));
        $_SESSION['active_town'] = $town !== '' ? $town : null;
        if ($town !== '') { $this->townDashboard($town); return; }

        $range = $this->resolveRange();

        (new View())->render('dashboard/index', [
            'title'  => 'Executive Dashboard',
            'stats'  => $this->kpis($range),
            'charts' => $this->chartData($range),
            'range'  => $range,
            'towns'  => array_column(Database::all(
                "SELECT DISTINCT town FROM members WHERE deleted_at IS NULL AND town IS NOT NULL AND town<>'' ORDER BY town"
            ), 'town'),
            'can'    => static fn (string $p) => Auth::can($p),
        ], 'app');
    }

    // ------------------------------------------------------------------
    // Date-range filter
    // ------------------------------------------------------------------
    private function resolveRange(): array
    {
        $key = (string) ($_GET['range'] ?? 'month');
        $today = date('Y-m-d');
        switch ($key) {
            case 'today':    $from = $to = $today; break;
            case 'week':     $from = date('Y-m-d', strtotime('-6 days')); $to = $today; break;
            case 'quarter':  $from = date('Y-m-01', strtotime('-2 months')); $to = $today; break;
            case 'year':     $from = date('Y-01-01'); $to = $today; break;
            case 'custom':
                $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['from'] ?? '')) ? $_GET['from'] : date('Y-m-01');
                $to   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['to'] ?? ''))   ? $_GET['to']   : $today;
                break;
            default:         $key = 'month'; $from = date('Y-m-01'); $to = date('Y-m-t'); break;
        }
        $labels = ['today'=>'Today','week'=>'This Week','month'=>'This Month','quarter'=>'This Quarter','year'=>'This Year','custom'=>'Custom'];
        return ['key'=>$key,'label'=>$labels[$key] ?? 'This Month','from'=>$from,'to'=>$to];
    }

    /** @return array{0:string,1:array} */
    private static function inRange(array $range, string $column): array
    {
        return ["{$column} BETWEEN ? AND ?", [$range['from'], $range['to']]];
    }

    private function kpis(array $range): array
    {
        [$gWhere, $gP] = self::inRange($range, 'visit_date');
        [$aWhere, $aP] = self::inRange($range, 'service_date');

        $members = (int) Database::scalar("SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND status='active'");
        $newMembers = $this->previousPeriodCount('members', 'joined_at', $range);
        $growthPct = $newMembers > 0 ? 100 : 0;

        $visitors = [
            'total'     => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE $gWhere", $gP),
            'first'     => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE is_returning=0 AND $gWhere", $gP),
            'returning' => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE is_returning=1 AND $gWhere", $gP),
            'converted' => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE converted_to_member_id IS NOT NULL AND $gWhere", $gP),
        ];

        // Singout (Sunday night) attendance tracker.
        $singout = [
            'total'     => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE visitor_type='singout' AND $gWhere", $gP),
            'new'       => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE visitor_type='singout' AND is_returning=0 AND $gWhere", $gP),
            'returning' => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE visitor_type='singout' AND is_returning=1 AND $gWhere", $gP),
            'members'   => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE visitor_type='singout' AND status='contacted' AND $gWhere", $gP),
        ];

        $attLatest = Database::one("SELECT service_date, present FROM church_attendance ORDER BY service_date DESC LIMIT 1");
        $attAvg = Database::scalar("SELECT ROUND(AVG(present)) FROM church_attendance WHERE $aWhere", $aP);

        $fu = [
            'pending' => (int) Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status='pending'"),
            'done'    => (int) Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status='completed'"),
            'overdue' => (int) Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status='pending' AND due_date < CURDATE()"),
        ];

        $academy = [
            'enrolments'   => (int) Database::scalar("SELECT COUNT(*) FROM learner_profiles"),
            'active'       => (int) Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE status='active'"),
            'inactive'     => (int) Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE status<>'active'"),
            'cert_pending' => (int) Database::scalar("SELECT COUNT(*) FROM academy_certificates WHERE status='pending'"),
            'completion'   => (int) (Database::scalar("SELECT ROUND(AVG(progress_pct)) FROM learner_profiles WHERE progress_pct IS NOT NULL") ?? 0),
            'ready_next'   => (int) Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE status='active' AND progress_pct>=80"),
        ];

        [$gtWhere, $gtP] = self::inRange($range, 'txn_date');
        [$fiWhere, $fiP] = self::inRange($range, 'income_date');
        $canFinance = Auth::can('finance');
        $givingTotal = $canFinance ? (float) (Database::scalar("SELECT COALESCE(SUM(amount),0) FROM giving_transactions WHERE $gtWhere", $gtP) ?? 0) : 0.0;
        $finTotal = $canFinance ? (float) (Database::scalar("SELECT COALESCE(SUM(amount),0) FROM finance_income WHERE status='approved' AND $fiWhere", $fiP) ?? 0) : 0.0;
        $givingTotal += $finTotal;
        $mobilePct = $canFinance ? (float) (Database::scalar("SELECT COALESCE(100.0*SUM(CASE WHEN method='mobile' THEN amount ELSE 0 END)/NULLIF(SUM(amount),0),0) FROM giving_transactions WHERE $gtWhere", $gtP) ?? 0) : 0.0;

        return [
            'growth' => ['total'=>$members, 'new'=>$newMembers, 'growth'=>$growthPct],
            'visitors' => $visitors,
            'singout' => $singout,
            'attendance' => ['latest'=>$attLatest, 'avg'=>(int)$attAvg],
            'followups' => $fu,
            'gen12' => [
                'groups'  => (int) Database::scalar("SELECT COUNT(*) FROM gen12_groups WHERE is_active=1"),
                'members' => (int) Database::scalar("SELECT COUNT(*) FROM members WHERE gen12_group_id IS NOT NULL AND deleted_at IS NULL"),
            ],
            'outreach' => [
                'activities'      => (int) Database::scalar("SELECT COUNT(*) FROM outreach_activities"),
                'new_connections' => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE is_returning=0"),
            ],
            'academy' => $academy,
            'ministries' => [
                'sunday_school' => (int) Database::scalar("SELECT COALESCE(SUM(present),0) FROM ministry_attendance WHERE ministry='sunday_school'"),
                'youth'         => (int) Database::scalar("SELECT COALESCE(SUM(present),0) FROM ministry_attendance WHERE ministry='youth'"),
            ],
            'finance' => $canFinance ? ['total'=>$givingTotal, 'mobile_pct'=>$mobilePct] : null,
            'events' => ['upcoming' => (int) Database::scalar("SELECT COUNT(*) FROM church_events WHERE event_date >= CURDATE() AND status='active'")],
        ];
    }

    private function previousPeriodCount(string $table, string $dateCol, array $range): int
    {
        $days = max(1, (int) ((strtotime($range['to']) - strtotime($range['from'])) / 86400) + 1);
        $pf = date('Y-m-d', strtotime($range['from'] . " -{$days} days"));
        $pt = date('Y-m-d', strtotime($range['from'] . ' -1 day'));
        try {
            return (int) (Database::scalar("SELECT COUNT(*) FROM `$table` WHERE `$dateCol` BETWEEN ? AND ?", [$pf, $pt]) ?? 0);
        } catch (\Throwable $e) { return 0; }
    }

    private function chartData(array $range): array
    {
        [$gWhere, $gP] = self::inRange($range, 'visit_date');
        [$aWhere, $aP] = self::inRange($range, 'service_date');
        [$gtWhere, $gtP] = self::inRange($range, 'txn_date');

        return [
            'growth' => Database::all(
                "SELECT DATE_FORMAT(joined_at,'%Y-%m') AS label, COUNT(*) AS total FROM members
                 WHERE deleted_at IS NULL AND joined_at IS NOT NULL GROUP BY label ORDER BY label DESC LIMIT 12"
            ),
            'visitors' => Database::all(
                "SELECT DATE_FORMAT(visit_date,'%Y-%m') AS label, COUNT(*) AS total FROM visitors WHERE $gWhere GROUP BY label ORDER BY label DESC LIMIT 12",
                $gP
            ),
            'attendance' => Database::all(
                "SELECT DATE_FORMAT(service_date,'%Y-%m-%d') AS label, SUM(present) AS total FROM church_attendance WHERE $aWhere GROUP BY label ORDER BY label",
                $aP
            ),
            'gen12' => Database::all(
                "SELECT g.name AS label, COUNT(m.id) AS total FROM gen12_groups g
                 LEFT JOIN members m ON m.gen12_group_id=g.id AND m.deleted_at IS NULL
                 WHERE g.is_active=1 GROUP BY g.id ORDER BY total DESC LIMIT 10"
            ),
            'academyStatus' => Database::all(
                "SELECT status AS label, COUNT(*) AS total FROM learner_profiles GROUP BY status"
            ),
            'byLevel' => Database::all(
                "SELECT CONCAT('Level ',academy_level) AS label, COUNT(*) AS total FROM learner_profiles GROUP BY academy_level ORDER BY academy_level"
            ),
            'followStatus' => Database::all(
                "SELECT status AS label, COUNT(*) AS total FROM follow_ups GROUP BY status"
            ),
            'lanes' => Database::all("SELECT name, COALESCE(current_pct,0) AS pct, status, COALESCE(pending_issues,0) AS pending FROM leadership_lanes ORDER BY name"),
            'heatmap' => Database::all(
                "SELECT DAYNAME(service_date) AS dow, COUNT(*) AS sessions, COALESCE(SUM(present),0) AS total
                 FROM church_attendance GROUP BY dow ORDER BY FIELD(dow,'Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday')"
            ),
            'timeline' => Database::all(
                "SELECT event_date AS date, title, COALESCE(venue,'') AS location, start_time FROM church_events
                 WHERE event_date >= CURDATE() AND status IN ('scheduled','held') ORDER BY event_date LIMIT 10"
            ),
            'birthdays' => Database::all(
                "SELECT name, birth_date FROM members WHERE deleted_at IS NULL AND birth_date IS NOT NULL
                 AND birth_date != '0000-00-00'
                 AND DATE_FORMAT(birth_date,'%m-%d') BETWEEN DATE_FORMAT(CURDATE(),'%m-%d')
                     AND DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 30 DAY),'%m-%d')
                 ORDER BY DATE_FORMAT(birth_date,'%m-%d') LIMIT 10"
            ),
            'radar' => Database::all("SELECT name, COALESCE(current_pct,0) AS pct, status FROM leadership_lanes ORDER BY name"),
            'testTrend' => [],
            'categories' => Database::all(
                "SELECT COALESCE(NULLIF(member_category,''),'member') AS cat, COUNT(*) AS total FROM members WHERE deleted_at IS NULL GROUP BY cat"
            ),
            'giving' => Auth::can('finance') ? Database::all(
                "SELECT category, ROUND(SUM(amount),2) AS total, COUNT(*) AS txns FROM giving_transactions WHERE $gtWhere GROUP BY category ORDER BY total DESC",
                $gtP
            ) : [],
            'funnel' => Database::all(
                "SELECT 'Visitors' AS stage, COUNT(*) AS total FROM visitors
                 UNION ALL SELECT 'Converted', COUNT(*) FROM visitors WHERE converted_to_member_id IS NOT NULL
                 UNION ALL SELECT 'Enrolled', COUNT(*) FROM learner_profiles
                 UNION ALL SELECT 'Certified', COUNT(*) FROM academy_certificates WHERE status='issued'"
            ),
        ];
    }

    /** Town-scoped executive dashboard - everything captured for one town. */
    private function townDashboard(string $town): void
    {
        $like = '%' . $town . '%';
        $members = Database::all(
            "SELECT id, member_no, name, status, gen12_group_id, region, town FROM members
             WHERE deleted_at IS NULL AND (town LIKE ? OR region LIKE ?) ORDER BY name LIMIT 500",
            [$like, $like]
        );
        $ids = array_map('intval', array_column($members, 'id'));
        $in = $ids ? implode(',', $ids) : '0';

        $stats = [
            'members'  => count($members),
            'active'   => count(array_filter($members, fn($m) => $m['status'] === 'active')),
            'inactive' => count(array_filter($members, fn($m) => $m['status'] === 'inactive')),
            'learners' => (int) Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE member_id IN ($in)"),
            'avg_prog' => (float) (Database::scalar("SELECT COALESCE(AVG(progress_pct),0) FROM learner_profiles WHERE member_id IN ($in)") ?? 0),
            'giving'   => Auth::can('finance') ? (float) (Database::scalar(
                "SELECT COALESCE(SUM(amount),0) FROM finance_income i JOIN members m ON m.id=i.member_id
                 WHERE i.status='approved' AND (m.town LIKE ? OR m.region LIKE ?)", [$like, $like]) ?? 0) : 0.0,
            'groups'   => (int) Database::scalar(
                "SELECT COUNT(DISTINCT gen12_group_id) FROM members WHERE gen12_group_id IS NOT NULL AND deleted_at IS NULL AND (town LIKE ? OR region LIKE ?)",
                [$like, $like]),
        ];

        $charts = [
            'members_by_status' => [
                ['label' => 'Active',   'total' => $stats['active']],
                ['label' => 'Inactive', 'total' => $stats['inactive']],
                ['label' => 'Other',    'total' => max(0, $stats['members'] - $stats['active'] - $stats['inactive'])],
            ],
            'learners_by_level' => Database::all(
                "SELECT CONCAT('Level ', academy_level) AS label, COUNT(*) AS total FROM learner_profiles WHERE member_id IN ($in) GROUP BY academy_level ORDER BY academy_level"
            ),
            'giving_monthly' => Auth::can('finance') ? Database::all(
                "SELECT DATE_FORMAT(i.income_date,'%Y-%m') AS label, SUM(i.amount) AS total
                 FROM finance_income i JOIN members m ON m.id=i.member_id
                 WHERE i.status='approved' AND (m.town LIKE ? OR m.region LIKE ?)
                 GROUP BY label ORDER BY label DESC LIMIT 12", [$like, $like]
            ) : [],
            'towns_in_region' => Database::all(
                "SELECT COALESCE(NULLIF(town,''),'(no town)') AS label, COUNT(*) AS total FROM members
                 WHERE deleted_at IS NULL AND region LIKE ? GROUP BY label ORDER BY total DESC LIMIT 10", [$like]
            ),
        ];

        (new View())->render('dashboard/town', [
            'title' => 'Town Dashboard - ' . $town,
            'town' => $town, 'stats' => $stats, 'finCharts' => $charts,
            'towns' => array_column(Database::all(
                "SELECT DISTINCT town FROM members WHERE deleted_at IS NULL AND town IS NOT NULL AND town<>'' ORDER BY town"
            ), 'town'),
            'members' => $members,
        ], 'app');
    }

    // ------------------------------------------------------------------
    // Member self dashboard
    // ------------------------------------------------------------------
    private function memberDashboard(): void
    {
        $user = Auth::user();
        $memberId = (int) (Database::scalar('SELECT id FROM members WHERE user_id = ?', [$user['id']]) ?? 0);
        $member = $memberId ? Database::one('SELECT * FROM members WHERE id = ? AND deleted_at IS NULL', [$memberId]) : null;
        $learner = $memberId ? Database::one('SELECT * FROM learner_profiles WHERE member_id = ?', [$memberId]) : null;
        $certs = $memberId ? Database::all(
            "SELECT * FROM academy_certificates WHERE member_id = ? ORDER BY created_at DESC", [$memberId]
        ) : [];

        $levels = Database::all('SELECT level_no, name FROM academy_levels ORDER BY level_no');
        $levelNames = array_column($levels, 'name', 'level_no');

        $training = ['lessons_done' => 0, 'lessons_total' => 0, 'pct' => 0];
        if ($memberId) {
            $rows = Database::all(
                "SELECT l.lesson_type, lp.status FROM academy_lessons l
                 JOIN academy_courses c ON c.id = l.course_id
                 LEFT JOIN lesson_progress lp ON lp.lesson_id = l.id AND lp.member_id = ?
                 WHERE l.is_published = 1",
                [$memberId]
            );
            $training['lessons_total'] = count($rows);
            $training['lessons_done'] = count(array_filter($rows, fn($r) => $r['status'] === 'completed'));
            $training['pct'] = $training['lessons_total'] > 0
                ? (int) round($training['lessons_done'] / $training['lessons_total'] * 100) : 0;
        }

        (new View())->render('dashboard/member', [
            'title' => 'My Dashboard',
            'member' => $member, 'learner' => $learner, 'certs' => $certs,
            'training' => $training, 'levels' => $levelNames,
        ], 'app');
    }
}
