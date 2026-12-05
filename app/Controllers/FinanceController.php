<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class FinanceController
{
    /** Data entry: finance team + leadership. Approval: overseer + main leadership only. */
    private static function canEnter(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','finance_team'], true);
    }
    private static function canApprove(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership'], true);
    }
    private static function canView(): bool
    {
        return in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','finance_team'], true);
    }

    /** Payment method → balance-sheet account code. */
    private static function assetAccountFor(string $method): string
    {
        return $method === 'cash' ? '1000' : '1010'; // cash→Cash on Hand, everything else→Bank Account
    }

    private static function accountId(string $code): ?int
    {
        $id = Database::scalar('SELECT id FROM finance_accounts WHERE code=? AND is_active=1', [$code]);
        return $id ? (int) $id : null;
    }

    /** Post double-entry journal rows for an approved transaction. */
    private static function postJournal(string $kind, int $txnId, float $amount, string $date, string $memo, ?int $accountId): void
    {
        $cashCode = self::assetAccountFor((string) (Database::scalar(
            $kind === 'income' ? 'SELECT method FROM finance_income WHERE id=?' : 'SELECT method FROM finance_expenses WHERE id=?',
            [$txnId]
        ) ?? 'bank'));
        $cashId = self::accountId($cashCode);
        $otherId = $accountId ?? self::accountId($kind === 'income' ? '4040' : '5090');
        if (!$cashId || !$otherId) return;

        if ($kind === 'income') {
            // Dr Cash/Bank, Cr Income account
            self::jrow('income', $txnId, $cashId, $amount, 0, $date, $memo);
            self::jrow('income', $txnId, $otherId, 0, $amount, $date, $memo);
        } else {
            // Dr Expense account, Cr Cash/Bank
            self::jrow('expense', $txnId, $otherId, $amount, 0, $date, $memo);
            self::jrow('expense', $txnId, $cashId, 0, $amount, $date, $memo);
        }
    }

    private static function jrow(string $kind, int $txnId, int $accountId, float $dr, float $cr, string $date, string $memo): void
    {
        Database::run(
            'INSERT INTO finance_journal (txn_kind,txn_id,account_id,debit,credit,entry_date,memo,created_by) VALUES (?,?,?,?,?,?,?,?)',
            [$kind, $txnId, $accountId, $dr, $cr, $date, $memo, Auth::user()['id'] ?? null]
        );
    }

    /** Reverse journal: mark originals reversed + post mirror entries. */
    private static function reverseJournal(string $kind, int $txnId): void
    {
        $rows = Database::all(
            "SELECT * FROM finance_journal WHERE txn_kind=? AND txn_id=? AND status='posted'",
            [$kind, $txnId]
        );
        if (!$rows) return;
        foreach ($rows as $r) {
            Database::run("UPDATE finance_journal SET status='reversed' WHERE id=?", [$r['id']]);
            Database::run(
                "INSERT INTO finance_journal (txn_kind,txn_id,account_id,debit,credit,entry_date,memo,status,reversal_of,created_by)
                 VALUES (?,?,?,?,?,?,'posted',?,?)",
                [$kind, $txnId, $r['account_id'], $r['credit'], $r['debit'], $r['entry_date'], 'REVERSAL: ' . ($r['memo'] ?? ''), $r['id'], Auth::user()['id'] ?? null]
            );
        }
    }

    public function index(): void
    {
        Auth::require('finance');
        if (!self::canView()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Finance restricted to authorised personnel'],'app'); exit; }

        $month = preg_match('/^\d{4}-\d{2}$/',(string)($_GET['month']??'')) ? $_GET['month'] : date('Y-m');
        $ym = $month . '-01';
        $yStart = date('Y') . '-01-01';
        $yEnd = date('Y') . '-12-31';

        $stats=[
            'income_month'=>(float)Database::scalar("SELECT COALESCE(SUM(amount),0) FROM finance_income WHERE status='approved' AND income_date>=? AND income_date<?",[$ym,date('Y-m-t',strtotime($ym))]),
            'expense_month'=>(float)Database::scalar("SELECT COALESCE(SUM(amount),0) FROM finance_expenses WHERE status='approved' AND expense_date>=? AND expense_date<?",[$ym,date('Y-m-t',strtotime($ym))]),
            'income_ytd'=>(float)Database::scalar("SELECT COALESCE(SUM(amount),0) FROM finance_income WHERE status='approved' AND income_date BETWEEN ? AND ?",[$yStart,$yEnd]),
            'expense_ytd'=>(float)Database::scalar("SELECT COALESCE(SUM(amount),0) FROM finance_expenses WHERE status='approved' AND expense_date BETWEEN ? AND ?",[$yStart,$yEnd]),
            'pending_income'=>(int)Database::scalar("SELECT COUNT(*) FROM finance_income WHERE status='pending'"),
            'pending_expense'=>(int)Database::scalar("SELECT COUNT(*) FROM finance_expenses WHERE status='pending'"),
            'cash_pos'=>(float)Database::scalar("SELECT COALESCE(SUM(debit-credit),0) FROM finance_journal j JOIN finance_accounts a ON a.id=j.account_id WHERE a.type='asset' AND j.status='posted'"),
        ];
        $stats['net_month']=$stats['income_month']-$stats['expense_month'];
        $stats['net_ytd']=$stats['income_ytd']-$stats['expense_ytd'];

        $charts=[
            'monthly'=>Database::all("SELECT m.ym AS label, COALESCE(i.amt,0) AS income, COALESCE(e.amt,0) AS expense FROM (
                SELECT DISTINCT DATE_FORMAT(d,'%Y-%m') ym FROM (
                    SELECT income_date d FROM finance_income UNION SELECT expense_date FROM finance_expenses) x
            ) m LEFT JOIN (SELECT DATE_FORMAT(income_date,'%Y-%m') ym,SUM(amount) amt FROM finance_income WHERE status='approved' GROUP BY ym) i ON i.ym=m.ym
            LEFT JOIN (SELECT DATE_FORMAT(expense_date,'%Y-%m') ym,SUM(amount) amt FROM finance_expenses WHERE status='approved' GROUP BY ym) e ON e.ym=m.ym ORDER BY m.ym DESC LIMIT 12"),
            'income_acct'=>Database::all("SELECT a.name AS label, SUM(i.amount) AS total FROM finance_income i JOIN finance_accounts a ON a.id=i.account_id WHERE i.status='approved' GROUP BY a.id,a.name"),
            'expense_acct'=>Database::all("SELECT a.name AS label, SUM(e.amount) AS total FROM finance_expenses e JOIN finance_accounts a ON a.id=e.account_id WHERE e.status='approved' GROUP BY a.id,a.name ORDER BY total DESC LIMIT 8"),
            'budget'=>Database::all("SELECT b.category, b.amount AS budget, COALESCE(SUM(e.amount),0) AS actual FROM finance_budgets b LEFT JOIN finance_expenses e ON e.category=b.category AND e.status='approved' AND DATE_FORMAT(e.expense_date,'%Y-%m')=b.budget_month WHERE b.budget_month=? GROUP BY b.id,b.category,b.amount",[$month]),
            'methods'=>Database::all("SELECT method AS label, SUM(amount) AS total FROM finance_income WHERE status='approved' GROUP BY method"),
        ];

        $incomeAccounts = Database::all("SELECT id,code,name FROM finance_accounts WHERE type='income' AND is_active=1 ORDER BY code");
        $expenseAccounts = Database::all("SELECT id,code,name FROM finance_accounts WHERE type='expense' AND is_active=1 ORDER BY code");

        (new View())->render('finance/index',[
            'title'=>'Church Finance','month'=>$month,'stats'=>$stats,'charts'=>$charts,
            'incomeAccounts'=>$incomeAccounts,'expenseAccounts'=>$expenseAccounts,
            'income'=>Database::all('SELECT i.*, a.name AS account_name, m.name AS member_name, u.name AS recorder FROM finance_income i LEFT JOIN finance_accounts a ON a.id=i.account_id LEFT JOIN members m ON m.id=i.member_id LEFT JOIN users u ON u.id=i.recorded_by ORDER BY i.income_date DESC, i.id DESC LIMIT 60'),
            'expenses'=>Database::all('SELECT e.*, a.name AS account_name, s.name AS supplier, u.name AS recorder FROM finance_expenses e LEFT JOIN finance_accounts a ON a.id=e.account_id LEFT JOIN finance_suppliers s ON s.id=e.supplier_id LEFT JOIN users u ON u.id=e.recorded_by ORDER BY e.expense_date DESC, e.id DESC LIMIT 60'),
            'suppliers'=>Database::all('SELECT * FROM finance_suppliers WHERE is_active=1 ORDER BY name'),
            'budgets'=>Database::all('SELECT * FROM finance_budgets ORDER BY budget_month DESC, category LIMIT 40'),
            'members'=>Database::all("SELECT id,member_no,name FROM members WHERE status='active' AND deleted_at IS NULL ORDER BY name LIMIT 500"),
            'canEnter'=>self::canEnter(),'canApprove'=>self::canApprove(),
            'finCharts'=>$charts,
        ],'app');
    }

    public function saveIncome(): void
    {
        Auth::require('finance'); if(!self::canEnter()){http_response_code(403);exit;}
        $amount=(float)($_POST['amount']??0);
        $type=in_array($_POST['income_type']??'',['tithe','offering','special','contribution','member_fee','other'],true)?$_POST['income_type']:'other';
        $acctId=(int)($_POST['account_id']??0);
        // Default account by type when none chosen.
        if(!$acctId) $acctId=(int)(self::accountId(['tithe'=>'4000','offering'=>'4010','special'=>'4030','contribution'=>'4050','member_fee'=>'4060'][$type]??'4040') ?? 0);
        if($amount>0){
            $receipt='RCP-'.date('Ymd').'-'.strtoupper(substr(md5(uniqid()),0,6));
            Database::run('INSERT INTO finance_income (income_type,account_id,amount,member_id,giver_name,method,income_date,reference,notes,receipt_no,status,recorded_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$type,$acctId?:null,$amount,(int)($_POST['member_id']??0)?:null,trim((string)($_POST['giver_name']??''))?:null,
                 in_array($_POST['method']??'',['cash','bank','mobile','card','ewallet','blue_wallet','easy_wallet','green_wallet','other'],true)?$_POST['method']:'cash',
                 trim((string)($_POST['income_date']??''))?:date('Y-m-d'),trim((string)($_POST['reference']??''))?:null,
                 trim((string)($_POST['notes']??''))?:null,$receipt,self::canApprove()?'approved':'pending',Auth::user()['id']??null]);
            $txnId=(int)Database::scalar('SELECT LAST_INSERT_ID()');
            if(self::canApprove()) self::postJournal('income',$txnId,$amount,date('Y-m-d'),"Income {$receipt}",$acctId?:null);
            Audit::log('finance_income','finance',"Income {$type} NAD {$amount} {$receipt}");flash('success','Income recorded.');
        }
        header('Location:'.url('/finance'));exit;
    }

    public function saveExpense(): void
    {
        Auth::require('finance'); if(!self::canEnter()){http_response_code(403);exit;}
        $amount=(float)($_POST['amount']??0);
        $cat=trim((string)($_POST['category']??''));
        $desc=trim((string)($_POST['description']??''));
        $acctId=(int)($_POST['account_id']??0) ?: (int)(self::accountId('5090') ?? 0);
        if($amount>0&&$cat&&$desc){
            $receipt='EXP-'.date('Ymd').'-'.strtoupper(substr(md5(uniqid()),0,6));
            Database::run('INSERT INTO finance_expenses (category,account_id,description,amount,supplier_id,expense_date,method,reference,receipt_no,status,recorded_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$cat,$acctId?:null,$desc,$amount,(int)($_POST['supplier_id']??0)?:null,trim((string)($_POST['expense_date']??''))?:date('Y-m-d'),
                 in_array($_POST['method']??'',['cash','bank','mobile','card','ewallet','blue_wallet','easy_wallet','green_wallet','other'],true)?$_POST['method']:'bank',
                 trim((string)($_POST['reference']??''))?:null,$receipt,self::canApprove()?'approved':'pending',Auth::user()['id']??null]);
            $txnId=(int)Database::scalar('SELECT LAST_INSERT_ID()');
            if(self::canApprove()) self::postJournal('expense',$txnId,$amount,date('Y-m-d'),"Expense {$receipt}: {$desc}",$acctId?:null);
            Audit::log('finance_expense','finance',"Expense {$cat} NAD {$amount} {$receipt}");flash('success','Expense recorded.');
        }
        header('Location:'.url('/finance'));exit;
    }

    public function approve(int $id): void
    {
        Auth::require('finance'); if(!self::canApprove()){http_response_code(403);exit;}
        $tbl=in_array($_POST['kind']??'',['income','expense'],true)?$_POST['kind']:'income';
        $t=$tbl==='income'?'finance_income':'finance_expenses';
        $row=Database::one("SELECT * FROM {$t} WHERE id=? AND status='pending'",[$id]);
        if($row){
            Database::run("UPDATE {$t} SET status='approved',approved_by=?,approved_at=NOW() WHERE id=?",[Auth::user()['id']??null,$id]);
            $acctId=$row['account_id']?null:(int)($row['account_id']??0);
            self::postJournal($tbl,$id,(float)$row['amount'],$tbl==='income'?$row['income_date']:$row['expense_date'],"Approved {$tbl} #{$id}",$acctId);
        }
        Audit::log('finance_approved','finance',"{$tbl} #{$id} approved");flash('success','Approved.');
        header('Location:'.url('/finance'));exit;
    }

    /** Reversal - never delete; mark reversed + audit + reversing journal. */
    public function reverse(int $id): void
    {
        Auth::require('finance'); if(!self::canApprove()){http_response_code(403);exit;}
        $tbl=in_array($_POST['kind']??'',['income','expense'],true)?$_POST['kind']:'income';
        $t=$tbl==='income'?'finance_income':'finance_expenses';
        $row=Database::one("SELECT status FROM {$t} WHERE id=?",[$id]);
        if($row && in_array($row['status'],['pending','approved'],true)){
            Database::run("UPDATE {$t} SET status='reversed',reversal_of=id WHERE id=?",[$id]);
            self::reverseJournal($tbl,$id);
        }
        Audit::log('finance_reversed','finance',"{$tbl} #{$id} reversed");flash('success','Transaction reversed (audit trail preserved).');
        header('Location:'.url('/finance'));exit;
    }

    public function saveSupplier(): void
    {
        Auth::require('finance'); if(!self::canEnter()){http_response_code(403);exit;}
        $name=trim((string)($_POST['name']??''));
        if($name!==''){Database::run('INSERT INTO finance_suppliers (name,contact,phone,email,category) VALUES (?,?,?,?,?)',[$name,trim((string)($_POST['contact']??''))?:null,trim((string)($_POST['phone']??''))?:null,trim((string)($_POST['email']??''))?:null,trim((string)($_POST['category']??''))?:null]);Audit::log('finance_supplier','finance',"Supplier '{$name}'");flash('success','Supplier added.');}
        header('Location:'.url('/finance'));exit;
    }

    public function saveBudget(): void
    {
        Auth::require('finance'); if(!self::canApprove()){http_response_code(403);exit;}
        $cat=trim((string)($_POST['category']??''));$month=trim((string)($_POST['budget_month']??''));$amount=(float)($_POST['amount']??0);
        if($cat&&preg_match('/^\d{4}-\d{2}$/',$month)&&$amount>0){
            Database::run('INSERT INTO finance_budgets (category,budget_month,amount,notes,created_by) VALUES (?,?,?,?,?)
                ON DUPLICATE KEY UPDATE amount=VALUES(amount),notes=VALUES(notes)',[$cat,$month,$amount,trim((string)($_POST['notes']??''))?:null,Auth::user()['id']??null]);
            Audit::log('finance_budget','finance',"Budget {$cat} {$month} NAD {$amount}");flash('success','Budget saved.');
        }
        header('Location:'.url('/finance'));exit;
    }

    /** Member contributions - per-member giving ledger. */
    public function contributions(): void
    {
        Auth::require('finance'); if(!self::canView()){http_response_code(403);exit;}

        $q=trim((string)($_GET['q']??''));
        $where="i.status='approved'";
        $params=[];
        if($q!==''){$where.=" AND (m.name LIKE ? OR m.member_no LIKE ?)";array_push($params,"%{$q}%","%{$q}%");}

        $members=Database::all("SELECT m.id,m.member_no,m.name,
            COUNT(i.id) AS txns,
            COALESCE(SUM(i.amount),0) AS total,
            COALESCE(SUM(CASE WHEN i.income_type='tithe' THEN i.amount END),0) AS tithes,
            COALESCE(SUM(CASE WHEN i.income_type='offering' THEN i.amount END),0) AS offerings,
            MAX(i.income_date) AS last_date
            FROM members m JOIN finance_income i ON i.member_id=m.id AND {$where} AND m.deleted_at IS NULL
            GROUP BY m.id ORDER BY total DESC LIMIT 300",$params);

        (new View())->render('finance/contributions',[
            'title'=>'Member Contributions','members'=>$members,'q'=>$q,
        ],'app');
    }

    /** Single member contribution statement. */
    public function contributionStatement(int $id): void
    {
        Auth::require('finance'); if(!self::canView()){http_response_code(403);exit;}
        $member=Database::one("SELECT id,member_no,name,phone,email FROM members WHERE id=? AND deleted_at IS NULL",[$id]);
        if(!$member){http_response_code(404);exit;}

        $rows=Database::all("SELECT i.*,a.name AS account_name,u.name AS recorder FROM finance_income i
            LEFT JOIN finance_accounts a ON a.id=i.account_id LEFT JOIN users u ON u.id=i.recorded_by
            WHERE i.member_id=? ORDER BY i.income_date DESC,i.id DESC",[$id]);
        $totals=['all'=>0.0,'tithe'=>0.0,'offering'=>0.0,'special'=>0.0,'other'=>0.0];
        foreach($rows as $r){if($r['status']==='approved'){$totals['all']+=$r['amount'];$totals[$r['income_type']]=($totals[$r['income_type']]??0)+$r['amount'];}}

        (new View())->render('finance/statement',[
            'title'=>'Contribution Statement - '.$member['name'],'member'=>$member,'rows'=>$rows,'totals'=>$totals,
        ],'app');
    }

    /** General ledger - chart of accounts with debit/credit/balance for a period. */
    public function ledger(): void
    {
        Auth::require('finance'); if(!self::canView()){http_response_code(403);exit;}
        $from=preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($_GET['from']??''))?$_GET['from']:date('Y-01-01');
        $to=preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)($_GET['to']??''))?$_GET['to']:date('Y-m-d');

        $accounts=Database::all("SELECT a.*,
            COALESCE(SUM(j.debit),0) AS debits, COALESCE(SUM(j.credit),0) AS credits
            FROM finance_accounts a
            LEFT JOIN finance_journal j ON j.account_id=a.id AND j.status='posted' AND j.entry_date BETWEEN ? AND ?
            WHERE a.is_active=1
            GROUP BY a.id ORDER BY a.code",[$from,$to]);

        // Normal balances: assets/expenses debit-nature; liabilities/equity/income credit-nature.
        foreach($accounts as &$a){
            $a['balance']=in_array($a['type'],['asset','expense'],true)
                ? $a['debits']-$a['credits'] : $a['credits']-$a['debits'];
        }
        unset($a);

        $totals=['debit'=>0.0,'credit'=>0.0];
        foreach($accounts as $a){$totals['debit']+=$a['debits'];$totals['credit']+=$a['credits'];}

        (new View())->render('finance/ledger',[
            'title'=>'General Ledger','accounts'=>$accounts,'totals'=>$totals,'from'=>$from,'to'=>$to,
            'journal'=>Database::all("SELECT j.*, a.code AS acct_code, a.name AS acct_name, u.name AS by_name
                FROM finance_journal j JOIN finance_accounts a ON a.id=j.account_id
                LEFT JOIN users u ON u.id=j.created_by
                WHERE j.entry_date BETWEEN ? AND ? ORDER BY j.entry_date DESC, j.id DESC LIMIT 200",[$from,$to]),
        ],'app');
    }

    public function reports(): void
    {
        Auth::require('finance'); if(!self::canView()){http_response_code(403);exit;}
        $period=(string)($_GET['period']??'month');
        $range=match($period){'day'=>[date('Y-m-d'),date('Y-m-d')],'week'=>[date('Y-m-d',strtotime('-6 days')),date('Y-m-d')],'year'=>[date('Y-01-01'),date('Y-12-31')],default=>[date('Y-m-01'),date('Y-m-t')]};

        // Income statement: revenue accounts vs expense accounts.
        $incomeStmt=Database::all("SELECT a.code,a.name,SUM(CASE WHEN j.debit>0 THEN j.debit ELSE 0 END)-SUM(CASE WHEN j.credit>0 THEN j.credit ELSE 0 END) AS net FROM finance_accounts a JOIN finance_journal j ON j.account_id=a.id AND j.status='posted' WHERE a.type='income' AND j.entry_date BETWEEN ? AND ? GROUP BY a.id ORDER BY a.code",[$range[0],$range[1]]);
        $expStmt=Database::all("SELECT a.code,a.name,SUM(j.debit)-SUM(j.credit) AS net FROM finance_accounts a JOIN finance_journal j ON j.account_id=a.id AND j.status='posted' WHERE a.type='expense' AND j.entry_date BETWEEN ? AND ? GROUP BY a.id ORDER BY net DESC",[$range[0],$range[1]]);
        // For income accounts net is credit-debit:
        foreach($incomeStmt as &$r){$r['net']=-$r['net'];} unset($r);

        $totIncome=array_sum(array_column($incomeStmt,'net'));
        $totExpense=array_sum(array_column($expStmt,'net'));

        // Cashbook: movements by payment method.
        $cashbook=Database::all("SELECT 'income' AS kind, method, SUM(amount) AS total, COUNT(*) AS txns FROM finance_income WHERE status='approved' AND income_date BETWEEN ? AND ? GROUP BY method UNION ALL SELECT 'expense', method, SUM(amount), COUNT(*) FROM finance_expenses WHERE status='approved' AND expense_date BETWEEN ? AND ? GROUP BY method",[$range[0],$range[1],$range[0],$range[1]]);

        (new View())->render('finance/reports',[
            'title'=>'Financial Reports','period'=>$period,'range'=>$range,
            'incomeStmt'=>$incomeStmt,'expStmt'=>$expStmt,'totIncome'=>$totIncome,'totExpense'=>$totExpense,'surplus'=>$totIncome-$totExpense,
            'cashbook'=>$cashbook,
            'income'=>Database::all('SELECT i.income_type, SUM(i.amount) AS total, COUNT(*) AS txns FROM finance_income i WHERE i.status="approved" AND i.income_date BETWEEN ? AND ? GROUP BY i.income_type',[$range[0],$range[1]]),
            'expenses'=>Database::all('SELECT e.category, SUM(e.amount) AS total, COUNT(*) AS txns FROM finance_expenses e WHERE e.status="approved" AND e.expense_date BETWEEN ? AND ? GROUP BY e.category ORDER BY total DESC',[$range[0],$range[1]]),
            'transactions'=>Database::all('SELECT "income" AS kind, income_type AS category, amount, income_date AS tdate, receipt_no, status FROM finance_income WHERE income_date BETWEEN ? AND ? UNION ALL SELECT "expense", category, amount, expense_date, receipt_no, status FROM finance_expenses WHERE expense_date BETWEEN ? AND ? ORDER BY tdate DESC LIMIT 200',[$range[0],$range[1],$range[0],$range[1]]),
            'periods'=>['day'=>'Daily','week'=>'Weekly','month'=>'Monthly','year'=>'Annual'],
        ],'app');
    }
}
