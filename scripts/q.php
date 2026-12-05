<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
echo 'ungrouped active: ' . $pdo->query("SELECT COUNT(*) FROM members WHERE gen12_group_id IS NULL AND status='active' AND deleted_at IS NULL")->fetchColumn() . "\n";
echo 'total members: ' . $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() . "\n";
foreach ($pdo->query("SELECT member_no,name,gen12_group_id FROM members ORDER BY member_no") as $r) echo $r['member_no'], ' ', $r['name'], ' grp:', ($r['gen12_group_id'] ?? 'NULL'), "\n";
