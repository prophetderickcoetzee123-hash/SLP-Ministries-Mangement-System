<?php /** @var array $learner @var array $courses @var array $lessons @var array $certs @var array $progressions @var array $activity @var array $assessments @var array $levels @var bool $canManage @var bool $canApprove */
$levels=[1=>'Babies in Christ',2=>'Foundational Discipleship',3=>'Growing Disciples',4=>'Mature Disciples',5=>'Ministry Leadership & Deployment',6=>'Advanced Ministry Leadership',7=>'Pastoral & Care Foundations',8=>'Discipleship Multiplication',9=>'Apostolic & Prophetic Preparation',10=>'Master Ministry & Legacy'];
$memberId = (int)$learner['member_id'];
?>
<section class="page-head card-3d">
    <div><h2><?= e($learner['member_name']) ?></h2>
        <p><code><?= e($learner['learner_no'] ?? '') ?></code> - Member <?= e($learner['member_no'] ?? '') ?> - <?= e(trim(($learner['town'] ?? '') . ', ' . ($learner['region'] ?? ''), ' ,')) ?: 'Town not set' ?> - Level <?= (int)$learner['academy_level'] ?> - <?= e($levels[(int)$learner['academy_level']] ?? '') ?></p></div>
    <div class="head-actions">
        <?php if (in_array(\App\Core\Auth::user()['role'] ?? '', ['apostolic_overseer','administration_leader'], true)): ?>
        <?php if (!empty($quizBlocked)): ?>
        <form method="post" action="<?= e(url('/academy/reset/'.$memberId)) ?>" onsubmit="return confirm('Unblock this student? All failed quiz/test attempts will be reset so they can try again.')"><?= csrf_field() ?><button class="btn btn-sm" style="background:#1d7a3d;color:#fff;border-color:#1d7a3d;font-size:13px;padding:8px 16px">🔓 Unblock student (<?= (int)$quizBlocked ?> blocked)</button></form>
        <?php else: ?>
        <form method="post" action="<?= e(url('/academy/reset/'.$memberId)) ?>" onsubmit="return confirm('Reset all failed quiz/test attempts for this student?')"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" style="border-color:#E5A12B;color:#B8860B">↺ Reset failed attempts</button></form>
        <?php endif; ?>
        <?php endif; ?>
        <?php if (($learner['status'] ?? '') === 'pending' && in_array(\App\Core\Auth::user()['role'] ?? '', ['apostolic_overseer','administration_leader'], true)): ?>
            <form method="post" action="<?= e(url('/academy/enroll/'.$memberId.'/approve')) ?>" onsubmit="return confirm('Approve this enrolment?')"><?= csrf_field() ?><button class="btn btn-primary" style="font-size:16px;padding:12px 24px">✔ Approve Enrolment</button></form>
        <?php endif; ?>
        <?php
        $__canLogin = in_array(\App\Core\Auth::user()['role'] ?? '', ['apostolic_overseer','main_leadership','administration_leader'], true)
            && in_array($learner['status'] ?? '', ['enrolled','in_progress','completed'], true);
        ?>
        <?php if ($__canLogin && empty($learner['user_id'])): ?>
            <form method="post" action="<?= e(url('/academy/learner/'.$memberId.'/login')) ?>" onsubmit="return confirm('Create student portal login?')"><?= csrf_field() ?><button class="btn btn-gold">+ Create student login</button></form>
        <?php elseif (!empty($learner['user_id'])): ?>
            <span class="badge badge-blue" title="<?= e($learner['portal_email'] ?? '') ?>">Portal active<?= $learner['portal_email'] ? ' - ' . e($learner['portal_email']) : '' ?></span>
        <?php endif; ?>
        <?php if ($canManage && (int)$learner['progress_pct'] >= 100 && (int)$learner['academy_level'] < 10): ?>
            <a href="<?= e(url('/academy/learner/'.$memberId.'/progression')) ?>" class="btn btn-gold">Request progression</a>
        <?php endif; ?>
        <?php if ($canManage && (int)$learner['progress_pct'] >= 100): ?>
            <form method="post" action="<?= e(url('/academy/learner/'.$memberId.'/certificate')) ?>" onsubmit="return confirm('Issue certificate?')"><?= csrf_field() ?><button class="btn btn-primary">Issue certificate</button></form>
        <?php endif; ?>
    </div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= (int)$learner['progress_pct'] ?>%</span><span class="strip-label">Level progress</span><div class="progress-bar"><span style="width:<?= (int)$learner['progress_pct'] ?>%"></span></div></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= (int)$learner['total_learning_minutes'] ?>m</span><span class="strip-label">Verified learning time</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $learner['last_learning_at'] ? e(date('d M',strtotime($learner['last_learning_at']))) : '-' ?></span><span class="strip-label">Last learning activity</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $learner['status'] ? e(ucfirst(str_replace('_',' ',$learner['status']))) : '-' ?></span><span class="strip-label">Status</span></div>
    <div class="strip-card card-3d"><span class="strip-value" style="font-size:14px"><?= !empty($last_login) ? e(date('d M H:i',strtotime($last_login))) : '-' ?></span><span class="strip-label">Last portal login</span></div>
