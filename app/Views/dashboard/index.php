<?php
/** @var array $stats @var array $charts @var array $range @var callable $can */
$user = auth_user();
// Greeting name: team leaders → "Team X - Leader"; titled users → "Title FirstName"; others → full name.
$__uid = (int) ($user['id'] ?? 0);
$__isMainYL = ($user['role'] ?? '') === 'youth_leader' && trim((string) ($user['title'] ?? '')) === 'Youth Leader';
$__yt = $__isMainYL ? null : \App\Core\Database::one(
    "SELECT t.name AS team, COALESCE(
        (SELECT m2.name FROM members m2 WHERE m2.user_id = t.leader_user_id AND m2.deleted_at IS NULL LIMIT 1),
        lm.name, u.name) AS leader
       FROM youth_teams t
       LEFT JOIN members lm ON lm.id = t.leader_id
       LEFT JOIN users u ON u.id = t.leader_user_id
      WHERE t.leader_user_id = ? OR t.leader_id = (SELECT id FROM members WHERE user_id = ?)
      LIMIT 1",
    [$__uid, $__uid]
);
if ($__yt) {
    $__team = trim((string) $__yt['team']);
    $__teamLabel = preg_match('/\s+Team$/i', $__team) ? 'Team ' . trim((string) preg_replace('/\s+Team$/i', '', $__team)) : $__team;
    $__leaderFirst = explode(' ', trim((string) ($__yt['leader'] ?? '')))[0];
    $role = trim($__teamLabel . ($__leaderFirst !== '' ? ' - ' . $__leaderFirst : ''));
} else {
    $__title = trim((string) ($user['title'] ?? ''));
    $__first = explode(' ', (string) ($user['name'] ?? ''))[0];
    $role = $__title !== '' ? trim($__title . ' ' . $__first) : trim((string) ($user['name'] ?? 'Church Staff'));
}
$greeting = match (true) {
    (int) date('G') < 12 => 'Good morning',
    (int) date('G') < 17 => 'Good afternoon',
    default              => 'Good evening',
};
$fmt = static fn ($n) => number_format((int) $n);
$money = static fn ($n) => 'NAD ' . number_format((float) $n, 2);
$qs = static fn (string $r) => url('/dashboard?range=' . $r);
?>

<!-- ===== Premium welcome hero ===== -->
<section class="page-head card-3d" style="display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;padding:26px 28px">
    <div>
        <p style="font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--pm-gold-soft,#E8C96A);margin:0 0 6px">Springs of Life Prophetic Ministries</p>
        <h2 style="margin:0;font-size:26px;font-weight:800"><?= e($greeting) ?>, <?= e($role) ?></h2>
        <p style="margin:6px 0 0;font-size:13.5px;opacity:.85"><?= e(date('l, d F Y')) ?> &middot; Otjiwarongo &middot; Arena of Liberty</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="<?= e(url('/members/create')) ?>" class="btn btn-gold btn-sm">+ Register Member</a>
        <?php if (($can ?? fn()=>false)('finance')): ?>
        <a href="<?= e(url('/finance')) ?>" class="btn btn-ghost btn-sm" style="background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.25)">Record Income</a>
        <?php endif; ?>
        <a href="<?= e(url('/calendar')) ?>" class="btn btn-ghost btn-sm" style="background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.25)">New Event</a>
        <a href="<?= e(url('/academy')) ?>" class="btn btn-ghost btn-sm" style="background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.25)">Academy</a>
    </div>
</section>

