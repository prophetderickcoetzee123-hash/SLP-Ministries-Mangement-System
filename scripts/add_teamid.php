<?php
$p = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4','root','');
$cols = array_column($p->query('SHOW COLUMNS FROM youth_reports')->fetchAll(PDO::FETCH_ASSOC),'Field');
if (!in_array('team_id',$cols)) { $p->exec('ALTER TABLE youth_reports ADD COLUMN team_id INT NULL'); echo "col added\n"; } else echo "present\n";
