<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// delete members whose name is only digits (junk test registrations)
$ids = $pdo->query("SELECT id FROM members WHERE name REGEXP '^[0-9]+$'")->fetchAll(PDO::FETCH_COLUMN);
echo "junk members: ", count($ids), "\n";
foreach ($ids as $id) {
    foreach (['lesson_papers','lesson_progress','learner_profiles','member_activities','follow_ups','attendance_records','youth_profiles','youth_team_members','finance_income','finance_expenses'] as $t) {
        try { $pdo->exec("DELETE FROM `$t` WHERE member_id=$id"); } catch (Throwable $e) {}
    }
    $pdo->exec("DELETE FROM members WHERE id=$id");
}
echo "done\n";
