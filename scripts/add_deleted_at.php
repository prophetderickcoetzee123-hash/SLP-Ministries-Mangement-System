<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$cols = array_column($pdo->query('SHOW COLUMNS FROM members')->fetchAll(PDO::FETCH_ASSOC), 'Field');
if (!in_array('deleted_at', $cols, true)) {
    $pdo->exec('ALTER TABLE members ADD COLUMN deleted_at DATETIME NULL AFTER tracking_activated_at, ADD INDEX idx_deleted (deleted_at)');
    echo "added deleted_at\n";
} else {
    echo "already exists\n";
}
