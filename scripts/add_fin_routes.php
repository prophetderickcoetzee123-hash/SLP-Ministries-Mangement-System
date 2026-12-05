<?php
$f = __DIR__ . '/../index.php';
$c = file_get_contents($f);
$anchor = "\$router->get('/finance/ledger',            [new App\\Controllers\\FinanceController(), 'ledger']);";
$add = "\n\$router->get('/finance/contributions',     [new App\\Controllers\\FinanceController(), 'contributions']);\n\$router->get('/finance/contributions/{id}',[new App\\Controllers\\FinanceController(), 'contributionStatement']);";
if (strpos($c, 'finance/contributions') === false) {
    $c = str_replace($anchor, $anchor . $add, $c);
    file_put_contents($f, $c);
    echo "routes added\n";
} else { echo "already present\n"; }
