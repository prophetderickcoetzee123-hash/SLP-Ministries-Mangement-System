<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\Audit;

final class Gen12Controller
{
    /** Group IDs this leader may access ([] = all for privileged roles). */
    private function allowedGroupIds(): ?array
    {
        $role = Auth::user()['role'] ?? '';
        if ($role === 'gen12_group_leader') {
            $gid = (int) (Database::scalar('SELECT leader_group_id FROM users WHERE id=?', [Auth::user()['id']]) ?? 0);
            return $gid ? [$gid] : [-1];
        }
        return null; // unrestricted
    }

    private function groupOr404(int $id): array
    {
        $allowed = $this->allowedGroupIds();
        $g = Database::one('SELECT * FROM gen12_groups WHERE id=?', [$id]);
        if (!$g || ($allowed !== null && !in_array($id, $allowed, true))) {
            http_response_code(403); (new View())->render('errors/403', ['title'=>'Access denied'],'app'); exit;
        }
        return $g;
    }

    public function index(): void
    {
        Auth::require('gen12');
        $allowed = $this->allowedGroupIds();
        $where = $allowed !== null ? 'g.id IN (' . implode(',', array_map('intval',$allowed)) . ')' : '1=1';
        if ($allowed !== null && $allowed === [-1]) $where = '1=0';

        $groups = Database::all(
            "SELECT g.*, u.name AS leader_name, u2.name AS assistant_name,
                    (SELECT COUNT(*) FROM members m WHERE m.gen12_group_id=g.id AND m.status='active' AND m.deleted_at IS NULL) AS member_count,
                    (SELECT COALESCE(SUM(present_count),0) FROM attendance a WHERE a.group_id=g.id AND a.meeting_date=(SELECT MAX(meeting_date) FROM attendance WHERE group_id=g.id)) AS latest_present
             FROM gen12_groups g
             LEFT JOIN users u ON u.id=g.leader_id
             LEFT JOIN users u2 ON u2.id=g.assistant_leader_id
             WHERE {$where} ORDER BY g.name");

        $charts = [
            'groups' => Database::all("SELECT g.name, COUNT(m.id) AS members FROM gen12_groups g LEFT JOIN members m ON m.gen12_group_id=g.id AND m.status='active' AND m.deleted_at IS NULL WHERE g.status='active' GROUP BY g.id,g.name"),
            'attendance' => Database::all("SELECT a.meeting_date AS label, SUM(a.present_count) AS present FROM attendance a JOIN gen12_groups g ON g.id=a.group_id WHERE a.meeting_date >= DATE_SUB(CURDATE(), INTERVAL 12 WEEK) GROUP BY a.meeting_date ORDER BY a.meeting_date"),
            'academy' => Database::all("SELECT g.name, ROUND(AVG(lp.progress_pct)) AS avg_progress FROM gen12_groups g JOIN members m ON m.gen12_group_id=g.id JOIN learner_profiles lp ON lp.member_id=m.id WHERE g.status='active' AND m.deleted_at IS NULL GROUP BY g.id,g.name"),
        ];

        (new View())->render('gen12/index', [
            'title'=>'GEN12 Groups','groups'=>$groups,'charts'=>$charts,
            'isHead' => in_array(Auth::user()['role'],['apostolic_overseer','main_leadership','gen12_head_leader'],true),
            'staff' => Database::all('SELECT id,name FROM users WHERE is_active=1 ORDER BY name'),
        ], 'app');
    }

    public function create(): void
    {
        Auth::require('gen12');
        (new View())->render('gen12/form', ['title'=>'New GEN12 Group','group'=>null,'staff'=>Database::all('SELECT id,name FROM users WHERE is_active=1 ORDER BY name')], 'app');
    }

    public function store(): void
    {
        Auth::require('gen12');
        $this->saveGroup(null);
    }

    public function show(int $id): void
    {
        Auth::require('gen12');
        $g = $this->groupOr404($id);
        (new View())->render('gen12/show', [
            'title'=>$g['name'],'g'=>$g,
            'members'=>Database::all("SELECT m.*, lp.progress_pct AS academy_progress, lp.academy_level FROM members m LEFT JOIN learner_profiles lp ON lp.member_id=m.id WHERE m.gen12_group_id=? AND m.status='active' AND m.deleted_at IS NULL ORDER BY m.name",[$id]),
            'nonMembers'=>Database::all("SELECT id,member_no,name FROM members WHERE gen12_group_id IS NULL AND status='active' AND deleted_at IS NULL ORDER BY name LIMIT 200"),
            'attendance'=>Database::all('SELECT * FROM attendance WHERE group_id=? ORDER BY meeting_date DESC LIMIT 15',[$id]),
            'reports'=>Database::all('SELECT r.*,u.name AS by_name FROM gen12_reports r LEFT JOIN users u ON u.id=r.submitted_by WHERE r.group_id=? ORDER BY report_date DESC LIMIT 10',[$id]),
            'materials'=>Database::all('SELECT gm.*,u.name AS by_name FROM gen12_materials gm LEFT JOIN users u ON u.id=gm.uploaded_by WHERE gm.group_id=? ORDER BY gm.created_at DESC',[$id]),
            'feedback'=>Database::all('SELECT gf.*,m.name AS member_name FROM gen12_feedback gf LEFT JOIN members m ON m.id=gf.member_id WHERE gf.group_id=? ORDER BY gf.created_at DESC LIMIT 15',[$id]),
            'activities'=>Database::all('SELECT * FROM gen12_activities WHERE group_id=? ORDER BY activity_date DESC LIMIT 15',[$id]),
            'support'=>Database::all('SELECT s.*,m.name AS member_name FROM gen12_support_requests s LEFT JOIN members m ON m.id=s.member_id WHERE s.group_id=? ORDER BY s.created_at DESC LIMIT 10',[$id]),
            'canPastoral'=>Auth::can('pastoral'),
            // Leader dashboard KPIs + charts (spec layout).
            'kpis'=>[
                'members'=>count(Database::all("SELECT id FROM members WHERE gen12_group_id=? AND status='active' AND deleted_at IS NULL",[$id])),
                'present_week'=>(int)Database::scalar("SELECT COALESCE(SUM(present_count),0) FROM attendance WHERE group_id=? AND meeting_date>=DATE_SUB(CURDATE(),INTERVAL 7 DAY)",[$id]),
                'new_visitors'=>(int)Database::scalar("SELECT COUNT(*) FROM visitors v JOIN members m ON m.id=v.converted_to_member_id AND m.deleted_at IS NULL WHERE m.gen12_group_id=? AND v.visit_date>=DATE_SUB(CURDATE(),INTERVAL 30 DAY)",[$id]),
                'next_meeting'=>Database::scalar("SELECT meeting_date FROM attendance WHERE group_id=? ORDER BY meeting_date DESC LIMIT 1",[$id]),
            ],
            'weekAttendance'=>Database::all("SELECT meeting_date, present_count FROM attendance WHERE group_id=? ORDER BY meeting_date DESC LIMIT 8",[$id]),
            'followUps'=>Database::all("SELECT m.name,m.phone,fu.type,fu.status,fu.due_date FROM follow_ups fu JOIN members m ON m.id=fu.member_id AND m.deleted_at IS NULL WHERE m.gen12_group_id=? ORDER BY fu.due_date LIMIT 10",[$id]),
        ], 'app');
    }

    public function edit(int $id): void
    {
        Auth::require('gen12');
        $g=$this->groupOr404($id);
        (new View())->render('gen12/form',['title'=>'Edit '.$g['name'],'group'=>$g,'staff'=>Database::all('SELECT id,name FROM users WHERE is_active=1 ORDER BY name')],'app');
    }

    public function update(int $id): void { Auth::require('gen12'); $this->groupOr404($id); $this->saveGroup($id); }

    private function saveGroup(?int $id): never
    {
        $name=trim((string)($_POST['name']??''));
        if($name===''){$_SESSION['_gen12_error']='Group name required.';header('Location:'.url($id?"/gen12-groups/$id/edit":'/gen12-groups/create'));exit;}
        $fields=[trim((string)($_POST['meeting_day']??''))?:null, trim((string)($_POST['meeting_time']??''))?:null,
                 trim((string)($_POST['venue']??''))?:null,(int)($_POST['leader_id']??0)?:null,(int)($_POST['assistant_leader_id']??0)?:null,
                 in_array($_POST['status']??'',['active','inactive','planting'],true)?$_POST['status']:'active',
                 trim((string)($_POST['vision']??''))?:'GEN 12 - Raising a Generation, Shaping Destinies!'];
        if($id){
            Database::run('UPDATE gen12_groups SET name=?,meeting_day=?,meeting_time=?,venue=?,leader_id=?,assistant_leader_id=?,status=?,vision=? WHERE id=?',
                array_merge([$name],$fields,[$id]));
            Audit::log('gen12_group_updated','gen12',"Group #{$id} updated");
        }else{
            $code='GEN12-'.strtoupper(substr(md5($name.microtime()),0,4));
            Database::run('INSERT INTO gen12_groups (group_code,name,meeting_day,meeting_time,venue,leader_id,assistant_leader_id,status,vision) VALUES (?,?,?,?,?,?,?,?,?)',
                array_merge([$code,$name],$fields));
            Audit::log('gen12_group_created','gen12',"Group {$name} created");
        }
        flash('success','Group saved.');
        header('Location:'.url('/gen12-groups'));exit;
    }

    // ---- Member assignment / transfer (preserves Member ID + history) ----
    public function assignMember(int $groupId): never
    {
        Auth::require('gen12'); $this->groupOr404($groupId);
        $memberId=(int)($_POST['member_id']??0);
        Database::run('UPDATE members SET gen12_group_id=? WHERE id=?',[$groupId,$memberId]);
        Database::run('INSERT INTO member_activities (member_id,action,description,user_id) VALUES (?,?,?,?)',
            [$memberId,'gen12_assigned',"Assigned to GEN12 group #{$groupId}",Auth::user()['id']??null]);
        Audit::log('gen12_member_assigned','gen12',"Member #{$memberId} → group #{$groupId}");
        flash('success','Member assigned.');header('Location:'.url("/gen12-groups/$groupId"));exit;
    }
    public function removeMember(int $groupId): never
    {
        Auth::require('gen12'); $this->groupOr404($groupId);
        $memberId=(int)($_POST['member_id']??0);
        Database::run('UPDATE members SET gen12_group_id=NULL WHERE id=? AND gen12_group_id=?',[$memberId,$groupId]);
        Database::run('INSERT INTO member_activities (member_id,action,description,user_id) VALUES (?,?,?,?)',
            [$memberId,'gen12_removed',"Removed from GEN12 group #{$groupId}",Auth::user()['id']??null]);
        flash('success','Member removed from group.');header('Location:'.url("/gen12-groups/$groupId"));exit;
    }

    public function recordAttendance(int $groupId): never
    {
        Auth::require('gen12'); $this->groupOr404($groupId);
        $date=trim((string)($_POST['meeting_date']??''))?:date('Y-m-d');
        Database::run('INSERT INTO attendance (group_id,meeting_date,present_count,absent_count,notes,recorded_by) VALUES (?,?,?,?,?,?)
                       ON DUPLICATE KEY UPDATE present_count=VALUES(present_count),absent_count=VALUES(absent_count),notes=VALUES(notes)',
            [$groupId,$date,(int)($_POST['present_count']??0),(int)($_POST['absent_count']??0),trim((string)($_POST['notes']??''))?:null,Auth::user()['id']??null]);
        Database::run('INSERT INTO gen12_activities (group_id,activity_date,type,description,participants,recorded_by) VALUES (?,?,?,?,?,?)',
            [$groupId,$date,'meeting','Attendance recorded', (int)($_POST['present_count']??0), Auth::user()['id']??null]);
        Audit::log('gen12_attendance','gen12',"Attendance group #{$groupId} on {$date}");
        flash('success','Attendance saved.');header('Location:'.url("/gen12-groups/$groupId"));exit;
    }

    public function submitReport(int $groupId): never
    {
        Auth::require('gen12'); $this->groupOr404($groupId);
        $f=static fn($k)=>trim((string)($_POST[$k]??''))?:null;
        Database::run('INSERT INTO gen12_reports (group_id,report_date,venue,present_count,absent_members,first_time_visitors,new_people_joined,testimonies,prayer_requests,problems,follow_up_actions,next_meeting_plan,submitted_by,status)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$groupId,$f('report_date')?:date('Y-m-d'),$f('venue'),(int)($_POST['present_count']??0),$f('absent_members'),(int)($_POST['first_time_visitors']??0),(int)($_POST['new_people_joined']??0),
             $f('testimonies'),$f('prayer_requests'),$f('problems'),$f('follow_up_actions'),$f('next_meeting_plan'),Auth::user()['id']??null,
             ($_POST['status']??'')==='draft'?'draft':'submitted']);
        Audit::log('gen12_report','gen12',"Weekly report group #{$groupId}");
        flash('success','Report '.(($_POST['status']??'')==='draft'?'saved as draft':'submitted').'.');
        header('Location:'.url("/gen12-groups/$groupId"));exit;
    }

