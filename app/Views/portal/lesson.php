<?php /** @var array $lesson @var array $member @var ?array $prog @var array $activity @var array $quiz @var bool $quizDone @var bool $quizBlocked @var int $quizAttempt @var ?array $quizReview @var bool $videoDone */
$mat = function($path,$kind=null) use($lesson){
    if(!$path) return null;
    // Academy uploads are served ONLY through the portal - never direct/downloadable links.
    if(strpos($path,'assets/uploads/academy/')===0) return url('/academy/material/'.$lesson['id'].'/'.$kind);
    return preg_match('#^https?://#',$path) ? $path : url('/'.$path);
};
$vid = $mat($lesson['video_url'] ?: ($lesson['lesson_type']==='video' ? ($lesson['external_url'] ?: ($lesson['content_url'] ?: $lesson['file_path'])) : null),'video');
$pdf = $mat($lesson['pdf_url'] ?: ($lesson['lesson_type']==='pdf' ? ($lesson['external_url'] ?: ($lesson['content_url'] ?: $lesson['file_path'])) : null),'pdf');
$resume = (int)($prog['last_position_sec'] ?? 0);
$verified = (int)($prog['verified_watch_sec'] ?? 0);
$pdfSec = (int)($prog['pdf_verified_sec'] ?? 0);
$__dur = (int)($lesson['duration_min'] ?? 0);
$pdfNeed = $__dur > 0 ? min(600, max(60, $__dur * 6)) : 120;
$pdfReadDone = !$pdf || $pdfSec >= $pdfNeed || ($prog['status'] ?? '') === 'completed';
?>
<section class="page-head card-3d"><div><h2><?= e($lesson['title']) ?></h2><p><?= e($lesson['course_title']) ?> - Topic material</p></div>
<div class="head-actions"><a href="<?= e(url('/my-training')) ?>" class="btn btn-ghost">← My Training</a></div></section>
<div class="panel-grid">
    <div class="panel card-3d" style="padding:20px">
        <header class="panel-head"><div><h3>🎬 Video</h3><p id="watchStatus">Verified watch: <?= $verified ?>s</p></div></header>
        <?php if($vid): ?>
        <video id="lessonVideo" controls playsinline style="width:100%;border-radius:12px" src="<?= e($vid) ?>" data-lesson="<?= (int)$lesson['id'] ?>" data-resume="<?= $resume ?>"></video>
        <div class="progress-bar" style="margin-top:10px;height:10px"><span id="watchBar" style="width:<?= $prog['video_pct']??0 ?>%"></span></div>
        <p style="font-size:12px;color:var(--text-muted);margin-top:6px" id="watchPct"><?= (int)($prog['video_pct']??0) ?>% watched - resumes where you left off</p>
        <?php else: ?><p class="empty-state">No video for this topic yet.</p><?php endif; ?>
    </div>
    <div class="panel card-3d" style="padding:20px">
        <header class="panel-head"><div><h3>📄 PDF / Reading</h3><p id="pdfReadStatus" style="font-size:12px;color:var(--text-muted)"><?= $pdfReadDone ? '✅ PDF read - done' : 'PDF read: '.round($pdfSec/60,1).' min / ~'.round($pdfNeed/60,1).' min needed' ?></p></div><?php if($pdf): ?><span style="display:flex;gap:8px"><a href="<?= e($pdf) ?>" target="_blank" class="btn btn-ghost btn-sm">Open PDF ↗</a><button type="button" id="readPdfBtn" class="btn btn-primary btn-sm" data-pdf="<?= e($pdf) ?>">📖 <?= $pdfReadDone ? 'Read again' : 'Read PDF' ?></button></span><?php endif; ?></header>
        <?php if($pdf): ?><iframe src="<?= e($pdf) ?>" style="width:100%;height:55vh;border:1px solid rgba(145,169,231,.3);border-radius:12px"></iframe>
        <?php elseif($lesson['content'] ?? null): ?><div style="font-size:15px;line-height:1.7"><?= nl2br(e($lesson['content'])) ?></div>
        <?php else: ?><p class="empty-state">No PDF for this topic yet.</p><?php endif; ?>
    </div>
