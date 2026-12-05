<?php
// Replace mojibake em-dash/en-dash sequences with clean hyphens in all PHP views/controllers.
$dirs = [__DIR__ . '/../app', __DIR__ . '/../index.php'];
$files = [];
foreach ($dirs as $d) {
    if (is_file($d)) { $files[] = $d; continue; }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) if ($f->getExtension() === 'php') $files[] = $f->getPathname();
}
$bad = ['â€"', 'â€"', 'â€™', 'â€œ', 'â€\x9d'];
$fixed = 0;
foreach ($files as $f) {
    $c = file_get_contents($f);
    $o = $c;
    // mojibake em-dash variants -> plain hyphen
    $c = str_replace(["\xC3\x83\xC2\xA2\xC2\x80\xC2\x9D", "\xC3\x83\xC2\xA2\xC2\x80\xC2\x9C", "\xC3\x83\xC2\xA2\xC2\x80\xC2\x9E"], '-', $c);
    // double-encoded UTF-8 em-dash bytes literally present
    $c = str_replace("â€\x94", '-', $c);
    if ($c !== $o) { file_put_contents($f, $c); $fixed++; echo basename($f), "\n"; }
}
echo "files fixed: $fixed\n";
