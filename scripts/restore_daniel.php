<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->exec("UPDATE members SET deleted_at=NULL, account_status='active' WHERE id=125");
echo "Daniel Nangolo restored\n";
