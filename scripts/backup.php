<?php
// Automated backup: mysqldump + file archive + retention.
// Schedule via Windows Task Scheduler or cron: php scripts/backup.php
declare(strict_types=1);
define('BASE_PATH', dirname(__DIR__));
$cfg = (require BASE_PATH . '/config/config.php')['db'];
$dir = BASE_PATH . '/backups';
if (!is_dir($dir)) mkdir($dir, 0750, true);
$stamp = date('Ymd_His');
$dbFile = "$dir/slpm_db_$stamp.sql";
$zipFile = "$dir/slpm_files_$stamp.zip";

// 1) Database dump.
$cmd = sprintf('"%s" -h %s -P %s -u %s -p%s %s > "%s"',
    escapeshellarg('C:\\xampp\\mysql\\bin\\mysqldump.exe'),
    escapeshellarg($cfg['host']), $cfg['port'], escapeshellarg($cfg['user']),
    escapeshellarg($cfg['pass']), escapeshellarg($cfg['name']), escapeshellarg($dbFile));
exec($cmd . ' 2>&1', $o, $rc);
if ($rc !== 0 || !filesize($dbFile)) { fwrite(STDERR, "DB backup FAILED\n" . implode("\n",$o)); exit(1); }

// 2) Application files (exclude backups + vendor cache).
$zip = new ZipArchive();
if ($zip->open($zipFile, ZipArchive::CREATE) === true) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(BASE_PATH, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $p = $f->getPathname();
        if (strpos($p, DIRECTORY_SEPARATOR.'backups') !== false) continue;
        $zip->addFile($p, substr($p, strlen(BASE_PATH)+1));
    }
    $zip->close();
}

// 3) Retention: keep last 30 daily backups.
$files = glob("$dir/slpm_*.sql"); sort($files);
while (count($files) > 30) { unlink(array_shift($files)); }
$files = glob("$dir/slpm_files_*.zip"); sort($files);
while (count($files) > 14) { unlink(array_shift($files)); }

echo "Backup OK: $dbFile (" . round(filesize($dbFile)/1048576,1) . " MB), $zipFile\n";
