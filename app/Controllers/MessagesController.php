<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class MessagesController
{
    private static function myMember(): ?array
    {
        return Database::one('SELECT * FROM members WHERE user_id=? AND status=\'active\' AND deleted_at IS NULL', [Auth::user()['id'] ?? 0]);
    }

    /** True when this user leads one of the four youth teams. */
    private static function isYouthGroupLeader(int $uid): bool
    {
        return (bool) Database::scalar(
            "SELECT 1 FROM youth_teams t WHERE t.is_active=1 AND (t.leader_user_id=? OR t.leader_id=(SELECT id FROM members WHERE user_id=?)) LIMIT 1",
            [$uid, $uid]
        );
    }

    /** The single main "Youth Leader" — the youth_leader titled "Youth Leader" (Chantel), who oversees all four teams. */
    private static function mainYouthLeader(): ?array
    {
        $u = Database::one("SELECT id,name,title,role FROM users WHERE is_active=1 AND role='youth_leader' AND title='Youth Leader' ORDER BY id LIMIT 1");
        if ($u) return $u;
        foreach (Database::all("SELECT id,name,title,role FROM users WHERE is_active=1 AND role='youth_leader' ORDER BY id") as $u) {
            if (!self::isYouthGroupLeader((int) $u['id'])) return $u;
        }
        return null;
    }

    /** Allowed recipients depend strictly on role. */
    private static function recipients(): array
    {
        $role = Auth::user()['role'] ?? '';
        $uid  = Auth::user()['id'] ?? 0;
        $out  = [];
        $leaders = "SELECT u.id,u.name,u.title,u.role FROM users u WHERE u.is_active=1 AND u.role IN ('apostolic_overseer','main_leadership','gen12_head_leader','gen12_group_leader','hospitality_leader','care_leader','administration_leader','outreach_leader','sunday_school_leader','youth_leader','discipleship_training')";
        $users = Database::all($leaders.' ORDER BY u.role,u.name');
        foreach ($users as &$u) {
            if ($u['role']==='apostolic_overseer') { $u['name']='Overseer (Main Leader)'; $u['title']=''; }
            if ($u['role']==='main_leadership')   { $u['name']='Main Leader'; $u['title']=''; }
        }
        unset($u);
        $m = self::myMember();

        if ($role === 'member') {
            // Members may ONLY message their own GEN12 group leader.
            if ($m && $m['gen12_group_id']) {
                $g = Database::one('SELECT leader_id FROM gen12_groups WHERE id=?', [$m['gen12_group_id']]);
                if ($g && $g['leader_id']) {
                    $u = Database::one('SELECT id,name,title,role FROM users WHERE id=?', [$g['leader_id']]);
                    if ($u) $out['users'][] = $u;
                }
            }
            return $out;
        }
        if ($role === 'gen12_group_leader') {
            // Own group members + GEN12 head leader.
            $gid = (int)(Auth::user()['leader_group_id'] ?? 0);
            foreach (Database::all("SELECT id,name,member_no FROM members WHERE gen12_group_id=? AND status='active' AND deleted_at IS NULL AND user_id IS NOT NULL", [$gid]) as $mm)
                $out['members'][] = $mm;
            foreach ($users as $u) if ($u['role']==='gen12_head_leader') $out['users'][]=$u;
            return $out;
        }
        if ($role === 'gen12_head_leader') {
            // Any GEN12 group leader + their members + overseer + department leaders.
            foreach ($users as $u) {
                if (in_array($u['role'],['gen12_group_leader','apostolic_overseer','hospitality_leader','care_leader','administration_leader','outreach_leader','sunday_school_leader','youth_leader','discipleship_training'],true)) $out['users'][]=$u;
            }
            foreach (Database::all("SELECT DISTINCT m.id,m.name,m.member_no FROM members m JOIN users u ON u.id=m.user_id JOIN gen12_groups g ON g.id=m.gen12_group_id WHERE m.status='active' AND m.deleted_at IS NULL") as $mm)
                $out['members'][]=$mm;
            return $out;
        }
        $__mainYL = self::mainYouthLeader();
        if ($role === 'youth_leader' && $__mainYL && (int) $__mainYL['id'] !== $uid && self::isYouthGroupLeader($uid)) {
            // Youth group leaders (Daniel, Josua, Ester, David) may ONLY message the main Youth Leader.
            $out['users'][] = $__mainYL;
            return $out;
        }
        if (in_array($role,['hospitality_leader','care_leader','administration_leader','outreach_leader','sunday_school_leader','youth_leader','discipleship_training'],true)) {
            // Lane leaders → Overseer only.
            foreach ($users as $u) if ($u['role']==='apostolic_overseer') $out['users'][]=$u;
            return $out;
        }
        // Overseer / main leadership → everyone.
        $out['users'] = $users;
        return $out;
    }

    public function index(): void
    {
        Auth::require('dashboard');
        $uid = Auth::user()['id'] ?? 0;
        $m = self::myMember();
        $mid = $m['id'] ?? 0;
        $inbox = Database::all("SELECT * FROM internal_messages WHERE (recipient_user_id=? OR recipient_member_id=?) AND read_at IS NULL ORDER BY id DESC LIMIT 50", [$uid,$mid]);
        $sent = Database::all("SELECT * FROM internal_messages WHERE (sender_user_id=? OR sender_member_id=?) ORDER BY id DESC LIMIT 50", [$uid,$mid]);
        (new View())->render('messages/index', [
            'title'=>'Messages','inbox'=>$inbox,'sent'=>$sent,'recipients'=>self::recipients(),
            'unread'=>(int)Database::scalar("SELECT COUNT(*) FROM internal_messages WHERE (recipient_user_id=? OR recipient_member_id=?) AND read_at IS NULL",[$uid,$mid]),
        ], 'app');
    }

    public function send(): void
    {
        Auth::require('dashboard');
        $body = trim((string)($_POST['body'] ?? ''));
        if ($body === '') { flash('error','Message cannot be empty.'); header('Location:'.url('/messages')); exit; }
        $allowed = self::recipients();
        $ruid = (int)($_POST['recipient_user_id'] ?? 0);
        $rmid = (int)($_POST['recipient_member_id'] ?? 0);
        $target = null;
        foreach (($allowed['users'] ?? []) as $u) if ((int)$u['id'] === $ruid) $target = ['user_id'=>$u['id'],'member_id'=>null,'label'=>$u['name'].($u['title']?' ('.$u['title'].')':'')];
        foreach (($allowed['members'] ?? []) as $mm) if ((int)$mm['id'] === $rmid) $target = ['user_id'=>null,'member_id'=>$mm['id'],'label'=>$mm['name']];
        if (!$target) { flash('error','You cannot message that person.'); header('Location:'.url('/messages')); exit; }
        $u = Auth::user(); $m = self::myMember();
        Database::run('INSERT INTO internal_messages (sender_user_id,sender_member_id,sender_name,recipient_user_id,recipient_member_id,recipient_label,subject,body) VALUES (?,?,?,?,?,?,?,?)',
            [$u['id'] ?? null, $m['id'] ?? null, $u['name'] ?? 'Member', $target['user_id'], $target['member_id'], $target['label'], trim((string)($_POST['subject'] ?? '')) ?: null, $body]);
        Audit::log('message_sent','messages','To '.$target['label']);
        flash('success','Message sent to '.$target['label'].'.');
        header('Location:'.url('/messages')); exit;
    }

    public function markRead(int $id): void
    {
        $uid=Auth::user()['id']??0; $m=self::myMember(); $mid=$m['id']??0;
        Database::run('UPDATE internal_messages SET read_at=NOW() WHERE id=? AND (recipient_user_id=? OR recipient_member_id=?)',[$id,$uid,$mid]);
        header('Location:'.url('/messages'));exit;
    }
}
