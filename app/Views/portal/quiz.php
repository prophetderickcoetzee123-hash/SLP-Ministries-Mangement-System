<?php /** @var array $lesson @var ?array $prog @var array $quiz @var bool $generated @var bool $quizDone @var bool $quizBlocked @var int $quizAttempt @var bool $quizUnavailable @var bool $result @var int $pct @var int $attempt @var bool $passed @var bool $blocked @var array $review @var ?string $nextUrl */
$backUrl = url('/my-portal/lesson/'.$lesson['id']);
$submitUrl = url('/my-portal/lesson/'.$lesson['id'].'/quiz');
?>
<?php if (!empty($result)): ?>
<section class="page-head card-3d"><div><h2>📝 <?= e($lesson['title']) ?> - Marked Paper</h2><p><?= e($lesson['course_title']) ?> - Attempt <?= (int)$attempt ?> - Score <?= (int)$pct ?>%</p></div>
<div class="head-actions"><a href="<?= e($backUrl) ?>" class="btn btn-ghost">← Back to video &amp; PDF</a></div></section>

<div class="panel card-3d" style="padding:20px">
    <?php if ($passed): ?>
    <div class="empty-state" style="padding:20px;background:rgba(37,155,101,.1);border-radius:10px"><strong style="font-size:16px">✅ PASSED - <?= (int)$pct ?>%</strong><br><span style="font-size:13px">Great work! The next topic is now unlocked.</span></div>
    <?php elseif ($blocked): ?>
    <div class="empty-state" style="padding:20px;background:rgba(217,75,75,.1);border-radius:10px"><strong style="font-size:16px">⛔ BLOCKED</strong><br><span style="font-size:13px">You failed both attempts (<?= (int)$pct ?>%). Your GEN12 leader and the Overseer have been notified and will contact you. You cannot progress until they unblock you.</span></div>
    <?php else: ?>
    <div class="empty-state" style="padding:20px;background:rgba(201,162,39,.1);border-radius:10px"><strong style="font-size:16px">❌ FAILED - <?= (int)$pct ?>%</strong><br><span style="font-size:13px">You need 80% to pass. Study the video and PDF again, then rewrite the test - this was attempt <?= (int)$attempt ?> of 2.</span></div>
    <?php endif; ?>

    <h4 style="font-size:14px;margin:16px 0 10px">📋 Marked answers - review &amp; learn</h4>
    <?php foreach (($review ?? []) as $i => $q): $opts = $q['options'] ?? []; $pick = $q['given']; $corr = (int)$q['correct']; $ok = $pick === $corr; ?>
    <div style="margin-bottom:12px;padding:10px;border-radius:10px;background:<?= $ok?'rgba(37,155,101,.08)':'rgba(217,75,75,.08)' ?>">
        <strong style="font-size:13px"><?= $i+1 ?>. <?= e($q['question']) ?></strong>
        <div style="font-size:12px;margin-top:6px">
            <?php foreach ($opts as $oi => $opt): $isCorrect = $oi === $corr; $isPick = $oi === $pick; ?>
            <div style="padding:4px 10px;margin:3px 0;border-radius:6px;<?= $isCorrect?'background:rgba(37,155,101,.15)':($isPick?'background:rgba(217,75,75,.12)':'') ?>"><?= $isPick?'👉 ':'' ?><?= e($opt) ?> <?= $isCorrect?'✓ correct':($isPick?'✗ yours':'') ?></div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <div style="display:flex;gap:10px;margin-top:16px;flex-wrap:wrap">
        <?php if ($passed): ?>
            <a href="<?= e($nextUrl ?: $backUrl) ?>" class="btn btn-primary" style="font-size:15px;padding:12px 24px">➡ Next topic</a>
            <a href="<?= e($backUrl) ?>" class="btn btn-ghost">Back to video &amp; PDF</a>
        <?php elseif ($blocked): ?>
            <a href="<?= e(url('/my-portal')) ?>" class="btn btn-primary" style="font-size:15px;padding:12px 24px">🏠 Return to main dashboard</a>
        <?php else: ?>
            <a href="<?= e(url('/my-portal/lesson/'.$lesson['id'].'/quiz')) ?>" class="btn btn-primary" style="font-size:15px;padding:12px 24px">🔄 Rewrite test</a>
            <a href="<?= e($backUrl) ?>" class="btn btn-ghost">Back to video &amp; PDF</a>
        <?php endif; ?>
    </div>
</div>
<?php return; endif; ?>
<section class="page-head card-3d"><div><h2>📝 <?= e($lesson['title']) ?> - Quiz</h2><p><?= e($lesson['course_title']) ?> - <?= $generated ? '20 questions generated from the topic PDF' : 'Topic quiz' ?> - Attempt <?= (int)$quizAttempt ?> of 2</p></div>
<div class="head-actions"><a href="<?= e($backUrl) ?>" class="btn btn-ghost">← Back to video &amp; PDF</a></div></section>

<?php if($quizUnavailable): ?>
<div class="panel card-3d" style="padding:20px"><div class="empty-state" style="padding:20px">📄 No quiz available yet - the PDF material for this topic has not been uploaded. Please inform your leader.</div></div>
<?php elseif($quizDone): ?>
<div class="panel card-3d" style="padding:20px"><div class="empty-state" style="padding:20px">✅ Quiz already submitted - score <?= (int)($prog['quiz_score']??0) ?>%. <a href="<?= e($backUrl) ?>">Back to topic</a></div></div>
<?php elseif($quizBlocked): ?>
<div class="panel card-3d" style="padding:20px"><div class="empty-state" style="padding:20px">⛔ You have used both attempts and did not pass. Please see your GEN12 group leader - they can reset this quiz for you. <a href="<?= e($backUrl) ?>">Back to topic</a></div></div>
<?php else: ?>
<div class="panel card-3d" style="padding:20px">
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px">Answer all <?= count($quiz) ?> questions (80%+ to pass). You can leave and come back - your answers are only saved when you press Submit. Use <strong>← Back to video &amp; PDF</strong> to study, then return here.</p>
    <form method="post" action="<?= e($submitUrl) ?>"><?= csrf_field() ?>
        <?php foreach($quiz as $i=>$q): $opts=json_decode($q['options'],true)?:[]; ?>
            <div style="margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid rgba(145,169,231,.15)"><strong style="font-size:14px"><?= $i+1 ?>. <?= e($q['question']) ?></strong>
                <?php foreach($opts as $oi=>$opt): ?><label style="display:block;padding:6px 12px;margin:4px 0;border:1px solid rgba(145,169,231,.3);border-radius:8px;cursor:pointer;font-size:13px"><input type="radio" name="q<?= e((string)$q['id']) ?>" value="<?= $oi ?>" required> <?= e($opt) ?></label><?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <div style="display:flex;gap:10px;margin-top:10px">
            <button class="btn btn-primary">Submit Quiz</button>
            <a href="<?= e($backUrl) ?>" class="btn btn-ghost">Back to video &amp; PDF</a>
        </div>
    </form>
</div>
<?php endif; ?>
