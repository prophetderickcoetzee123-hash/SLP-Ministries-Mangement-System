<?php
/** @var array $pending @var bool $enrolling @var ?string $secret @var ?string $uri @var ?string $error */
?>
<div class="auth-wrap">
    <div class="auth-card card-3d">
        <div class="auth-brand">
            <img class="auth-logo" src="<?= e(url('/assets/img/logo.png')) ?>" alt="Springs of Life logo">
            <h1>SPRINGS OF LIFE</h1>
            <p>Where Life Gets Better</p>
        </div>

        <h2><?= $enrolling ? 'Set up two-factor authentication' : 'Two-factor authentication' ?></h2>
        <p class="auth-sub">
            <?= $enrolling
                ? 'Your role requires MFA. Scan the setup key with an authenticator app (Google Authenticator, Authy, etc.), then enter the 6-digit code.'
                : 'Enter the 6-digit code from your authenticator app to continue.' ?>
        </p>

        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

        <?php if ($enrolling && $secret): ?>
            <div class="mfa-setup">
                <div class="mfa-secret">
                    <span>Manual setup key</span>
                    <code><?= e($secret) ?></code>
                </div>
                <div class="mfa-uri">
                    <span>Authenticator URI</span>
                    <code class="mfa-uri-text"><?= e($uri) ?></code>
                </div>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/mfa')) ?>" class="auth-form" novalidate>
            <?= csrf_field() ?>
            <label class="field">
                <span>Authentication code</span>
                <input type="text" name="code" required autofocus inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                       placeholder="000000" class="mfa-code-input" autocomplete="one-time-code">
            </label>
            <button type="submit" class="btn btn-primary btn-block"><?= $enrolling ? 'Enable & sign in' : 'Verify & sign in' ?></button>
        </form>

        <p class="auth-foot"><a href="<?= e(url('/logout')) ?>">Cancel and sign out</a></p>
    </div>
</div>
