<?php /** @var array $g @var array $members @var array $nonMembers @var array $attendance @var array $reports @var array $materials @var array $feedback @var array $activities @var array $support @var bool $canPastoral @var array $kpis @var array $weekAttendance @var array $followUps */
$tabs=['members'=>'Members','attendance'=>'Attendance','reports'=>'Weekly Reports','materials'=>'Materials','feedback'=>'Feedback','activities'=>'Activities','support'=>'Prayer & Support'];
?>
<section class="page-head card-3d">
    <div><h2><?= e($g['name']) ?></h2><p><code><?= e($g['group_code'] ?? '') ?></code> - <?= e(ucfirst($g['status'])) ?> - <?= e($g['meeting_day'] ?? '-') ?> <?= $g['meeting_time']?e(substr($g['meeting_time'],0,5)):'' ?> - <?= e($g['venue']??'TBD') ?></p></div>
    <div class="head-actions"><a href="<?= e(url('/gen12-groups/'.$g['id'].'/edit')) ?>" class="btn btn-ghost"><?= icon('settings') ?> Edit</a></div>
</section>

<!-- ===== Leader dashboard ===== -->
<section class="kpi-grid">
    <div class="kpi-card card-3d"><div class="kpi-top"><span class="kpi-icon kpi-icon-blue"><?= icon('members') ?></span></div><strong class="kpi-value"><?= (int)$kpis['members'] ?></strong><span class="kpi-label">Group Members</span><span class="kpi-sub">Active in this group</span></div>
    <div class="kpi-card card-3d"><div class="kpi-top"><span class="kpi-icon kpi-icon-green"><?= icon('attendance') ?></span></div><strong class="kpi-value"><?= (int)$kpis['present_week'] ?></strong><span class="kpi-label">Present This Week</span><span class="kpi-sub">Last 7 days</span></div>
    <div class="kpi-card card-3d"><div class="kpi-top"><span class="kpi-icon kpi-icon-gold"><?= icon('visitors') ?></span></div><strong class="kpi-value"><?= (int)$kpis['new_visitors'] ?></strong><span class="kpi-label">New Visitors</span><span class="kpi-sub">Converted - last 30 days</span></div>
    <div class="kpi-card card-3d"><div class="kpi-top"><span class="kpi-icon kpi-icon-violet"><?= icon('calendar') ?></span></div><strong class="kpi-value" style="font-size:18px"><?= $kpis['next_meeting']?e(date('d M',strtotime($kpis['next_meeting']))):'-' ?></strong><span class="kpi-label">Next Meeting</span><span class="kpi-sub"><?= e($g['meeting_day'] ?? '') ?> <?= $g['meeting_time']?e(substr($g['meeting_time'],0,5)):'' ?></span></div>
</section>

<div class="panel-grid" style="grid-template-columns:2fr 1fr">
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Attendance Trend - Last 8 Weeks</h3><p>Present count per meeting</p></div></header>
        <div class="chart-box"><canvas id="groupAttChart" height="110"></canvas></div>
    </div>
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Members to Follow Up</h3><p>Open follow-up actions</p></div></header>
        <?php if(empty($followUps)): ?><p class="empty-state">No open follow-ups.</p><?php else: ?>
        <ul class="timeline-list"><?php foreach($followUps as $f): ?><li><span class="tl-body"><strong><?= e($f['name']) ?></strong><em><?= e(ucfirst(str_replace('_',' ',$f['type']??'general'))) ?> - due <?= e($f['due_date']?date('d M',strtotime($f['due_date'])):'-') ?> <span class="badge <?= $f['status']==='done'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($f['status'])) ?></span></em></span></li><?php endforeach; ?></ul>
        <?php endif; ?>
    </div>
</div>

<div class="panel card-3d" style="margin-top:16px">
    <header class="panel-head"><div><h3>Latest Weekly Report</h3><p>Submit or update in the Weekly Reports tab below</p></div><button class="tab-btn" data-tab="reports" onclick="document.querySelector('[data-tab=reports]').click()">Open reports →</button></header>
    <?php $latest=$reports[0]??null; if($latest): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;padding:8px 0">
            <div><span style="font-size:11px;color:var(--text-muted);text-transform:uppercase">Date</span><br><strong><?= e(date('d M Y',strtotime($latest['report_date']))) ?></strong></div>
            <div><span style="font-size:11px;color:var(--text-muted);text-transform:uppercase">Present</span><br><strong><?= (int)($latest['attendees_count']??0) ?></strong></div>
            <div><span style="font-size:11px;color:var(--text-muted);text-transform:uppercase">Decisions</span><br><strong><?= (int)($latest['decisions_count']??0) ?></strong></div>
            <div><span style="font-size:11px;color:var(--text-muted);text-transform:uppercase">Follow-ups</span><br><strong><?= (int)($latest['follow_ups_count']??0) ?></strong></div>
            <div><span style="font-size:11px;color:var(--text-muted);text-transform:uppercase">By</span><br><strong><?= e($latest['by_name']??'-') ?></strong></div>
        </div>
        <?php if($latest['notes']??null): ?><p style="color:var(--text-muted);font-size:13px;margin-top:10px"><?= e($latest['notes']) ?></p><?php endif; ?>
    <?php else: ?><p class="empty-state">No weekly report submitted yet - use the Weekly Reports tab.</p><?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
