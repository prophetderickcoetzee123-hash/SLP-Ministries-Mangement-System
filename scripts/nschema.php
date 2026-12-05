<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4','root','');
foreach (['notifications','notification_prefs'] as $t) {
    echo "== $t: ";
    try { echo implode(',', array_column($p->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC),'Field')); }
    catch (Throwable $e) { echo 'MISSING'; }
    echo "\n";
}
