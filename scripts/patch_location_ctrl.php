<?php
$f = __DIR__ . '/../app/Controllers/MembersController.php';
$c = file_get_contents($f);
$ok = true;

$a1 = "            'status' => in_array(\$_POST['status'] ?? '', ['active','inactive','transferred','deceased'], true) ? \$_POST['status'] : 'active',";
$n1 = "            'country' => in_array(\$_POST['country'] ?? 'Namibia', ['Namibia','South Africa','Angola','Zambia','Botswana','Zimbabwe','Other'], true) ? \$_POST['country'] : 'Namibia',\n            'region' => \$empty(trim((string) (\$_POST['region'] ?? ''))),\n            'town' => \$empty(trim((string) (\$_POST['town'] ?? ''))),\n" . $a1;
if (strpos($c, $a1) === false) { echo "v1 miss\n"; $ok=false; } else $c = str_replace($a1, $n1, $c);

$a2 = "consent_email,\n             status, member_category, account_status, joined_at)\n             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
$n2 = "consent_email,\n             status, member_category, account_status, joined_at, country, region, town)\n             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
if (strpos($c, $a2) === false) { echo "i1 miss\n"; $ok=false; } else $c = str_replace($a2, $n2, $c);

$a3 = "\$data['status'], \$data['member_category'], \$data['account_status'], \$data['joined_at'],\n        ]);";
$n3 = "\$data['status'], \$data['member_category'], \$data['account_status'], \$data['joined_at'],\n            \$data['country'], \$data['region'], \$data['town'],\n        ]);";
if (strpos($c, $a3) === false) { echo "i2 miss\n"; $ok=false; } else $c = str_replace($a3, $n3, $c);

$a4 = "consent_email=?, status=?, member_category=?, account_status=?, joined_at=? WHERE id=?";
$n4 = "consent_email=?, status=?, member_category=?, account_status=?, joined_at=?, country=?, region=?, town=? WHERE id=?";
if (strpos($c, $a4) === false) { echo "u1 miss\n"; $ok=false; } else $c = str_replace($a4, $n4, $c);

$a5 = "\$data['status'],\n                \$data['member_category'], \$data['account_status'], \$data['joined_at'], \$id,";
$n5 = "\$data['status'],\n                \$data['member_category'], \$data['account_status'], \$data['joined_at'],\n                \$data['country'], \$data['region'], \$data['town'], \$id,";
if (strpos($c, $a5) === false) { echo "u2 miss\n"; $ok=false; } else $c = str_replace($a5, $n5, $c);

// 6) logActivity guard: inactive members tracked ONLY for training/academy + giving/finance
$a6 = "    private function logActivity(int \$memberId, string \$action, string \$desc): void\n    {\n        Database::run(";
$n6 = "    private function logActivity(int \$memberId, string \$action, string \$desc): void\n    {\n        // Inactive members: tracking paused EXCEPT academy training and giving/finance.\n        static \$inactiveCache = [];\n        if (!array_key_exists(\$memberId, \$inactiveCache)) {\n            \$inactiveCache[\$memberId] = (Database::scalar('SELECT status FROM members WHERE id=?', [\$memberId]) === 'inactive');\n        }\n        if (\$inactiveCache[\$memberId] && !in_array(\$action, ['training','academy','lesson','quiz','giving','finance','contribution','payment','group_assigned'], true)) {\n            return;\n        }\n        Database::run(";
if (strpos($c, $a6) === false) { echo "la miss\n"; $ok=false; } else $c = str_replace($a6, $n6, $c);

if ($ok) { file_put_contents($f, $c); echo "patched\n"; } else echo "NOT WRITTEN\n";
