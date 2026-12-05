<?php /** @var array $stats @var array $charts @var array $youth @var array $teams @var array $events @var array $programmes @var array $volunteers @var array $members @var array $staff */
$__u = auth_user();
$__uid = (int) ($__u['id'] ?? 0);
$__isMainYL = ($__u['role'] ?? '') === 'youth_leader' && trim((string) ($__u['title'] ?? '')) === 'Youth Leader';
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
$__greeting = match (true) {
    (int) date('G') < 12 => 'Good morning',
    (int) date('G') < 17 => 'Good afternoon',
    default              => 'Good evening',
};
if ($__yt) {
    $__team = trim((string) $__yt['team']);
    $__teamLabel = preg_match('/\s+Team$/i', $__team) ? 'Team ' . trim((string) preg_replace('/\s+Team$/i', '', $__team)) : $__team;
    $__leaderFirst = explode(' ', trim((string) ($__yt['leader'] ?? '')))[0];
    $__name = trim($__teamLabel . ($__leaderFirst !== '' ? ' - ' . $__leaderFirst : ''));
} else {
    $__title = trim((string) ($__u['title'] ?? ''));
    $__name  = trim($__title . ' ' . explode(' ', (string) ($__u['name'] ?? ''))[0]);
}
?>
<section class="page-head card-3d"><div><h2><?= e($__greeting) ?>, <?= e($__name) ?></h2><p>Youth Ministry - youth registration, teams, events, programmes &amp; volunteers - safeguarding-aware</p></div>
<div class="head-actions"><a href="<?= e(url('/youth/reports')) ?>" class="btn btn-gold">Youth reports &amp; visitors</a></div></section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['total'] ?></span><span class="strip-label">Registered youth</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['attendance_week'] ?></span><span class="strip-label">Attendance (7d)</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['events_upcoming'] ?></span><span class="strip-label">Upcoming events</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['teams'] ?></span><span class="strip-label">Teams</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['volunteers'] ?></span><span class="strip-label">Volunteers</span></div>
    <div class="strip-card card-3d <?= $stats['needs_followup']?'strip-finance':'' ?>"><span class="strip-value"><?= $stats['needs_followup'] ?></span><span class="strip-label">Need follow-up</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['programmes'] ?></span><span class="strip-label">Active programmes</span></div>
</section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Youth Roster</h3><p>Linked to central member profiles + Academy</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Youth</th><th>Age group</th><th>Team</th><th>Leader</th><th>Phone</th></tr></thead><tbody>
        <?php foreach ($youth as $y): ?><tr><td><strong><?= e($y['member_name']) ?></strong><br><code><?= e($y['member_no']) ?></code></td><td><?= e($y['age_group']??'-') ?></td><td><?= e($y['team_name']??'-') ?></td><td><?= e($y['leader_name']??'-') ?></td><td><?= e($y['phone']??'-') ?></td></tr><?php endforeach; ?>
        <?php if (empty($youth)): ?><tr><td colspan="5" class="empty-state">No youth registered yet.</td></tr><?php endif; ?>
        </tbody></table></div>
        <form method="post" action="<?= e(url('/youth/register')) ?>" class="member-form" style="margin-top:12px"><?= csrf_field() ?>
            <div class="form-grid">
                <select name="member_id" required><option value="">- Select member -</option><?php foreach($members as $m):?><option value="<?= (int)$m['id'] ?>"><?= e($m['member_no'].' - '.$m['name']) ?></option><?php endforeach;?></select>
                <input name="age_group" placeholder="Age group (e.g. 13-17)">
                <select name="team_id"><option value="">- Team -</option><?php foreach($teams as $t):?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach;?></select>
                <select name="youth_leader_id"><option value="">- Youth leader -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select>
                <input name="emergency_contact_name" placeholder="Emergency contact"><input name="emergency_contact_phone" placeholder="Emergency phone">
                <label class="check" style="padding-top:8px"><input type="checkbox" name="consent_photo"> Photo consent</label>
                <button class="btn btn-primary btn-sm">Register youth</button>
            </div>
        </form>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Teams</h3><p>Youth teams &amp; leadership - all four teams overseen by the Youth Leader</p></div></header>
        <ul class="timeline-list" style="margin-bottom:12px">
            <?php foreach ($teams as $t): ?><li><span class="tl-date"><?= (int)$t['youth_count'] ?> youth</span><span class="tl-body"><strong><?= e($t['name']) ?></strong><em><?= e($t['leader']??'No leader') ?><?= $t['focus_area']?' - '.e($t['focus_area']):'' ?></em></span></li><?php endforeach; ?>
            <?php if (empty($teams)): ?><li class="empty-state">No teams yet.</li><?php endif; ?>
        </ul>
        <form method="post" action="<?= e(url('/youth/team')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid"><input name="name" placeholder="Team name" required><select name="leader_id"><option value="">- Leader -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select><input name="focus_area" placeholder="Focus area"><button class="btn btn-ghost btn-sm">Add team</button></div>
        </form>
    </div>
