<?php
$f = __DIR__ . '/../app/Controllers/FinanceController.php';
$c = file_get_contents($f);
$c = str_replace("['tithe','offering','special','other']", "['tithe','offering','special','contribution','other']", $c);
$c = str_replace("'special'=>'4030']", "'special'=>'4030','contribution'=>'4050']", $c);
file_put_contents($f, $c);
echo "patched\n";
