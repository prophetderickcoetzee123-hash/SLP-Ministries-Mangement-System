<?php
$f = __DIR__ . '/../app/Views/finance/statement.php';
$c = file_get_contents($f);
$c = str_replace("'special'=>'Special Seed','other'=>'Other Income'", "'special'=>'Special Seed','contribution'=>'Member Contribution','other'=>'Other Income'", $c);
file_put_contents($f, $c);
echo "patched\n";
