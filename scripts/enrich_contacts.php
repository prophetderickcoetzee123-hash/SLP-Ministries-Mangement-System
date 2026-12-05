<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$file = 'C:/Users/PC/Downloads/slpm-contacts-2026-11-18.csv';
$fh = fopen($file, 'r');
$header = fgetcsv($fh);
$idx = array_flip(array_map(fn($h) => strtolower(trim($h)), $header));
$g = fn($row, $name) => isset($idx[$name]) ? trim((string)($row[$idx[$name]] ?? '')) : '';

$groups = [];
foreach ($pdo->query('SELECT id,name FROM gen12_groups') as $gr) {
    $groups[strtolower(preg_replace('/\s+/', ' ', $gr['name']))] = (int)$gr['id'];
}
$grpId = function ($raw) use ($groups) {
    if ($raw === '') return null;
    $k = strtolower(preg_replace('/\s+/', ' ', $raw));
    if (isset($groups[$k])) return $groups[$k];
    if (preg_match('/group\s*(\d+)/i', $raw, $m)) {
        foreach ($groups as $name => $id) if (str_contains($name, 'group ' . $m[1]) || str_contains($name, 'group' . $m[1])) return $id;
    }
    return null;
};
$catMap = ['established members'=>'active_member','returning visitors'=>'returning_visitor','new visitors'=>'first_time_visitor','new members'=>'new_member','inactive'=>'inactive_member'];
$statMap = ['active'=>'active','inactive'=>'inactive','deceased'=>'deceased'];
$yes = fn($v) => in_array(strtolower($v), ['yes','y','1','true'], true) ? 1 : 0;
$empty = fn($v) => ($v === '' || $v === null) ? null : $v;

$upd = $pdo->prepare("UPDATE members SET
    phone=COALESCE(?,phone), whatsapp_number=COALESCE(?,whatsapp_number), email=COALESCE(?,email),
    gender=COALESCE(?,gender), birth_date=COALESCE(?,birth_date),
    address=COALESCE(?,address), emergency_contact_name=COALESCE(?,emergency_contact_name),
    emergency_contact_phone=COALESCE(?,emergency_contact_phone),
    gen12_group_id=COALESCE(?,gen12_group_id), ministry_involvement=COALESCE(?,ministry_involvement),
    consent_whatsapp=GREATEST(consent_whatsapp,?), consent_sms=GREATEST(consent_sms,?),
    status=COALESCE(?,status), member_category=COALESCE(?,member_category),
    joined_at=COALESCE(joined_at,?)
    WHERE id=?");

$imported=0;$enriched=0;$skipped=0;$nomatch=0;
while (($row = fgetcsv($fh)) !== false) {
    $name = $g($row,'name'); if ($name==='') { $skipped++; continue; }
    $other=$g($row,'other names'); $phone=$g($row,'phone'); $email=$g($row,'email');
    $full = trim($name.' '.$other);

    // find existing member: phone match, else name/first_name match
    $mid = null;
    if ($phone!=='') $mid = $pdo->query("SELECT id FROM members WHERE phone=".$pdo->quote($phone)." LIMIT 1")->fetchColumn();
    if (!$mid) $mid = $pdo->query("SELECT id FROM members WHERE name=".$pdo->quote($full)." OR first_name=".$pdo->quote($name)." OR (first_name=".$pdo->quote($name)." AND surname=".$pdo->quote($other).") LIMIT 1")->fetchColumn();
    if (!$mid) { $nomatch++; echo "NO MATCH: $full\n"; continue; }

    $joined = $g($row,'date joined church') ?: $g($row,'date first visited');
    $upd->execute([
        $empty($phone), $empty($g($row,'whatsapp')), $empty($email),
        $empty(strtolower($g($row,'gender'))), $empty($g($row,'date of birth')),
        trim($g($row,'address').' '.$g($row,'residential area')) ?: null,
        $empty($g($row,'emergency contact name')), $empty($g($row,'emergency contact phone')),
        $grpId($g($row,'gen12 group')), $empty($g($row,'ministry involvement')),
        $yes($g($row,'consent whatsapp')), $yes($g($row,'consent sms')),
        $statMap[strtolower($g($row,'status'))] ?? null,
        $catMap[strtolower($g($row,'category'))] ?? null,
        $empty($joined),
        (int)$mid
    ]);
    $enriched++;
}
fclose($fh);
echo "enriched: $enriched | no match: $nomatch | skipped: $skipped\n";