</section>

<?php foreach ($courses as $course): ?>
<div class="panel card-3d" style="margin-bottom:20px">
    <header class="panel-head"><div><h3><?= e($course['title']) ?></h3><p><?= e($course['level_name']) ?> - <?= e($course['description'] ?? '') ?></p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Lesson</th><th>Type</th><th>Duration</th><th>Pass</th><th>Progress</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach (($lessons[$course['id']] ?? []) as $ls): $p = $ls['_progress']; ?>
            <tr>
                <td><strong><?= e($ls['title']) ?></strong><?= !$ls['is_required'] ? ' <em style="font-size:11px;color:var(--text-muted)">(optional)</em>' : '' ?></td>
                <td><span class="badge badge-blue"><?= e(ucfirst(str_replace('_',' ',$ls['lesson_type']))) ?></span></td>
                <td><?= $ls['duration_min'] ? (int)$ls['duration_min'].' min' : '-' ?></td>
                <td><?= $ls['pass_score'] ? (int)$ls['pass_score'].'%' : '-' ?></td>
                <td><?php if ($ls['lesson_type']==='video' && $p): ?><div class="progress-bar" style="width:90px;display:inline-block;vertical-align:middle"><span style="width:<?= (int)($p['video_pct']??0) ?>%"></span></div> <?= (int)($p['video_pct']??0) ?>%<?php if (!empty($p['last_position_sec'])): ?><br><em style="font-size:10px;color:var(--text-muted)">stopped @ <?= e(gmdate('i:s',(int)$p['last_position_sec'])) ?></em><?php endif; ?><?php else: ?><?= $p && $p['status']==='completed' ? 'Done' : '-' ?><?php endif; ?></td>
                <td><span class="badge <?= ($p['status']??'')==='completed'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst(str_replace('_',' ',($p['status']??'not_started')))) ?></span></td>
                <td>
                    <?php if ($p && !empty($p['quiz_answers'])): ?><a href="<?= e(url('/academy/quiz-paper/'.$memberId.'/'.$ls['id'])) ?>" class="btn btn-ghost btn-sm" style="border-color:#2866C9;color:#2866C9">Quiz paper<?= $p['quiz_score']!==null?' '.(int)$p['quiz_score'].'%':'' ?></a> <?php endif; ?>
                    <?php if (!empty($ls['_locked'])): ?>
                        <span class="badge" style="background:rgba(145,169,231,.15);color:var(--navy-700)">🔒 Complete previous lesson first</span>
                    <?php else: $src = $ls['external_url'] ?: ($ls['content_url'] ? url('/' . $ls['content_url']) : null);
                    // Completion gate: button disabled until material actually consumed.
                    $vw = (int)($p['verified_watch_sec'] ?? 0); $dur = (int)($ls['duration_min'] ?? 0) * 60;
                    $canComplete = $ls['lesson_type']==='pdf' ? ($vw >= 60 || ($p['video_pct']??0) >= 100) : ($dur > 0 ? $vw >= $dur*0.8 : $vw >= 300 || ($p['video_pct']??0) >= 90);
                    $dis = $canComplete ? '' : ' disabled title="Finish the video/PDF first" style="opacity:.45;cursor:not-allowed"'; ?>
                    <?php if ($ls['lesson_type']==='video' && $src): ?>
                        <button class="btn btn-ghost btn-sm academy-play" data-lesson="<?= (int)$ls['id'] ?>" data-src="<?= e($src) ?>">Play</button>
                    <?php elseif ($ls['lesson_type']==='pdf' && $src): ?>
                        <button class="btn btn-ghost btn-sm academy-pdf" data-lesson="<?= (int)$ls['id'] ?>" data-src="<?= e($src) ?>">Open PDF</button>
                        <button class="btn btn-ghost btn-sm academy-complete" data-lesson="<?= (int)$ls['id'] ?>"<?= $dis ?>>Mark read</button>
                    <?php elseif ($src): ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e($src) ?>" target="_blank" rel="noopener">Open</a>
                        <button class="btn btn-ghost btn-sm academy-complete" data-lesson="<?= (int)$ls['id'] ?>"<?= $dis ?>>Mark done</button>
                    <?php else: ?>
                        <button class="btn btn-ghost btn-sm academy-complete" data-lesson="<?= (int)$ls['id'] ?>"<?= $dis ?>>Mark done</button>
                    <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($lessons[$course['id']])): ?><tr><td colspan="7" class="empty-state">No lessons yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
