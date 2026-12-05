<?php /** @var ?array $visitor @var array $staff @var ?string $error */
$v = $visitor ?? []; $val = fn($k)=>e($v[$k]??'');
$heard = ['Friend or family','Flyer or poster','Social media','Website','Radio','Community event','Walk-in','Other'];
$services = ['Sunday Service','Midweek Service','Prayer Meeting','Conference','Cell Meeting','Other'];
?>
<section class="page-head card-3d"><div><h2>Register Visitor</h2><p>First-time and returning visitors - every record feeds the follow-up CRM.</p></div></section>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/visitors/store')) ?>" class="member-form">
    <?= csrf_field() ?>
    <div class="panel card-3d form-section"><h3>Visitor Details</h3><div class="form-grid">
        <label class="field"><span>Full name *</span><input name="name" required value="<?= $val('name') ?>"></label>
        <label class="field"><span>Phone</span><input name="phone" value="<?= $val('phone') ?>"></label>
        <label class="field"><span>WhatsApp</span><input name="whatsapp_number" value="<?= $val('whatsapp_number') ?>"></label>
        <label class="field"><span>Email</span><input type="email" name="email" value="<?= $val('email') ?>"></label>
        <label class="field"><span>Date of visit</span><input type="date" name="visit_date" value="<?= $val('visit_date') ?: date('Y-m-d') ?>"></label>
        <label class="field"><span>Service attended</span><select name="service_attended"><option value="">-</option><?php foreach($services as $s):?><option <?= ($v['service_attended']??'')===$s?'selected':'' ?>><?= $s ?></option><?php endforeach;?></select></label>
        <label class="field"><span>How they heard</span><select name="heard_about"><option value="">-</option><?php foreach($heard as $h):?><option <?= ($v['heard_about']??'')===$h?'selected':'' ?>><?= $h ?></option><?php endforeach;?></select></label>
        <label class="field"><span>Priority</span><select name="priority"><?php foreach(['low','normal','high','urgent'] as $p):?><option <?= ($v['priority']??'normal')===$p?'selected':'' ?>><?= ucfirst($p) ?></option><?php endforeach;?></select></label>
    </div></div>
    <div class="panel card-3d form-section"><h3>Visit Context</h3><div class="form-grid">
        <label class="field"><span>Household size</span><input type="number" name="household_size" min="0" max="20" value="<?= $val('household_size') ?>"></label>
        <label class="field"><span>Children accompanying</span><input type="number" name="children_accompanying" min="0" max="20" value="<?= $val('children_accompanying') ?>"></label>
        <label class="field"><span>Assigned follow-up person</span><select name="assigned_to"><option value="">- Unassigned -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select></label>
        <div class="consent-row" style="padding-top:8px">
            <label class="check"><input type="checkbox" name="is_returning" <?= !empty($v['is_returning'])?'checked':'' ?>> Returning visitor</label>
            <label class="check"><input type="checkbox" name="followup_consent" checked> Follow-up permitted</label>
        </div>
    </div></div>
    <div class="panel card-3d form-section"><h3>Notes</h3>
        <label class="field"><textarea name="notes" rows="3" placeholder="General follow-up notes..."><?= $val('notes') ?></textarea></label>
    </div>
    <div class="form-actions"><button class="btn btn-primary">Register visitor</button><a href="<?= e(url('/visitors')) ?>" class="btn btn-ghost">Cancel</a></div>
</form>
