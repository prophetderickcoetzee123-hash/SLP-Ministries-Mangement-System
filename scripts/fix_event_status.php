<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4','root','');
$p->exec("UPDATE church_events SET status='scheduled' WHERE status='' OR status IS NULL");
echo "statuses fixed: ", $p->query("SELECT COUNT(*) FROM church_events WHERE status='scheduled'")->fetchColumn(), "\n";
// show enum values
foreach ($p->query("SHOW COLUMNS FROM church_events LIKE 'status'")->fetchAll(PDO::FETCH_ASSOC) as $c) echo $c['Type'], "\n";
