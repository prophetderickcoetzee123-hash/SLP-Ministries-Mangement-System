<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4','root','');
foreach (['church_attendance','ministry_attendance','visitors','follow_ups','giving_transactions','church_events','learner_profiles','academy_certificates','academy_levels','lesson_progress','academy_lessons','leadership_lanes','gen12_groups','youth_profiles'] as $t) {
    echo "== $t: ";
    try { echo implode(',', array_column($p->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC), 'Field')); }
    catch (Throwable $e) { echo 'MISSING'; }
    echo "\n";
}
