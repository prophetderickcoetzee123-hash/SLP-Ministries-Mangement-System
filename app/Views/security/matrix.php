<?php
/** @var array $roles @var array $permissions @var array $matrix @var array $stats @var array $recentAudit */
$roleKeys = array_keys($roles);
?>
<section class="page-head card-3d">
    <div>
        <h2>Security &amp; Users</h2>
        <p>Role-based access control matrix, authentication security and audit trail.</p>
    </div>
</section>

<!-- Security posture cards -->
<section class="kpi-grid">
    <div class="kpi-card card-3d">
        <span class="kpi-icon kpi-icon-blue"><?= icon('security') ?></span>
        <strong class="kpi-value"><?= (int) $stats['users'] ?></strong>
        <span class="kpi-label">User Accounts</span>
        <span class="kpi-sub"><?= (int) $stats['mfa_enrolled'] ?> with MFA enrolled</span>
    </div>
    <div class="kpi-card card-3d">
        <span class="kpi-icon kpi-icon-cyan"><?= icon('search') ?></span>
        <strong class="kpi-value"><?= (int) $stats['active_sessions'] ?></strong>
        <span class="kpi-label">Active Sessions</span>
        <span class="kpi-sub">Last 35 minutes</span>
    </div>
    <div class="kpi-card card-3d">
        <span class="kpi-icon kpi-icon-gold"><?= icon('bell') ?></span>
        <strong class="kpi-value"><?= (int) $stats['failed_logins24h'] ?></strong>
        <span class="kpi-label">Failed Logins (24h)</span>
        <span class="kpi-sub">Rate-limited after 5 attempts</span>
    </div>
    <div class="kpi-card card-3d">
        <span class="kpi-icon kpi-icon-violet"><?= icon('reports') ?></span>
        <strong class="kpi-value"><?= (int) $stats['audit_events'] ?></strong>
        <span class="kpi-label">Audit Events</span>
        <span class="kpi-sub">All sensitive actions logged</span>
    </div>
</section>

<!-- Permission matrix -->
<div class="panel card-3d">
    <header class="panel-head">
        <div><h3>Permission Matrix</h3><p>Which roles can access each module - enforced server-side</p></div>
        <span class="badge badge-gold">RBAC</span>
    </header>
    <div class="table-wrap">
        <table class="matrix-table">
            <thead>
                <tr>
                    <th>Module</th>
                    <?php foreach ($roles as $label): ?><th><?= e($label) ?></th><?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($matrix as $row): ?>
                    <tr>
                        <td class="matrix-module"><?= e($row['module']) ?></td>
                        <?php foreach ($roleKeys as $rk): ?>
                            <?php $allowed = in_array('*', $permissions[$rk] ?? [], true) || in_array($row['permission'], $permissions[$rk] ?? [], true); ?>
                            <td class="matrix-cell <?= $allowed ? 'yes' : 'no' ?>"><?= $allowed ? 'OK' : '-' ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Recent audit -->
<div class="panel card-3d" style="margin-top:20px">
    <header class="panel-head">
        <div><h3>Recent Audit Trail</h3><p>Latest security &amp; system events</p></div>
    </header>
    <?php if (empty($recentAudit)): ?>
        <p class="empty-state">No audit events recorded yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="matrix-table">
                <thead><tr><th>When</th><th>User</th><th>Action</th><th>Module</th><th>Description</th><th>IP</th></tr></thead>
                <tbody>
                    <?php foreach ($recentAudit as $a): ?>
                        <tr>
                            <td><?= e(date('d M H:i', strtotime($a['created_at']))) ?></td>
                            <td><?= e($a['user_name'] ?? '-') ?></td>
                            <td><code><?= e($a['action']) ?></code></td>
                            <td><?= e($a['module'] ?? '-') ?></td>
                            <td><?= e($a['description'] ?? '') ?></td>
                            <td><?= e($a['ip_address'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