<?php endforeach; ?>
<?php if (empty($courses)): ?><div class="panel card-3d empty-state">No published courses at this level.</div><?php endif; ?>

<div class="panel-grid" style="margin-top:20px">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Level Tests</h3><p>Overseer review required</p></div></header>
        <?php if(empty($assessments)): ?><p class="empty-state">No tests submitted.</p><?php else: ?>
        <ul class="timeline-list"><?php foreach($assessments as $a): ?><li><span class="tl-body"><strong>Level <?= (int)$a['level_id'] ?> - <?= (int)$a['score'] ?>/<?= (int)$a['total'] ?></strong><em><span class="badge <?= $a['status']==='passed'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($a['status'])) ?></span> <?= e($a['created_at']) ?></em></span>
        <?php if($a['status']==='pending' && (\App\Core\Auth::user()['role']??'')==='apostolic_overseer'): ?><form method="post" action="<?= e(url('/academy/assessment/'.$a['id'].'/review')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-primary btn-sm">Review &amp; grade</button></form><?php endif; ?></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Certificates</h3></div></header>
        <?php if (empty($certs)): ?><p class="empty-state">No certificates yet.</p><?php else: ?>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Certificate</th><th>Level</th><th>Status</th><th>Issued</th></tr></thead><tbody>
            <?php foreach ($certs as $c): ?><tr><td><?= e($c['title']) ?></td><td><?= (int)$c['level'] ?></td><td><span class="badge badge-blue"><?= e(ucfirst($c['status'])) ?></span></td><td><?= $c['issued_at']?e(date('d M Y',strtotime($c['issued_at']))):'-' ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </div>
    <div class="panel card-3d">
        <header class="panel-head"><div><h3>Progression History</h3></div></header>
        <?php if (empty($progressions)): ?><p class="empty-state">No progression requests.</p><?php else: ?>
        <ul class="timeline-list"><?php foreach ($progressions as $p): ?><li><span class="tl-date"><?= e(date('d M',strtotime($p['created_at']))) ?></span>
            <span class="tl-body"><strong>L<?= (int)$p['from_level'] ?> → L<?= (int)$p['to_level'] ?></strong>
            <em><span class="badge <?= $p['status']==='approved'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($p['status'])) ?></span> <?= $p['decider']?'- '.$p['decider']:'' ?></em></span></li><?php endforeach;?></ul><?php endif; ?>
    </div>
