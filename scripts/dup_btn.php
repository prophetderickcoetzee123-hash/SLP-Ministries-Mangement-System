<?php
// Route
$f = __DIR__ . '/../index.php';
$c = file_get_contents($f);
$a = "\$router->post('/members/{id}/delete'";
if (strpos($c, 'remove-duplicates') === false) {
    // insert before members delete route or after members routes - find a members post route
    $lines = explode("\n", $c);
    foreach ($lines as $i => $l) {
        if (strpos($l, "members/{id}") !== false && strpos($l, 'post') !== false) {
            array_splice($lines, $i, 0, "\$router->post('/members/remove-duplicates',[new App\\Controllers\\MembersController(), 'removeDuplicates']);");
            break;
        }
    }
    file_put_contents($f, implode("\n", $lines));
    echo "route ok\n";
} else echo "route present\n";

// Controller method
$f2 = __DIR__ . '/../app/Controllers/MembersController.php';
$c2 = file_get_contents($f2);
if (strpos($c2, 'removeDuplicates') === false) {
    $m = <<<'PHP'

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
PHP;
    $pos = strrpos($c2, "}");
    $c2 = substr($c2, 0, $pos) . $m . "\n}\n";
    file_put_contents($f2, $c2);
    echo "method ok\n";
} else echo "method present\n";

// Button on members index - next to Export CSV
$f3 = __DIR__ . '/../app/Views/members/index.php';
$c3 = file_get_contents($f3);
if (strpos($c3, 'remove-duplicates') === false) {
    $btn = "<form method=\"post\" action=\"<?= e(url('/members/remove-duplicates')) ?>\" style=\"display:inline\" onsubmit=\"return confirm('Remove all duplicate member profiles? The OLDEST record of each duplicate set is kept - the rest go to the recycle bin.')\"><?= csrf_field() ?><button class=\"btn btn-ghost\">&#9851; Remove Duplicates</button></form>";
    // place after Export CSV form - anchor on export link
    $a3 = "Export CSV</a>";
    $p3 = strpos($c3, $a3);
    if ($p3 !== false) {
        // find end of the export form (</form>) after export link
        $end = strpos($c3, '</form>', $p3);
        if ($end !== false) { $end += 7; $c3 = substr($c3,0,$end) . $btn . substr($c3,$end); file_put_contents($f3,$c3); echo "button ok\n"; }
        else echo "form end miss\n";
    } else echo "export anchor miss\n";
} else echo "button present\n";
echo "done\n";
