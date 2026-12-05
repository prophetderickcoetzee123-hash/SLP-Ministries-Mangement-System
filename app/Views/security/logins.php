<?php /** @var array $sessions @var array $attempts */
$fmt=fn($s)=>$s?date('d M Y H:i',strtotime($s)):'-';
?>
<section class="page-head card-3d"><div><h2>Login Tracker</h2><p>Overseer only - every session and login attempt across the system</p></div></section>
<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= count($sessions) ?></span><span class="strip-label">Tracked sessions</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= count(array_filter($attempts,fn($a)=>$a['successful'])) ?></span><span class="strip-label">Successful (recent)</span></div>
    <div class="strip-card card-3d <?= count(array_filter($attempts,fn($a)=>!$a['successful']))?'strip-finance':'' ?>"><span class="strip-value"><?= count(array_filter($attempts,fn($a)=>!$a['successful'])) ?></span><span class="strip-label">Failed (recent)</span></div>
</section>
<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Active &amp; Recent Sessions</h3><p>Who is logged in / was logged in</p></div></header>
        <div class="table-wrap"><table class="matrix-table">
            <thead><tr><th>User</th><th>Role</th><th>IP</th><th>Device</th><th>Last activity</th><th>Login</th></tr></thead>
            <tbody>
            <?php foreach($sessions as $s): ?>
                <tr><td><strong><?= e($s['name']) ?></strong><br><em style="font-size:11px;color:var(--text-muted)"><?= e($s['email']) ?></em></td>
                    <td><?= e(ucfirst(str_replace('_',' ',$s['role']))) ?></td>
                    <td><code><?= e($s['ip_address']) ?></code></td>
                    <td style="font-size:11px"><?= e(substr($s['user_agent']??'',0,40)) ?></td>
                    <td><?= e($fmt($s['last_activity'])) ?></td>
                    <td><?= e($fmt($s['created_at'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Login Attempts</h3><p>Successes &amp; failures</p></div></header>
        <div class="table-wrap"><table class="matrix-table">
            <thead><tr><th>Email</th><th>IP</th><th>Result</th><th>When</th></tr></thead>
            <tbody>
            <?php foreach($attempts as $a): ?>
                <tr><td><?= e($a['email']) ?></td><td><code><?= e($a['ip_address']) ?></code></td>
                    <td><span class="badge <?= $a['successful']?'badge-blue':'badge-gold' ?>"><?= $a['successful']?'Success':'Failed' ?></span></td>
                    <td><?= e($fmt($a['attempted_at'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>
</div>
