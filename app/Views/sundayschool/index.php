<?php /** @var array $stats @var array $charts @var array $classes @var array $children @var array $events @var array $lessons @var array $staff @var bool $canSafeguard @var array $incidents */
$parents = \App\Core\Database::all("SELECT id,member_no,name FROM members WHERE status='active' ORDER BY name LIMIT 300");
?>
<section class="page-head card-3d"><div><h2>Sunday School</h2><p>Children's ministry - restricted access, guardian consent, safeguarding controls</p></div></section>

<?php if ($stats['incidents_open'] > 0 && $canSafeguard): ?><div class="alert alert-danger">⚠ <?= $stats['incidents_open'] ?> open safeguarding incident(s) require attention.</div><?php endif; ?>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['children'] ?></span><span class="strip-label">Children</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['classes'] ?></span><span class="strip-label">Classes</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['attendance_today'] ?></span><span class="strip-label">Attendance today</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['avg_week'] ?></span><span class="strip-label">Avg weekly</span></div>
    <div class="strip-card card-3d <?= $stats['missing_consent']?'strip-finance':'' ?>"><span class="strip-value"><?= $stats['missing_consent'] ?></span><span class="strip-label">Missing consent</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['events'] ?></span><span class="strip-label">Upcoming events</span></div>
</section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Classes</h3><p>Age groups &amp; teacher assignments</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Class</th><th>Age group</th><th>Teacher</th><th>Children</th><th>Room</th></tr></thead><tbody>
        <?php foreach ($classes as $c): ?><tr><td><strong><?= e($c['name']) ?></strong></td><td><?= e($c['age_group']??'-') ?></td><td><?= e($c['teacher']??'-') ?><?= $c['assistant']?' - '.e($c['assistant']):'' ?></td><td><?= (int)$c['child_count'] ?><?= $c['capacity']?' / '.(int)$c['capacity']:'' ?></td><td><?= e($c['room']??'-') ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <form method="post" action="<?= e(url('/sunday-school/class')) ?>" class="member-form" style="margin-top:12px"><?= csrf_field() ?>
            <div class="form-grid">
                <input name="name" placeholder="Class name" required>
                <input name="age_group" placeholder="Age group (e.g. 4-7)">
                <select name="teacher_id"><option value="">- Teacher -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select>
                <input name="room" placeholder="Room"><input type="number" name="capacity" placeholder="Capacity" min="0">
                <button class="btn btn-ghost btn-sm">Add class</button>
            </div>
        </form>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Register Child</h3><p>Linked to parent member record - consents recorded</p></div></header>
        <form method="post" action="<?= e(url('/sunday-school/child')) ?>" class="member-form">
            <?= csrf_field() ?>
            <div class="form-grid">
                <input name="name" placeholder="Child's full name *" required>
                <input type="date" name="dob"><select name="gender"><option value="">Gender</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select>
                <select name="class_id"><option value="">- Class -</option><?php foreach($classes as $c):?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach;?></select>
                <select name="parent_member_id"><option value="">- Parent/guardian -</option><?php foreach($parents as $p):?><option value="<?= (int)$p['id'] ?>"><?= e($p['member_no'].' - '.$p['name']) ?></option><?php endforeach;?></select>
                <input name="emergency_contact_name" placeholder="Emergency contact"><input name="emergency_contact_phone" placeholder="Emergency phone">
                <input name="medical_notes" placeholder="Medical notes (restricted)">
            </div>
            <div class="consent-row" style="margin-top:10px">
                <label class="check"><input type="checkbox" name="general_consent" checked> General enrolment</label>
                <label class="check"><input type="checkbox" name="photo_consent"> Photo consent</label>
                <label class="check"><input type="checkbox" name="medical_consent"> Medical info</label>
                <label class="check"><input type="checkbox" name="collection_authorised"> Collection authorised</label>
                <label class="check"><input type="checkbox" name="communication_consent" checked> Parent communication</label>
            </div>
            <button class="btn btn-primary btn-sm" style="margin-top:10px">Register child</button>
        </form>
    </div>
</div>

