<?php
/** @var array $v @var array $staff @var array $visits @var array $contacts @var array $followups @var ?array $member @var array $statuses */
$statusLabel = fn($s)=>ucwords(str_replace('_',' ',$s));
$badge = ['new_visitor'=>'badge-blue','awaiting_assignment'=>'badge-gold','contact_attempted'=>'badge-gold','contacted'=>'badge-blue','awaiting_response'=>'badge-gold','invited_back'=>'badge-blue','returned'=>'badge-blue','invited_gen12'=>'badge-gold','connected_gen12'=>'badge-blue','became_member'=>'badge-blue','followup_completed'=>'badge-blue','no_response'=>'badge-gold','do_not_contact'=>'badge-gold'];
$outcomeLabel = ['sent'=>'Sent','delivered'=>'Delivered','read'=>'Read','replied'=>'Replied','failed'=>'Failed','no_answer'=>'No answer','wrong_number'=>'Wrong number'];
?>
<section class="page-head card-3d">
    <div><h2><?= e($v['name']) ?></h2><p>Visitor since <?= e(date('d M Y', strtotime($v['visit_date']))) ?> - <?= $v['is_returning']?'Returning':'First-time' ?> visitor</p></div>
    <div class="head-actions">
        <?php if (in_array(\App\Core\Auth::user()['role'] ?? '', ['apostolic_overseer','administration_leader'], true)): ?>
        <?php if (empty($v['tracking_active'])): ?>
        <form method="post" action="<?= e(url('/visitors/'.$v['id'].'/track')) ?>" onsubmit="return confirm('Activate tracking for <?= e($v['name']) ?>?')"><?= csrf_field() ?><button class="btn btn-gold">▶ Activate Tracking</button></form>
        <?php else: ?><span class="badge badge-blue">● Tracking active</span><?php endif; ?>
        <?php endif; ?>
        <?php if (!$member && \App\Core\Auth::can('members')): ?>
            <form method="post" action="<?= e(url('/visitors/'.$v['id'].'/convert')) ?>" onsubmit="return confirm('Convert this visitor to a member record?')">
                <?= csrf_field() ?><button class="btn btn-gold"><?= icon('members') ?> Convert to member</button>
            </form>
        <?php elseif ($member): ?><span class="badge badge-blue">Member: <?= e($member['member_no']) ?></span><?php endif; ?>
    </div>
</section>

<div class="panel-grid">
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Details</h3><p><span class="badge <?= $badge[$v['status']]??'badge-gold' ?>"><?= $statusLabel($v['status']) ?></span></p></div></header>
        <dl class="detail-list">
            <div><dt>Phone</dt><dd><?= e($v['phone'] ?? '-') ?></dd></div>
            <div><dt>WhatsApp</dt><dd><?= e($v['whatsapp_number'] ?? '-') ?></dd></div>
            <div><dt>Email</dt><dd><?= e($v['email'] ?? '-') ?></dd></div>
            <div><dt>Service</dt><dd><?= e($v['service_attended'] ?? '-') ?></dd></div>
            <div><dt>Household</dt><dd><?= $v['household_size'] ? (int)$v['household_size'].' people' : '-' ?></dd></div>
            <div><dt>Children</dt><dd><?= $v['children_accompanying'] ? (int)$v['children_accompanying'] : '-' ?></dd></div>
            <div><dt>Heard via</dt><dd><?= e($v['heard_about'] ?? '-') ?></dd></div>
            <div><dt>Last contact</dt><dd><?= $v['last_contact_at'] ? e(date('d M Y H:i', strtotime($v['last_contact_at']))) : 'Never' ?></dd></div>
            <div><dt>Notes</dt><dd><?= e($v['notes'] ?? '-') ?></dd></div>
        </dl>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Workflow Actions</h3></div></header>
        <form method="post" action="<?= e(url('/visitors/'.$v['id'].'/status')) ?>" class="member-form" style="margin-bottom:14px">
            <?= csrf_field() ?>
            <label class="field"><span>Update status</span>
                <select name="status"><?php foreach($statuses as $s):?><option value="<?= $s ?>" <?= $v['status']===$s?'selected':'' ?>><?= $statusLabel($s) ?></option><?php endforeach;?></select>
            </label>
            <button class="btn btn-primary btn-sm">Update</button>
        </form>
        <form method="post" action="<?= e(url('/visitors/'.$v['id'].'/assign')) ?>" class="member-form" style="margin-bottom:14px">
            <?= csrf_field() ?>
            <label class="field"><span>Follow-up owner</span>
                <select name="assigned_to"><option value="">- Unassigned -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>" <?= (int)$v['assigned_to']===(int)$s['id']?'selected':'' ?>><?= e($s['name']) ?></option><?php endforeach;?></select>
            </label>
            <button class="btn btn-ghost btn-sm">Assign</button>
        </form>
        <form method="post" action="<?= e(url('/visitors/'.$v['id'].'/return')) ?>" class="member-form">
            <?= csrf_field() ?>
            <label class="field"><span>Record return visit</span><input type="date" name="visit_date" value="<?= date('Y-m-d') ?>"></label>
            <button class="btn btn-ghost btn-sm">Record return</button>
        </form>
    </div>
