<?php /** @var array $stats @var array $charts @var array $positions @var array $appointments @var array $meetings @var array $actions @var array $staff @var bool $canManage */
$actionBadge=['open'=>'badge-gold','in_progress'=>'badge-gold','completed'=>'badge-blue','cancelled'=>'badge-gold'];
?>
<section class="page-head card-3d">
    <div><h2>Main Leadership Centre</h2><p>Overall church leadership + operational Academy management</p></div>
    <div class="head-actions">
        <?php if ($canManage): ?><a href="<?= e(url('/academy/manage')) ?>" class="btn btn-gold">Academy management</a><?php endif; ?>
        <a href="<?= e(url('/leadership/development')) ?>" class="btn btn-ghost">Leadership development</a>
    </div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['members'] ?></span><span class="strip-label">Church members</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['appointments'] ?>/<?= $stats['positions'] ?></span><span class="strip-label">Leadership posts filled</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['lanes_active'] ?></span><span class="strip-label">Active lanes</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['academy_enrolments'] ?></span><span class="strip-label">Academy enrolments</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['academy_rate'] ?>%</span><span class="strip-label">Academy completion</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['needs_dev'] ?></span><span class="strip-label">Need development</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['meetings_upcoming'] ?></span><span class="strip-label">Meetings scheduled</span></div>
    <div class="strip-card card-3d <?= $stats['actions_overdue']?'strip-finance':'' ?>"><span class="strip-value"><?= $stats['actions_open'] ?></span><span class="strip-label">Open actions<?= $stats['actions_overdue']?' ('.$stats['actions_overdue'].' overdue)':'' ?></span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['progressions_pending'] ?></span><span class="strip-label">Progression approvals</span></div>
