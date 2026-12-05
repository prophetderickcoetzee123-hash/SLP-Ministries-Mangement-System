<?php
// In dashboard + topbar: youth team leaders see their own team name as role label
$patch = function ($file) {
    $f = __DIR__ . '/../app/Views/' . $file;
    $c = file_get_contents($f);
    $anchor = "\$roleLabels = require BASE_PATH . '/config/roles.php';";
    if (strpos($c, 'youth_teams') !== false) { echo "$file already\n"; return; }
    // dashboard uses $role = ...; topbar uses $roleLabel = ...
    $inject = $anchor . "\n// Youth team leaders see their own team name.\n\$__yt = \\App\\Core\\Database::one(\"SELECT t.name FROM youth_teams t WHERE t.leader_user_id=? OR t.leader_id=(SELECT id FROM members WHERE user_id=?) LIMIT 1\", [\\App\\Core\\Auth::user()['id'] ?? 0, \\App\\Core\\Auth::user()['id'] ?? 0]);";
    if (strpos($c, $anchor) === false) { echo "$file anchor miss\n"; return; }
    $c = str_replace($anchor, $inject, $c);
    // after role label assignment, override if team found and not main youth leader
    $c = str_replace(
        "\$role = \$roleLabels[\$user['role'] ?? ''] ?? 'Church Staff';",
        "\$role = (\$__yt ? \$__yt['name'] . ' Leader' : (\$roleLabels[\$user['role'] ?? ''] ?? 'Church Staff'));",
        $c);
    $c = str_replace(
        "\$roleLabel   = \$roleLabels[\$user['role'] ?? ''] ?? 'Staff';",
        "\$roleLabel   = (\$__yt ? \$__yt['name'] . ' Leader' : (\$roleLabels[\$user['role'] ?? ''] ?? 'Staff'));",
        $c);
    // First Lady override must still win - reapply after
    $c = str_replace("(\$user['id'] ?? 0) === 4 ? 'First Lady' : (\$roleLabels", "(\$user['id'] ?? 0) === 4 ? 'First Lady' : ((\$__yt ? \$__yt['name'] . ' Leader' : (\$roleLabels", $c);
    file_put_contents($f, $c);
    echo "$file patched\n";
};
$patch('dashboard/index.php');
$patch('partials/topbar.php');
