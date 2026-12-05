<?php
/** @var array $navItems @var string $currentPath */
$roleLabels = require BASE_PATH . '/config/roles.php';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-logo">
            <img src="<?= e(url('/assets/img/logo.png')) ?>" alt="Springs of Life logo">
        </div>
        <div class="brand-text">
            <strong>SPRINGS OF LIFE</strong>
            <span>Where Life Gets Better</span>
        </div>
        <div class="brand-full"><span class="brand-ms">Management System 1.0</span></div>
    </div>

    <nav class="sidebar-nav" aria-label="Primary">
        <?php foreach ($navItems as [$label, $iconName, $path]): ?>
            <?php $active = ($currentPath === $path || ($path !== '/dashboard' && str_starts_with($currentPath, $path))); ?>
            <a href="<?= e(url($path)) ?>" class="nav-item<?= $active ? ' is-active' : '' ?>">
                <span class="nav-icon"><?= icon($iconName) ?></span>
                <span class="nav-label"><?= e($label) ?></span>
                <?php if ($active): ?><span class="nav-indicator" aria-hidden="true"></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="org-block">
            <span class="org-name">Prophetic Ministries</span>
            <span class="org-place">Otjiwarongo, Namibia</span>
        </div>
        <a href="<?= e(url('/logout')) ?>" class="nav-item nav-logout">
            <span class="nav-icon"><?= icon('logout') ?></span>
            <span class="nav-label">Sign out</span>
        </a>
    </div>
</aside>
