<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class AttendanceController
{
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','discipleship_training','gen12_head_leader','gen12_group_leader','care_leader','administration_leader','sunday_school_leader','youth_leader'], true);
    }

    public function index(): void
    {
        Auth::require('attendance');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Attendance restricted'],'app'); exit; }

        $stats = [
            'today' => (int) Database::scalar("SELECT COUNT(*) FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE s.session_date=CURDATE() AND ar.status='present'"),
            'week' => (int) Database::scalar("SELECT COUNT(*) FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE s.session_date>=DATE_SUB(CURDATE(),INTERVAL 7 DAY) AND ar.status='present'"),
            'month' => (int) Database::scalar("SELECT COUNT(*) FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE MONTH(s.session_date)=MONTH(CURDATE()) AND ar.status='present'"),
            'guests' => (int) Database::scalar("SELECT COUNT(*) FROM attendance_records WHERE status='guest'"),
            'sessions' => (int) Database::scalar('SELECT COUNT(*) FROM attendance_sessions'),
            'declining' => (int) Database::scalar("SELECT COUNT(*) FROM (SELECT ar.member_id, COUNT(*) recent FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE ar.status='present' AND s.session_date>=DATE_SUB(CURDATE(),INTERVAL 4 WEEK) GROUP BY ar.member_id HAVING recent<2) x"),
        ];

        $charts = [
            'trend' => Database::all("SELECT s.session_date AS label, COUNT(*) AS present FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE ar.status='present' AND s.session_date>=DATE_SUB(CURDATE(),INTERVAL 12 WEEK) GROUP BY s.session_date ORDER BY s.session_date"),
            'by_category' => Database::all("SELECT s.category, COUNT(*) AS total FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE ar.status='present' GROUP BY s.category ORDER BY total DESC"),
            'by_group' => Database::all("SELECT COALESCE(g.name,'General') AS grp, COUNT(*) AS present FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id LEFT JOIN gen12_groups g ON g.id=s.group_id WHERE ar.status='present' GROUP BY s.group_id, g.name ORDER BY present DESC LIMIT 10"),
        ];

        (new View())->render('attendance/index', [
            'title'=>'Church Attendance','stats'=>$stats,'charts'=>$charts,
            'sessions'=>Database::all('SELECT s.*, g.name AS group_name, (SELECT COUNT(*) FROM attendance_records ar WHERE ar.session_id=s.id AND ar.status="present") AS present_count, (SELECT COUNT(*) FROM attendance_records ar WHERE ar.session_id=s.id) AS total_count FROM attendance_sessions s LEFT JOIN gen12_groups g ON g.id=s.group_id ORDER BY s.session_date DESC LIMIT 50'),
            'members'=>Database::all("SELECT m.id,m.member_no,m.name,m.gen12_group_id FROM members m WHERE m.status='active' AND m.deleted_at IS NULL ORDER BY m.name LIMIT 1000"),
            'groups'=>Database::all('SELECT id,name FROM gen12_groups ORDER BY name'),
            'categories'=>['sunday_service'=>'Sunday Service','tuesday_prayer'=>'Tuesday Prayer','gen12'=>'GEN12 Group','academy'=>'Academy','leadership_meeting'=>'Leadership Meeting','sunday_school'=>'Sunday School','youth'=>'Youth Ministry','outreach'=>'Outreach','special_event'=>'Special Event'],
        ], 'app');
    }

    /** Bulk-mark attendance for a session. */
    public function saveSession(): void
    {
        Auth::require('attendance'); if(!self::allowed()){http_response_code(403);exit;}
        $cat=in_array($_POST['category']??'',['sunday_service','tuesday_prayer','gen12','academy','leadership_meeting','sunday_school','youth','outreach','special_event'],true)?$_POST['category']:'sunday_service';
        $date=trim((string)($_POST['session_date']??''))?:date('Y-m-d');
        $groupId=(int)($_POST['group_id']??0)?:null;
        $title=trim((string)($_POST['title']??''))?:null;

        $sess=Database::one('SELECT id FROM attendance_sessions WHERE category=? AND session_date=? AND group_id<=>?',[$cat,$date,$groupId]);
        if(!$sess){
            Database::run('INSERT INTO attendance_sessions (category,session_date,title,group_id,status,recorded_by) VALUES (?,?,?,?,?,?)',
                [$cat,$date,$title,$groupId,'held',Auth::user()['id']??null]);
            $sid=(int)Database::pdo()->lastInsertId();
        } else $sid=(int)$sess['id'];

        // Mark each submitted member; members NOT submitted stay 'not recorded' (no row).
        foreach ((array)($_POST['members']??[]) as $mid=>$status){
            $mid=(int)$mid;$status=in_array($status,['present','absent','excused','late','guest'],true)?$status:'present';
            $guest=$status==='guest'?trim((string)($_POST['guest_name'][$mid]??''))?:'Guest':null;
            Database::run('INSERT INTO attendance_records (session_id,member_id,status,guest_name,recorded_by) VALUES (?,?,?,?,?)
                ON DUPLICATE KEY UPDATE status=VALUES(status),guest_name=VALUES(guest_name)',
                [$sid,$mid,$status,$guest,Auth::user()['id']??null]);
        }
        Audit::log('attendance_session','attendance',"Session {$cat} {$date} - ".count((array)($_POST['members']??[]))." records");
        flash('success','Attendance saved.');
        header('Location:'.url('/attendance'));exit;
    }

    /** Correction with audit trail. */
    public function correct(): void
    {
        Auth::require('attendance'); if(!self::allowed()){http_response_code(403);exit;}
        $rid=(int)($_POST['record_id']??0);
        $new=in_array($_POST['status']??'',['present','absent','excused','late','guest'],true)?$_POST['status']:'present';
        $rec=Database::one('SELECT * FROM attendance_records WHERE id=?',[$rid]);
        if($rec){
            Database::run('INSERT INTO attendance_corrections (record_id,session_id,member_id,old_status,new_status,reason,corrected_by) VALUES (?,?,?,?,?,?,?)',
                [$rid,$rec['session_id'],$rec['member_id'],$rec['status'],$new,trim((string)($_POST['reason']??''))?:null,Auth::user()['id']??null]);
            Database::run('UPDATE attendance_records SET status=?,notes=? WHERE id=?',[$new,trim((string)($_POST['notes']??''))?:null,$rid]);
            Audit::log('attendance_correction','attendance',"Record #{$rid} {$rec['status']}→{$new}");flash('success','Correction saved.');
        }
        header('Location:'.url('/attendance'));exit;
    }

    /** CSV export. */
    public function export(): void
    {
        Auth::require('attendance'); if(!self::allowed()){http_response_code(403);exit;}
        header('Content-Type: text/csv');header('Content-Disposition: attachment; filename="attendance-'.date('Ymd').'.csv"');
        $out=fopen('php://output','w');fputcsv($out,['Date','Category','Session','Member ID','Name','Status','Notes']);
        foreach(Database::all("SELECT s.session_date,s.category,s.title,m.member_no,m.name,ar.status,ar.notes FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id JOIN members m ON m.id=ar.member_id ORDER BY s.session_date DESC LIMIT 5000") as $r)
            fputcsv($out,[$r['session_date'],$r['category'],$r['title'],$r['member_no'],$r['name'],$r['status'],$r['notes']]);
        fclose($out);exit;
    }
}
