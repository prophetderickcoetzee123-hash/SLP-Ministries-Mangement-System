<?php /** @var string $period @var string $from @var array $data @var bool $canFinance @var array $periods @var string $generated */
$charts=json_encode($analytics,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
$chartDefs=[
 ['members_monthly','Members Growth','bar'],['visitors_monthly','Visitor Conversion','line'],['attendance_monthly','Attendance Trend','area'],
 ['academy_level','Learners by Level','bar'],['academy_status','Learning Status','doughnut'],['academy_certs','Certificates Issued','line'],
 ['groups','GEN12 Groups','bar'],['followups','Follow-Up Status','doughnut'],['outreach','Outreach Activity','line'],['youth_monthly','Youth Growth','bar'],
];
?>
<section class="page-head card-3d">
    <div><h2>Advanced Analytics</h2><p>Real database records - generated <?= e($generated) ?> - source: church management database</p></div>
    <div class="head-actions panel-tabs">
        <?php foreach($periods as $k=>$lbl): ?><a href="<?= e(url('/analytics?period='.$k)) ?>" class="tab-link <?= $period===$k?'is-active':'' ?>"><?= e($lbl) ?></a><?php endforeach; ?>
    </div>
</section>

<?php if(empty(array_filter($analytics))): ?><div class="alert alert-info">No data for this period - try a wider range.</div><?php endif; ?>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= count($analytics['members_monthly']) ?></span><span class="strip-label">Months tracked</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= array_sum(array_column($analytics['attendance_monthly'],'total')) ?></span><span class="strip-label">Attendance records</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= array_sum(array_column($analytics['academy_level'],'learners')) ?></span><span class="strip-label">Academy learners</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= array_sum(array_column($analytics['groups'],'members')) ?></span><span class="strip-label">GEN12 members</span></div>
</section>

<div class="panel-grid">
    <?php foreach($chartDefs as [$key,$title,$type]): ?>
    <div class="panel card-3d"><header class="panel-head"><div><h3><?= e($title) ?></h3><p><?= e(ucfirst(str_replace('_',' ',$type))) ?> chart</p></div></header>
        <div class="chart-box" style="height:220px"><canvas id="chart_<?= e($key) ?>"></canvas></div>
    </div>
    <?php endforeach; ?>
</div>

<?php if($canFinance): ?>
<section class="page-head card-3d" style="margin-top:24px"><div><h2>Financial Analytics</h2><p>Authorised finance personnel only</p></div></section>
<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Income vs Expenditure</h3></div></header><div class="chart-box" style="height:220px"><canvas id="chart_finance_monthly"></canvas></div></div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Income by Type</h3></div></header><div class="chart-box" style="height:220px"><canvas id="chart_finance_cat"></canvas></div></div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Expenditure by Category</h3></div></header><div class="chart-box" style="height:220px"><canvas id="chart_finance_exp_cat"></canvas></div></div>
</div>
<?php endif; ?>

<script>window.__ANALYTICS__ = <?= $charts ?>;</script>
<script src="<?= e(url('/assets/js/chart.umd.min.js')) ?>"></script>
<script src="<?= e(url('/assets/js/analytics.js')) ?>"></script>




