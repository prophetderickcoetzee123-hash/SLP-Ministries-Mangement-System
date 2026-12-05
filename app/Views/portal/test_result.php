<?php /** @var array $member @var array $a */
$pass=$a['score'] >= ceil($a['total']*0.7);
?>
<section class="page-head card-3d"><div><h2>Test Result</h2><p>Level <?= (int)$a['level_id'] ?> assessment</p></div>
<div class="head-actions"><a href="<?= e(url('/my-training')) ?>" class="btn btn-ghost">← My Training</a></div></section>
<div class="panel card-3d" style="padding:24px;text-align:center">
    <div style="font-size:48px"><?= $pass?'🎉':'⏳' ?></div>
    <h3><?= (int)$a['score'] ?>/<?= (int)$a['total'] ?> correct <?= $pass?'- PASSED':'- Awaiting review' ?></h3>
    <p style="color:var(--text-muted);margin-top:8px"><?= $a['status']==='pending'?'Submitted - the Overseer will review your test. You\'ll be notified of the result.':'Status: '.e(ucfirst($a['status'])) ?></p>
</div>
