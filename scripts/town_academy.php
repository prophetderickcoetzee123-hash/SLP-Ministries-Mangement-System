<?php
$f = __DIR__ . '/../app/Controllers/AcademyController.php';
$c = file_get_contents($f);
$c = str_replace("m.member_no, m.name AS member_name, m.gen12_group_id, g.name AS group_name", "m.member_no, m.name AS member_name, m.gen12_group_id, g.name AS group_name, m.town, m.region", $c);
file_put_contents($f, $c);

// learner detail header: show town under member line
$f2 = __DIR__ . '/../app/Views/academy/learner.php';
$c2 = file_get_contents($f2);
$anchor = "Member <?= e(\$learner['member_no'] ?? '') ?>";
if (strpos($c2, 'town') === false && strpos($c2, $anchor) !== false) {
    $c2 = str_replace($anchor, $anchor . " - <?= e(trim((\$learner['town'] ?? '') . ', ' . (\$learner['region'] ?? ''), ' ,')) ?: 'Town not set' ?>", $c2);
    file_put_contents($f2, $c2); echo "learner view ok\n";
} else echo "learner view skip\n";

// academy index: add town under member name cell - find member_name usage
$f3 = __DIR__ . '/../app/Views/academy/index.php';
$c3 = file_get_contents($f3);
if (strpos($c3, "l['town']") === false) {
    $c3 = str_replace("e(\$l['member_name'] ?? '')", "e(\$l['member_name'] ?? '') . '<br><small style=\"color:var(--text-muted)\">' . e(\$l['town'] ?? 'No town') . '</small>'", $c3);
    file_put_contents($f3, $c3); echo "index view patched\n";
} else echo "index already\n";
echo "done\n";