<div class="panel-grid" style="margin-top:20px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Children</h3><p><?= count($children) ?> registered</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Child</th><th>Class</th><th>Parent</th><th>Age</th><th>Consents</th></tr></thead><tbody>
        <?php foreach ($children as $ch): $age=$ch['dob']?(int)date_diff(date_create($ch['dob']),date_create('today'))->y:null; ?>
            <tr><td><strong><?= e($ch['name']) ?></strong><br><code><?= e($ch['child_no']) ?></code></td><td><?= e($ch['class_name']??'-') ?></td><td><?= e($ch['parent_name']??'-') ?></td><td><?= $age!==null?$age.' yrs':'-' ?></td>
            <td style="font-size:11px"><?= $ch['photo_consent']?'📷':'-' ?> <?= $ch['collection_authorised']?'OK collection':'-' ?></td></tr>
        <?php endforeach; ?>
        <?php if (empty($children)): ?><tr><td colspan="5" class="empty-state">No children registered.</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Attendance &amp; Lessons</h3></div></header>
        <form method="post" action="<?= e(url('/sunday-school/attendance')) ?>" class="member-form" style="margin-bottom:12px"><?= csrf_field() ?>
            <div class="form-grid"><select name="class_id" required><option value="">- Class -</option><?php foreach($classes as $c):?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach;?></select>
            <select name="child_id" required><option value="">- Child -</option><?php foreach($children as $ch):?><option value="<?= (int)$ch['id'] ?>"><?= e($ch['name']) ?></option><?php endforeach;?></select>
            <input type="date" name="session_date" value="<?= date('Y-m-d') ?>"><label class="check" style="padding-top:8px"><input type="checkbox" name="present" checked> Present</label>
            <button class="btn btn-ghost btn-sm">Record</button></div>
        </form>
        <form method="post" action="<?= e(url('/sunday-school/lesson')) ?>" class="member-form" style="margin-bottom:12px"><?= csrf_field() ?>
            <div class="form-grid"><select name="class_id"><option value="">- Class -</option><?php foreach($classes as $c):?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach;?></select>
            <input name="topic" placeholder="Lesson topic" required><input type="date" name="lesson_date" value="<?= date('Y-m-d') ?>"><button class="btn btn-ghost btn-sm">Log lesson</button></div>
        </form>
        <ul class="timeline-list">
            <?php foreach ($lessons as $l): ?><li><span class="tl-date"><?= e(date('d M',strtotime($l['lesson_date']))) ?></span><span class="tl-body"><strong><?= e($l['topic']) ?></strong><em><?= e($l['class_name']) ?><?= $l['material']?' - '.e(substr($l['material'],0,50)):'' ?></em></span></li><?php endforeach; ?>
        </ul>
    </div>
</div>

<?php if ($canSafeguard): ?>
<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Safeguarding Incidents</h3><p>Restricted - authorised personnel only</p></div></header>
    <form method="post" action="<?= e(url('/sunday-school/incident')) ?>" class="member-form" style="margin-bottom:14px"><?= csrf_field() ?>
        <div class="form-grid">
            <select name="child_id"><option value="">- Child (optional) -</option><?php foreach($children as $ch):?><option value="<?= (int)$ch['id'] ?>"><?= e($ch['name']) ?></option><?php endforeach;?></select>
            <input type="date" name="incident_date" value="<?= date('Y-m-d') ?>">
            <select name="severity"><?php foreach(['low','medium','high','critical'] as $s):?><option value="<?= $s ?>"><?= ucfirst($s) ?></option><?php endforeach;?></select>
            <input name="type" placeholder="Incident type">
            <input name="description" placeholder="Description *" required style="grid-column:span 2">
            <button class="btn btn-gold btn-sm">Report incident</button>
        </div>
    </form>
    <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Date</th><th>Child</th><th>Type</th><th>Severity</th><th>Status</th><th>Description</th></tr></thead><tbody>
    <?php foreach ($incidents as $i): ?><tr><td><?= e(date('d M Y',strtotime($i['incident_date']))) ?></td><td><?= e($i['child_name']??'-') ?></td><td><?= e($i['type']) ?></td><td><span class="badge <?= $i['severity']==='critical'||$i['severity']==='high'?'badge-gold':'badge-blue' ?>"><?= e(ucfirst($i['severity'])) ?></span></td><td><?= e(ucfirst($i['status'])) ?></td><td><?= e(substr($i['description'],0,80)) ?></td></tr><?php endforeach; ?>
    <?php if (empty($incidents)): ?><tr><td colspan="6" class="empty-state">No incidents reported.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<?php endif; ?>
