<?php
/** @var array $member @var ?array $group @var ?array $leader @var ?array $lane @var ?array $learner @var array $certs @var array $attendance @var array $followups @var array $activities @var bool $canMerge @var bool $canFinance @var bool $canPastoral @var array $dupes */
$tabs = [
    'personal'   => 'Personal Information',
    'church'     => 'Church Connection',
    'gen12'      => 'GEN12 Group',
    'attendance' => 'Attendance',
    'followup'   => 'Follow-Up History',
    'academy'    => 'Training & Academy',
    'certs'      => 'Certificates',
    'departments'=> 'Departments',
    'journey'    => 'Spiritual Journey',
    'timeline'   => 'Activity Timeline',
];
$levels=[1=>'Babies in Christ',2=>'Foundational Discipleship',3=>'Growing Disciples',4=>'Mature Disciples',5=>'Ministry Leadership & Deployment',6=>'Advanced Ministry Leadership',7=>'Pastoral & Care Foundations',8=>'Discipleship Multiplication',9=>'Apostolic & Prophetic Preparation',10=>'Master Ministry & Legacy'];
$photo = $member['photo_path'] ? url('/' . $member['photo_path']) : null;
$age = $member['birth_date'] ? (int) date_diff(date_create($member['birth_date']), date_create('today'))->y : null;
?>

<section class="page-head card-3d">
    <div class="member-head">
        <?php if ($photo): ?><img class="member-photo" src="<?= e($photo) ?>" alt=""><?php else: ?><span class="avatar member-photo"><?= e(strtoupper(substr($member['name'],0,1))) ?></span><?php endif; ?>
        <div>
            <h2><?= e($member['name']) ?> <?= $member['preferred_name'] ? '<em style="font-size:14px;color:var(--text-muted);font-weight:600">"' . e($member['preferred_name']) . '"</em>' : '' ?></h2>
            <p><code><?= e($member['member_no']) ?></code> - <?= e(ucwords(str_replace('_',' ',$member['member_category']))) ?> - <?= e(ucfirst($member['status'])) ?></p>
        </div>
    </div>
    <div class="head-actions">
        <?php if (in_array(\App\Core\Auth::user()['role'] ?? '', ['apostolic_overseer','administration_leader'], true)): ?>
        <?php if (empty($member['tracking_active'])): ?>
        <form method="post" action="<?= e(url('/members/'.$member['id'].'/track')) ?>" onsubmit="return confirm('Activate tracking for <?= e($member['name']) ?>?')"><?= csrf_field() ?><button class="btn btn-gold" style="font-size:15px;padding:12px 22px;font-weight:700">▶ START TRACKING</button></form>
        <?php else: ?><span class="badge badge-blue">● Tracking active</span><?php endif; ?>
        <?php endif; ?>
        <a href="<?= e(url('/members/' . $member['id'] . '/edit')) ?>" class="btn btn-primary"><?= icon('settings') ?> Edit</a>
        <?php if ((\App\Core\Auth::user()['role'] ?? '') === 'apostolic_overseer'): ?>
        <form method="post" action="<?= e(url('/members/'.$member['id'].'/delete')) ?>" onsubmit="return confirm('Remove <?= e($member['name']) ?> from the system? This cannot be undone.')"><?= csrf_field() ?><button class="btn btn-danger">✕ Remove</button></form>
        <?php endif; ?>
    </div>
</section>

<!-- Tab bar -->
<div class="tabs card-3d">
    <?php foreach ($tabs as $key => $label): ?>
        <button class="tab-btn <?= $key === 'personal' ? 'is-active' : '' ?>" data-tab="<?= $key ?>"><?= e($label) ?></button>
    <?php endforeach; ?>
</div>

