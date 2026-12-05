<?php /** @var array $member @var ?array $learner @var int $levelId @var string $levelName @var array $courses @var array $lessons @var ?array $progression @var bool $testPass */
$levels=[1=>'Babies in Christ',2=>'Foundational Discipleship',3=>'Growing Disciples',4=>'Mature Disciples',5=>'Ministry Leadership & Deployment',6=>'Advanced Ministry Leadership',7=>'Pastoral & Care Foundations',8=>'Discipleship Multiplication',9=>'Apostolic & Prophetic Preparation',10=>'Master Ministry & Legacy'];
?>
<section class="page-head card-3d"><div><h2>My Training</h2><p><?= e($levelName) ?> Training - <?= (int)($learner['progress_pct']??0) ?>% complete - Level <?= $levelId ?> of 5</p></div>
<div class="head-actions"><a href="<?= e(url('/my-portal')) ?>" class="btn btn-ghost">← Portal</a>
<?php if((int)($learner['progress_pct']??0)>=100 && !empty($testPass)): ?>
    <?php $pStatus=$progression['status']??null; $nextLvl=$levelId+1; ?>
    <?php if($pStatus==='pending'): ?>
        <button class="btn btn-ghost btn-sm" disabled style="opacity:.5;cursor:not-allowed" title="Awaiting Overseer approval">🔒 Enroll Level <?= $nextLvl ?> - awaiting approval</button>
    <?php elseif($pStatus==='approved'): ?>
        <span class="badge badge-blue">Level <?= $nextLvl ?> approved</span>
    <?php elseif($levelId<10): ?>
        <form method="post" action="<?= e(url('/my-training/next')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-primary btn-sm">Enroll Level <?= $nextLvl ?> →</button></form>
    <?php endif; ?>
<?php endif; ?>
<?php if((int)($learner['progress_pct']??0)>=100): ?><a href="<?= e(url('/my-training/test')) ?>" class="btn btn-primary btn-sm">Take Level Test →</a><?php endif; ?></div></section>

<?php if((int)($learner['progress_pct']??0)<100): ?>
<div class="panel card-3d" style="padding:20px;text-align:center;margin-top:20px">
    <button class="btn btn-ghost" disabled style="opacity:.5;cursor:not-allowed;font-size:15px;padding:12px 28px">🔒 Level Test - finish all topics first (<?= (int)$learner['progress_pct'] ?>%)</button>
</div>
<?php else: ?>
<div class="panel card-3d" style="padding:20px;text-align:center;margin-top:20px">
    <a href="<?= e(url('/my-training/test')) ?>" class="btn btn-primary" style="font-size:16px;padding:14px 36px">📝 Take Level <?= $levelId ?> Test →</a>
    <p style="color:var(--text-muted);font-size:12px;margin-top:8px">All topics complete - you can now sit the test</p>
</div>
<?php endif; ?>

<section class="kpi-strip">
    <?php foreach($levels as $n=>$name): ?>
    <div class="strip-card card-3d" style="<?= $n===$levelId?'border-color:var(--gold,#c9a227)':'' ?>"><span class="strip-value" style="font-size:13px"><?= $n<=$levelId?'OK':'-' ?></span><span class="strip-label" style="font-size:10px"><?= $n ?>. <?= e($name) ?></span></div>
    <?php endforeach; ?>
</section>

<?php foreach($courses as $c): ?>
<div class="panel card-3d" style="margin-bottom:20px"><header class="panel-head"><div><h3><?= e($c['title']) ?></h3><p><?= e($c['description']??'') ?></p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Topic</th><th>Lesson</th><th>Type</th><th>Duration</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php $i=0; foreach(($lessons[$c['id']]??[]) as $ls): $i++; $done=($ls['pstatus']??'')==='completed'; ?>
            <tr style="<?= !empty($ls['_locked'])?'opacity:.55':'' ?>">
                <td><span class="badge badge-gold">Topic <?= $i ?></span></td>
                <td><strong><?= e($ls['title']) ?></strong><?= $ls['is_required']?'':' <em style="font-size:11px;color:var(--text-muted)">(optional)</em>' ?></td>
                <td><span class="badge <?= $ls['lesson_type']==='video'?'badge-gold':'badge-blue' ?>"><?= e(ucfirst(str_replace('_',' ',$ls['lesson_type']))) ?></span></td>
                <td><?= $ls['duration_min']?(int)$ls['duration_min'].' min':'-' ?></td>
                <td><span class="badge <?= $done?'badge-blue':'badge-gold' ?>"><?= $done?'Completed':(!empty($ls['_locked'])?'🔒 Locked':'Pending') ?></span></td>
                <td><?php if(!empty($ls['_locked'])): ?><span class="badge" style="background:rgba(145,169,231,.15)">🔒 Finish previous first</span>
                    <?php else: ?><a href="<?= e(url('/my-portal/lesson/'.$ls['id'])) ?>" class="btn btn-ghost btn-sm"><?= $done?'Review':'Open' ?> →</a><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php endforeach; ?>
<?php if(empty($courses)): ?><div class="panel card-3d empty-state">No courses published at this level yet.</div><?php endif; ?>
