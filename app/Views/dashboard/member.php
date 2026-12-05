<?php
/** @var ?array $member @var ?array $learner @var array $certs */
$levels=[1=>'Babies in Christ',2=>'Foundational Discipleship',3=>'Growing Disciples',4=>'Mature Disciples',5=>'Ministry Leadership & Deployment',6=>'Advanced Ministry Leadership',7=>'Pastoral & Care Foundations',8=>'Discipleship Multiplication',9=>'Apostolic & Prophetic Preparation',10=>'Master Ministry & Legacy'];
?>
<section class="page-head card-3d">
    <div>
        <h2>My Dashboard</h2>
        <p><?= $member ? 'Welcome back, ' . e($member['name']) . ' - here is your learning journey.' : 'Your personal ministry dashboard.' ?></p>
    </div>
</section>

<?php if (!$member): ?>
    <div class="panel card-3d module-placeholder">
        <p>Your account is not yet linked to a member record. Please contact the church administrator.</p>
    </div>
<?php else: ?>
<section class="kpi-grid">
    <div class="kpi-card card-3d">
        <span class="kpi-icon kpi-icon-blue"><?= icon('members') ?></span>
        <strong class="kpi-value" style="font-size:24px"><?= e($member['member_no']) ?></strong>
        <span class="kpi-label">Student ID</span>
        <span class="kpi-sub">Joined <?= e(date('M Y', strtotime($member['joined_at']))) ?></span>
    </div>
    <div class="kpi-card card-3d">
        <span class="kpi-icon kpi-icon-violet"><?= icon('academy') ?></span>
        <strong class="kpi-value" style="font-size:24px"><?= $learner ? 'Level ' . (int) $learner['academy_level'] : '-' ?></strong>
        <span class="kpi-label">Academy Level</span>
        <span class="kpi-sub"><?= $learner ? e($levels[(int) $learner['academy_level']] ?? '') : 'Not enrolled' ?></span>
    </div>
    <div class="kpi-card card-3d">
        <span class="kpi-icon kpi-icon-gold"><?= icon('reports') ?></span>
        <strong class="kpi-value"><?= $learner ? (int) $learner['progress_pct'] . '%' : '-' ?></strong>
        <span class="kpi-label">Course Progress</span>
        <?php if ($learner): ?><div class="progress-bar"><span style="width:<?= (int) $learner['progress_pct'] ?>%"></span></div><?php endif; ?>
    </div>
    <div class="kpi-card card-3d">
        <span class="kpi-icon kpi-icon-cyan"><?= icon('documents') ?></span>
        <strong class="kpi-value"><?= count($certs) ?></strong>
        <span class="kpi-label">Certificates</span>
        <span class="kpi-sub"><?= count(array_filter($certs, fn($c) => $c['status'] === 'issued')) ?> issued</span>
    </div>
</section>

<section class="analytics-grid">
    <div class="panel card-3d span-2">
        <header class="panel-head"><div><h3>Current Course</h3><p><?= $learner ? e($learner['current_course'] ?? 'General enrolment') : 'No active course' ?></p></div></header>
        <?php if ($learner): ?>
            <div class="health-rows">
                <div class="health-row"><span>Status</span><strong><?= e(ucfirst(str_replace('_', ' ', $learner['status']))) ?></strong></div>
                <div class="health-row"><span>Enrolled</span><strong><?= e($learner['enrolled_at'] ? date('d M Y', strtotime($learner['enrolled_at'])) : '-') ?></strong></div>
                <div class="health-row"><span>Progress</span><strong><?= (int) $learner['progress_pct'] ?>%</strong></div>
            </div>
            <div class="progress-bar" style="margin-top:14px"><span style="width:<?= (int) $learner['progress_pct'] ?>%"></span></div>
        <?php else: ?>
            <p class="empty-state">You have no academy enrolment yet. Contact Main Leadership to enrol.</p>
        <?php endif; ?>
    </div>

    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Level Pathway</h3><p>Discipleship &amp; Leadership Academy</p></div></header>
        <ul class="level-path">
            <?php foreach ($levels as $i => $name): ?>
                <li class="<?= $learner && (int) $learner['academy_level'] === $i ? 'current' : ($learner && (int) $learner['academy_level'] > $i ? 'done' : '') ?>">
                    <span class="level-dot"></span>
                    <span>Level <?= $i ?> - <?= e($name) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="panel card-3d span-2">
        <header class="panel-head"><div><h3>Certificates</h3><p>Your training certifications</p></div></header>
        <?php if (empty($certs)): ?>
            <p class="empty-state">No certificates yet - complete a level to earn one.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="matrix-table">
                    <thead><tr><th>Certificate</th><th>Level</th><th>Status</th><th>Issued</th></tr></thead>
                    <tbody>
                        <?php foreach ($certs as $c): ?>
                            <tr>
                                <td><?= e($c['title']) ?></td>
                                <td><?= (int) $c['level'] ?></td>
                                <td><span class="badge <?= $c['status'] === 'issued' ? 'badge-blue' : 'badge-gold' ?>"><?= e(ucfirst($c['status'])) ?></span></td>
                                <td><?= $c['issued_at'] ? e(date('d M Y', strtotime($c['issued_at']))) : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<section class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>My Training Progress</h3><p>Videos &amp; PDFs at your current level</p></div></header>
    <div style="padding:16px">
        <div class="progress-bar" style="height:14px"><span style="width:<?= (int)($training['pct']??0) ?>%"></span></div>
        <p style="margin-top:10px;font-size:13px;color:var(--text-muted)">
            <?= (int)($training["lessons_done"]??0) ?>/<?= (int)($training["lessons_total"]??0) ?> lessons completed � <strong><?= (int)($training["pct"]??0) ?>% complete</strong>
            <strong><?= (int)($training['pct']??0) ?>% complete</strong>
        </p>
        <a href="<?= e(url('/my-portal')) ?>" class="btn btn-primary btn-sm" style="margin-top:8px">Continue learning →</a>
    </div>
</section>
