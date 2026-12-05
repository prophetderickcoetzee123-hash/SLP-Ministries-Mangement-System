<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4','root','');
foreach ($p->query("SELECT id,email,role,name FROM users WHERE email IN ('training@slpmsystem.com','overseer@slpmsystem.com','leadership@slpmsystem.com')") as $r) {
    echo implode(' | ', [$r['id'], $r['email'], $r['role'], $r['name']]), "\n";
}
