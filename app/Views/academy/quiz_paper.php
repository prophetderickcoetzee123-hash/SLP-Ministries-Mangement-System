<?php /** @var array $rv @var array $mem @var array $ls @var array $lp */
$qs=$rv['questions']??[]; $given=$rv['given']??[]; $pct=$rv['pct']??0;
?>
<section class="page-head card-3d"><div><h2>Quiz Paper - <?= e($mem['name']??'') ?> (<?= e($mem['member_no']??'') ?>)</h2><p><?= e($ls['title']??'Topic') ?> - Attempt <?= (int)($rv['attempt']??1) ?> - Score <?= (int)$pct ?>% - <?= $pct>=80?'PASSED':'FAILED' ?></p></div>
<div class="head-actions"><a href="<?= e(url('/academy/learner/'.$mem['id']??0)) ?>" class="btn btn-ghost">← Learner</a></div></section>
<div class="panel card-3d" style="padding:20px">
<?php foreach($qs as $i=>$q): $opts=$q['options']??[]; $pick=$given[$i]??($given[(string)($q['id']??$i)]??-1); $corr=(int)($q['correct']??$q['correct_index']??-1); $ok=$pick===$corr; ?>
    <div style="margin-bottom:16px;padding:12px;border-radius:12px;background:<?= $ok?'rgba(37,155,101,.07)':'rgba(217,75,75,.07)' ?>;border:1px solid <?= $ok?'rgba(37,155,101,.25)':'rgba(217,75,75,.25)' ?>">
        <strong style="font-size:14px"><?= $i+1 ?>. <?= e($q['q']??$q['question']??'') ?></strong>
        <div style="font-size:13px;margin-top:8px">
            <?php foreach($opts as $oi=>$opt): $isCorrect=$oi===$corr; $isPick=$oi===$pick; ?>
            <div style="padding:6px 12px;margin:4px 0;border-radius:8px;<?= $isCorrect?'background:rgba(37,155,101,.15)':($isPick?'background:rgba(217,75,75,.12)':'background:rgba(145,169,231,.06)') ?>">
                <?= $isPick?'👉 Student: ':'' ?><?= e($opt) ?> <?= $isCorrect?'OK CORRECT':($isPick?'✗ WRONG':'') ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endforeach; ?>
</div>
