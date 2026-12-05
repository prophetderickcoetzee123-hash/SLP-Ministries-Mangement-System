<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4','root','');
$roles = require 'C:/xampp/htdocs/SLP Ministries Mangement System/config/roles.php';
foreach ($p->query("SELECT id,email,role,name FROM users WHERE is_active=1 ORDER BY id") as $r) {
    echo str_pad($r['id'],3), ' | ', str_pad($r['email'],32), ' | ', str_pad($r['role'],26), ' | ', ($roles[$r['role']] ?? '?? NO LABEL ??'), ' | ', $r['name'], "\n";
}