    public function uploadMaterial(int $groupId): never
    {
        Auth::require('gen12'); $this->groupOr404($groupId);
        $title=trim((string)($_POST['title']??''));$type=in_array($_POST['material_type']??'',['document','video','audio','link','other'],true)?$_POST['material_type']:'document';
        $url=trim((string)($_POST['external_url']??''))?:null;$path=null;
        if(!empty($_FILES['file']['tmp_name'])&&$_FILES['file']['error']===UPLOAD_ERR_OK){
            $info=@getimagesize($_FILES['file']['tmp_name']);$ok=true;$ext='bin';
            $mime=$info['mime']??'';
            if($type==='link'){$ok=false;}else{
                $ext=['application/pdf'=>'pdf','video/mp4'=>'mp4','image/jpeg'=>'jpg','image/png'=>'png'][$mime]??'bin';
                if($mime==='application/vnd.openxmlformats-officedocument.wordprocessingml.document')$ext='docx';
                $dir=BASE_PATH.'/assets/uploads/gen12';if(!is_dir($dir))mkdir($dir,0755,true);
                $name='g'.$groupId.'_'.bin2hex(random_bytes(4)).'.'.$ext;
                if(move_uploaded_file($_FILES['file']['tmp_name'],$dir.'/'.$name))$path='assets/uploads/gen12/'.$name;
            }
        }
        if($title!==''&&($path||$url)){
            Database::run('INSERT INTO gen12_materials (group_id,title,material_type,file_path,external_url,uploaded_by) VALUES (?,?,?,?,?,?)',
                [$groupId,$title,$type,$path,$url,Auth::user()['id']??null]);
            Audit::log('gen12_material','gen12',"Material '{$title}' group #{$groupId}");
            flash('success','Material uploaded.');
        }else flash('danger','Title plus a file or link is required.');
        header('Location:'.url("/gen12-groups/$groupId"));exit;
    }

