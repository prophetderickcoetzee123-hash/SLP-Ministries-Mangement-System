<?php /** @var array $stats @var array $atRisk @var array $charts @var array $recommendations @var array $members @var bool $canRecommend */
?>
<section class="page-head card-3d">
    <div><h2>Discipleship Training Lane</h2><p>Independent monitoring of all member &amp; leader training - read-only oversight, recommendations only</p></div>
    <div class="head-actions"><a href="<?= e(url('/discipleship-training/reports')) ?>" class="btn btn-gold">Training reports</a></div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['total'] ?></span><span class="strip-label">Enrolled learners</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['active'] ?></span><span class="strip-label">Active</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['not_started'] ?></span><span class="strip-label">Not started</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['inactive'] ?></span><span class="strip-label">Inactive 30d+</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['behind'] ?></span><span class="strip-label">Behind schedule</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['completion_rate'] ?>%</span><span class="strip-label">Completion rate</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['ready'] ?></span><span class="strip-label">Ready to progress</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['certs_pending'] ?>/<?= $stats['certs_issued'] ?></span><span class="strip-label">Certificates pending/issued</span></div>
</section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Learners Needing Support</h3><p>Low progress or inactive 30+ days - intervention candidates</p></div></header>
        <div class="table-wrap"><table class="matrix-table"><thead><tr><th>Learner</th><th>Group</th><th>Level</th><th>Progress</th><th>Last activity</th><th></th></tr></thead><tbody>
        <?php foreach ($atRisk as $l): $days = $l['last_learning_at'] ? (int)((time()-strtotime($l['last_learning_at']))/86400) : null; ?>
            <tr>
                <td><strong><?= e($l['member_name']) ?></strong><br><code><?= e($l['learner_no'] ?? '') ?></code></td>
                <td><?= e($l['group_name'] ?? '-') ?></td>
                <td>L<?= (int)$l['academy_level'] ?></td>
                <td><div class="progress-bar" style="width:70px;display:inline-block;vertical-align:middle"><span style="width:<?= (int)$l['progress_pct'] ?>%"></span></div> <?= (int)$l['progress_pct'] ?>%</td>
                <td style="font-size:12px"><?= $l['last_learning_at'] ? e(date('d M',strtotime($l['last_learning_at']))) : 'Never' ?><?= $days!==null?' ('.$days.'d)':'' ?></td>
                <td><?php if ($canRecommend): ?><a href="<?= e(url('/academy/learner/'.$l['member_id'])) ?>" class="btn btn-ghost btn-sm">View</a><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($atRisk)): ?><tr><td colspan="6" class="empty-state">No at-risk learners - great job!</td></tr><?php endif; ?>
        </tbody></table></div>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Submit Recommendation</h3><p>Interventions are logged &amp; tracked - lane cannot change curriculum or grades</p></div></header>
        <?php if ($canRecommend): ?>
        <form method="post" action="<?= e(url('/discipleship-training/recommend')) ?>" class="member-form">
            <?= csrf_field() ?>
            <div class="form-grid">
                <label class="field"><span>Learner</span><select name="member_id" required><option value="">- Select -</option><?php foreach($members as $m):?><option value="<?= (int)$m['id'] ?>"><?= e($m['member_no'].' - '.$m['name']) ?></option><?php endforeach;?></select></label>
                <label class="field"><span>Type</span><select name="type"><?php foreach(['intervention','reminder','support','progression_review','report'] as $t):?><option value="<?= $t ?>"><?= ucwords(str_replace('_',' ',$t)) ?></option><?php endforeach;?></select></label>
                <label class="field"><span>Priority</span><select name="priority"><?php foreach(['low','normal','high','urgent'] as $p):?><option value="<?= $p ?>"><?= ucfirst($p) ?></option><?php endforeach;?></select></label>
                <label class="field"><span>Title *</span><input name="title" required placeholder="e.g. Check in on stalled video lessons"></label>
                <label class="field" style="grid-column:span 2"><span>Details</span><input name="description" placeholder="What should happen and why"></label>
            </div>
            <button class="btn btn-primary btn-sm">Submit recommendation</button>
        </form>
        <?php else: ?><p class="empty-state">Your role can view but not submit recommendations.</p><?php endif; ?>
    </div>
</div>

<div class="panel card-3d" style="margin-top:20px"><header class="panel-head"><div><h3>Recommendation Tracker</h3><p>Whether interventions were actioned</p></div></header>
    <div class="table-wrap"><table class="matrix-table">
        <thead><tr><th>Learner</th><th>Type</th><th>Recommendation</th><th>By</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($recommendations as $r): ?>
            <tr>
                <td><strong><?= e($r['member_name']) ?></strong></td>
                <td><span class="badge badge-blue"><?= e(ucfirst($r['type'])) ?></span></td>
                <td><?= e($r['title']) ?><br><em style="font-size:11px;color:var(--text-muted)"><?= e(substr($r['description']??'',0,80)) ?></em></td>
                <td style="font-size:12px"><?= e($r['created_name'] ?? '-') ?><br><em><?= e(date('d M',strtotime($r['created_at']))) ?></em></td>
                <td><span class="badge <?= $r['status']==='actioned'?'badge-blue':'badge-gold' ?>"><?= e(ucfirst($r['status'])) ?></span><?= $r['actioned_name']?'<br><em style="font-size:11px">by '.$r['actioned_name'].'</em>':'' ?></td>
                <td><?php if ($canRecommend && $r['status']==='open'): ?>
                    <form method="post" action="<?= e(url('/discipleship-training/recommend/'.$r['id'].'/resolve')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="status" value="actioned"><button class="btn btn-ghost btn-sm">Mark actioned</button></form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($recommendations)): ?><tr><td colspan="6" class="empty-state">No recommendations yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>