<!-- ===== Filter bar ===== -->
<section class="filter-bar card-3d" style="background:#fff;border:1px solid var(--pm-line,#E4E9F4);box-shadow:0 1px 3px rgba(11,27,63,.06);padding:10px 18px">
    <form class="range-filter" method="get" action="<?= e(url('/dashboard')) ?>" style="margin-left:auto">
        <div class="panel-tabs">
            <?php foreach (['today' => 'Today', 'week' => 'Week', 'month' => 'Month', 'quarter' => 'Quarter', 'year' => 'Year'] as $k => $lbl): ?>
                <button type="submit" name="range" value="<?= $k ?>" class="<?= $range['key'] === $k ? 'is-active' : '' ?>"><?= $lbl ?></button>
            <?php endforeach; ?>
        </div>
        <div class="custom-range">
            <input type="date" name="from" value="<?= e($range['from']) ?>">
            <span>→</span>
            <input type="date" name="to" value="<?= e($range['to']) ?>">
            <button type="submit" name="range" value="custom" class="btn btn-ghost btn-sm">Apply</button>
        </div>
    </form>
</section>

<!-- ===== Primary KPIs ===== -->
<section class="kpi-grid">
    <a href="<?= e(url('/members')) ?>" class="kpi-card card-3d">
        <div class="kpi-top"><span class="kpi-icon kpi-icon-blue"><?= icon('members') ?></span>
            <span class="kpi-trend <?= $stats['growth']['growth'] >= 0 ? 'up' : 'down' ?>"><?= $stats['growth']['growth'] >= 0 ? '^' : '▼' ?> <?= abs($stats['growth']['growth']) ?>%</span></div>
        <strong class="kpi-value"><?= $fmt($stats['growth']['total']) ?></strong>
        <span class="kpi-label">Total Members</span>
        <span class="kpi-sub">+<?= $fmt($stats['growth']['new']) ?> new - <?= e(strtolower($range['label'])) ?></span>
    </a>

    <a href="<?= e(url('/visitors')) ?>" class="kpi-card card-3d">
        <div class="kpi-top"><span class="kpi-icon kpi-icon-cyan"><?= icon('visitors') ?></span>
            <span class="kpi-trend up"><?= $fmt($stats['visitors']['converted']) ?> converted</span></div>
        <strong class="kpi-value"><?= $fmt($stats['visitors']['total']) ?></strong>
        <span class="kpi-label">Visitors</span>
        <span class="kpi-sub"><?= $fmt($stats['visitors']['first']) ?> first-time - <?= $fmt($stats['visitors']['returning']) ?> returning</span>
    </a>

    <a href="<?= e(url('/visitors')) ?>" class="kpi-card card-3d">
        <div class="kpi-top"><span class="kpi-icon kpi-icon-violet"><?= icon('calendar') ?></span>
            <span class="kpi-trend up">SingOut</span></div>
        <strong class="kpi-value"><?= $fmt($stats['singout']['total']) ?></strong>
        <span class="kpi-label">Singout Attendance</span>
        <span class="kpi-sub"><?= $fmt($stats['singout']['new']) ?> new - <?= $fmt($stats['singout']['returning']) ?> returning - <?= $fmt($stats['singout']['members']) ?> members</span>
    </a>

    <a href="<?= e(url('/follow-up')) ?>" class="kpi-card card-3d">
        <div class="kpi-top"><span class="kpi-icon kpi-icon-gold"><?= icon('followup') ?></span>
            <span class="kpi-trend <?= $stats['followups']['overdue'] > 0 ? 'down' : 'up' ?>"><?= $stats['followups']['overdue'] ?> overdue</span></div>
        <strong class="kpi-value"><?= $fmt($stats['followups']['pending']) ?></strong>
        <span class="kpi-label">Follow-Ups Pending</span>
        <span class="kpi-sub"><?= $fmt($stats['followups']['done']) ?> completed to date</span>
        <div class="progress-bar"><span style="width:<?= $stats['followups']['done'] + $stats['followups']['pending'] > 0 ? round($stats['followups']['done'] / ($stats['followups']['done'] + $stats['followups']['pending']) * 100) : 0 ?>%"></span></div>
    </a>

    <a href="<?= e(url('/attendance')) ?>" class="kpi-card card-3d">
        <div class="kpi-top"><span class="kpi-icon kpi-icon-blue"><?= icon('attendance') ?></span>
            <span class="kpi-trend up">Avg <?= $fmt($stats['attendance']['avg']) ?></span></div>
        <strong class="kpi-value"><?= $stats['attendance']['latest'] ? $fmt($stats['attendance']['latest']['present']) : '-' ?></strong>
        <span class="kpi-label">Church Attendance</span>
        <span class="kpi-sub"><?= $stats['attendance']['latest'] ? e(date('d M Y', strtotime($stats['attendance']['latest']['service_date']))) : 'No records yet' ?></span>
    </a>

    <a href="<?= e(url('/gen12-groups')) ?>" class="kpi-card card-3d">
        <div class="kpi-top"><span class="kpi-icon kpi-icon-violet"><?= icon('gen12') ?></span>
            <span class="kpi-trend up"><?= $fmt($stats['gen12']['members']) ?> members</span></div>
        <strong class="kpi-value"><?= $fmt($stats['gen12']['groups']) ?></strong>
        <span class="kpi-label">Active GEN12 Groups</span>
        <span class="kpi-sub">Home-cell &amp; discipleship groups</span>
    </a>

    <a href="<?= e(url('/calendar')) ?>" class="kpi-card card-3d">
        <div class="kpi-top"><span class="kpi-icon kpi-icon-gold"><?= icon('calendar') ?></span>
            <span class="kpi-trend up">Upcoming</span></div>
        <strong class="kpi-value"><?= $fmt($stats['events']['upcoming']) ?></strong>
        <span class="kpi-label">Upcoming Events</span>
        <span class="kpi-sub">Services, prayer meetings &amp; programmes</span>
    </a>