(function(){var el=document.getElementById('groupAttChart');if(!el||typeof Chart==='undefined')return;
var rows=<?= json_encode(array_reverse($weekAttendance)) ?>;
new Chart(el,{type:'bar',data:{labels:rows.map((r,i)=>'W'+(i+1)),datasets:[{data:rows.map(r=>+r.present_count),backgroundColor:rows.map((r,i)=>i===rows.length-1?'#D6B43D':'#10245B'),borderRadius:4,maxBarThickness:44}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false},tooltip:{callbacks:{title:i=>'Week '+(i[0].dataIndex+1)}}},scales:{x:{grid:{display:false},ticks:{font:{size:11,weight:'600'}}},y:{beginAtZero:true,grid:{color:'rgba(145,169,231,.2)'},border:{display:false}}}}});})();
</script>

<div class="tabs card-3d"><?php foreach($tabs as $k=>$l):?><button class="tab-btn <?= $k==='members'?'is-active':'' ?>" data-tab="<?= $k ?>"><?= e($l) ?></button><?php endforeach;?></div>

<div class="tab-panel is-active" data-panel="members">
    <div class="panel-grid">
        <div class="panel card-3d"><header class="panel-head"><div><h3>Group Members</h3><p><?= count($members) ?> active</p></div></header>
            <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Member</th><th>Academy</th><th></th></tr></thead><tbody>
            <?php foreach($members as $m):?><tr>
                <td><strong><?= e($m['name']) ?></strong><br><code><?= e($m['member_no']) ?></code></td>
                <td><?= $m['academy_level']!==null?'L'.(int)$m['academy_level'].' - '.(int)$m['academy_progress'].'%':'-' ?></td>
                <td><form method="post" action="<?= e(url('/gen12-groups/'.$g['id'].'/members/remove')) ?>" onsubmit="return confirm('Remove from group?')"><?= csrf_field() ?><input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>"><button class="btn btn-ghost btn-sm">Remove</button></form></td>
            </tr><?php endforeach;?>
            <?php if(empty($members)):?><tr><td colspan="3" class="empty-state">No members yet.</td></tr><?php endif;?>
            </tbody></table></div>
        </div>
        <div class="panel card-3d"><header class="panel-head"><div><h3>Add Member</h3><p>Assign an ungrouped member - Member ID &amp; history preserved</p></div></header>
            <form method="post" action="<?= e(url('/gen12-groups/'.$g['id'].'/members/add')) ?>" class="member-form">
                <?= csrf_field() ?>
                <label class="field"><span>Member</span><select name="member_id" required><option value="">- Select -</option>
                <?php foreach($nonMembers as $nm):?><option value="<?= (int)$nm['id'] ?>"><?= e($nm['member_no'].' - '.$nm['name']) ?></option><?php endforeach;?></select></label>
                <button class="btn btn-primary btn-sm">Assign to group</button>
            </form>
        </div>
    </div>
</div>

<div class="tab-panel" data-panel="attendance">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Record Weekly Attendance</h3></div></header>
        <form method="post" action="<?= e(url('/gen12-groups/'.$g['id'].'/attendance')) ?>" class="member-form">
            <?= csrf_field() ?>
            <div class="form-grid">
                <label class="field"><span>Meeting date</span><input type="date" name="meeting_date" value="<?= date('Y-m-d') ?>"></label>
                <label class="field"><span>Present</span><input type="number" name="present_count" min="0"></label>
                <label class="field"><span>Absent</span><input type="number" name="absent_count" min="0"></label>
                <label class="field"><span>Notes</span><input name="notes"></label>
            </div>
            <button class="btn btn-primary btn-sm">Save attendance</button>
        </form>
        <div class="table-wrap" style="margin-top:14px"><table class="matrix-table"><thead><tr><th>Date</th><th>Present</th><th>Absent</th><th>Notes</th></tr></thead><tbody>
            <?php foreach($attendance as $a):?><tr><td><?= e(date('d M Y',strtotime($a['meeting_date']))) ?></td><td><?= (int)$a['present_count'] ?></td><td><?= (int)$a['absent_count'] ?></td><td><?= e($a['notes']??'-') ?></td></tr><?php endforeach;?>
            <?php if(empty($attendance)):?><tr><td colspan="4" class="empty-state">No records.</td></tr><?php endif;?>
        </tbody></table></div>
    </div>
