<?php /** @var array $requests */
?>
<section class="page-head card-3d"><div><h2>Progression Approvals</h2><p>Learners who completed 100% of required work - verify before promoting</p></div></section>
<div class="panel card-3d"><div class="table-wrap"><table class="matrix-table">
    <thead><tr><th>Learner</th><th>Member ID</th><th>Progression</th><th>Requested by</th><th>Date</th><th>Decision</th></tr></thead>
    <tbody>
    <?php if (empty($requests)): ?><tr><td colspan="6" class="empty-state" style="text-align:center;padding:24px">No pending progression requests.</td></tr><?php endif; ?>
    <?php foreach ($requests as $r): ?>
        <tr>
            <td><strong><?= e($r['member_name']) ?></strong></td>
            <td><code><?= e($r['member_no']) ?></code></td>
            <td>Level <?= (int)$r['from_level'] ?> → <strong>Level <?= (int)$r['to_level'] ?></strong></td>
            <td><?= e($r['requester'] ?? '-') ?></td>
            <td><?= e(date('d M Y', strtotime($r['created_at']))) ?></td>
            <td>
                <form method="post" action="<?= e(url('/academy/progression/'.$r['id'].'/decide')) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="decision" value="approved"><button class="btn btn-primary btn-sm">Approve</button>
                </form>
                <form method="post" action="<?= e(url('/academy/progression/'.$r['id'].'/decide')) ?>" class="inline-form" style="margin-left:6px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="decision" value="rejected"><button class="btn btn-ghost btn-sm">Reject</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
