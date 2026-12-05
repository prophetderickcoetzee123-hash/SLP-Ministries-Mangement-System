<?php /** @var array $stats @var array $cases @var array $appointments @var array $staff @var array $members */
$sevBadge=['low'=>'badge-blue','medium'=>'badge-gold','high'=>'badge-gold','critical'=>'badge-gold'];
$stBadge=['open'=>'badge-gold','in_progress'=>'badge-gold','follow_up'=>'badge-gold','closed'=>'badge-blue','reopened'=>'badge-gold'];
?>
<section class="page-head card-3d"><div><h2>Pastoral Care</h2><p>Confidential - restricted to authorised pastoral personnel only</p></div></section>

<?php if($stats['critical']>0): ?><div class="alert alert-danger">⚠ <?= $stats['critical'] ?> critical case(s) need immediate attention.</div><?php endif; ?>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['open'] ?></span><span class="strip-label">Active cases</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['critical'] ?></span><span class="strip-label">Critical</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['appointments_week'] ?></span><span class="strip-label">Appointments (7d)</span></div>
    <div class="strip-card card-3d <?= $stats['followups_due']?'strip-finance':'' ?>"><span class="strip-value"><?= $stats['followups_due'] ?></span><span class="strip-label">Follow-ups due</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['my_cases'] ?></span><span class="strip-label">My cases</span></div>
</section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Care Cases</h3><p>Confidential records - all views logged</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Case</th><th>Member</th><th>Category</th><th>Severity</th><th>Worker</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach($cases as $c): ?>
            <tr><td><code><?= e($c['case_no']) ?></code></td><td><strong><?= e($c['member_name']??'-') ?></strong></td><td><?= e(ucwords(str_replace('_',' ',$c['category']))) ?></td><td><span class="badge <?= $sevBadge[$c['severity']]??'badge-gold' ?>"><?= e(ucfirst($c['severity'])) ?></span></td><td><?= e($c['worker']??'Unassigned') ?></td><td><span class="badge <?= $stBadge[$c['status']]??'badge-gold' ?>"><?= e(ucfirst(str_replace('_',' ',$c['status']))) ?></span></td><td><a href="<?= e(url('/pastoral/case/'.$c['id'])) ?>" class="btn btn-ghost btn-sm">Open</a></td></tr>
        <?php endforeach; ?>
        <?php if(empty($cases)): ?><tr><td colspan="7" class="empty-state">No cases yet.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Open New Case</h3></div></header>
        <form method="post" action="<?= e(url('/pastoral/case')) ?>" class="member-form">
            <?= csrf_field() ?>
            <div class="form-grid">
                <select name="member_id"><option value="">- Member -</option><?php foreach($members as $m):?><option value="<?= (int)$m['id'] ?>"><?= e($m['member_no'].' '.$m['name']) ?></option><?php endforeach;?></select>
                <input name="title" placeholder="Case title *" required>
                <select name="category"><?php foreach(['counselling','prayer_support','crisis','grief','marriage','family','addiction','other'] as $c):?><option value="<?= $c ?>"><?= ucwords(str_replace('_',' ',$c)) ?></option><?php endforeach;?></select>
                <select name="severity"><?php foreach(['low','medium','high','critical'] as $s):?><option value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach;?></select>
                <select name="assigned_to"><option value="">- Assign worker -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select>
                <input type="date" name="follow_up_date" title="Follow-up date">
            </div>
            <button class="btn btn-primary btn-sm" style="margin-top:8px">Open case</button>
        </form>
    </div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Upcoming Appointments</h3></div></header>
    <ul class="timeline-list">
        <?php foreach($appointments as $a): ?>
            <li><span class="tl-date"><?= e(date('d M',strtotime($a['appointment_date']))) ?></span>
                <span class="tl-body"><strong><?= e($a['type']) ?> - <?= e($a['member_name']??'General') ?></strong>
                <em><?= e($a['location']??'') ?><?= $a['notes']?' - '.e(substr($a['notes'],0,60)):'' ?></em></span></li>
        <?php endforeach; ?>
        <?php if(empty($appointments)): ?><li class="empty-state">No appointments.</li><?php endif; ?>
    </ul>
</div>
