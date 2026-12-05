<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$rows = $pdo->query("SELECT id,member_no,name,first_name,surname,phone,whatsapp_number,email,gender,birth_date FROM members WHERE (phone IS NOT NULL AND phone NOT REGEXP '^[0-9+() -]+$') OR (email IS NOT NULL AND email NOT LIKE '%@%') OR name REGEXP '^[0-9]+$' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$fix = $pdo->prepare("UPDATE members SET name=?,first_name=?,surname=?,phone=?,whatsapp_number=?,email=?,gender=?,birth_date=? WHERE id=?");
$n = 0;
foreach ($rows as $r) {
    $fn = trim((string)$r['phone']);       // actually first name
    $sn = trim((string)$r['email']);       // actually surname
    $isNumName = preg_match('/^[0-9]+$/', (string)$r['name']);
    if ($isNumName) {
        // rebuild full name from the misplaced parts
        $full = trim($fn . ' ' . $sn);
        $name = $full !== '' ? $full : $r['name'];
        $first = $fn !== '' ? $fn : $r['first_name'];
        $sur = $sn;
    } else {
        // name already correct - surname may be missing; recover from email field if it looks like a surname
        $name = $r['name'];
        $first = $r['first_name'] ?: $fn;
        $sur = $r['surname'] ?: ($sn !== '' && !str_contains($sn,'@') ? $sn : '');
        // if surname empty but name has 2 parts, split
        if ($sur === '' && str_contains($name, ' ')) { $p = preg_split('/\s+/', $name, 2); $first = $first ?: $p[0]; $sur = $p[1] ?? ''; }
    }
    $fix->execute([$name, $first ?: null, $sur !== '' ? $sur : null, null, null, null,
        in_array($r['gender'],['male','female','other'],true) ? $r['gender'] : null,
        ($r['birth_date'] && $r['birth_date'] !== '0000-00-00') ? $r['birth_date'] : null, $r['id']]);
    $n++;
    echo $r['member_no'], ' -> ', $name, "\n";
}
echo "fixed: $n\n";
