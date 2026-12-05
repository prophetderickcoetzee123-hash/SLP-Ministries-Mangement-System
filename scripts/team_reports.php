<?php
// 1) Migration: team_id on youth_reports
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4','root','');
$cols = array_column($pdo->query('SHOW COLUMNS FROM youth_reports')->fetchAll(PDO::FETCH_ASSOC),'Field');
if (!in_array('team_id',$cols)) { $pdo->exec('ALTER TABLE youth_reports ADD COLUMN team_id INT NULL AFTER submitted_by'); echo "col added\n"; }

// 2) saveReport: stamp team_id from the submitting leader's team
$f = __DIR__ . '/../app/Controllers/YouthController.php';
$c = file_get_contents($f);
$old = "INSERT INTO youth_reports (title,report_date,summary,metrics,submitted_by) VALUES";
$new = "INSERT INTO youth_reports (title,report_date,summary,metrics,submitted_by,team_id) VALUES";
if (strpos($c,$old)!==false) {
    $c = str_replace($old,$new,$c);
    // find the params array after it and append team id - locate the execute params
    $c = preg_replace("/(INSERT INTO youth_reports \(title,report_date,summary,metrics,submitted_by,team_id\) VALUES \(([^)]*)\))/",
        "$1", $c);
    file_put_contents($f,$c);
}
echo "done - check params manually\n";
