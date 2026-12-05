<?php
// Scheduled jobs runner — call daily via Task Scheduler/cron:
//   php scripts/cron.php
// Runs automation scans (Phase 20) and logs results.
declare(strict_types=1);
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/config/config.php';
require BASE_PATH . '/app/Helpers/helpers.php';
spl_autoload_register(function($c){
    $f = BASE_PATH.'/app/'.str_replace('\\','/',preg_replace('/^App\\\\/','',$c)).'.php';
    if (is_file($f)) require $f;
});
require BASE_PATH.'/app/Services/Scope.php';

try {
    $ran = App\Controllers\AutomationController::executeScanRules();
    echo date('c')." automation: {$ran} rules produced actions\n";
} catch (\Throwable $e) {
    fwrite(STDERR, "cron FAILED: ".$e->getMessage()."\n");
    exit(1);
}
