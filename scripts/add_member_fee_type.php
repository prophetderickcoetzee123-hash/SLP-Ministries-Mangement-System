<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// widen income_type enum to include 'member_fee'
$pdo->exec("ALTER TABLE finance_income MODIFY income_type ENUM('tithe','offering','special','contribution','member_fee','other') NOT NULL");
// member fee ledger account
$pdo->exec("INSERT IGNORE INTO finance_accounts (code,name,type) VALUES ('4060','Member Fees','income')");
echo "done\n";
