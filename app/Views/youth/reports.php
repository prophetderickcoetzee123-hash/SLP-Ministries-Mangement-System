<?php /** @var array $stats @var array $by_team @var array $by_status @var array $visitors @var array $followups @var array $monthly @var array $reports @var array $staff */
?>
<section class="page-head card-3d">
    <div><h2>Youth Ministry Reports</h2><p>Youth numbers, visitors, follow-ups &amp; leader submissions</p></div>
    <div class="head-actions"><a href="<?= e(url('/youth')) ?>" class="btn btn-ghost">← Back to Youth</a></div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['youth'] ?></span><span class="strip-label">Registered youth</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['visitors_total'] ?></span><span class="strip-label">Youth visitors</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['first_time'] ?>/<?= $stats['returning'] ?></span><span class="strip-label">First-time / Returning</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['connected'] ?></span><span class="strip-label">Connected to youth</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['followups_open'] ?></span><span class="strip-label">Open follow-ups<?= $stats['followups_overdue']?' ('.$stats['followups_overdue'].' overdue)':'' ?></span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['attendance_month'] ?></span><span class="strip-label">Attendance this month</span></div>
</section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Youth Visitors</h3><p>First-time vs returning - one record, preserved history</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Visit</th><th>Status</th><th></th></tr></thead><tbody>
        <?php foreach ($visitors as $v): ?>
            <tr><td><code><?= e($v['visitor_no']) ?></code></td><td><strong><?= e($v['name']) ?></strong><br><em style="font-size:11px;color:var(--text-muted)"><?= e($v['age_group']??'') ?><?= $v['event_title']?' - '.e($v['event_title']):'' ?></em></td>
            <td><span class="badge <?= $v['visit_type']==='first_time'?'badge-gold':'badge-blue' ?>"><?= e(ucwords(str_replace('_',' ',$v['visit_type']))) ?></span></td>
            <td><?= e(date('d M',strtotime($v['visit_date']))) ?></td>
            <td><form method="post" action="<?= e(url('/youth/visitor-status')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="visitor_id" value="<?= (int)$v['id'] ?>"><select name="status" onchange="this.form.submit()"><?php foreach(['new','contacted','returned','connected','member','no_response','do_not_contact'] as $s):?><option value="<?= $s ?>" <?= $v['status']===$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option><?php endforeach;?></select></form></td></tr>
        <?php endforeach; ?>
        <?php if (empty($visitors)): ?><tr><td colspan="6" class="empty-state">No youth visitors yet.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Youth Follow-Ups</h3><p>Assigned tasks for visitors &amp; members</p></div></header>
        <ul class="timeline-list" style="margin-bottom:12px">
            <?php foreach ($followups as $f): $overdue=$f['due_date']&&$f['due_date']<date('Y-m-d')&&$f['status']==='open'; ?>
                <li><span class="tl-date"><?= $f['due_date']?e(date('d M',strtotime($f['due_date']))):'-' ?></span>
                    <span class="tl-body"><strong><?= e($f['title']) ?></strong><em><?= e($f['visitor_name']??'Youth member') ?> - <?= e($f['assignee']??'Unassigned') ?><?= $overdue?' ⚠ overdue':'' ?> - <span class="badge <?= $f['status']==='completed'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($f['status'])) ?></span></em></span></li>
            <?php endforeach; ?>
            <?php if (empty($followups)): ?><li class="empty-state">No follow-ups.</li><?php endif; ?>
        </ul>
        <form method="post" action="<?= e(url('/youth/follow-up')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid"><input name="title" placeholder="Follow-up task" required><input type="date" name="due_date"><select name="assigned_to"><option value="">- Assignee -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select><button class="btn btn-ghost btn-sm">Add</button></div>
        </form>
    </div>
</div>

<div class="panel-grid" style="margin-top:20px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>By Team</h3></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Team</th><th>Youth</th></tr></thead><tbody>
        <?php foreach ($by_team as $t): ?><tr><td><?= e($t['team']) ?></td><td><?= (int)$t['youth'] ?></td></tr><?php endforeach; ?>
        <?php if (empty($by_team)): ?><tr><td colspan="2" class="empty-state">No teams.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Visitor Status Breakdown</h3></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Status</th><th>Count</th></tr></thead><tbody>
        <?php foreach ($by_status as $s): ?><tr><td><?= e(ucwords(str_replace('_',' ',$s['status']))) ?></td><td><?= (int)$s['total'] ?></td></tr><?php endforeach; ?>
        <?php if (empty($by_status)): ?><tr><td colspan="2" class="empty-state">No visitors.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Monthly Attendance</h3></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Month</th><th>Attendance</th></tr></thead><tbody>
        <?php foreach ($monthly as $m): ?><tr><td><?= e($m['month']) ?></td><td><?= (int)$m['attendance'] ?></td></tr><?php endforeach; ?>
        <?php if (empty($monthly)): ?><tr><td colspan="2" class="empty-state">No attendance yet.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Youth Leader Reports</h3><p>Submitted by youth leaders</p></div></header>
    <ul class="timeline-list">
        <?php foreach ($reports as $r): ?><li><span class="tl-date"><?= e(date('d M',strtotime($r['report_date']))) ?></span><span class="tl-body"><strong><?= e($r['title']) ?></strong><em><?= e(substr($r['summary']??'',0,90)) ?><?= $r['team_name']?' ['.$r['team_name'].']':'' ?><?= $r['by_name']?' - '.$r['by_name']:'' ?></em></span></li><?php endforeach; ?>
        <?php if (empty($reports)): ?><li class="empty-state">No reports submitted yet.</li><?php endif; ?>
    </ul>
    <form method="post" action="<?= e(url('/youth/report')) ?>" class="member-form" style="margin-top:12px"><?= csrf_field() ?>
        <div class="form-grid"><input name="title" placeholder="Report title" required><input type="date" name="report_date" value="<?= date('Y-m-d') ?>"><input name="metrics" placeholder="Key numbers"><button class="btn btn-primary btn-sm">Submit report</button></div>
        <input name="summary" placeholder="Summary" style="margin-top:8px;width:100%;padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px">
    </form>
</div>
