<?php
// Fix double-encoded UTF-8 (mojibake) baked into PHP files.
$map = [
    'â€“' => '–', 'â€¦' => '…', 'â˜…' => '★', 'â˜†' => '☆',
    'â€œ' => '"', 'â€\x9d' => '"', 'â€™' => "'", 'â€˜' => "'",
    'â€"' => '—', 'Â·' => '·', 'Â ' => ' ',
];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../app', FilesystemIterator::SKIP_DOTS));
$files = [];
foreach ($it as $f) if ($f->getExtension() === 'php') $files[] = $f->getPathname();
$files[] = __DIR__ . '/../index.php';
$fixed = 0;
foreach ($files as $f) {
    $c = file_get_contents($f);
    $o = strtr($c, $map);
    if ($o !== $c) { file_put_contents($f, $o); $fixed++; echo basename(dirname($f)) . '/' . basename($f), "\n"; }
}
echo "fixed: $fixed\n";