<!-- ============ PERSONAL ============ -->
<div class="tab-panel is-active" data-panel="personal">
    <div class="panel-grid">
        <div class="panel card-3d">
            <header class="panel-head"><div><h3>Identity</h3></div></header>
            <dl class="detail-list">
                <div><dt>First name</dt><dd><?= e($member['first_name'] ?? '-') ?></dd></div>
                <div><dt>Surname</dt><dd><?= e($member['surname'] ?? '-') ?></dd></div>
                <div><dt>Preferred name</dt><dd><?= e($member['preferred_name'] ?? '-') ?></dd></div>
                <div><dt>Date of birth</dt><dd><?= $member['birth_date'] ? e(date('d M Y', strtotime($member['birth_date']))) . ($age !== null ? " ({$age})" : '') : '-' ?></dd></div>
                <div><dt>Gender</dt><dd><?= e($member['gender'] ? ucfirst($member['gender']) : 'Not provided') ?></dd></div>
            </dl>
        </div>
        <div class="panel card-3d">
            <header class="panel-head"><div><h3>Contact</h3></div></header>
            <dl class="detail-list">
                <div><dt>Phone</dt><dd><?= e($member['phone'] ?? '-') ?></dd></div>
                <div><dt>WhatsApp</dt><dd><?= e($member['whatsapp_number'] ?? '-') ?></dd></div>
                <div><dt>Email</dt><dd><?= e($member['email'] ?? '-') ?></dd></div>
                <div><dt>Address</dt><dd><?= e($member['address'] ?? '-') ?></dd></div>
                <div><dt>Emergency contact</dt><dd><?= e($member['emergency_contact_name'] ?? '-') ?><?= $member['emergency_contact_phone'] ? ' - ' . e($member['emergency_contact_phone']) : '' ?></dd></div>
            </dl>
        </div>
        <div class="panel card-3d">
            <header class="panel-head"><div><h3>Consent &amp; Account</h3></div></header>
            <dl class="detail-list">
                <div><dt>WhatsApp consent</dt><dd><?= $member['consent_whatsapp'] ? 'Yes' : 'No' ?></dd></div>
                <div><dt>SMS consent</dt><dd><?= $member['consent_sms'] ? 'Yes' : 'No' ?></dd></div>
                <div><dt>Email consent</dt><dd><?= $member['consent_email'] ? 'Yes' : 'No' ?></dd></div>
                <div><dt>Account status</dt><dd><?= e(ucfirst($member['account_status'])) ?></dd></div>
                <div><dt>Member since</dt><dd><?= e(date('d M Y', strtotime($member['joined_at']))) ?></dd></div>
                <div><dt>Record created</dt><dd><?= e(date('d M Y', strtotime($member['created_at']))) ?></dd></div>
            </dl>
        </div>
    </div>
</div>

<!-- ============ CHURCH CONNECTION ============ -->
<div class="tab-panel" data-panel="church">
    <div class="panel-grid">
        <div class="panel card-3d">
            <header class="panel-head"><div><h3>Important Dates</h3></div></header>
            <dl class="detail-list">
                <div><dt>First connected</dt><dd><?= e(date('d M Y', strtotime($member['joined_at']))) ?></dd></div>
                <div><dt>Baptism</dt><dd><?= $member['baptism_date'] ? e(date('d M Y', strtotime($member['baptism_date']))) : '-' ?></dd></div>
                <div><dt>Dedication</dt><dd><?= $member['dedication_date'] ? e(date('d M Y', strtotime($member['dedication_date']))) : '-' ?></dd></div>
            </dl>
        </div>
        <div class="panel card-3d">
            <header class="panel-head"><div><h3>Status</h3></div></header>
            <dl class="detail-list">
                <div><dt>Membership status</dt><dd><span class="badge badge-blue"><?= e(ucfirst($member['status'])) ?></span></dd></div>
                <div><dt>Category</dt><dd><?= e(ucwords(str_replace('_',' ',$member['member_category']))) ?></dd></div>
                <div><dt>Ministry involvement</dt><dd><?= e($member['ministry_involvement'] ?? '-') ?></dd></div>
            </dl>
        </div>
    </div>
</div>