</section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Leadership Positions</h3><p><?= count($positions) ?> active posts</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Position</th><th>Lane</th><th>Holder</th><th></th></tr></thead><tbody>
        <?php foreach ($positions as $p): ?>
            <tr><td><strong><?= e($p['title']) ?></strong></td><td><?= e($p['lane_name'] ?? '-') ?></td><td><?= (int)$p['holders'] > 0 ? '<span class="badge badge-blue">'.(int)$p['holders'].' holder(s)</span>' : '<span class="badge badge-gold">Vacant</span>' ?></td>
            <td><?php if ($canManage): ?><form method="post" action="<?= e(url('/leadership/appoint')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="position_id" value="<?= (int)$p['id'] ?>"><select name="user_id" style="padding:4px 8px;border-radius:8px;border:1px solid rgba(145,169,231,.5);font-size:12px"><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select><button class="btn btn-ghost btn-sm">Appoint</button></form><?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if ($canManage): ?><tr><td colspan="4"><form method="post" action="<?= e(url('/leadership/position')) ?>" class="member-form"><?= csrf_field() ?><div class="form-grid" style="grid-template-columns:2fr 1fr auto"><input name="title" placeholder="New position title" required><input name="description" placeholder="Description"><button class="btn btn-primary btn-sm">Add position</button></div></form></td></tr><?php endif; ?>
        </tbody></table></div>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Upcoming Meetings</h3><p>Leadership meetings &amp; agenda</p></div></header>
        <ul class="timeline-list">
            <?php foreach ($meetings as $m): if ($m['status'] !== 'scheduled' || $m['meeting_date'] < date('Y-m-d')) continue; ?>
                <li><span class="tl-date"><?= e(date('d M', strtotime($m['meeting_date']))) ?></span>
                    <span class="tl-body"><strong><?= e($m['title']) ?></strong><em><?= e($m['venue'] ?? '') ?><?= $m['meeting_time'] ? ' - '.e(substr($m['meeting_time'],0,5)) : '' ?><?= $m['organizer'] ? ' - '.$m['organizer'] : '' ?></em></span></li>
            <?php endforeach; ?>
            <?php if (empty(array_filter($meetings, fn($m)=>$m['status']==='scheduled' && $m['meeting_date']>=date('Y-m-d')))): ?><li class="empty-state">No upcoming meetings.</li><?php endif; ?>
        </ul>
        <?php if ($canManage): ?>
        <form method="post" action="<?= e(url('/leadership/meeting')) ?>" class="member-form" style="margin-top:12px"><?= csrf_field() ?>
            <div class="form-grid"><input name="title" placeholder="Meeting title" required><input type="date" name="meeting_date" required><input name="venue" placeholder="Venue"><button class="btn btn-ghost btn-sm">Schedule</button></div>
        </form><?php endif; ?>
    </div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Action Items &amp; Accountability</h3><p>Assigned tasks across leadership</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Action</th><th>Assignee</th><th>Due</th><th>Priority</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($actions as $a): $overdue = $a['due_date'] && $a['due_date'] < date('Y-m-d') && !in_array($a['status'],['completed','cancelled']); ?>
            <tr>
                <td><strong><?= e($a['title']) ?></strong><?= $a['meeting_title'] ? '<br><em style="font-size:11px;color:var(--text-muted)">'.e($a['meeting_title']).'</em>' : '' ?></td>
                <td><?= e($a['assignee'] ?? '-') ?></td>
                <td style="<?= $overdue?'color:var(--danger);font-weight:700':'' ?>"><?= $a['due_date'] ? e(date('d M Y',strtotime($a['due_date']))) : '-' ?><?= $overdue?' ⚠':'' ?></td>
                <td><?= $a['priority']!=='normal' ? '<span class="badge badge-gold">'.e(ucfirst($a['priority'])).'</span>' : '-' ?></td>
                <td><span class="badge <?= $actionBadge[$a['status']] ?? 'badge-gold' ?>"><?= e(ucfirst(str_replace('_',' ',$a['status']))) ?></span></td>
                <td><?php if ($canManage): ?><form method="post" action="<?= e(url('/leadership/action')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action_id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="title" value="<?= e($a['title']) ?>"><input type="hidden" name="description" value="<?= e($a['description']??'') ?>"><input type="hidden" name="assigned_to" value="<?= (int)($a['assigned_to']??0) ?>"><input type="hidden" name="due_date" value="<?= e($a['due_date']??'') ?>"><input type="hidden" name="priority" value="<?= e($a['priority']) ?>"><input type="hidden" name="status" value="<?= $a['status']==='completed'?'open':'completed' ?>"><button class="btn btn-ghost btn-sm"><?= $a['status']==='completed'?'Reopen':'Done' ?></button></form><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($actions)): ?><tr><td colspan="6" class="empty-state">No action items.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
    <?php if ($canManage): ?>
    <form method="post" action="<?= e(url('/leadership/action')) ?>" class="member-form" style="margin-top:14px"><?= csrf_field() ?>
        <div class="form-grid">
            <input name="title" placeholder="New action item" required>
            <select name="assigned_to"><option value="">- Assignee -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select>
            <input type="date" name="due_date"><select name="priority"><?php foreach(['low','normal','high','urgent'] as $p):?><option value="<?= $p ?>"><?= ucfirst($p) ?></option><?php endforeach;?></select>
            <button class="btn btn-primary btn-sm">Add action</button>
        </div>
    </form><?php endif; ?>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Recent Leadership Activity</h3><p>Audit trail - visible to Overseer &amp; leadership</p></div></header>
    <ul class="timeline-list">
        <?php foreach ($charts['activity'] as $a): ?>
            <li><span class="tl-date"><?= e(date('d M',strtotime($a['created_at']))) ?></span>
                <span class="tl-body"><strong><?= e(ucwords(str_replace('_',' ',$a['action']))) ?></strong>
                <em><?= e($a['description'] ?? '') ?><?= $a['user_name'] ? ' - '.$a['user_name'] : '' ?></em></span></li>
        <?php endforeach; ?>
        <?php if (empty($charts['activity'])): ?><li class="empty-state">No recent activity.</li><?php endif; ?>
    </ul>
