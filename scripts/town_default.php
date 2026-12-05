<?php
$f = __DIR__ . '/../app/Views/members/form.php';
$c = file_get_contents($f);
// add Main Branch as first datalist option
$c = str_replace("<datalist id=\"town-list\">\n", "<datalist id=\"town-list\">\n                <option value=\"Otjiwarongo Main Branch\">", $c);
// default town value for new members
$c = str_replace("value=\"<?= \$v('town') ?>\" placeholder=\"e.g. Otjiwarongo", "value=\"<?= \$v('town') ?: 'Otjiwarongo Main Branch' ?>\" placeholder=\"e.g. Otjiwarongo", $c);
file_put_contents($f, $c);
echo "done\n";
