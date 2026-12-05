<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$venue = 'Arena of Liberty, near Social Security, Otjiwarongo';
$events = [
    ['Babies in Christ Training', 'Monday', '17:00', '19:00', 'Academy'],
    ['Prayer Meeting', 'Tuesday', '18:30', '20:30', 'General'],
    ['GEN12 Group Meetings', 'Wednesday', '18:30', '20:30', 'GEN12'],
    ['Outreach / Special Service', 'Thursday', '18:30', '20:30', 'Outreach'],
    ['Youth Meeting', 'Friday', '17:00', '19:00', 'Youth'],
    ['Sunday Morning Service', 'Sunday', '09:00', '12:00', 'General'],
    ['Sunday Night Sing-Out / Service', 'Sunday', '18:00', null, 'General'],
];
$ins = $pdo->prepare("INSERT INTO church_events (title,description,event_date,start_time,end_time,venue,department,audience,status,recurrence,created_by,created_at)
    VALUES (?,?,?,?,?,?,?,'members','active','weekly',?,NOW())");
$creator = $pdo->query("SELECT id FROM users WHERE role='apostolic_overseer' AND is_active=1 LIMIT 1")->fetchColumn() ?: null;
foreach ($events as [$title, $day, $st, $et, $dept]) {
    // next occurrence of that weekday
    $d = new DateTime('next ' . $day);
    if (strtolower($day) === 'sunday' && (int)$d->format('N') !== 7) { $d = new DateTime('next sunday'); }
    $ins->execute([$title, 'Weekly recurring service - ' . $venue, $d->format('Y-m-d'), $st, $et, $venue, $dept, $creator]);
    echo "$title -> {$d->format('Y-m-d')} $st\n";
}
echo "done\n";
