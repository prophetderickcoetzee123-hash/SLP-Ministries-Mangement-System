<?php
$qNew = "SELECT t.name, COALESCE(lm.name, u2.name) AS leader_name FROM youth_teams t LEFT JOIN members lm ON lm.id=t.leader_id LEFT JOIN users u2 ON u2.id=t.leader_user_id WHERE t.leader_user_id=? OR t.leader_id=(SELECT id FROM members WHERE user_id=?) LIMIT 1";
foreach (['dashboard/index.php','partials/topbar.php'] as $rel) {
    $f = __DIR__ . '/../app/Views/' . $rel;
    $c = file_get_contents($f);
    // replace query to also fetch leader name
    $c = preg_replace('/\$__yt = \\App\\Core\\Database::one\("SELECT t\.name FROM youth_teams.*?\[\\App\\Core\\Auth::user\(\)\[\'id\'\] \?\? 0, \\App\\Core\\Auth::user\(\)\[\'id\'\] \?\? 0\]\);/s',
        "\$__yt = \\App\\Core\\Database::one(\"$qNew\", [\\App\\Core\\Auth::user()['id'] ?? 0, \\App\\Core\\Auth::user()['id'] ?? 0]);", $c);
    // label: "Daniel Team Leader - Shumeez"
    $c = str_replace("\$__yt['name'] . ' Leader'", "trim(\$__yt['name'] . ' Team Leader' . (\$__yt['leader_name'] ? ' - ' . \$__yt['leader_name'] : ''))", $c);
    file_put_contents($f, $c);
    echo "$rel done\n";
}
