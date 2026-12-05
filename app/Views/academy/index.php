<?php /** @var array $learners @var array $stats @var int $inactCount @var int $inactDays @var array $levels @var bool $canManage @var bool $isMember */
?>
<section class="page-head card-3d">
    <div><h2>GEN12 Academy</h2><p>Discipleship &amp; Leadership - five levels, verified progress, certified completion</p></div>
    <div class="head-actions">
        <?php if (!$isMember): ?><a href="<?= e(url('/academy/tracking')) ?>" class="btn btn-ghost">Student tracking</a><?php endif; ?>
        <?php if ($canManage): ?><a href="<?= e(url('/academy/manage')) ?>" class="btn btn-ghost"><?= icon('settings') ?> Manage curriculum</a><?php endif; ?>
        <?php if ($canManage): ?><a href="<?= e(url('/academy/progression-queue')) ?>" class="btn btn-gold">Progression approvals<?= $stats['ready'] ? " ({$stats['ready']})" : '' ?></a><?php endif; ?>
    </div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['total'] ?></span><span class="strip-label">Learners</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['active'] ?></span><span class="strip-label">Active</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['completed'] ?></span><span class="strip-label">Completed</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['ready'] ?></span><span class="strip-label">Ready to progress</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['certs_pending'] ?></span><span class="strip-label">Certificates pending</span></div>
    <div class="strip-card card-3d <?= $inactCount ? 'strip-finance' : '' ?>"><span class="strip-value"><?= $inactCount ?></span><span class="strip-label">Inactive (>{$inactDays}d)</span></div>
</section>

<?php if (!empty($levels)): ?>
<div class="panel card-3d" style="padding:16px 20px;margin-bottom:20px">
    <div style="display:flex;gap:14px;flex-wrap:wrap">
        <?php foreach ($levels as $lv): ?>
            <div style="flex:1;min-width:150px;background:var(--blue-100);border-radius:12px;padding:12px 14px">
                <strong style="font-size:12px;color:var(--navy-700)">LEVEL <?= (int)$lv['level_no'] ?></strong><br>
                <span style="font-size:13.5px;font-weight:700;color:var(--navy-800)"><?= e($lv['name']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="panel card-3d">
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Learner ID</th><th>Member</th><th>Level</th><th>Course</th><th>Progress</th><th>Status</th><th>Last activity</th><th></th></tr></thead>
        <tbody>
        <?php if (empty($learners)): ?><tr><td colspan="8" class="empty-state" style="text-align:center;padding:24px">No learner profiles yet - enrol members to begin.</td></tr><?php endif; ?>
        <?php foreach ($learners as $l):
            $last = $l['last_learning_at'] ? $l['last_learning_at'] : $l['enrolled_at'];
            $days = $last ? (int)((time()-strtotime($last))/86400) : null;
            $inactive = $days !== null && $days > $inactDays && $l['status'] !== 'completed';
        ?>
            <tr>
                <td><code><?= e($l['learner_no'] ?? 'LRN-'.str_pad((string)$l['member_id'],4,'0',STR_PAD_LEFT)) ?></code></td>
                <td><strong><?= e($l['member_name']) ?></strong><br><span style="font-size:12px;color:var(--text-muted)"><?= e($l['group_name'] ?? 'No group') ?></span></td>
                <td>L<?= (int)$l['academy_level'] ?> <?= $l['level_name'] ?? '' ?></td>
                <td><?= e($l['current_course'] ?? '-') ?></td>
                <td style="min-width:120px"><div class="progress-bar"><span style="width:<?= (int)$l['progress_pct'] ?>%"></span></div><span style="font-size:11px;color:var(--text-muted)"><?= (int)$l['progress_pct'] ?>%</span></td>
                <td><span class="badge <?= $l['status']==='completed'?'badge-blue':($inactive?'badge-gold':'badge-blue') ?>"><?= e(ucfirst(str_replace('_',' ',$l['status']))) ?><?= $inactive?' ⚠':'' ?></span></td>
                <td style="font-size:12px"><?= $last ? e(date('d M',strtotime($last))) : '-' ?><?= $days!==null?'<br><em>'.$days.'d ago</em>':'' ?></td>
                <td><a href="<?= e(url('/academy/learner/'.$l['member_id'])) ?>" class="btn btn-ghost btn-sm">Profile</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
