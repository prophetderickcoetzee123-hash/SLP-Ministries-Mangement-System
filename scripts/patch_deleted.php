<?php
// Add deleted_at IS NULL to member queries that filter status='active'.
$files = glob(__DIR__ . '/../app/Controllers/*.php');
$changed = [];
foreach ($files as $f) {
    $lines = file($f);
    $dirty = false;
    foreach ($lines as $i => $line) {
        if (stripos($line, 'members') === false || stripos($line, 'deleted_at') !== false) continue;
        $orig = $line;
        // aliased members m
        $line = str_replace("m.status='active'", "m.status='active' AND m.deleted_at IS NULL", $line);
        $line = str_replace('m.status = \'active\'', 'm.status = \'active\' AND m.deleted_at IS NULL', $line);
        // unaliased members table
        $line = str_replace("status='active'", "status='active' AND deleted_at IS NULL", $line);
        $line = str_replace("status = 'active'", "status = 'active' AND deleted_at IS NULL", $line);
        if ($line !== $orig) { $lines[$i] = $line; $dirty = true; }
    }
    if ($dirty) { file_put_contents($f, implode('', $lines)); $changed[] = basename($f); }
}
echo implode("\n", $changed), "\n";
