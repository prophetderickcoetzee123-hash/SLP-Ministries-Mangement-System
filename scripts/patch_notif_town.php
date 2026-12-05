<?php
// 1) DashboardController: remember selected town in session
$f = __DIR__ . '/../app/Controllers/DashboardController.php';
$c = file_get_contents($f);
$a = "        \$town = trim((string) (\$_GET['town'] ?? ''));\n        if (\$town !== '') { \$this->townDashboard(\$town); return; }";
$n = "        \$town = trim((string) (\$_GET['town'] ?? ''));\n        \$_SESSION['active_town'] = \$town !== '' ? \$town : null;\n        if (\$town !== '') { \$this->townDashboard(\$town); return; }";
if (strpos($c, $a) !== false) { $c = str_replace($a, $n, $c); file_put_contents($f, $c); echo "dash ok\n"; } else echo "dash MISS\n";

// 2) NotificationController: filter by active town (town-specific + system-wide NULL)
$f2 = __DIR__ . '/../app/Controllers/NotificationController.php';
$c2 = file_get_contents($f2);
$a2 = "        \$where = 'user_id=?'; \$p=[\$uid];";
$n2 = "        \$where = 'user_id=?'; \$p=[\$uid];\n        \$atown = \$_SESSION['active_town'] ?? null;\n        if (\$atown) { \$where .= ' AND (town = ? OR town IS NULL)'; \$p[] = \$atown; }";
if (strpos($c2, $a2) !== false) {
    $c2 = str_replace($a2, $n2, $c2);
    // unread count respects town too
    $c2 = str_replace(
        "'unread'=>(int)Database::scalar('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0',[\$uid]),",
        "'unread'=>(int)Database::scalar('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0' . (\$atown ? ' AND (town = ? OR town IS NULL)' : ''), \$atown ? [\$uid, \$atown] : [\$uid]),",
        $c2
    );
    file_put_contents($f2, $c2); echo "notif ok\n";
} else echo "notif MISS\n";
