<?php /** @var array $member @var array $rows @var array $byType @var float $total */
$fmt=fn($n)=>'N$ '.number_format((float)$n,2);
?>
<section class="page-head card-3d"><div><h2>My Giving</h2><p><?= e($member['member_no']) ?> - <?= e($member['name']) ?> - your own records only</p></div><div class="head-actions"><a href="<?= e(url('/my-portal')) ?>" class="btn btn-ghost btn-sm">← Portal</a> <button onclick="window.print()" class="btn btn-primary btn-sm">Print statement</button></div></section>
<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($total)) ?></span><span class="strip-label">Total giving</span></div>
    <?php foreach($byType as $t=>$v): ?><div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($v)) ?></span><span class="strip-label"><?= e(ucfirst($t)) ?></span></div><?php endforeach; ?>
</section>
<div class="panel card-3d"><header class="panel-head"><div><h3>Giving History</h3><p>Approved records only</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Method</th><th>Receipt</th></tr></thead>
        <tbody>
        <?php foreach($rows as $r): ?><tr><td><?= e($r['income_date']) ?></td><td><?= e(ucfirst($r['income_type'])) ?></td><td><strong><?= e($fmt($r['amount'])) ?></strong></td><td><?= e(ucfirst($r['method'])) ?></td><td><code><?= e($r['receipt_no']) ?></code></td></tr><?php endforeach; ?>
        <?php if(empty($rows)): ?><tr><td colspan="5" class="empty-state">No giving recorded yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
