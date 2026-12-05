<?php /** @var array $learners */
$totInact = count(array_filter($learners, fn($l) => !empty($l['_inactive'])));
$totBlocked = array_sum(array_map(fn($l) => (int)($l['_quizBlocked'] ?? 0), $learners));
?>
<section class="page-head card-3d">
    <div><h2>Student Tracking</h2><p>Every student's login activity, video watch progress and quiz papers - failed &amp; passed</p></div>
    <div class="head-actions"><a href="<?= e(url('/academy')) ?>" class="btn btn-ghost">← Academy</a></div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= count($learners) ?></span><span class="strip-label">Students</span></div>
    <div class="strip-card card-3d <?= $totInact ? 'strip-finance' : '' ?>"><span class="strip-value"><?= $totInact ?></span><span class="strip-label">No login 3+ days</span></div>
    <div class="strip-card card-3d <?= $totBlocked ? 'strip-finance' : '' ?>"><span class="strip-value"><?= $totBlocked ?></span><span class="strip-label">Quiz-blocked topics</span></div>
</section>

<?php if (empty($learners)): ?>
<div class="panel card-3d" style="padding:30px;text-align:center;color:var(--text-muted)">No students in your scope yet.</div>
<?php endif; ?>

<?php foreach ($learners as $lr):
    $last = $lr['_last_login'];
    $days = $last ? (int) floor((time() - $last) / 86400) : null;
    $stale = !$last || $days >= 3;
?>
<details class="panel card-3d" style="margin-bottom:14px" <?= $lr['_failed'] || $lr['_quizBlocked'] ? 'open' : '' ?>>
    <summary style="cursor:pointer;padding:16px 20px;list-style:none;display:flex;gap:18px;align-items:center;flex-wrap:wrap">
        <span style="min-width:220px">
            <strong style="font-size:15px"><?= e($lr['member_name']) ?></strong>
            <span style="color:var(--text-muted);font-size:12px"> &nbsp;<?= e($lr['member_no']) ?> · <?= e($lr['group_name'] ?? 'No group') ?> · <?= e($lr['town'] ?? '') ?></span>
        </span>
        <span class="badge <?= $stale ? 'badge-gold' : 'badge-blue' ?>" title="Last portal login">
            <?= $last ? '🕐 '.e(date('d M Y H:i', $last)).($days ? " ({$days}d ago)" : ' (today)') : '🔴 Never logged in' ?>
        </span>
        <?php if ($lr['_quizBlocked']): ?><span class="badge badge-gold">⛔ <?= (int)$lr['_quizBlocked'] ?> blocked quiz<?= $lr['_quizBlocked']>1?'s':'' ?></span><?php endif; ?>
        <span style="font-size:12px;color:var(--text-muted)"><?= (int)$lr['_done'] ?> topics done · <strong style="color:#1d7a3d"><?= (int)$lr['_passed'] ?> passed</strong> · <strong style="color:#b3342c"><?= (int)$lr['_failed'] ?> failed</strong></span>
        <span style="margin-left:auto;display:flex;gap:8px;align-items:center">
            <span class="progress-bar" style="width:90px"><span style="width:<?= (int)$lr['progress_pct'] ?>%"></span></span>
            <span style="font-size:12px"><?= (int)$lr['progress_pct'] ?>%</span>
            <a href="<?= e(url('/academy/learner/'.$lr['member_id'])) ?>" class="btn btn-ghost btn-sm">Profile</a>
        </span>
    </summary>
    <div class="table-wrap" style="border-top:1px solid var(--border)">
        <table class="matrix-table">
            <thead><tr><th>#</th><th>Topic</th><th>Course</th><th>Video watched</th><th>Quiz</th><th>Result</th><th>Paper</th></tr></thead>
            <tbody>
            <?php if (empty($lr['_rows'])): ?><tr><td colspan="7" class="empty-state" style="text-align:center;padding:18px">No published topics for this student's level yet.</td></tr><?php endif; ?>
            <?php foreach (($lr['_rows'] ?? []) as $i => $r):
                $ls = $r['lesson']; $p = $r['p']; $score = $r['score'];
                $vPct = $p['video_pct'] ?? null; $vSec = (int)($p['verified_watch_sec'] ?? 0);
                $att = (int)($p['quiz_attempts'] ?? 0);
                $res = null;
                if ($r['paper'] && $score !== null) $res = $score >= 80 ? 'pass' : 'fail';
                elseif (($p['status'] ?? '') === 'completed') $res = 'done';
            ?>
                <tr style="<?= $r['locked'] ? 'opacity:.55' : '' ?>">
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= e($ls['title']) ?></strong><?= !empty($ls['is_required']) ? ' <span title="Required">★</span>' : '' ?><?= $r['locked'] ? ' 🔒' : '' ?></td>
                    <td style="font-size:12px;color:var(--text-muted)"><?= e($r['course']['title'] ?? '-') ?></td>
                    <td style="font-size:12px"><?= $vPct !== null ? (int)$vPct.'%' : '-' ?><?= $vSec ? '<br><em>'.round($vSec/60,1).' min verified</em>' : '' ?></td>
                    <td style="font-size:12px"><?= $att ? "{$att} attempt".($att>1?'s':'') : '-' ?><?= $score !== null ? " · {$score}%" : '' ?></td>
                    <td><?php if ($res === 'pass'): ?><span class="badge badge-blue">✅ Passed</span><?php elseif ($res === 'fail'): ?><span class="badge badge-gold">❌ Failed</span><?php elseif ($res === 'done'): ?><span class="badge badge-blue">✔ Done</span><?php elseif ($r['locked']): ?><span class="badge">Locked</span><?php else: ?><span style="color:var(--text-muted);font-size:12px">-</span><?php endif; ?></td>
                    <td><?php if ($r['paper']): ?><a href="<?= e(url('/academy/quiz-paper/'.$lr['member_id'].'/'.$ls['id'])) ?>" class="btn btn-ghost btn-sm">Paper <?= $score !== null ? $score.'%' : '' ?></a><?php else: ?><span style="color:var(--text-muted);font-size:12px">-</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</details>
<?php endforeach; ?>
