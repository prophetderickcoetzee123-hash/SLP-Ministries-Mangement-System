<?php
$f = __DIR__ . '/../app/Controllers/DashboardController.php';
$c = file_get_contents($f);

// Hook: town mode inside index() before normal render
$anchor = "        \$range = \$this->resolveRange();";
$add = "        // Town-scoped dashboard: ?town=Name shows everything captured for that town.\n"
     . "        \$town = trim((string) (\$_GET['town'] ?? ''));\n"
     . "        if (\$town !== '') { \$this->townDashboard(\$town); return; }\n\n"
     . $anchor;
if (strpos($c, $anchor) === false) { echo "hook MISS\n"; exit(1); }
$c = str_replace($anchor, $add, $c);

// Append townDashboard() method before final closing brace
$method = <<<'PHP'

    /** Town-scoped executive view - members, learners, giving, groups filtered by town. */
    private function townDashboard(string $town): void
    {
        $townLike = '%' . $town . '%';
        $members = Database::all(
            "SELECT id, member_no, name, status, gen12_group_id, region, town FROM members
             WHERE deleted_at IS NULL AND (town LIKE ? OR region LIKE ?) ORDER BY name LIMIT 500",
            [$townLike, $townLike]
        );
        $memberIds = array_map('intval', array_column($members, 'id'));
        $in = $memberIds ? implode(',', $memberIds) : '0';

        $stats = [
            'members'   => count($members),
            'active'    => count(array_filter($members, fn($m) => $m['status'] === 'active')),
            'inactive'  => count(array_filter($members, fn($m) => $m['status'] === 'inactive')),
            'learners'  => (int) Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE member_id IN ($in)"),
            'avg_prog'  => (float) (Database::scalar("SELECT COALESCE(AVG(progress_pct),0) FROM learner_profiles WHERE member_id IN ($in)") ?? 0),
            'giving'    => (float) (Database::scalar("SELECT COALESCE(SUM(amount),0) FROM finance_income i JOIN members m ON m.id=i.member_id WHERE i.status='approved' AND m.town LIKE ?", [$townLike]) ?? 0),
            'groups'    => (int) Database::scalar("SELECT COUNT(DISTINCT gen12_group_id) FROM members WHERE gen12_group_id IS NOT NULL AND deleted_at IS NULL AND (town LIKE ? OR region LIKE ?)", [$townLike, $townLike]),
        ];

        $charts = [
            'members_by_status' => [
                ['label' => 'Active',   'total' => $stats['active']],
                ['label' => 'Inactive', 'total' => $stats['inactive']],
                ['label' => 'Other',    'total' => max(0, $stats['members'] - $stats['active'] - $stats['inactive'])],
            ],
            'learners_by_level' => Database::all(
                "SELECT CONCAT('Level ', academy_level) AS label, COUNT(*) AS total FROM learner_profiles WHERE member_id IN ($in) GROUP BY academy_level ORDER BY academy_level"
            ),
            'giving_monthly' => Database::all(
                "SELECT DATE_FORMAT(i.income_date,'%Y-%m') AS label, SUM(i.amount) AS total
                 FROM finance_income i JOIN members m ON m.id=i.member_id
                 WHERE i.status='approved' AND m.town LIKE ? GROUP BY label ORDER BY label DESC LIMIT 12",
                [$townLike]
            ),
            'towns_in_region' => Database::all(
                "SELECT COALESCE(NULLIF(town,''),'(no town)') AS label, COUNT(*) AS total FROM members
                 WHERE deleted_at IS NULL AND region LIKE ? GROUP BY label ORDER BY total DESC LIMIT 10",
                [$townLike]
            ),
        ];

        $towns = Database::all(
            "SELECT DISTINCT town FROM members WHERE deleted_at IS NULL AND town IS NOT NULL AND town<>'' ORDER BY town"
        );

        (new View())->render('dashboard/town', [
            'title' => 'Town Dashboard - ' . $town,
            'town' => $town, 'stats' => $stats, 'charts' => $charts,
            'towns' => array_column($towns, 'town'), 'members' => $members,
            'finCharts' => $charts,
        ], 'app');
    }
}
PHP;
// replace last "}\n" of file (class close) with method + close
$pos = strrpos($c, "}\n");
if ($pos === false) { echo "close MISS\n"; exit(1); }
$c = substr($c, 0, $pos) . $method . "\n";
file_put_contents($f, $c);
echo "done\n";
