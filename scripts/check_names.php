<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
foreach ($pdo->query("SELECT id,member_no,name,gen12_group_id,status FROM members ORDER BY member_no DESC LIMIT 40") as $r) {
    echo $r['id'],' ',$r['member_no'],' ',$r['name'],' grp:',$r['gen12_group_id'],' ',$r['status'],"\n";
}
