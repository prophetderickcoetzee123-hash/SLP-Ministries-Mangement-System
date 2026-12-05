<?php
$f = __DIR__ . '/../app/Controllers/SettingsController.php';
$c = file_get_contents($f);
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
PHP;
$pos = strrpos($c, "}");
if ($pos === false || strpos($c, 'purgeAll') !== false) { echo "skip\n"; exit; }
$c = substr($c, 0, $pos) . $m . "\n}\n";
file_put_contents($f, $c);
echo "method ok\n";
