<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=slp_ministries;charset=utf8mb4', 'root', '');
foreach ($pdo->query('SHOW COLUMNS FROM members') as $c) {
    echo $c['Field'], '|', $c['Type'], PHP_EOL;
}
