<?php
/** @var string $title */
$user = auth_user();
$roleLabels = require BASE_PATH . '/config/roles.php';
// Youth team leaders see their own team + leader name.
// The main Youth Leader (title "Youth Leader") oversees all teams — she gets her own greeting, not a team name.
$__uid = (int) ($user['id'] ?? 0);
$__isMainYL = ($user['role'] ?? '') === 'youth_leader' && trim((string) ($user['title'] ?? '')) === 'Youth Leader';
$__yt = $__isMainYL ? null : \App\Core\Database::one(
    "SELECT t.name AS team, COALESCE(
        (SELECT m2.name FROM members m2 WHERE m2.user_id = t.leader_user_id AND m2.deleted_at IS NULL LIMIT 1),
        lm.name, u.name) AS leader
       FROM youth_teams t
       LEFT JOIN members lm ON lm.id = t.leader_id
       LEFT JOIN users u ON u.id = t.leader_user_id
      WHERE t.leader_user_id = ? OR t.leader_id = (SELECT id FROM members WHERE user_id = ?)
      LIMIT 1",
    [$__uid, $__uid]
);
$greeting = match (true) {
    (int) date('G') < 12 => 'Good morning',
    (int) date('G') < 17 => 'Good afternoon',
    default              => 'Good evening',
};
$displayName = $user['name'] ?? 'Guest';
$firstName   = explode(' ', $displayName)[0];
$title       = trim((string) ($user['title'] ?? ''));
if ($__yt) {
    // "David Team" -> "Team David - Amy"
    $__team = trim((string) $__yt['team']);
    $__teamLabel = preg_match('/\s+Team$/i', $__team) ? 'Team ' . trim((string) preg_replace('/\s+Team$/i', '', $__team)) : $__team;
    $__leaderFirst = explode(' ', trim((string) ($__yt['leader'] ?? '')))[0];
    $greetingName = trim($__teamLabel . ($__leaderFirst !== '' ? ' - ' . $__leaderFirst : ''));
} else {
    $greetingName = $title !== '' ? trim($title . ' ' . $firstName) : $firstName;
    if (($user['role'] ?? '') === 'member') $greetingName = 'Student ' . $greetingName;
}
$roleLabel   = ($user['id'] ?? 0) === 4 ? 'First Lady' : ($__yt ? 'Youth Group Leader - ' . $greetingName : ($roleLabels[$user['role'] ?? ''] ?? 'Staff'));
?>
<header class="topbar">
    <button class="icon-btn sidebar-toggle" id="sidebarToggle" aria-label="Toggle navigation">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>

    <div class="topbar-titles">
        <h1 class="page-title"><?= e($title ?? 'Dashboard') ?></h1>
        <p class="page-subtitle"><?= e($greeting) ?>, <?= e($greetingName) ?> - here is the health of the ministry today.</p>
    </div>

    <div class="topbar-actions">
        <form class="topbar-search" action="<?= e(url('/search')) ?>" method="get" role="search">
            <span class="search-icon"><?= icon('search') ?></span>
            <input type="search" name="q" placeholder="Search members, events, reports..." aria-label="Search">
        </form>

        <div class="topbar-notifications">
            <?php
            $__unread = \App\Core\Database::all(
                'SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY id DESC LIMIT 8',
                [$user['id'] ?? 0]
            );
            ?>
            <button class="icon-btn" id="notificationBtn" aria-label="Notifications">
                <?= icon('bell') ?>
                <?php if ($__unread): ?><span class="notif-dot" aria-hidden="true"></span><?php endif; ?>
            </button>
            <div class="notif-panel" id="notificationPanel" hidden>
                <?php if (empty($__unread)): ?>
                    <p class="notif-empty">No new notifications.</p>
                <?php else: ?>
                    <?php foreach ($__unread as $n): ?>
                        <a href="<?= e($n['link'] ? url($n['link']) : '#') ?>" class="notif-item" data-nid="<?= (int) $n['id'] ?>">
                            <strong><?= e($n['message']) ?></strong>
                            <em><?= e(date('d M H:i', strtotime($n['created_at']))) ?></em>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="user-menu" id="userMenu">
            <button class="user-chip" id="userChip" aria-haspopup="true" aria-expanded="false">
                <span class="user-avatar"><?= e(strtoupper(substr($firstName, 0, 1))) ?></span>
                <span class="user-meta">
                    <strong><?= e($displayName) ?></strong>
                    <span><?= e($roleLabel) ?></span>
                </span>
            </button>
            <div class="user-dropdown" id="userDropdown" hidden>
                <div class="dropdown-header">
                    <strong><?= e($displayName) ?></strong>
                    <span><?= e($user['email'] ?? '') ?></span>
                    <em><?= e($roleLabel) ?></em>
                </div>
                <a href="<?= e(url('/settings')) ?>">Profile &amp; settings</a>
                <a href="<?= e(url('/logout')) ?>" class="danger">Sign out</a>
            </div>
        </div>
    </div>
</header>