</div>

<script>
(function(){
    const MEMBER_ID = <?= $memberId ?>;
    const PROGRESS_URL = <?= json_encode(url('/academy/progress')) ?>;
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    function post(data){
        data._csrf = CSRF; data.member_id = MEMBER_ID;
        return fetch(PROGRESS_URL,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams(data)}).then(r=>r.json());
    }
    // Non-video completion.
    document.querySelectorAll('.academy-complete').forEach(b=>b.addEventListener('click',()=>{
        post({lesson_id:b.dataset.lesson,type:'reading',pct:100}).then(()=>{b.textContent='Done OK';b.disabled=true;});
    }));
    // Inline video player with REAL playback tracking (timeupdate/ended events).
    let activeVideo = null, videoTimer = null, videoLesson = null;
    function startVideoTracking(lessonId, video){
        videoLesson = lessonId;
        clearInterval(videoTimer);
        videoTimer = setInterval(()=>{
            if (!video || video.paused || video.ended) return;
            const pct = video.duration ? Math.round(video.currentTime / video.duration * 100) : 0;
            post({lesson_id:lessonId, type:'video', position:Math.round(video.currentTime), pct:pct,
                  delta_sec:10, started: video.currentTime < 12 ? '1' : '0'})
                .then(r=>{ if(r.status==='completed'){ video.pause(); clearInterval(videoTimer);
                    const b=document.querySelector('.academy-play[data-lesson="'+lessonId+'"]'); if(b){b.textContent='Completed OK';b.disabled=true;} }});
        }, 10000);
    }
    function stopVideoTracking(){ clearInterval(videoTimer); videoTimer=null; }

    document.querySelectorAll('.academy-play').forEach(b=>b.addEventListener('click',()=>{
        const src=b.dataset.src, lessonId=b.dataset.lesson;
        document.querySelectorAll('.academy-player').forEach(p=>p.remove());
        const wrap=document.createElement('div');
        wrap.className='academy-player';
        wrap.innerHTML='<video controls style="width:100%;max-height:420px;border-radius:12px" src="'+src+'"></video>';
        b.closest('td').appendChild(wrap);
        const v=wrap.querySelector('video');
        activeVideo=v;
        v.addEventListener('play',()=>{ post({lesson_id:lessonId,type:'video',position:Math.round(v.currentTime||0),pct:0,delta_sec:0,started:'1'}); startVideoTracking(lessonId,v); });
        v.addEventListener('pause',()=>post({lesson_id:lessonId,type:'video',position:Math.round(v.currentTime||0),pct:v.duration?Math.round(v.currentTime/v.duration*100):0,delta_sec:0}));
        v.addEventListener('ended',()=>{ stopVideoTracking(); post({lesson_id:lessonId,type:'video',position:Math.round(v.duration||0),pct:100,delta_sec:0,completed:'1'}).then(()=>{b.textContent='Completed OK';b.disabled=true;}); });
        v.play().catch(()=>{});
    }));

    // PDF tracking: open file + accumulate read-time while page is open.
    document.querySelectorAll('.academy-pdf').forEach(b=>b.addEventListener('click',()=>{
        const src=b.dataset.src, lessonId=b.dataset.lesson;
        window.open(src,'_blank','noopener');
        let secs=0;
        const iv=setInterval(()=>{
            secs+=10;
            const pct=Math.min(100,Math.round(secs/ (secs+120) *100)); // estimate until provider events
            post({lesson_id:lessonId,type:'pdf',position:secs,pct:pct,delta_sec:10})
                .then(r=>{ if(r.status==='completed'){clearInterval(iv);const c=document.querySelector('.academy-complete[data-lesson="'+lessonId+'"]');if(c){c.textContent='Read OK';c.disabled=true;}}});
        },10000);
        b.textContent='Tracking read...';
    }));
})();
</script>
