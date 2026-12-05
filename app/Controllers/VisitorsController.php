<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\Audit;

final class VisitorsController
{
    private const STATUSES = ['new_visitor','awaiting_assignment','contact_attempted','contacted','awaiting_response','invited_back','returned','invited_gen12','connected_gen12','became_member','followup_completed','no_response','do_not_contact'];

    /** Public QR welcome page - no login required. */
    public function welcome(): void
    {
        (new View())->render('visitors/welcome', [
            'title' => 'Welcome to Springs of Life',
            'error' => $_SESSION['_welcome_error'] ?? null,
            'old'   => $_SESSION['_welcome_old'] ?? [],
        ], 'auth');
        unset($_SESSION['_welcome_error'], $_SESSION['_welcome_old']);
    }

    /** Public self check-in - captures first-time / returning / member / leader. */
    public function welcomeSubmit(): void
    {
        $name = trim(trim((string) ($_POST['first_name'] ?? '')) . ' ' . trim((string) ($_POST['surname'] ?? '')));
        $type = in_array($_POST['visitor_type'] ?? '', ['first_time','returning','member','leader','singout'], true) ? $_POST['visitor_type'] : 'first_time';
        if ($name === '') {
            $_SESSION['_welcome_error'] = 'Please enter your first name and surname.';
            $_SESSION['_welcome_old'] = $_POST;
            header('Location: ' . url('/welcome')); exit;
        }
        $empty = static fn ($v) => ($v === '' || $v === null) ? null : trim((string) $v);
        $phone = $empty($_POST['phone'] ?? '');
        if (strlen(preg_replace('/\D+/', '', (string) $phone)) < 6) {
            $_SESSION['_welcome_error'] = 'A valid phone / WhatsApp number is required.';
            $_SESSION['_welcome_old'] = $_POST;
            header('Location: ' . url('/welcome')); exit;
        }
        $email = $empty($_POST['email'] ?? '');
        $birth = $empty($_POST['birth_date'] ?? '');
        $birth = ($birth && preg_match('/^\d{4}-\d{2}-\d{2}$/', $birth)) ? $birth : null;
        $anniv = $empty($_POST['anniversary_date'] ?? '');
        $anniv = ($anniv && preg_match('/^\d{4}-\d{2}-\d{2}$/', $anniv)) ? $anniv : null;
        if ($birth === null) {
            $_SESSION['_welcome_error'] = 'Your date of birth is required.';
            $_SESSION['_welcome_old'] = $_POST;
            header('Location: ' . url('/welcome')); exit;
        }
        $service = $empty($_POST['service_attended'] ?? '');
        if ($type === 'singout' && $service === '') { $service = 'Singout'; }
        if ($service === null) {
            $_SESSION['_welcome_error'] = 'Please select the service you are attending.';
            $_SESSION['_welcome_old'] = $_POST;
            header('Location: ' . url('/welcome')); exit;
        }
        $heard = $empty($_POST['heard_about'] ?? '');
        $notes = $empty($_POST['notes'] ?? '');

        // Dedup: same name AND (same phone OR same date of birth) = duplicate → attendance only.
        // Same name but different phone AND different DOB = brand new visitor.
        $norm = static fn ($s) => preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $s)));
        $digits = static fn ($s) => preg_replace('/\D+/', '', (string) $s);
        $nameN = $norm($name); $phoneD = $digits($phone);
        $dup = static function (string $rn, ?string $rp, ?string $rd) use ($nameN, $phoneD, $birth, $norm, $digits): bool {
            if ($norm($rn) !== $nameN) return false;
            return ($phoneD !== '' && $digits($rp) !== '' && $digits($rp) === $phoneD)
                || ($birth !== null && $rd !== null && substr((string) $rd, 0, 10) === $birth);
        };
        $existing = null;
        foreach (Database::all('SELECT * FROM visitors') as $row) {
            if ($dup($row['name'], $row['phone'] ?? null, $row['birth_date'] ?? null)) { $existing = $row; break; }
        }
        $memberMatch = null;
        if (!$existing) {
            foreach (Database::all('SELECT id,name,phone,birth_date FROM members WHERE deleted_at IS NULL') as $row) {
                if ($dup($row['name'], $row['phone'] ?? null, $row['birth_date'] ?? null)) { $memberMatch = $row; break; }
            }
        }

        if ($existing) {
            $vid = (int) $existing['id'];
            Database::run('INSERT INTO visitor_visits (visitor_id, visit_date, service_attended, recorded_by) VALUES (?,?,?,NULL)',
                [$vid, date('Y-m-d'), $service]);
            Database::run("UPDATE visitors SET is_returning=1, last_contact_at=NOW(), birth_date=COALESCE(birth_date,?), anniversary_date=COALESCE(anniversary_date,?) WHERE id=?", [$birth, $anniv, $vid]);
            if (in_array($type, ['member','leader'], true) && !in_array($existing['visitor_type'] ?? '', ['member','leader'], true)) {
                Database::run('UPDATE visitors SET visitor_type=? WHERE id=?', [$type, $vid]);
            }
            Database::run('INSERT INTO follow_up_contacts (visitor_id, channel, outcome, note, contacted_by, contacted_at) VALUES (?,?,?,?,NULL,NOW())',
                [$vid, 'visit', 'replied', 'Self check-in via QR welcome page (' . $name . ')']);
            Audit::log('visitor_qr_return', 'visitors', "Returning visitor #{$vid} self check-in ({$type})", null);
            $this->welcomeThanks(true, $existing['name']);
            exit;
        }

        if ($memberMatch) {
            // Known member/leader - attendance entry only, not a new visitor.
            Database::run(
                'INSERT INTO visitors (name, phone, whatsapp_number, email, birth_date, anniversary_date, visit_date, is_returning, visitor_type, source, service_attended,
                 household_size, children_accompanying, heard_about, followup_consent, welcome_consent, thankyou_consent, priority, status, notes, referral)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$name, $phone, $phone, $email, $birth, $anniv, date('Y-m-d'), 1, $type, 'qr_welcome', $service,
                 null, null, $heard, isset($_POST['followup_consent']) ? 1 : 0, isset($_POST['welcome_consent']) ? 1 : 0, isset($_POST['thankyou_consent']) ? 1 : 0, 'normal',
                 in_array($type, ['member','leader','singout'], true) ? 'contacted' : 'returned',
                 $notes, $heard]
            );
            $mid = (int) Database::pdo()->lastInsertId();
            Database::run('INSERT INTO visitor_visits (visitor_id, visit_date, service_attended, recorded_by) VALUES (?,?,?,NULL)',
                [$mid, date('Y-m-d'), $service]);
            Audit::log('visitor_qr_attendance', 'visitors', "Member/leader #{$memberMatch['id']} attendance via QR ({$type})", null);
            $this->welcomeThanks(true, $name);
            exit;
        }

        Database::run(
            'INSERT INTO visitors (name, phone, whatsapp_number, email, birth_date, anniversary_date, visit_date, is_returning, visitor_type, source, service_attended,
             household_size, children_accompanying, heard_about, followup_consent, welcome_consent, thankyou_consent, priority, status, notes, referral)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$name, $phone, $phone, $email, $birth, $anniv, date('Y-m-d'), $type === 'returning' ? 1 : 0, $type, 'qr_welcome', $service,
             null, null, $heard, isset($_POST['followup_consent']) ? 1 : 0, isset($_POST['welcome_consent']) ? 1 : 0, isset($_POST['thankyou_consent']) ? 1 : 0, 'normal',
             in_array($type, ['member','leader','singout'], true) ? 'contacted' : 'new_visitor',
             $notes, $heard]
        );
        $id = (int) Database::pdo()->lastInsertId();

        Database::run('INSERT INTO visitor_visits (visitor_id, visit_date, service_attended, recorded_by) VALUES (?,?,?,NULL)',
            [$id, date('Y-m-d'), $service]);

        // Notify overseer + hospitality leader.
        foreach (Database::all("SELECT id FROM users WHERE is_active=1 AND role IN ('apostolic_overseer','hospitality_leader')") as $u) {
            Database::run('INSERT INTO notifications (user_id, type, message, link, is_read, created_at) VALUES (?,?,?,?,0,NOW())',
                [$u['id'], 'visitor', "QR check-in: {$name} (" . str_replace('_',' ',$type) . ")", url('/visitors/' . $id)]);
        }

        // Follow-up task (skip for declared members/leaders - they don't need visitor follow-up).
        if (!in_array($type, ['member','leader','singout'], true)) {
            Database::run(
                'INSERT INTO follow_ups (visitor_id, type, description, assigned_to, due_date, status, next_action, priority)
                 VALUES (?, ?, ?, NULL, DATE_ADD(CURDATE(), INTERVAL 2 DAY), ?, ?, ?)',
                [$id, 'visitor', "Welcome follow-up for {$name} (QR check-in)", 'pending', 'Call or WhatsApp welcome', 'normal']
            );
        }

        Audit::log('visitor_qr_checkin', 'visitors', "Visitor #{$id} self check-in via QR ({$type})", null);
        $this->welcomeThanks(false, $name);
    }

    private function welcomeThanks(bool $returning, string $name): void
    {
        (new View())->render('visitors/thanks', [
            'title' => 'Welcome', 'name' => $name, 'returning' => $returning,
        ], 'auth');
    }

    public function index(): void
    {
        Auth::require('visitors');

        $q = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $where = ['1=1']; $params = [];
        if ($q !== '') {
            $where[] = '(name LIKE ? OR phone LIKE ? OR email LIKE ?)';
            array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
        }
        if ($status !== '' && in_array($status, self::STATUSES, true)) { $where[] = 'status = ?'; $params[] = $status; }
        $w = implode(' AND ', $where);

        $rows = Database::all(
            "SELECT v.*, u.name AS assignee FROM visitors v LEFT JOIN users u ON u.id = v.assigned_to
             WHERE {$w} ORDER BY v.visit_date DESC, v.id DESC LIMIT 200", $params);

        $stats = [
            'new' => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE MONTH(visit_date)=MONTH(CURDATE()) AND YEAR(visit_date)=YEAR(CURDATE())"),
            'first' => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE is_returning=0"),
            'returning' => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE is_returning=1"),
            'returned' => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE status IN ('returned','connected_gen12','became_member')"),
            'members' => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE status='became_member'"),
            'gen12' => (int) Database::scalar("SELECT COUNT(*) FROM visitors WHERE status IN ('invited_gen12','connected_gen12')"),
        ];
        $totalVisitors = max(1, $stats['first'] + $stats['returning']);
        $stats['conversion'] = round($stats['members'] / $totalVisitors * 100, 1);

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        // QR codes are scanned by phones - localhost/127.0.0.1 is unreachable for them,
        // so swap in this machine's LAN IP when accessed locally.
        if (preg_match('/^(localhost|127\.0\.0\.1)/i', $host)) {
            $lanIp = gethostbyname(gethostname());
            if ($lanIp && $lanIp !== '127.0.0.1') {
                $host = preg_replace('/:\d+$/', '', $host); // drop port, keep clean host
                $host = $lanIp;
            }
        }
        $welcomeUrl = $scheme . '://' . $host . url('/welcome');

        (new View())->render('visitors/index', [
            'title' => 'Visitors', 'rows' => $rows, 'stats' => $stats,
            'q' => $q, 'status' => $status, 'statuses' => self::STATUSES,
            'welcomeUrl' => $welcomeUrl,
        ], 'app');
    }

    public function create(): void
    {
        Auth::require('visitors');
        (new View())->render('visitors/form', [
            'title' => 'Register Visitor', 'visitor' => null,
            'staff' => Database::all("SELECT id, name FROM users WHERE is_active=1 ORDER BY name"),
            'error' => $_SESSION['_visitor_error'] ?? null,
        ], 'app');
        unset($_SESSION['_visitor_error']);
    }

    public function store(): void
    {
        Auth::require('visitors');
        $v = $this->validated();
        Database::run(
            'INSERT INTO visitors (name, phone, whatsapp_number, email, visit_date, is_returning, service_attended,
             household_size, children_accompanying, heard_about, followup_consent, assigned_to, priority, status, notes, referral)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$v['name'], $v['phone'], $v['whatsapp_number'], $v['email'], $v['visit_date'], $v['is_returning'],
             $v['service_attended'], $v['household_size'], $v['children_accompanying'], $v['heard_about'],
             $v['followup_consent'], $v['assigned_to'], $v['priority'], $v['status'], $v['notes'], $v['heard_about']]
        );
        $id = (int) Database::pdo()->lastInsertId();

        // Log initial contact consent as first timeline entry.
        Database::run('INSERT INTO visitor_visits (visitor_id, visit_date, service_attended, recorded_by) VALUES (?,?,?,?)',
            [$id, $v['visit_date'], $v['service_attended'], Auth::user()['id'] ?? null]);

        // Automation: notify the assigned person (or overseer if unassigned).
        $notifyTo = $v['assigned_to'] ?: (int) (Database::scalar("SELECT id FROM users WHERE role='apostolic_overseer' LIMIT 1") ?? 0);
        if ($notifyTo) {
            Database::run('INSERT INTO notifications (user_id, type, message, link) VALUES (?,?,?,?)',
                [$notifyTo, 'visitor', "New visitor: {$v['name']} - follow-up " . ($v['status'] === 'awaiting_assignment' ? 'needs assignment' : 'assigned to you'), url('/visitors/' . $id)]);
        }

        // Auto-create a follow-up task.
        Database::run(
            'INSERT INTO follow_ups (visitor_id, type, description, assigned_to, due_date, status, next_action, priority)
             VALUES (?, ?, ?, ?, DATE_ADD(CURDATE(), INTERVAL 2 DAY), ?, ?, ?)',
            [$id, 'visitor', "First contact with visitor {$v['name']}", $v['assigned_to'], 'pending', 'Call or WhatsApp welcome', $v['priority']]
        );

        Audit::log('visitor_registered', 'visitors', "Visitor {$v['name']} registered", null);
        flash('success', 'Visitor registered - follow-up task created.');
        header('Location: ' . url('/visitors/' . $id));
        exit;
    }

    public function show(int $id): void
    {
        Auth::require('visitors');
        $v = Database::one('SELECT v.*, u.name AS assignee FROM visitors v LEFT JOIN users u ON u.id=v.assigned_to WHERE v.id=?', [$id]);
        if (!$v) { http_response_code(404); (new View())->render('errors/404', ['title' => 'Visitor not found'], 'app'); exit; }

        (new View())->render('visitors/show', [
            'title' => $v['name'], 'v' => $v,
            'staff' => Database::all('SELECT id, name FROM users WHERE is_active=1 ORDER BY name'),
            'visits' => Database::all('SELECT * FROM visitor_visits WHERE visitor_id=? ORDER BY visit_date DESC', [$id]),
            'contacts' => Database::all('SELECT c.*, u.name AS by_name FROM follow_up_contacts c LEFT JOIN users u ON u.id=c.contacted_by WHERE c.visitor_id=? ORDER BY c.contacted_at DESC LIMIT 30', [$id]),
            'followups' => Database::all('SELECT * FROM follow_ups WHERE visitor_id=? ORDER BY created_at DESC', [$id]),
            'member' => $v['converted_to_member_id'] ? Database::one('SELECT id, member_no, name FROM members WHERE id=? AND deleted_at IS NULL', [$v['converted_to_member_id']]) : null,
            'statuses' => self::STATUSES,
        ], 'app');
    }

    /** Update workflow status. */
    /** Activate full-system tracking for this visitor. */
    public function activateTracking(int $id): void
    {
        Auth::require('visitors');
        if (!in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','administration_leader'], true)) { http_response_code(403); exit; }
        Database::run('UPDATE visitors SET tracking_active=1, tracking_activated_at=NOW() WHERE id=?', [$id]);
        Audit::log('tracking_activated','visitor',"Visitor #{$id} tracking activated");
        flash('success','Tracking activated - all activity for this visitor is now recorded.');
        header('Location:'.url('/visitors/'.$id));exit;
    }

    public function updateStatus(int $id): void
    {
        Auth::require('visitors');
        $status = (string) ($_POST['status'] ?? '');
        if (in_array($status, self::STATUSES, true)) {
            Database::run('UPDATE visitors SET status=? WHERE id=?', [$status, $id]);
            $this->recordContact($id, 'other', 'status_change', 'Status changed to ' . str_replace('_', ' ', $status));
            Audit::log('visitor_status', 'visitors', "Visitor #{$id} → {$status}");
            flash('success', 'Status updated.');
        }
        header('Location: ' . url('/visitors/' . $id));
        exit;
    }

    /** Log a contact attempt (phone/whatsapp/sms/email/visit) with delivery outcome. */
    public function logContact(int $id): void
    {
        Auth::require('visitors');
        $channel = in_array($_POST['channel'] ?? '', ['phone','whatsapp','sms','email','visit','other'], true) ? $_POST['channel'] : 'phone';
        $outcome = in_array($_POST['outcome'] ?? '', ['sent','delivered','read','replied','failed','no_answer','wrong_number'], true) ? $_POST['outcome'] : 'sent';
        $this->recordContact($id, $channel, $outcome, trim((string) ($_POST['note'] ?? '')));
        Audit::log('contact_logged', 'visitors', "Contact logged for visitor #{$id} via {$channel}");
        flash('success', 'Contact logged.');
        header('Location: ' . url('/visitors/' . $id));
        exit;
    }

    private function recordContact(int $visitorId, string $channel, string $outcome, string $note): void
    {
        Database::run(
            'INSERT INTO follow_up_contacts (visitor_id, channel, outcome, note, contacted_by, contacted_at) VALUES (?,?,?,?,?,NOW())',
            [$visitorId, $channel, $outcome, $note ?: null, Auth::user()['id'] ?? null]
        );
        Database::run('UPDATE visitors SET last_contact_at = NOW() WHERE id = ?', [$visitorId]);
    }

    /** Assign follow-up owner. */
    public function assign(int $id): void
    {
        Auth::require('visitors');
        $assignee = (int) ($_POST['assigned_to'] ?? 0) ?: null;
        Database::run('UPDATE visitors SET assigned_to=?, status=? WHERE id=?',
            [$assignee, $assignee ? 'awaiting_assignment' : 'awaiting_assignment', $id]);
        // Keep workflow honest: assigned → awaiting first contact unless further along.
        if ($assignee) {
            Database::run("UPDATE visitors SET status='contact_attempted' WHERE id=? AND status='awaiting_assignment'", [$id]);
            Database::run('INSERT INTO notifications (user_id, type, message, link) VALUES (?,?,?,?)',
                [$assignee, 'assignment', 'You have been assigned a visitor follow-up', url('/visitors/' . $id)]);
        }
        Audit::log('visitor_assigned', 'visitors', "Visitor #{$id} assigned to user #{$assignee}");
        flash('success', 'Follow-up owner updated.');
        header('Location: ' . url('/visitors/' . $id));
        exit;
    }

    /** Record a return visit. */
    public function returnVisit(int $id): void
    {
        Auth::require('visitors');
        $date = trim((string) ($_POST['visit_date'] ?? '')) ?: date('Y-m-d');
        $service = trim((string) ($_POST['service_attended'] ?? ''));
        Database::run('INSERT INTO visitor_visits (visitor_id, visit_date, service_attended, recorded_by) VALUES (?,?,?,?)',
            [$id, $date, $service ?: null, Auth::user()['id'] ?? null]);
        Database::run("UPDATE visitors SET is_returning=1, status='returned' WHERE id=? AND status NOT IN ('became_member','do_not_contact')", [$id]);
        Audit::log('visitor_returned', 'visitors', "Visitor #{$id} returned on {$date}");
        flash('success', 'Return visit recorded.');
        header('Location: ' . url('/visitors/' . $id));
        exit;
    }

    /** Convert visitor → member without duplicating the person. */
    public function convert(int $id): void
    {
        Auth::require('members'); // conversion creates a member record
        $v = Database::one('SELECT * FROM visitors WHERE id=?', [$id]);
        if (!$v || $v['converted_to_member_id']) {
            flash('danger', 'This visitor is already converted or not found.');
            header('Location: ' . url('/visitors/' . $id));
            exit;
        }

        $nameParts = preg_split('/\s+/', trim($v['name']), 2);
        $first = $nameParts[0] ?? $v['name'];
        $sur = $nameParts[1] ?? '';
        $memberNo = 'SLP-' . str_pad((string) ((int) Database::scalar("SELECT MAX(CAST(SUBSTRING(member_no,5) AS UNSIGNED)) FROM members WHERE member_no LIKE 'SLP-%'") + 1), 4, '0', STR_PAD_LEFT);

        Database::pdo()->prepare(
            'INSERT INTO members (member_no, name, first_name, surname, phone, whatsapp_number, email, status, member_category, account_status, joined_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([$memberNo, $v['name'], $first, $sur, $v['phone'], $v['whatsapp_number'], $v['email'],
                    'active', 'new_member', 'active', $v['visit_date']]);
        $memberId = (int) Database::pdo()->lastInsertId();

        // Re-point history, preserve everything.
        Database::run('UPDATE follow_ups SET member_id=? WHERE visitor_id=?', [$memberId, $id]);
        Database::run('UPDATE visitors SET converted_to_member_id=?, status=? WHERE id=?', [$memberId, 'became_member', $id]);
        Database::run('INSERT INTO member_activities (member_id, action, description, user_id) VALUES (?,?,?,?)',
            [$memberId, 'converted_from_visitor', "Converted from visitor record #{$id} ({$v['name']}) - history preserved", Auth::user()['id'] ?? null]);

        Audit::log('visitor_converted', 'visitors', "Visitor #{$id} → member {$memberNo}");
        flash('success', "Visitor converted to member {$memberNo} - all history preserved.");
        header('Location: ' . url('/members/' . $memberId));
        exit;
    }

    private function validated(): array
    {
        $empty = static fn ($v) => ($v === '' || $v === null) ? null : trim((string) $v);
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            $_SESSION['_visitor_error'] = 'Visitor name is required.';
            header('Location: ' . url('/visitors/create')); exit;
        }
        $hh = (int) ($_POST['household_size'] ?? 0); $ch = (int) ($_POST['children_accompanying'] ?? 0);
        return [
            'name' => $name,
            'phone' => $empty($_POST['phone'] ?? ''),
            'whatsapp_number' => $empty($_POST['whatsapp_number'] ?? ''),
            'email' => $empty($_POST['email'] ?? ''),
            'visit_date' => $empty($_POST['visit_date'] ?? '') ?: date('Y-m-d'),
            'is_returning' => isset($_POST['is_returning']) ? 1 : 0,
            'service_attended' => $empty($_POST['service_attended'] ?? ''),
            'household_size' => $hh > 0 ? min($hh, 20) : null,
            'children_accompanying' => $ch > 0 ? min($ch, 20) : null,
            'heard_about' => $empty($_POST['heard_about'] ?? ''),
            'followup_consent' => isset($_POST['followup_consent']) ? 1 : 0,
            'assigned_to' => ($_POST['assigned_to'] ?? '') !== '' ? (int) $_POST['assigned_to'] : null,
            'priority' => in_array($_POST['priority'] ?? '', ['low','normal','high','urgent'], true) ? $_POST['priority'] : 'normal',
            'status' => in_array($_POST['status'] ?? '', self::STATUSES, true) ? $_POST['status'] : 'new_visitor',
            'notes' => $empty($_POST['notes'] ?? ''),
        ];
    }
}
