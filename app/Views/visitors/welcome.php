<?php /** @var ?string $error @var array $old */
$old = $old ?? [];
$v = static fn (string $k, string $d = '') => e((string) ($old[$k] ?? $d));
$cfg = require BASE_PATH . '/config/config.php';
$appName = $cfg['app']['name'] ?? 'Springs of Life Prophetic Ministries';
$types = ['first_time' => 'First-time visitor', 'returning' => 'Returning visitor', 'member' => 'Member of the church', 'leader' => 'Leader / Ministry leader', 'singout' => 'Singout visitor'];
$selType = (string) ($old['visitor_type'] ?? 'first_time');
?>
<style>
@media (max-width: 600px) {
    .auth-card { margin: 16px auto !important; padding: 20px !important; }
    .auth-card form { text-align: center; }
    .auth-card label[style*="display:block"] { text-align: left; }
    .type-grid-mobile { grid-template-columns: 1fr !important; }
    .auth-card input[type="radio"] + span,
    .auth-card label { justify-content: center; }
}
</style>
<div class="auth-card" style="max-width:560px;margin:32px auto">
    <div style="text-align:center;margin-bottom:18px">
        <img src="<?= e(url('/assets/img/logo.png')) ?>" alt="<?= e($appName) ?> logo" style="width:100%;max-width:520px;height:auto;border-radius:14px;filter:drop-shadow(0 4px 10px rgba(0,0,0,.35))">
        <h1 style="margin:12px 0 0;font-size:24px">👋 Welcome</h1>
        <p style="color:var(--text-muted);margin:6px 0 0"><?= e($appName) ?> - we are glad to see you!</p>
    </div>

    <?php if ($error): ?><div class="flash flash-error" style="margin-bottom:14px"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="<?= e(url('/welcome')) ?>" class="auth-form">
        <?= csrf_field() ?>
        <p style="font-weight:700;margin:0 0 4px">I am a...</p>
        <div class="type-grid-mobile" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px">
            <?php foreach ($types as $val => $label): ?>
                <label style="display:flex;gap:8px;align-items:center;padding:12px;border:2px solid <?= $selType===$val?'var(--blue-500,#2866C9)':'var(--pm-line,#E4E9F4)' ?>;border-radius:12px;cursor:pointer;background:<?= $selType===$val?'#EEF3FF':'#fff' ?>">
                    <input type="radio" name="visitor_type" value="<?= $val ?>" <?= $selType===$val?'checked':'' ?> required>
                    <span><?= e($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px">
            <div>
                <label style="display:block;font-size:13px;font-weight:700;margin-bottom:4px">First name <span style="color:#D64545">*</span></label>
                <input type="text" name="first_name" required maxlength="80" value="<?= $v('first_name') ?>" placeholder="e.g. Jane" style="width:100%;padding:11px;border:1px solid var(--pm-line,#E4E9F4);border-radius:10px">
            </div>
            <div>
                <label style="display:block;font-size:13px;font-weight:700;margin-bottom:4px">Surname <span style="color:#D64545">*</span></label>
                <input type="text" name="surname" required maxlength="80" value="<?= $v('surname') ?>" placeholder="e.g. Ndapewa" style="width:100%;padding:11px;border:1px solid var(--pm-line,#E4E9F4);border-radius:10px">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">
            <div>
                <label style="display:block;font-size:13px;font-weight:700;margin-bottom:4px">Phone / WhatsApp <span style="color:#D64545">*</span></label>
                <input type="tel" name="phone" required maxlength="40" value="<?= $v('phone') ?>" placeholder="+264 ..." style="width:100%;padding:11px;border:1px solid var(--pm-line,#E4E9F4);border-radius:10px">
            </div>
            <div>
                <label style="display:block;font-size:13px;font-weight:700;margin-bottom:4px">Date of birth <span style="color:#D64545">*</span></label>
                <input type="date" name="birth_date" required maxlength="10" value="<?= $v('birth_date') ?>" style="width:100%;padding:11px;border:1px solid var(--pm-line,#E4E9F4);border-radius:10px">
            </div>
            <div>
                <label style="display:block;font-size:13px;font-weight:700;margin-bottom:4px">Wedding anniversary</label>
                <input type="date" name="anniversary_date" maxlength="10" value="<?= $v('anniversary_date') ?>" style="width:100%;padding:11px;border:1px solid var(--pm-line,#E4E9F4);border-radius:10px">
            </div>
        </div>

        <label style="display:block;font-size:13px;font-weight:700;margin:12px 0 4px">Service you are attending <span style="color:#D64545">*</span></label>
        <select name="service_attended" required style="width:100%;padding:11px;border:1px solid var(--pm-line,#E4E9F4);border-radius:10px;margin-bottom:12px">
            <option value="">- Select -</option>
            <?php foreach (['Sunday Service','Teaching Monday','Prayer Meeting','GEN12 Group Meeting','Youth Service','Singout','Crusade','Conference','Special Service'] as $s): ?>
                <option <?= ($old['service_attended'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>

        <label style="display:block;font-size:13px;font-weight:700;margin-bottom:4px">How did you hear about us?</label>
        <input type="text" name="heard_about" maxlength="120" value="<?= $v('heard_about') ?>" placeholder="Friend, flyer, social media..." style="width:100%;padding:11px;border:1px solid var(--pm-line,#E4E9F4);border-radius:10px;margin-bottom:12px">

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:14px">
            <label style="display:flex;gap:8px;align-items:center;padding:10px 12px;border:1px solid var(--pm-line,#E4E9F4);border-radius:10px;cursor:pointer;font-size:13px">
                <input type="checkbox" name="welcome_consent" checked style="width:16px;height:16px;accent-color:#2866C9">
                You may contact me with a welcome message
            </label>
            <label style="display:flex;gap:8px;align-items:center;padding:10px 12px;border:1px solid var(--pm-line,#E4E9F4);border-radius:10px;cursor:pointer;font-size:13px">
                <input type="checkbox" name="followup_consent" checked style="width:16px;height:16px;accent-color:#2866C9">
                You may contact me with a follow up message
            </label>
            <label style="display:flex;gap:8px;align-items:center;padding:10px 12px;border:1px solid var(--pm-line,#E4E9F4);border-radius:10px;cursor:pointer;font-size:13px">
                <input type="checkbox" name="thankyou_consent" checked style="width:16px;height:16px;accent-color:#2866C9">
                You may contact me with a thankyou message
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="padding:13px;font-size:15px">Submit &amp; check in</button>
        <p style="text-align:center;font-size:11px;color:var(--text-muted);margin-top:12px">Your details go straight to the church welcome team. No login needed.</p>
    </form>
</div>
