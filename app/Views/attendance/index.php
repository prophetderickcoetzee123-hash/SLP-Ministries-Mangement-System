<?php /** @var array $stats @var array $charts @var array $sessions @var array $members @var array $groups @var array $categories */
$catBadge=['sunday_service'=>'badge-blue','tuesday_prayer'=>'badge-blue','gen12'=>'badge-blue','academy'=>'badge-blue','leadership_meeting'=>'badge-blue','sunday_school'=>'badge-blue','youth'=>'badge-blue','outreach'=>'badge-blue','special_event'=>'badge-gold'];
?>
<section class="page-head card-3d">
    <div><h2>Church Attendance</h2><p>Central register - present / absent / excused / late / guest - unmarked ≠ absent</p></div>
    <div class="head-actions"><a href="<?= e(url('/attendance/export')) ?>" class="btn btn-ghost">Export CSV</a></div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['today'] ?></span><span class="strip-label">Present today</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['week'] ?></span><span class="strip-label">This week</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['month'] ?></span><span class="strip-label">This month</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['guests'] ?></span><span class="strip-label">Guest records</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['sessions'] ?></span><span class="strip-label">Sessions</span></div>
    <div class="strip-card card-3d <?= $stats['declining']?'strip-finance':'' ?>"><span class="strip-value"><?= $stats['declining'] ?></span><span class="strip-label">Declining attendance</span></div>
</section>

<div class="panel card-3d" style="margin-bottom:20px"><header class="panel-head"><div><h3>Record Attendance</h3><p>Pick a session, mark members - unmarked members stay "not recorded"</p></div></header>
    <form method="post" action="<?= e(url('/attendance/session')) ?>" class="member-form">
        <?= csrf_field() ?>
        <div class="form-grid" style="margin-bottom:14px">
            <select name="category" id="attCat"><?php foreach($categories as $k=>$lbl):?><option value="<?= $k ?>"><?= e($lbl) ?></option><?php endforeach;?></select>
            <input type="date" name="session_date" value="<?= date('Y-m-d') ?>">
            <select name="group_id" id="attGroup"><option value="">- Group (for GEN12) -</option><?php foreach($groups as $g):?><option value="<?= (int)$g['id'] ?>"><?= e($g['name']) ?></option><?php endforeach;?></select>
            <input name="title" placeholder="Session title (optional)">
        </div>
        <div class="table-wrap" style="max-height:420px;overflow-y:auto"><table class="matrix-table">
            <thead><tr><th>Member</th><th>ID</th><th>Group</th><th>Present</th><th>Late</th><th>Excused</th><th>Absent</th><th>Guest</th></tr></thead>
            <tbody>
            <?php foreach ($members as $m): ?>
                <tr>
                    <td><strong><?= e($m['name']) ?></strong></td><td><code><?= e($m['member_no']) ?></code></td><td><?= e($m['gen12_group_id']??'-') ?></td>
                    <td><input type="radio" name="members[<?= (int)$m['id'] ?>]" value="present" checked></td>
                    <td><input type="radio" name="members[<?= (int)$m['id'] ?>]" value="late"></td>
                    <td><input type="radio" name="members[<?= (int)$m['id'] ?>]" value="excused"></td>
                    <td><input type="radio" name="members[<?= (int)$m['id'] ?>]" value="absent"></td>
                    <td><input type="radio" name="members[<?= (int)$m['id'] ?>]" value="guest"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <button class="btn btn-primary" style="margin-top:14px">Save attendance</button>
    </form>
</div>

<div class="panel card-3d"><header class="panel-head"><div><h3>Sessions</h3><p>Past registers - corrections logged to audit</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Date</th><th>Category</th><th>Session</th><th>Group</th><th>Present</th><th>Total marked</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($sessions as $s): ?>
            <tr><td><?= e(date('d M Y',strtotime($s['session_date']))) ?></td><td><span class="badge <?= $catBadge[$s['category']]??'badge-blue' ?>"><?= e(ucwords(str_replace('_',' ',$s['category']))) ?></span></td><td><?= e($s['title']??'-') ?></td><td><?= e($s['group_name']??'-') ?></td><td><strong><?= (int)$s['present_count'] ?></strong></td><td><?= (int)$s['total_count'] ?></td><td><span class="badge <?= $s['status']==='cancelled'?'badge-gold':'badge-blue' ?>"><?= e(ucfirst($s['status'])) ?></span></td></tr>
        <?php endforeach; ?>
        <?php if (empty($sessions)): ?><tr><td colspan="7" class="empty-state">No sessions recorded yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
