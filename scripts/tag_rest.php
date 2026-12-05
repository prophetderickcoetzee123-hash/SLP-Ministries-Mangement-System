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
// AutomationController: (user_id,type,message,link,is_read) shape
$rep('AutomationController.php', [
    ["INSERT INTO notifications (user_id,type,message,link,is_read) VALUES (?,?,?,?,0)", "INSERT INTO notifications (user_id,type,message,link,is_read,town) VALUES (?,?,?,?,0,?)"],
    ["[\$u['id'],'automation',\$msg,\$link]);", "[\$u['id'],'automation',\$msg,\$link, (\$subjectType==='member' ? Database::scalar('SELECT town FROM members WHERE id=?', [\$subjectId]) : null)]);"],
]);
// AcademyController automation runner: (user_id,type,message,link) VALUES (?,?,?,?,0)
$rep('AcademyController.php', [
    ["INSERT INTO notifications (user_id,type,message,link) VALUES (?,?,?,?,0)", "INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,?,?,?,?,0)"],
    ["[\$u['id'],'automation',\$msg,\$link]);", "[\$u['id'],'automation',\$msg,\$link, (\$subjectType==='member' ? Database::scalar('SELECT town FROM members WHERE id=?', [\$subjectId]) : null)]);"],
]);
// MemberPortalController training rec: (user_id,type,message,link) VALUES (?,?,?,?)
$rep('MemberPortalController.php', [
    ["INSERT INTO notifications (user_id,type,message,link) VALUES (?,?,?,?)", "INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,?,?,?,?)"],
    ["url('/discipleship-training')]);", "url('/discipleship-training'), Database::scalar('SELECT town FROM members WHERE id=?', [\$memberId])]);"],
]);
echo "done\n";
