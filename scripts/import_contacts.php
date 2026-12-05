<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$file = 'C:/Users/PC/Downloads/slpm-contacts-2026-11-18.csv';
$fh = fopen($file, 'r');
$header = fgetcsv($fh);
$idx = array_flip(array_map(fn($h) => strtolower(trim($h)), $header));
$g = fn($row, $name) => isset($idx[$name]) ? trim((string)($row[$idx[$name]] ?? '')) : '';

// gen12 group lookup (fuzzy: "GEN12 Group 3" or "Group 3")
$groups = [];
foreach ($pdo->query('SELECT id,name FROM gen12_groups') as $gr) {
    $groups[strtolower(preg_replace('/\s+/', ' ', $gr['name']))] = (int)$gr['id'];
}
$grpId = function ($raw) use ($groups) {
    if ($raw === '') return null;
    $k = strtolower(preg_replace('/\s+/', ' ', $raw));
    if (isset($groups[$k])) return $groups[$k];
    // try "group N" match
    if (preg_match('/group\s*(\d+)/i', $raw, $m)) {
        foreach ($groups as $name => $id) if (str_contains($name, 'group ' . $m[1]) || str_contains($name, 'group' . $m[1])) return $id;
    }
    return null;
};

$catMap = [
    'established members' => 'active_member',
    'returning visitors' => 'returning_visitor',
    'new visitors' => 'first_time_visitor',
    'new members' => 'new_member',
    'inactive' => 'inactive_member',
];
$statMap = ['active' => 'active', 'inactive' => 'inactive', 'deceased' => 'deceased'];
$yes = fn($v) => in_array(strtolower($v), ['yes', 'y', '1', 'true'], true) ? 1 : 0;
$empty = fn($v) => ($v === '' || $v === null) ? null : $v;
$nextNo = function () use ($pdo) {
    $n = (int)$pdo->query("SELECT COUNT(*) FROM members")->fetchColumn() + 1;
    return 'SLP-' . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
};

$ins = $pdo->prepare("INSERT INTO members
    (member_no,name,first_name,surname,preferred_name,phone,whatsapp_number,email,gender,birth_date,address,
     emergency_contact_name,emergency_contact_phone,gen12_group_id,ministry_involvement,
     consent_whatsapp,consent_sms,status,member_category,account_status,joined_at)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

$imported = 0; $skipped = 0; $errors = [];
while (($row = fgetcsv($fh)) !== false) {
    $name = $g($row, 'name');
    if ($name === '') { $skipped++; continue; }
    $other = $g($row, 'other names');
    $phone = $g($row, 'phone');
    $email = $g($row, 'email');

    // dedupe: same phone or same full name
    $dupe = false;
    if ($phone !== '') $dupe = (bool)$pdo->query("SELECT id FROM members WHERE phone=" . $pdo->quote($phone) . " LIMIT 1")->fetchColumn();
    if (!$dupe) {
        $full = trim($name . ' ' . $other);
        $dupe = (bool)$pdo->query("SELECT id FROM members WHERE name=" . $pdo->quote($full) . " OR first_name=" . $pdo->quote($name) . " LIMIT 1")->fetchColumn();
    }
    if ($dupe) { $skipped++; continue; }

    $parts = preg_split('/\s+/', $name, 2);
    $joined = $g($row, 'date joined church') ?: $g($row, 'date first visited');
    try {
        $ins->execute([
            $nextNo(),
            trim($name . ' ' . $other),
            $parts[0] ?? $name,
            $other !== '' ? $other : (count($parts) > 1 ? $parts[1] : null),
            null,
            $empty($phone), $empty($g($row, 'whatsapp')), $empty($email),
            $empty(strtolower($g($row, 'gender'))),
            $empty($g($row, 'date of birth')),
            trim($g($row, 'address') . ' ' . $g($row, 'residential area')) ?: null,
            $empty($g($row, 'emergency contact name')),
            $empty($g($row, 'emergency contact phone')),
            $grpId($g($row, 'gen12 group')),
            $empty($g($row, 'ministry involvement')),
            $yes($g($row, 'consent whatsapp')),
            $yes($g($row, 'consent sms')),
            $statMap[strtolower($g($row, 'status'))] ?? 'active',
            $catMap[strtolower($g($row, 'category'))] ?? 'new_member',
            'active',
            $empty($joined) ?: date('Y-m-d'),
        ]);
        $imported++;
    } catch (Throwable $e) { $skipped++; $errors[] = "$name: " . $e->getMessage(); }
}
fclose($fh);
echo "imported: $imported | skipped: $skipped\n";
foreach (array_slice($errors, 0, 10) as $e) echo "ERR $e\n";
