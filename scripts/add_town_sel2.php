<?php
$f = __DIR__ . '/../app/Views/dashboard/index.php';
$c = file_get_contents($f);
$block = <<<'HTML'
    <?php if (!empty($towns)): ?>
    <form method="get" action="<?= e(url('/dashboard')) ?>" style="display:flex;align-items:center;gap:8px;margin-left:auto">
        <label style="font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase">Town</label>
        <select name="town" onchange="this.form.submit()" style="padding:8px 12px;border-radius:10px;border:1px solid var(--border,#E7EAF1);min-width:170px;font-weight:600">
            <option value="">- All towns -</option>
            <?php foreach ($towns as $t): ?><option value="<?= e($t) ?>"><?= e($t) ?></option><?php endforeach; ?>
        </select>
    </form>
    <?php endif; ?>
</section>
HTML;
$c2 = preg_replace('/<\/form>\s*<\/section>/', "</form>\n" . $block, $c, 1);
if ($c2 === null || $c2 === $c) { echo "miss\n"; exit(1); }
file_put_contents($f, $c2);
echo "patched\n";
