<?php
$f = __DIR__ . '/../app/Views/members/form.php';
$c = file_get_contents($f);
$c = str_replace('<span>Surname *</span><input name="surname" value="<?= $v(\'surname\') ?>" required>', '<span>Surname</span><input name="surname" value="<?= $v(\'surname\') ?>">', $c);
file_put_contents($f, $c);
echo strpos($c, 'Surname') !== false ? "done\n" : "check\n";
