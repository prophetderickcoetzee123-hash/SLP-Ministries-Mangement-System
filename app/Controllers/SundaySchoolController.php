<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\Audit;

final class SundaySchoolController
{
    /** Roles allowed into Sunday School at all (children's data - strict). */
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', [
            'apostolic_overseer', 'main_leadership', 'sunday_school_leader',
            'pastoral_team', 'administration_leader',
        ], true);
    }

    /** Safeguarding incidents visible only to authorised personnel. */
    private static function canSafeguard(): bool
    {
        return in_array(Auth::user()['role'] ?? '', [
            'apostolic_overseer', 'sunday_school_leader', 'pastoral_team',
        ], true);
    }

    public function index(): void
    {
        Auth::require('sunday_school');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Sunday School access restricted'],'app'); exit; }

        $stats = [
            'children' => (int) Database::scalar("SELECT COUNT(*) FROM ss_children WHERE status='active'"),
            'classes' => (int) Database::scalar("SELECT COUNT(*) FROM ss_classes WHERE is_active=1"),
            'attendance_today' => (int) Database::scalar("SELECT COUNT(*) FROM ss_attendance WHERE session_date=CURDATE() AND present=1"),
            'avg_week' => (int) Database::scalar("SELECT COALESCE(ROUND(AVG(cnt)),0) FROM (SELECT COUNT(*) cnt FROM ss_attendance WHERE present=1 AND session_date>=DATE_SUB(CURDATE(),INTERVAL 4 WEEK) GROUP BY session_date) x"),
            'missing_consent' => (int) Database::scalar("SELECT COUNT(*) FROM ss_children c WHERE c.status='active' AND NOT EXISTS (SELECT 1 FROM ss_consents s WHERE s.child_id=c.id AND s.consent_type='general' AND s.granted=1)"),
            'events' => (int) Database::scalar("SELECT COUNT(*) FROM ss_events WHERE event_date>=CURDATE()"),
            'incidents_open' => self::canSafeguard() ? (int) Database::scalar("SELECT COUNT(*) FROM ss_incidents WHERE status IN ('open','investigating')") : 0,
        ];

        $charts = [
            'by_class' => Database::all("SELECT c.name, COUNT(ch.id) AS children FROM ss_classes c LEFT JOIN ss_children ch ON ch.class_id=c.id AND ch.status='active' WHERE c.is_active=1 GROUP BY c.id,c.name"),
            'attendance' => Database::all("SELECT session_date AS label, COUNT(*) AS present FROM ss_attendance WHERE present=1 AND session_date>=DATE_SUB(CURDATE(),INTERVAL 12 WEEK) GROUP BY session_date ORDER BY session_date"),
        ];

        (new View())->render('sundayschool/index', [
            'title' => 'Sunday School', 'stats' => $stats, 'charts' => $charts,
            'classes' => Database::all('SELECT c.*, u.name AS teacher, u2.name AS assistant, (SELECT COUNT(*) FROM ss_children ch WHERE ch.class_id=c.id AND ch.status="active") AS child_count FROM ss_classes c LEFT JOIN users u ON u.id=c.teacher_id LEFT JOIN users u2 ON u2.id=c.assistant_id WHERE c.is_active=1 ORDER BY c.name'),
            'children' => Database::all('SELECT ch.*, c.name AS class_name, m.name AS parent_name FROM ss_children ch LEFT JOIN ss_classes c ON c.id=ch.class_id LEFT JOIN members m ON m.id=ch.parent_member_id WHERE ch.status="active" ORDER BY ch.name LIMIT 200'),
            'events' => Database::all('SELECT * FROM ss_events WHERE event_date>=CURDATE() ORDER BY event_date LIMIT 6'),
            'lessons' => Database::all('SELECT l.*, c.name AS class_name FROM ss_lessons l JOIN ss_classes c ON c.id=l.class_id ORDER BY l.lesson_date DESC LIMIT 8'),
            'staff' => Database::all('SELECT id,name FROM users WHERE is_active=1 ORDER BY name'),
            'canSafeguard' => self::canSafeguard(),
            'incidents' => self::canSafeguard() ? Database::all("SELECT i.*, ch.name AS child_name, u.name AS reporter FROM ss_incidents i LEFT JOIN ss_children ch ON ch.id=i.child_id LEFT JOIN users u ON u.id=i.reported_by ORDER BY i.created_at DESC LIMIT 10") : [],
        ], 'app');
    }

    public function registerChild(): void
    {
        Auth::require('sunday_school');
        if (!self::allowed()) { http_response_code(403); exit; }
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') { flash('danger','Child name required.'); header('Location:'.url('/sunday-school')); exit; }
        $childNo = 'SS-' . str_pad((string)((int)Database::scalar("SELECT MAX(CAST(SUBSTRING(child_no,4) AS UNSIGNED)) FROM ss_children WHERE child_no LIKE 'SS-%'")+1),4,'0',STR_PAD_LEFT);
        Database::run(
            'INSERT INTO ss_children (child_no,name,dob,gender,class_id,parent_member_id,emergency_contact_name,emergency_contact_phone,medical_notes,photo_consent,collection_authorised,status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [$childNo,$name,trim((string)($_POST['dob']??''))?:null,in_array($_POST['gender']??'',['male','female','other'],true)?$_POST['gender']:null,
             (int)($_POST['class_id']??0)?:null,(int)($_POST['parent_member_id']??0)?:null,
             trim((string)($_POST['emergency_contact_name']??''))?:null,trim((string)($_POST['emergency_contact_phone']??''))?:null,
             trim((string)($_POST['medical_notes']??''))?:null,isset($_POST['photo_consent'])?1:0,isset($_POST['collection_authorised'])?1:0,'active']
        );
        $cid=(int)Database::pdo()->lastInsertId();
        // Record consents.
        foreach (['photo','medical','collection','communication','general'] as $ct) {
            $granted = match($ct){'photo'=>isset($_POST['photo_consent']),'medical'=>isset($_POST['medical_consent']),'collection'=>isset($_POST['collection_authorised']),'communication'=>isset($_POST['communication_consent']),default=>isset($_POST['general_consent'])};
            Database::run('INSERT INTO ss_consents (child_id,consent_type,granted,granted_date,recorded_by) VALUES (?,?,?,?,?)',
                [$cid,$ct,$granted?1:0,$granted?date('Y-m-d'):null,Auth::user()['id']??null]);
        }
        Audit::log('ss_child_registered','sunday_school',"Child {$childNo} registered");
        flash('success',"Child {$childNo} registered.");
        header('Location:'.url('/sunday-school'));exit;
    }

    public function saveClass(): void
    {
        Auth::require('sunday_school');
        if (!self::allowed()) { http_response_code(403); exit; }
        $id=(int)($_POST['class_id']??0);$name=trim((string)($_POST['name']??''));
        if($name!==''){
            if($id) Database::run('UPDATE ss_classes SET name=?,age_group=?,teacher_id=?,assistant_id=?,room=?,capacity=? WHERE id=?',
                [$name,trim((string)($_POST['age_group']??''))?:null,(int)($_POST['teacher_id']??0)?:null,(int)($_POST['assistant_id']??0)?:null,trim((string)($_POST['room']??''))?:null,(int)($_POST['capacity']??0)?:null,$id]);
            else Database::run('INSERT INTO ss_classes (name,age_group,teacher_id,assistant_id,room,capacity) VALUES (?,?,?,?,?,?)',
                [$name,trim((string)($_POST['age_group']??''))?:null,(int)($_POST['teacher_id']??0)?:null,(int)($_POST['assistant_id']??0)?:null,trim((string)($_POST['room']??''))?:null,(int)($_POST['capacity']??0)?:null]);
            Audit::log('ss_class_saved','sunday_school',"Class '{$name}' saved");flash('success','Class saved.');
        }
        header('Location:'.url('/sunday-school'));exit;
    }

    public function recordAttendance(): void
    {
        Auth::require('sunday_school');
        if (!self::allowed()) { http_response_code(403); exit; }
        $classId=(int)($_POST['class_id']??0);$date=trim((string)($_POST['session_date']??''))?:date('Y-m-d');
        $childId=(int)($_POST['child_id']??0);
        if($classId&&$date&&$childId){
            Database::run('INSERT INTO ss_attendance (class_id,session_date,child_id,present,notes,recorded_by) VALUES (?,?,?,?,?,?)
                           ON DUPLICATE KEY UPDATE present=VALUES(present),notes=VALUES(notes)',
                [$classId,$date,$childId,isset($_POST['present'])?1:0,trim((string)($_POST['notes']??''))?:null,Auth::user()['id']??null]);
            Audit::log('ss_attendance','sunday_school',"Attendance class #{$classId} {$date}");flash('success','Attendance saved.');
        }
        header('Location:'.url('/sunday-school'));exit;
    }

    public function saveLesson(): void
    {
        Auth::require('sunday_school');
        if (!self::allowed()) { http_response_code(403); exit; }
        $topic=trim((string)($_POST['topic']??''));
        if($topic!==''){
            Database::run('INSERT INTO ss_lessons (class_id,lesson_date,topic,material,created_by) VALUES (?,?,?,?,?)',
                [(int)($_POST['class_id']??0)?:null,trim((string)($_POST['lesson_date']??''))?:date('Y-m-d'),$topic,trim((string)($_POST['material']??''))?:null,Auth::user()['id']??null]);
            Audit::log('ss_lesson','sunday_school',"Lesson '{$topic}'");flash('success','Lesson logged.');
        }
        header('Location:'.url('/sunday-school'));exit;
    }

    public function saveActivity(): void
    {
        Auth::require('sunday_school');
        if (!self::allowed()) { http_response_code(403); exit; }
        $desc=trim((string)($_POST['description']??''));
        if($desc!==''){
            Database::run('INSERT INTO ss_activities (class_id,activity_date,type,description,participants,created_by) VALUES (?,?,?,?,?,?)',
                [(int)($_POST['class_id']??0)?:null,trim((string)($_POST['activity_date']??''))?:date('Y-m-d'),trim((string)($_POST['type']??'class'))?:'class',$desc,(int)($_POST['participants']??0)?:null,Auth::user()['id']??null]);
            Audit::log('ss_activity','sunday_school',"Activity: {$desc}");flash('success','Activity logged.');
        }
        header('Location:'.url('/sunday-school'));exit;
    }

    public function saveEvent(): void
    {
        Auth::require('sunday_school');
        if (!self::allowed()) { http_response_code(403); exit; }
        $title=trim((string)($_POST['title']??''));$date=trim((string)($_POST['event_date']??''));
        if($title&&$date){
            Database::run('INSERT INTO ss_events (title,event_date,class_id,location,created_by) VALUES (?,?,?,?,?)',
                [$title,$date,(int)($_POST['class_id']??0)?:null,trim((string)($_POST['location']??''))?:null,Auth::user()['id']??null]);
            Audit::log('ss_event','sunday_school',"Event '{$title}' {$date}");flash('success','Event added.');
        }
        header('Location:'.url('/sunday-school'));exit;
    }

    /** Safeguarding incident - restricted personnel only. */
    public function reportIncident(): void
    {
        Auth::require('sunday_school');
        if (!self::canSafeguard()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Safeguarding access restricted'],'app'); exit; }
        $desc=trim((string)($_POST['description']??''));
        if($desc!==''){
            Database::run('INSERT INTO ss_incidents (child_id,incident_date,type,description,severity,reported_by) VALUES (?,?,?,?,?,?)',
                [(int)($_POST['child_id']??0)?:null,trim((string)($_POST['incident_date']??''))?:date('Y-m-d'),trim((string)($_POST['type']??'other'))?:'other',$desc,in_array($_POST['severity']??'',['low','medium','high','critical'],true)?$_POST['severity']:'medium',Auth::user()['id']??null]);
            Audit::log('ss_incident','sunday_school','Safeguarding incident reported');flash('success','Incident reported confidentially.');
        }
        header('Location:'.url('/sunday-school'));exit;
    }

    /** Parent communication - respects consent flags. */
    public function sendComm(): void
    {
        Auth::require('sunday_school');
        if (!self::allowed()) { http_response_code(403); exit; }
        $childId=(int)($_POST['child_id']??0);$msg=trim((string)($_POST['message']??''));
        if($childId&&$msg!==''){
            $consent=Database::scalar("SELECT granted FROM ss_consents WHERE child_id=? AND consent_type='communication' LIMIT 1",[$childId]);
            $status=$consent?'sent':'draft'; // no consent → held as draft, never sent
            Database::run('INSERT INTO ss_comms (child_id,parent_member_id,channel,subject,message,status,sent_by,sent_at) VALUES (?,?,?,?,?,?,?,?,?)',
                [$childId,(int)(Database::scalar('SELECT parent_member_id FROM ss_children WHERE id=?',[$childId])??0)?:null,
                 in_array($_POST['channel']??'',['whatsapp','sms','email','phone','letter'],true)?$_POST['channel']:'whatsapp',
                 trim((string)($_POST['subject']??''))?:null,$msg,$status,$status==='sent'?date('Y-m-d H:i:s'):null,Auth::user()['id']??null]);
            Audit::log('ss_comm','sunday_school',"Parent comm child #{$childId} ({$status})");flash('success',$status==='sent'?'Message sent.':'Held as draft - no communication consent on file.');
        }
        header('Location:'.url('/sunday-school'));exit;
    }
}
