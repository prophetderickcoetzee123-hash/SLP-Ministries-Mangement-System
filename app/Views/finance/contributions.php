<?php /** @var array $members @var string $q */
$fmt=fn($n)=>'NAD '.number_format((float)$n,2);
$totAll=array_sum(array_column($members,'total'));
?>
<section class="page-head card-3d">
    <div><h2>Member Contributions</h2><p><?= count($members) ?> contributing members - <?= e($fmt($totAll)) ?> total giving (approved)</p></div>
    <div class="head-actions">
        <a href="<?= e(url('/finance')) ?>" class="btn btn-ghost">← Finance</a>
        <a href="<?= e(url('/finance/ledger')) ?>" class="btn btn-ghost">Ledger</a>
    </div>
</section>

<div class="panel card-3d filter-panel">
    <form method="get" action="<?= e(url('/finance/contributions')) ?>" class="member-filters">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search member name or ID..." class="filter-search">
        <button class="btn btn-primary btn-sm">Search</button>
    </form>
</div>

<div class="panel card-3d"><header class="panel-head"><div><h3>Contribution Ledger</h3><p>Approved giving per member - click Statement for full history</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Member</th><th>Txns</th><th>Tithes</th><th>Offerings</th><th style="text-align:right">Total Given</th><th>Last giving</th><th></th></tr></thead>
        <tbody>
        <?php foreach($members as $m): ?>
            <tr>
                <td><strong><?= e($m['name']) ?></strong><br><code><?= e($m['member_no']) ?></code></td>
                <td><?= (int)$m['txns'] ?></td>
                <td><?= e($fmt($m['tithes'])) ?></td>
                <td><?= e($fmt($m['offerings'])) ?></td>
                <td style="text-align:right;font-weight:800;color:var(--navy,#10245B)"><?= e($fmt($m['total'])) ?></td>
                <td><?= $m['last_date']?e(date('d M Y',strtotime($m['last_date']))):'-' ?></td>
                <td><a href="<?= e(url('/finance/contributions/'.$m['id'])) ?>" class="btn btn-ghost btn-sm">Statement</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if(empty($members)): ?><tr><td colspan="7" class="empty-state" style="text-align:center;padding:30px">No member contributions yet - record income against a member to build this ledger.</td></tr><?php endif; ?>
        </tbody>
        <?php if(!empty($members)): ?><tfoot><tr style="font-weight:800;border-top:2px solid var(--border,#E7EAF1)"><td colspan="4">TOTAL (<?= count($members) ?> members)</td><td style="text-align:right"><?= e($fmt($totAll)) ?></td><td colspan="2"></td></tr></tfoot><?php endif; ?>
    </table></div>
</div>
