<?php /** @var array $accounts @var array $totals @var string $from @var string $to @var array $journal */
$fmt=fn($n)=>'NAD '.number_format((float)$n,2);
$typeBadge=['asset'=>'badge-blue','liability'=>'badge-gold','equity'=>'badge-gold','income'=>'badge-blue','expense'=>'badge-gold'];
?>
<section class="page-head card-3d">
    <div><h2>General Ledger</h2><p>Chart of accounts - trial balance - journal entries - <?= e(date('d M Y',strtotime($from))) ?> - <?= e(date('d M Y',strtotime($to))) ?></p></div>
    <div class="head-actions">
        <a href="<?= e(url('/finance')) ?>" class="btn btn-ghost">← Finance</a>
        <a href="<?= e(url('/finance/reports')) ?>" class="btn btn-gold">Reports</a>
    </div>
</section>

<div class="panel card-3d filter-panel">
    <form method="get" action="<?= e(url('/finance/ledger')) ?>" class="member-filters">
        <label style="font-size:12px;font-weight:700;color:var(--text-muted)">From</label>
        <input type="date" name="from" value="<?= e($from) ?>">
        <label style="font-size:12px;font-weight:700;color:var(--text-muted)">To</label>
        <input type="date" name="to" value="<?= e($to) ?>">
        <button class="btn btn-primary btn-sm">Apply</button>
    </form>
</div>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($totals['debit'])) ?></span><span class="strip-label">Total Debits</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($totals['credit'])) ?></span><span class="strip-label">Total Credits</span></div>
    <div class="strip-card card-3d <?= abs($totals['debit']-$totals['credit'])>0.01?'strip-finance':'' ?>"><span class="strip-value"><?= e($fmt(abs($totals['debit']-$totals['credit']))) ?></span><span class="strip-label">Out of balance</span></div>
</section>

<div class="panel card-3d" style="margin-top:16px"><header class="panel-head"><div><h3>Chart of Accounts - Trial Balance</h3><p>Debit-nature: assets &amp; expenses - Credit-nature: liabilities, equity &amp; income</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Code</th><th>Account</th><th>Type</th><th style="text-align:right">Debits</th><th style="text-align:right">Credits</th><th style="text-align:right">Balance</th></tr></thead>
        <tbody>
        <?php foreach($accounts as $a): ?>
            <tr>
                <td><code><?= e($a['code']) ?></code></td>
                <td><strong><?= e($a['name']) ?></strong></td>
                <td><span class="badge <?= $typeBadge[$a['type']]??'badge-gold' ?>"><?= e(ucfirst($a['type'])) ?></span></td>
                <td style="text-align:right"><?= $a['debits']>0?e($fmt($a['debits'])):'-' ?></td>
                <td style="text-align:right"><?= $a['credits']>0?e($fmt($a['credits'])):'-' ?></td>
                <td style="text-align:right;font-weight:700"><?= e($fmt($a['balance'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr style="font-weight:800;border-top:2px solid var(--border,#E7EAF1)">
            <td colspan="3">TOTALS</td>
            <td style="text-align:right"><?= e($fmt($totals['debit'])) ?></td>
            <td style="text-align:right"><?= e($fmt($totals['credit'])) ?></td>
            <td></td>
        </tr></tfoot>
    </table></div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Journal Entries</h3><p>Immutable double-entry record - reversals post mirror entries, nothing is deleted</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Date</th><th>Account</th><th>Memo</th><th style="text-align:right">Debit</th><th style="text-align:right">Credit</th><th>Status</th><th>By</th></tr></thead>
        <tbody>
        <?php foreach($journal as $j): ?>
            <tr>
                <td><?= e(date('d M Y',strtotime($j['entry_date']))) ?></td>
                <td><code><?= e($j['acct_code']) ?></code> <?= e($j['acct_name']) ?></td>
                <td style="font-size:12px"><?= e($j['memo'] ?? '-') ?><?= $j['status']==='reversed'?' <span class="badge badge-gold">reversed</span>':'' ?></td>
                <td style="text-align:right"><?= $j['debit']>0?e($fmt($j['debit'])):'-' ?></td>
                <td style="text-align:right"><?= $j['credit']>0?e($fmt($j['credit'])):'-' ?></td>
                <td><?= e(ucfirst($j['txn_kind'])) ?></td>
                <td style="font-size:12px;color:var(--text-muted)"><?= e($j['by_name'] ?? '-') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if(empty($journal)): ?><tr><td colspan="7" class="empty-state">No journal entries in period - approve transactions to post entries.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