</section>

<!-- ===== Ministry & Academy KPI strip ===== -->
<section class="kpi-strip">
    <a href="<?= e(url('/academy')) ?>" class="strip-card card-3d">
        <span class="strip-value"><?= $fmt($stats['academy']['enrolments']) ?></span>
        <span class="strip-label">Academy Enrolments</span>
        <span class="strip-sub"><?= $fmt($stats['academy']['active']) ?> active - <?= $fmt($stats['academy']['inactive']) ?> inactive learners</span>
    </a>
    <a href="<?= e(url('/academy')) ?>" class="strip-card card-3d">
        <span class="strip-value"><?= $stats['academy']['completion'] ?>%</span>
        <span class="strip-label">Course Completion</span>
        <div class="progress-bar"><span style="width:<?= $stats['academy']['completion'] ?>%"></span></div>
    </a>
    <a href="<?= e(url('/academy')) ?>" class="strip-card card-3d">
        <span class="strip-value"><?= $fmt($stats['academy']['ready_next']) ?></span>
        <span class="strip-label">Ready for Next Level</span>
        <span class="strip-sub"><?= $fmt($stats['academy']['cert_pending']) ?> certificates pending approval</span>
    </a>
    <a href="<?= e(url('/sunday-school')) ?>" class="strip-card card-3d">
        <span class="strip-value"><?= $fmt($stats['ministries']['sunday_school']) ?></span>
        <span class="strip-label">Sunday School</span>
        <span class="strip-sub">Latest session attendance</span>
    </a>
    <a href="<?= e(url('/youth')) ?>" class="strip-card card-3d">
        <span class="strip-value"><?= $fmt($stats['ministries']['youth']) ?></span>
        <span class="strip-label">Youth Ministry</span>
        <span class="strip-sub">Latest session attendance</span>
    </a>
    <a href="<?= e(url('/outreach')) ?>" class="strip-card card-3d">
        <span class="strip-value"><?= $fmt($stats['outreach']['activities']) ?></span>
        <span class="strip-label">Outreach Activities</span>
        <span class="strip-sub">+<?= $fmt($stats['outreach']['new_connections']) ?> new connections</span>
    </a>
    <?php if ($stats['finance']): ?>
    <a href="<?= e(url('/finance')) ?>" class="strip-card card-3d strip-finance">
        <span class="strip-value"><?= $money($stats['finance']['total']) ?></span>
        <span class="strip-label">Giving (<?= e(strtolower($range['label'])) ?>)</span>
        <span class="strip-sub"><?= round($stats['finance']['mobile_pct']) ?>% via mobile giving</span>
    </a>
    <?php endif; ?>
