<?php /** @var array $member @var array $events @var array $attendance @var ?array $learner @var array $lessons @var array $certificates @var array $announcements @var array $documents @var array $notifications */
$first=explode(' ',$member['name'])[0];
?>
<section class="page-head card-3d">
    <div><h2>Welcome back, <?= e($first) ?> 👋</h2><p><?= e($member['member_no']) ?><?= $member['group_name']?' - '.$member['group_name']:'' ?> - Student since <?= $member['joined_at']?e(date('M Y',strtotime($member['joined_at']))):'-' ?></p></div>
</section>
<div style="display:flex;gap:20px;align-items:flex-start">
<?php if(!empty($lessons)): ?>
<aside class="panel card-3d" style="width:300px;flex-shrink:0;align-self:flex-start;position:sticky;top:80px;max-height:80vh;overflow-y:auto"><header class="panel-head"><div><h3 style="font-size:15px">My Training</h3><p style="font-size:11px">Lessons &amp; materials</p></div></header><ul class="timeline-list" style="padding:10px">
<?php foreach($lessons as $l): ?><li><span class="tl-body"><strong style="font-size:12px"><?= e($l['title']) ?></strong><em style="font-size:10px"><?= e($l['course_title']) ?> - <?= e(ucfirst(str_replace('_',' ',$l['lesson_type']))) ?></em></span><a href="<?= e(url('/my-portal/lesson/'.$l['id'])) ?>" class="btn btn-ghost btn-sm" style="font-size:11px;padding:4px 8px"><?= $l['file_path']||$l['external_url']||$l['content_url']?'Open':'View' ?></a></li><?php endforeach; ?>
</ul></aside>
<?php endif; ?><div style="flex:1;min-width:0">


<?php if($learner): ?>
<section class="panel card-3d" style="margin-bottom:20px"><header class="panel-head"><div><h3>Your Training</h3><p>Academy Level <?= (int)$learner['academy_level'] ?> - <?= (int)$learner['progress_pct'] ?>% complete</p></div><div class="head-actions"><a href="<?= e(url('/my-portal/lesson/'.$lessons[0]['id'])) ?>" class="btn btn-primary btn-sm">Continue learning →</a></div></header>
    <div class="progress-bar" style="margin:12px 0"><span style="width:<?= (int)$learner['progress_pct'] ?>%"></span></div>
    <p style="font-size:13px;color:var(--text-muted)"><?= e($learner['status']) ?> - <?= (int)$learner['total_learning_minutes'] ?> minutes learned</p>
