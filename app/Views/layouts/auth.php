<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Sign in') ?> - Springs of Life</title>
    <link rel="stylesheet" href="<?= e(url('/assets/css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
</head>
<body class="auth-body">
    <?= $content ?>
</body>
</html>
