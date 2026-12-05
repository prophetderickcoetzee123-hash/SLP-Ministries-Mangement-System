<?php /** @var array $member @var array $rows @var array $totals */
$fmt=fn($n)=>'NAD '.number_format((float)$n,2);
$statusBadge=['pending'=>'badge-gold','approved'=>'badge-blue','reversed'=>'badge-gold'];
$types=['tithe'=>'Tithe','offering'=>'Offering','special'=>'Special Seed','contribution'=>'Member Contribution','member_fee'=>'Member Fee','other'=>'Other Income'];
$methods=['cash'=>'Cash','bank'=>'Bank','mobile'=>'Mobile','card'=>'Card','ewallet'=>'eWallet','blue_wallet'=>'Blue Wallet','easy_wallet'=>'Easy Wallet','green_wallet'=>'Green Wallet','other'=>'Other'];
?>
<section class="page-head card-3d">
    <div>
        <h2><?= e($member['name']) ?></h2>
        <p><code><?= e($member['member_no']) ?></code> - Contribution statement - <?= e($member['phone'] ?? '') ?> <?= $member['email'] ? '- '.e($member['email']) : '' ?></p>
    </div>
    <div class="head-actions">
        <button onclick="window.print()" class="btn btn-ghost">🖨 Print</button>
        <a href="<?= e(url('/finance/contributions')) ?>" class="btn btn-ghost">← All members</a>
    </div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($totals['all'])) ?></span><span class="strip-label">Total given (approved)</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($totals['tithe'])) ?></span><span class="strip-label">Tithes</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($totals['offering'])) ?></span><span class="strip-label">Offerings</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt(($totals['special']??0)+($totals['other']??0))) ?></span><span class="strip-label">Special &amp; Other</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= count($rows) ?></span><span class="strip-label">Transactions</span></div>
</section>

<div class="panel card-3d" style="margin-top:16px"><header class="panel-head"><div><h3>Giving History</h3><p>All recorded contributions - pending items excluded from totals</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Receipt</th><th>Date</th><th>Type</th><th>Account</th><th>Method</th><th>Reference</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($rows as $r): ?>
            <tr>
                <td><code><?= e($r['receipt_no']) ?></code></td>
                <td><?= e(date('d M Y',strtotime($r['income_date']))) ?></td>
                <td><?= e($types[$r['income_type']] ?? ucfirst($r['income_type'])) ?></td>
                <td style="font-size:11px"><?= e($r['account_name'] ?? '-') ?></td>
                <td><?= e($methods[$r['method']] ?? $r['method']) ?></td>
                <td style="font-size:12px;color:var(--text-muted)"><?= e($r['reference'] ?? '-') ?></td>
                <td><strong><?= e($fmt($r['amount'])) ?></strong></td>
                <td><span class="badge <?= $statusBadge[$r['status']]??'badge-gold' ?>"><?= e(ucfirst($r['status'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        <?php if(empty($rows)): ?><tr><td colspan="8" class="empty-state" style="text-align:center;padding:30px">No contributions recorded for this member.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>

<p style="font-size:11px;color:var(--text-muted);margin-top:14px">Generated <?= e(date('d M Y H:i')) ?> - Springs of Life Prophetic Ministries - official contribution record. Pending/reversed items are excluded from totals.</p>
