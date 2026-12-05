<?php /** @var array $case @var array $notes @var array $appointments @var array $referrals @var array $documents @var array $staff */
$stBadge=['open'=>'badge-gold','in_progress'=>'badge-gold','follow_up'=>'badge-gold','closed'=>'badge-blue','reopened'=>'badge-gold'];
?>
<section class="page-head card-3d">
    <div><h2><?= e($case['case_no']) ?></h2><p><?= e($case['title']) ?> - <?= e($case['member_name']??'General') ?> - <?= e(ucwords(str_replace('_',' ',$case['category']))) ?></p></div>
    <div class="head-actions"><a href="<?= e(url('/pastoral')) ?>" class="btn btn-ghost">← All cases</a></div>
</section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Case Details</h3><p>Opened <?= e(date('d M Y',strtotime($case['opened_at']))) ?><?= $case['worker']?' - '.$case['worker']:'' ?></p></div></header>
        <div class="table-wrap"><table class="matrix-table"><tbody>
            <tr><td>Status</td><td><span class="badge <?= $stBadge[$case['status']]??'badge-gold' ?>"><?= e(ucfirst(str_replace('_',' ',$case['status']))) ?></span></td></tr>
            <tr><td>Severity</td><td><?= e(ucfirst($case['severity'])) ?></td></tr>
            <tr><td>Assigned</td><td><?= e($case['worker']??'Unassigned') ?></td></tr>
            <tr><td>Follow-up</td><td><?= $case['follow_up_date']?e(date('d M Y',strtotime($case['follow_up_date']))):'-' ?></td></tr>
            <tr><td>Opened by</td><td><?= e($case['opener']??'-') ?></td></tr>
        </tbody></table></div>
        <form method="post" action="<?= e(url('/pastoral/case/'.$case['id'].'/update')) ?>" class="member-form" style="margin-top:12px"><?= csrf_field() ?>
            <div class="form-grid">
                <select name="status"><?php foreach(['open','in_progress','follow_up','closed','reopened'] as $s):?><option value="<?= $s ?>" <?= $case['status']===$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option><?php endforeach;?></select>
                <select name="assigned_to"><option value="">- Assign -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>" <?= (int)$case['assigned_to']===(int)$s['id']?'selected':'' ?>><?= e($s['name']) ?></option><?php endforeach;?></select>
                <input type="date" name="follow_up_date" value="<?= e($case['follow_up_date']??'') ?>">
                <button class="btn btn-ghost btn-sm">Update</button>
            </div>
        </form>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Confidential Notes</h3><p>Append-only - every view/change audited</p></div></header>
        <ul class="timeline-list" style="margin-bottom:12px;max-height:280px;overflow-y:auto">
            <?php foreach($notes as $n): ?><li><span class="tl-date"><?= e(date('d M',strtotime($n['created_at']))) ?></span><span class="tl-body"><strong><?= e($n['note']) ?></strong><em><?= e($n['author']??'') ?></em></span></li><?php endforeach; ?>
            <?php if(empty($notes)): ?><li class="empty-state">No notes.</li><?php endif; ?>
        </ul>
        <form method="post" action="<?= e(url('/pastoral/case/'.$case['id'].'/note')) ?>" class="member-form"><?= csrf_field() ?>
            <input name="note" placeholder="Add confidential note..." required style="width:100%;padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px">
            <button class="btn btn-ghost btn-sm" style="margin-top:6px">Add note</button>
        </form>
    </div>
</div>

<div class="panel-grid" style="margin-top:20px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Appointments</h3></div></header>
        <ul class="timeline-list" style="margin-bottom:10px">
            <?php foreach($appointments as $a): ?><li><span class="tl-date"><?= e(date('d M',strtotime($a['appointment_date']))) ?></span><span class="tl-body"><strong><?= e(ucfirst(str_replace('_',' ',$a['type']))) ?></strong><em><?= e($a['location']??'') ?> - <?= e(ucfirst($a['status'])) ?></em></span></li><?php endforeach; ?>
            <?php if(empty($appointments)): ?><li class="empty-state">No appointments.</li><?php endif; ?>
        </ul>
        <form method="post" action="<?= e(url('/pastoral/case/'.$case['id'].'/appointment')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid"><input type="date" name="appointment_date" required><input type="time" name="appointment_time"><select name="type"><?php foreach(['counselling','prayer','check_in','visit','call','other'] as $t):?><option value="<?= $t ?>"><?= ucwords(str_replace('_',' ',$t)) ?></option><?php endforeach;?></select><input name="location" placeholder="Location"><button class="btn btn-ghost btn-sm">Schedule</button></div>
        </form>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Referrals</h3></div></header>
        <ul class="timeline-list" style="margin-bottom:10px">
            <?php foreach($referrals as $r): ?><li><span class="tl-body"><strong><?= e($r['referred_to']) ?></strong><em><?= e(ucfirst($r['status'])) ?><?= $r['reason']?' - '.e(substr($r['reason'],0,60)):'' ?></em></span></li><?php endforeach; ?>
            <?php if(empty($referrals)): ?><li class="empty-state">No referrals.</li><?php endif; ?>
        </ul>
        <form method="post" action="<?= e(url('/pastoral/case/'.$case['id'].'/referral')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid"><input name="referred_to" placeholder="Refer to (department/person)" required><input name="reason" placeholder="Reason"><button class="btn btn-ghost btn-sm">Refer</button></div>
        </form>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Documents</h3><p>Classified attachments - stored in protected directory</p></div></header>
        <ul class="timeline-list" style="margin-bottom:10px">
            <?php foreach($documents as $d): ?><li><span class="tl-body"><strong><?= e($d['filename']) ?></strong><em><span class="badge <?= $d['classification']==='restricted'?'badge-gold':'badge-blue' ?>"><?= e(ucfirst($d['classification'])) ?></span> <?= e(date('d M',strtotime($d['created_at']))) ?></em></span></li><?php endforeach; ?>
            <?php if(empty($documents)): ?><li class="empty-state">No documents.</li><?php endif; ?>
        </ul>
        <form method="post" action="<?= e(url('/pastoral/case/'.$case['id'].'/document')) ?>" enctype="multipart/form-data" class="member-form"><?= csrf_field() ?>
            <div class="form-grid"><input type="file" name="doc" required><select name="classification"><?php foreach(['confidential','restricted','internal'] as $c):?><option value="<?= $c ?>"><?= ucfirst($c) ?></option><?php endforeach;?></select><button class="btn btn-ghost btn-sm">Upload</button></div>
        </form>
    </div>
</div>
