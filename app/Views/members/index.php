<?php
/** @var array $rows @var array $groups @var array $stats */
$qs = static function (array $over = []) use ($q, $status, $cat, $group, $page) {
    $p = array_merge(['q' => $q, 'status' => $status, 'category' => $cat, 'group' => $group, 'page' => $page], $over);
    $p = array_filter($p, fn ($v) => $v !== '' && $v !== null);
    return url('/members' . ($p ? '?' . http_build_query($p) : ''));
};
$statusBadge = ['active' => 'badge-blue', 'inactive' => 'badge-gold', 'transferred' => 'badge-gold', 'deceased' => 'badge-gold'];
?>
<section class="page-head card-3d">
    <div>
        <h2>Members &amp; Visitors</h2>
        <p><?= $stats['total'] ?> central records - <?= $stats['active'] ?> active - <?= $stats['new30'] ?> joined last 30 days</p>
    </div>
    <div class="head-actions">
        <a href="<?= e(url('/members/export')) ?>" class="btn btn-ghost"><?= icon('reports') ?> Export CSV</a><form method="post" action="<?= e(url('/members/import')) ?>" enctype="multipart/form-data" class="inline-form" style="display:inline"><?= csrf_field() ?><input type="file" name="csv" accept=".csv" required style="font-size:11px"><button class="btn btn-gold btn-sm">Import CSV</button></form><form method="post" action="<?= e(url('/members/remove-duplicates')) ?>" style="display:inline" onsubmit="return confirm('Remove all duplicate member profiles? The OLDEST record of each duplicate set is kept - the rest go to the recycle bin.')"><?= csrf_field() ?><button class="btn btn-ghost">&#9851; Remove Duplicates</button></form>
        <a href="<?= e(url('/members/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Register member</a>
    </div>
</section>

<!-- Filters -->
<div class="panel card-3d filter-panel">
    <form method="get" action="<?= e(url('/members')) ?>" class="member-filters">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, ID, phone, email..." class="filter-search">
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (['active','inactive','transferred','deceased'] as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="category">
            <option value="">All categories</option>
            <?php foreach (['first_time_visitor','returning_visitor','new_member','active_member','inactive_member','transferred_member','archived_member'] as $c): ?>
                <option value="<?= $c ?>" <?= $cat === $c ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $c)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="group">
            <option value="">All GEN12 groups</option>
            <?php foreach ($groups as $g): ?>
                <option value="<?= (int) $g['id'] ?>" <?= (string) $group === (string) $g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= e(url('/members')) ?>" class="btn btn-ghost btn-sm">Reset</a>
    </form>
</div>

<!-- Directory table -->
<div class="panel card-3d" id="members-table">
    <div class="table-wrap">
        <table class="matrix-table members-table">
            <thead>
                <tr><th>Member</th><th>Contact</th><th>Category</th><th>Status</th><th>GEN12 Group</th><th>Youth Team</th><th>Joined</th><th></th></tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="8" class="empty-state" style="text-align:center;padding:30px">No members match your filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $m): ?>
                    <tr id="member-<?= (int)$m['id'] ?>">

                        <td>
                            <span style="display:inline-flex;align-items:center;gap:6px"><?php if ($m['photo_path']): ?><img class="member-thumb" src="<?= e(url('/' . $m['photo_path'])) ?>" alt=""><?php else: ?><span class="avatar"><?= e(strtoupper(substr($m['name'], 0, 1))) ?></span><?php endif; ?></span> <strong><?= e($m['name']) ?></strong><br>
                            <code><?= e($m['member_no']) ?></code>
                            <?php if ($m['preferred_name']): ?><br><em style="font-size:11px;color:var(--text-muted)">"<?= e($m['preferred_name']) ?>"</em><?php endif; ?>
                        </td>
                        <td><?= e($m['phone'] ?? '-') ?><br><span style="font-size:12px;color:var(--text-muted)"><?= e($m['email'] ?? '') ?></span></td>
                        <td><span class="badge badge-blue"><?= e(ucwords(str_replace('_', ' ', $m['member_category']))) ?></span></td>
                        <td>
                            <form method="post" action="<?= e(url('/members/'.$m['id'].'/status')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <select name="status" onchange="this.form.submit()" style="padding:5px 8px;font-size:12px;border-radius:8px;border:1px solid var(--border,#E7EAF1);background:#fff;font-weight:600">
                                    <?php foreach (['active','inactive','deceased'] as $s): ?>
                                        <option value="<?= $s ?>" <?= $m['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                                    <?php endforeach; ?>
                                    <?php if (!in_array($m['status'], ['active','inactive','deceased'], true)): ?>
                                        <option value="<?= e($m['status']) ?>" selected><?= ucfirst($m['status']) ?></option>
                                    <?php endif; ?>
                                </select>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="<?= e(url('/members/'.$m['id'].'/group')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <select name="gen12_group_id" onchange="this.form.submit()" style="padding:5px 8px;font-size:12px;border-radius:8px;border:1px solid var(--border,#E7EAF1);background:#fff">
                                    <option value="0">- No group -</option>
                                    <?php foreach ($groups as $g): ?>
                                        <option value="<?= (int)$g['id'] ?>" <?= (int)$m['gen12_group_id'] === (int)$g['id'] ? 'selected' : '' ?>><?= e($g['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="<?= e(url('/members/'.$m['id'].'/youth-team')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <select name="team_id" onchange="this.form.submit()" style="padding:5px 8px;font-size:12px;border-radius:8px;border:1px solid var(--border,#E7EAF1);background:#fff">
                                    <option value="0">- No team -</option>
                                    <?php foreach (($youthTeams ?? []) as $t):
        $isLead = (int)($t['leader_id'] ?? 0) === (int)$m['id'];
        $inTeam = (int)($m['youth_team_id'] ?? 0) === (int)$t['id'];
    ?>
                                        <option value="<?= (int)$t['id'] ?>" <?= $inTeam && !$isLead ? 'selected' : '' ?>><?= e($t['name']) ?> - Member<?= !empty($t['leader_name']) ? ' (led by ' . e($t['leader_name']) . ')' : '' ?></option>
                                        <option value="lead_<?= (int)$t['id'] ?>" <?= $isLead ? 'selected' : '' ?>>* <?= e($t['name']) ?> - Team Leader<?= !empty($t['leader_name']) ? ' (' . e($t['leader_name']) . ')' : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td><?= e(date('d M Y', strtotime($m['joined_at']))) ?></td>
                        <td style="white-space:nowrap">
                            <a href="<?= e(url('/members/' . $m['id'])) ?>" class="btn btn-ghost btn-sm">Profile</a>
                            <?php if ((\App\Core\Auth::user()['role'] ?? '') === 'apostolic_overseer'): ?>
                            <form method="post" action="<?= e(url('/members/'.$m['id'].'/delete')) ?>" style="display:inline" onsubmit="return confirm('Remove <?= e($m['name']) ?>? Profile moves to the recycle bin.')"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($qs()) ?>"><button class="btn btn-danger btn-sm">✕ Remove</button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="pagination">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a href="<?= e($qs(['page' => $i])) ?>" class="<?= $i === $page ? 'is-active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</div>
