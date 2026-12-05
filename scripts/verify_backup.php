<?php
// Backup verification — restores latest dump to a temp DB and checks integrity.
// Run weekly via Task Scheduler: php scripts/verify_backup.php
declare(strict_types=1);
$cfg=(require dirname(__DIR__).'/config/config.php')['db'];
$dir=dirname(__DIR__).'/backups';
$dumps=glob("$dir/slpm_db_*.sql"); sort($dumps);
if(!$dumps){fwrite(STDERR,"No backups found\n");exit(1);}
$latest=end($dumps);
$testDb='slpm_restore_test';
$pdo=new PDO("mysql:host={$cfg['host']};port={$cfg['port']}",$cfg['user'],$cfg['pass']);
$pdo->exec("DROP DATABASE IF EXISTS {$testDb}");
$pdo->exec("CREATE DATABASE {$testDb} CHARACTER SET utf8mb4");
echo "Restoring ".basename($latest)." → {$testDb}...\n";
$cmd="\"C:\\xampp\\mysql\\bin\\mysql.exe\" -h {$cfg['host']} -P {$cfg['port']} -u {$cfg['user']} -p{$cfg['pass']} {$testDb} < \"{$latest}\" 2>&1";
exec($cmd,$o,$rc);
if($rc!==0){fwrite(STDERR,"Restore FAILED\n".implode("\n",$o)."\n");exit(1);}
$pdo2=new PDO("mysql:host={$cfg['host']};port={$cfg['port']};dbname={$testDb}",$cfg['user'],$cfg['pass']);
$tables=$pdo2->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
$members=(int)$pdo2->query("SELECT COUNT(*) FROM members")->fetchColumn();
$users=(int)$pdo2->query("SELECT COUNT(*) FROM users")->fetchColumn();
echo "OK — {$testDb}: ".count($tables)." tables, {$members} members, {$users} users\n";
$pdo->exec("DROP DATABASE {$testDb}");
echo "Test DB dropped.\n";
