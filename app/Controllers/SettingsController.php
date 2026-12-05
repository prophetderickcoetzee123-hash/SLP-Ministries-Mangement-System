<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View; use App\Services\Audit;

final class SettingsController
{
    private static function allowed(): bool
    {
        $u = Auth::user() ?? [];
        if (($u['role'] ?? '') !== 'apostolic_overseer') return false;
        // First Lady (Chantel, id 4) has oversight but cannot change system settings.
        return (int)($u['id'] ?? 0) !== 4;
    }

    public function index(): void
    {
        Auth::require('settings');
        if (!self::allowed()) { http_response_code(403); (new View())->render('errors/403',['title'=>'Settings restricted'],'app'); exit; }
        $rows = Database::all('SELECT * FROM system_settings');
        $s = array_column($rows, 'v', 'k');
        (new View())->render('settings/index', [
            'title'=>'System Settings','s'=>$s,
            'stats'=>[
                'users'=>(int)Database::scalar('SELECT COUNT(*) FROM users'),
                'members'=>(int)Database::scalar("SELECT COUNT(*) FROM members WHERE status='active' AND deleted_at IS NULL"),
                'sessions'=>(int)Database::scalar('SELECT COUNT(*) FROM user_sessions'),
                'audit'=>(int)Database::scalar('SELECT COUNT(*) FROM audit_log'),
                'rules'=>(int)Database::scalar('SELECT COUNT(*) FROM automation_rules WHERE enabled=1'),
            ],
            'php'=>PHP_VERSION,'db'=>Database::scalar('SELECT VERSION()'),
            'disk_free_mb'=>round(disk_free_space(BASE_PATH)/1048576),
            'deleted'=>Database::all('SELECT id,member_no,name,deleted_at FROM members WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC'),
        ], 'app');
    }

    public function save(): void
    {
        Auth::require('settings'); if (!self::allowed()) { http_response_code(403); exit; }
        $allowed = ['church_name','location','service_sunday','service_tuesday','timezone','currency','session_hours','mfa_required'];
        foreach ($allowed as $k) {
            if (array_key_exists($k, $_POST)) {
                Database::run('INSERT INTO system_settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, trim((string)$_POST[$k])]);
            }
        }
        Audit::log('settings_updated','settings','System settings saved');
        flash('success','Settings saved.');
        header('Location:'.url('/settings'));exit;
    }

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
