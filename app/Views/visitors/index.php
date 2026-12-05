<?php /** @var array $rows @var array $stats @var string $q @var string $status @var array $statuses @var string $welcomeUrl */
$statusLabel = fn($s) => ucwords(str_replace('_',' ',$s));
$badge = ['new_visitor'=>'badge-blue','awaiting_assignment'=>'badge-gold','contact_attempted'=>'badge-gold','contacted'=>'badge-blue','awaiting_response'=>'badge-gold','invited_back'=>'badge-blue','returned'=>'badge-blue','invited_gen12'=>'badge-gold','connected_gen12'=>'badge-blue','became_member'=>'badge-blue','followup_completed'=>'badge-blue','no_response'=>'badge-gold','do_not_contact'=>'badge-gold'];
$typeLabel = fn($v) => $v['visitor_type'] ? ucwords(str_replace('_',' ',$v['visitor_type'])) . ($v['source']==='qr_welcome' ? ' · QR' : '') : ($v['is_returning'] ? 'Returning' : 'First-time');
?>
<section class="page-head card-3d">
    <div><h2>Visitors</h2><p><?= $stats['new'] ?> this month - <?= $stats['conversion'] ?>% visitor→member conversion</p></div>
    <div class="head-actions"><a href="<?= e(url('/visitors/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Register visitor</a></div>
</section>

<div class="panel card-3d" style="margin-bottom:20px;display:flex;align-items:center;gap:18px;flex-wrap:wrap">
    <div style="text-align:center">
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=<?= urlencode($welcomeUrl ?? url('/welcome')) ?>" alt="QR code" width="110" height="110" style="border-radius:10px;border:1px solid var(--pm-line,#E4E9F4)">
    </div>
    <div style="flex:1;min-width:220px">
        <h3 style="margin:0 0 4px">Welcome QR check-in</h3>
        <p style="margin:0 0 8px;font-size:13px;color:var(--text-muted)">Scan with any phone camera - visitors fill the welcome form with no login. Submissions land here automatically.</p>
        <code style="font-size:12px;word-break:break-all"><?= e($welcomeUrl ?? url('/welcome')) ?></code>
        <div style="margin-top:8px"><a href="<?= e($welcomeUrl ?? url('/welcome')) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Open welcome page</a> <button class="btn btn-ghost btn-sm" onclick="window.print()">Print QR</button></div>
    </div>
</div>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['new'] ?></span><span class="strip-label">New (this month)</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['first'] ?></span><span class="strip-label">First-time</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['returning'] ?></span><span class="strip-label">Returning</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['returned'] ?></span><span class="strip-label">Came back</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['gen12'] ?></span><span class="strip-label">Connected to GEN12</span></div>
    <div class="strip-card card-3d strip-finance"><span class="strip-value"><?= $stats['conversion'] ?>%</span><span class="strip-label">→ Member conversion</span></div>
</section>

<div class="panel card-3d filter-panel">
    <form method="get" class="member-filters">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search visitors..." class="filter-search">
        <select name="status"><option value="">All statuses</option>
            <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= $statusLabel($s) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(url('/visitors')) ?>" class="btn btn-ghost btn-sm">Reset</a>
    </form>
</div>

<div class="panel card-3d">
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Visitor</th><th>Visit date</th><th>Service</th><th>Type</th><th>Status</th><th>Follow-up owner</th><th>Priority</th><th></th></tr></thead>
        <tbody>
        <?php if (empty($rows)): ?><tr><td colspan="8" class="empty-state" style="text-align:center;padding:24px">No visitors found.</td></tr><?php endif; ?>
        <?php foreach ($rows as $v): ?>
            <tr>
                <td><strong><?= e($v['name']) ?></strong><br><span style="font-size:12px;color:var(--text-muted)"><?= e($v['phone'] ?? '') ?><?= $v['heard_about'] ? ' - via ' . e($v['heard_about']) : '' ?></span></td>
                <td><?= e(date('d M Y', strtotime($v['visit_date']))) ?></td>
                <td><?= e($v['service_attended'] ?? '-') ?></td>
                <td><?= e($typeLabel($v)) ?></td>
                <td><span class="badge <?= $badge[$v['status']] ?? 'badge-gold' ?>"><?= $statusLabel($v['status']) ?></span></td>
                <td><?= e($v['assignee'] ?? 'Unassigned') ?></td>
                <td><?= $v['priority'] !== 'normal' ? '<span class="badge badge-gold">' . e(ucfirst($v['priority'])) . '</span>' : '-' ?></td>
                <td><a href="<?= e(url('/visitors/' . $v['id'])) ?>" class="btn btn-ghost btn-sm">Profile</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