</section>
<?php endif; ?>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>My Profile</h3></div></header>
        <form method="post" action="<?= e(url('/my-portal/profile')) ?>" class="member-form"><?= csrf_field() ?>
            <div class="form-grid">
                <input name="phone" value="<?= e($member['phone']??'') ?>" placeholder="Phone">
                <input name="email" value="<?= e($member['email']??'') ?>" placeholder="Email">
                <input name="address" value="<?= e($member['address']??'') ?>" placeholder="Address" style="grid-column:1/-1">
                <button class="btn btn-ghost btn-sm">Save changes</button>
            </div>
        </form>
        <hr style="margin:14px 0;border:none;border-top:1px solid rgba(145,169,231,.25)">
        <form method="post" action="<?= e(url('/my-portal/preferences')) ?>" class="member-form"><?= csrf_field() ?>
            <p style="font-size:13px;font-weight:700;margin-bottom:8px">Communication preferences</p>
            <label class="check"><input type="checkbox" name="consent_whatsapp" <?= $member['consent_whatsapp']?'checked':'' ?>> WhatsApp messages</label>
            <label class="check"><input type="checkbox" name="consent_sms" <?= $member['consent_sms']?'checked':'' ?>> SMS</label>
            <label class="check"><input type="checkbox" name="consent_email" <?= $member['consent_email']?'checked':'' ?>> Email</label>
            <button class="btn btn-ghost btn-sm" style="margin-top:8px">Save preferences</button>
        </form>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Upcoming Events</h3></div></header>
        <ul class="timeline-list">
            <?php foreach($events as $ev): ?><li><span class="tl-date"><?= e(date('d M',strtotime($ev['event_date']))) ?></span><span class="tl-body"><strong><?= e($ev['title']) ?></strong><em><?= e($ev['venue']??'') ?><?= $ev['start_time']?' - '.e(substr($ev['start_time'],0,5)):'' ?></em></span><?php if(!empty($ev["registration_required"])): ?><form method="post" action="<?= e(url("/my-portal/rsvp/".$ev["id"])) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Register</button></form><?php endif; ?></li><?php endforeach; ?>
            <?php if(empty($events)): ?><li class="empty-state">No upcoming events.</li><?php endif; ?>
        </ul>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>My Attendance</h3></div></header>
        <ul class="timeline-list">
            <?php foreach($attendance as $a): ?><li><span class="tl-date"><?= e(date('d M',strtotime($a['session_date']))) ?></span><span class="tl-body"><strong><?= e($a['title']) ?></strong><em><span class="badge <?= $a['status']==='present'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($a['status'])) ?></span></em></span><?php if(!empty($ev["registration_required"])): ?><form method="post" action="<?= e(url("/my-portal/rsvp/".$ev["id"])) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Register</button></form><?php endif; ?></li><?php endforeach; ?>
            <?php if(empty($attendance)): ?><li class="empty-state">No attendance recorded yet.</li><?php endif; ?>
        </ul>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Announcements</h3></div></header>
        <ul class="timeline-list">
            <?php foreach($announcements as $a): ?><li><span class="tl-date"><?= e(date('d M',strtotime($a['created_at']))) ?></span><span class="tl-body"><strong><?= e($a['title']) ?></strong><em><?= e(substr($a['body']??'',0,80)) ?></em></span><?php if(!empty($ev["registration_required"])): ?><form method="post" action="<?= e(url("/my-portal/rsvp/".$ev["id"])) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Register</button></form><?php endif; ?></li><?php endforeach; ?>
            <?php if(empty($announcements)): ?><li class="empty-state">No announcements.</li><?php endif; ?>
        </ul>
    </div>
</div>



<?php if(!empty($certificates)): ?>
<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>My Certificates</h3></div></header>
    <div class="panel-grid"><?php foreach($certificates as $c): ?><div class="strip-card card-3d" style="text-align:center"><div style="font-size:28px">🎓</div><strong><?= e($c['title']) ?></strong><br><a href="<?= e(url('/my-portal/certificate/'.$c['id'])) ?>" class="btn btn-ghost btn-sm" style="margin-top:8px">View certificate</a></div><?php endforeach; ?></div>
</div>
<?php endif; ?>

<?php if(!empty($documents)): ?>
<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Church Documents</h3><p>Resources shared with students</p></div></header>
    <ul class="timeline-list">
        <?php foreach($documents as $d): ?><li><span class="tl-body"><strong><?= e($d['title']) ?></strong><em><?= e(ucwords(str_replace('_',' ',$d['category']))) ?> - <?= $d['file_size']?round($d['file_size']/1024).' KB':'' ?></em></span><a href="<?= e(url('/documents/'.$d['id'].'/download')) ?>" class="btn btn-ghost btn-sm">Download</a></li><?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="panel-grid" style="margin-top:20px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Prayer Request</h3><p>Private � goes to the pastoral team only</p></div></header>
        <form method="post" action="<?= e(url('/my-portal/prayer')) ?>" class="member-form"><?= csrf_field() ?>
            <textarea name="topic" rows="3" placeholder="Share your prayer request�" style="width:100%;padding:10px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px"></textarea>
            <button class="btn btn-primary btn-sm" style="margin-top:8px">Submit prayer request</button>
        </form>
    </div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Message the Church</h3><p>Sends to the church office</p></div></header>
        <form method="post" action="<?= e(url('/my-portal/message')) ?>" class="member-form"><?= csrf_field() ?>
            <textarea name="message" rows="3" placeholder="How can we help you?" style="width:100%;padding:10px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px"></textarea>
            <button class="btn btn-ghost btn-sm" style="margin-top:8px">Send message</button>
        </form>
        <hr style="margin:14px 0;border:none;border-top:1px solid rgba(145,169,231,.2)">
        <a href="<?= e(url('/my-portal/giving')) ?>" class="btn btn-gold btn-sm">My Giving Statement ?</a>
    </div>
</div>
</div></div>
