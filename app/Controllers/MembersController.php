<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Services\Audit;

final class MembersController
{
    private const PER_PAGE = 20;

    public function index(): void
    {
        Auth::require('members');

        $q      = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        $cat    = (string) ($_GET['category'] ?? '');
        $group  = (string) ($_GET['group'] ?? '');
        $page   = max(1, (int) ($_GET['page'] ?? 1));

        $where = ['1=1'];
        $params = [];

        // Row-level scope (IDOR protection).
        $scope = \App\Services\Scope::members('m');
        $where[] = $scope['sql'];
        $params  = array_merge($params, $scope['params']);

        if ($q !== '') {
            $where[] = '(m.name LIKE ? OR m.first_name LIKE ? OR m.surname LIKE ? OR m.member_no LIKE ? OR m.phone LIKE ? OR m.email LIKE ?)';
            $like = "%{$q}%";
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        if ($status !== '' && in_array($status, ['active','inactive','transferred','deceased'], true)) {
            $where[] = 'm.status = ?'; $params[] = $status;
        }
        if ($cat !== '') { $where[] = 'm.member_category = ?'; $params[] = $cat; }
        if ($group !== '') { $where[] = 'm.gen12_group_id = ?'; $params[] = (int) $group; }

        $whereSql = implode(' AND ', $where);
        $total = (int) Database::scalar("SELECT COUNT(*) FROM members m WHERE {$whereSql}", $params);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($page, $pages);

        $rows = Database::all(
            "SELECT m.*, g.name AS group_name, y.team_id AS youth_team_id
             FROM members m LEFT JOIN gen12_groups g ON g.id = m.gen12_group_id
             LEFT JOIN youth_profiles y ON y.member_id = m.id
             WHERE {$whereSql}
             ORDER BY m.name ASC
             LIMIT " . self::PER_PAGE . " OFFSET " . (($page - 1) * self::PER_PAGE),
            $params
        );

        // Remember this exact list URL (page + filters) so Remove can return here.
        $_SESSION['members_list_url'] = $_SERVER['REQUEST_URI'] ?? '/members';

        $groups = Database::all('SELECT id, name FROM gen12_groups WHERE is_active = 1 ORDER BY name');
        $youthTeams = Database::all('SELECT t.id, t.name, t.leader_id, COALESCE((SELECT m2.name FROM members m2 WHERE m2.user_id=t.leader_user_id AND m2.deleted_at IS NULL LIMIT 1), lm.name, u.name) AS leader_name FROM youth_teams t LEFT JOIN members lm ON lm.id=t.leader_id LEFT JOIN users u ON u.id=t.leader_user_id WHERE t.is_active = 1 ORDER BY t.name');
        $stats = [
            'total'   => (int) Database::scalar("SELECT COUNT(*) FROM members m WHERE {$scope['sql']}", $scope['params']),
            'active'  => (int) Database::scalar("SELECT COUNT(*) FROM members m WHERE m.status='active' AND m.deleted_at IS NULL AND {$scope['sql']}", $scope['params']),
            'new30'   => (int) Database::scalar("SELECT COUNT(*) FROM members m WHERE m.joined_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND {$scope['sql']}", $scope['params']),
        ];

        (new View())->render('members/index', [
            'title' => 'Members', 'rows' => $rows, 'groups' => $groups,
            'q' => $q, 'status' => $status, 'cat' => $cat, 'group' => $group,
            'youthTeams' => $youthTeams,
            'page' => $page, 'pages' => $pages, 'total' => $total, 'stats' => $stats,
        ], 'app');
    }

    public function create(): void
    {
        Auth::require('members');
        (new View())->render('members/form', [
            'title' => 'Register Member', 'member' => null,
            'groups' => $this->groups(), 'lanes' => $this->lanes(),
            'dupes' => $_SESSION['_member_dupes'] ?? [], 'error' => $_SESSION['_member_error'] ?? null,
        ], 'app');
        unset($_SESSION['_member_dupes'], $_SESSION['_member_error']);
    }

    public function store(): void
    {
        Auth::require('members');
        $data = $this->validated();
        $dupes = $this->findDuplicates($data);

        if ($dupes && empty($_POST['confirm_duplicate'])) {
            $_SESSION['_member_dupes'] = $dupes;
            $_SESSION['_flash'][] = ['type' => 'info', 'message' => 'Possible duplicate profiles found - review below or confirm to create anyway.'];
            $this->backToForm(null);
        }

        $memberNo = $this->nextMemberNo();
        $id = Database::pdo()->lastInsertId() ?: null;

        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO members (member_no, name, first_name, surname, preferred_name, phone, whatsapp_number, email,
             gender, birth_date, address, emergency_contact_name, emergency_contact_phone, gen12_group_id, lane_id,
             ministry_involvement, baptism_date, dedication_date, consent_whatsapp, consent_sms, consent_email,
             status, member_category, account_status, joined_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $memberNo, $data['name'], $data['first_name'], $data['surname'], $data['preferred_name'],
            $data['phone'], $data['whatsapp_number'], $data['email'], $data['gender'], $data['birth_date'],
            $data['address'], $data['emergency_contact_name'], $data['emergency_contact_phone'],
            $data['gen12_group_id'], $data['lane_id'], $data['ministry_involvement'],
            $data['baptism_date'], $data['dedication_date'],
            $data['consent_whatsapp'], $data['consent_sms'], $data['consent_email'],
            $data['status'], $data['member_category'], $data['account_status'], $data['joined_at'],
        ]);
        $newId = (int) $pdo->lastInsertId();
        Database::run('UPDATE members SET country=?, region=?, town=? WHERE id=?', [$data['country'], $data['region'], $data['town'], $newId]);

        $this->handlePhoto($newId);
        $this->logActivity($newId, 'registered', "Member registered as {$memberNo}");
        Audit::log('member_created', 'members', "Member {$memberNo} created", null);
        flash('success', "Member {$memberNo} registered successfully.");
        header('Location: ' . url('/members/' . $newId));
        exit;
    }

