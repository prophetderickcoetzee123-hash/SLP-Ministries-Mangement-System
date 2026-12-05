<?php /** @var array $groups @var array $charts @var bool $isHead @var array $staff */
?>
<section class="page-head card-3d">
    <div><h2>GEN12 Groups</h2><p>Raising a Generation, Shaping Destinies - CONNECT - GROW - MULTIPLY</p></div>
    <div class="head-actions"><a href="<?= e(url('/gen12-groups/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> New group</a></div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= count(array_filter($groups, fn($g)=>$g['status']==='active')) ?></span><span class="strip-label">Active groups</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= array_sum(array_column($groups,'member_count')) ?></span><span class="strip-label">Total members</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= array_sum(array_column($groups,'latest_present')) ?></span><span class="strip-label">Latest attendance</span></div>
</section>

<div class="panel-grid">
    <?php foreach ($groups as $g): ?>
    <a href="<?= e(url('/gen12-groups/'.$g['id'])) ?>" class="panel card-3d gen12-card">
        <div class="gen12-card-head">
            <strong><?= e($g['name']) ?></strong>
            <span class="badge <?= $g['status']==='active'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($g['status'])) ?></span>
        </div>
        <p class="gen12-meta"><?= e($g['group_code'] ?? '') ?> - <?= e($g['leader_name'] ?? 'No leader') ?><?= $g['assistant_name'] ? ' - Asst: '.e($g['assistant_name']) : '' ?></p>
        <p class="gen12-meta">📍 <?= e($g['venue'] ?? 'TBD') ?> - <?= e($g['meeting_day'] ?? '-') ?> <?= $g['meeting_time'] ? '- '.e(substr($g['meeting_time'],0,5)) : '' ?></p>
        <div class="gen12-stats">
            <span><strong><?= (int)$g['member_count'] ?></strong> members</span>
            <span><strong><?= (int)$g['latest_present'] ?></strong> last present</span>
        </div>
    </a>
    <?php endforeach; ?>
    <?php if (empty($groups)): ?><div class="panel card-3d empty-state">No GEN12 groups yet.</div><?php endif; ?>
</div>

<?php if ($isHead): ?>
<div class="analytics-grid" style="margin-top:24px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Group Growth</h3><p>Members per group</p></div></header><div class="chart-box"><canvas id="gGroups"></canvas></div></div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Attendance Trend</h3><p>All groups combined</p></div></header><div class="chart-box"><canvas id="gAtt"></canvas></div></div>
    <div class="panel card-3d span-2"><header class="panel-head"><div><h3>Academy Progress by Group</h3><p>Avg learner progress</p></div></header><div class="chart-box"><canvas id="gAcad"></canvas></div></div>
</div>
<script>window.__GEN12__ = <?= json_encode($charts) ?>;</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function(){const d=window.__GEN12__;if(!d||typeof Chart==='undefined')return;
const N={f:"'Segoe UI',sans-serif",c:'#10245C'};Chart.defaults.font.family=N.f;Chart.defaults.color='#71809B';
const tt={backgroundColor:N.c,titleColor:'#fff',bodyColor:'#C7D2F2',borderColor:'#D5B33F',borderWidth:1,padding:10,cornerRadius:8};
const sc={x:{grid:{display:false},ticks:{font:{size:11,weight:'600'}}},y:{beginAtZero:true,grid:{color:'rgba(145,169,231,.25)'},border:{display:false},ticks:{precision:0,font:{size:11}}}};
function line(id,l,v,c){const e=document.getElementById(id);if(!e||!v.length)return;new Chart(e,{type:'line',data:{labels:l,datasets:[{data:v,borderColor:c,borderWidth:3,tension:.4,pointRadius:3,pointBackgroundColor:'#fff',pointBorderColor:'#D5B33F',pointBorderWidth:2,fill:true,backgroundColor:(x)=>{const{ctx,chartArea}=x.chart;if(!chartArea)return 'rgba(40,102,201,0)';const g=ctx.createLinearGradient(0,chartArea.top,0,chartArea.bottom);g.addColorStop(0,'rgba(40,102,201,.3)');g.addColorStop(1,'rgba(40,102,201,0)');return g}}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:tt},scales:sc}})}
function bar(id,l,v,colors,horiz){const e=document.getElementById(id);if(!e||!v.length)return;new Chart(e,{type:'bar',data:{labels:l,datasets:[{data:v,backgroundColor:colors||'#2866C9',borderRadius:8,maxBarThickness:34}]},options:{indexAxis:horiz?'y':undefined,responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:tt},scales:{x:{beginAtZero:true,grid:{color:'rgba(145,169,231,.25)'},border:{display:false},ticks:{font:{size:11}}},y:{grid:{display:false},ticks:{font:{size:11,weight:'600'}}}}}})}
if(d.groups&&d.groups.length){const el=document.getElementById('gGroups');if(el)new Chart(el,{type:'doughnut',data:{labels:d.groups.map(g=>g.name),datasets:[{data:d.groups.map(g=>+g.members),backgroundColor:['#10245C','#2866C9','#5476C5','#91A9E7','#173B89','#D5B33F'],borderColor:'#fff',borderWidth:3}]},options:{responsive:true,maintainAspectRatio:false,cutout:'62%',plugins:{legend:{position:'bottom',labels:{boxWidth:10,boxHeight:10,usePointStyle:true,font:{size:10}}},tooltip:tt}}})}
if(d.attendance&&d.attendance.length)line('gAtt',d.attendance.map(a=>a.label),d.attendance.map(a=>+a.present),'#2866C9');
if(d.academy&&d.academy.length)bar('gAcad',d.academy.map(a=>a.name),d.academy.map(a=>+a.avg_progress),d.academy.map((_,i)=>['#10245C','#2866C9','#5476C5','#91A9E7','#D5B33F'][i%5]),true);
})();
</script>
<?php endif; ?>
