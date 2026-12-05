<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4','root','');
$p->exec("UPDATE users SET role='youth_leader' WHERE email IN ('youthdaniel@slpmsystem.com','youthjosua@slpmsystem.com','youthester@slpmsystem.com','youthdavid@slpmsystem.com')");
echo "youth_leader accounts: ", $p->query("SELECT COUNT(*) FROM users WHERE role='youth_leader'")->fetchColumn(), "\n";