</div>

<div class="tab-panel" data-panel="reports">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Submit Weekly Report</h3></div></header>
        <form method="post" action="<?= e(url('/gen12-groups/'.$g['id'].'/report')) ?>" class="member-form">
            <?= csrf_field() ?>
            <div class="form-grid">
                <label class="field"><span>Date</span><input type="date" name="report_date" value="<?= date('Y-m-d') ?>"></label>
                <label class="field"><span>Venue</span><input name="venue" value="<?= e($g['venue']??'') ?>"></label>
                <label class="field"><span>Present</span><input type="number" name="present_count" min="0"></label>
                <label class="field"><span>First-time visitors</span><input type="number" name="first_time_visitors" min="0"></label>
                <label class="field"><span>New people joined</span><input type="number" name="new_people_joined" min="0"></label>
                <label class="field"><span>Absent members</span><input name="absent_members"></label>
                <label class="field"><span>Testimonies</span><input name="testimonies"></label>
                <label class="field"><span>Prayer requests</span><input name="prayer_requests"></label>
                <label class="field"><span>Problems</span><input name="problems"></label>
                <label class="field"><span>Follow-up actions</span><input name="follow_up_actions"></label>
                <label class="field"><span>Next meeting plan</span><input name="next_meeting_plan"></label>
            </div>
            <div style="margin-top:12px"><button class="btn btn-primary btn-sm">Submit report</button> <button class="btn btn-ghost btn-sm" name="status" value="draft">Save draft</button></div>
        </form>
    </div>
    <div class="panel card-3d" style="margin-top:16px"><header class="panel-head"><div><h3>Past Reports</h3></div></header>
        <?php if(empty($reports)):?><p class="empty-state">No reports yet.</p><?php endif; ?>
        <ul class="timeline-list"><?php foreach($reports as $r):?><li><span class="tl-date"><?= e(date('d M',strtotime($r['report_date']))) ?></span>
            <span class="tl-body"><strong><?= (int)$r['present_count'] ?> present - <?= (int)$r['new_people_joined'] ?> new</strong>
            <em><?= e($r['testimonies']?'Testimony: '.substr($r['testimonies'],0,60):($r['problems']?'Issue: '.substr($r['problems'],0,60):'')) ?> - <?= e($r['by_name']??'') ?> - <?= e(ucfirst($r['status'])) ?></em></span></li><?php endforeach;?></ul>
    </div>
</div>

<div class="tab-panel" data-panel="materials">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Upload Discussion Material</h3></div></header>
        <form method="post" action="<?= e(url('/gen12-groups/'.$g['id'].'/material')) ?>" enctype="multipart/form-data" class="member-form">
            <?= csrf_field() ?>
            <div class="form-grid">
                <label class="field"><span>Title</span><input name="title" required></label>
                <label class="field"><span>Type</span><select name="material_type"><?php foreach(['document','video','audio','link','other'] as $t):?><option><?= ucfirst($t) ?></option><?php endforeach;?></select></label>
                <label class="field"><span>File</span><input type="file" name="file"></label>
                <label class="field"><span>Or external URL</span><input name="external_url" placeholder="https://..."></label>
            </div>
            <button class="btn btn-primary btn-sm">Upload</button>
        </form>
    </div>
    <div class="panel card-3d" style="margin-top:16px"><header class="panel-head"><div><h3>Materials</h3></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Title</th><th>Type</th><th>Added by</th><th>Date</th><th></th></tr></thead><tbody>
            <?php foreach($materials as $m):?><tr><td><strong><?= e($m['title']) ?></strong></td><td><?= e(ucfirst($m['material_type'])) ?></td><td><?= e($m['by_name']??'-') ?></td><td><?= e(date('d M Y',strtotime($m['created_at']))) ?></td>
            <td><?php if($m['file_path']):?><a class="btn btn-ghost btn-sm" href="<?= e(url('/'.$m['file_path'])) ?>">Open</a><?php elseif($m['external_url']):?><a class="btn btn-ghost btn-sm" href="<?= e($m['external_url']) ?>" target="_blank" rel="noopener">Link</a><?php endif;?></td></tr><?php endforeach;?>
            <?php if(empty($materials)):?><tr><td colspan="5" class="empty-state">No materials.</td></tr><?php endif;?>
        </tbody></table></div>
    </div>
