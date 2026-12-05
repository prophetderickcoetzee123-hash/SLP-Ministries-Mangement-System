<?php

declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth; use App\Core\Database; use App\Core\View;

final class NotificationController
{
    public function index(): void
    {
        Auth::require('dashboard');
        $uid = Auth::user()['id'] ?? 0;
        $filter = in_array($_GET['f'] ?? 'all', ['all','unread','read'], true) ? $_GET['f'] : 'all';
        $where = 'user_id=?'; $p=[$uid];
        $atown = $_SESSION['active_town'] ?? null;
        if ($atown) { $where .= ' AND (town = ? OR town IS NULL)'; $p[] = $atown; }
        if ($filter==='unread') $where.=' AND is_read=0';
        if ($filter==='read') $where.=' AND is_read=1';
        (new View())->render('notifications/index', [
            'title'=>'Notifications','filter'=>$filter,
            'items'=>Database::all("SELECT * FROM notifications WHERE {$where} ORDER BY is_read ASC, id DESC LIMIT 200",$p),
            'unread'=>(int)Database::scalar('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0' . ($atown ? ' AND (town = ? OR town IS NULL)' : ''), $atown ? [$uid, $atown] : [$uid]),
        ], 'app');
    }

    public function markRead(int $id): void
    {
        $uid = Auth::user()['id'] ?? 0;
        Database::run('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?', [$id,$uid]);
        header('Location:'.($_SERVER['HTTP_REFERER'] ?? url('/notifications')));exit;
    }

    public function markAll(): void
    {
        $uid = Auth::user()['id'] ?? 0;
        Database::run('UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0', [$uid]);
        flash('success','All notifications marked as read.');
        header('Location:'.url('/notifications'));exit;
    }

    /** Toggle mute for automation notifications. */
    public function mute(): void
    {
        $uid = Auth::user()['id'] ?? 0;
        $cur = (string)(Auth::user()['notify_mute'] ?? '');
        $muted = str_contains($cur,'automation');
        Database::run('UPDATE users SET notify_mute=? WHERE id=?', [$muted ? '':'automation', $uid]);
        flash('success', $muted ? 'Automation notifications unmuted.' : 'Automation notifications muted.');
        header('Location:'.url('/notifications'));exit;
    }

    /** Is this user muting automation notifications? */
    public static function muted(string $type): bool
    {
        $u = Auth::user();
        return $u && str_contains((string)($u['notify_mute'] ?? ''), $type);
    }
}
