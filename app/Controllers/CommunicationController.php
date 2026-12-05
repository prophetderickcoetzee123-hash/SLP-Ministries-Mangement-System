<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class CommunicationController
{
    private static function allowed(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','discipleship_training','care_leader','administration_leader','hospitality_leader','outreach_leader'], true);
    }

    /** Bulk send requires leadership approval. */
    private static function canBulk(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','administration_leader'], true);
    }

    private static function canApprove(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership'], true);
    }

    public function index(): void
    {
        Auth::require('messaging');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Communication restricted'],'app'); exit; }

        $stats=[
            'queued'=>(int)Database::scalar("SELECT COUNT(*) FROM comm_messages WHERE status='queued'"),
            'pending'=>(int)Database::scalar("SELECT COUNT(*) FROM comm_messages WHERE status='pending_approval'"),
            'sent_month'=>(int)Database::scalar("SELECT COUNT(*) FROM comm_messages WHERE sent_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)"),
            'failed'=>(int)Database::scalar("SELECT COUNT(*) FROM comm_messages WHERE status='failed'"),
        ];

        (new View())->render('comms/index',[
            'title'=>'Communication Centre','stats'=>$stats,
            'templates'=>Database::all('SELECT * FROM comm_templates WHERE is_active=1 ORDER BY category,name'),
            'messages'=>Database::all('SELECT cm.*, u.name AS sender, u2.name AS approver FROM comm_messages cm LEFT JOIN users u ON u.id=cm.sent_by LEFT JOIN users u2 ON u2.id=cm.approved_by ORDER BY cm.id DESC LIMIT 60'),
            'members'=>Database::all("SELECT m.id,m.member_no,m.name,m.phone,m.email FROM members m WHERE m.status='active' AND m.deleted_at IS NULL ORDER BY m.name LIMIT 500"),
            'canBulk'=>self::canBulk(),'canApprove'=>self::canApprove(),
            'statuses'=>['draft','pending_approval','queued','sent','delivered','read','failed','replied','cancelled'],
        ],'app');
    }

    /** Render template placeholders. */
    private static function render(string $body, ?array $member=null): string
    {
        if(!$member) return $body;
        return strtr($body,[
            '{{name}}'=>$member['name']??'Friend','{{member_no}}'=>$member['member_no']??'',
            '{{phone}}'=>$member['phone']??'','{{email}}'=>$member['email']??'',
            '{{date}}'=>date('d M Y'),'{{day}}'=>date('l'),'{{time}}'=>'10:00',
        ]);
    }

    /** Consent check for a member on a channel. */
    private static function consented(int $memberId, string $channel): bool
    {
        $col='consent_'.($channel==='whatsapp'?'whatsapp':($channel==='sms'?'sms':'email'));
        return (bool)Database::scalar("SELECT {$col} FROM members WHERE id=?",[$memberId]);
    }

    public function send(): void
    {
        Auth::require('messaging'); if(!self::allowed()){http_response_code(403);exit;}
        $channel=in_array($_POST['channel']??'',['whatsapp','sms','email','inapp'],true)?$_POST['channel']:'whatsapp';
        $memberId=(int)($_POST['member_id']??0);
        $templateId=(int)($_POST['template_id']??0);
        $subject=trim((string)($_POST['subject']??''));
        $body=trim((string)($_POST['body']??''));

        $member=$memberId?Database::one('SELECT * FROM members WHERE id=?',[$memberId]):null;
        if($templateId){
            $t=Database::one('SELECT * FROM comm_templates WHERE id=?',[$templateId]);
            if($t){$body=self::render($t['body'],$member);$subject=$t['subject']?self::render($t['subject'],$member):$subject;$channel=$t['channel'];}
        }
        if($body===''){flash('danger','Message body required.');header('Location:'.url('/communications'));exit;}
        $body=self::render($body,$member);

        // Consent enforcement - opted-out members never get queued.
        if($member&&!self::consented($memberId,$channel==='inapp'?'email':$channel)){
            flash('warning','Member has not consented to '.$channel.' - message not queued.');
            header('Location:'.url('/communications'));exit;
        }

        $bulk = !empty($_POST['bulk']) || (isset($_POST['audience']) && $_POST['audience']!=='individual');
        $needsApproval = $bulk && !self::canBulk();

        if($bulk){
            // Bulk: create one message per member (respecting consent).
            $audience=$_POST['audience']??'all';
            $where="status='active'";
            if($audience==='group') $where.=" AND gen12_group_id=".(int)($_POST['group_id']??0);
            $targets=Database::all("SELECT * FROM members WHERE {$where} LIMIT 1000");
            $queued=0;$skipped=0;
            foreach($targets as $m){
                if(!self::consented((int)$m['id'],$channel==='inapp'?'email':$channel)){$skipped++;continue;}
                Database::run('INSERT INTO comm_messages (template_id,channel,recipient_type,recipient_id,recipient_label,subject,body,status,sent_by) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$templateId?:null,$channel,'member',$m['id'],$m['name'],$subject?:null,self::render($body,$m),$needsApproval?'pending_approval':'queued',Auth::user()['id']??null]);
                $queued++;
            }
            Audit::log('comm_bulk','messaging',"Bulk {$channel} to {$queued} members ({$skipped} opted out)");
            flash('success',"Queued {$queued} messages".($skipped?" - {$skipped} skipped (no consent)":'').($needsApproval?' - pending approval':'').'.');
        } else {
            $status=$needsApproval?'pending_approval':'queued';
            Database::run('INSERT INTO comm_messages (template_id,channel,recipient_type,recipient_id,recipient_label,subject,body,status,sent_by) VALUES (?,?,?,?,?,?,?,?,?)',
                [$templateId?:null,$channel,$member?'member':'broadcast',$memberId?:null,$member['name']??$subject?:'Manual', $subject?:null,$body,$status,Auth::user()['id']??null]);
            Audit::log('comm_send','messaging',"{$channel} to ".($member['name']??'manual'));
            flash('success','Message '.($needsApproval?'submitted for approval':'queued').'.');
        }
        header('Location:'.url('/communications'));exit;
    }

    /** Approve pending bulk messages (Overseer/Main Leadership). */
    public function approve(int $id): void
    {
        Auth::require('messaging'); if(!self::canApprove()){http_response_code(403);exit;}
        Database::run("UPDATE comm_messages SET status='queued',approved_by=?,approved_at=NOW() WHERE id=? AND status='pending_approval'",
            [Auth::user()['id']??null,$id]);
        Audit::log('comm_approved','messaging',"Message #{$id} approved");flash('success','Approved.');
        header('Location:'.url('/communications'));exit;
    }

    public function saveTemplate(): void
    {
        Auth::require('messaging'); if(!self::allowed()){http_response_code(403);exit;}
        $name=trim((string)($_POST['name']??''));$body=trim((string)($_POST['body']??''));
        if($name!==''&&$body!==''){
            Database::run('INSERT INTO comm_templates (name,channel,subject,body,category,created_by) VALUES (?,?,?,?,?,?)',
                [$name,in_array($_POST['channel']??'',['whatsapp','sms','email','inapp'],true)?$_POST['channel']:'whatsapp',
                 trim((string)($_POST['subject']??''))?:null,$body,in_array($_POST['category']??'',['welcome','followup','birthday','invitation','reminder','announcement','training','event','general'],true)?$_POST['category']:'general',Auth::user()['id']??null]);
            Audit::log('comm_template','messaging',"Template '{$name}' created");flash('success','Template saved.');
        }
        header('Location:'.url('/communications'));exit;
    }

    /** Update delivery status (simulates provider callbacks / manual update). */
    public function status(int $id): void
    {
        Auth::require('messaging'); if(!self::allowed()){http_response_code(403);exit;}
        $s=in_array($_POST['status']??'',['queued','sent','delivered','read','failed','replied','cancelled'],true)?$_POST['status']:'queued';
        Database::run('UPDATE comm_messages SET status=?,error=? WHERE id=?',[$s,trim((string)($_POST['error']??''))?:null,$id]);
        header('Location:'.url('/communications'));exit;
    }
}
