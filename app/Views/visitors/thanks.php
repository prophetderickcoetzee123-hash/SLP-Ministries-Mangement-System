<?php /** @var string $name @var bool $returning */
$cfg = require BASE_PATH . '/config/config.php';
$appName = $cfg['app']['name'] ?? 'Springs of Life Prophetic Ministries';
?>
<div class="auth-card" style="max-width:520px;margin:48px auto;text-align:center">
    <div style="font-size:52px">✅</div>
    <h1 style="margin:10px 0 4px"><?= $returning ? 'Welcome back' : 'You are checked in' ?>, <?= e(explode(' ', $name)[0]) ?>!</h1>
    <p style="color:var(--text-muted)"><?= e($appName) ?> - we are glad to see you.</p>
    <p style="margin-top:14px;font-size:14px">The welcome team has been notified and will reach out soon. Have a blessed <?= e($cfg['app']['tagline'] ?? 'time') ?>!</p>
    <a href="<?= e(url('/welcome')) ?>" class="btn btn-ghost btn-sm" style="margin-top:18px">Check in another person</a>
</div>