    public function show(int $id): void
    {
        Auth::require('members');
        $member = $this->find($id);
        $deleted = false;
        // Overseer can still open a recycled profile - it shows a removed state instead of 404.
        if (!$member && (Auth::user()['role'] ?? '') === 'apostolic_overseer') {
            $member = Database::one(
                "SELECT m.*, g.name AS group_name FROM members m LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id WHERE m.id=?",
                [$id]
            );
            $deleted = $member !== null && $member['deleted_at'] !== null;
        }
        if (!$member) { $this->notFound(); }

        $this->logActivity($id, 'profile_view', 'Profile viewed');

        (new View())->render('members/show', [
            'title' => $member['name'],
            'member' => $member,
            'group' => Database::one('SELECT * FROM gen12_groups WHERE id = ?', [$member['gen12_group_id']]),
            'leader' => $member['gen12_group_id']
                ? Database::one('SELECT u.name FROM users u JOIN gen12_groups g ON g.leader_id = u.id WHERE g.id = ?', [$member['gen12_group_id']])
                : null,
            'lane' => $member['lane_id'] ? Database::one('SELECT * FROM leadership_lanes WHERE id = ?', [$member['lane_id']]) : null,
            'learner' => Database::one('SELECT * FROM learner_profiles WHERE member_id = ?', [$id]),
            'certs' => Database::all('SELECT * FROM academy_certificates WHERE member_id = ? ORDER BY created_at DESC', [$id]),
            'attendance' => Database::all('SELECT a.*, g.name AS group_name FROM attendance a JOIN gen12_groups g ON g.id=a.group_id WHERE a.group_id = ? ORDER BY meeting_date DESC LIMIT 12', [$member['gen12_group_id'] ?? 0]),
            'followups' => Database::all('SELECT * FROM follow_ups WHERE member_id = ? ORDER BY created_at DESC LIMIT 15', [$id]),
            'activities' => Database::all('SELECT a.*, u.name AS user_name FROM member_activities a LEFT JOIN users u ON u.id=a.user_id WHERE a.member_id = ? ORDER BY a.created_at DESC LIMIT 30', [$id]),
            'canMerge' => $this->canMerge(),
            'deleted' => $deleted,
            'canFinance' => Auth::can('finance'),
            'canPastoral' => Auth::can('pastoral'),
            'dupes' => $this->findDuplicates($member),
            'journey' => $this->buildJourney($member),
        ], 'app');
    }

