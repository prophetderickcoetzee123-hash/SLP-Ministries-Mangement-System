<?php
$f = __DIR__ . '/../app/Controllers/MembersController.php';
$c = file_get_contents($f);
$orig = $c;

// 1) validated(): add location keys before 'status' line (single-line anchor)
$anchor = "            'status' => in_array(\$_POST['status'] ?? '', ['active','inactive','transferred','deceased'], true) ? \$_POST['status'] : 'active',";
$add = "            'country' => in_array(\$_POST['country'] ?? 'Namibia', ['Namibia','South Africa','Angola','Zambia','Botswana','Zimbabwe','Other'], true) ? \$_POST['country'] : 'Namibia',\n"
     . "            'region' => \$empty(trim((string) (\$_POST['region'] ?? ''))),\n"
     . "            'town' => \$empty(trim((string) (\$_POST['town'] ?? ''))),\n";
if (strpos($c, $anchor) !== false) $c = str_replace($anchor, $add . $anchor, $c); else echo "v1 MISS\n";

// 2) store(): after lastInsertId, UPDATE location columns (avoids touching INSERT list)
$anchor = "        \$newId = (int) \$pdo->lastInsertId();";
$add = $anchor . "\n        Database::run('UPDATE members SET country=?, region=?, town=? WHERE id=?', [\$data['country'], \$data['region'], \$data['town'], \$newId]);";
if (strpos($c, $anchor) !== false) $c = str_replace($anchor, $add, $c); else echo "s1 MISS\n";

// 3) update(): after the big UPDATE's closing " ],\n            \$id\n        );" add location UPDATE — anchor on logActivity call that follows
$anchor = "        \$this->logActivity(\$id, 'updated', 'Member record updated');";
$add = "        Database::run('UPDATE members SET country=?, region=?, town=? WHERE id=?', [\$data['country'], \$data['region'], \$data['town'], \$id]);\n" . $anchor;
if (strpos($c, $anchor) !== false) $c = str_replace($anchor, $add, $c); else echo "u1 MISS\n";

// 4) logActivity guard via regex (multiline-safe)
$guard = <<<'PHP'
        // Inactive members: tracking paused EXCEPT academy training + giving/finance.
        static $inactiveCache = [];
        if (!array_key_exists($memberId, $inactiveCache)) {
            $inactiveCache[$memberId] = (Database::scalar('SELECT status FROM members WHERE id=?', [$memberId]) === 'inactive');
        }
        if ($inactiveCache[$memberId] && !in_array($action, ['training','academy','lesson','quiz','giving','finance','contribution','payment','group_assigned'], true)) {
            return;
        }
PHP;
$pattern = "/(private function logActivity\(int \\\$memberId, string \\\$action, string \\\$desc\): void\s*\{\s*)Database::run\(/";
$repl = "$1" . str_replace('$', '\\$', $guard) . "Database::run(";
$c2 = preg_replace($pattern, $repl, $c, 1);
if ($c2 === null || $c2 === $c) echo "la MISS\n"; else $c = $c2;

if ($c !== $orig) { file_put_contents($f, $c); echo "patched\n"; } else echo "NO CHANGE\n";
