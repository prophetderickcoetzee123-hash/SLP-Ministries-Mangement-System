<?php
/** @var string $content */
use App\Core\Auth;

// Navigation is permission-filtered server-side - users only see what they can access.
$navItems = [];
foreach (require BASE_PATH . '/config/navigation.php' as [$label, $iconName, $path, $permission]) {
    if (Auth::can($permission)) {
        $navItems[] = [$label, $iconName, $path];
    }
}

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$baseUrl = rtrim(BASE_URL, '/');
$currentPath = $baseUrl !== '' && str_starts_with($currentPath, $baseUrl)
    ? substr($currentPath, strlen($baseUrl))
    : $currentPath;
$currentPath = $currentPath === '' ? '/dashboard' : $currentPath;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <script>window.SLP_BASE = <?= json_encode(BASE_URL) ?>;</script>
    <title><?= e($title ?? 'Dashboard') ?> - Springs of Life</title>
    <link rel="manifest" href="<?= e(url('/manifest.json')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/design-system.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(url('/assets/css/premium.css')) ?>">
</head>
<body>
<div class="app-shell">
    <?php require BASE_PATH . '/app/Views/partials/sidebar.php'; ?>

    <div class="app-main">
        <?php require BASE_PATH . '/app/Views/partials/topbar.php'; ?>

        <?php
        // Live ticker - real announcements only, duplicates for seamless loop.
        $__tick = [];
        try {
            // All upcoming events next 30 days (one-offs + seeded recurrences)
            foreach (\App\Core\Database::all("SELECT title, event_date, start_time, venue FROM church_events WHERE event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND status IN ('scheduled','held') ORDER BY event_date LIMIT 10") as $e) {
                $__tick[] = ['&#128197; ' . e($e['title']) . ' - ' . date('D d M', strtotime($e['event_date'])) . ($e['start_time'] ? ' ' . substr($e['start_time'],0,5) : '') . ($e['venue'] ? ' @ ' . e($e['venue']) : ''), 'gold'];
            }
            // Expand weekly recurring events into their next 4 occurrences each
            foreach (\App\Core\Database::all("SELECT title,start_time,venue,event_date,recurrence_until FROM church_events WHERE recurrence='weekly' AND status IN ('scheduled','held') LIMIT 10") as $ev) {
                $d = new \DateTime($ev['event_date']); $cap = new \DateTime('+28 days'); $lim = $ev['recurrence_until'] ? new \DateTime($ev['recurrence_until']) : $cap; if ($lim > $cap) $lim = $cap;
                $shown = 0;
                while ($d <= $lim && $shown < 4) {
                    if ($d >= new \DateTime('today')) {
                        $__tick[] = ['&#128197; ' . e($ev['title']) . ' - ' . $d->format('D d M') . ($ev['start_time'] ? ' ' . substr($ev['start_time'],0,5) : '') . ($ev['venue'] ? ' @ ' . e($ev['venue']) : ''), ''];
                        $shown++;
                    }
                    $d->modify('+1 week');
                }
            }
            // Stats strip
            $__mem = (int) \App\Core\Database::scalar("SELECT COUNT(*) FROM members WHERE deleted_at IS NULL AND status IN ('scheduled','held')");
            $__lrn = (int) \App\Core\Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE status IN ('enrolled','in_progress','active')");
            $__give = (float) \App\Core\Database::scalar("SELECT COALESCE(SUM(amount),0) FROM finance_income WHERE status='approved' AND MONTH(income_date)=MONTH(CURDATE()) AND YEAR(income_date)=YEAR(CURDATE())");
            if ($__mem) $__tick[] = ['&#128101; ' . $__mem . ' active members', ''];
            if ($__lrn) $__tick[] = ['&#127891; ' . $__lrn . ' academy learners in training', ''];
            if ($__give > 0) $__tick[] = ['&#128176; NAD ' . number_format($__give, 0) . ' received this month', 'gold'];
            foreach (\App\Core\Database::all("SELECT name, birth_date FROM members WHERE deleted_at IS NULL AND birth_date IS NOT NULL AND birth_date<>'0000-00-00' AND DATE_FORMAT(birth_date,'%m-%d') BETWEEN DATE_FORMAT(CURDATE(),'%m-%d') AND DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 30 DAY),'%m-%d') LIMIT 3") as $b) {
                $__tick[] = ['&#127874; Birthday: ' . e($b['name']) . ' - ' . date('d M', strtotime($b['birth_date'])), ''];
            }
            // Anniversaries - red alert the day before, gold on the day.
            try {
                $__annivs = array_merge(
                    array_map(static fn ($r) => ['name' => $r['name'], 'date' => $r['anniversary_date'], 'label' => 'Anniversary'],
                        \App\Core\Database::all("SELECT name, anniversary_date FROM visitors WHERE anniversary_date IS NOT NULL AND anniversary_date<>'0000-00-00' AND DATE_FORMAT(anniversary_date,'%m-%d') BETWEEN DATE_FORMAT(CURDATE(),'%m-%d') AND DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 30 DAY),'%m-%d') LIMIT 5")),
                    array_map(static fn ($r) => ['name' => $r['name'], 'date' => $r['baptism_date'], 'label' => 'Baptism anniversary'],
                        \App\Core\Database::all("SELECT name, baptism_date FROM members WHERE deleted_at IS NULL AND baptism_date IS NOT NULL AND baptism_date<>'0000-00-00' AND DATE_FORMAT(baptism_date,'%m-%d') BETWEEN DATE_FORMAT(CURDATE(),'%m-%d') AND DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 30 DAY),'%m-%d') LIMIT 3")),
                    array_map(static fn ($r) => ['name' => $r['name'], 'date' => $r['joined_at'], 'label' => 'Membership anniversary'],
                        \App\Core\Database::all("SELECT name, joined_at FROM members WHERE deleted_at IS NULL AND joined_at IS NOT NULL AND DATE_FORMAT(joined_at,'%m-%d') BETWEEN DATE_FORMAT(CURDATE(),'%m-%d') AND DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 30 DAY),'%m-%d') LIMIT 3"))
                );
                $__today = new \DateTime('today');
                foreach ($__annivs as $__a) {
                    $__ad = new \DateTime($__today->format('Y') . '-' . date('m-d', strtotime($__a['date'])));
                    if ($__ad < $__today) { $__ad->modify('+1 year'); }
                    $__days = $__today->diff($__ad)->days;
                    $__cls = $__days === 1 ? 'alert' : ($__days === 0 ? 'gold' : '');
                    $__suffix = $__days === 1 ? ' - TOMORROW!' : ($__days === 0 ? ' - TODAY!' : '');
                    $__tick[] = ['&#128141; ' . $__a['label'] . ': ' . e($__a['name']) . ' - ' . date('d M', strtotime($__a['date'])) . $__suffix, $__cls];
                }
            } catch (\Throwable $e) {}
            $__enr = (int) \App\Core\Database::scalar("SELECT COUNT(*) FROM learner_profiles WHERE status='pending'");
            if ($__enr) $__tick[] = ['&#127891; ' . $__enr . ' academy enrolment(s) awaiting Overseer approval', 'gold'];
            $__prog = (int) \App\Core\Database::scalar("SELECT COUNT(*) FROM academy_progressions WHERE status='pending'");
            if ($__prog) $__tick[] = ['&#11088; ' . $__prog . ' level progression(s) awaiting approval', 'gold'];
            $__fin = (int) \App\Core\Database::scalar("SELECT COUNT(*) FROM finance_income WHERE status='pending'") + (int) \App\Core\Database::scalar("SELECT COUNT(*) FROM finance_expenses WHERE status='pending'");
            if ($__fin) $__tick[] = ['&#128176; ' . $__fin . ' finance transaction(s) pending approval', 'gold'];
            $__fu = (int) \App\Core\Database::scalar("SELECT COUNT(*) FROM follow_ups WHERE status='pending' AND due_date < CURDATE()");
            if ($__fu) $__tick[] = ['&#9200; ' . $__fu . ' follow-up(s) overdue', ''];
        } catch (\Throwable $e) { $__tick = []; }
        // Always show the bar - welcome + next weekly service anchors the loop.
        if (empty($__tick)) {
            $__tick[] = ['&#9989; Welcome to Springs of Life Prophetic Ministries - Arena of Liberty, Otjiwarongo', 'gold'];
        }
        // Next recurring service from the weekly schedule.
        try {
            $__next = \App\Core\Database::one("SELECT title,event_date,start_time,venue FROM church_events WHERE recurrence='weekly' AND status IN ('scheduled','held') ORDER BY event_date LIMIT 1");
            if ($__next) $__tick[] = ['&#128197; Next: ' . e($__next['title']) . ' - ' . date('D d M', strtotime($__next['event_date'])) . ' ' . substr((string)$__next['start_time'],0,5), ''];
        } catch (\Throwable $e) {}
        ?>
        <div class="pm-ticker"><div class="pm-ticker-track">
            <?php for ($__i = 0; $__i < 2; $__i++): foreach ($__tick as $__t): ?>
            <span class="pm-ticker-item <?= $__t[1] ?>"><span class="dot"></span><?= $__t[0] ?></span>
            <?php endforeach; endfor; ?>
        </div></div>

        <main class="app-content">
            <?= flash_html() ?>
            <?= $content ?>
        </main>
    </div>
</div>

<div class="sidebar-overlay" id="sidebarOverlay" hidden></div>
<script src="<?= e(url('/assets/js/chart.umd.min.js')) ?>?v=<?= (int) @filemtime(BASE_PATH . '/assets/js/chart.umd.min.js') ?>"></script>
<script src="<?= e(url('/assets/js/app.js')) ?>?v=<?= (int) @filemtime(BASE_PATH . '/assets/js/app.js') ?>"></script>
<?php if (!empty($charts)): ?>
<script>window.__CHARTS__ = <?= json_encode($charts, JSON_UNESCAPED_SLASHES) ?>;</script>
<?php endif; ?>
<script src="<?= e(url('/assets/js/dashboard.js')) ?>?v=<?= (int) @filemtime(BASE_PATH . '/assets/js/dashboard.js') ?>"></script>
<?php if (!empty($finCharts)): ?>
<script>window.__FIN_CHARTS__ = <?= json_encode($finCharts, JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= e(url('/assets/js/finance.js')) ?>?v=<?= (int) @filemtime(BASE_PATH . '/assets/js/finance.js') ?>"></script>
<?php endif; ?>
</body>
</html>
