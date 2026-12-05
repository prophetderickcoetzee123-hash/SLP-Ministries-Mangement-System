<?php /** @var string $month @var array $stats @var array $charts @var array $incomeAccounts @var array $expenseAccounts @var array $income @var array $expenses @var array $suppliers @var array $budgets @var array $members @var bool $canEnter @var bool $canApprove */
$fmt=fn($n)=>'NAD '.number_format((float)$n,2);
$short=fn($n)=>'N$'.number_format((float)$n,0);
$statusBadge=['pending'=>'badge-gold','approved'=>'badge-blue','reversed'=>'badge-gold'];
$methods=['cash'=>'Cash','bank'=>'Bank','mobile'=>'Mobile','card'=>'Card','ewallet'=>'eWallet','blue_wallet'=>'Blue Wallet','easy_wallet'=>'Easy Wallet','green_wallet'=>'Green Wallet','other'=>'Other'];
?>
<section class="page-head card-3d">
    <div><h2>Church Finance</h2><p>Full double-entry accounting - NAD - approval-gated ledger</p></div>
    <div class="head-actions">
        <a href="<?= e(url('/finance/ledger')) ?>" class="btn btn-ghost"><?= icon('reports') ?> General Ledger</a>
        
        <a href="<?= e(url('/finance/contributions')) ?>" class="btn btn-ghost">Member Contributions</a>
        <a href="<?= e(url('/finance/reports')) ?>" class="btn btn-gold">Financial reports</a>
    </div>
</section>

<div class="alert alert-info" style="margin-bottom:16px">ℹ️ Record-keeping system - every approved transaction posts double-entry journal entries to the ledger. Not a substitute for professional audit.</div>

<!-- Month selector -->
<div class="panel card-3d filter-panel" style="margin-bottom:16px">
    <form method="get" action="<?= e(url('/finance')) ?>" class="member-filters">
        <label style="font-size:12px;font-weight:700;color:var(--text-muted)">Period</label>
        <input type="month" name="month" value="<?= e($month) ?>" style="padding:8px 12px;border-radius:10px;border:1px solid var(--border,#E7EAF1)">
        <button class="btn btn-primary btn-sm">View</button>
    </form>
</div>

<!-- KPI row -->
<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= e($short($stats['income_month'])) ?></span><span class="strip-label">Income - <?= e($month) ?></span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= e($short($stats['expense_month'])) ?></span><span class="strip-label">Expenditure - <?= e($month) ?></span></div>
    <div class="strip-card card-3d <?= $stats['net_month']<0?'strip-finance':'' ?>"><span class="strip-value"><?= e($short($stats['net_month'])) ?></span><span class="strip-label">Net - <?= e($month) ?></span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= e($short($stats['cash_pos'])) ?></span><span class="strip-label">Cash &amp; Bank Position</span></div>
    <div class="strip-card card-3d <?= $stats['pending_income']+$stats['pending_expense']?'strip-finance':'' ?>"><span class="strip-value"><?= $stats['pending_income']+$stats['pending_expense'] ?></span><span class="strip-label">Pending approvals</span></div>
</section>

<!-- Charts row 1 -->
<div class="panel-grid" style="margin-bottom:20px">
    <div class="panel card-3d" style="grid-column:span 2"><header class="panel-head"><div><h3>Income vs Expenditure - last 12 months</h3></div></header><div style="height:280px"><canvas id="finMonthly"></canvas></div></div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Cumulative Net Position</h3></div></header><div style="height:280px"><canvas id="finNet"></canvas></div></div>
</div>

<!-- Charts row 2 -->
<div class="panel-grid" style="margin-bottom:20px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Income by Account</h3></div></header><div style="height:240px;display:flex;align-items:center"><canvas id="finIncomeAcct"></canvas></div><div class="chart-legend" id="finIncomeAcctLegend"></div></div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Expenditure by Account</h3></div></header><div style="height:240px;display:flex;align-items:center"><canvas id="finExpenseAcct"></canvas></div><div class="chart-legend" id="finExpenseAcctLegend"></div></div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Budget vs Actual - <?= e($month) ?></h3></div></header><div style="height:240px"><canvas id="finBudget"></canvas></div></div>
</div>

