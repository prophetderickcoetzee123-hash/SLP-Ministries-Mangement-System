<?php /** @var array $rows @var array $stats @var int $completion @var string $tab @var array $staff */
$tabs = ['due'=>'Due soon','overdue'=>'Overdue','all'=>'All open','done'=>'Completed'];
$prioBadge = ['low'=>'','normal'=>'','high'=>'badge-gold','urgent'=>'badge-gold'];
?>
<section class="page-head card-3d">
    <div><h2>Follow-Up Centre</h2><p>Assigned follow-ups, escalation and completion tracking</p></div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['due_today'] ?></span><span class="strip-label">Due today</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['overdue'] ?></span><span class="strip-label">Overdue</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['pending'] ?></span><span class="strip-label">Open tasks</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $completion ?>%</span><span class="strip-label">Completion</span><div class="progress-bar"><span style="width:<?= $completion ?>%"></span></div></div>
</section>

<div class="panel card-3d filter-panel">
    <div class="panel-tabs">
        <?php foreach ($tabs as $k=>$lbl): ?><a href="<?= e(url('/follow-up?tab='.$k)) ?>" class="tab-link <?= $tab===$k?'is-active':'' ?>"><?= $lbl ?></a><?php endforeach; ?>
    </div>
</div>

<div class="panel card-3d">
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Person</th><th>Type</th><th>Description / Next action</th><th>Owner</th><th>Due</th><th>Priority</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php if (empty($rows)): ?><tr><td colspan="8" class="empty-state" style="text-align:center;padding:24px">Nothing here.</td></tr><?php endif; ?>
        <?php foreach ($rows as $f):
            $who = $f['visitor_name'] ?? $f['member_name'] ?? ('#' . $f['id']);
            $link = $f['visitor_id'] ? url('/visitors/'.$f['visitor_id']) : ($f['member_id'] ? url('/members/'.$f['member_id']) : '#');
            $overdue = $f['due_date'] && $f['due_date'] < date('Y-m-d') && $f['status'] !== 'completed';
        ?>
            <tr>
                <td><a href="<?= e($link) ?>" style="font-weight:700;color:var(--navy-700)"><?= e($who) ?></a></td>
                <td><?= e(ucwords(str_replace('_',' ',$f['type']))) ?></td>
                <td><?= e($f['description'] ?? '') ?><?= $f['next_action'] ? '<br><em style="font-size:12px;color:var(--text-muted)">Next: '.e($f['next_action']).'</em>' : '' ?></td>
                <td><?= e($f['assignee'] ?? '-') ?></td>
                <td style="<?= $overdue?'color:var(--danger);font-weight:700':'' ?>"><?= $f['due_date'] ? e(date('d M Y', strtotime($f['due_date']))) : '-' ?><?= $overdue?' ⚠':'' ?></td>
                <td><?= $f['priority']!=='normal' ? '<span class="badge badge-gold">'.e(ucfirst($f['priority'])).'</span>' : '-' ?></td>
                <td><span class="badge <?= $f['status']==='completed'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($f['status'])) ?></span></td>
                <td>
                    <form method="post" action="<?= e(url('/follow-up/'.$f['id'].'/update')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="<?= $f['status']==='completed'?'pending':'completed' ?>">
                        <button class="btn btn-ghost btn-sm"><?= $f['status']==='completed'?'Reopen':'Complete' ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
