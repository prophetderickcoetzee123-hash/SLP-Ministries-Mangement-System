<?php /** @var array $member @var array $learner @var int $levelId @var array $questions */
?>
<section class="page-head card-3d"><div><h2>Level <?= $levelId ?> Test</h2><p><?= count($questions) ?> questions - answer all - submitted for Overseer review</p></div>
<div class="head-actions"><a href="<?= e(url('/my-training')) ?>" class="btn btn-ghost">← My Training</a></div></section>
<form method="post" action="<?= e(url('/my-training/test')) ?>" class="panel card-3d" style="padding:20px"><?= csrf_field() ?><input type="hidden" name="paper" value="<?= (int)$paper ?>">
<?php foreach($questions as $i=>$q): $opts=json_decode($q['options'],true)?:[]; ?>
    <div style="margin-bottom:22px"><h3 style="font-size:15px;margin-bottom:10px"><?= $i+1 ?>. <?= e($q['question']) ?></h3>
        <?php foreach($opts as $oi=>$opt): ?><label style="display:block;padding:8px 12px;margin:6px 0;border:1px solid rgba(145,169,231,.3);border-radius:10px;cursor:pointer"><input type="radio" name="q<?= (int)$q['id'] ?>" value="<?= $oi ?>" required> <?= e($opt) ?></label><?php endforeach; ?>
    </div>
<?php endforeach; ?>
    <button class="btn btn-primary">Submit test</button>
</form>
