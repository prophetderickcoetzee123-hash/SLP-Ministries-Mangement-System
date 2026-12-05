<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->exec("UPDATE church_events SET start_time='18:30', end_time='20:30' WHERE title='Babies in Christ Training' AND recurrence='weekly'");
$pdo->exec("UPDATE church_events SET start_time='17:00', end_time='19:00' WHERE title='Youth Meeting' AND recurrence='weekly'");
echo "updated\n";
