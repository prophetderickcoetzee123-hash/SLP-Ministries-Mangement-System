<?php /** @var ?string $error @var array $old @var array $members @var array $groups */
$old = $old ?? [];
$v = static fn (string $k, string $d = '') => e((string) ($old[$k] ?? $d));
$cfg = require BASE_PATH . '/config/config.php';
$appName = $cfg['app']['name'] ?? 'Springs of Life Prophetic Ministries';
$groupsJson = json_encode(array_map(fn($g) => [
    'id' => (int) $g['id'], 'name' => $g['name'],
    'leader_id' => $g['leader_id'] ? (int) $g['leader_id'] : null,
    'leader_name' => $g['leader_name'] ?? null,
], $groups), JSON_HEX_TAG | JSON_HEX_AMP);
?>
<div class="auth-card" style="max-width:620px;margin:32px auto">
    <div style="text-align:center;margin-bottom:18px">
        <img src="<?= e(url('/assets/img/logo.png')) ?>" alt="<?= e($appName) ?> logo" style="width:100%;max-width:520px;height:auto;border-radius:14px;filter:drop-shadow(0 4px 10px rgba(0,0,0,.35))">
        <h1 style="margin:12px 0 0;font-size:24px">🎓 Academy Enrolment</h1>
        <p style="color:var(--text-muted);margin:6px 0 0">GEN12 Academy - register as a student. Only church members can enrol.</p>
    </div>

    <?php if ($error): ?><div class="flash flash-error" style="margin-bottom:14px"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="<?= e(url('/enroll')) ?>" class="auth-form">
        <?= csrf_field() ?>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px">
            <div>
                <label style="display:block;font-weight:700;margin-bottom:6px">First name *</label>
                <input type="text" name="first_name" value="<?= $v('first_name') ?>" required style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--pm-line,#E4E9F4)">
            </div>
            <div>
                <label style="display:block;font-weight:700;margin-bottom:6px">Surname</label>
                <input type="text" name="surname" value="<?= $v('surname') ?>" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--pm-line,#E4E9F4)">
            </div>
        </div>
        <label style="display:block;font-weight:700;margin-bottom:6px">Date of birth * <span style="font-weight:400;color:var(--text-muted)">(must match your member record)</span></label>
        <input type="date" name="birth_date" value="<?= $v('birth_date') ?>" required style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--pm-line,#E4E9F4);margin-bottom:14px">

        <label style="display:block;font-weight:700;margin-bottom:6px">Member record * <span style="font-weight:400;color:var(--text-muted)">(choose your name on the members list)</span></label>
        <select name="member_id" id="memberSel" required style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--pm-line,#E4E9F4);margin-bottom:14px">
            <option value="">— Choose your member record —</option>
            <?php foreach ($members as $mm): ?>
                <option value="<?= (int) $mm['id'] ?>" <?= ((string)($old['member_id'] ?? '') === (string)$mm['id']) ? 'selected' : '' ?>><?= e($mm['name']) ?> — <?= e($mm['member_no']) ?></option>
            <?php endforeach; ?>
        </select>

        <label style="display:block;font-weight:700;margin-bottom:6px">GEN12 group number</label>
        <select name="gen12_group_id" id="groupSel" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--pm-line,#E4E9F4);margin-bottom:14px">
            <option value="0">— Not assigned / choose later —</option>
            <?php foreach ($groups as $g): ?>
                <option value="<?= (int) $g['id'] ?>" <?= ((string)($old['gen12_group_id'] ?? '') === (string)$g['id']) ? 'selected' : '' ?>><?= e($g['name']) ?><?= $g['group_code'] ? ' ('.$g['group_code'].')' : '' ?></option>
            <?php endforeach; ?>
        </select>

        <label style="display:block;font-weight:700;margin-bottom:6px">Leader you are under</label>
        <select name="leader_id" id="leaderSel" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--pm-line,#E4E9F4);margin-bottom:18px">
            <option value="0">— Select a group first —</option>
        </select>
        <p style="font-size:12px;color:var(--text-muted);margin:-10px 0 14px">If your group has no leader, leave this - the Overseer/Admin will review your request.</p>

        <button type="submit" style="width:100%;padding:16px;font-size:18px;font-weight:800;border:none;border-radius:14px;background:linear-gradient(135deg,#173B89,#2866C9);color:#fff;cursor:pointer;box-shadow:0 6px 18px rgba(40,102,201,.35)">I WANT TO ENROLL 🚀</button>
    </form>
</div>
<script>
var GROUPS = <?= $groupsJson ?>;
var groupSel = document.getElementById('groupSel'), leaderSel = document.getElementById('leaderSel');
function fillLeaders(){
    var g = GROUPS.find(function(x){return x.id === parseInt(groupSel.value,10);});
    leaderSel.innerHTML = '';
    if(!g){ leaderSel.innerHTML = '<option value="0">— Select a group first —</option>'; return; }
    if(g.leader_id){
        leaderSel.innerHTML = '<option value="'+g.leader_id+'">'+(g.leader_name || 'Leader #'+g.leader_id)+'</option>';
    }else{
        leaderSel.innerHTML = '<option value="0">⚠ No leader assigned - needs approval</option>';
    }
}
groupSel.addEventListener('change', fillLeaders);
fillLeaders();
</script>