</div>
<div class="panel card-3d" style="padding:20px;margin-top:16px">
    <header class="panel-head"><div><h3>Watch Progress</h3><p>Your viewing history for this lesson</p></div></header>
    <canvas id="watchChart" height="90"></canvas>
    <p id="noChart" class="empty-state" style="display:none">No watch activity recorded yet - play the video to start tracking.</p>
</div>
<?php if(!empty($quizUnavailable)): ?>
<div class="panel card-3d" style="padding:20px;margin-top:16px">
    <div class="empty-state" style="padding:20px">📄 No quiz available yet - the PDF material for this topic has not been uploaded. Please inform your leader.</div>
</div>
<?php elseif(!empty($quiz)): ?>
<div class="panel card-3d" style="padding:20px;margin-top:16px">
    <header class="panel-head"><div><h3>📝 Topic Quiz</h3><p><?= $quizBlocked?'⛔ Blocked - 2 failed attempts. Your leader must reset this quiz.':($quizDone?'Submitted - score '.(int)($prog['quiz_score']??0).'%':'20 questions generated from the topic PDF - Attempt '.(int)($quizAttempt??1).' of 2 (80%+ to pass)') ?></p></div></header>
    <?php if($quizBlocked): ?>
        <div class="empty-state" style="padding:20px">⛔ You have used both attempts and did not pass. Please see your GEN12 group leader - they can reset this quiz for you.</div>
    <?php elseif(!$quizDone && empty($videoDone)): ?>
        <div class="empty-state" style="padding:20px">🔒 Finish the video 100% and read the PDF first - the quiz unlocks after both.</div>
    <?php elseif(!$quizDone): ?>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:12px">The quiz opens on its own page - you can go back and forth between the questions and this video/PDF page while studying.</p>
        <a href="<?= e(url('/my-portal/lesson/'.$lesson['id'].'/quiz')) ?>" class="btn btn-primary">📝 Generate &amp; take quiz →</a>
    <?php endif; ?>
    <?php if(!empty($quizReview)): $rv=$quizReview; ?>
    <div style="margin-top:16px;border-top:1px solid rgba(145,169,231,.2);padding-top:14px">
        <h4 style="font-size:14px;margin-bottom:10px">📋 Your answers - review &amp; learn</h4>
        <?php foreach(($rv['questions']??[]) as $i=>$q): $opts=$q['options']??[]; $pick=$rv['given'][$i]??($rv['given'][(string)($q['id']??$i)]??-1); $corr=(int)($q['correct']??$q['correct_index']??-1); $ok=$pick===$corr; ?>
        <div style="margin-bottom:12px;padding:10px;border-radius:10px;background:<?= $ok?'rgba(37,155,101,.08)':'rgba(217,75,75,.08)' ?>">
            <strong style="font-size:13px"><?= $i+1 ?>. <?= e($q['q']??$q['question']??'') ?></strong>
            <div style="font-size:12px;margin-top:6px">
                <?php foreach($opts as $oi=>$opt): $isCorrect=$oi===$corr; $isPick=$oi===$pick; ?>
                <div style="padding:4px 10px;margin:3px 0;border-radius:6px;<?= $isCorrect?'background:rgba(37,155,101,.15)':($isPick?'background:rgba(217,75,75,.12)':'') ?>"><?= $isPick?'👉 ':'' ?><?= e($opt) ?> <?= $isCorrect?'OK correct':($isPick?'✗ yours':'') ?></div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        <p style="font-size:12px;color:var(--text-muted)">💡 Review the video and PDF for topics you missed - go back and study before retrying.</p>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php if($lesson['description'] ?? null): ?><div class="panel card-3d" style="padding:14px;margin-top:16px"><p style="color:var(--text-muted);font-size:13px"><?= e($lesson['description']) ?></p></div><?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
