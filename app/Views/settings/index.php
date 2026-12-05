<?php /** @var array $s @var array $stats @var string $php @var string $db @var int $disk_free_mb @var array $deleted */
?>
<section class="page-head card-3d"><div><h2>System Settings</h2><p>Church configuration, security and system information</p></div></header></section>

<!-- Recycle bin - removed profiles -->
<div class="panel card-3d" style="margin-top:18px">
    <header class="panel-head"><div><h3>🗑 Recycle Bin - Removed Profiles</h3><p>Removed profiles are hidden everywhere and cannot log in. All records are kept until permanently deleted.</p></div></header>
    <div class="table-wrap">
        <table class="matrix-table">
            <thead><tr><th>Member</th><th>Removed on</th><th style="text-align:right">Actions</th></tr></thead>
            <tbody>
                <?php if (empty($deleted)): ?>
                    <tr><td colspan="3" class="empty-state" style="text-align:center;padding:24px">Bin is empty - no removed profiles.</td></tr>
                <?php endif; ?>
                <?php foreach ($deleted as $d): ?>
                    <tr>
                        <td><strong><?= e($d['name']) ?></strong><br><code><?= e($d['member_no']) ?></code></td>
                        <td><?= e(date('d M Y H:i', strtotime($d['deleted_at']))) ?></td>
                        <td style="text-align:right;white-space:nowrap">
                            <form method="post" action="<?= e(url('/members/'.$d['id'].'/restore')) ?>" style="display:inline"><?= csrf_field() ?><button class="btn btn-primary btn-sm">↩ Restore</button></form>
                            <form method="post" action="<?= e(url('/members/'.$d['id'].'/purge')) ?>" style="display:inline" onsubmit="return confirm('PERMANENTLY delete <?= e($d['name']) ?> and ALL their records? This cannot be undone.')"><?= csrf_field() ?><button class="btn btn-danger btn-sm">✕ Delete forever</button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>


<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['users'] ?></span><span class="strip-label">Users</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['members'] ?></span><span class="strip-label">Members</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['sessions'] ?></span><span class="strip-label">Sessions</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['audit'] ?></span><span class="strip-label">Audit events</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['rules'] ?></span><span class="strip-label">Active rules</span></div>
</section>

<?php if ((auth_user()['role'] ?? '') === 'apostolic_overseer' && !empty($deleted)): ?>
<section class="panel card-3d" style="border:2px solid var(--danger,#D94B54);margin-bottom:16px">
    <form method="post" action="<?= e(url('/settings/purge-all')) ?>" onsubmit="return confirm('DELETE ALL <?= count($deleted) ?> recycled profile(s) FOREVER? This cannot be undone.')">
        <?= csrf_field() ?>
        <button class="btn" style="background:var(--danger,#D94B54);color:#fff;font-weight:700;padding:12px 22px">&#128465; DELETE ALL FOREVER (<?= count($deleted) ?> in bin)</button>
        <span style="margin-left:10px;font-size:12px;color:var(--text-muted)">Permanently wipes every removed profile + all their records. Overseer only.</span>
    </form>
</section>
<?php endif; ?>
<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Church Configuration</h3><p>Core settings - Overseer &amp; Administration only</p></div></header>
        <form method="post" action="<?= e(url('/settings/save')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid">
                <label>Church name<input name="church_name" value="<?= e($s['church_name']??'') ?>"></label>
                <label>Location<input name="location" value="<?= e($s['location']??'') ?>"></label>
                <label>Sunday service<input name="service_sunday" value="<?= e($s['service_sunday']??'') ?>" placeholder="09:00"></label>
                <label>Tuesday service<input name="service_tuesday" value="<?= e($s['service_tuesday']??'') ?>" placeholder="18:30"></label>
                <label>Timezone<input name="timezone" value="<?= e($s['timezone']??'') ?>"></label>
                <label>Currency<input name="currency" value="<?= e($s['currency']??'') ?>"></label>
                <label>Session hours<input name="session_hours" type="number" value="<?= e($s['session_hours']??'8') ?>"></label>
                <label>MFA required for admins<select name="mfa_required"><option value="0" <?= ($s['mfa_required']??'0')==='0'?'selected':'' ?>>No</option><option value="1" <?= ($s['mfa_required']??'0')==='1'?'selected':'' ?>>Yes</option></select></label>
            </div>
            <button class="btn btn-primary" style="margin-top:12px">Save settings</button>
        </form>
    </div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>System Information</h3></div></header>
        <ul class="timeline-list">
            <li><span class="tl-body"><strong>PHP</strong><em><?= e($php) ?></em></span></li>
            <li><span class="tl-body"><strong>MySQL</strong><em><?= e($db) ?></em></span></li>
            <li><span class="tl-body"><strong>Disk free</strong><em><?= $disk_free_mb ?> MB</em></span></li>
            <li><span class="tl-body"><strong>Timezone</strong><em><?= e($s['timezone']??'Africa/Windhoek') ?></em></span></li>
            <li><span class="tl-body"><strong>Environment</strong><em><?= e($_ENV['APP_ENV'] ?? 'local') ?></em></span></li>
        </ul>
        <hr style="margin:14px 0;border:none;border-top:1px solid rgba(145,169,231,.2)">
        <p style="font-size:12px;color:var(--text-muted)">Backups run via <code>scripts/backup.php</code> daily - Automation via <code>scripts/cron.php</code> - Health check at <code>/health.php</code></p>
    </div>
</div>

