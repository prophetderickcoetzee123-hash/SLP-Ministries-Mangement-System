<?php
$f = __DIR__ . '/../app/Views/finance/index.php';
$c = file_get_contents($f);
$anchor = "<a href=\"<?= e(url('/finance/reports')) ?>\" class=\"btn btn-gold\">Financial reports</a>";
$add = "\n        <a href=\"<?= e(url('/finance/contributions')) ?>\" class=\"btn btn-ghost\">Member Contributions</a>";
if (strpos($c, 'finance/contributions') === false) {
    $c = str_replace($anchor, $add . "\n        " . $anchor, $c);
    file_put_contents($f, $c);
    echo "button added\n";
} else { echo "already present\n"; }