<!-- Entry forms -->
<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Record Income</h3><p>Posts to ledger on approval</p></div></header>
        <?php if ($canEnter): ?>
        <form method="post" action="<?= e(url('/finance/income')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid">
                <select name="income_type"><?php foreach(['tithe'=>'Tithe','offering'=>'Offering','special'=>'Special Seed','contribution'=>'Member Contribution','member_fee'=>'Member Fee','other'=>'Other Income'] as $t=>$l):?><option value="<?= $t ?>"><?= $l ?></option><?php endforeach;?></select>
                <select name="account_id"><option value="">- Ledger account (auto) -</option><?php foreach($incomeAccounts as $a):?><option value="<?= (int)$a['id'] ?>"><?= e($a['code'].' '.$a['name']) ?></option><?php endforeach;?></select>
                <input name="amount" type="number" step="0.01" min="0.01" placeholder="NAD amount *" required>
                <select name="member_id"><option value="">- Member (optional) -</option><?php foreach($members as $m):?><option value="<?= (int)$m['id'] ?>"><?= e($m['member_no'].' '.$m['name']) ?></option><?php endforeach;?></select>
                <input name="giver_name" placeholder="Giver name (if non-member)">
                <select name="method"><?php foreach($methods as $k=>$l):?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach;?></select>
                <input type="date" name="income_date" value="<?= date('Y-m-d') ?>">
                <input name="reference" placeholder="Reference">
            </div>
            <button class="btn btn-primary btn-sm" style="margin-top:8px">Record income</button>
        </form>
        <?php else: ?><p class="empty-state">View only - entry requires Finance Team or Leadership.</p><?php endif; ?>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Record Expense</h3><p>Voucher + ledger posting</p></div></header>
        <?php if ($canEnter): ?>
        <form method="post" action="<?= e(url('/finance/expense')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid">
                <select name="account_id"><option value="0">- Ledger account -</option><?php foreach($expenseAccounts as $a):?><option value="<?= (int)$a['id'] ?>"><?= e($a['code'].' '.$a['name']) ?></option><?php endforeach;?></select>
                <input name="category" placeholder="Category label" required>
                <input name="description" placeholder="Description *" required>
                <input name="amount" type="number" step="0.01" min="0.01" placeholder="NAD amount *" required>
                <select name="supplier_id"><option value="">- Supplier -</option><?php foreach($suppliers as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select>
                <select name="method"><?php foreach($methods as $k=>$l):?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach;?></select>
                <input type="date" name="expense_date" value="<?= date('Y-m-d') ?>">
            </div>
            <button class="btn btn-primary btn-sm" style="margin-top:8px">Record expense</button>
        </form>
        <?php else: ?><p class="empty-state">View only.</p><?php endif; ?>
    </div>
</div>

<!-- Registers -->
<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Income Register</h3><p>Double-entry posted on approval</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Receipt</th><th>Type</th><th>Account</th><th>Giver</th><th>Method</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach($income as $i): ?>
            <tr><td><code><?= e($i['receipt_no']) ?></code></td><td><?= e(ucfirst($i['income_type'])) ?></td><td style="font-size:11px"><?= e($i['account_name'] ?? '-') ?></td><td><?= e($i['member_name'] ?? $i['giver_name'] ?? '-') ?></td><td><?= e($methods[$i['method']] ?? $i['method']) ?></td><td><?= e(date('d M Y',strtotime($i['income_date']))) ?></td><td><strong><?= e($fmt($i['amount'])) ?></strong></td><td><span class="badge <?= $statusBadge[$i['status']]??'badge-gold' ?>"><?= e(ucfirst($i['status'])) ?></span></td>
            <td><?php if($canApprove && $i['status']==='pending'): ?><form method="post" action="<?= e(url('/finance/'.$i['id'].'/approve')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="kind" value="income"><button class="btn btn-gold btn-sm">Approve</button></form><?php endif; ?>
            <?php if($canApprove && in_array($i['status'],['pending','approved'],true)): ?><form method="post" action="<?= e(url('/finance/'.$i['id'].'/reverse')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="kind" value="income"><button class="btn btn-ghost btn-sm">Reverse</button></form><?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if(empty($income)): ?><tr><td colspan="9" class="empty-state">No income recorded.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Expense Register</h3></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Receipt</th><th>Account</th><th>Category</th><th>Description</th><th>Supplier</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach($expenses as $x): ?>
            <tr><td><code><?= e($x['receipt_no']) ?></code></td><td style="font-size:11px"><?= e($x['account_name'] ?? '-') ?></td><td><?= e($x['category']) ?></td><td><?= e($x['description']) ?></td><td><?= e($x['supplier']??'-') ?></td><td><?= e(date('d M Y',strtotime($x['expense_date']))) ?></td><td><strong><?= e($fmt($x['amount'])) ?></strong></td><td><span class="badge <?= $statusBadge[$x['status']]??'badge-gold' ?>"><?= e(ucfirst($x['status'])) ?></span></td>
            <td><?php if($canApprove && $x['status']==='pending'): ?><form method="post" action="<?= e(url('/finance/'.$x['id'].'/approve')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="kind" value="expense"><button class="btn btn-gold btn-sm">Approve</button></form><?php endif; ?>
            <?php if($canApprove && in_array($x['status'],['pending','approved'],true)): ?><form method="post" action="<?= e(url('/finance/'.$x['id'].'/reverse')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="kind" value="expense"><button class="btn btn-ghost btn-sm">Reverse</button></form><?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if(empty($expenses)): ?><tr><td colspan="9" class="empty-state">No expenses recorded.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>

<!-- Suppliers + Budgets -->
<div class="panel-grid" style="margin-top:20px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Suppliers &amp; Vendors</h3></div></header>
        <ul class="timeline-list" style="margin-bottom:10px">
            <?php foreach($suppliers as $s): ?><li><span class="tl-body"><strong><?= e($s['name']) ?></strong><em><?= e($s['contact']??'') ?><?= $s['phone']?' - '.e($s['phone']):'' ?><?= $s['category']?' - '.e($s['category']):'' ?></em></span></li><?php endforeach; ?>
            <?php if(empty($suppliers)): ?><li class="empty-state">No suppliers.</li><?php endif; ?>
        </ul>
        <?php if($canEnter): ?><form method="post" action="<?= e(url('/finance/supplier')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid"><input name="name" placeholder="Supplier name" required><input name="contact" placeholder="Contact"><input name="phone" placeholder="Phone"><input name="category" placeholder="Category"><button class="btn btn-ghost btn-sm">Add</button></div>
        </form><?php endif; ?>
    </div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Budgets (<?= e($month) ?>)</h3><p>Budget vs actual tracking</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Category</th><th>Budget</th><th>Actual</th><th>Variance</th></tr></thead><tbody>
        <?php foreach($charts['budget'] as $b): $var=$b['budget']-$b['actual']; ?>
            <tr><td><?= e($b['category']) ?></td><td><?= e($fmt($b['budget'])) ?></td><td><?= e($fmt($b['actual'])) ?></td><td style="<?= $var<0?'color:var(--danger);font-weight:700':'' ?>"><?= e($fmt($var)) ?></td></tr>
        <?php endforeach; ?>
        <?php if(empty($charts['budget'])): ?><tr><td colspan="4" class="empty-state">No budgets for <?= e($month) ?>.</td></tr><?php endif; ?>
        </tbody></table></div>
        <?php if($canApprove): ?><form method="post" action="<?= e(url('/finance/budget')) ?>" class="member-form" style="margin-top:10px"><?= csrf_field() ?>
            <div class="form-grid"><input name="category" placeholder="Category" required><input name="budget_month" type="month" value="<?= e($month) ?>" required><input name="amount" type="number" step="0.01" min="0.01" placeholder="NAD budget" required><button class="btn btn-ghost btn-sm">Set budget</button></div>
        </form><?php endif; ?>
    </div>
</div>
