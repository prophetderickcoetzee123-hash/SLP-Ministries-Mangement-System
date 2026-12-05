<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class YouthTeamsController
{
    private static function isMain(): bool { return (Auth::user()['role'] ?? '') === 'youth_leader'; }
    private static function teamId(): int { return (int)(Auth::user()['youth_team_id'] ?? 0); }

    public function index(): void
    {
        Auth::require('youth');
        $role = Auth::user()['role'] ?? '';
        if (!in_array($role,['youth_leader','youth_team_leader'],true)) { http_response_code(403); exit; }
        $tid = self::isMain() ? 0 : self::teamId();
        $teams = self::isMain()
            ? Database::all('SELECT t.*, u.name AS leader_name FROM youth_teams t LEFT JOIN users u ON u.id=t.leader_user_id ORDER BY t.id')
            : Database::all('SELECT t.*, u.name AS leader_name FROM youth_teams t LEFT JOIN users u ON u.id=t.leader_user_id WHERE t.id=?', [$tid]);
        $data = ['title'=>'Youth Teams','teams'=>[]];
        foreach ($teams as $t) {
            $t['members'] = Database::all('SELECT m.id,m.name,m.member_no,yp.age_group,yp.status,lp.academy_level,lp.progress_pct,lp.status AS learn_status,lp.last_learning_at FROM youth_team_members tm JOIN members m ON m.id=tm.member_id LEFT JOIN youth_profiles yp ON yp.member_id=m.id LEFT JOIN learner_profiles lp ON lp.member_id=m.id WHERE tm.team_id=? ORDER BY m.name', [$t['id']]);
            $t['tasks'] = Database::all('SELECT k.*,u.name AS assigner FROM youth_tasks k LEFT JOIN users u ON u.id=k.assigned_by WHERE k.team_id=? ORDER BY k.status="open" DESC,k.due_date LIMIT 30', [$t['id']]);
            $t['stats'] = [
                'members'=>(int)Database::scalar('SELECT COUNT(*) FROM youth_team_members WHERE team_id=?',[$t['id']]),
                'open'=>(int)Database::scalar("SELECT COUNT(*) FROM youth_tasks WHERE team_id=? AND status IN ('open','in_progress')",[$t['id']]),
                'done'=>(int)Database::scalar("SELECT COUNT(*) FROM youth_tasks WHERE team_id=? AND status='completed'",[$t['id']]),
            ];
            $data['teams'][]=$t;
        }
        $data['canAssign']=self::isMain();
        (new View())->render('youth/teams',$data,'app');
    }

    public function assignTask(): void
    {
        Auth::require('youth');
        if (!self::isMain()) { http_response_code(403); exit; }
        $tid=(int)($_POST['team_id']??0); $title=trim((string)($_POST['title']??''));
        if(!$tid||$title===''){flash('error','Team and task title required.');header('Location:'.url('/youth/teams'));exit;}
        Database::run('INSERT INTO youth_tasks (team_id,title,description,due_date,assigned_by) VALUES (?,?,?,?,?)',
            [$tid,$title,trim((string)($_POST['description']??''))?:null,$_POST['due_date']?:null,Auth::user()['id']]);
        Audit::log('youth_task','youth',"Task '{$title}' → team #{$tid}");
        flash('success','Task assigned.');
        header('Location:'.url('/youth/teams'));exit;
    }

    public function updateTask(int $id): void
    {
        Auth::require('youth');
        $t=Database::one('SELECT * FROM youth_tasks WHERE id=?',[$id]);
        if(!$t){http_response_code(404);exit;}
        if(!self::isMain() && (int)(Auth::user()['youth_team_id']??0)!==(int)$t['team_id']){http_response_code(403);exit;}
        $status=in_array($_POST['status']??'',['open','in_progress','completed'],true)?$_POST['status']:'open';
        Database::run('UPDATE youth_tasks SET status=?, report=?, completed_at=IF(?="completed",NOW(),completed_at) WHERE id=?',
            [$status,trim((string)($_POST['report']??''))?:null,$status,$id]);
        Audit::log('youth_task_update','youth',"Task #{$id} → {$status}");
        flash('success','Task updated.');
        header('Location:'.url('/youth/teams'));exit;
    }
}
