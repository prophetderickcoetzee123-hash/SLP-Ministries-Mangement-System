<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
// members whose phone or email contain non-phone/non-email text = mis-imported
$rows = $pdo->query("SELECT id,member_no,name,first_name,surname,phone,whatsapp_number,email,gender,birth_date FROM members WHERE (phone IS NOT NULL AND phone NOT REGEXP '^[0-9+() -]+$') OR (email IS NOT NULL AND email NOT LIKE '%@%') OR (whatsapp_number IS NOT NULL AND whatsapp_number NOT REGEXP '^[0-9+() -]+$') ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
echo count($rows), " suspect rows\n";
foreach ($rows as $r) echo json_encode($r, JSON_UNESCAPED_UNICODE), "\n";
