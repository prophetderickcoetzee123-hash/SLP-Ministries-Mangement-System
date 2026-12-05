<?php /** @var string $name */
$cfg = require BASE_PATH . '/config/config.php';
$appName = $cfg['app']['name'] ?? 'Springs of Life Prophetic Ministries';
?>
<div class="auth-card" style="max-width:560px;margin:32px auto;text-align:center">
    <img src="<?= e(url('/assets/img/logo.png')) ?>" alt="<?= e($appName) ?> logo" style="width:100%;max-width:420px;height:auto;border-radius:14px">
    <h1 style="margin:14px 0 6px;font-size:26px">✅ Request Received!</h1>
    <p style="color:var(--text-muted);font-size:15px">Thank you, <strong><?= e($name) ?></strong>.<br>
    <strong>Please wait for approval from the Overseer.</strong></p>
    <div style="background:#FFF7E6;border:1px solid #E8C766;border-radius:12px;padding:14px;margin:16px 0;font-size:14px;text-align:left">
        ⏳ Once approved your <strong>student portal opens automatically</strong> - you'll get your <strong>student number and login details</strong> in your portal notification bell.<br>
        🔑 Sign in with your student number - you will be asked to set your own password.
    </div>
    <a href="<?= e(url('/login')) ?>" class="btn btn-primary" style="display:inline-block;padding:12px 28px">Go to Sign In</a>
</div>
