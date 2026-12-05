<?php /** @var string $q @var array $results @var array $flat @var int $total @var string $type @var int $groupId @var array $groups */
$sections=['Members','Visitors','GEN12 Groups','Academy Learners','Courses','Events','Documents','Attendance','Tasks'];
?>
<section class="page-head card-3d"><div><h2>Global Search</h2><p>Permission-scoped results across the whole system</p></div></section>

<div class="panel card-3d filter-panel"><form method="get" action="<?= e(url('/search')) ?>" class="panel-tabs" style="display:flex;gap:8px;flex-wrap:wrap">
    <input name="q" value="<?= e($q) ?>" placeholder="Search members, visitors, learners, events, documents..." style="flex:1;min-width:220px;padding:10px 14px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:14px" autofocus>
    <select name="type" style="padding:9px;border:1px solid rgba(145,169,231,.5);border-radius:10px">
        <option value="all" <?= $type==='all'?'selected':'' ?>>All types</option>
        <option value="members" <?= $type==='members'?'selected':'' ?>>Members</option>
        <option value="visitors" <?= $type==='visitors'?'selected':'' ?>>Visitors</option>
        <option value="groups" <?= $type==='groups'?'selected':'' ?>>GEN12 Groups</option>
        <option value="learners" <?= $type==='learners'?'selected':'' ?>>Learners</option>
        <option value="events" <?= $type==='events'?'selected':'' ?>>Events</option>
        <option value="documents" <?= $type==='documents'?'selected':'' ?>>Documents</option>
    </select>
    <?php if(!empty($groups)): ?><select name="group" style="padding:9px;border:1px solid rgba(145,169,231,.5);border-radius:10px"><option value="0">All groups</option><?php foreach($groups as $g):?><option value="<?= (int)$g['id'] ?>" <?= $groupId===(int)$g['id']?'selected':'' ?>><?= e($g['name']) ?></option><?php endforeach;?></select><?php endif; ?>
    <button class="btn btn-primary">Search</button>
</form></div>

<?php if($q!==''): ?>
<p style="margin:10px 0;color:var(--text-muted)"><?= $total ?> result<?= $total===1?'':'s' ?> for "<?= e($q) ?>"</p>
<?php foreach($sections as $sec): if(empty($results[$sec])) continue; ?>
<div class="panel card-3d" style="margin-bottom:16px"><header class="panel-head"><div><h3><?= e($sec) ?></h3><p><?= count($results[$sec]) ?> found</p></div></header>
    <ul class="timeline-list">
        <?php foreach($results[$sec] as $r): ?>
            <li><span class="tl-body"><a href="<?= e(url($r['url'])) ?>" style="color:var(--navy-700);font-weight:700;text-decoration:none"><?= e($r['title']) ?></a>
            <em><?= e($r['code']??'') ?><?= $r['code']?' - ':'' ?><?= e($r['sub']??'') ?></em></span></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endforeach; ?>
<?php if($total===0): ?><div class="panel card-3d"><p class="empty-state">No results found for "<?= e($q) ?>".</p></div><?php endif; ?>
<?php endif; ?>
