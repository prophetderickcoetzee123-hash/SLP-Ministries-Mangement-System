<?php
$f = __DIR__ . '/../app/Controllers/MembersController.php';
$c = file_get_contents($f);

// In import(): after name detection, skip exact duplicates (first+surname or full name already in members)
$anchor = "            \$gid = null;";
$guard = <<<'PHP'
            // Skip duplicates: same first+surname or same full name already in members (or earlier this file).
            $dupSql = "SELECT id FROM members WHERE (first_name <=> ? AND surname <=> ?) OR name = ? LIMIT 1";
            $dupParams = [$fImp ?? null, $sImp ?? '', $name];
            if (Database::scalar($dupSql, $dupParams)) { $skipped++; continue; }
            static $seenNames = [];
            $nameKey = mb_strtolower(trim($name));
            if (isset($seenNames[$nameKey])) { $skipped++; continue; }
            $seenNames[$nameKey] = true;
PHP;
if (strpos($c, $anchor) === false) { echo "anchor miss\n"; exit(1); }
// insert guard right before first "$gid = null;" inside import() - find the one after $numericLead block
$pos = strpos($c, '$numericLead');
$pos2 = strpos($c, $anchor, $pos);
if ($pos2 === false) { echo "gid anchor miss\n"; exit(1); }
$c = substr($c, 0, $pos2) . $guard . substr($c, $pos2);
file_put_contents($f, $c);
echo "patched\n";