</div>

<div class="tab-panel" data-panel="feedback">
    <div class="panel-grid">
        <div class="panel card-3d"><header class="panel-head"><div><h3>Submit Feedback</h3></div></header>
            <form method="post" action="<?= e(url('/gen12-groups/'.$g['id'].'/feedback')) ?>" class="member-form">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <label class="field"><span>Rating (1-5)</span><input type="number" name="rating" min="1" max="5"></label>
                    <label class="field"><span>Week ending</span><input type="date" name="week_ending"></label>
                    <label class="field"><span>Comment</span><input name="comment"></label>
                </div>
                <button class="btn btn-primary btn-sm">Submit</button>
            </form>
        </div>
        <div class="panel card-3d"><header class="panel-head"><div><h3>Recent Feedback</h3></div></header>
            <?php if(empty($feedback)):?><p class="empty-state">No feedback yet.</p><?php endif; ?>
            <ul class="timeline-list"><?php foreach($feedback as $fb):?><li><span class="tl-date"><?= e(date('d M',strtotime($fb['created_at']))) ?></span>
                <span class="tl-body"><strong><?= $fb['rating']?'*'.str_repeat('*',(int)$fb['rating']).'☆'.str_repeat('☆',5-(int)$fb['rating']):'No rating' ?></strong>
                <em><?= e($fb['comment']??'') ?><?= $fb['member_name']?' - '.$fb['member_name']:'' ?></em></span></li><?php endforeach;?></ul>
        </div>
    </div>
</div>

<div class="tab-panel" data-panel="activities">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Group Activities</h3></div></header>
        <ul class="timeline-list"><?php foreach($activities as $a):?><li><span class="tl-date"><?= e(date('d M',strtotime($a['activity_date']))) ?></span>
            <span class="tl-body"><strong><?= e(ucfirst($a['type'])) ?><?= $a['participants']?' - '.$a['participants'].' people':'' ?></strong>
            <em><?= e($a['description']??'') ?></em></span></li><?php endforeach;?>
        <?php if(empty($activities)):?><li class="empty-state">No activities recorded.</li><?php endif;?></ul>
    </div>
</div>

<div class="tab-panel" data-panel="support">
    <div class="panel-grid">
        <div class="panel card-3d"><header class="panel-head"><div><h3>Prayer &amp; Support Request</h3><p>Routed to pastoral care &amp; overseer - confidential</p></div></header>
            <form method="post" action="<?= e(url('/gen12-groups/'.$g['id'].'/support')) ?>" class="member-form">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <label class="field"><span>Type</span><select name="request_type"><?php foreach(['prayer','support','counselling','other'] as $t):?><option><?= ucfirst($t) ?></option><?php endforeach;?></select></label>
                    <label class="field"><span>Member (optional)</span><select name="member_id"><option value="">General request</option><?php foreach($members as $m):?><option value="<?= (int)$m['id'] ?>"><?= e($m['name']) ?></option><?php endforeach;?></select></label>
                    <label class="field" style="grid-column:span 2"><span>Description</span><input name="description" required placeholder="What do you need prayer or support with?"></label>
                </div>
                <button class="btn btn-primary btn-sm">Submit request</button>
            </form>
        </div>
        <div class="panel card-3d"><header class="panel-head"><div><h3>Requests</h3></div></header>
            <?php if(empty($support)):?><p class="empty-state">No requests.</p><?php endif; ?>
            <ul class="timeline-list"><?php foreach($support as $s):?><li><span class="tl-date"><?= e(date('d M',strtotime($s['created_at']))) ?></span>
                <span class="tl-body"><strong><?= e(ucfirst($s['request_type'])) ?><?= $s['member_name']?' - '.$s['member_name']:'' ?></strong>
                <em><?= e(substr($s['description'],0,80)) ?> - <span class="badge badge-gold"><?= e(ucfirst(str_replace('_',' ',$s['status']))) ?></span></em></span></li><?php endforeach;?></ul>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.tab-btn').forEach(b=>b.addEventListener('click',()=>{
    document.querySelectorAll('.tab-btn').forEach(x=>x.classList.remove('is-active'));
    document.querySelectorAll('.tab-panel').forEach(x=>x.classList.remove('is-active'));
    b.classList.add('is-active');document.querySelector('.tab-panel[data-panel="'+b.dataset.tab+'"]').classList.add('is-active');
}));
</script>

