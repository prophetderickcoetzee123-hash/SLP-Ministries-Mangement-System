<?php /** @var array $items @var int $unread @var string $filter */
$filters=['all'=>'All','unread'=>'Unread','read'=>'Read'];
?>
<section class="page-head card-3d">
    <div><h2>Notification Centre</h2><p><?= $unread ?> unread - tasks, approvals, reminders and alerts</p></div>
    <div class="head-actions">
        <div class="panel-tabs">
            <?php foreach($filters as $k=>$lbl): ?><a href="<?= e(url('/notifications?f='.$k)) ?>" class="tab-link <?= $filter===$k?'is-active':'' ?>"><?= $lbl ?></a><?php endforeach; ?>
        </div>
        <?php if($unread>0): ?><form method="post" action="<?= e(url('/notifications/read-all')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Mark all read</button></form><?php endif; ?>
        <form method="post" action="<?= e(url('/notifications/mute')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-ghost btn-sm"><?= str_contains((string)(auth_user()['notify_mute']??''),'automation')?'Unmute automation':'Mute automation' ?></button></form>
    </div>
</section>

<div class="panel card-3d">
    <ul class="timeline-list" style="padding:8px 0">
        <?php foreach($items as $n): ?>
            <li style="<?= $n['is_read']?'opacity:.65':'' ?>">
                <span class="tl-date"><?= e(date('d M H:i',strtotime($n['created_at']))) ?></span>
                <span class="tl-body">
                    <strong><?= e($n['message']) ?></strong>
                    <em><?= e(ucfirst(str_replace('_',' ',$n['type']))) ?><?= $n['link']?' - <a href="'.e(url($n['link'])).'" style="color:var(--blue-500)">Open →</a>':'' ?></em>
                </span>
                <?php if(!$n['is_read']): ?><form method="post" action="<?= e(url('/notifications/'.$n['id'].'/read')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Mark read</button></form><?php endif; ?>
            </li>
        <?php endforeach; ?>
        <?php if(empty($items)): ?><li class="empty-state">No notifications<?= $filter!=='all'?' in this filter':'' ?>.</li><?php endif; ?>
    </ul>
</div>
