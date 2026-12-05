<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// Keep: 126 Pearly (care), 127 Bruce (hospitality), 128 Janey (admin), 129 Wayne (outreach), 191 Amy (CSV)
$remove = [122,123,124,125,130,135];
foreach ($remove as $id) {
    foreach (['lesson_papers','lesson_progress','learner_profiles','member_activities','follow_ups','attendance_records','youth_profiles','youth_team_members','finance_income','finance_expenses','gen12_group_members'] as $t) {
        try { $pdo->exec("DELETE FROM `$t` WHERE member_id=$id"); } catch (Throwable $e) {}
    }
    $pdo->exec("UPDATE members SET gen12_group_id=NULL WHERE id=$id"); // unlink from groups first
    $pdo->exec("DELETE FROM members WHERE id=$id");
    echo "removed member $id\n";
}
echo "remaining: " . $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() . "\n";
