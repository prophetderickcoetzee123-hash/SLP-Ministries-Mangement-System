<?php
$f = __DIR__ . '/../app/Controllers/DashboardController.php';
$c = file_get_contents($f);
$a = "if (\$town !== '') { \$this->townDashboard(\$town); return; }";
$n = "\$_SESSION['active_town'] = \$town !== '' ? \$town : null;\n        if (\$town !== '') { \$this->townDashboard(\$town); return; }";
if (strpos($c, $a) !== false) { $c = str_replace($a, $n, $c); file_put_contents($f, $c); echo "ok\n"; } else echo "miss\n";
