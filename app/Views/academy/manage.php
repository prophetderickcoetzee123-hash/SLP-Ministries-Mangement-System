<?php /** @var array $levels @var array $courses */
$lessons = \App\Core\Database::all('SELECT * FROM academy_lessons ORDER BY course_id, sort_order, id');
$byCourse = []; foreach ($lessons as $l) $byCourse[$l['course_id']][] = $l;
?>
<section class="page-head card-3d"><div><h2>Academy Management</h2><p>Curriculum, courses, lessons - Main Leadership operational control</p></div>
<div class="head-actions"><a href="<?= e(url('/academy/progression-queue')) ?>" class="btn btn-gold">Progression approvals</a></div></section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Levels</h3></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>#</th><th>Name</th><th>Requirements</th></tr></thead><tbody>
        <?php foreach ($levels as $lv): ?><tr><td><?= (int)$lv['level_no'] ?></td><td><strong><?= e($lv['name']) ?></strong><br><span style="font-size:12px;color:var(--text-muted)"><?= e(substr($lv['description']??'',0,80)) ?></span></td><td style="font-size:12px"><?= e(substr($lv['requirements']??'',0,80)) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Add / Edit Course</h3></div></header>
        <form method="post" action="<?= e(url('/academy/manage/course')) ?>" class="member-form">
            <?= csrf_field() ?>
            <div class="form-grid">
                <label class="field"><span>Level</span><select name="level_id"><?php foreach($levels as $lv):?><option value="<?= (int)$lv['id'] ?>"><?= (int)$lv['level_no'] ?> - <?= e($lv['name']) ?></option><?php endforeach;?></select></label>
                <label class="field"><span>Title *</span><input name="title" required></label>
                <label class="field"><span>Description</span><input name="description"></label>
                <label class="field"><span>Status</span><select name="status"><option value="draft">Draft</option><option value="published">Published</option><option value="archived">Archived</option></select></label>
            </div>
            <button class="btn btn-primary btn-sm">Save course</button>
        </form>
    </div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Courses &amp; Lessons</h3></div></header>
    <?php foreach ($courses as $c): ?>
    <div style="border-bottom:1px solid rgba(145,169,231,.2);padding:14px 0">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <div><strong><?= e($c['title']) ?></strong> <span class="badge badge-blue"><?= e($c['level_name']) ?></span> <span class="badge <?= $c['status']==='published'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($c['status'])) ?></span></div>
            <span style="display:flex;gap:10px;align-items:center">
                <span style="font-size:12px;color:var(--text-muted)"><?= count($byCourse[$c['id']] ?? []) ?> lessons</span>
                <form method="post" action="<?= e(url('/academy/manage/course/'.$c['id'].'/delete')) ?>" class="inline-form" onsubmit="return confirm('Delete this course AND all <?= count($byCourse[$c['id']] ?? []) ?> topics, quiz questions and uploaded files permanently?');">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm" style="font-size:12px;padding:4px 12px;background:#c0392b;color:#fff;border-color:#c0392b">🗑 Delete course</button>
                </form>
            </span>
        </div>
        <ul style="margin:8px 0 0 18px;font-size:13px;color:var(--text)">
            <?php foreach (($byCourse[$c['id']] ?? []) as $ls): ?>
                <li><?= e($ls['title']) ?> <em style="color:var(--text-muted)">- <?= e(ucfirst(str_replace('_',' ',$ls['lesson_type']))) ?><?= $ls['duration_min']?' - '.$ls['duration_min'].'min':'' ?><?= $ls['is_required']?'':' - optional' ?></em> <?php if ((int)($ls['quiz_count']??0) > 0): ?><span class="badge badge-blue" style="font-size:10px"><?= (int)$ls['quiz_count'] ?> quiz Qs</span><?php endif; ?>
                <?php if (empty($ls['is_published'])): ?><span class="badge badge-gold" style="font-size:10px">Unpublished</span><?php endif; ?>
                <form method="post" action="<?= e(url('/academy/manage/lesson/'.$ls['id'].'/toggle-publish')) ?>" class="inline-form" style="display:inline">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm" style="font-size:12px;padding:4px 12px;<?= !empty($ls['is_published']) ? 'background:#B8860B;color:#fff;border-color:#B8860B' : 'background:#1d7a3d;color:#fff;border-color:#1d7a3d' ?>"><?= !empty($ls['is_published']) ? '⏸ Unpublish' : '▶ Publish' ?></button>
                </form>
                <form method="post" action="<?= e(url('/academy/manage/lesson/'.$ls['id'].'/delete')) ?>" class="inline-form" style="display:inline" onsubmit="return confirm('Remove this topic permanently? Its quiz questions and uploaded files will be deleted. Student quiz papers are kept as record.');">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm" style="font-size:12px;padding:4px 12px;background:#c0392b;color:#fff;border-color:#c0392b">🗑 Delete topic</button>
                </form></li>
            <?php endforeach; ?>
            <?php if (empty($byCourse[$c['id']])): ?><li style="color:var(--text-muted)">No lessons yet.</li><?php endif; ?>
        </ul>
        <?php foreach (($byCourse[$c['id']] ?? []) as $ls): ?>
        <form method="post" action="<?= e(url('/academy/manage/lesson')) ?>" enctype="multipart/form-data" class="member-form" style="margin:6px 0;padding:8px;background:rgba(40,102,201,.06);border-radius:10px">
            <?= csrf_field() ?><input type="hidden" name="lesson_id" value="<?= (int)$ls['id'] ?>">
            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;font-size:12px">
                <strong><?= e($ls['title']) ?> - upload files:</strong>
                <input type="file" name="video_file" accept="video/mp4" style="font-size:12px"><span style="color:var(--text-muted)">MP4 video</span>
                <input type="file" name="pdf_file" accept="application/pdf,.doc,.docx" style="font-size:12px"><span style="color:var(--text-muted)">PDF / document</span>
                <button class="btn btn-ghost btn-sm">Upload</button>
                <?php
                $hasDoc = !empty($ls['pdf_url']) || (bool) preg_match('/\.(pdf|docx?)(\?|#|$)/i', (string)($ls['file_path'] ?? '') . ' ' . (string)($ls['content_url'] ?? '') . ' ' . (string)($ls['external_url'] ?? ''));
                if ($hasDoc): ?><a href="<?= e(url('/academy/material/'.$ls['id'].'/pdf')) ?>" target="_blank" class="btn btn-ghost btn-sm">📖 Read PDF</a><?php endif; ?>
            </div>
        </form>
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin:4px 0 10px">
            <form method="post" action="<?= e(url('/academy/manage/lesson/'.$ls['id'].'/toggle-publish')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button class="btn btn-sm" style="font-size:12px;padding:4px 12px;<?= !empty($ls['is_published']) ? 'background:#B8860B;color:#fff;border-color:#B8860B' : 'background:#1d7a3d;color:#fff;border-color:#1d7a3d' ?>"><?= !empty($ls['is_published']) ? '⏸ Unpublish topic' : '▶ Publish topic' ?></button>
            </form>
            <form method="post" action="<?= e(url('/academy/manage/lesson/'.$ls['id'].'/delete')) ?>" class="inline-form" onsubmit="return confirm('Remove this topic permanently? Its quiz questions and uploaded files will be deleted. Student quiz papers are kept as record.');">
                <?= csrf_field() ?>
                <button class="btn btn-sm" style="font-size:12px;padding:4px 12px;background:#c0392b;color:#fff;border-color:#c0392b">🗑 Delete topic</button>
            </form>
        </div>
        <details style="margin:6px 0;padding:8px;background:rgba(40,102,201,.06);border-radius:10px">
            <summary style="cursor:pointer;font-size:12px;font-weight:700">✏️ Edit topic: <?= e($ls['title']) ?></summary>
            <form method="post" action="<?= e(url('/academy/manage/lesson')) ?>" class="member-form" enctype="multipart/form-data" style="margin-top:8px">
                <?= csrf_field() ?><input type="hidden" name="lesson_id" value="<?= (int)$ls['id'] ?>">
                <input type="hidden" name="content_url" value="<?= e($ls['content_url'] ?? '') ?>">
                <input type="hidden" name="external_url" value="<?= e($ls['external_url'] ?? '') ?>">
                <div class="form-grid" style="grid-template-columns:1.6fr 1fr 1fr 1fr auto">
                    <input name="title" value="<?= e($ls['title']) ?>" placeholder="Topic title" required>
                    <input name="description" value="<?= e($ls['description'] ?? '') ?>" placeholder="Topic description">
                    <select name="lesson_type"><?php foreach(['video','pdf','quiz','assignment','reading','presentation','bible_study','practical'] as $t):?><option value="<?= $t ?>" <?= $ls['lesson_type']===$t?'selected':'' ?>><?= ucwords(str_replace('_',' ',$t)) ?></option><?php endforeach;?></select>
                    <input name="duration_min" type="number" min="0" value="<?= (int)($ls['duration_min'] ?? 0) ?: '' ?>" placeholder="Min">
                    <input name="pass_score" type="number" min="0" max="100" value="<?= (int)($ls['pass_score'] ?? 0) ?: '' ?>" placeholder="Pass %">
                    <label style="font-size:12px;display:flex;align-items:center;gap:4px"><input type="checkbox" name="is_required" value="1" <?= !empty($ls['is_required'])?'checked':'' ?>> Required</label>
                </div>
                <button class="btn btn-primary btn-sm" style="margin-top:6px">Save topic</button>
            </form>
            <?php
            $__vexts = ['mp4','webm','mov','m4v','avi','mkv']; $__pexts = ['pdf','doc','docx'];
            $__hasVid = !empty($ls['video_url']) || in_array(strtolower(pathinfo((string)($ls['file_path'] ?? $ls['content_url'] ?? ''), PATHINFO_EXTENSION)), $__vexts, true);
            $__hasPdf = !empty($ls['pdf_url']) || in_array(strtolower(pathinfo((string)($ls['file_path'] ?? $ls['content_url'] ?? ''), PATHINFO_EXTENSION)), $__pexts, true);
            ?>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;font-size:12px">
                <?php if ($__hasVid): ?>
                <form method="post" action="<?= e(url('/academy/manage/lesson/'.$ls['id'].'/remove-file')) ?>" onsubmit="return confirm('Remove the video file from this topic?');">
                    <?= csrf_field() ?><input type="hidden" name="kind" value="video">
                    <button class="btn btn-ghost btn-sm" style="color:#c0392b">🗑 Remove video (MP4)</button>
                </form>
                <?php endif; ?>
                <?php if ($__hasPdf): ?>
                <form method="post" action="<?= e(url('/academy/manage/lesson/'.$ls['id'].'/remove-file')) ?>" onsubmit="return confirm('Remove the PDF/document from this topic?');">
                    <?= csrf_field() ?><input type="hidden" name="kind" value="pdf">
                    <button class="btn btn-ghost btn-sm" style="color:#c0392b">🗑 Remove PDF/doc</button>
                </form>
                <?php endif; ?>
                <?php if (!$__hasVid && !$__hasPdf): ?><span style="color:var(--text-muted)">No files attached.</span><?php endif; ?>
                <form method="post" action="<?= e(url('/academy/manage/lesson/'.$ls['id'].'/toggle-publish')) ?>" class="inline-form" style="display:inline">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm" style="font-size:12px"><?= !empty($ls['is_published']) ? 'Unpublish topic' : 'Publish topic' ?></button>
                </form>
            </div>
        </details>
        <form method="post" action="<?= e(url('/academy/quiz/question')) ?>" class="member-form" style="margin:6px 0;padding:8px;background:rgba(201,162,39,.06);border-radius:10px">
            <?= csrf_field() ?><input type="hidden" name="lesson_id" value="<?= (int)$ls['id'] ?>">
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                <strong style="font-size:12px"><?= e($ls['title']) ?> - add quiz Q:</strong>
                <input name="question" placeholder="Question" required style="flex:2;min-width:180px;padding:7px;border:1px solid rgba(145,169,231,.5);border-radius:8px;font-size:12px">
                <input name="options[]" placeholder="Option A" required style="width:110px;padding:7px;border:1px solid rgba(145,169,231,.5);border-radius:8px;font-size:12px">
                <input name="options[]" placeholder="Option B" required style="width:110px;padding:7px;border:1px solid rgba(145,169,231,.5);border-radius:8px;font-size:12px">
                <input name="options[]" placeholder="Option C" style="width:110px;padding:7px;border:1px solid rgba(145,169,231,.5);border-radius:8px;font-size:12px">
                <input name="options[]" placeholder="Option D" style="width:110px;padding:7px;border:1px solid rgba(145,169,231,.5);border-radius:8px;font-size:12px">
                <select name="correct_index" style="padding:7px;border:1px solid rgba(145,169,231,.5);border-radius:8px;font-size:12px"><option value="0">A correct</option><option value="1">B correct</option><option value="2">C correct</option><option value="3">D correct</option></select>
                <button class="btn btn-gold btn-sm">+ Q</button>
            </div>
        </form>
        <div style="display:flex;gap:8px;align-items:center;margin:4px 0 10px;flex-wrap:wrap">
            <form method="post" action="<?= e(url('/academy/quiz/generate')) ?>">
                <?= csrf_field() ?><input type="hidden" name="lesson_id" value="<?= (int)$ls['id'] ?>">
                <button class="btn btn-ghost btn-sm">⚡ Auto-generate 20 quiz Qs</button>
            </form>
            <a href="<?= e(url('/academy/quiz/'.$ls['id'])) ?>" class="btn btn-ghost btn-sm">👁 View question paper (<?= (int)($ls['quiz_count']??0) ?>)</a>
        </div>
        <form method="post" action="<?= e(url('/academy/manage/lesson/'.$ls['id'].'/delete')) ?>" style="margin:0 0 10px" onsubmit="return confirm('Delete this lesson and ALL its video/PDF files permanently? Student quiz papers are kept as record.');">
            <?= csrf_field() ?><button class="btn btn-ghost btn-sm" style="color:#c0392b">🗑 Delete lesson + files</button>
        </form>
        <?php endforeach; ?>
        <form method="post" action="<?= e(url('/academy/manage/lesson')) ?>" enctype="multipart/form-data" class="member-form" style="margin-top:8px">
            <?= csrf_field() ?><input type="hidden" name="course_id" value="<?= (int)$c['id'] ?>">
            <div class="form-grid" style="grid-template-columns:1.6fr 1fr 1fr 1fr 1.4fr auto">
                <input name="title" placeholder="New topic title" required>
                <input name="description" placeholder="Topic description">
                <select name="lesson_type"><?php foreach(['video','pdf','quiz','assignment','reading','presentation','bible_study','practical'] as $t):?><option value="<?= $t ?>"><?= ucwords(str_replace('_',' ',$t)) ?></option><?php endforeach;?></select>
                <input name="duration_min" type="number" placeholder="Min" min="0">
                <input name="pass_score" type="number" placeholder="Pass %" min="0" max="100">
                <input type="file" name="video_file" accept="video/mp4"><label style="font-size:11px;color:var(--text-muted)">Video file (MP4 only)</label>
                        <input type="file" name="pdf_file" accept="application/pdf,.doc,.docx"><label style="font-size:11px;color:var(--text-muted)">PDF / document</label>
                        <input type="file" name="file" accept="video/mp4,application/pdf,.doc,.docx,.ppt,.pptx"><label style="font-size:11px;color:var(--text-muted)">Main file (legacy)</label>
                <button class="btn btn-ghost btn-sm">Add</button>
            </div>
        </form>
    </div>
    <?php endforeach; ?>
</div>
