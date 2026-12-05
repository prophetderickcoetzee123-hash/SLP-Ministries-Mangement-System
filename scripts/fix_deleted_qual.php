<?php
// Fix deleted_at qualification in JOIN queries + collapse double patches.
$files = glob(__DIR__ . '/../app/Controllers/*.php');
foreach ($files as $f) {
    $c = file_get_contents($f);
    $orig = $c;
    // collapse accidental double conditions
    $c = str_replace("m.status='active' AND deleted_at IS NULL AND m.deleted_at IS NULL", "m.status='active' AND m.deleted_at IS NULL", $c);
    $c = str_replace("m.status = 'active' AND deleted_at IS NULL AND m.deleted_at IS NULL", "m.status = 'active' AND m.deleted_at IS NULL", $c);
    $c = str_replace("m.deleted_at IS NULL AND deleted_at IS NULL", "m.deleted_at IS NULL", $c);
    $c = str_replace("deleted_at IS NULL AND m.deleted_at IS NULL", "m.deleted_at IS NULL", $c);
    // in JOIN queries, qualify bare deleted_at as m.deleted_at (members alias is m throughout)
    $c = preg_replace_callback('/[^\n]*\bJOIN\b[^\n]*/i', function ($m) {
        return preg_replace('/(?<![.\w])deleted_at\b/', 'm.deleted_at', $m[0]);
    }, $c);
    if ($c !== $orig) { file_put_contents($f, $c); echo basename($f), "\n"; }
}
