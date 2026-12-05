<?php
/** @var ?array $member @var array $groups @var array $lanes @var array $dupes @var ?string $error */
$m = $member ?? [];
$v = static fn (string $k) => e($m[$k] ?? '');
$checked = static fn (string $k) => !empty($m[$k]) ? 'checked' : '';
$sel = static fn (string $k, string $val) => (($m[$k] ?? '') === $val) ? 'selected' : '';
$action = $member ? url('/members/' . $member['id'] . '/update') : url('/members/store');
$categories = ['first_time_visitor','returning_visitor','new_member','active_member','inactive_member','transferred_member','archived_member'];
$accountStatuses = ['active','invited','suspended','archived'];
$statuses = ['active','inactive','transferred','deceased'];
?>
<section class="page-head card-3d">
    <div>
        <h2><?= $member ? 'Edit Member' : 'Register Member' ?></h2>
        <p><?= $member ? e($member['member_no'] . ' - ' . $member['name']) : 'Create a new central member record. One Member ID links every department.' ?></p>
    </div>
</section>

<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if (!empty($dupes)): ?>
    <div class="alert alert-info">
        <strong>Possible duplicates detected:</strong>
        <ul style="margin:8px 0 0 18px">
            <?php foreach ($dupes as $d): ?>
                <li><a href="<?= e(url('/members/' . $d['id'])) ?>"><?= e($d['member_no']) ?> - <?= e($d['name']) ?></a> (<?= e($d['phone'] ?? $d['email'] ?? '') ?>)</li>
            <?php endforeach; ?>
        </ul>
        <em>Submit again with "Create anyway" checked to proceed, or edit the existing record instead.</em>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="member-form">
    <?= csrf_field() ?>
    <?php if ($member): ?><input type="hidden" name="member_id" value="<?= (int) $member['id'] ?>"><?php endif; ?>
    <?php if ($dupes): ?><input type="hidden" name="confirm_duplicate" value="1"><?php endif; ?>

    <div class="panel card-3d form-section">
        <h3>Personal Information</h3>
        <div class="form-grid">
            <label class="field"><span>First name *</span><input name="first_name" value="<?= $v('first_name') ?>" required></label>
            <label class="field"><span>Surname</span><input name="surname" value="<?= $v('surname') ?>"></label>
            <label class="field"><span>Preferred name</span><input name="preferred_name" value="<?= $v('preferred_name') ?>"></label>
            <label class="field"><span>Date of birth</span><input type="date" name="birth_date" value="<?= $v('birth_date') ?>"></label>
            <label class="field"><span>Gender</span>
                <select name="gender">
                    <option value="">Prefer not to say</option>
                    <option value="male" <?= $sel('gender','male') ?>>Male</option>
                    <option value="female" <?= $sel('gender','female') ?>>Female</option>
                    <option value="other" <?= $sel('gender','other') ?>>Other</option>
                </select>
            </label>
            <label class="field"><span>Profile photo</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        </div>
    </div>

    <div class="panel card-3d form-section">
        <h3>Contact &amp; Emergency</h3>
        <div class="form-grid">
            <label class="field"><span>Contact number</span><input name="phone" value="<?= $v('phone') ?>"></label>
            <label class="field"><span>WhatsApp number</span><input name="whatsapp_number" value="<?= $v('whatsapp_number') ?>"></label>
            <label class="field"><span>Email</span><input type="email" name="email" value="<?= $v('email') ?>"></label>
            <label class="field"><span>Residential area / address</span><input name="address" value="<?= $v('address') ?>"></label>
            <label class="field"><span>Country</span><select name="country" id="f-country">
                <?php foreach(['Namibia','South Africa','Angola','Zambia','Botswana','Zimbabwe','Other'] as $cty): ?>
                <option value="<?= $cty ?>" <?= ($member['country'] ?? 'Namibia') === $cty ? 'selected' : '' ?>><?= $cty ?></option>
                <?php endforeach; ?>
            </select></label>
            <label class="field"><span>Region / State</span><select name="region" id="f-region">
                <option value="">- Select region -</option>
                <?php foreach(['Kunene','Omusati','Oshana','Ohangwena','Oshikoto','Kavango East','Kavango West','Zambezi','Erongo','Khomas','Hardap','Omaheke','Otjozondjupa','Karas'] as $rg): ?>
                <option value="<?= $rg ?>" <?= ($member['region'] ?? '') === $rg ? 'selected' : '' ?>><?= $rg ?></option>
                <?php endforeach; ?>
            </select></label>
            <label class="field"><span>Town / City</span><input name="town" id="f-town" list="town-list" value="<?= $v('town') ?: 'Otjiwarongo Main Branch' ?>" placeholder="e.g. Otjiwarongo, Windhoek, Ongwediva"><datalist id="town-list">
                <?php foreach(['Otjiwarongo','Windhoek','Ongwediva','Oshakati','Rundu','Katima Mulilo','Swakopmund','Walvis Bay','Grootfontein','Tsumeb','Mariental','Gobabis','Okahandja','Karibib','Rehoboth'] as $tw): ?><option value="<?= $tw ?>"><?php endforeach; ?>
            </datalist></label>
            <label class="field"><span>Emergency contact name</span><input name="emergency_contact_name" value="<?= $v('emergency_contact_name') ?>"></label>
            <label class="field"><span>Emergency contact phone</span><input name="emergency_contact_phone" value="<?= $v('emergency_contact_phone') ?>"></label>
        </div>
    </div>

    <div class="panel card-3d form-section">
        <h3>Church Connection &amp; Assignments</h3>
        <div class="form-grid">
            <label class="field"><span>Date first connected</span><input type="date" name="joined_at" value="<?= $v('joined_at') ?: date('Y-m-d') ?>"></label>
            <label class="field"><span>Baptism date</span><input type="date" name="baptism_date" value="<?= $v('baptism_date') ?>"></label>
            <label class="field"><span>Dedication date</span><input type="date" name="dedication_date" value="<?= $v('dedication_date') ?>"></label>
            <label class="field"><span>GEN12 group</span>
                <select name="gen12_group_id"><option value="">- Unassigned -</option>
                    <?php foreach ($groups as $g): ?><option value="<?= (int) $g['id'] ?>" <?= ((string)($m['gen12_group_id'] ?? '') === (string)$g['id']) ? 'selected' : '' ?>><?= e($g['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label class="field"><span>Department / lane</span>
                <select name="lane_id"><option value="">- None -</option>
                    <?php foreach ($lanes as $l): ?><option value="<?= (int) $l['id'] ?>" <?= ((string)($m['lane_id'] ?? '') === (string)$l['id']) ? 'selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label class="field"><span>Ministry involvement</span><input name="ministry_involvement" value="<?= $v('ministry_involvement') ?>" placeholder="e.g. Worship, Ushers, Media"></label>
        </div>
    </div>

    <div class="panel card-3d form-section">
        <h3>Status &amp; Consent</h3>
        <div class="form-grid">
            <label class="field"><span>Membership status</span>
                <select name="status"><?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $sel('status',$s) ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
            </label>
            <label class="field"><span>Member category</span>
                <select name="member_category"><?php foreach ($categories as $c): ?><option value="<?= $c ?>" <?= $sel('member_category',$c) ?>><?= ucwords(str_replace('_',' ',$c)) ?></option><?php endforeach; ?></select>
            </label>
            <label class="field"><span>Account status</span>
                <select name="account_status"><?php foreach ($accountStatuses as $s): ?><option value="<?= $s ?>" <?= $sel('account_status',$s) ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
            </label>
            <div class="consent-row">
                <label class="check"><input type="checkbox" name="consent_whatsapp" <?= $checked('consent_whatsapp') ?>> WhatsApp messages</label>
                <label class="check"><input type="checkbox" name="consent_sms" <?= $checked('consent_sms') ?>> SMS</label>
                <label class="check"><input type="checkbox" name="consent_email" <?= $checked('consent_email') ?>> Email</label>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $member ? 'Save changes' : 'Register member' ?></button>
        <a href="<?= e(url($member ? '/members/' . $member['id'] : '/members')) ?>" class="btn btn-ghost">Cancel</a>
    </div>
</form>
