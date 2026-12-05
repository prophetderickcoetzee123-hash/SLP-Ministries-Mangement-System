<?php
$f = __DIR__ . '/../app/Views/members/index.php';
$c = file_get_contents($f);
$c = str_replace('— No group —', '- No group -', $c);
$c = str_replace('— No team —', '- No team -', $c);
file_put_contents($f, $c);
echo "fixed\n";
