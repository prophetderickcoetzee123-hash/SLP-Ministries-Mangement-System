<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// widen income_type enum to include 'contribution'
$pdo->exec("ALTER TABLE finance_income MODIFY income_type ENUM('tithe','offering','special','contribution','other') NOT NULL");
// contribution ledger account
$pdo->exec("INSERT IGNORE INTO finance_accounts (code,name,type) VALUES ('4050','Member Contributions','income')");
echo "done\n";
