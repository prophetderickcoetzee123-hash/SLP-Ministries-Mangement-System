<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries', 'root', '');
foreach ($p->query("SELECT id,email,name,role,title FROM users WHERE email IN ('overseer@slpmsystem.com','training@slpmsystem.com','outreach@slpmsystem.com','care@slpmsystem.com')") as $r)
    echo implode(' | ', $r) . "\n";
