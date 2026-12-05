<?php
$f = __DIR__ . '/../app/Views/settings/index.php';
$c = file_get_contents($f);

// extract recycle bin block (from comment to EOF)
$pos = strpos($c, '<!-- Recycle bin');
if ($pos === false) { echo "block miss\n"; exit(1); }
$block = substr($c, $pos);
$c = substr($c, 0, $pos);

// fix mojibake inside block
$block = str_replace(['ðŸ—‘','â†©','âœ•'], ['[BIN]','[RESTORE]','[DEL]'], $block);
$block = str_replace(['[BIN] Recycle Bin','[RESTORE] Restore','[DEL] Delete forever'], ['&#128465; Recycle Bin - Removed Profiles','&#8634; Restore','&#10005; Delete forever'], $block);

// insert after first </section> (kpi-strip close) - before purge-all button & panel-grid
$ins = strpos($c, '</section>');
if ($ins === false) { echo "section miss\n"; exit(1); }
$ins += strlen('</section>');
$c = substr($c, 0, $ins) . "\n\n" . trim($block) . "\n" . substr($c, $ins);
file_put_contents($f, $c);
echo "moved\n";
