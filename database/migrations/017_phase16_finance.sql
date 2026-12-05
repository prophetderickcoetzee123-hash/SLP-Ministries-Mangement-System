USE slp_ministries;

-- Income: tithes, offerings, special contributions, other.
CREATE TABLE IF NOT EXISTS finance_income (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    income_type ENUM('tithe','offering','special','other') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    member_id INT UNSIGNED NULL,
    giver_name VARCHAR(160) NULL,
    method ENUM('cash','bank','mobile','card','other') NOT NULL DEFAULT 'cash',
    income_date DATE NOT NULL,
    reference VARCHAR(120) NULL,
    notes TEXT NULL,
    receipt_no VARCHAR(40) NULL,
    status ENUM('pending','approved','reversed') NOT NULL DEFAULT 'pending',
    reversal_of INT UNSIGNED NULL,
    recorded_by INT UNSIGNED NULL,
    approved_by INT UNSIGNED NULL,
    approved_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (income_date),
    INDEX idx_status (status),
    INDEX idx_member (member_id)
) ENGINE=InnoDB;

-- Expenditure.
CREATE TABLE IF NOT EXISTS finance_expenses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(80) NOT NULL,
    description VARCHAR(255) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    supplier_id INT UNSIGNED NULL,
    expense_date DATE NOT NULL,
    method ENUM('cash','bank','mobile','card','other') NOT NULL DEFAULT 'bank',
    reference VARCHAR(120) NULL,
    receipt_no VARCHAR(40) NULL,
    status ENUM('pending','approved','reversed') NOT NULL DEFAULT 'pending',
    reversal_of INT UNSIGNED NULL,
    recorded_by INT UNSIGNED NULL,
    approved_by INT UNSIGNED NULL,
    approved_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (expense_date),
    INDEX idx_status (status),
    INDEX idx_category (category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS finance_suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    contact VARCHAR(160) NULL,
    phone VARCHAR(60) NULL,
    email VARCHAR(160) NULL,
    category VARCHAR(80) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Budgets per category per month.
CREATE TABLE IF NOT EXISTS finance_budgets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category VARCHAR(80) NOT NULL,
    budget_month CHAR(7) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    notes VARCHAR(255) NULL,
    created_by INT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_budget (category, budget_month)
) ENGINE=InnoDB;
