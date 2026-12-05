<?php /** @var string $town @var array $stats @var array $finCharts @var array $towns @var array $members */
$fmt = fn($n) => 'NAD ' . number_format((float)$n, 0);
$townLike = $town;
?>
<section class="page-head card-3d">
    <div><h2>Town Dashboard</h2><p>Everything captured for <strong><?= e($town) ?></strong> - members, training, giving</p></div>
    <div class="head-actions">
        <a href="<?= e(url('/dashboard')) ?>" class="btn btn-ghost">← Executive</a>
        <a href="<?= e(url('/members')) ?>" class="btn btn-ghost">Members</a>
    </div>
</section>

<!-- Town selector -->
<div class="panel card-3d filter-panel" style="margin-bottom:16px">
    <form method="get" action="<?= e(url('/dashboard')) ?>" class="member-filters">
        <label style="font-size:12px;font-weight:700;color:var(--text-muted)">Switch town</label>
        <select name="town" onchange="this.form.submit()" style="padding:8px 12px;border-radius:10px;border:1px solid var(--border,#E7EAF1);min-width:200px">
            <?php foreach ($towns as $t): ?>
            <option value="<?= e($t) ?>" <?= $t === $town ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['members'] ?></span><span class="strip-label">Members in <?= e($town) ?></span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['active'] ?></span><span class="strip-label">Active</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['learners'] ?></span><span class="strip-label">Academy learners</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['avg_prog'] ?>%</span><span class="strip-label">Avg training progress</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= e($fmt($stats['giving'])) ?></span><span class="strip-label">Giving recorded</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['groups'] ?></span><span class="strip-label">GEN12 groups active</span></div>
</section>

<div class="panel-grid" style="margin-top:16px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Members by Status</h3></div></header><div style="height:240px"><canvas id="tStatus"></canvas></div></div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Learners by Level</h3></div></header><div style="height:240px"><canvas id="tLevels"></canvas></div></div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Monthly Giving</h3></div></header><div style="height:240px"><canvas id="tGiving"></canvas></div></div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Towns in this region</h3></div></header><div style="height:240px"><canvas id="tTowns"></canvas></div></div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Members - <?= e($town) ?></h3><p><?= count($members) ?> records</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Member</th><th>Region</th><th>Town</th><th>Status</th><th>GEN12 Group</th></tr></thead>
        <tbody>
        <?php foreach ($members as $m): ?>
            <tr>
                <td><strong><?= e($m['name']) ?></strong><br><code><?= e($m['member_no']) ?></code></td>
                <td><?= e($m['region'] ?? '—') ?></td>
                <td><?= e($m['town'] ?? '—') ?></td>
                <td><span class="badge <?= $m['status']==='active'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($m['status'])) ?></span></td>
                <td><?= $m['gen12_group_id'] ? '#' . (int)$m['gen12_group_id'] : '—' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($members)): ?><tr><td colspan="5" class="empty-state">No members captured for this town yet - set Town/Region on member profiles.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>

<script>
(function(){
    if (typeof Chart === 'undefined') return;
    const NAVY='#10245C',BLUE='#2866C9',GOLD='#D5B33F',GREEN='#269A68',RED='#D94B54',PERI='#91A9E7';
    const pal=[NAVY,BLUE,GOLD,GREEN,RED,PERI];
    Chart.defaults.font.family="'Segoe UI',system-ui,sans-serif";Chart.defaults.color='#5A6B8C';
    const D = <?= json_encode($finCharts, JSON_UNESCAPED_SLASHES) ?>;
    const mk=(id,type,labels,datasets,opts={})=>{const el=document.getElementById(id);if(!el)return;new Chart(el,{type,data:{labels,datasets},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom',labels:{boxWidth:10,boxHeight:10,usePointStyle:true,font:{size:11,weight:'600'}}}},scales:type==='doughnut'?undefined:{x:{grid:{display:false}},y:{beginAtZero:true,grid:{color:'rgba(145,169,231,.25)'},ticks:{callback:v=>'N$'+v.toLocaleString()}}}},...opts}});};
    const rows=D.members_by_status||[]; if(rows.length) mk('tStatus','doughnut',rows.map(r=>r.label),[{data:rows.map(r=>+r.total),backgroundColor:pal,borderWidth:3,borderColor:'#fff'}]);
    const lv=D.learners_by_level||[]; if(lv.length) mk('tLevels','bar',lv.map(r=>r.label),[{data:lv.map(r=>+r.total),backgroundColor:BLUE,borderRadius:6,maxBarThickness:34}],{plugins:{legend:{display:false}}});
    const gv=(D.giving_monthly||[]).slice().reverse(); if(gv.length) mk('tGiving','line',gv.map(r=>r.label),[{data:gv.map(r=>+r.total),borderColor:GOLD,borderWidth:3,tension:.4,pointRadius:4,pointBackgroundColor:'#fff',pointBorderColor:GOLD,pointBorderWidth:2,fill:true,backgroundColor:'rgba(213,179,63,.15)'}],{plugins:{legend:{display:false}}});
    const tw=D.towns_in_region||[]; if(tw.length) mk('tTowns','bar',tw.map(r=>r.label),[{data:tw.map(r=>+r.total),backgroundColor:NAVY,borderRadius:6,maxBarThickness:26}],{indexAxis:'y',plugins:{legend:{display:false}},scales:{x:{beginAtZero:true,grid:{color:'rgba(145,169,231,.25)'}},y:{grid:{display:false}}}});
})();
</script>
