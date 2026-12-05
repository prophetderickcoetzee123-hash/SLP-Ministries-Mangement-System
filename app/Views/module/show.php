<?php /** @var string $moduleTitle @var string $moduleSlug */
$nav = require BASE_PATH . '/config/navigation.php';
$iconName = 'dot';
foreach ($nav as [$label, $ic, $path, $perm]) {
    if (trim($path, '/') === $moduleSlug) { $iconName = $ic; break; }
}
?>
<section class="page-head card-3d">
    <div>
        <h2><?= e($moduleTitle) ?></h2>
        <p>Module scaffold - full functionality will be built here.</p>
    </div>
</section>

<div class="panel card-3d module-placeholder">
    <div class="module-icon"><?= icon($iconName) ?></div>
    <h3><?= e($moduleTitle) ?></h3>
    <p>This module is part of the application structure. Its dedicated screens, forms and analytics will be implemented in the next build phase.</p>
    <a href="<?= e(url('/dashboard')) ?>" class="btn btn-primary">Back to dashboard</a>
</div>
