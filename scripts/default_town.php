<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
// Assign all existing members without a town to the main branch
$n = $pdo->exec("UPDATE members SET town='Otjiwarongo Main Branch', region=COALESCE(NULLIF(region,''),'Otjozondjupa'), country='Namibia' WHERE deleted_at IS NULL AND (town IS NULL OR town='')");
echo "assigned: $n\n";
