<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
echo "== members by category ==\n";
foreach ($pdo->query("SELECT member_category, COUNT(*) c FROM members GROUP BY member_category") as $r) echo str_pad($r['member_category'],30),$r['c'],"\n";
echo "== members ==\n";
foreach ($pdo->query("SELECT id,member_no,name,status,member_category FROM members ORDER BY id") as $r) echo $r['id'],' ',$r['member_no'],' ',$r['name'],' [',$r['status'],'] ',$r['member_category'],"\n";
echo "== users by role ==\n";
foreach ($pdo->query("SELECT role, COUNT(*) c FROM users GROUP BY role") as $r) echo str_pad($r['role'],30),$r['c'],"\n";
