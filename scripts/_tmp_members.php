<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries', 'root', '');
echo "-- member users --\n";
foreach ($p->query("SELECT u.id,u.name,u.email,u.is_active,m.member_no,lp.status AS enrolled FROM users u LEFT JOIN members m ON m.user_id=u.id LEFT JOIN learner_profiles lp ON lp.member_id=m.id WHERE u.role='member' ORDER BY u.id LIMIT 30") as $r) {
    echo json_encode($r, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
echo "-- count --\n";
echo $p->query("SELECT COUNT(*) FROM users WHERE role='member'")->fetchColumn() . PHP_EOL;