<!-- ============ GEN12 ============ -->
<div class="tab-panel" data-panel="gen12">
    <div class="panel-grid">
        <div class="panel card-3d">
            <header class="panel-head"><div><h3>Group Assignment</h3></div></header>
            <?php if ($group): ?>
                <dl class="detail-list">
                    <div><dt>Group</dt><dd><strong><?= e($group['name']) ?></strong></dd></div>
                    <div><dt>Leader</dt><dd><?= e($leader['name'] ?? '-') ?></dd></div>
                    <div><dt>Meeting</dt><dd><?= e($group['meeting_day'] ?? '-') ?> <?= $group['meeting_time'] ? '- ' . e(substr($group['meeting_time'],0,5)) : '' ?></dd></div>
                    <div><dt>Venue</dt><dd><?= e($group['venue'] ?? '-') ?></dd></div>
                </dl>
            <?php else: ?>
                <p class="empty-state">Not assigned to a GEN12 group.</p>
            <?php endif; ?>
        </div>
        <div class="panel card-3d">
            <header class="panel-head"><div><h3>Recent Attendance</h3></div></header>
            <?php if (empty($attendance)): ?><p class="empty-state">No attendance records.</p><?php endif; ?>
            <div class="table-wrap">
                <table class="matrix-table">
                    <thead><tr><th>Date</th><th>Group</th><th>Present</th><th>Absent</th></tr></thead>
                    <tbody>
                        <?php foreach ($attendance as $a): ?>
                            <tr><td><?= e(date('d M Y', strtotime($a['meeting_date']))) ?></td><td><?= e($a['group_name']) ?></td><td><?= (int) $a['present_count'] ?></td><td><?= (int) $a['absent_count'] ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ============ FOLLOW-UP ============ -->
<div class="tab-panel" data-panel="followup">
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Follow-Up History</h3><p>Pastoral &amp; care interactions</p></div></header>
        <?php if (empty($followups)): ?><p class="empty-state">No follow-up records for this member.</p><?php endif; ?>
        <div class="table-wrap">
            <table class="matrix-table">
                <thead><tr><th>Date</th><th>Type</th><th>Description</th><th>Status</th><th>Due</th></tr></thead>
                <tbody>
                    <?php foreach ($followups as $f): ?>
                        <tr>
                            <td><?= e(date('d M Y', strtotime($f['created_at']))) ?></td>
                            <td><?= e(ucwords(str_replace('_',' ',$f['type']))) ?></td>
                            <td><?= e($f['description'] ?? '-') ?></td>
                            <td><span class="badge <?= $f['status']==='completed'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($f['status'])) ?></span></td>
                            <td><?= $f['due_date'] ? e(date('d M Y', strtotime($f['due_date']))) : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============ ACADEMY ============ -->
<div class="tab-panel" data-panel="academy">
    <div class="panel-grid">
        <div class="panel card-3d">
            <header class="panel-head"><div><h3>Learner Profile</h3></div></header>
            <?php if ($learner): ?>
                <dl class="detail-list">
                    <div><dt>Level</dt><dd><strong><?= (int) $learner['academy_level'] ?> - <?= e($levels[(int)$learner['academy_level']] ?? '') ?></strong></dd></div>
                    <div><dt>Current course</dt><dd><?= e($learner['current_course'] ?? '-') ?></dd></div>
                    <div><dt>Status</dt><dd><?= e(ucfirst(str_replace('_',' ',$learner['status']))) ?></dd></div>
                    <div><dt>Progress</dt><dd><?= (int) $learner['progress_pct'] ?>%</dd></div>
                    <div><dt>Enrolled</dt><dd><?= $learner['enrolled_at'] ? e(date('d M Y', strtotime($learner['enrolled_at']))) : '-' ?></dd></div>
                </dl>
                <div class="progress-bar" style="margin-top:12px"><span style="width:<?= (int) $learner['progress_pct'] ?>%"></span></div>
            <?php else: ?>
                <p class="empty-state">No academy enrolment for this member.</p>
                <?php if (\App\Core\Auth::can('academy')): ?>
                <form method="post" action="<?= e(url('/academy/enroll/'.$member['id'])) ?>" onsubmit="return confirm('Enroll in Babies in Christ Training?')"><?= csrf_field() ?><button class="btn btn-primary">Enroll in Training</button></form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="panel card-3d">
            <header class="panel-head"><div><h3>Certificates</h3></div></header>
            <?php if (empty($certs)): ?><p class="empty-state">No certificates.</p><?php endif; ?>
            <div class="table-wrap">
                <table class="matrix-table">
                    <thead><tr><th>Certificate</th><th>Level</th><th>Status</th><th>Issued</th></tr></thead>
                    <tbody>
                        <?php foreach ($certs as $c): ?>
                            <tr><td><?= e($c['title']) ?></td><td><?= (int) $c['level'] ?></td><td><span class="badge badge-blue"><?= e(ucfirst($c['status'])) ?></span></td><td><?= $c['issued_at'] ? e(date('d M Y', strtotime($c['issued_at']))) : '-' ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ============ DEPARTMENTS ============ -->
