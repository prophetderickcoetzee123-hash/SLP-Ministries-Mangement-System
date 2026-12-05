<?php /** @var array $inbox @var array $sent @var array $recipients @var int $unread */
?>
<section class="page-head card-3d"><div><h2>Messages</h2><p><?= $unread ?> unread - role-based contacts only</p></div></section>
<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Inbox</h3><p>Messages to you</p></div></header>
        <ul class="timeline-list">
            <?php foreach($inbox as $msg): ?>
                <li><span class="tl-date"><?= e(date('d M H:i',strtotime($msg['created_at']))) ?></span>
                    <span class="tl-body"><strong><?= e($msg['sender_name']) ?></strong><em><?= e($msg['subject']??'') ?> - <?= e(substr($msg['body'],0,90)) ?></em></span>
                    <form method="post" action="<?= e(url('/messages/'.$msg['id'].'/read')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Read</button></form></li>
            <?php endforeach; ?>
            <?php if(empty($inbox)): ?><li class="empty-state">No unread messages.</li><?php endif; ?>
        </ul>
    </div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Compose</h3><p>Send to your permitted contacts</p></div></header>
        <form method="post" action="<?= e(url('/messages/send')) ?>" class="member-form"><?= csrf_field() ?>
            <select name="recipient_user_id" style="width:100%;padding:9px;border:1px solid rgba(145,169,231,.5);border-radius:10px;margin-bottom:8px">
                <option value="0">- Select leader -</option>
                <?php foreach(($recipients['users']??[]) as $u): ?><option value="<?= (int)$u['id'] ?>"><?= e($u['name'].($u['title']?' ('.$u['title'].')':'')) ?></option><?php endforeach; ?>
            </select>
            <?php if(!empty($recipients['members'])): ?>
            <select name="recipient_member_id" style="width:100%;padding:9px;border:1px solid rgba(145,169,231,.5);border-radius:10px;margin-bottom:8px">
                <option value="0">- Select member -</option>
                <?php foreach($recipients['members'] as $mm): ?><option value="<?= (int)$mm['id'] ?>"><?= e($mm['name'].' ('.$mm['member_no'].')') ?></option><?php endforeach; ?>
            </select><?php endif; ?>
            <input name="subject" placeholder="Subject" style="width:100%;padding:9px;border:1px solid rgba(145,169,231,.5);border-radius:10px;margin-bottom:8px">
            <textarea name="body" rows="4" placeholder="Message..." required style="width:100%;padding:10px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px"></textarea>
            <button class="btn btn-primary btn-sm" style="margin-top:8px">Send</button>
        </form>
    </div>
    <div class="panel card-3d"><header class="panel-head"><div><h3>Sent</h3></div></header>
        <ul class="timeline-list">
            <?php foreach($sent as $msg): ?><li><span class="tl-date"><?= e(date('d M',strtotime($msg['created_at']))) ?></span><span class="tl-body"><strong>To <?= e($msg['recipient_label']) ?></strong><em><?= e(substr($msg['body'],0,80)) ?></em></span></li><?php endforeach; ?>
            <?php if(empty($sent)): ?><li class="empty-state">Nothing sent yet.</li><?php endif; ?>
        </ul>
    </div>
</div>
