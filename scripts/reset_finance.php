<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
foreach (['finance_income','finance_expenses','finance_budgets','finance_suppliers','giving_transactions'] as $t) {
    try {
        $n = $pdo->exec("DELETE FROM `$t`");
        echo "$t: deleted $n rows\n";
    } catch (Throwable $e) { echo "$t: ERR ".$e->getMessage()."\n"; }
}
// also clear auto-increment counters so numbering restarts
foreach (['finance_income','finance_expenses','finance_budgets','finance_suppliers','giving_transactions'] as $t) {
    try { $pdo->exec("ALTER TABLE `$t` AUTO_INCREMENT=1"); } catch (Throwable $e) {}
}
echo "done\n";
