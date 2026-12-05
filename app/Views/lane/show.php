<?php /** @var string $lane @var string $label @var array $stats @var array $extra @var array $tasks @var array $shifts @var array $reports @var array $staff */
$actionBadge=['open'=>'badge-gold','in_progress'=>'badge-gold','completed'=>'badge-blue','cancelled'=>'badge-gold'];
$shiftBadge=['scheduled'=>'badge-gold','attended'=>'badge-blue','missed'=>'badge-gold','excused'=>'badge-blue'];
$extraLabels=[
 'hospitality'=>['greeters_scheduled'=>'Greeters scheduled','services_upcoming'=>'Upcoming services'],
 'care'=>['followups_pending'=>'Follow-ups pending','followups_overdue'=>'Follow-ups overdue','visitors_open'=>'Open visitor cases'],
 'administration'=>['members_total'=>'Active members','users_active'=>'Active user accounts','pending_approvals'=>'Pending approvals'],
 'outreach'=>['activities_month'=>'Activities this month','new_connections'=>'New connections','reached_total'=>'People reached'],
];
$ex = $extraLabels[$lane] ?? [];
?>
<section class="page-head card-3d"><div><h2><?= e($label) ?></h2><p>Independent lane dashboard - scoped to authorized records only</p></div></section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['tasks_open'] ?></span><span class="strip-label">Open tasks<?= $stats['tasks_overdue']?' ('.$stats['tasks_overdue'].' overdue)':'' ?></span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['tasks_done'] ?></span><span class="strip-label">Completed</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['shifts_week'] ?></span><span class="strip-label">Shifts (7d)</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['reports'] ?></span><span class="strip-label">Reports filed</span></div>
    <?php foreach ($extra as $k=>$v): if(isset($ex[$k])): ?>
        <div class="strip-card card-3d"><span class="strip-value"><?= (int)$v ?></span><span class="strip-label"><?= e($ex[$k]) ?></span></div>
    <?php endif; endforeach; ?>
</section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Tasks</h3><p>Lane task allocation &amp; deadlines</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Task</th><th>Assignee</th><th>Due</th><th>Priority</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach ($tasks as $t): $overdue=$t['due_date']&&$t['due_date']<date('Y-m-d')&&!in_array($t['status'],['completed','cancelled']); ?>
            <tr>
                <td><strong><?= e($t['title']) ?></strong><?= $t['description']?'<br><em style="font-size:11px;color:var(--text-muted)">'.e(substr($t['description'],0,70)).'</em>':'' ?></td>
                <td><?= e($t['assignee']??'-') ?></td>
                <td style="<?= $overdue?'color:var(--danger);font-weight:700':'' ?>"><?= $t['due_date']?e(date('d M',strtotime($t['due_date']))):'-' ?><?= $overdue?' ⚠':'' ?></td>
                <td><?= $t['priority']!=='normal'?'<span class="badge badge-gold">'.e(ucfirst($t['priority'])).'</span>':'-' ?></td>
                <td><span class="badge <?= $actionBadge[$t['status']]??'badge-gold' ?>"><?= e(ucfirst(str_replace('_',' ',$t['status']))) ?></span></td>
                <td><form method="post" action="<?= e(url('/'.$lane.'/task')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="title" value="<?= e($t['title']) ?>"><input type="hidden" name="description" value="<?= e($t['description']??'') ?>"><input type="hidden" name="assigned_to" value="<?= (int)($t['assigned_to']??0) ?>"><input type="hidden" name="due_date" value="<?= e($t['due_date']??'') ?>"><input type="hidden" name="priority" value="<?= e($t['priority']) ?>"><input type="hidden" name="status" value="<?= $t['status']==='completed'?'open':'completed' ?>"><button class="btn btn-ghost btn-sm"><?= $t['status']==='completed'?'Reopen':'Done' ?></button></form></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($tasks)): ?><tr><td colspan="6" class="empty-state">No tasks yet.</td></tr><?php endif; ?>
        </tbody></table></div>
        <form method="post" action="<?= e(url('/'.$lane.'/task')) ?>" class="member-form" style="margin-top:14px"><?= csrf_field() ?>
            <div class="form-grid">
                <input name="title" placeholder="New task" required>
                <select name="assigned_to"><option value="">- Assignee -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select>
                <input type="date" name="due_date"><select name="priority"><?php foreach(['low','normal','high','urgent'] as $p):?><option value="<?= $p ?>"><?= ucfirst($p) ?></option><?php endforeach;?></select>
                <button class="btn btn-primary btn-sm">Add task</button>
            </div>
        </form>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Schedule &amp; Team</h3><p>Shifts, rosters &amp; attendance</p></div></header>
        <ul class="timeline-list" style="margin-bottom:14px">
            <?php foreach (array_slice($shifts,0,8) as $s): ?>
                <li><span class="tl-date"><?= e(date('d M',strtotime($s['shift_date']))) ?></span>
                    <span class="tl-body"><strong><?= e($s['role'] ?? 'Shift') ?> - <?= e($s['person'] ?? $s['person_name'] ?? 'TBD') ?></strong>
                    <em><span class="badge <?= $shiftBadge[$s['status']]??'badge-gold' ?>"><?= e(ucfirst($s['status'])) ?></span></em></span></li>
            <?php endforeach; ?>
            <?php if (empty($shifts)): ?><li class="empty-state">No shifts scheduled.</li><?php endif; ?>
        </ul>
        <form method="post" action="<?= e(url('/'.$lane.'/shift')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid">
                <input type="date" name="shift_date" required>
                <input name="person_name" placeholder="Person / team member">
                <input name="role" placeholder="Role (greeter, usher...)">
                <button class="btn btn-ghost btn-sm">Schedule</button>
            </div>
        </form>
    </div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Activity Reports</h3><p>Weekly lane reports &amp; feedback</p></div></header>
    <ul class="timeline-list" style="margin-bottom:14px">
        <?php foreach ($reports as $r): ?>
            <li><span class="tl-date"><?= e(date('d M',strtotime($r['report_date']))) ?></span>
                <span class="tl-body"><strong><?= e($r['title']) ?></strong>
                <em><?= e(substr($r['summary']??'',0,100)) ?><?= $r['by_name']?' - '.$r['by_name']:'' ?></em></span></li>
        <?php endforeach; ?>
        <?php if (empty($reports)): ?><li class="empty-state">No reports filed.</li><?php endif; ?>
    </ul>
    <form method="post" action="<?= e(url('/'.$lane.'/report')) ?>" class="member-form"><?= csrf_field() ?>
        <div class="form-grid">
            <input type="date" name="report_date" value="<?= date('Y-m-d') ?>">
            <input name="title" placeholder="Report title" required>
            <input name="metrics" placeholder="Key numbers (e.g. 45 visitors, 12 follow-ups)">
            <button class="btn btn-primary btn-sm">File report</button>
        </div>
        <input name="summary" placeholder="Summary / notes" style="margin-top:8px;width:100%;padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px">
    </form>
</div>
