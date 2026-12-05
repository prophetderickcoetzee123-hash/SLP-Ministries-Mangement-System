<?php /** @var string $month @var array $expanded @var array $agenda @var array $staff @var array $departments @var array $types */
$typesMap=['sunday_service'=>'Sunday Service','tuesday_prayer'=>'Prayer Meeting','special_service'=>'Special Service','gen12'=>'GEN12 Meeting','academy'=>'Academy Session','leadership_meeting'=>'Leadership Meeting','youth'=>'Youth Event','sunday_school'=>'Sunday School','outreach'=>'Outreach Event','conference'=>'Conference','celebration'=>'Celebration','other'=>'Other'];
$prev = date('Y-m', strtotime($month.'-01 -1 month'));
$next = date('Y-m', strtotime($month.'-01 +1 month'));
$firstDow = (int) date('w', strtotime($month.'-01'));
$daysIn = (int) date('t', strtotime($month.'-01'));
$dowNames=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
?>
<section class="page-head card-3d">
    <div><h2>Church Calendar</h2><p>Africa/Windhoek - <?= e(date('F Y', strtotime($month.'-01'))) ?> - all departments</p></div>
    <div class="head-actions">
        <a href="<?= e(url('/calendar?month='.$prev)) ?>" class="btn btn-ghost">← <?= e(date('M',strtotime($prev.'-01'))) ?></a>
        <a href="<?= e(url('/calendar')) ?>" class="btn btn-ghost">Today</a>
        <a href="<?= e(url('/calendar?month='.$next)) ?>" class="btn btn-ghost"><?= e(date('M',strtotime($next.'-01'))) ?> →</a>
    </div>
</section>

<div class="panel card-3d" style="margin-bottom:20px;padding:16px">
    <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:4px">
        <?php foreach($dowNames as $d): ?><div style="text-align:center;font-size:11px;font-weight:700;color:var(--text-muted);padding:6px"><?= $d ?></div><?php endforeach; ?>
        <?php for($i=0;$i<$firstDow;$i++): ?><div></div><?php endfor; ?>
        <?php for($d=1;$d<=$daysIn;$d++): $ds=$month.'-'.str_pad((string)$d,2,'0',STR_PAD_LEFT); $evs=$expanded[$ds]??[]; $isToday=$ds===date('Y-m-d'); ?>
            <div style="min-height:74px;border:1px solid rgba(145,169,231,.18);border-radius:8px;padding:5px;font-size:11px;<?= $isToday?'background:rgba(84,118,197,.12);border-color:var(--blue-400)':'' ?>">
                <div style="font-weight:700;color:<?= $isToday?'var(--blue-500)':'var(--text)' ?>"><?= $d ?></div>
                <?php foreach(array_slice($evs,0,3) as $ev): ?>
                    <div style="background:var(--blue-100);border-radius:4px;padding:2px 4px;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="<?= e($ev['title'].' '.($ev['start_time']?substr($ev['start_time'],0,5):'')) ?>">
                        <?= $ev['start_time']?'<strong>'.e(substr($ev['start_time'],0,5)).'</strong> ':'' ?><?= e($ev['title']) ?>
                    </div>
                <?php endforeach; ?>
                <?php if(count($evs)>3): ?><div style="color:var(--text-muted)">+<?= count($evs)-3 ?> more</div><?php endif; ?>
            </div>
        <?php endfor; ?>
    </div>
</div>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Next 30 Days - Agenda</h3></div></header>
        <ul class="timeline-list">
            <?php foreach($agenda as $ev): ?>
                <li><span class="tl-date"><?= e(date('d M',strtotime($ev['event_date']))) ?></span>
                    <span class="tl-body"><strong><?= e($ev['title']) ?></strong>
                    <em><?= e($ev['department']??'General') ?><?= $ev['venue']?' - '.e($ev['venue']):'' ?><?= $ev['start_time']?' - '.e(substr($ev['start_time'],0,5)):'' ?><?= $ev['leader_name']?' - '.$ev['leader_name']:'' ?><?= $ev['recurrence']!=='none'?' - ↻ '.e($ev['recurrence']):'' ?></em></span></li>
            <?php endforeach; ?>
            <?php if(empty($agenda)): ?><li class="empty-state">No upcoming events.</li><?php endif; ?>
        </ul>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Create / Edit Event</h3><p>Departments auto-notified on save</p></div></header>
        <form method="post" action="<?= e(url('/calendar/save')) ?>" class="member-form">
            <?= csrf_field() ?>
            <div class="form-grid">
                <input name="title" placeholder="Event title *" required>
                <select name="department"><option value="">- Department -</option><?php foreach($departments as $d):?><option value="<?= e($d) ?>"><?= e($d) ?></option><?php endforeach;?></select>
                <input type="date" name="event_date" value="<?= date('Y-m-d') ?>" required>
                <input type="time" name="start_time"><input type="time" name="end_time">
                <input name="venue" placeholder="Venue">
                <select name="leader_id"><option value="">- Responsible leader -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select>
                <input name="audience" placeholder="Target audience">
                <select name="recurrence"><option value="none">Does not repeat</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select>
                <input type="date" name="recurrence_until" title="Repeat until">
                <label class="check" style="padding-top:8px"><input type="checkbox" name="registration_required"> Registration required</label>
            </div>
            <input name="description" placeholder="Description" style="margin-top:8px;width:100%;padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px">
            <input name="resources" placeholder="Required resources" style="margin-top:6px;width:100%;padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px">
            <input name="comms_required" placeholder="Communication requirements (WhatsApp/SMS/email)" style="margin-top:6px;width:100%;padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px">
            <button class="btn btn-primary btn-sm" style="margin-top:10px">Save event</button>
        </form>
    </div>
</div>
