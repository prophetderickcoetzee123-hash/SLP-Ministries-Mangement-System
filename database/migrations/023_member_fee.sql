USE slp_ministries;

-- Member fee income type + ledger account.
ALTER TABLE finance_income
    MODIFY income_type ENUM('tithe','offering','special','contribution','member_fee','other') NOT NULL;

INSERT IGNORE INTO finance_accounts (code, name, type) VALUES ('4060', 'Member Fees', 'income');
