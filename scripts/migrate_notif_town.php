<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$cols = array_column($pdo->query('SHOW COLUMNS FROM notifications')->fetchAll(PDO::FETCH_ASSOC), 'Field');
if (!in_array('town', $cols)) {
    $pdo->exec("ALTER TABLE notifications ADD COLUMN town VARCHAR(120) NULL AFTER link, ADD INDEX idx_town (town)");
    echo "town column added\n";
} else echo "present\n";
