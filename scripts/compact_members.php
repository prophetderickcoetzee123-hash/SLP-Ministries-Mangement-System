<?php
$f = __DIR__ . '/../app/Views/members/index.php';
$c = file_get_contents($f);

// 1) thead: remove Photo th, colspan 9->8
$c = str_replace('<th>Photo</th><th>Member</th>', '<th>Member</th>', $c);
$c = str_replace('colspan="9"', 'colspan="8"', $c);

// 2) remove photo td block, merge avatar into member cell
$photoTd = <<<'HTML'
                        <td>
                            <?php if ($m['photo_path']): ?>
                                <img class="member-thumb" src="<?= e(url('/' . $m['photo_path'])) ?>" alt="">
                            <?php else: ?>
                                <span class="avatar"><?= e(strtoupper(substr($m['name'], 0, 1))) ?></span>
                            <?php endif; ?>
                        </td>
HTML;
if (strpos($c, $photoTd) === false) { echo "photo td miss\n"; exit(1); }
$c = str_replace($photoTd, '', $c);

// 3) member cell: avatar + name inline
$mc = "<strong><?= e(\$m['name']) ?></strong><br>";
$mcNew = "<span style=\"display:inline-flex;align-items:center;gap:6px\"><?php if (\$m['photo_path']): ?><img class=\"member-thumb\" src=\"<?= e(url('/' . \$m['photo_path'])) ?>\" alt=\"\"><?php else: ?><span class=\"avatar\"><?= e(strtoupper(substr(\$m['name'], 0, 1))) ?></span><?php endif; ?></span> <strong><?= e(\$m['name']) ?></strong><br>";
if (strpos($c, $mc) === false) { echo "member cell miss\n"; exit(1); }
$c = str_replace($mc, $mcNew, $c);
file_put_contents($f, $c);

// 4) fix CSS nth-child: now Joined = 7, Category = 3
$cf = __DIR__ . '/../assets/css/app.css';
$cc = file_get_contents($cf);
$cc = str_replace(
    ".members-table th:nth-child(1), .members-table td:nth-child(1),\n.members-table th:nth-child(8), .members-table td:nth-child(8) { display: none; }",
    ".members-table th:nth-child(7), .members-table td:nth-child(7) { display: none; }",
    $cc);
$cc = str_replace(
    ".members-table th:nth-child(4), .members-table td:nth-child(4),\n    .members-table th:nth-child(3) .contact-sub, .members-table td:nth-child(3) .contact-sub { display: none; }",
    ".members-table th:nth-child(3), .members-table td:nth-child(3) { display: none; }",
    $cc);
file_put_contents($cf, $cc);
echo "done\n";