</div>

<div class="panel-grid" style="margin-top:20px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Leadership Accountability</h3><p>Actions completed � overdue � monthly report status</p></div></header>
        <div class="table-wrap"><table class="matrix-table">
            <thead><tr><th>Leader</th><th>Actions done</th><th>Total</th><th>Overdue</th><th>This month</th><th>Last month</th><th>Report</th></tr></thead>
            <tbody>
            <?php foreach (($performance ?? []) as $p): ?>
                <tr><td><strong><?= e($p['name']) ?></strong><br><em style="font-size:11px;color:var(--text-muted)"><?= e(ucfirst(str_replace('_',' ',$p['role']))) ?></em></td>
                    <td><?= (int)$p['actions_done'] ?>/<?= (int)$p['actions_total'] ?></td>
                    <td><?= $p['actions_total']?round($p['actions_done']/$p['actions_total']*100):0 ?>%</td>
                    <td style="<?= $p['overdue']?'color:var(--danger);font-weight:700':'' ?>"><?= (int)$p['overdue'] ?></td>
                    <td><?= (int)$p['done_this_month'] ?></td><td><?= (int)$p['done_last_month'] ?></td><td><?= $p['report_this_month']?'<span class="badge badge-blue">Submitted</span>':'<span class="badge badge-gold">Missing</span>' ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Submit Weekly Report</h3><p>Actions auto-counted from your assignments</p></div></header>
        <form method="post" action="<?= e(url('/leadership/report')) ?>" class="member-form"><?= csrf_field() ?>
            <textarea name="summary" rows="4" placeholder="What did you accomplish this month? Key wins, challenges, prayer points�" style="width:100%;padding:10px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px"></textarea>
            <input type="number" name="meetings_attended" min="0" placeholder="Meetings attended this month" style="margin-top:8px;width:100%;padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px">
            <button class="btn btn-primary btn-sm" style="margin-top:10px">Submit <?= e(date('W')) ?> report</button>
        </form>
        <hr style="margin:14px 0;border:none;border-top:1px solid rgba(145,169,231,.2)">
        <h4 style="font-size:13px;margin-bottom:8px">Recent reports</h4>
        <ul class="timeline-list">
            <?php foreach (($reports ?? []) as $r): ?>
                <li><span class="tl-date"><?= e($r['report_month']) ?></span><span class="tl-body"><strong><?= e($r['leader_name']) ?></strong><em><?= (int)$r['actions_completed'] ?>/<?= (int)$r['actions_total'] ?> actions � <?= e(ucfirst($r['status'])) ?></em></span></li>
            <?php endforeach; ?>
            <?php if (empty($reports)): ?><li class="empty-state">No reports yet.</li><?php endif; ?>
        </ul>
    </div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Leader Directory</h3><p>Edit names &amp; titles � greetings and profiles update automatically</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Name</th><th>Title</th><th>Role</th><th></th></tr></thead>
        <tbody>
        <?php foreach (($performance ?? []) as $p): ?>
            <tr><form method="post" action="<?= e(url('/leadership/leader')) ?>"><?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int)$p['id'] ?>">
                <td><input name="name" value="<?= e($p['name']) ?>" style="width:160px;padding:6px 8px;border:1px solid rgba(145,169,231,.5);border-radius:8px"></td>
                <td><input name="title" value="<?= e($p['title']??'') ?>" placeholder="Elder, Pastor�" style="width:130px;padding:6px 8px;border:1px solid rgba(145,169,231,.5);border-radius:8px"></td>
                <td style="font-size:12px"><?= e(ucfirst(str_replace('_',' ',$p['role']))) ?></td>
                <td><button class="btn btn-ghost btn-sm">Save</button></td>
            </form></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
