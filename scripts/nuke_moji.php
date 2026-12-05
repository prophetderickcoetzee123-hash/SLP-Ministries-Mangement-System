<?php
// Replace literal mojibake character sequences (already-double-encoded text) with ASCII.
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../app', FilesystemIterator::SKIP_DOTS));
$files = [];
foreach ($it as $f) if ($f->getExtension() === 'php') $files[] = $f->getPathname();
$files[] = __DIR__ . '/../index.php';
// common mojibake literals as they appear in file bytes (UTF-8 encoded mojibake)
$map = [
    "\xC3\x83\xC2\xA2\xC2\x80\xC2\x9D" => '-', // â€"
    "\xC3\x83\xC2\xA2\xC2\x80\xC2\x9C" => '-', // â€"
    "\xC3\x83\xC2\xA2\xC2\x80\xC2\x9E" => '-', // â€œ-ish
    "\xC3\x82\xC2\xB7" => '-',               // Â·
    "\xC3\x83\xC2\xA2\xC2\x82\xC2\xAC" => '-', // â‚¬
    "\xC3\x83\xC2\xA2\xE2\x80\x9D" => '-',   // â€"
    "\xC3\x83\xC2\xA2\xE2\x80\x9C" => '-',
    "\xC3\x83\xC2\xA2\xE2\x80\x9E" => '-',
    "\xC3\x83\xC2\xA2\xE2\x80\x9A" => "'",
    "\xC3\x83\xC2\xA2\xE2\x80\x98" => "'",
    "\xC3\x83\xC2\xA2\xE2\x80\x99" => "'",
    "\xC3\x83\xC2\xA2\xE2\x80\xA6" => '...',
    "\xC3\x83\xC2\xA2\xC5\x93" => '*',
    "\xC3\x83\xC2\xA2\xC5\x93" => '*',
];
$fixed = 0;
foreach ($files as $f) {
    $c = file_get_contents($f);
    $o = strtr($c, $map);
    if ($o !== $c) { file_put_contents($f, $o); $fixed++; echo $f, "\n"; }
}
echo "fixed: $fixed\n";
