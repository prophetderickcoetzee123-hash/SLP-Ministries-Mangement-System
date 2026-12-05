<?php /** @var array $lesson @var array $questions */
$backUrl = url('/academy/manage');
?>
<section class="page-head card-3d"><div><h2>📝 <?= e($lesson['title']) ?> - Question Paper</h2><p><?= e($lesson['course_title'] ?? '') ?> - <?= count($questions) ?> questions - correct answers highlighted</p></div>
<div class="head-actions"><a href="<?= e($backUrl) ?>" class="btn btn-ghost">← Academy Management</a></div></section>

<?php if (empty($questions)): ?>
<div class="panel card-3d" style="padding:20px"><div class="empty-state" style="padding:20px">No quiz questions yet - upload the topic PDF and press "Auto-generate 20 quiz Qs".</div></div>
<?php else: ?>
<div class="panel card-3d" style="padding:20px">
    <?php foreach ($questions as $i => $q): $opts = json_decode($q['options'] ?? '[]', true) ?: []; $corr = (int)($q['correct_index'] ?? 0); ?>
    <div style="margin-bottom:16px;padding:12px;border:1px solid rgba(145,169,231,.2);border-radius:10px">
        <strong style="font-size:14px"><?= $i + 1 ?>. <?= e($q['question']) ?></strong>
        <div style="margin-top:8px">
            <?php foreach ($opts as $oi => $opt): ?>
            <div style="padding:5px 12px;margin:3px 0;border-radius:8px;font-size:13px;<?= $oi === $corr ? 'background:rgba(37,155,101,.15);font-weight:700' : 'background:rgba(145,169,231,.08)' ?>">
                <?= chr(65 + $oi) ?>. <?= e($opt) ?> <?= $oi === $corr ? '✓ correct' : '' ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
