<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\View;
use App\Services\Audit;

/** Public Academy enrolment - free link, members only, Overseer/Admin approve. */
final class EnrollController
{
    /** GET /enroll - public form (no login). */
    public function show(): void
    {
        (new View())->render('enroll/index', [
            'title'  => 'Academy Enrolment',
            'error'  => $_SESSION['_enroll_error'] ?? null,
            'old'    => $_SESSION['_enroll_old'] ?? [],
            'members' => Database::all("SELECT id, name, member_no FROM members WHERE status='active' AND deleted_at IS NULL ORDER BY name"),
            'groups'  => Database::all("SELECT g.id, g.name, g.group_code, g.leader_id, u.name AS leader_name
                                        FROM gen12_groups g LEFT JOIN users u ON u.id = g.leader_id
                                        WHERE g.is_active = 1 ORDER BY g.name"),
        ], 'auth');
        unset($_SESSION['_enroll_error'], $_SESSION['_enroll_old']);
    }

    /** POST /enroll - submit enrolment request. */
    public function submit(): void
    {
        $fail = function (string $msg) {
            $_SESSION['_enroll_error'] = $msg;
            $_SESSION['_enroll_old'] = $_POST;
            header('Location: ' . url('/enroll'));
            exit;
        };

        $first    = trim((string) ($_POST['first_name'] ?? ''));
        $surname  = trim((string) ($_POST['surname'] ?? ''));
        $birthDate= trim((string) ($_POST['birth_date'] ?? ''));
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $groupId  = (int) ($_POST['gen12_group_id'] ?? 0);
        $leaderId = (int) ($_POST['leader_id'] ?? 0);

        if ($first === '') $fail('Please enter your first name.');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthDate)) $fail('Please enter your date of birth.');

        // ONLY existing, active church members can become students - never visitors.
        $m = Database::one("SELECT id, name, first_name, surname, birth_date, member_no, member_category, gen12_group_id, town
                            FROM members WHERE id=? AND status='active' AND deleted_at IS NULL
                            AND member_category NOT IN ('first_time_visitor','returning_visitor')", [$memberId]);
        if (!$m) $fail('Please choose your member record - only registered church members can enrol. Visitors cannot enrol.');

        // Identity check: first name must match; surname must match when both sides have one,
        // otherwise the date of birth must match (surname fallback = DOB).
        $norm = static fn (string $s) => (string) preg_replace('/[^a-z]/', '', strtolower(trim($s)));
        $parts = preg_split('/\s+/', trim((string) $m['name'])) ?: [];
        $mFirst   = $m['first_name'] ?: ($parts[0] ?? '');
        $mSurname = $m['surname'] ?: (count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '');
        $firstOk  = $norm($first) !== '' && $norm($first) === $norm((string) $mFirst);
        $surOk    = ($norm($surname) === '' && $norm($mSurname) === '') ? true : ($norm($surname) !== '' && $norm($surname) === $norm((string) $mSurname));
        $dobOk    = $m['birth_date'] ? substr((string) $m['birth_date'], 0, 10) === $birthDate : true;
        if (!$firstOk || !($surOk || $dobOk)) {
            $fail('Your name and date of birth do not match the selected member record. Only the member themselves can enrol.');
        }

        if (Database::scalar('SELECT COUNT(*) FROM learner_profiles WHERE member_id=?', [$memberId])) {
            $fail('This member already has an enrolment (pending or approved).');
        }

        // GEN12 group + leader: use the member's assigned group, else the one chosen on the form.
        $effGroupId = (int) ($m['gen12_group_id'] ?? 0) ?: $groupId;
        $group = $effGroupId ? Database::one('SELECT g.*, u.name AS leader_name FROM gen12_groups g LEFT JOIN users u ON u.id=g.leader_id WHERE g.id=?', [$effGroupId]) : null;
        if ($groupId && !$group) $fail('The selected GEN12 group is not valid.');
        // If a group was chosen and the member had none, assign it now.
        if ($groupId && empty($m['gen12_group_id'])) {
            Database::run('UPDATE members SET gen12_group_id=? WHERE id=?', [$groupId, $memberId]);
        }

        $hasLeader = $group && !empty($group['leader_id']);
        $needsReview = !$hasLeader; // no group at all, or group has no leader

        $no = 'LRN-' . str_pad((string) ((int) Database::scalar('SELECT COUNT(*) FROM learner_profiles') + 1), 4, '0', STR_PAD_LEFT);
        Database::run("INSERT INTO learner_profiles (member_id, learner_no, academy_level, level_id, progress_pct, status, enrolled_at)
                       VALUES (?,?,1,1,0,'pending',NOW())", [$memberId, $no]);

        // Notify Overseer + Admin - they are the only ones who can approve/decline.
        $grpTxt = $group ? "{$group['name']}" : 'NO GEN12 GROUP';
        $ldrTxt = $hasLeader ? ($group['leader_name'] ?? 'leader #'.$group['leader_id']) : 'NO GEN12 LEADER';
        $flag = $needsReview ? ' - ⚠ NOT under a GEN12 leader/group - approve or decline' : '';
        $msg = "Academy enrolment request: {$m['name']} ({$m['member_no']}) - GEN12: {$grpTxt} / Leader: {$ldrTxt}{$flag}";
        foreach (Database::all("SELECT id FROM users WHERE role IN ('apostolic_overseer','administration_leader') AND is_active=1") as $o) {
            Database::run("INSERT INTO notifications (user_id,type,message,link,town) VALUES (?,'academy_enrollment',?,?,?)",
                [$o['id'], $msg, '/academy/enrollments', $m['town'] ?? null]);
        }
        Audit::log('academy_enrollment_requested', 'academy', "Public enrol request member #{$memberId} ({$m['member_no']}) group " . ($effGroupId ?: 'none'));

        (new View())->render('enroll/success', [
            'title' => 'Request Received',
            'name'  => $m['name'],
        ], 'auth');
    }
}
