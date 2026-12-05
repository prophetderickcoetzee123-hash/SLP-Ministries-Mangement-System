<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
foreach (['youth_profiles','youth_teams'] as $t) {
    echo "== $t ==\n";
    try { foreach ($pdo->query("SHOW COLUMNS FROM $t") as $c) echo $c['Field'],'|',$c['Type'],PHP_EOL; }
    catch (Throwable $e) { echo "ERR: ",$e->getMessage(),"\n"; }
}
echo "== teams ==\n";
foreach ($pdo->query('SELECT * FROM youth_teams') as $r) echo json_encode($r),"\n";
