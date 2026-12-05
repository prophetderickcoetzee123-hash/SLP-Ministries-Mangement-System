<?php /** @var string $token @var ?string $error */ ?>
<div class="auth-wrap">
    <div class="auth-card card-3d">
        <div class="auth-brand">
            <img class="auth-logo" src="<?= e(url('/assets/img/logo.png')) ?>" alt="Springs of Life logo">
            <h1>SPRINGS OF LIFE</h1>
            <p>Where Life Gets Better</p>
        </div>

        <h2>Choose a new password</h2>

        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

        <form method="post" action="<?= e(url('/reset-password')) ?>" class="auth-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">
            <label class="field">
                <span>New password</span>
                <input type="password" name="password" required minlength="10" autocomplete="new-password" placeholder="Min. 10 chars, mixed case + number">
            </label>
            <label class="field">
                <span>Confirm password</span>
                <input type="password" name="password_confirm" required minlength="10" autocomplete="new-password" placeholder="Repeat password">
            </label>
            <button type="submit" class="btn btn-primary btn-block">Update password</button>
        </form>

        <p class="auth-foot"><a href="<?= e(url('/login')) ?>">← Back to sign in</a></p>
    </div>
</div>
