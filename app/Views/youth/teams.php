<?php /** @var array $teams @var bool $canAssign */
$stBadge=['open'=>'badge-gold','in_progress'=>'badge-blue','completed'=>'badge-blue','overdue'=>'badge-gold'];
?>
<section class="page-head card-3d"><div><h2>Youth Teams</h2><p>Daniel - Josua - Ester - David - tasks, members &amp; reports</p></div></section>
<?php foreach($teams as $t): ?>
<div class="panel card-3d" style="margin-bottom:20px">
    <header class="panel-head"><div><h3><?= e($t['name']) ?></h3><p>Leader: <?= e($t['leader_name']??'-') ?> - <?= $t['stats']['members'] ?> members - <?= $t['stats']['open'] ?> open - <?= $t['stats']['done'] ?> done</p></div></header>
    <div class="panel-grid" style="padding:14px">
        <div><h4 style="font-size:13px;margin-bottom:8px">Members (<?= count($t['members']) ?>)</h4>
            <ul class="timeline-list" style="max-height:220px;overflow-y:auto">
                <?php foreach($t['members'] as $m): ?><li><span class="tl-body"><strong><?= e($m['name']) ?></strong><em><?= e($m['member_no']) ?><?= $m['age_group']?' - '.e($m['age_group']):'' ?><?= $m['progress_pct']!==null?' - '.(int)$m['progress_pct'].'%':'' ?><?= $m['learn_status']?' - '.e(ucfirst(str_replace('_',' ',$m['learn_status']))):'' ?></em></span></li><?php endforeach; ?>
            </ul>
        </div>
        <div><h4 style="font-size:13px;margin-bottom:8px">Tasks &amp; Reports</h4>
            <?php if($canAssign): ?>
            <form method="post" action="<?= e(url('/youth/teams/task')) ?>" class="member-form" style="margin-bottom:10px"><?= csrf_field() ?>
                <input type="hidden" name="team_id" value="<?= (int)$t['id'] ?>">
                <input name="title" placeholder="New task for <?= e($t['name']) ?>" style="width:100%;padding:8px;border:1px solid rgba(145,169,231,.5);border-radius:8px;font-size:13px">
                <input name="due_date" type="date" style="margin-top:6px;width:100%;padding:8px;border:1px solid rgba(145,169,231,.5);border-radius:8px;font-size:13px">
                <button class="btn btn-gold btn-sm" style="margin-top:6px">Assign task</button>
            </form><?php endif; ?>
            <ul class="timeline-list">
                <?php foreach($t['tasks'] as $k): ?>
                    <li><span class="tl-date"><?= $k['due_date']?e(date('d M',strtotime($k['due_date']))):'-' ?></span>
                        <span class="tl-body"><strong><?= e($k['title']) ?></strong>
                        <em><span class="badge <?= $stBadge[$k['status']]??'badge-gold' ?>"><?= e(ucfirst(str_replace('_',' ',$k['status']))) ?></span><?= $k['report']?' - '.e(substr($k['report'],0,50)):'' ?></em></span>
                        <form method="post" action="<?= e(url('/youth/teams/task/'.$k['id'])) ?>" class="inline-form" style="display:flex;gap:4px"><?= csrf_field() ?>
                            <input type="hidden" name="status" value="<?= $k['status']==='completed'?'open':'completed' ?>">
                            <input name="report" placeholder="Report..." style="width:110px;padding:5px 8px;border:1px solid rgba(145,169,231,.4);border-radius:8px;font-size:12px">
                            <button class="btn btn-ghost btn-sm"><?= $k['status']==='completed'?'Reopen':'Complete' ?></button>
                        </form></li>
                <?php endforeach; ?>
                <?php if(empty($t['tasks'])): ?><li class="empty-state">No tasks yet.</li><?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<?php endforeach; ?>
