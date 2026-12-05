<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class PastoralController
{
    /** Strict whitelist - pastoral personnel + overseer/leadership only. */
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','pastoral_team'], true);
    }

    public function index(): void
    {
        Auth::require('pastoral');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Pastoral Care - restricted access'],'app'); exit; }

        $stats=[
            'open'=>(int)Database::scalar("SELECT COUNT(*) FROM pastoral_cases WHERE status IN ('open','in_progress','follow_up','reopened')"),
            'critical'=>(int)Database::scalar("SELECT COUNT(*) FROM pastoral_cases WHERE severity='critical' AND status!='closed'"),
            'appointments_week'=>(int)Database::scalar("SELECT COUNT(*) FROM pastoral_appointments WHERE appointment_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY) AND status='scheduled'"),
            'followups_due'=>(int)Database::scalar("SELECT COUNT(*) FROM pastoral_cases WHERE follow_up_date<=CURDATE() AND status!='closed'"),
            'my_cases'=>(int)Database::scalar('SELECT COUNT(*) FROM pastoral_cases WHERE assigned_to=? AND status!=\'closed\'',[Auth::user()['id']]),
        ];

        (new View())->render('pastoral/index',[
            'title'=>'Pastoral Care','stats'=>$stats,
            'cases'=>Database::all('SELECT c.*, m.member_no, m.name AS member_name, u.name AS worker FROM pastoral_cases c LEFT JOIN members m ON m.id=c.member_id LEFT JOIN users u ON u.id=c.assigned_to ORDER BY FIELD(c.status,"open","in_progress","follow_up","reopened","closed"), c.severity DESC, c.id DESC LIMIT 100'),
            'appointments'=>Database::all('SELECT a.*, m.name AS member_name FROM pastoral_appointments a LEFT JOIN members m ON m.id=a.member_id WHERE a.appointment_date>=DATE_SUB(CURDATE(),INTERVAL 7 DAY) ORDER BY a.appointment_date LIMIT 30'),
            'staff'=>Database::all("SELECT id,name FROM users WHERE role IN ('pastoral_team','apostolic_overseer','main_leadership') AND is_active=1"),
            'members'=>Database::all("SELECT id,member_no,name FROM members WHERE status='active' AND deleted_at IS NULL ORDER BY name LIMIT 300"),
        ],'app');
    }

    public function saveCase(): void
    {
        Auth::require('pastoral'); if(!self::allowed()){http_response_code(403);exit;}
        $title=trim((string)($_POST['title']??''));
        if($title!==''){
            $no='PC-'.date('Y').'-'.str_pad((string)((int)Database::scalar("SELECT MAX(CAST(SUBSTRING(case_no,-4) AS UNSIGNED)) FROM pastoral_cases WHERE case_no LIKE 'PC-%'")+1),4,'0',STR_PAD_LEFT);
            Database::run('INSERT INTO pastoral_cases (case_no,member_id,title,category,severity,assigned_to,follow_up_date,opened_by) VALUES (?,?,?,?,?,?,?,?)',
                [$no,(int)($_POST['member_id']??0)?:null,$title,
                 in_array($_POST['category']??'',['counselling','prayer_support','crisis','grief','marriage','family','addiction','other'],true)?$_POST['category']:'counselling',
                 in_array($_POST['severity']??'',['low','medium','high','critical'],true)?$_POST['severity']:'medium',
                 (int)($_POST['assigned_to']??0)?:null,trim((string)($_POST['follow_up_date']??''))?:null,Auth::user()['id']??null]);
            $cid=(int)Database::pdo()->lastInsertId();
            if($cid){Database::run('INSERT INTO pastoral_notes (case_id,note,created_by) VALUES (?,?,?)',[$cid,'Case opened',Auth::user()['id']??null]);}
            Audit::log('pastoral_case','pastoral',"Case {$no} opened");flash('success',"Case {$no} opened.");
        }
        header('Location:'.url('/pastoral'));exit;
    }

    public function caseDetail(int $id): void
    {
        Auth::require('pastoral'); if(!self::allowed()){http_response_code(403);exit;}
        $case=Database::one('SELECT c.*, m.member_no, m.name AS member_name, u.name AS worker, u2.name AS opener FROM pastoral_cases c LEFT JOIN members m ON m.id=c.member_id LEFT JOIN users u ON u.id=c.assigned_to LEFT JOIN users u2 ON u2.id=c.opened_by WHERE c.id=?',[$id]);
        if(!$case){http_response_code(404);(new View())->render('errors/404',['title'=>'Case not found'],'app');exit;}
        Audit::log('pastoral_case_view','pastoral',"Viewed case {$case['case_no']}");
        (new View())->render('pastoral/case',[
            'title'=>$case['case_no'].' - Pastoral','case'=>$case,
            'notes'=>Database::all('SELECT n.*, u.name AS author FROM pastoral_notes n LEFT JOIN users u ON u.id=n.created_by WHERE n.case_id=? ORDER BY n.created_at DESC',[$id]),
            'appointments'=>Database::all('SELECT * FROM pastoral_appointments WHERE case_id=? ORDER BY appointment_date DESC',[$id]),
            'referrals'=>Database::all('SELECT * FROM pastoral_referrals WHERE case_id=? ORDER BY created_at DESC',[$id]),
            'documents'=>Database::all('SELECT * FROM pastoral_documents WHERE case_id=? ORDER BY created_at DESC',[$id]),
            'staff'=>Database::all("SELECT id,name FROM users WHERE role IN ('pastoral_team','apostolic_overseer','main_leadership') AND is_active=1"),
        ],'app');
    }

    public function addNote(int $id): void
    {
        Auth::require('pastoral'); if(!self::allowed()){http_response_code(403);exit;}
        $note=trim((string)($_POST['note']??''));
        if($note!==''){Database::run('INSERT INTO pastoral_notes (case_id,note,created_by) VALUES (?,?,?)',[$id,$note,Auth::user()['id']??null]);Audit::log('pastoral_note','pastoral',"Note on case #{$id}");flash('success','Note saved.');}
        header('Location:'.url('/pastoral/case/'.$id));exit;
    }

    public function updateCase(int $id): void
    {
        Auth::require('pastoral'); if(!self::allowed()){http_response_code(403);exit;}
        $status=in_array($_POST['status']??'',['open','in_progress','follow_up','closed','reopened'],true)?$_POST['status']:'open';
        Database::run('UPDATE pastoral_cases SET status=?,assigned_to=?,follow_up_date=?,closed_at=IF(?="closed",NOW(),NULL),closed_by=IF(?="closed",?,NULL) WHERE id=?',
            [$status,(int)($_POST['assigned_to']??0)?:null,trim((string)($_POST['follow_up_date']??''))?:null,$status,$status,Auth::user()['id']??null,$id]);
        Audit::log('pastoral_status','pastoral',"Case #{$id} → {$status}");flash('success','Case updated.');
        header('Location:'.url('/pastoral/case/'.$id));exit;
    }

    public function saveAppointment(int $id): void
    {
        Auth::require('pastoral'); if(!self::allowed()){http_response_code(403);exit;}
        $date=trim((string)($_POST['appointment_date']??''));
        if($date!==''){
            Database::run('INSERT INTO pastoral_appointments (case_id,member_id,appointment_date,appointment_time,type,location,notes,created_by) VALUES (?,?,?,?,?,?,?,?)',
                [$id,(int)($_POST['member_id']??0)?:null,$date,trim((string)($_POST['appointment_time']??''))?:null,
                 in_array($_POST['type']??'',['counselling','prayer','check_in','visit','call','other'],true)?$_POST['type']:'counselling',
                 trim((string)($_POST['location']??''))?:null,trim((string)($_POST['notes']??''))?:null,Auth::user()['id']??null]);
            Audit::log('pastoral_appt','pastoral',"Appointment case #{$id} {$date}");flash('success','Appointment scheduled.');
        }
        header('Location:'.url('/pastoral/case/'.$id));exit;
    }

    public function saveReferral(int $id): void
    {
        Auth::require('pastoral'); if(!self::allowed()){http_response_code(403);exit;}
        $to=trim((string)($_POST['referred_to']??''));
        if($to!==''){Database::run('INSERT INTO pastoral_referrals (case_id,referred_to,reason,referred_by) VALUES (?,?,?,?)',[$id,$to,trim((string)($_POST['reason']??''))?:null,Auth::user()['id']??null]);Audit::log('pastoral_referral','pastoral',"Referral case #{$id} → {$to}");flash('success','Referral recorded.');}
        header('Location:'.url('/pastoral/case/'.$id));exit;
    }

    public function uploadDoc(int $id): void
    {
        Auth::require('pastoral'); if(!self::allowed()){http_response_code(403);exit;}
        if(!empty($_FILES['doc']['tmp_name']) && $_FILES['doc']['error']===UPLOAD_ERR_OK){
            $f=$_FILES['doc'];$mime=mime_content_type($f['tmp_name']);
            $allowed=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','application/msword'=>'doc','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx'];
            $ext=$allowed[$mime]??null;
            if($ext && $f['size']<10*1024*1024){
                $dir=BASE_PATH.'/assets/uploads/pastoral';if(!is_dir($dir))mkdir($dir,0755,true);
                $name='pc'.$id.'_'.bin2hex(random_bytes(5)).'.'.$ext;
                if(move_uploaded_file($f['tmp_name'],$dir.'/'.$name)){
                    Database::run('INSERT INTO pastoral_documents (case_id,filename,file_path,file_size,mime,classification,uploaded_by) VALUES (?,?,?,?,?,?,?)',
                        [$id,$f['name'],$dir.'/'.$name,(int)$f['size'],$mime,in_array($_POST['classification']??'',['confidential','restricted','internal'],true)?$_POST['classification']:'confidential',Auth::user()['id']??null]);
                    Audit::log('pastoral_doc','pastoral',"Doc uploaded case #{$id}");flash('success','Document uploaded.');
                }
            } else flash('danger','Unsupported file type or too large (max 10MB).');
        }
        header('Location:'.url('/pastoral/case/'.$id));exit;
    }
}
