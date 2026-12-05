<?php
$f = __DIR__ . '/../app/Controllers/MembersController.php';
$c = file_get_contents($f);
$old = "            \$name = trim(\$row[0]); \$parts = preg_split('/\\s+/', \$name, 2);\n            \$gid = null;\n            if (!empty(\$row[5]) && isset(\$groups[trim(\$row[5])])) \$gid = (int)\$groups[trim(\$row[5])];";
$new = "            // Column layout detection: 'no, first_name, surname' sheets put a row number in col 0
            // and the name split across cols 1-2; standard sheets put full name in col 0.
            \$c0 = trim((string)(\$row[0] ?? ''));
            \$c1 = trim((string)(\$row[1] ?? ''));
            \$c2 = trim((string)(\$row[2] ?? ''));
            \$numericLead = preg_match('/^[0-9]+\$/', \$c0) && \$c1 !== '' && !preg_match('/^[0-9+()\\s-]+\$/', \$c1);
            if (\$numericLead) {
                \$name = trim(\$c1 . ' ' . \$c2);
                \$firstImp = \$c1; \$surImp = \$c2;
                \$phoneImp = trim((string)(\$row[3] ?? ''));
                \$emailImp = trim((string)(\$row[4] ?? ''));
                \$gidCol = 5;
            } else {
                \$name = \$c0; \$parts = preg_split('/\\s+/', \$name, 2);
                \$firstImp = \$parts[0] ?? \$name; \$surImp = \$parts[1] ?? '';
                \$phoneImp = \$c1; \$emailImp = \$c2;
                \$gidCol = 5;
            }
            \$gid = null;
            if (!empty(\$row[\$gidCol]) && isset(\$groups[trim(\$row[\$gidCol])])) \$gid = (int)\$groups[trim(\$row[\$gidCol])];";
if (strpos($c, $old) === false) { echo "anchor not found\n"; exit(1); }
$c = str_replace($old, $new, $c);
// replace the INSERT params to use detected fields
$oldIns = "[\$this->nextMemberNo(), \$name, \$parts[0]??\$name, \$parts[1]??'', trim(\$row[1]??''), trim(\$row[2]??''), trim(\$row[3]??''), trim(\$row[4]??'') ?: null, \$gid, 'active', 'member', 'active']";
$newIns = "[\$this->nextMemberNo(), \$name, \$firstImp, \$surImp !== '' ? \$surImp : null, \$phoneImp !== '' ? \$phoneImp : null, \$emailImp !== '' && str_contains(\$emailImp,'@') ? \$emailImp : null, null, trim((string)(\$row[\$numericLead ? 6 : 4] ?? '')) ?: null, \$gid, 'active', 'member', 'active']";
if (strpos($c, $oldIns) === false) { echo "insert anchor not found\n"; exit(1); }
$c = str_replace($oldIns, $newIns, $c);
file_put_contents($f, $c);
echo "patched\n";
