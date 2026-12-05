<?php /** @var ?array $group @var array $staff */
$g=$group??[];$val=fn($k)=>e($g[$k]??'');
?>
<section class="page-head card-3d"><div><h2><?= $group?'Edit':'New' ?> GEN12 Group</h2><p>Home-cell &amp; discipleship group setup</p></div></section>
<form method="post" action="<?= e(url($group?'/gen12-groups/'.$group['id'].'/update':'/gen12-groups/store')) ?>" class="member-form">
    <?= csrf_field() ?>
    <div class="panel card-3d form-section"><h3>Group Details</h3><div class="form-grid">
        <label class="field"><span>Group name *</span><input name="name" required value="<?= $val('name') ?>"></label>
        <label class="field"><span>Meeting day</span><select name="meeting_day"><option value="">-</option><?php foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $d):?><option <?= ($g['meeting_day']??'')===$d?'selected':'' ?>><?= $d ?></option><?php endforeach;?></select></label>
        <label class="field"><span>Meeting time</span><input type="time" name="meeting_time" value="<?= isset($g['meeting_time'])?substr($g['meeting_time'],0,5):'' ?>"></label>
        <label class="field"><span>Location / venue</span><input name="venue" value="<?= $val('venue') ?>"></label>
        <label class="field"><span>Leader</span><select name="leader_id"><option value="">-</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>" <?= (int)($g['leader_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['name']) ?></option><?php endforeach;?></select></label>
        <label class="field"><span>Assistant leader</span><select name="assistant_leader_id"><option value="">-</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>" <?= (int)($g['assistant_leader_id']??0)===(int)$s['id']?'selected':'' ?>><?= e($s['name']) ?></option><?php endforeach;?></select></label>
        <label class="field"><span>Status</span><select name="status"><?php foreach(['active','inactive','planting'] as $s):?><option <?= ($g['status']??'active')===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach;?></select></label>
        <label class="field"><span>Vision / tagline</span><input name="vision" value="<?= $val('vision') ?>"></label>
    </div></div>
    <div class="form-actions"><button class="btn btn-primary">Save group</button><a href="<?= e(url('/gen12-groups')) ?>" class="btn btn-ghost">Cancel</a></div>
</form>