</div>

<div class="panel card-3d" style="margin-top:20px">
    <header class="panel-head"><div><h3>Log Contact</h3><p>Every interaction is recorded - sent ≠ delivered ≠ read ≠ replied</p></div></header>
    <form method="post" action="<?= e(url('/visitors/'.$v['id'].'/contact')) ?>" class="member-form">
        <?= csrf_field() ?>
        <div class="form-grid">
            <label class="field"><span>Channel</span><select name="channel"><?php foreach(['phone','whatsapp','sms','email','visit','other'] as $c):?><option><?= ucfirst($c) ?></option><?php endforeach;?></select></label>
            <label class="field"><span>Outcome</span><select name="outcome"><?php foreach(['sent','delivered','read','replied','failed','no_answer','wrong_number'] as $o):?><option value="<?= $o ?>"><?= $outcomeLabel[$o] ?></option><?php endforeach;?></select></label>
            <label class="field" style="grid-column:span 2"><span>Note</span><input name="note" placeholder="What happened on this contact?"></label>
        </div>
        <button class="btn btn-primary btn-sm">Log contact</button>
    </form>
</div>

<div class="panel-grid" style="margin-top:20px">
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Contact History</h3></div></header>
        <?php if (empty($contacts)): ?><p class="empty-state">No contacts logged yet.</p><?php endif; ?>
        <ul class="timeline-list">
            <?php foreach ($contacts as $c): ?>
                <li><span class="tl-date"><?= e(date('d M', strtotime($c['contacted_at']))) ?></span>
                    <span class="tl-body"><strong><?= e(ucfirst($c['channel'])) ?> - <?= e($outcomeLabel[$c['outcome']] ?? $c['outcome']) ?></strong>
                    <em><?= e($c['note'] ?? '') ?><?= $c['by_name'] ? ' - by ' . e($c['by_name']) : '' ?> - <?= e(date('H:i', strtotime($c['contacted_at']))) ?></em></span></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Visits &amp; Follow-Ups</h3></div></header>
        <p style="font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:8px">Return visits</p>
        <ul class="timeline-list" style="margin-bottom:16px">
            <?php foreach ($visits as $vv): ?><li><span class="tl-date"><?= e(date('d M', strtotime($vv['visit_date']))) ?></span><span class="tl-body"><strong>Attended <?= e($vv['service_attended'] ?? 'service') ?></strong></span></li><?php endforeach; ?>
        </ul>
        <p style="font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:8px">Follow-up tasks</p>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Task</th><th>Due</th><th>Status</th></tr></thead><tbody>
            <?php foreach ($followups as $f): ?><tr><td><?= e($f['description'] ?? 'Follow-up') ?></td><td><?= $f['due_date']?e(date('d M',strtotime($f['due_date']))):'-' ?></td><td><span class="badge badge-gold"><?= e(ucfirst($f['status'])) ?></span></td></tr><?php endforeach; ?>
            <?php if (empty($followups)): ?><tr><td colspan="3" class="empty-state">None.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
</div>