</div>

<div class="panel-grid" style="margin-top:20px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Events</h3><p>Yououth services, camps, outreach</p></div></header>
        <ul class="timeline-list" style="margin-bottom:12px">
            <?php foreach ($events as $ev): ?><li><span class="tl-date"><?= e(date('d M',strtotime($ev['event_date']))) ?></span><span class="tl-body"><strong><?= e($ev['title']) ?></strong><em><?= e(ucfirst(str_replace('_',' ',$ev['type']))) ?><?= $ev['location']?' - '.e($ev['location']):'' ?><?= $ev['event_time']?' - '.e(substr($ev['event_time'],0,5)):'' ?></em></span></li><?php endforeach; ?>
            <?php if (empty($events)): ?><li class="empty-state">No events scheduled.</li><?php endif; ?>
        </ul>
        <form method="post" action="<?= e(url('/youth/event')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid"><input name="title" placeholder="Event title" required><input type="date" name="event_date" required><select name="type"><?php foreach(['service','camp','outreach','bible_study','social','competition','other'] as $t):?><option value="<?= $t ?>"><?= ucwords(str_replace('_',' ',$t)) ?></option><?php endforeach;?></select><input name="location" placeholder="Location"><button class="btn btn-ghost btn-sm">Schedule</button></div>
        </form>
        <form method="post" action="<?= e(url('/youth/attendance')) ?>" class="member-form" style="margin-top:10px"><?= csrf_field() ?>
            <div class="form-grid"><select name="member_id" required><option value="">- Youth member -</option><?php foreach($youth as $y):?><option value="<?= (int)$y['member_id'] ?>"><?= e($y['member_name']) ?></option><?php endforeach;?></select><input type="date" name="session_date" value="<?= date('Y-m-d') ?>"><label class="check" style="padding-top:8px"><input type="checkbox" name="present" checked> Present</label><button class="btn btn-ghost btn-sm">Record</button></div>
        </form>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Programmes &amp; Volunteers</h3></div></header>
        <form method="post" action="<?= e(url('/youth/programme')) ?>" class="member-form" style="margin-bottom:12px"><?= csrf_field() ?>
            <div class="form-grid"><input name="title" placeholder="Programme title" required><select name="programme_type"><?php foreach(['bible_study','leadership','evangelism','counseling','sports','creative','other'] as $t):?><option value="<?= $t ?>"><?= ucwords(str_replace('_',' ',$t)) ?></option><?php endforeach;?></select><input type="date" name="start_date"><button class="btn btn-ghost btn-sm">Add programme</button></div>
        </form>
        <ul class="timeline-list" style="margin-bottom:12px">
            <?php foreach ($programmes as $p): ?><li><span class="tl-date"><?= e(ucfirst($p['status'])) ?></span><span class="tl-body"><strong><?= e($p['title']) ?></strong><em><?= e(ucfirst(str_replace('_',' ',$p['programme_type']))) ?><?= $p['start_date']?' - from '.e(date('d M',strtotime($p['start_date']))):'' ?></em></span></li><?php endforeach; ?>
        </ul>
        <form method="post" action="<?= e(url('/youth/volunteer')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid"><input name="name" placeholder="Volunteer name" required><input name="role" placeholder="Role (worship, ushers...)"><button class="btn btn-ghost btn-sm">Add volunteer</button></div>
        </form>
        <ul class="timeline-list" style="margin-top:10px">
            <?php foreach ($volunteers as $v): ?><li><span class="tl-body"><strong><?= e($v['name']) ?></strong><em><?= e($v['role']??'Volunteer') ?></em></span></li><?php endforeach; ?>
        </ul>
    </div>
</div>