<div class="tab-panel" data-panel="departments">
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Department Involvement</h3></div></header>
        <dl class="detail-list">
            <div><dt>Lane / department</dt><dd><?= e($lane['name'] ?? '-') ?></dd></div>
            <div><dt>Ministry involvement</dt><dd><?= e($member['ministry_involvement'] ?? '-') ?></dd></div>
            <div><dt>GEN12 group</dt><dd><?= e($group['name'] ?? '-') ?></dd></div>
        </dl>
        <?php if ($canFinance || $canPastoral): ?>
            <p class="panel-note">Restricted sections (finance &amp; pastoral) are visible to authorised roles only.</p>
        <?php endif; ?>
    </div>
</div>

<!-- ============ TIMELINE ============ -->
<div class="tab-panel" data-panel="timeline">
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Member Activity Timeline</h3><p>All recorded actions on this record</p></div></header>
        <?php if (empty($activities)): ?><p class="empty-state">No activity recorded yet.</p><?php endif; ?>
        <ul class="timeline-list">
            <?php foreach ($activities as $a): ?>
                <li>
                    <span class="tl-date"><?= e(date('d M', strtotime($a['created_at']))) ?></span>
                    <span class="tl-body">
                        <strong><?= e(ucwords(str_replace('_',' ',$a['action']))) ?></strong>
                        <em><?= e($a['description'] ?? '') ?><?= $a['user_name'] ? ' - by ' . e($a['user_name']) : '' ?> - <?= e(date('d M Y H:i', strtotime($a['created_at']))) ?></em>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <?php if ($canMerge && !empty($dupes)): ?>
    <div class="panel card-3d" style="margin-top:20px">
        <header class="panel-head"><div><h3>Duplicate Resolution</h3><p>Possible duplicate profiles detected</p></div></header>
        <p class="empty-state" style="padding-top:0">Merge a duplicate record into this one. The duplicate will be archived (never deleted) and all history re-pointed here.</p>
        <div class="table-wrap">
            <table class="matrix-table">
                <thead><tr><th>Duplicate</th><th>Contact</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($dupes as $d): ?>
                        <tr>
                            <td><strong><?= e($d['name']) ?></strong><br><code><?= e($d['member_no']) ?></code></td>
                            <td><?= e($d['phone'] ?? '-') ?><br><span style="font-size:12px;color:var(--text-muted)"><?= e($d['email'] ?? '') ?></span></td>
                            <td>
                                <form method="post" action="<?= e(url('/members/' . $member['id'] . '/merge')) ?>" onsubmit="return confirm('Merge <?= e($d['member_no']) ?> into <?= e($member['member_no']) ?>? This cannot be undone.')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="source_id" value="<?= (int) $d['id'] ?>">
                                    <button class="btn btn-gold btn-sm">Merge into this record</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ============ SPIRITUAL JOURNEY ============ -->
<div class="tab-panel" data-panel="journey">
    <div class="panel card-3d">
        <header class="panel-head"><div><h3><?= e($member['name']) ?>'s Journey</h3><p>Complete spiritual-development timeline - visit to deployment</p></div></header>
        <ul class="timeline-list">
            <?php foreach (($journey ?? []) as $ev): ?>
                <li>
                    <span class="tl-date"><?= $ev['date'] ? e(date('d M Y', strtotime((string)$ev['date']))) : '-' ?></span>
                    <span class="tl-body"><strong><?= e($ev['icon'].' '.$ev['title']) ?></strong><?= $ev['detail'] ? '<em>'.e($ev['detail']).'</em>' : '' ?></span>
                </li>
            <?php endforeach; ?>
            <?php if (empty($journey)): ?><li class="empty-state">No journey events recorded yet.</li><?php endif; ?>
        </ul>
    </div>
</div>

<script>
(function () {
    const tabs = document.querySelectorAll('.tab-btn');
    const panels = document.querySelectorAll('.tab-panel');
    tabs.forEach(btn => btn.addEventListener('click', () => {
        tabs.forEach(b => b.classList.remove('is-active'));
        panels.forEach(p => p.classList.remove('is-active'));
        btn.classList.add('is-active');
        document.querySelector('.tab-panel[data-panel="' + btn.dataset.tab + '"]').classList.add('is-active');
    }));
})();
</script>
