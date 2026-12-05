<?php /** @var ?string $error */ ?>
<div class="auth-wrap">
    <div class="auth-card card-3d">
        <div class="auth-brand">
            <img class="auth-logo" src="<?= e(url('/assets/img/logo.png')) ?>" alt="Springs of Life logo">
            <h1>SPRINGS OF LIFE</h1>
            <p>Where Life Gets Better</p>
        </div>

        <h2>Sign in</h2>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <?= flash_html() ?>

        <form method="post" action="<?= e(url('/login')) ?>" class="auth-form" novalidate>
            <?= csrf_field() ?>
            <label class="field">
                <span>Email or username</span>
                <input type="text" name="identifier" required autofocus autocomplete="username" placeholder="you@slpmsystem.com">
            </label>
            <label class="field">
                <span>Password</span>
                <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            </label>
            <button type="submit" class="btn btn-primary btn-block">Sign in</button>
        </form>

        <p class="auth-foot">
            <a href="<?= e(url('/forgot-password')) ?>">Forgot password?</a><br>
            Restricted to authorised church personnel.
        </p>
    </div>
</div>
