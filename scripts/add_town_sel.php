<?php
$f = __DIR__ . '/../app/Views/dashboard/index.php';
$c = file_get_contents($f);
$anchor = "        </div>\n    </form>\n</section>";
$add = "        </div>\n    </form>\n    <?php if (!empty(\$towns)): ?>\n    <form method=\"get\" action=\"<?= e(url('/dashboard')) ?>\" style=\"display:flex;align-items:center;gap:8px;margin-left:auto\">\n        <label style=\"font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase\">Town</label>\n        <select name=\"town\" onchange=\"this.form.submit()\" style=\"padding:8px 12px;border-radius:10px;border:1px solid var(--border,#E7EAF1);min-width:170px;font-weight:600\">\n            <option value=\"\">- All towns -</option>\n            <?php foreach (\$towns as \$t): ?><option value=\"<?= e(\$t) ?>\"><?= e(\$t) ?></option><?php endforeach; ?>\n        </select>\n    </form>\n    <?php endif; ?>\n</section>";
if (strpos($c, $anchor) === false) { echo "anchor miss\n"; exit(1); }
$c = str_replace($anchor, $add, $c);
file_put_contents($f, $c);
echo "patched\n";
