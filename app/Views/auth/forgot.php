<?php /** @var bool $sent */ ?>
<div class="auth-wrap">
    <div class="auth-card card-3d">
        <div class="auth-brand">
            <img class="auth-logo" src="<?= e(url('/assets/img/logo.png')) ?>" alt="Springs of Life logo">
            <h1>SPRINGS OF LIFE</h1>
            <p>Where Life Gets Better</p>
        </div>

        <h2>Reset your password</h2>

        <?php if ($sent): ?>
            <div class="alert alert-success">
                If an account exists for that email, a reset link has been sent.
                <?= flash_html() ?>
            </div>
        <?php else: ?>
            <p class="auth-sub">Enter your account email and we will send you a reset link.</p>
            <form method="post" action="<?= e(url('/forgot-password')) ?>" class="auth-form" novalidate>
                <?= csrf_field() ?>
                <label class="field">
                    <span>Email address</span>
                    <input type="email" name="email" required autofocus placeholder="you@slpmsystem.com">
                </label>
                <button type="submit" class="btn btn-primary btn-block">Send reset link</button>
            </form>
        <?php endif; ?>

        <p class="auth-foot"><a href="<?= e(url('/login')) ?>">← Back to sign in</a></p>
    </div>
</div>
