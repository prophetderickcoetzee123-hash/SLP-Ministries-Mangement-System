<?php
// Professional accounting layer: chart of accounts, account links, journal ledger.
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// 1. Chart of accounts
$pdo->exec("CREATE TABLE IF NOT EXISTS finance_accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    type ENUM('asset','liability','equity','income','expense') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (type)
) ENGINE=InnoDB");

$coa = [
    // Assets
    ['1000','Cash on Hand','asset'], ['1010','Bank Account','asset'],
    // Liabilities
    ['2000','Accounts Payable','liability'],
    // Equity
    ['3000','Retained Fund / Opening Balance','equity'],
    // Income
    ['4000','Tithes','income'], ['4010','Offerings','income'], ['4020','Building Fund','income'],
    ['4030','Special Seeds & Thanksgiving','income'], ['4040','Other Income','income'],
    // Expenses
    ['5000','Salaries & Allowances','expense'], ['5010','Utilities','expense'],
    ['5020','Ministry Materials & Supplies','expense'], ['5030','Outreach & Evangelism','expense'],
    ['5040','Building & Maintenance','expense'], ['5050','Administration','expense'],
    ['5090','Other Expenses','expense'],
];
$st = $pdo->prepare('INSERT IGNORE INTO finance_accounts (code,name,type) VALUES (?,?,?)');
foreach ($coa as $a) $st->execute($a);

// 2. account_id on transactions
foreach (['finance_income','finance_expenses'] as $t) {
    $cols = array_column($pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC), 'Field');
    if (!in_array('account_id', $cols, true)) {
        $pdo->exec("ALTER TABLE `$t` ADD COLUMN account_id INT UNSIGNED NULL AFTER id, ADD INDEX idx_account (account_id)");
    }
}

// 3. Double-entry journal
$pdo->exec("CREATE TABLE IF NOT EXISTS finance_journal (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    txn_kind ENUM('income','expense') NOT NULL,
    txn_id INT UNSIGNED NOT NULL,
    account_id INT UNSIGNED NOT NULL,
    debit DECIMAL(12,2) NOT NULL DEFAULT 0,
    credit DECIMAL(12,2) NOT NULL DEFAULT 0,
    entry_date DATE NOT NULL,
    memo VARCHAR(255) NULL,
    status ENUM('posted','reversed') NOT NULL DEFAULT 'posted',
    reversal_of INT UNSIGNED NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_txn (txn_kind, txn_id),
    INDEX idx_account (account_id),
    INDEX idx_date (entry_date)
) ENGINE=InnoDB");

echo "finance accounting schema ready\n";
