<?php /** @var array $pending */
$cfg = require BASE_PATH . '/config/config.php';
$appName = $cfg['app']['short'] ?? 'Springs of Life';
?>
<section class="page-head card-3d"><div><h2>Enrollment Approvals</h2><p>Students waiting for Academy enrolment - only Overseer &amp; Admin can approve or decline</p></div>
<div class="head-actions"><a href="<?= e(url('/enroll')) ?>" class="btn btn-ghost" target="_blank">🔗 Public enrol link</a><a href="<?= e(url('/academy')) ?>" class="btn btn-ghost">← Academy</a></div></section>
<div class="panel card-3d" style="padding:20px">
    <?php if(empty($pending)): ?><p class="empty-state">No pending enrolments - all caught up.</p><?php else: ?>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Student</th><th>Member No</th><th>GEN12 Group</th><th>Leader</th><th>Phone</th><th>Requested</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach($pending as $p):
            $hasLeader = !empty($p['leader_id']);
        ?>
            <tr>
                <td><strong><?= e($p['member_name']) ?></strong></td>
                <td><code><?= e($p['member_no']) ?></code></td>
                <td><?= $p['group_name'] ? e($p['group_name']) : '<span class="badge badge-gold">⚠ No GEN12 group</span>' ?></td>
                <td><?= $hasLeader ? e($p['leader_name'] ?? 'Leader #'.$p['leader_id']) : '<span class="badge badge-gold">⚠ No leader</span>' ?></td>
                <td><?= e($p['phone']??'-') ?></td>
                <td><?= e($p['enrolled_at']?date('d M H:i',strtotime($p['enrolled_at'])):'-') ?></td>
                <td style="white-space:nowrap">
                    <form method="post" action="<?= e(url('/academy/enroll/'.$p['member_id'].'/approve')) ?>" class="inline-form" onsubmit="return confirm('Approve enrolment for <?= e($p['member_name']) ?>? Login details will be sent to the student.')"><?= csrf_field() ?><button class="btn btn-primary" style="font-size:14px;padding:9px 18px">✔ APPROVE</button></form>
                    <form method="post" action="<?= e(url('/academy/enroll/'.$p['member_id'].'/decline')) ?>" class="inline-form" style="margin-left:6px" onsubmit="return confirm('Decline enrolment for <?= e($p['member_name']) ?>?')"><?= csrf_field() ?><button class="btn btn-ghost" style="font-size:14px;padding:9px 18px;color:#b3342c;border-color:#b3342c">✖ DECLINE</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
