<?php
// 1) Route
$f = __DIR__ . '/../index.php';
$c = file_get_contents($f);
$a = "\$router->post('/settings/save',[new App\\Controllers\\SettingsController(), 'save']);";
$n = $a . "\n\$router->post('/settings/purge-all',[new App\\Controllers\\SettingsController(), 'purgeAll']);";
if (strpos($c, 'purge-all') === false) { $c = str_replace($a, $n, $c); file_put_contents($f, $c); echo "route ok\n"; } else echo "route present\n";

// 2) Controller method - append before final }
$f2 = __DIR__ . '/../app/Controllers/SettingsController.php';
$c2 = file_get_contents($f2);
$m = <<<'PHP'

    /** Permanently delete EVERY recycled profile - Overseer only, audited. */
    public function purgeAll(): void
    {
        if (!self::allowed() || (Auth::user()['role'] ?? '') !== 'apostolic_overseer') { http_response_code(403); exit; }
        $ids = Database::all('SELECT id, member_no, name FROM members WHERE deleted_at IS NOT NULL');
        $count = 0;
        foreach ($ids as $m) {
            $id = (int) $m['id'];
            foreach ([
                'DELETE FROM lesson_papers WHERE member_id=?',
                'DELETE FROM lesson_progress WHERE member_id=?',
                'DELETE FROM learner_profiles WHERE member_id=?',
                'DELETE FROM academy_assessments WHERE member_id=?',
                'DELETE FROM academy_certificates WHERE member_id=?',
                'DELETE FROM academy_progressions WHERE member_id=?',
                'DELETE FROM member_activities WHERE member_id=?',
                'DELETE FROM follow_ups WHERE member_id=?',
                'DELETE FROM attendance_records WHERE member_id=?',
                'DELETE FROM members WHERE id=?',
            ] as $sql) { try { Database::run($sql, [$id]); } catch (\Throwable $e) {} }
            Audit::log('member_purged', 'members', "Recycle-bin purge-all: {$m['member_no']} ({$m['name']}) permanently deleted");
            $count++;
        }
        Audit::log('recycle_bin_purged', 'settings', "{$count} recycled profiles permanently deleted");
        flash('success', "Recycle bin emptied - {$count} profile(s) permanently deleted.");
        header('Location: ' . url('/settings'));
        exit;
    }
}
PHP;
$pos = strrpos($c2, "}\n");
if ($pos !== false) { $c2 = substr($c2, 0, $pos) . $m . "\n"; file_put_contents($f2, $c2); echo "method ok\n"; } else echo "method MISS\n";

// 3) Button at top of settings view (after kpi-strip, before panel-grid)
$f3 = __DIR__ . '/../app/Views/settings/index.php';
$c3 = file_get_contents($f3);
$btn = <<<'HTML'
<?php if ((auth_user()['role'] ?? '') === 'apostolic_overseer' && !empty($deleted)): ?>
<section class="panel card-3d" style="border:2px solid var(--danger,#D94B54);margin-bottom:16px">
    <form method="post" action="<?= e(url('/settings/purge-all')) ?>" onsubmit="return confirm('DELETE ALL <?= count($deleted) ?> recycled profile(s) FOREVER? This cannot be undone.')">
        <?= csrf_field() ?>
        <button class="btn" style="background:var(--danger,#D94B54);color:#fff;font-weight:700;padding:12px 22px">&#128465; DELETE ALL FOREVER (<?= count($deleted) ?> in bin)</button>
        <span style="margin-left:10px;font-size:12px;color:var(--text-muted)">Permanently wipes every removed profile + all their records. Overseer only.</span>
    </form>
</section>
<?php endif; ?>
HTML;
$a3 = '<div class="panel-grid">';
if (strpos($c3, 'purge-all') === false && strpos($c3, $a3) !== false) {
    $c3 = str_replace($a3, $btn . "\n" . $a3, $c3);
    file_put_contents($f3, $c3); echo "button ok\n";
} else echo "button skip\n";
echo "done\n";