    /** Unified spiritual-development timeline - one chronological member journey. */
    private function buildJourney(array $m): array
    {
        $j = [];
        $id = (int)$m['id'];
        if (!empty($m['joined_at'])) $j[] = ['date'=>$m['joined_at'],'icon'=>'👤','title'=>'Became a member','detail'=>$m['member_no']];
        foreach (Database::all("SELECT visit_date,is_returning,status FROM visitors WHERE converted_to_member_id=? ORDER BY visit_date",[$id]) as $v)
            $j[] = ['date'=>$v['visit_date'],'icon'=>'✝️','title'=>($v['is_returning']?'Returning visit':'First visit'),'detail'=>'Visitor → member'];
        foreach (Database::all("SELECT created_at,due_date,status,type FROM follow_ups WHERE member_id=? ORDER BY created_at LIMIT 20",[$id]) as $f)
            $j[] = ['date'=>$f['created_at'],'icon'=>'📞','title'=>'Follow-up '.($f['status']==='completed'?'completed':'assigned'),'detail'=>ucwords(str_replace('_',' ',$f['type']))];
        $lp = Database::one('SELECT * FROM learner_profiles WHERE member_id=?',[$id]);
        if ($lp) {
            $j[] = ['date'=>$lp['enrolled_at'] ?? $lp['created_at'] ?? date('Y-m-d'),'icon'=>'🎓','title'=>'Enrolled in Academy','detail'=>'Level '.(int)$lp['academy_level'].' - '.(int)$lp['progress_pct'].'%'];
            foreach (Database::all("SELECT l.title,lp2.completed_at FROM lesson_progress lp2 JOIN academy_lessons l ON l.id=lp2.lesson_id WHERE lp2.member_id=? AND lp2.status='completed' ORDER BY lp2.completed_at LIMIT 30",[$id]) as $lc)
                if ($lc['completed_at']) $j[] = ['date'=>$lc['completed_at'],'icon'=>'📖','title'=>'Lesson completed','detail'=>$lc['title']];
            foreach (Database::all("SELECT title,issued_at,created_at FROM academy_certificates WHERE member_id=? ORDER BY created_at",[$id]) as $c)
                $j[] = ['date'=>$c['issued_at'] ?? $c['created_at'],'icon'=>'🏅','title'=>'Certificate earned','detail'=>$c['title']];
        }
        $y = Database::one('SELECT joined_youth FROM youth_profiles WHERE member_id=?',[$id]);
        if ($y && $y['joined_youth']) $j[] = ['date'=>$y['joined_youth'],'icon'=>'🔥','title'=>'Joined Youth Ministry','detail'=>''];
        $nAtt = (int)Database::scalar("SELECT COUNT(*) FROM attendance_records ar JOIN attendance_sessions s ON s.id=ar.session_id WHERE ar.member_id=? AND ar.status='present'",[$id]);
        if ($nAtt) $j[] = ['date'=>date('Y-m-d'),'icon'=>'📅','title'=>$nAtt.' services attended','detail'=>'Cumulative'];
        usort($j, function($a,$b){ return strcmp((string)$a['date'],(string)$b['date']); });
        return array_reverse($j);
    }

    public function edit(int $id): void
    {
        Auth::require('members');
        $member = $this->find($id);
        if (!$member) { $this->notFound(); }
        (new View())->render('members/form', [
            'title' => 'Edit ' . $member['name'], 'member' => $member,
            'groups' => $this->groups(), 'lanes' => $this->lanes(),
            'dupes' => [], 'error' => $_SESSION['_member_error'] ?? null,
        ], 'app');
        unset($_SESSION['_member_error']);
    }

    public function update(int $id): void
    {
        Auth::require('members');
        $member = $this->find($id);
        if (!$member) { $this->notFound(); }
        $data = $this->validated();
        $this->handlePhoto($id);

        Database::run(
            'UPDATE members SET name=?, first_name=?, surname=?, preferred_name=?, phone=?, whatsapp_number=?, email=?,
             gender=?, birth_date=?, address=?, emergency_contact_name=?, emergency_contact_phone=?, gen12_group_id=?,
             lane_id=?, ministry_involvement=?, baptism_date=?, dedication_date=?, consent_whatsapp=?, consent_sms=?,
             consent_email=?, status=?, member_category=?, account_status=?, joined_at=? WHERE id=?',
            [
                $data['name'], $data['first_name'], $data['surname'], $data['preferred_name'], $data['phone'],
                $data['whatsapp_number'], $data['email'], $data['gender'], $data['birth_date'], $data['address'],
                $data['emergency_contact_name'], $data['emergency_contact_phone'], $data['gen12_group_id'],
                $data['lane_id'], $data['ministry_involvement'], $data['baptism_date'], $data['dedication_date'],
                $data['consent_whatsapp'], $data['consent_sms'], $data['consent_email'], $data['status'],
                $data['member_category'], $data['account_status'], $data['joined_at'], $id,
            ]
        );

        Database::run('UPDATE members SET country=?, region=?, town=? WHERE id=?', [$data['country'], $data['region'], $data['town'], $id]);
        $this->logActivity($id, 'updated', 'Member record updated');
        Audit::log('member_updated', 'members', "Member {$member['member_no']} updated");
        flash('success', 'Member record updated.');
        header('Location: ' . url('/members/' . $id));
        exit;
    }

