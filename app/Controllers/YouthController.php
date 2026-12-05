<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class YouthController
{
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','youth_leader','administration_leader'], true);
    }

    public function index(): void
    {
        Auth::require('youth');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Youth Ministry restricted'],'app'); exit; }

        $stats = [
            'total' => (int) Database::scalar("SELECT COUNT(*) FROM youth_profiles WHERE status='active'"),
            'inactive' => (int) Database::scalar("SELECT COUNT(*) FROM youth_profiles WHERE status='inactive'"),
            'attendance_week' => (int) Database::scalar("SELECT COUNT(*) FROM youth_attendance WHERE session_date>=DATE_SUB(CURDATE(),INTERVAL 7 DAY) AND present=1"),
            'events_upcoming' => (int) Database::scalar("SELECT COUNT(*) FROM youth_events WHERE event_date>=CURDATE() AND status='planned'"),
            'teams' => (int) Database::scalar("SELECT COUNT(*) FROM youth_teams WHERE is_active=1"),
            'volunteers' => (int) Database::scalar("SELECT COUNT(*) FROM youth_volunteers WHERE status='active'"),
            'needs_followup' => (int) Database::scalar("SELECT COUNT(*) FROM follow_ups f JOIN members m ON m.id=f.member_id JOIN youth_profiles y ON y.member_id=m.id WHERE f.status IN ('pending','scheduled') AND f.due_date<=CURDATE()"),
            'programmes' => (int) Database::scalar("SELECT COUNT(*) FROM youth_programmes WHERE status='active'"),
        ];

        $charts = [
            'attendance' => Database::all("SELECT session_date AS label, COUNT(*) AS present FROM youth_attendance WHERE present=1 AND session_date>=DATE_SUB(CURDATE(),INTERVAL 12 WEEK) GROUP BY session_date ORDER BY session_date"),
            'by_group' => Database::all("SELECT COALESCE(y.age_group,'Ungrouped') AS grp, COUNT(*) AS youth FROM youth_profiles y WHERE y.status='active' GROUP BY y.age_group ORDER BY youth DESC"),
        ];

        (new View())->render('youth/index', [
            'title'=>'Youth Ministry','stats'=>$stats,'charts'=>$charts,
            'youth'=>Database::all('SELECT y.*, m.member_no, m.name AS member_name, m.phone, t.name AS team_name, u.name AS leader_name FROM youth_profiles y JOIN members m ON m.id=y.member_id LEFT JOIN youth_teams t ON t.id=y.team_id LEFT JOIN users u ON u.id=y.youth_leader_id WHERE y.status="active" ORDER BY m.name LIMIT 300'),
            'teams'=>Database::all('SELECT t.*, COALESCE((SELECT m2.name FROM members m2 WHERE m2.user_id=t.leader_user_id AND m2.deleted_at IS NULL LIMIT 1), lm.name, u.name) AS leader, (SELECT COUNT(*) FROM youth_profiles y WHERE y.team_id=t.id AND y.status="active") AS youth_count FROM youth_teams t LEFT JOIN members lm ON lm.id=t.leader_id AND lm.deleted_at IS NULL LEFT JOIN users u ON u.id=t.leader_user_id WHERE t.is_active=1'),
            'events'=>Database::all("SELECT * FROM youth_events WHERE event_date>=DATE_SUB(CURDATE(),INTERVAL 7 DAY) ORDER BY event_date LIMIT 10"),
            'programmes'=>Database::all("SELECT * FROM youth_programmes ORDER BY start_date DESC LIMIT 10"),
            'volunteers'=>Database::all('SELECT * FROM youth_volunteers WHERE status="active" LIMIT 50'),
            'members'=>Database::all("SELECT id,member_no,name FROM members WHERE status='active' AND deleted_at IS NULL AND id NOT IN (SELECT member_id FROM youth_profiles WHERE status='active' AND deleted_at IS NULL) ORDER BY name LIMIT 300"),
            'staff'=>Database::all('SELECT id,name FROM users WHERE is_active=1 ORDER BY name'),
        ], 'app');
    }

    public function register(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);exit;}
        $mid=(int)($_POST['member_id']??0);
        if($mid){
            Database::run('INSERT INTO youth_profiles (member_id,age_group,youth_leader_id,team_id,parent_member_id,emergency_contact_name,emergency_contact_phone,consent_photo,joined_youth) VALUES (?,?,?,?,?,?,?,?,CURDATE())
                ON DUPLICATE KEY UPDATE age_group=VALUES(age_group),youth_leader_id=VALUES(youth_leader_id),team_id=VALUES(team_id),status="active"',
                [$mid,trim((string)($_POST['age_group']??''))?:null,(int)($_POST['youth_leader_id']??0)?:null,(int)($_POST['team_id']??0)?:null,
                 (int)($_POST['parent_member_id']??0)?:null,trim((string)($_POST['emergency_contact_name']??''))?:null,trim((string)($_POST['emergency_contact_phone']??''))?:null,isset($_POST['consent_photo'])?1:0]);
            // Link Academy learner profile to central member (if exists).
            if(!Database::one('SELECT id FROM learner_profiles WHERE member_id=?',[$mid])){
                Database::run('INSERT INTO learner_profiles (member_id,academy_level,current_course,progress_pct,status,enrolled_at) VALUES (?,1,"Babies in Christ",0,"enrolled",CURDATE())',[$mid]);
            }
            Audit::log('youth_registered','youth',"Youth member #{$mid} registered");flash('success','Youth registered.');
        }
        header('Location:'.url('/youth'));exit;
    }

    public function saveTeam(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);exit;}
        $name=trim((string)($_POST['name']??''));
        if($name!==''){Database::run('INSERT INTO youth_teams (name,leader_id,focus_area) VALUES (?,?,?)',[$name,(int)($_POST['leader_id']??0)?:null,trim((string)($_POST['focus_area']??''))?:null]);Audit::log('youth_team','youth',"Team '{$name}' created");flash('success','Team created.');}
        header('Location:'.url('/youth'));exit;
    }

    public function saveEvent(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);exit;}
        $title=trim((string)($_POST['title']??''));$date=trim((string)($_POST['event_date']??''));
        if($title&&$date){Database::run('INSERT INTO youth_events (title,event_date,event_time,location,type,capacity,status,created_by) VALUES (?,?,?,?,?,?,?,?)',
            [$title,$date,trim((string)($_POST['event_time']??''))?:null,trim((string)($_POST['location']??''))?:null,
             in_array($_POST['type']??'',['service','camp','outreach','bible_study','social','competition','other'],true)?$_POST['type']:'other',
             (int)($_POST['capacity']??0)?:null,'planned',Auth::user()['id']??null]);Audit::log('youth_event','youth',"Event '{$title}'");flash('success','Event scheduled.');}
        header('Location:'.url('/youth'));exit;
    }

    public function recordAttendance(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);exit;}
        $mid=(int)($_POST['member_id']??0);$date=trim((string)($_POST['session_date']??''))?:date('Y-m-d');$eid=(int)($_POST['event_id']??0)?:null;
        if($mid){Database::run('INSERT INTO youth_attendance (event_id,session_date,member_id,present,recorded_by) VALUES (?,?,?,?,?)',[$eid,$date,$mid,isset($_POST['present'])?1:0,Auth::user()['id']??null]);Audit::log('youth_attendance','youth',"Attendance member #{$mid} {$date}");flash('success','Attendance recorded.');}
        header('Location:'.url('/youth'));exit;
    }

    public function saveProgramme(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);exit;}
        $title=trim((string)($_POST['title']??''));
        if($title!==''){Database::run('INSERT INTO youth_programmes (title,description,programme_type,start_date,end_date,status,created_by) VALUES (?,?,?,?,?,?,?)',
            [$title,trim((string)($_POST['description']??''))?:null,in_array($_POST['programme_type']??'',['bible_study','leadership','evangelism','counseling','sports','creative','other'],true)?$_POST['programme_type']:'other',
             trim((string)($_POST['start_date']??''))?:null,trim((string)($_POST['end_date']??''))?:null,'active',Auth::user()['id']??null]);Audit::log('youth_programme','youth',"Programme '{$title}'");flash('success','Programme created.');}
        header('Location:'.url('/youth'));exit;
    }

    public function registerVisitor(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);exit;}
        $name=trim((string)($_POST['name']??''));
        if($name!==''){
            $no='YV-'.str_pad((string)((int)Database::scalar("SELECT MAX(CAST(SUBSTRING(visitor_no,4) AS UNSIGNED)) FROM youth_visitors WHERE visitor_no LIKE 'YV-%'")+1),4,'0',STR_PAD_LEFT);
            $type=in_array($_POST['visit_type']??'',['first_time','returning','regular'],true)?$_POST['visit_type']:'first_time';
            Database::run('INSERT INTO youth_visitors (visitor_no,name,phone,age_group,visit_date,event_id,visit_type,how_heard,notes,status,recorded_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$no,$name,trim((string)($_POST['phone']??''))?:null,trim((string)($_POST['age_group']??''))?:null,
                 trim((string)($_POST['visit_date']??''))?:date('Y-m-d'),(int)($_POST['event_id']??0)?:null,$type,
                 trim((string)($_POST['how_heard']??''))?:null,trim((string)($_POST['notes']??''))?:null,'new',Auth::user()['id']??null]);
            Audit::log('youth_visitor','youth',"Youth visitor {$no} ({$type})");flash('success',"Youth visitor {$no} registered.");
        }
        header('Location:'.url('/youth'));exit;
    }

    public function visitorStatus(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);exit;}
        $id=(int)($_POST['visitor_id']??0);
        $status=in_array($_POST['status']??'',['new','contacted','returned','connected','member','no_response','do_not_contact'],true)?$_POST['status']:'new';
        if($id){Database::run('UPDATE youth_visitors SET status=? WHERE id=?',[$status,$id]);Audit::log('youth_visitor_status','youth',"Visitor #{$id} → {$status}");flash('success','Status updated.');}
        header('Location:'.url('/youth'));exit;
    }

    public function saveFollowUp(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);exit;}
        $title=trim((string)($_POST['title']??''));
        if($title!==''){Database::run('INSERT INTO youth_followups (visitor_id,member_id,title,assigned_to,due_date,status,created_by) VALUES (?,?,?,?,?,?,?)',
            [(int)($_POST['visitor_id']??0)?:null,(int)($_POST['member_id']??0)?:null,$title,(int)($_POST['assigned_to']??0)?:null,trim((string)($_POST['due_date']??''))?:null,'open',Auth::user()['id']??null]);Audit::log('youth_followup','youth',"Follow-up '{$title}'");flash('success','Follow-up created.');}
        header('Location:'.url('/youth'));exit;
    }

    public function saveReport(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);exit;}
        $title=trim((string)($_POST['title']??''));
        $myTeam=(int)(Database::scalar("SELECT t.id FROM youth_teams t LEFT JOIN members lm ON lm.id=t.leader_id WHERE t.leader_user_id=? OR lm.user_id=? LIMIT 1",[Auth::user()['id']??0,Auth::user()['id']??0]) ?: 0);
        if($title!==''){Database::run('INSERT INTO youth_reports (title,report_date,summary,metrics,submitted_by,team_id) VALUES (?,?,?,?,?,?)',
            [$title,trim((string)($_POST['report_date']??''))?:date('Y-m-d'),trim((string)($_POST['summary']??''))?:null,trim((string)($_POST['metrics']??''))?:null,Auth::user()['id']??null,$myTeam ?: null]);Audit::log('youth_report','youth',"Report '{$title}' filed");flash('success','Report filed.');}
        header('Location:'.url('/youth'));exit;
    }

    public function reports(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);(new View())->render('errors/403',['title'=>'Restricted'],'app');exit;}
        $stats=[
            'youth'=>(int)Database::scalar("SELECT COUNT(*) FROM youth_profiles WHERE status='active'"),
            'visitors_total'=>(int)Database::scalar('SELECT COUNT(*) FROM youth_visitors'),
            'first_time'=>(int)Database::scalar("SELECT COUNT(*) FROM youth_visitors WHERE visit_type='first_time'"),
            'returning'=>(int)Database::scalar("SELECT COUNT(*) FROM youth_visitors WHERE visit_type='returning'"),
            'connected'=>(int)Database::scalar("SELECT COUNT(*) FROM youth_visitors WHERE status IN ('connected','member')"),
            'followups_open'=>(int)Database::scalar("SELECT COUNT(*) FROM youth_followups WHERE status='open'"),
            'followups_overdue'=>(int)Database::scalar("SELECT COUNT(*) FROM youth_followups WHERE status='open' AND due_date<CURDATE()"),
            'attendance_month'=>(int)Database::scalar("SELECT COUNT(*) FROM youth_attendance WHERE present=1 AND MONTH(session_date)=MONTH(CURDATE())"),
        ];
        (new View())->render('youth/reports',['title'=>'Youth Reports','stats'=>$stats,
            'by_team'=>Database::all('SELECT t.name AS team, COUNT(y.id) AS youth FROM youth_teams t LEFT JOIN youth_profiles y ON y.team_id=t.id AND y.status="active" GROUP BY t.id,t.name'),
            'by_status'=>Database::all('SELECT status, COUNT(*) AS total FROM youth_visitors GROUP BY status'),
            'visitors'=>Database::all('SELECT v.*, e.title AS event_title FROM youth_visitors v LEFT JOIN youth_events e ON e.id=v.event_id ORDER BY v.visit_date DESC LIMIT 100'),
            'followups'=>Database::all('SELECT f.*, v.name AS visitor_name, u.name AS assignee FROM youth_followups f LEFT JOIN youth_visitors v ON v.id=f.visitor_id LEFT JOIN users u ON u.id=f.assigned_to ORDER BY f.due_date LIMIT 50'),
            'monthly'=>Database::all("SELECT DATE_FORMAT(session_date,'%Y-%m') AS month, COUNT(*) AS attendance FROM youth_attendance WHERE present=1 GROUP BY YEAR(session_date),MONTH(session_date) ORDER BY month DESC LIMIT 12"),
            'reports'=>Database::all("SELECT r.*, u.name AS by_name, t.name AS team_name FROM youth_reports r LEFT JOIN users u ON u.id=r.submitted_by LEFT JOIN youth_teams t ON t.id=r.team_id ORDER BY r.report_date DESC LIMIT 50"),
            'myTeamId'=>(int)(Database::scalar("SELECT t.id FROM youth_teams t LEFT JOIN members lm ON lm.id=t.leader_id WHERE t.leader_user_id=? OR lm.user_id=? LIMIT 1",[Auth::user()['id']??0,Auth::user()['id']??0]) ?: 0),
            'staff'=>Database::all('SELECT id,name FROM users WHERE is_active=1 ORDER BY name'),
        ],'app');
    }

    public function saveVolunteer(): void
    {
        Auth::require('youth'); if(!self::allowed()){http_response_code(403);exit;}
        $name=trim((string)($_POST['name']??''));
        if($name!==''){Database::run('INSERT INTO youth_volunteers (member_id,user_id,name,role) VALUES (?,?,?,?)',[(int)($_POST['member_id']??0)?:null,(int)($_POST['user_id']??0)?:null,$name,trim((string)($_POST['role']??''))?:null]);Audit::log('youth_volunteer','youth',"Volunteer '{$name}'");flash('success','Volunteer added.');}
        header('Location:'.url('/youth'));exit;
    }
}
