<?php
// Health check endpoint — no auth, returns JSON status for uptime monitors.
declare(strict_types=1);
header('Content-Type: application/json');
$cfg = require __DIR__ . '/config/config.php';
$db = $cfg['db'];
$out = ['status'=>'ok','time'=>date('c'),'checks'=>[]];
try {
    $pdo = new PDO('mysql:host='.$db['host'].';port='.$db['port'].';dbname='.$db['name'].';charset='.$db['charset'], $db['user'], $db['pass']);
    $pdo->query('SELECT 1');
    $out['checks']['database']='ok';
    $out['checks']['disk_free_mb']=round(disk_free_space(__DIR__)/1048576);
    $out['checks']['php']=PHP_VERSION;
} catch (\Throwable $e) {
    $out['status']='degraded'; $out['checks']['database']='fail';
    http_response_code(503);
}
echo json_encode($out);
