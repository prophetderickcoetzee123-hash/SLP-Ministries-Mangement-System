<?php /** @var array $stats @var array $templates @var array $messages @var array $members @var bool $canBulk @var bool $canApprove @var array $statuses */
$statusBadge=['queued'=>'badge-gold','pending_approval'=>'badge-gold','sent'=>'badge-blue','delivered'=>'badge-blue','read'=>'badge-blue','replied'=>'badge-blue','failed'=>'badge-gold','draft'=>'badge-gold','cancelled'=>'badge-gold'];
?>
<section class="page-head card-3d">
    <div><h2>Communication Centre</h2><p>WhatsApp - SMS - Email - In-app - consent-respecting, approval-gated</p></div>
</section>

<div class="alert alert-info" style="margin-bottom:16px">ℹ️ WhatsApp Business API &amp; SMS gateway are <strong>not yet connected</strong> - messages queue here and can be sent manually or via provider once configured. In-app notifications deliver instantly.</div>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['queued'] ?></span><span class="strip-label">Queued</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['pending'] ?></span><span class="strip-label">Pending approval</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['sent_month'] ?></span><span class="strip-label">Sent (30d)</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['failed'] ?></span><span class="strip-label">Failed</span></div>
</section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Compose Message</h3><p>Individual or approved bulk send</p></div></header>
        <form method="post" action="<?= e(url('/communications/send')) ?>" class="member-form">
            <?= csrf_field() ?>
            <div class="form-grid">
                <label class="field"><span>Channel</span><select name="channel" id="commChannel"><?php foreach(['whatsapp','sms','email','inapp'] as $c):?><option value="<?= $c ?>"><?= ucfirst($c==='inapp'?'In-app':$c) ?></option><?php endforeach;?></select></label>
                <label class="field"><span>Recipient</span><select name="member_id"><option value="">- Select member -</option><?php foreach($members as $m):?><option value="<?= (int)$m['id'] ?>"><?= e($m['member_no'].' - '.$m['name']) ?></option><?php endforeach;?></select></label>
                <label class="field"><span>Template</span><select name="template_id"><option value="">- Choose template -</option><?php foreach($templates as $t):?><option value="<?= (int)$t['id'] ?>" data-channel="<?= e($t['channel']) ?>"><?= e($t['name'].' ('.$t['channel'].')') ?></option><?php endforeach;?></select></label>
                <label class="field"><span>Subject (email)</span><input name="subject"></label>
            </div>
            <textarea name="body" rows="4" placeholder="Message body - use {{name}}, {{member_no}}, {{date}} placeholders" style="width:100%;margin-top:8px;padding:10px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px"></textarea>
            <div style="margin-top:10px;display:flex;gap:10px;align-items:center">
                <button class="btn btn-primary btn-sm">Queue message</button>
                <?php if ($canBulk): ?>
                    <select name="audience" style="padding:6px 10px;border-radius:8px;border:1px solid rgba(145,169,231,.5)">
                        <option value="individual">Individual only</option><option value="all">Bulk - all members</option><option value="group">Bulk - GEN12 group</option>
                    </select>
                    <select name="group_id" style="padding:6px 10px;border-radius:8px;border:1px solid rgba(145,169,231,.5)"><option value="">- Group -</option><?php foreach(\App\Core\Database::all('SELECT id,name FROM gen12_groups') as $g):?><option value="<?= (int)$g['id'] ?>"><?= e($g['name']) ?></option><?php endforeach;?></select>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Message Templates</h3><p><?= count($templates) ?> active</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Template</th><th>Channel</th><th>Category</th></tr></thead><tbody>
        <?php foreach ($templates as $t): ?><tr><td><strong><?= e($t['name']) ?></strong><br><em style="font-size:11px;color:var(--text-muted)"><?= e(substr($t['body'],0,70)) ?></em></td><td><?= e($t['channel']) ?></td><td><?= e(ucfirst($t['category'])) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <form method="post" action="<?= e(url('/communications/template')) ?>" class="member-form" style="margin-top:12px"><?= csrf_field() ?>
            <div class="form-grid"><input name="name" placeholder="New template name" required><select name="channel"><?php foreach(['whatsapp','sms','email','inapp'] as $c):?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach;?></select><select name="category"><?php foreach(['welcome','followup','birthday','invitation','reminder','announcement','training','event','general'] as $c):?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach;?></select></div>
            <input name="body" placeholder="Body with {{name}} placeholders" required style="margin-top:6px;width:100%;padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px">
            <button class="btn btn-ghost btn-sm" style="margin-top:8px">Add template</button>
        </form>
    </div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Message Log</h3><p>Status tracking - queued → sent → delivered → read/replied</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Recipient</th><th>Channel</th><th>Message</th><th>Status</th><th>By</th><th>Date</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($messages as $m): ?>
            <tr>
                <td><strong><?= e($m['recipient_label'] ?? '-') ?></strong><br><em style="font-size:11px;color:var(--text-muted)"><?= e($m['recipient_type']) ?><?= $m['subject']?' - '.e($m['subject']):'' ?></em></td>
                <td><?= e(ucfirst($m['channel'])) ?></td>
                <td style="max-width:280px"><?= e(substr($m['body'],0,90)) ?><?= strlen($m['body'])>90?'...':'' ?></td>
                <td><span class="badge <?= $statusBadge[$m['status']]??'badge-gold' ?>"><?= e(ucwords(str_replace('_',' ',$m['status']))) ?></span><?= $m['approver']?'<br><em style="font-size:10px">approved by '.$m['approver'].'</em>':'' ?></td>
                <td style="font-size:12px"><?= e($m['sender'] ?? '-') ?></td>
                <td style="font-size:12px"><?= e(date('d M H:i',strtotime($m['created_at']))) ?></td>
                <td><?php if ($canApprove && $m['status']==='pending_approval'): ?><form method="post" action="<?= e(url('/communications/'.$m['id'].'/approve')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-gold btn-sm">Approve</button></form><?php endif; ?>
                <?php if (in_array($m['status'],['queued','sent'],true)): ?><form method="post" action="<?= e(url('/communications/'.$m['id'].'/status')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="status" value="delivered"><button class="btn btn-ghost btn-sm">Mark delivered</button></form><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($messages)): ?><tr><td colspan="7" class="empty-state">No messages yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
