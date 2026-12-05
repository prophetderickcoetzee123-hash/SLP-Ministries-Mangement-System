<?php /** @var array $dev */
?>
<section class="page-head card-3d"><div><h2>Leadership Development</h2><p>Every leader's Academy progress - who needs development support</p></div></section>
<div class="panel card-3d"><div class="table-wrap"><table class="matrix-table">
    <thead><tr><th>Leader</th><th>Role</th><th>Academy level</th><th>Progress</th><th>Status</th><th>Last learning</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($dev as $d): $lp = $d['learner']; $needs = !$lp || (int)$lp['progress_pct'] < 50 || ($lp['last_learning_at'] && strtotime($lp['last_learning_at']) < strtotime('-30 days')); ?>
        <tr>
            <td><strong><?= e($d['user']['name']) ?></strong></td>
            <td><span class="badge badge-blue"><?= e(ucwords(str_replace('_',' ',$d['user']['role']))) ?></span></td>
            <td><?= $lp ? 'L'.(int)$lp['academy_level'] : '-' ?></td>
            <td><?php if ($lp): ?><div class="progress-bar" style="width:80px;display:inline-block;vertical-align:middle"><span style="width:<?= (int)$lp['progress_pct'] ?>%"></span></div> <?= (int)$lp['progress_pct'] ?>%<?php else: ?>-<?php endif; ?></td>
            <td><?= $lp ? '<span class="badge '.($needs?'badge-gold':'badge-blue').'">'.e(ucfirst(str_replace('_',' ',$lp['status']))).'</span>' : '<span class="badge badge-gold">Not enrolled</span>' ?><?= $needs?' ⚠':'' ?></td>
            <td style="font-size:12px"><?= $lp && $lp['last_learning_at'] ? e(date('d M Y',strtotime($lp['last_learning_at']))) : '-' ?></td>
            <td><?php if ($d['member_id']): ?><a href="<?= e(url('/academy/learner/'.$d['member_id'])) ?>" class="btn btn-ghost btn-sm">Academy profile</a><?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
