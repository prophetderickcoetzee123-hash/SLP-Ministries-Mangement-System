<?php /** @var string $period @var string $from @var array $report @var array $charts @var array $health @var array $health_trend */
$fmt=fn($n)=>'NAD '.number_format((float)$n,0);
$periods=['week'=>'This week','month'=>'This month','quarter'=>'This quarter','year'=>'This year'];
?>
<section class="page-head card-3d">
    <div><h2>Reports &amp; Analytics</h2><p>Cross-module intelligence - since <?= e(date('d M Y',strtotime($from))) ?></p></div>
    <div class="head-actions panel-tabs">
        <?php foreach($periods as $k=>$lbl): ?><a href="<?= e(url('/reports?period='.$k)) ?>" class="tab-link <?= $period===$k?'is-active':'' ?>"><?= e($lbl) ?></a><?php endforeach; ?>
    </div>
</section>

<?php if(isset($health)): ?>
<section class="panel card-3d" style="margin-bottom:20px"><header class="panel-head"><div><h3>Church Health Scorecard</h3><p>Transparent weighted metrics - real data, no judgement scores</p></div><div class="head-actions"><span class="badge badge-blue" style="font-size:16px"><?= (int)$health['overall'] ?>/100</span></div></header>
    <div class="kpi-strip" style="padding:16px">
        <?php foreach(['membership_growth'=>'Membership growth','attendance_rate'=>'Attendance rate (30d)','academy_engagement'=>'Academy engagement','followup_completion'=>'Follow-up completion','outreach_activity'=>'Outreach activity'] as $k=>$lbl): ?>
            <div class="strip-card card-3d" style="flex:1;min-width:140px"><span class="strip-value"><?= (int)($health[$k]??0) ?>%</span><span class="strip-label"><?= e($lbl) ?></span><div class="progress-bar"><span style="width:<?= (int)($health[$k]??0) ?>%"></span></div></div>
        <?php endforeach; ?>
    </div>
    <?php if(!empty($health_trend)): ?>
    <div class="table-wrap" style="padding:0 16px 14px"><table class="matrix-table" style="font-size:12px">
        <thead><tr><th>Month</th><th>New members</th><th>Attendance</th><th>Academy activity</th></tr></thead>
        <tbody><?php foreach($health_trend as $ht): ?><tr><td><?= e($ht['label']) ?></td><td><?= (int)$ht['members'] ?></td><td><?= (int)$ht['attendance'] ?></td><td><?= (int)$ht['academy'] ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $report['members_total'] ?></span><span class="strip-label">Total members (+<?= $report['members_new'] ?> new)</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $report['visitors'] ?></span><span class="strip-label">Visitors (<?= $report['visitors_converted'] ?> converted)</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $report['attendance'] ?></span><span class="strip-label">Attendance records</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $report['academy_active'] ?></span><span class="strip-label">Active learners</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $report['certificates'] ?></span><span class="strip-label">Certificates issued</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $report['followups_done'] ?></span><span class="strip-label">Follow-ups completed</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($report['income'])) ?></span><span class="strip-label">Income</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($report['expense'])) ?></span><span class="strip-label">Expenditure</span></div>
</section>

<div class="panel-grid">
    <?php
    $tables=[
        ['Members by month','label','total',$charts['members_by_month']],
        ['Visitors by month','label','total',$charts['visitors_by_month']],
        ['Academy by level','lvl','learners',$charts['academy_by_level']],
        ['Attendance by category','category','total',$charts['attendance_by_cat']],
        ['GEN12 groups','name','members',$charts['groups']],
    ];
    foreach($tables as [$title,$lkey,$vkey,$rows]): ?>
    <div class="panel card-3d"><header class="panel-head"><div><h3><?= e($title) ?></h3></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th><?= e(ucfirst(str_replace('_',' ',$lkey))) ?></th><th>Count</th><?php if($vkey==='avg_pct'): ?><th>Avg %</th><?php endif; ?></tr></thead><tbody>
        <?php foreach($rows as $r): ?><tr><td><?= e($r[$lkey]) ?></td><td><?= (int)$r[$vkey] ?></td><?php if($vkey==='avg_pct'): ?><td><?= (int)$r['avg_pct'] ?>%</td><?php endif; ?></tr><?php endforeach; ?>
        <?php if(empty($rows)): ?><tr><td colspan="3" class="empty-state">No data.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>
    <?php endforeach; ?>
</div>
