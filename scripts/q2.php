<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
foreach ($pdo->query("SELECT id,member_no,name,status,deleted_at,gen12_group_id FROM members WHERE gen12_group_id IS NULL") as $r)
    echo json_encode($r), "\n";
