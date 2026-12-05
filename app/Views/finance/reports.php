<?php /** @var string $period @var array $range @var array $incomeStmt @var array $expStmt @var float $totIncome @var float $totExpense @var float $surplus @var array $cashbook @var array $income @var array $expenses @var array $transactions @var array $periods */
$fmt=fn($n)=>'NAD '.number_format((float)$n,2);
$totI=array_sum(array_column($income,'total'));$totE=array_sum(array_column($expenses,'total'));
$cbIn=[];$cbOut=[];
foreach($cashbook as $c){ if($c['kind']==='income')$cbIn[$c['method']]=$c; else $cbOut[$c['method']]=$c; }
$methods=['cash'=>'Cash','bank'=>'Bank','mobile'=>'Mobile','card'=>'Card','ewallet'=>'eWallet','blue_wallet'=>'Blue Wallet','easy_wallet'=>'Easy Wallet','green_wallet'=>'Green Wallet','other'=>'Other'];
?>
<section class="page-head card-3d">
    <div><h2>Financial Reports</h2><p><?= e(date('d M Y',strtotime($range[0]))) ?> - <?= e(date('d M Y',strtotime($range[1]))) ?> - NAD - accrual basis</p></div>
    <div class="head-actions"><a href="<?= e(url('/finance')) ?>" class="btn btn-ghost">← Finance</a><a href="<?= e(url('/finance/ledger')) ?>" class="btn btn-ghost">Ledger</a></div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($totIncome)) ?></span><span class="strip-label">Total revenue</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($totExpense)) ?></span><span class="strip-label">Total expenditure</span></div>
    <div class="strip-card card-3d <?= $surplus<0?'strip-finance':'' ?>"><span class="strip-value"><?= e($fmt($surplus)) ?></span><span class="strip-label">Surplus / (Deficit)</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= count($transactions) ?></span><span class="strip-label">Transactions</span></div>
</section>

<div class="panel card-3d filter-panel"><div class="panel-tabs">
    <?php foreach($periods as $k=>$lbl): ?><a href="<?= e(url('/finance/reports?period='.$k)) ?>" class="tab-link <?= $period===$k?'is-active':'' ?>"><?= e($lbl) ?></a><?php endforeach; ?>
</div></div>

<!-- Income Statement -->
<div class="panel card-3d" style="margin-bottom:20px"><header class="panel-head"><div><h3>Income Statement</h3><p>Revenue less expenditure for the period</p></div></header>
    <div class="table-wrap"><table class="matrix-table" style="max-width:640px">
        <thead><tr><th>Revenue account</th><th style="text-align:right">Amount</th></tr></thead>
        <tbody>
        <?php foreach($incomeStmt as $r): ?><tr><td><?= e($r['code'].' '.$r['name']) ?></td><td style="text-align:right"><?= e($fmt($r['net'])) ?></td></tr><?php endforeach; ?>
        <?php if(empty($incomeStmt)): ?><tr><td colspan="2" class="empty-state">No revenue posted.</td></tr><?php endif; ?>
        <tr style="font-weight:800;border-top:2px solid var(--border,#E7EAF1)"><td>TOTAL REVENUE</td><td style="text-align:right"><?= e($fmt($totIncome)) ?></td></tr>
        </tbody>
    </table>
    <div class="table-wrap" style="margin-top:8px"><table class="matrix-table" style="max-width:640px">
        <thead><tr><th>Expenditure account</th><th style="text-align:right">Amount</th></tr></thead>
        <tbody>
        <?php foreach($expStmt as $r): ?><tr><td><?= e($r['code'].' '.$r['name']) ?></td><td style="text-align:right"><?= e($fmt($r['net'])) ?></td></tr><?php endforeach; ?>
        <?php if(empty($expStmt)): ?><tr><td colspan="2" class="empty-state">No expenditure posted.</td></tr><?php endif; ?>
        <tr style="font-weight:800;border-top:2px solid var(--border,#E7EAF1)"><td>TOTAL EXPENDITURE</td><td style="text-align:right"><?= e($fmt($totExpense)) ?></td></tr>
        <tr style="font-weight:800;font-size:15px"><td><?= $surplus>=0?'SURPLUS':'DEFICIT' ?></td><td style="text-align:right;color:<?= $surplus>=0?'var(--success,#269A68)':'var(--danger)' ?>"><?= e($fmt(abs($surplus))) ?></td></tr>
        </tbody>
    </table></div>
</div>

<div class="panel-grid">
    <!-- Cashbook -->
    <div class="panel card-3d"><header class="panel-head"><div><h3>Cashbook - by Method</h3><p>Approved movements only</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Method</th><th>In</th><th>Out</th><th>Net</th></tr></thead><tbody>
        <?php foreach($methods as $k=>$lbl): $i=$cbIn[$k]??null;$o=$cbOut[$k]??null; if(!$i&&!$o)continue; ?>
            <tr><td><?= $lbl ?></td><td style="color:var(--success,#269A68)"><?= $i?e($fmt($i['total'])):'-' ?></td><td style="color:var(--danger)"><?= $o?e($fmt($o['total'])):'-' ?></td><td><strong><?= e($fmt(($i['total']??0)-($o['total']??0))) ?></strong></td></tr>
        <?php endforeach; ?>
        <?php if(empty($cbIn)&&empty($cbOut)): ?><tr><td colspan="4" class="empty-state">No movements.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
    <!-- Income by type -->
    <div class="panel card-3d"><header class="panel-head"><div><h3>Income by Type</h3></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Type</th><th>Txns</th><th>Total</th></tr></thead><tbody>
        <?php foreach($income as $r): ?><tr><td><?= e(ucfirst($r['income_type'])) ?></td><td><?= (int)$r['txns'] ?></td><td><?= e($fmt($r['total'])) ?></td></tr><?php endforeach; ?>
        <?php if(empty($income)): ?><tr><td colspan="3" class="empty-state">No income.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
    <!-- Expense by category -->
    <div class="panel card-3d"><header class="panel-head"><div><h3>Expenditure by Category</h3></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Category</th><th>Txns</th><th>Total</th></tr></thead><tbody>
        <?php foreach($expenses as $r): ?><tr><td><?= e($r['category']) ?></td><td><?= (int)$r['txns'] ?></td><td><?= e($fmt($r['total'])) ?></td></tr><?php endforeach; ?>
        <?php if(empty($expenses)): ?><tr><td colspan="3" class="empty-state">No expenses.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
</div>

<!-- Register -->
<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Transaction Register</h3><p>Immutable - corrections via reversal, never deletion</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Date</th><th>Type</th><th>Category</th><th>Receipt</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach($transactions as $t): ?>
            <tr><td><?= e(date('d M Y',strtotime($t['tdate']))) ?></td>
                <td><span class="badge <?= $t['kind']==='income'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($t['kind'])) ?></span></td>
                <td><?= e(ucfirst(str_replace('_',' ',$t['category']))) ?></td><td><code><?= e($t['receipt_no']) ?></code></td>
                <td><strong><?= e($fmt($t['amount'])) ?></strong></td><td><?= e(ucfirst($t['status'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if(empty($transactions)): ?><tr><td colspan="6" class="empty-state">No transactions in period.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
