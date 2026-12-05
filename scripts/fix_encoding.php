<?php
// Convert Windows-1252 files to UTF-8 so em-dashes etc. render correctly.
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../app', FilesystemIterator::SKIP_DOTS));
$files = [];
foreach ($it as $f) if ($f->getExtension() === 'php') $files[] = $f->getPathname();
$files[] = __DIR__ . '/../index.php';
$fixed = 0;
foreach ($files as $f) {
    $c = file_get_contents($f);
    if (mb_check_encoding($c, 'UTF-8')) continue; // already fine
    $u = @iconv('Windows-1252', 'UTF-8', $c);
    if ($u === false) $u = mb_convert_encoding($c, 'UTF-8', 'Windows-1252');
    file_put_contents($f, $u);
    $fixed++;
    echo basename($f), "\n";
}
echo "converted: $fixed\n";
