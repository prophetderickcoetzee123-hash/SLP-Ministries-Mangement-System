<?php /** @var string $type @var array $rows @var array $types */
$headers = [
    'group' => ['Group','Learners','Avg progress','Completed','At risk'],
    'level' => ['Level','Learners','Avg progress','Completed'],
    'member'=> ['Member ID','Name','Learner','Level','Progress','Status','Learning min','Last activity'],
    'leader'=> ['Leader','Member','Level','Progress','Status'],
    'inactive'=> ['Member ID','Name','Level','Progress','Last activity','Learning min'],
    'course'=> ['Course','Level','Learners','Avg progress'],
    'video' => ['Lesson','Attempts','Watch time','Completions'],
    'monthly'=> ['Month','Active learners','Watch time (h)'],
];
$h = $headers[$type] ?? $headers['group'];
?>
<section class="page-head card-3d">
    <div><h2>Training Reports</h2><p>Independent lane reporting - read-only data, no curriculum changes</p></div>
</section>
<div class="panel card-3d filter-panel"><div class="panel-tabs">
    <?php foreach ($types as $k=>$lbl): ?><a href="<?= e(url('/discipleship-training/reports?type='.$k)) ?>" class="tab-link <?= $type===$k?'is-active':'' ?>"><?= e($lbl) ?></a><?php endforeach; ?>
</div></div>
<div class="panel card-3d"><div class="table-wrap"><table class="matrix-table">
    <thead><tr><?php foreach ($h as $c): ?><th><?= e($c) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php if (empty($rows)): ?><tr><td colspan="<?= count($h) ?>" class="empty-state" style="text-align:center;padding:24px">No data.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr>
        <?php if ($type==='group'): ?>
            <td><strong><?= e($r['group_name']) ?></strong></td><td><?= (int)$r['learners'] ?></td><td><?= (int)$r['avg_pct'] ?>%</td><td><?= (int)$r['completed'] ?></td><td><?= (int)$r['at_risk'] ?></td>
        <?php elseif ($type==='level'): ?>
            <td>L<?= (int)$r['lvl'] ?></td><td><?= (int)$r['learners'] ?></td><td><?= (int)$r['avg_pct'] ?>%</td><td><?= (int)$r['completed'] ?></td>
        <?php elseif ($type==='member'): ?>
            <td><code><?= e($r['member_no']) ?></code></td><td><strong><?= e($r['name']) ?></strong></td><td><code><?= e($r['learner_no']??'') ?></code></td><td>L<?= (int)$r['academy_level'] ?></td><td><?= (int)$r['progress_pct'] ?>%</td><td><?= e(ucfirst(str_replace('_',' ',$r['status']))) ?></td><td><?= (int)$r['total_learning_minutes'] ?></td><td><?= $r['last_learning_at']?e(date('d M Y',strtotime($r['last_learning_at']))):'-' ?></td>
        <?php elseif ($type==='leader'): ?>
            <td><?= e($r['leader']) ?></td><td><?= e($r['member_name']) ?></td><td>L<?= (int)$r['academy_level'] ?></td><td><?= (int)$r['progress_pct'] ?>%</td><td><?= e(ucfirst(str_replace('_',' ',$r['status']))) ?></td>
        <?php elseif ($type==='inactive'): ?>
            <td><code><?= e($r['member_no']) ?></code></td><td><strong><?= e($r['name']) ?></strong></td><td>L<?= (int)$r['academy_level'] ?></td><td><?= (int)$r['progress_pct'] ?>%</td><td><?= $r['last_learning_at']?e(date('d M Y',strtotime($r['last_learning_at']))):'Never' ?></td><td><?= (int)$r['total_learning_minutes'] ?></td>
        <?php elseif ($type==='course'): ?>
            <td><strong><?= e($r['title']) ?></strong></td><td><?= e($r['level_name']) ?></td><td><?= (int)$r['learners'] ?></td><td><?= (int)$r['avg_pct'] ?>%</td>
        <?php elseif ($type==='video'): ?>
            <td><?= e($r['title']) ?></td><td><?= (int)$r['attempts'] ?></td><td><?= round(((int)$r['watch_sec'])/60).' min' ?></td><td><?= (int)$r['completions'] ?></td>
        <?php elseif ($type==='monthly'): ?>
            <td><?= e($r['month']) ?></td><td><?= (int)$r['active_learners'] ?></td><td><?= round(((int)$r['watch_sec'])/3600,1) ?></td>
        <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
