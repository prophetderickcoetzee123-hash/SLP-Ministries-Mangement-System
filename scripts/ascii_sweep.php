<?php
// Replace every non-ASCII dash/quote/symbol in view+controller files with ASCII equivalents.
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../app', FilesystemIterator::SKIP_DOTS));
$files = [];
foreach ($it as $f) if ($f->getExtension() === 'php') $files[] = $f->getPathname();
$files[] = __DIR__ . '/../index.php';
$map = [
    "\xE2\x80\x94" => '-',  // em dash
    "\xE2\x80\x93" => '-',  // en dash
    "\xE2\x80\xA6" => '...',// ellipsis
    "\xE2\x80\x9C" => '"', "\xE2\x80\x9D" => '"',
    "\xE2\x80\x98" => "'", "\xE2\x80\x99" => "'",
    "\xC2\xB7" => '-',      // middle dot
    "\xE2\x98\x85" => '*',  // star
    "\xE2\x9C\x93" => 'OK', // check
    "\xE2\x96\xB2" => '^',  // up arrow
];
$fixed = 0;
foreach ($files as $f) {
    $c = file_get_contents($f);
    $o = strtr($c, $map);
    if ($o !== $c) { file_put_contents($f, $o); $fixed++; echo basename($f), "\n"; }
}
echo "fixed: $fixed\n";
