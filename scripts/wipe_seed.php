<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// 1. Junk test members SLP-0151..0183 (names "4".."36") + fake-name student members SLP-0136..0150
$pdo->exec("DELETE FROM members WHERE member_no LIKE 'SLP-01%' AND CAST(SUBSTRING(member_no,5) AS UNSIGNED) BETWEEN 136 AND 183");
echo "junk+student members deleted\n";

// 2. Duplicate staff member records (keep the ones linked to user accounts)
foreach ([124,130] as $id) {
    $uid = $pdo->query("SELECT user_id FROM members WHERE id=$id")->fetchColumn();
    if (!$uid) { $pdo->exec("DELETE FROM members WHERE id=$id"); echo "dupe member $id deleted\n"; }
    else echo "member $id kept (linked to user $uid)\n";
}

// 3. Student login accounts (role=member, fake people)
$n = $pdo->exec("DELETE FROM users WHERE role='member'");
echo "student users deleted: $n\n";

// 4. All transactional / seed data → 0
$tables = [
    'youth_profiles','youth_team_members','youth_visitors','ss_children',
    'outreach_activities','attendance_records','attendance_sessions','ministry_attendance',
    'lane_tasks','member_activities','automation_runs','audit_log','login_attempts',
    'follow_ups','visitors','gen12_reports','weekly_reports','notifications',
    'messages','comm_messages','documents','church_events','pastoral_notes','pastoral_sessions',
    'sunday_school_attendance','discipleship_progress','leadership_actions','academy_activity',
    'lesson_progress','lesson_papers','academy_assessments','academy_certificates',
    'academy_progressions','learner_profiles','giving_transactions',
    'finance_income','finance_expenses','finance_journal','finance_budgets',
];
foreach ($tables as $t) {
    try { $c = $pdo->exec("DELETE FROM `$t`"); echo str_pad($t,30), "cleared ($c)\n"; }
    catch (Throwable $e) { echo str_pad($t,30), "skip: ", substr($e->getMessage(),0,60), "\n"; }
}

// 5. Reset seeded dashboard metrics on lanes
$pdo->exec("UPDATE leadership_lanes SET current_pct=0, pending_issues=0, status='pending'");
echo "lanes reset\n";

// 6. Auto-increment reset for wiped tables
foreach ($tables as $t) { try { $pdo->exec("ALTER TABLE `$t` AUTO_INCREMENT=1"); } catch (Throwable $e) {} }
echo "done\n";
