<?php
// 1) team_id column on youth_reports
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4','root','');
$cols = array_column($pdo->query('SHOW COLUMNS FROM youth_reports')->fetchAll(PDO::FETCH_ASSOC),'Field');
if (!in_array('team_id',$cols)) { $pdo->exec('ALTER TABLE youth_reports ADD COLUMN team_id INT NULL'); echo "col added\n"; }

$f = __DIR__ . '/../app/Controllers/YouthController.php';
$c = file_get_contents($f);

// 2) saveReport: include team_id (leader's own team via member or user link)
$old = "INSERT INTO youth_reports (title,report_date,summary,metrics,submitted_by) VALUES (?,?,?,?,?)",
    [$title,trim((string)($_POST['report_date']??''))?:date('Y-m-d'),trim((string)($_POST['summary']??''))?:null,trim((string)($_POST['metrics']??''))?:null,Auth::user()['id']??null]);";
$new = "INSERT INTO youth_reports (title,report_date,summary,metrics,submitted_by,team_id) VALUES (?,?,?,?,?,?)",
    [$title,trim((string)($_POST['report_date']??''))?:date('Y-m-d'),trim((string)($_POST['summary']??''))?:null,trim((string)($_POST['metrics']??''))?:null,Auth::user()['id']??null,(int)(Database::scalar(\"SELECT t.id FROM youth_teams t LEFT JOIN members lm ON lm.id=t.leader_id WHERE t.leader_user_id=? OR lm.user_id=? LIMIT 1\",[Auth::user()['id']??0,Auth::user()['id']??0]) ?: 0) ?: null]);";
if (strpos($c,$old)!==false) { $c=str_replace($old,$new,$c); echo "saveReport ok\n"; } else echo "saveReport MISS\n";

// 3) reports(): join team name + scope team leaders to own team
$old2 = "'reports'=>Database::all('SELECT r.*, u.name AS by_name FROM youth_reports r LEFT JOIN users u ON u.id=r.submitted_by ORDER BY r.report_date DESC LIMIT 15'),";
$new2 = "'reports'=>Database::all(\"SELECT r.*, u.name AS by_name, t.name AS team_name FROM youth_reports r LEFT JOIN users u ON u.id=r.submitted_by LEFT JOIN youth_teams t ON t.id=r.team_id ORDER BY r.report_date DESC LIMIT 50\"),
            'myTeamId'=>(int)(Database::scalar(\"SELECT t.id FROM youth_teams t LEFT JOIN members lm ON lm.id=t.leader_id WHERE t.leader_user_id=? OR lm.user_id=? LIMIT 1\",[Auth::user()['id']??0,Auth::user()['id']??0]) ?: 0),";
if (strpos($c,$old2)!==false) { $c=str_replace($old2,$new2,$c); echo "reports ok\n"; } else echo "reports MISS\n";

file_put_contents($f,$c);