    public function submitFeedback(int $groupId): never
    {
        Auth::require('gen12'); $this->groupOr404($groupId);
        Database::run('INSERT INTO gen12_feedback (group_id,member_id,week_ending,rating,comment,submitted_by) VALUES (?,?,?,?,?,?)',
            [$groupId,(int)($_POST['member_id']??0)?:null,trim((string)($_POST['week_ending']??''))?:null,
             min(5,max(1,(int)($_POST['rating']??0)))?:null,trim((string)($_POST['comment']??''))?:null,Auth::user()['id']??null]);
        flash('success','Feedback submitted.');header('Location:'.url("/gen12-groups/$groupId"));exit;
    }

    public function supportRequest(int $groupId): never
    {
        Auth::require('gen12'); $this->groupOr404($groupId);
        $desc=trim((string)($_POST['description']??''));$type=in_array($_POST['request_type']??'',['prayer','support','counselling','other'],true)?$_POST['request_type']:'prayer';
        if($desc!==''){
            Database::run('INSERT INTO gen12_support_requests (group_id,member_id,request_type,description,created_by) VALUES (?,?,?,?,?)',
                [$groupId,(int)($_POST['member_id']??0)?:null,$type,$desc,Auth::user()['id']??null]);
            // Notify pastoral care + overseer (restricted visibility enforced at view level).
            foreach(Database::all("SELECT id FROM users WHERE role IN ('apostolic_overseer','pastoral_team','care_leader')") as $u){
                Database::run('INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,?,?,?,?)',
                    [$u['id'],'support',"GEN12 {$type} request from group #{$groupId}",url("/gen12-groups/$groupId"), Database::scalar('SELECT town FROM members WHERE id=?', [(int)($_POST['member_id'] ?? 0)])]);
            }
            Audit::log('gen12_support','gen12',"{$type} request group #{$groupId}");
            flash('success','Request submitted to pastoral care.');
        }
        header('Location:'.url("/gen12-groups/$groupId"));exit;
    }
}
