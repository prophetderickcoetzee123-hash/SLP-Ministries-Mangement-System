<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class DocumentsController
{
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','discipleship_training','administration_leader','academy_instructor','pastoral_team','finance_team','gen12_head_leader'], true);
    }
    private static function canManage(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','administration_leader'], true);
    }

    public function index(): void
    {
        Auth::require('documents');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Documents restricted'],'app'); exit; }
        $q = trim((string)($_GET['q'] ?? ''));
        $cat = trim((string)($_GET['category'] ?? ''));
        $where = "d.status='active'"; $params=[];
        if ($q !== '') { $where .= " AND (d.title LIKE ? OR d.description LIKE ? OR d.original_name LIKE ?)"; $params = array_merge($params, ["%$q%","%$q%","%$q%"]); }
        if ($cat !== '') { $where .= " AND d.category=?"; $params[] = $cat; }
        (new View())->render('documents/index', [
            'title'=>'Documents','q'=>$q,'cat'=>$cat,
            'docs'=>Database::all("SELECT d.*, u.name AS owner, u2.name AS uploader FROM documents d LEFT JOIN users u ON u.id=d.owner_id LEFT JOIN users u2 ON u2.id=d.uploaded_by WHERE {$where} ORDER BY d.created_at DESC LIMIT 300",$params),
            'categories'=>['administration'=>'Administration','leadership'=>'Leadership','minutes'=>'Meeting Minutes','policies'=>'Policies','gen12'=>'GEN12 Material','academy'=>'Academy Courses','training_video'=>'Training Videos','bible_study'=>'Bible Studies','presentation'=>'Presentations','sunday_school'=>'Sunday School','youth'=>'Youth','outreach'=>'Outreach','finance'=>'Finance','pastoral'=>'Pastoral'],
            'staff'=>Database::all('SELECT id,name FROM users WHERE is_active=1 ORDER BY name'),
            'canManage'=>self::canManage(),
        ], 'app');
    }

    public function upload(): void
    {
        Auth::require('documents'); if (!self::canManage()) { http_response_code(403); exit; }
        if (empty($_FILES['file']['tmp_name']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) { flash('danger','No file uploaded.'); header('Location:'.url('/documents')); exit; }
        $f=$_FILES['file']; $mime=mime_content_type($f['tmp_name']);
        $max=$mime==='video/mp4'||$mime==='video/webm'?300*1024*1024:50*1024*1024;
        $allowed=['application/pdf','image/jpeg','image/png','image/gif','video/mp4','video/webm','application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/vnd.openxmlformats-officedocument.presentationml.presentation','application/msword','text/plain'];
        if (!in_array($mime,$allowed,true) || $f['size']>$max) { flash('danger','Unsupported file type or too large.'); header('Location:'.url('/documents')); exit; }
        $cat=in_array($_POST['category']??'',['administration','leadership','minutes','policies','gen12','academy','training_video','bible_study','presentation','sunday_school','youth','outreach','finance','pastoral'],true)?$_POST['category']:'administration';
        $dir=BASE_PATH.'/assets/uploads/documents'; if(!is_dir($dir))mkdir($dir,0755,true);
        $ext=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','video/mp4'=>'mp4','video/webm'=>'webm','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx','application/vnd.openxmlformats-officedocument.presentationml.presentation'=>'pptx','application/msword'=>'doc','text/plain'=>'txt'][$mime];
        $name='doc_'.bin2hex(random_bytes(6)).'.'.$ext;
        if(move_uploaded_file($f['tmp_name'],$dir.'/'.$name)){
            Database::run('INSERT INTO documents (title,category,description,file_path,file_size,mime,original_name,owner_id,access_level,linked_course_id,linked_lesson_id,uploaded_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [trim((string)($_POST['title']??$f['name'])),$cat,trim((string)($_POST['description']??''))?:null,$dir.'/'.$name,(int)$f['size'],$mime,$f['name'],(int)($_POST['owner_id']??0)?:null,in_array($_POST['access_level']??'',['public','members','staff','restricted','confidential'],true)?$_POST['access_level']:'staff',(int)($_POST['course_id']??0)?:null,(int)($_POST['lesson_id']??0)?:null,Auth::user()['id']??null]);
            Audit::log('document_uploaded','documents',"'{$f['name']}' → {$cat}");flash('success','Document uploaded.');
        }
        header('Location:'.url('/documents'));exit;
    }

    public function download(int $id): void
    {
        Auth::require('documents'); if(!self::allowed()){http_response_code(403);exit;}
        $d=Database::one('SELECT * FROM documents WHERE id=? AND status="active"',[$id]);
        if(!$d){http_response_code(404);exit;}
        // Access level check.
        $role=Auth::user()['role']??'';
        if($d['access_level']==='confidential' && !in_array($role,['apostolic_overseer','pastoral_team'],true)){http_response_code(403);exit;}
        if($d['access_level']==='restricted' && !in_array($role,['apostolic_overseer','main_leadership','finance_team','pastoral_team','administration_leader'],true)){http_response_code(403);exit;}
        Audit::log('document_download','documents',"Downloaded #{$id} '{$d['title']}'");
        header('Content-Type:'.$d['mime']);header('Content-Disposition: attachment; filename="'.basename($d['original_name']??$d['file_path']).'"');readfile($d['file_path']);exit;
    }

    public function archive(int $id): void
    {
        Auth::require('documents'); if(!self::canManage()){http_response_code(403);exit;}
        Database::run("UPDATE documents SET status='archived' WHERE id=?",[$id]);
        Audit::log('document_archived','documents',"Archived #{$id}");flash('success','Archived.');
        header('Location:'.url('/documents'));exit;
    }
}
