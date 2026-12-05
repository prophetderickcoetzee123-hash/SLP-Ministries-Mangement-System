<?php
$f = __DIR__ . '/../app/Controllers/MembersController.php';
$c = file_get_contents($f);

// 1) Replace the name-split line with column-layout detection (single-line anchors, CRLF-safe).
$old1 = "\$name = trim(\$row[0]); \$parts = preg_split('/\\s+/', \$name, 2);";
$new1 = "\$c0=trim((string)(\$row[0]??''));\$c1=trim((string)(\$row[1]??''));\$c2=trim((string)(\$row[2]??''));\$numLead=preg_match('/^[0-9]+\$/',\$c0)&&\$c1!==''&&!preg_match('/^[0-9+()\\s-]+\$/',\$c1);if(\$numLead){\$name=trim(\$c1.' '.\$c2);\$fImp=\$c1;\$sImp=\$c2!==''?\$c2:null;\$pImp=trim((string)(\$row[3]??''))?:null;\$eImp=trim((string)(\$row[4]??''));\$eImp=(\$eImp!==''&&str_contains(\$eImp,'@'))?\$eImp:null;}else{\$name=\$c0;\$parts=preg_split('/\\s+/',\$name,2);\$fImp=\$parts[0]??\$name;\$sImp=\$parts[1]??null;\$pImp=\$c1!==''?\$c1:null;\$eImp=(\$c2!==''&&str_contains(\$c2,'@'))?\$c2:null;}";
if (strpos($c, $old1) === false) { echo "line1 anchor not found\n"; exit(1); }
$c = str_replace($old1, $new1, $c);

// 2) Replace INSERT params to use detected fields.
$old2 = "[\$this->nextMemberNo(), \$name, \$parts[0]??\$name, \$parts[1]??'', trim(\$row[1]??''), trim(\$row[2]??''), trim(\$row[3]??''), trim(\$row[4]??'') ?: null, \$gid, 'active', 'member', 'active']";
$new2 = "[\$this->nextMemberNo(), \$name, \$fImp, \$sImp, \$pImp, \$eImp, null, null, \$gid, 'active', 'member', 'active']";
if (strpos($c, $old2) === false) { echo "line2 anchor not found\n"; exit(1); }
$c = str_replace($old2, $new2, $c);

file_put_contents($f, $c);
echo "patched\n";
