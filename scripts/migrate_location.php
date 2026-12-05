<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$cols = array_column($pdo->query('SHOW COLUMNS FROM members')->fetchAll(PDO::FETCH_ASSOC), 'Field');
if (!in_array('country', $cols)) {
    $pdo->exec("ALTER TABLE members ADD COLUMN country VARCHAR(60) NOT NULL DEFAULT 'Namibia' AFTER address,
        ADD COLUMN region VARCHAR(60) NULL AFTER country,
        ADD COLUMN town VARCHAR(120) NULL AFTER region,
        ADD INDEX idx_location (country, region)");
    echo "columns added\n";
} else echo "already present\n";
