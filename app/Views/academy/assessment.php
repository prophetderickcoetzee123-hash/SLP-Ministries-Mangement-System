<?php /** @var array $a @var array $qs @var array $answers @var array $mem */
$pass=$a['score']>=ceil($a['total']*0.8);
?>
<section class="page-head card-3d"><div><h2>Test Paper - <?= e($mem['name']??'') ?> (<?= e($mem['member_no']??'') ?>)</h2><p>Level <?= (int)$a['level_id'] ?> - Paper <?= (int)($a['paper']??1) ?> - <?= (int)$a['score'] ?>/<?= (int)$a['total'] ?> - <span class="badge <?= $a['status']==='passed'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($a['status'])) ?></span></p></div>
<div class="head-actions"><a href="<?= e(url('/academy/learner/'.$a['member_id'])) ?>" class="btn btn-ghost">← Learner</a></div></section>
<div class="panel card-3d" style="padding:20px">
<?php foreach($qs as $i=>$q): $opts=json_decode($q['options'],true)?:[]; $pick=$answers[$q['id']]??-1; $ok=$pick===(int)$q['correct_index']; ?>
    <div style="margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid rgba(145,169,231,.15)">
        <h3 style="font-size:14px"><?= $i+1 ?>. <?= e($q['question']) ?></h3>
        <?php foreach($opts as $oi=>$opt): $mark=$oi===(int)$q['correct_index']?'OK correct':($oi===$pick?'✗ student':''); ?>
            <div style="padding:6px 12px;margin:4px 0;border-radius:8px;font-size:13px;<?= $oi===(int)$q['correct_index']?'background:rgba(46,125,50,.12)':($oi===$pick?'background:rgba(198,40,40,.1)':'background:rgba(145,169,231,.06)') ?>">
                <?= $oi===$pick?'👉 ':'' ?><?= e($opt) ?> <?= $mark?'<em style="font-size:11px">('.$mark.')</em>':'' ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
</div>
