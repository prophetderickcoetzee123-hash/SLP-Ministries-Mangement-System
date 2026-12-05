<?php /** @var array $member */
$must = !empty(auth_user()['must_change_password'] ?? false) || !empty(($_SESSION['user']['must_change_password'] ?? false));
?>
<section class="page-head card-3d"><div><h2>🔑 Change Password</h2><p><?= $must ? 'Please set your own password to continue' : 'Update your portal password' ?></p></div>
<div class="head-actions"><a href="<?= e(url('/my-portal')) ?>" class="btn btn-ghost">← My Portal</a></div></section>
<div class="panel card-3d" style="max-width:520px;padding:24px">
    <?php if ($must): ?><div class="flash flash-error" style="margin-bottom:14px">⚠ You must change your temporary password before using the portal.</div><?php endif; ?>
    <form method="post" action="<?= e(url('/my-portal/password')) ?>" class="auth-form">
        <?= csrf_field() ?>
        <label style="display:block;font-weight:700;margin-bottom:6px">Current / temporary password</label>
        <input type="password" name="current_password" required autocomplete="current-password" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--pm-line,#E4E9F4);margin-bottom:14px">
        <label style="display:block;font-weight:700;margin-bottom:6px">New password</label>
        <input type="password" name="new_password" required autocomplete="new-password" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--pm-line,#E4E9F4);margin-bottom:14px">
        <label style="display:block;font-weight:700;margin-bottom:6px">Confirm new password</label>
        <input type="password" name="confirm_password" required autocomplete="new-password" style="width:100%;padding:12px;border-radius:10px;border:1px solid var(--pm-line,#E4E9F4);margin-bottom:20px">
        <button type="submit" class="btn btn-primary" style="width:100%;padding:13px;font-size:16px">Save new password</button>
    </form>
</div>
