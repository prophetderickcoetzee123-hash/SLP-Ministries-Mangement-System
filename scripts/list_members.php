<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
foreach ($pdo->query("SELECT m.id,m.member_no,m.name,m.status,m.member_category,m.user_id,m.joined_at,m.created_at FROM members m ORDER BY m.id") as $r)
    echo $r['id'],' ',$r['member_no'],' ',$r['name'],' | cat:',$r['member_category'],' | user:',$r['user_id'],' | joined:',$r['joined_at'],' | created:',$r['created_at'],"\n";
