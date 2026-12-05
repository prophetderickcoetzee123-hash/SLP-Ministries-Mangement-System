<?php
$f = __DIR__ . '/../app/Views/members/form.php';
$c = file_get_contents($f);
$anchor = '<label class="field"><span>Residential area / address</span><input name="address" value="<?= $v(\'address\') ?>"></label>';
$add = $anchor . "\n" . <<<'HTML'
            <label class="field"><span>Country</span><select name="country" id="f-country">
                <?php foreach(['Namibia','South Africa','Angola','Zambia','Botswana','Zimbabwe','Other'] as $cty): ?>
                <option value="<?= $cty ?>" <?= ($member['country'] ?? 'Namibia') === $cty ? 'selected' : '' ?>><?= $cty ?></option>
                <?php endforeach; ?>
            </select></label>
            <label class="field"><span>Region / State</span><select name="region" id="f-region">
                <option value="">- Select region -</option>
                <?php foreach(['Kunene','Omusati','Oshana','Ohangwena','Oshikoto','Kavango East','Kavango West','Zambezi','Erongo','Khomas','Hardap','Omaheke','Otjozondjupa','Karas'] as $rg): ?>
                <option value="<?= $rg ?>" <?= ($member['region'] ?? '') === $rg ? 'selected' : '' ?>><?= $rg ?></option>
                <?php endforeach; ?>
            </select></label>
            <label class="field"><span>Town / City</span><input name="town" id="f-town" list="town-list" value="<?= $v('town') ?>" placeholder="e.g. Otjiwarongo, Windhoek, Ongwediva"><datalist id="town-list">
                <?php foreach(['Otjiwarongo','Windhoek','Ongwediva','Oshakati','Rundu','Katima Mulilo','Swakopmund','Walvis Bay','Grootfontein','Tsumeb','Mariental','Gobabis','Okahandja','Karibib','Rehoboth'] as $tw): ?><option value="<?= $tw ?>"><?php endforeach; ?>
            </datalist></label>
HTML;
if (strpos($c, $anchor) === false) { echo "anchor not found\n"; exit(1); }
$c = str_replace($anchor, $add, $c);
file_put_contents($f, $c);
echo "form patched\n";
