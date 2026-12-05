<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4','root','');
echo "TODAY: ", date('Y-m-d'), "\n";
foreach ($p->query("SELECT title,event_date,status,recurrence FROM church_events ORDER BY event_date LIMIT 12") as $r) {
    echo implode(' | ', [$r['title'], $r['event_date'], $r['status'], $r['recurrence']]), "\n";
}