</section>

<!-- ===== Analytics grid ===== -->
<section class="analytics-grid">

    <div class="panel card-3d span-2">
        <header class="panel-head">
            <div><h3>Membership Growth</h3><p>New members - <?= e(strtolower($range['label'])) ?></p></div>
            <a href="<?= e(url('/reports')) ?>" class="panel-link">Report</a>
        </header>
        <div class="chart-box chart-tall"><canvas id="growthChart"></canvas></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Visitor Conversion</h3><p>First-time vs returning</p></div></header>
        <div class="chart-box"><canvas id="visitorsChart"></canvas></div>
    </div>

    <div class="panel card-3d span-2">
        <header class="panel-head">
            <div><h3>Church Attendance Trend</h3><p>Service attendance - <?= e(strtolower($range['label'])) ?></p></div>
        </header>
        <div class="chart-box chart-tall"><canvas id="attendanceChart"></canvas></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>GEN12 Participation</h3><p>Latest session by group</p></div></header>
        <div class="chart-box"><canvas id="gen12Chart"></canvas></div>
        <div class="chart-legend" id="gen12Legend"></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Academy Status</h3><p>Learner distribution</p></div></header>
        <div class="chart-box"><canvas id="academyChart"></canvas></div>
        <div class="chart-legend" id="academyLegend"></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Training by Level</h3><p>Average progress per academy level</p></div></header>
        <div class="chart-box"><canvas id="levelChart"></canvas></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Follow-Up Performance</h3><p>Completion status</p></div></header>
        <div class="chart-box"><canvas id="followChart"></canvas></div>
        <div class="chart-legend" id="followLegend"></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Department Performance</h3><p>Six leadership lanes</p></div></header>
        <div class="chart-box chart-tall"><canvas id="lanesChart"></canvas></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Department Radar</h3><p>Lane completion across all departments</p></div></header>
        <div class="chart-box"><canvas id="radarChart"></canvas></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Level Test Trend</h3><p>Average test score - last 12 weeks</p></div></header>
        <div class="chart-box"><canvas id="testTrendChart"></canvas></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Member Categories</h3><p>Active membership breakdown</p></div></header>
        <div class="chart-box"><canvas id="categoryChart"></canvas></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Topic Completion Funnel</h3><p>Lessons completed per level</p></div></header>
        <div class="chart-box"><canvas id="funnelChart"></canvas></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Leadership Monitoring</h3><p>Lane status &amp; issues</p></div></header>
        <?php if (empty($charts['lanes'])): ?><p class="empty-state">No lane data.</p><?php else: ?>
        <ul class="timeline-list">
            <?php foreach ($charts['lanes'] as $ln):
                $st = strtolower($ln['status'] ?? 'on_track');
                $bad = str_contains($st,'critical')||str_contains($st,'overdue');
                $warn = str_contains($st,'risk')||str_contains($st,'late');
                $badge = $bad ? 'badge-red' : ($warn ? 'badge-gold' : 'badge-blue');
                $dot = $bad ? '#D94B4B' : ($warn ? '#E5A12B' : '#259B65');
            ?>
            <li><span class="tl-body"><strong><span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:<?= $dot ?>;margin-right:6px"></span><?= e($ln['name']) ?></strong><em><?= (int)($ln['current_pct']??0) ?>% complete - <?= (int)($ln['pending_issues']??0) ?> open issues <span class="badge <?= $badge ?>"><?= e(ucfirst(str_replace('_',' ',$ln['status']??'on track'))) ?></span></em></span></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>

    <?php if (($can ?? fn()=>false)('finance')): ?>
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Monthly Giving</h3><p>This month by category</p></div><a href="<?= e(url('/finance')) ?>" class="panel-link">Finance →</a></header>
        <?php if (empty($charts['giving'])): ?><p class="empty-state">No giving recorded this month.</p><?php else:
            $gt = array_sum(array_map(fn($g)=>$g['total'], $charts['giving'])); ?>
        <div style="font-size:26px;font-weight:800;color:var(--navy-800);margin-bottom:10px"><?= $money($gt) ?></div>
        <ul class="timeline-list">
            <?php foreach ($charts['giving'] as $g): ?>
            <li><span class="tl-body"><strong><?= e(ucfirst(str_replace('_',' ',$g['category']))) ?></strong><em><?= $money($g['total']) ?> - <?= (int)$g['txns'] ?> transactions</em></span></li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Member Engagement Heatmap</h3><p>Church activity by weekday - last 12 weeks</p></div></header>
        <div class="heatmap" id="heatmap"></div>
        <div class="heatmap-scale"><span>Less</span><i class="hm-0"></i><i class="hm-1"></i><i class="hm-2"></i><i class="hm-3"></i><i class="hm-4"></i><span>More</span></div>
    </div>

    <div class="panel card-3d">
        <header class="panel-head">
            <div><h3>Upcoming Activities</h3><p>Church calendar timeline</p></div>
            <a href="<?= e(url('/calendar')) ?>" class="panel-link">Calendar</a>
        </header>
        <ul class="timeline-list">
            <?php if (empty($charts['timeline'])): ?><li class="empty-state">No upcoming events.</li><?php endif; ?>
            <?php foreach ($charts['timeline'] as $ev): ?>
                <li>
                    <span class="tl-date"><?= e(date('d M', strtotime($ev['date']))) ?></span>
                    <span class="tl-body">
                        <strong><?= e($ev['title']) ?></strong>
                        <em><?= e(ucfirst(str_replace('-', ' ', $ev['type'] ?? 'other'))) ?><?= $ev['location'] ? ' - ' . e($ev['location']) : '' ?></em>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="panel card-3d">
        <header class="panel-head">
            <div><h3>Upcoming Birthdays</h3><p>Next 30 days</p></div>
            <a href="<?= e(url('/birthdays')) ?>" class="panel-link">View all</a>
        </header>
        <ul class="birthday-list">
            <?php if (empty($charts['birthdays'])): ?><li class="empty-state">No birthdays in the next 30 days.</li><?php endif; ?>
            <?php foreach ($charts['birthdays'] as $b): ?>
                <li>
                    <span class="avatar"><?= e(strtoupper(substr($b['name'], 0, 1))) ?></span>
                    <span class="bday-name"><?= e($b['name']) ?></span>
                    <span class="bday-date"><?= e(date('d M', strtotime($b['birth_date']))) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<script>
// Remember scroll position across dashboard filter reloads so the page doesn't jump to top.
(function(){
    var KEY = 'slp_dash_scroll';
    document.querySelectorAll('form.range-filter').forEach(function(f){
        f.addEventListener('submit', function(){ sessionStorage.setItem(KEY, String(window.scrollY)); });
    });
    document.querySelectorAll('a').forEach(function(a){
        if (a.href && a.href.indexOf('/dashboard') !== -1) {
            a.addEventListener('click', function(){ sessionStorage.setItem(KEY, String(window.scrollY)); });
        }
    });
    var y = sessionStorage.getItem(KEY);
    if (y !== null) {
        sessionStorage.removeItem(KEY);
        if ('scrollRestoration' in history) { history.scrollRestoration = 'manual'; }
        var target = parseInt(y, 10) || 0;
        // Layout (charts/cards) finishes after load - keep restoring until it sticks.
        [0, 100, 300, 600, 1000, 1600].forEach(function(ms){
            setTimeout(function(){ window.scrollTo(0, target); }, ms);
        });
    }
})();
</script>
