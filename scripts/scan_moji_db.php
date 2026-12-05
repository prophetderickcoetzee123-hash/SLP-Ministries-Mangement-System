<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $t) {
    foreach ($pdo->query("SHOW COLUMNS FROM `$t`")->fetchAll(PDO::FETCH_ASSOC) as $c) {
        if (stripos($c['Type'],'char')===false && stripos($c['Type'],'text')===false && stripos($c['Type'],'enum')===false) continue;
        try {
            $n = $pdo->query("SELECT COUNT(*) FROM `$t` WHERE `{$c['Field']}` LIKE '%â%' OR `{$c['Field']}` LIKE '%Â%'")->fetchColumn();
            if ($n) {
                echo "== $t.{$c['Field']}: $n\n";
                foreach ($pdo->query("SELECT `{$c['Field']}` v FROM `$t` WHERE `{$c['Field']}` LIKE '%â%' OR `{$c['Field']}` LIKE '%Â%' LIMIT 5") as $r) echo "  ", bin2hex(substr($r['v'],0,40)), " | ", $r['v'], "\n";
            }
        } catch (Throwable $e) {}
    }
}
echo "done\n";
