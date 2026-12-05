<?php
$base = __DIR__ . '/../app/Controllers/';
$rep = function ($file, $pairs) use ($base) {
    $f = $base . $file; $c = file_get_contents($f); $miss = [];
    foreach ($pairs as $pair) { [$o, $n] = $pair;
        if (strpos($c, $o) === false) { $miss[] = substr($o, 0, 45); continue; }
        $c = str_replace($o, $n, $c);
    }
    if ($miss) { echo "$file MISS: ", implode(' | ', $miss), "\n"; return; }
    file_put_contents($f, $c); echo "$file ok\n";
};

$shapeA_from = "notifications (user_id,type,title,body,link,is_read,created_at) VALUES";
$shapeA_to   = "notifications (user_id,type,title,body,link,is_read,created_at,town) VALUES";

$rep('AcademyController.php', [
    [$shapeA_from, $shapeA_to],
    [",0,NOW())", ",0,NOW(),?)"],
    ["[\$uid, \$body, '/academy/assessment/'.\$id]);", "[\$uid, \$body, '/academy/assessment/'.\$id, Database::scalar('SELECT town FROM members WHERE id=?', [\$a['member_id']])]);"],
    ["[\$suid, \"Your Level {\$a['level_id']} test: {\$a['score']}/{\$a['total']} - \".(\$pass?'PASSED':'FAILED').'.', '/my-training']);", "[\$suid, \"Your Level {\$a['level_id']} test: {\$a['score']}/{\$a['total']} - \".(\$pass?'PASSED':'FAILED').'.', '/my-training', Database::scalar('SELECT town FROM members WHERE id=?', [\$a['member_id']])]);"],
    ["'Enrollment request','New Babies in Christ enrolment request - approve now.','/academy/enrollments',0,NOW(),?)\", [\$o['id']]);", "'Enrollment request','New Babies in Christ enrolment request - approve now.','/academy/enrollments',0,NOW(),?)\", [\$o['id'], Database::scalar('SELECT town FROM members WHERE id=?', [\$memberId])]);"],
]);

$rep('MemberPortalController.php', [
    [$shapeA_from, $shapeA_to],
    [",0,NOW())", ",0,NOW(),?)"],
    ["'/academy/learner/'.\$memberId]);", "'/academy/learner/'.\$memberId, Database::scalar('SELECT town FROM members WHERE id=?', [\$memberId])]);"],
    ["'/academy/progression-queue']);", "'/academy/progression-queue', Database::scalar('SELECT town FROM members WHERE id=?', [\$m['id']])]);"],
]);

$rep('Gen12Controller.php', [
    [$shapeA_from, $shapeA_to],
    ["'/academy/enrollments']);", "'/academy/enrollments', Database::scalar('SELECT town FROM members WHERE id=?', [\$m['id']])]);"],
]);

$shapeB_from = "INSERT INTO notifications (user_id,type,message,link) VALUES (?,?,?,?)";
$shapeB_to   = "INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,?,?,?,?)";
$shapeBq_from = "INSERT INTO notifications (user_id, type, message, link) VALUES (?,?,?,?)";
$shapeBq_to   = "INSERT INTO notifications (user_id, type, message, link, town) VALUES (?,?,?,?,?)";

$rep('FollowUpController.php', [
    [$shapeBq_from, $shapeBq_to],
    ["url('/follow-up?tab=overdue')]);", "url('/follow-up?tab=overdue'), Database::scalar('SELECT town FROM members WHERE id=?', [\$o['member_id'] ?? 0])]);"],
]);

$rep('Gen12Controller.php', [
    [$shapeB_from, $shapeB_to],
    ["url(\"/gen12-groups/\$groupId\")]);", "url(\"/gen12-groups/\$groupId\"), Database::scalar('SELECT town FROM members WHERE id=?', [(int)(\$_POST['member_id'] ?? 0)])]);"],
]);

$rep('MemberPortalController.php', [
    [$shapeB_from, $shapeB_to],
    ["url('/discipleship-training')]);", "url('/discipleship-training'), Database::scalar('SELECT town FROM members WHERE id=?', [\$memberId])]);"],
]);

foreach (['AutomationController.php','AcademyController.php'] as $af) {
    $rep($af, [
        ["INSERT INTO notifications (user_id,type,message,link) VALUES (?,?,?,?,0)", "INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,?,?,?,?,0)"],
        ["[\$u['id'],'automation',\$msg,\$link]);", "[\$u['id'],'automation',\$msg,\$link, (\$subjectType==='member' ? Database::scalar('SELECT town FROM members WHERE id=?', [\$subjectId]) : null)]);"],
    ]);
}
echo "done\n";