(function(){
  var v=document.getElementById('lessonVideo'); if(!v)return;
  var lid=v.dataset.lesson, lastPos=parseInt(v.dataset.resume||'0',10), lastT=0, acc=0;
  // Sequential rule: no forward seeking until the video has been watched 100%.
  var done = <?= (!empty($prog) && $prog['status']==='completed') || (int)($prog['video_pct']??0)>=100 ? 'true' : 'false' ?>;
  var maxPos = Math.max(lastPos, 0);
  v.addEventListener('loadedmetadata',function(){ if(lastPos>5)v.currentTime=lastPos; });
  v.addEventListener('seeking',function(){
    if(done) return;
    if(v.currentTime > maxPos + 1.5){ v.currentTime = maxPos; }
  });
  function beat(){
    var now=Date.now()/1000, delta=Math.max(0,now-lastT); lastT=now;
    if(!v.paused&&!v.ended&&delta<35){acc+=delta;}
    var pct=v.duration?Math.min(100,Math.round(v.currentTime/v.duration*100)):0;
    if(v.currentTime>maxPos)maxPos=v.currentTime;
    if(pct>=100)done=true;
    fetch('<?= e(url('/academy/progress')) ?>',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'_csrf=<?= e(csrf_token()) ?>&lesson_id='+lid+'&member_id=0&position='+Math.floor(v.currentTime)+'&pct='+pct+'&delta_sec='+Math.floor(delta)+'&type=video'});
    document.getElementById('watchBar').style.width=pct+'%';
    document.getElementById('watchPct').textContent=pct+'% watched - resumes where you left off';
  }
  v.addEventListener('timeupdate',function(){ if(!lastT)lastT=Date.now()/1000; if(Math.floor(v.currentTime)%5===0)beat(); if(v.currentTime>maxPos)maxPos=v.currentTime; });
  v.addEventListener('pause',beat); v.addEventListener('ended',beat);
})();
// PDF read tracking - student presses "Read PDF", time accumulates until they tap done.
(function(){
  var btn=document.getElementById('readPdfBtn'); if(!btn)return;
  var lid=<?= (int)$lesson['id'] ?>, reading=false, acc=0, timer=null, lastBeat=0;
  var statusEl=document.getElementById('pdfReadStatus');
  function postPdf(){
    fetch('<?= e(url('/academy/progress')) ?>',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'_csrf=<?= e(csrf_token()) ?>&lesson_id='+lid+'&member_id=0&position='+Math.floor(acc)+'&pct=0&delta_sec=10&type=pdf'})
      .then(function(r){return r.json()}).then(function(j){
        if(j&&j.ok&&statusEl){var need=<?= (int)$pdfNeed ?>;statusEl.textContent=(j.status==='completed'?'✅ PDF read - done':'PDF read: '+Math.floor(acc/60)+' min / ~'+Math.round(need/60)+' min needed');}
      }).catch(function(){});
  }
  btn.addEventListener('click',function(){
    if(!reading){
      reading=true; acc=0; lastBeat=Date.now();
      btn.textContent='⏳ Reading… tap when done';
      window.open(btn.dataset.pdf,'_blank');
      timer=setInterval(function(){ if(document.hidden)return; var now=Date.now(); var d=(now-lastBeat)/1000; lastBeat=now; if(d<35)acc+=d; postPdf(); },10000);
    }else{
      clearInterval(timer); reading=false; postPdf();
      btn.textContent='✅ Read done'; btn.disabled=true;
    }
  });
})();
var act=<?= json_encode(array_map(function($a){return ['t'=>$a['created_at'],'m'=>$a['meta']];},$activity)) ?>;
if(act.length){
  var pts=act.map(function(a){var m=(a.m.match(/(\d+)%/)||[])[1];return {x:a.t,y:m?+m:0};});
  new Chart(document.getElementById('watchChart'),{type:'line',data:{datasets:[{label:'Watch %',data:pts,borderColor:'#c9a227',backgroundColor:'rgba(201,162,39,.15)',fill:true,tension:.3}]},options:{plugins:{legend:{display:false}},scales:{x:{ticks:{maxTicksLimit:6}},y:{min:0,max:100}}}});
}else{document.getElementById('noChart').style.display='block';}
</script>