    /** Merge a duplicate INTO this member (authorised roles only). */
    /** Activate full-system tracking for this person. */
    public function activateTracking(int $id): void
    {
        Auth::require('members');
        // Tracking activation is restricted: Overseer, First Lady, Admin Head/Team only.
        if (!in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','administration_leader'], true)) { http_response_code(403); exit; }
        Database::run('UPDATE members SET tracking_active=1, tracking_activated_at=NOW() WHERE id=?', [$id]);
        Audit::log('tracking_activated','member',"Member #{$id} tracking activated");
        flash('success','Tracking activated - all activity for this person is now recorded.');
        header('Location:'.url('/members/'.$id));exit;
    }

    /** Soft-delete: move profile to the recycle bin - hidden everywhere, tracking off, login blocked. All records kept. */
    public function destroy(int $id): void
    {
        Auth::require('members');
        if ((Auth::user()['role'] ?? '') !== 'apostolic_overseer') {
            http_response_code(403); exit;
        }
        $member = Database::one('SELECT * FROM members WHERE id=? AND deleted_at IS NULL', [$id]);
        if (!$member) { $this->notFound(); }

        Database::run(
            "UPDATE members SET deleted_at=NOW(), tracking_active=0, account_status='suspended' WHERE id=?",
            [$id]
        );
        Audit::log('member_removed', 'members', "Member {$member['member_no']} ({$member['name']}) moved to recycle bin - tracking stopped");
        flash('success', $member['name'] . ' removed - profile hidden everywhere and moved to the recycle bin in Settings.');
        // Stay on the same list page (with filters/page) - explicit back param wins,
        // otherwise return to the last members list the user was on.
        $back = (string) ($_SESSION['members_list_url'] ?? ($_POST['back'] ?? ''));
        $back = preg_replace('#/members/\d+(/edit)?$#', '/members', $back); // never land on a deleted profile
        $back .= '#members-table';
        $target = (str_starts_with($back, '/') ? $back : url('/members'));
        header('Location: ' . $target);
        exit;
    }

    /** Restore a recycled profile - everything comes back; tracking stays off until re-activated. */
    public function restore(int $id): void
    {
        Auth::require('members');
        if ((Auth::user()['role'] ?? '') !== 'apostolic_overseer') { http_response_code(403); exit; }
        $member = Database::one('SELECT * FROM members WHERE id=? AND deleted_at IS NOT NULL', [$id]);
        if (!$member) { $this->notFound(); }

        Database::run(
            "UPDATE members SET deleted_at=NULL, account_status='active', status='active' WHERE id=?",
            [$id]
        );
        Audit::log('member_restored', 'members', "Member {$member['member_no']} ({$member['name']}) restored from recycle bin");
        flash('success', $member['name'] . ' restored - press TRACK on their profile to resume tracking.');
        header('Location: ' . url('/settings'));
        exit;
    }

    /** Permanently delete - Overseer only. Wipes the member and all linked records. */
    public function purge(int $id): void
    {
        Auth::require('members');
        if ((Auth::user()['role'] ?? '') !== 'apostolic_overseer') { http_response_code(403); exit; }
        $member = Database::one('SELECT * FROM members WHERE id=? AND deleted_at IS NOT NULL', [$id]);
        if (!$member) { $this->notFound(); }

        // Best-effort wipe of every record linked to this member.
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
        ] as $sql) {
            try { Database::run($sql, [$id]); } catch (\Throwable $e) { /* keep going - wipe what we can */ }
        }
        Audit::log('member_purged', 'members', "Member {$member['member_no']} ({$member['name']}) PERMANENTLY deleted - all records wiped");
        flash('success', $member['name'] . ' permanently deleted - all records wiped.');
        header('Location: ' . url('/settings'));
        exit;
    }

    /** Inline GEN12 group assignment from the members directory. */
    public function assignGroup(int $id): void
    {
        Auth::require('members');
        $member = $this->find($id);
        if (!$member) { $this->notFound(); }

        $gid = (int) ($_POST['gen12_group_id'] ?? 0);
        // GEN12 group leaders may only assign inside their own group.
        if ((Auth::user()['role'] ?? '') === 'gen12_group_leader') {
            $gid = (int) (Database::scalar('SELECT leader_group_id FROM users WHERE id=?', [Auth::user()['id']]) ?: 0);
        }
        if ($gid > 0 && !Database::scalar('SELECT id FROM gen12_groups WHERE id=?', [$gid])) {
            flash('error', 'Invalid GEN12 group.');
        } else {
            Database::run('UPDATE members SET gen12_group_id=? WHERE id=?', [$gid ?: null, $id]);
            $this->logActivity($id, 'group_assigned', 'GEN12 group assignment updated');
            Audit::log('member_group_assigned', 'members', "Member {$member['member_no']} → group #{$gid}");
            flash('success', $member['name'] . ' assigned to group.');
        }
        $back = (string) ($_SESSION['members_list_url'] ?? '/members');
        $sep = str_contains($back, '#') ? '' : '#member-' . $id;
        header('Location: ' . (str_starts_with($back, '/') ? $back . $sep : url('/members')));
        exit;
    }

    /** Inline status change (Active / Inactive / Deceased) from the members directory. */
    public function updateStatus(int $id): void
    {
        Auth::require('members');
        $member = $this->find($id);
        if (!$member) { $this->notFound(); }

        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($status, ['active','inactive','deceased'], true)) {
            flash('error', 'Invalid status.');
        } else {
            Database::run('UPDATE members SET status=? WHERE id=?', [$status, $id]);
            $this->logActivity($id, 'status_changed', "Status changed to {$status}");
            Audit::log('member_status_changed', 'members', "Member {$member['member_no']} status → {$status}");
            flash('success', $member['name'] . ' marked ' . $status . '.');
        }
        $back = (string) ($_SESSION['members_list_url'] ?? '/members');
        $back .= '#member-' . $id;
        header('Location: ' . (str_starts_with($back, '/') ? $back : url('/members')));
        exit;
    }

    /** Inline youth-team assignment from the members directory. */
    public function assignYouthTeam(int $id): void
    {
        Auth::require('members');
        $member = $this->find($id);
        if (!$member) { $this->notFound(); }

        $raw = (string) ($_POST['team_id'] ?? '0');
        $isLeader = str_starts_with($raw, 'lead_');
        $tid = (int) ($isLeader ? substr($raw, 5) : $raw);
        if ($tid > 0 && !Database::scalar('SELECT id FROM youth_teams WHERE id=? AND is_active=1', [$tid])) {
            flash('error', 'Invalid youth team.');
        } else {
            if ($tid > 0) {
                Database::run(
                    "INSERT INTO youth_profiles (member_id, team_id, status, joined_youth)
                     VALUES (?, ?, 'active', CURDATE())
                     ON DUPLICATE KEY UPDATE team_id=VALUES(team_id), status='active'",
                    [$id, $tid]
                );
            } else {
                Database::run('UPDATE youth_profiles SET team_id=NULL WHERE member_id=?', [$id]);
            }
            // Team-leader designation lives on the team record (leader_id = member).
            Database::run('UPDATE youth_teams SET leader_id=NULL WHERE leader_id=?', [$id]);
            if ($isLeader && $tid > 0) {
                Database::run('UPDATE youth_teams SET leader_id=? WHERE id=?', [$id, $tid]);
            }
            $this->logActivity($id, 'youth_team_assigned', "Youth team assignment updated (team #{$tid}" . ($isLeader ? ', as team leader' : '') . ')');
            Audit::log('member_youth_team', 'members', "Member {$member['member_no']} → youth team #{$tid}" . ($isLeader ? ' (team leader)' : ''));
            flash('success', $member['name'] . ($isLeader ? ' set as team leader.' : ' youth team updated.'));
        }
        $back = (string) ($_SESSION['members_list_url'] ?? '/members');
        $back .= '#member-' . $id;
        header('Location: ' . (str_starts_with($back, '/') ? $back : url('/members')));
        exit;
    }

    public function merge(int $id): void
    {
        Auth::require('members');
        if (!$this->canMerge()) {
            http_response_code(403);
            (new View())->render('errors/403', ['title' => 'Merge not permitted'], 'app');
            exit;
        }
        $target = $this->find($id);
        $sourceId = (int) ($_POST['source_id'] ?? 0);
        $source = $sourceId ? $this->find($sourceId) : null;
        if (!$target || !$source || $sourceId === $id) {
            flash('danger', 'Invalid merge request.');
            header('Location: ' . url('/members/' . $id));
            exit;
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            // Re-point all related records to the surviving member.
            foreach (['follow_ups' => 'member_id', 'academy_certificates' => 'member_id',
                      'learner_profiles' => 'member_id', 'member_activities' => 'member_id'] as $table => $col) {
                // learner_profiles.member_id is UNIQUE - skip if target already has one.
                if ($table === 'learner_profiles' && Database::one('SELECT id FROM learner_profiles WHERE member_id = ?', [$id])) {
                    Database::run("UPDATE {$table} SET member_id = NULL WHERE member_id = ?", [$sourceId]);
                    continue;
                }
                Database::run("UPDATE {$table} SET {$col} = ? WHERE {$col} = ?", [$id, $sourceId]);
            }
            Database::run('UPDATE visitors SET converted_to_member_id = ? WHERE converted_to_member_id = ?', [$id, $sourceId]);
            // Mark source as merged/archived - never hard-delete (audit trail).
            Database::run("UPDATE members SET status='archived', member_category='archived_member', account_status='archived', name=CONCAT(name,' [MERGED→', ?) WHERE id=?", [$target['member_no'], $sourceId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            flash('danger', 'Merge failed: ' . $e->getMessage());
            header('Location: ' . url('/members/' . $id));
            exit;
        }

        $this->logActivity($id, 'merged', "Merged duplicate {$source['member_no']} ({$source['name']}) into this record");
        Audit::log('member_merged', 'members', "Merged {$source['member_no']} → {$target['member_no']}");
        flash('success', "Duplicate {$source['member_no']} merged successfully.");
        header('Location: ' . url('/members/' . $id));
        exit;
    }

    /** Bulk member import - CSV: name,phone,email,gender,birth_date,gen12_group(optional name) */
    public function import(): void
    {
        Auth::require('members');
        if (!in_array(Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','administration_leader'], true)) { http_response_code(403); exit; }
        if (empty($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) { flash('error','Upload a CSV file.'); header('Location:'.url('/members')); exit; }
        $fh = fopen($_FILES['csv']['tmp_name'], 'r');
        if (!$fh) { flash('error','Could not read file.'); header('Location:'.url('/members')); exit; }
        $header = fgetcsv($fh); $imported=0; $skipped=0; $errors=[];
        $groups = array_column(Database::all('SELECT id,name FROM gen12_groups'), 'id', 'name');
        while (($row = fgetcsv($fh)) !== false) {
            if (count($row) < 2 || trim($row[0]) === '') { $skipped++; continue; }
            $c0=trim((string)($row[0]??''));$c1=trim((string)($row[1]??''));$c2=trim((string)($row[2]??''));$numLead=preg_match('/^[0-9]+$/',$c0)&&$c1!==''&&!preg_match('/^[0-9+()\s-]+$/',$c1);if($numLead){$name=trim($c1.' '.$c2);$fImp=$c1;$sImp=$c2!==''?$c2:null;$pImp=trim((string)($row[3]??''))?:null;$eImp=trim((string)($row[4]??''));$eImp=($eImp!==''&&str_contains($eImp,'@'))?$eImp:null;}else{$name=$c0;$parts=preg_split('/\s+/',$name,2);$fImp=$parts[0]??$name;$sImp=$parts[1]??null;$pImp=$c1!==''?$c1:null;$eImp=($c2!==''&&str_contains($c2,'@'))?$c2:null;}
            // Skip duplicates: same first+surname or same full name already in members (or earlier this file).
            $dupSql = "SELECT id FROM members WHERE (first_name <=> ? AND surname <=> ?) OR name = ? LIMIT 1";
            $dupParams = [$fImp ?? null, $sImp ?? '', $name];
            if (Database::scalar($dupSql, $dupParams)) { $skipped++; continue; }
            static $seenNames = [];
            $nameKey = mb_strtolower(trim($name));
            if (isset($seenNames[$nameKey])) { $skipped++; continue; }
            $seenNames[$nameKey] = true;            $gid = null;
            if (!empty($row[5]) && isset($groups[trim($row[5])])) $gid = (int)$groups[trim($row[5])];
            try {
                Database::run('INSERT INTO members (member_no,name,first_name,surname,phone,email,gender,birth_date,gen12_group_id,status,member_category,account_status,joined_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,CURDATE())',
                    [$this->nextMemberNo(), $name, $fImp, $sImp, $pImp, $eImp, null, null, $gid, 'active', 'member', 'active']);
                $imported++;
            } catch (\Throwable $e) { $skipped++; $errors[] = $name.': '.$e->getMessage(); }
        }
        fclose($fh);
        Audit::log('members_imported','members',"Imported {$imported}, skipped {$skipped}");
        flash('success',"Imported {$imported} members".($skipped?", skipped {$skipped}":'').'.');
        header('Location:'.url('/members'));exit;
    }

    public function export(): void
    {
        Auth::require('members');
        $scope = \App\Services\Scope::members('m');
        $rows = Database::all(
            "SELECT m.member_no, m.name, m.phone, m.email, m.status, m.member_category, m.joined_at, g.name AS group_name
             FROM members m LEFT JOIN gen12_groups g ON g.id = m.gen12_group_id
             WHERE {$scope['sql']} ORDER BY m.name",
            $scope['params']
        );
        Audit::log('members_exported', 'members', count($rows) . ' rows exported');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="members-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Member No', 'Name', 'Phone', 'Email', 'Status', 'Category', 'GEN12 Group', 'Joined']);
        foreach ($rows as $r) {
            fputcsv($out, [$r['member_no'], $r['name'], $r['phone'], $r['email'], $r['status'], $r['member_category'], $r['group_name'], $r['joined_at']]);
        }
        fclose($out);
        exit;
    }

    // ------------------------------------------------------------------

    private function find(int $id): ?array
    {
        $scope = \App\Services\Scope::members('m');
        return Database::one(
            "SELECT m.*, g.name AS group_name FROM members m LEFT JOIN gen12_groups g ON g.id=m.gen12_group_id
             WHERE m.id = ? AND m.deleted_at IS NULL AND ({$scope['sql']})",
            array_merge([$id], $scope['params'])
        );
    }

    private function validated(): array
    {
        $first = trim((string) ($_POST['first_name'] ?? ''));
        $sur   = trim((string) ($_POST['surname'] ?? ''));
        $name  = trim($first . ' ' . $sur) !== '' ? trim($first . ' ' . $sur) : trim((string) ($_POST['name'] ?? ''));
        if ($name === '') {
            $_SESSION['_member_error'] = 'Name is required.';
            $this->backToForm(isset($_POST['member_id']) ? (int) $_POST['member_id'] : null);
        }

        $empty = static fn ($v) => ($v === '' || $v === null) ? null : $v;
        $joined = trim((string) ($_POST['joined_at'] ?? '')) ?: date('Y-m-d');

        return [
            'name' => $name,
            'first_name' => $empty($first), 'surname' => $empty($sur),
            'preferred_name' => $empty(trim((string) ($_POST['preferred_name'] ?? ''))),
            'phone' => $empty(trim((string) ($_POST['phone'] ?? ''))),
            'whatsapp_number' => $empty(trim((string) ($_POST['whatsapp_number'] ?? ''))),
            'email' => $empty(trim((string) ($_POST['email'] ?? ''))),
            'gender' => in_array($_POST['gender'] ?? '', ['male','female','other'], true) ? $_POST['gender'] : null,
            'birth_date' => $empty(trim((string) ($_POST['birth_date'] ?? ''))),
            'address' => $empty(trim((string) ($_POST['address'] ?? ''))),
            'emergency_contact_name' => $empty(trim((string) ($_POST['emergency_contact_name'] ?? ''))),
            'emergency_contact_phone' => $empty(trim((string) ($_POST['emergency_contact_phone'] ?? ''))),
            'gen12_group_id' => ($_POST['gen12_group_id'] ?? '') !== '' ? (int) $_POST['gen12_group_id'] : null,
            'lane_id' => ($_POST['lane_id'] ?? '') !== '' ? (int) $_POST['lane_id'] : null,
            'ministry_involvement' => $empty(trim((string) ($_POST['ministry_involvement'] ?? ''))),
            'baptism_date' => $empty(trim((string) ($_POST['baptism_date'] ?? ''))),
            'dedication_date' => $empty(trim((string) ($_POST['dedication_date'] ?? ''))),
            'consent_whatsapp' => isset($_POST['consent_whatsapp']) ? 1 : 0,
            'consent_sms' => isset($_POST['consent_sms']) ? 1 : 0,
            'consent_email' => isset($_POST['consent_email']) ? 1 : 0,
            'country' => in_array($_POST['country'] ?? 'Namibia', ['Namibia','South Africa','Angola','Zambia','Botswana','Zimbabwe','Other'], true) ? $_POST['country'] : 'Namibia',
            'region' => $empty(trim((string) ($_POST['region'] ?? ''))),
            'town' => $empty(trim((string) ($_POST['town'] ?? ''))),
            'status' => in_array($_POST['status'] ?? '', ['active','inactive','transferred','deceased'], true) ? $_POST['status'] : 'active',
            'member_category' => in_array($_POST['member_category'] ?? '', ['first_time_visitor','returning_visitor','new_member','active_member','inactive_member','transferred_member','archived_member'], true) ? $_POST['member_category'] : 'new_member',
            'account_status' => in_array($_POST['account_status'] ?? '', ['active','invited','suspended','archived'], true) ? $_POST['account_status'] : 'active',
            'joined_at' => $joined,
        ];
    }

    /** Possible duplicates: same phone/whatsapp/email or near-identical name. */
    private function findDuplicates(array $data): array
    {
        $scope = \App\Services\Scope::members('m');
        $exclude = isset($_POST['member_id']) ? (int) $_POST['member_id'] : 0;
        $conds = [];
        $params = $scope['params'];
        if (!empty($data['phone']))           { $conds[] = 'm.phone = ?'; $params[] = $data['phone']; }
        if (!empty($data['whatsapp_number'])) { $conds[] = 'm.whatsapp_number = ?'; $params[] = $data['whatsapp_number']; }
        if (!empty($data['email']))          { $conds[] = 'm.email = ?'; $params[] = $data['email']; }
        $conds[] = '(m.first_name = ? AND m.surname = ?)';
        $params[] = $data['first_name'] ?? ''; $params[] = $data['surname'] ?? '';

        if (empty($conds)) return [];
        $where = '(' . implode(' OR ', $conds) . ')';
        return Database::all(
            "SELECT m.id, m.member_no, m.name, m.phone, m.email FROM members m
             WHERE {$where} AND m.id != ? AND ({$scope['sql']}) LIMIT 5",
            array_merge($params, [$exclude])
        );
    }

    private function nextMemberNo(): string
    {
        $max = (int) Database::scalar("SELECT MAX(CAST(SUBSTRING(member_no,5) AS UNSIGNED)) FROM members WHERE member_no LIKE 'SLP-%'");
        return 'SLP-' . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    private function handlePhoto(int $memberId): void
    {
        if (empty($_FILES['photo']['tmp_name']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) return;
        $f = $_FILES['photo'];
        if ($f['size'] > 2 * 1024 * 1024) { flash('danger', 'Photo exceeds 2MB limit.'); return; }
        $info = @getimagesize($f['tmp_name']);
        if (!$info) { flash('danger', 'Invalid image file.'); return; }
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime']] ?? null;
        if (!$ext) { flash('danger', 'Only JPG, PNG or WebP allowed.'); return; }
        $dir = BASE_PATH . '/assets/uploads/members';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $name = 'm' . $memberId . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
            Database::run('UPDATE members SET photo_path = ? WHERE id = ?', ['assets/uploads/members/' . $name, $memberId]);
        }
    }

    private function logActivity(int $memberId, string $action, string $desc): void
    {
                // Inactive members: tracking paused EXCEPT academy training + giving/finance.
        static $inactiveCache = [];
        if (!array_key_exists($memberId, $inactiveCache)) {
            $inactiveCache[$memberId] = (Database::scalar('SELECT status FROM members WHERE id=?', [$memberId]) === 'inactive');
        }
        if ($inactiveCache[$memberId] && !in_array($action, ['training','academy','lesson','quiz','giving','finance','contribution','payment','group_assigned'], true)) {
            return;
        }Database::run(
            'INSERT INTO member_activities (member_id, action, description, user_id) VALUES (?, ?, ?, ?)',
            [$memberId, $action, $desc, Auth::user()['id'] ?? null]
        );
    }

    private function canMerge(): bool
    {
        $role = Auth::user()['role'] ?? '';
        return in_array($role, ['apostolic_overseer', 'main_leadership', 'administration_leader'], true);
    }

    private function groups(): array { return Database::all('SELECT id, name FROM gen12_groups WHERE is_active=1 ORDER BY name'); }
    private function lanes(): array  { return Database::all('SELECT id, name FROM leadership_lanes ORDER BY name'); }

    private function backToForm(?int $memberId): never
    {
        header('Location: ' . url($memberId ? "/members/{$memberId}/edit" : '/members/create'));
        exit;
    }

    private function notFound(): never
    {
        http_response_code(404);
        (new View())->render('errors/404', ['title' => 'Member not found'], 'app');
        exit;
    }

    /** Remove duplicate member profiles - keeps the oldest record, recycles the rest. Overseer only. */
    public function removeDuplicates(): void
    {
        Auth::require('members');
        if ((Auth::user()['role'] ?? '') !== 'apostolic_overseer') { http_response_code(403); exit; }

        // Duplicates = same first_name+surname (non-empty) or same full name, not deleted.
        $dupes = Database::all(
            "SELECT m.id, m.member_no, m.name, m.first_name, m.surname
             FROM members m
             WHERE m.deleted_at IS NULL AND EXISTS (
                 SELECT 1 FROM members m2
                 WHERE m2.deleted_at IS NULL AND m2.id < m.id
                   AND ((m.first_name IS NOT NULL AND m.first_name <> '' AND m.first_name <=> m2.first_name AND m.surname <=> m2.surname)
                        OR m.name <=> m2.name)
             ) ORDER BY m.id"
        );
        $n = 0;
        foreach ($dupes as $d) {
            Database::run("UPDATE members SET deleted_at=NOW(), tracking_active=0, account_status='suspended' WHERE id=?", [$d['id']]);
            Audit::log('member_removed', 'members', "Duplicate removed: {$d['member_no']} ({$d['name']}) - kept older record");
            $n++;
        }
        Audit::log('duplicates_removed', 'members', "{$n} duplicate profiles moved to recycle bin");
        flash('success', $n > 0 ? "{$n} duplicate(s) moved to the recycle bin - originals kept." : 'No duplicates found.');
        $back = (string)($_SESSION['members_list_url'] ?? '/members');
        header('Location: ' . (str_starts_with($back, '/') ? $back : url('/members')) . '#members-table');
        exit;
    }
}
