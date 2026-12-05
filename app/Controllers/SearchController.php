<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View;

final class SearchController
{
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','discipleship_training','gen12_head_leader','gen12_group_leader','care_leader','administration_leader','hospitality_leader','outreach_leader','sunday_school_leader','youth_leader','finance_team','pastoral_team','academy_instructor'], true);
    }
    private static function canExportSensitive(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','finance_team','pastoral_team'], true);
    }

    public function global(): void
    {
        Auth::require('reports');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Search restricted'],'app'); exit; }
        $q = trim((string)($_GET['q'] ?? ''));
        $type = in_array($_GET['type'] ?? '', ['all','members','visitors','groups','learners','events','documents'], true) ? $_GET['type'] : 'all';
        $groupId = (int)($_GET['group'] ?? 0);
        $results = [];
        if ($q !== '' && strlen($q) >= 2) {
            $like = "%{$q}%";
            // Members - scoped.
            if ($type==='all' || $type==='members') {
            $memberScope = "status='active' AND deleted_at IS NULL";
            if ($groupId) $memberScope .= " AND gen12_group_id=" . $groupId;
            if (in_array(Auth::user()['role'] ?? '', ['gen12_group_leader'], true)) {
                $gid = (int)(Auth::user()['leader_group_id'] ?? 0);
                $memberScope .= " AND gen12_group_id=" . ($gid ?: 0);
            }
            $results['Members'] = Database::all("SELECT id, member_no AS code, name AS title, CONCAT('Member - ',status) AS sub, '/members/'||id AS url FROM members WHERE {$memberScope} AND (name LIKE ? OR member_no LIKE ? OR phone LIKE ? OR email LIKE ?) LIMIT 10", [$like,$like,$like,$like]);
            }
            // Visitors.
            if ($type==='all' || $type==='visitors')
            $results['Visitors'] = Database::all("SELECT id, CONCAT('V-',id) AS code, name AS title, CONCAT('Visitor - ',status) AS sub, '/visitors/'||id AS url FROM visitors WHERE name LIKE ? OR phone LIKE ? OR whatsapp_number LIKE ? LIMIT 10", [$like,$like,$like]);
            // GEN12 groups.
            if (($type==='all'||$type==='groups') && Auth::can('gen12')) $results['GEN12 Groups'] = Database::all("SELECT id, group_code AS code, name AS title, 'Group' AS sub, '/gen12-groups/'||id AS url FROM gen12_groups WHERE name LIKE ? OR group_code LIKE ? LIMIT 5", [$like,$like]);
            // Academy learners.
            if (($type==='all'||$type==='learners') && Auth::can('academy')) $results['Academy Learners'] = Database::all("SELECT lp.member_id AS id, lp.learner_no AS code, m.name AS title, CONCAT('Level ',lp.academy_level,' - ',lp.progress_pct,'%') AS sub, '/academy/learner/'||lp.member_id AS url FROM learner_profiles lp JOIN members m ON m.id=lp.member_id WHERE m.deleted_at IS NULL AND (m.name LIKE ? OR lp.learner_no LIKE ?) LIMIT 10", [$like,$like]);
            // Courses.
            if (Auth::can('academy')) $results['Courses'] = Database::all("SELECT id, '' AS code, title, CONCAT('Course - Level ',level_id) AS sub, '/academy' AS url FROM academy_courses WHERE title LIKE ? LIMIT 5", [$like]);
            // Events.
            if (($type==='all'||$type==='events') && Auth::can('calendar')) $results['Events'] = Database::all("SELECT id, '', title, CONCAT('Event - ',event_date) AS sub, '/calendar' AS url FROM church_events WHERE title LIKE ? OR venue LIKE ? LIMIT 5", [$like,$like]);
            // Documents.
            if (($type==='all'||$type==='documents') && Auth::can('documents')) $results['Documents'] = Database::all("SELECT id, '', title, CONCAT('Doc - ',category) AS sub, '/documents' AS url FROM documents WHERE status='active' AND (title LIKE ? OR original_name LIKE ?) LIMIT 8", [$like,$like]);
            // Attendance sessions.
            if (Auth::can('attendance')) $results['Attendance'] = Database::all("SELECT id, '', title, CONCAT('Session - ',session_date) AS sub, '/attendance' AS url FROM attendance_sessions WHERE title LIKE ? LIMIT 5", [$like]);
            // Tasks.
            if (Auth::can('leadership')) $results['Tasks'] = Database::all("SELECT id, '', title, CONCAT('Task - ',status) AS sub, '/leadership' AS url FROM leadership_actions WHERE title LIKE ? LIMIT 5", [$like]);
            // Departments (users by role name match is not useful - list departments containing query? skip)
        }
        // Flatten + count.
        $flat = [];
        foreach ($results as $section => $rows) foreach ($rows as $r) { $flat[] = ['section'=>$section] + $r; }
        (new View())->render('search/index', [
            'title'=>'Search','q'=>$q,'results'=>$results,'flat'=>$flat,'total'=>count($flat),
            'type'=>$type,'groupId'=>$groupId,
            'groups'=>Auth::can('gen12') ? Database::all('SELECT id,name FROM gen12_groups ORDER BY name') : [],
        ], 'app');
    }

    /** Report builder - filters + preview + CSV export. */
    public function builder(): void
    {
        Auth::require('reports');
        if (!self::allowed()) { http_response_code(403); exit; }
        $f = [
            'from' => preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($_GET['from']??'')) ? $_GET['from'] : date('Y-m-01'),
            'to'   => preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($_GET['to']??'')) ? $_GET['to'] : date('Y-m-d'),
            'group'=> (int)($_GET['group'] ?? 0),
            'level'=> (int)($_GET['level'] ?? 0),
            'status'=> in_array($_GET['status']??'',['active','inactive','completed'],true) ? $_GET['status'] : '',
        ];
        // Members report.
        $where = "m.status='active'"; $p = [$f['from'],$f['to']];
        if ($f['group']) { $where .= " AND m.gen12_group_id=?"; $p[]=$f['group']; }
        if ($f['level']) { $where .= " AND lp.academy_level=?"; $p[]=$f['level']; }
        if ($f['status']==='completed') $where .= " AND lp.status='completed'";
        $rows = Database::all("SELECT m.member_no,m.name,g.name AS group_name,lp.learner_no,lp.academy_level,lp.progress_pct,lp.status AS learn_status,m.joined_at FROM members m LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id LEFT JOIN learner_profiles lp ON lp.member_id=m.id WHERE {$where} AND m.joined_at BETWEEN ? AND ? ORDER BY m.name LIMIT 500", array_merge([$f['from'],$f['to']], array_slice($p,2)));

        // Reorder params properly: build fresh.
        $p2=[$f['from'],$f['to']]; $w2="m.joined_at BETWEEN ? AND ?";
        if($f['group']){$w2.=" AND m.gen12_group_id=?";$p2[]=$f['group'];}
        if($f['level']){$w2.=" AND lp.academy_level=?";$p2[]=$f['level'];}
        if($f['status']==='completed')$w2.=" AND lp.status='completed'";
        $rows = Database::all("SELECT m.member_no,m.name,g.name AS group_name,lp.learner_no,lp.academy_level,lp.progress_pct,lp.status AS learn_status,m.joined_at FROM members m LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id LEFT JOIN learner_profiles lp ON lp.member_id=m.id WHERE m.status='active' AND m.deleted_at IS NULL AND {$w2} ORDER BY m.name LIMIT 500",$p2);

        $groups = Database::all('SELECT id,name FROM gen12_groups ORDER BY name');
        $levels = Database::all('SELECT DISTINCT academy_level FROM learner_profiles ORDER BY academy_level');

        if (($_GET['export'] ?? '') === 'csv') {
            if (!self::canExportSensitive() && in_array('finance',$_GET['section']??[])) { http_response_code(403); exit; }
            header('Content-Type: text/csv'); header('Content-Disposition: attachment; filename="slpm-report-'.date('Ymd').'.csv"');
            $out=fopen('php://output','w');
            fputcsv($out,['Member No','Name','Group','Learner No','Level','Progress %','Status','Joined']);
            foreach($rows as $r) fputcsv($out,[$r['member_no'],$r['name'],$r['group_name'],$r['learner_no'],$r['academy_level'],$r['progress_pct'],$r['learn_status'],$r['joined_at']]);
            fclose($out); exit;
        }

        (new View())->render('reports/builder', [
            'title'=>'Report Builder','f'=>$f,'rows'=>$rows,'groups'=>$groups,'levels'=>$levels,
            'summary'=>['total'=>count($rows),'avg_progress'=>round(array_sum(array_column($rows,'progress_pct'))/max(1,count($rows)),1)],
        ], 'app');
    }
}
