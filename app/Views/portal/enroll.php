<?php /** @var ?array $member */ ?>
<section class="page-head card-3d"><div><h2>Welcome<?= $member?' back, '.e(explode(' ',$member['name'])[0]):'' ?> 👋</h2><p>Enroll in the Academy to start your training</p></div></section>
<div class="panel card-3d" style="text-align:center;padding:48px 24px;max-width:560px;margin:40px auto">
    <div style="font-size:56px;margin-bottom:12px">🎓</div>
    <h2 style="margin-bottom:8px">Enroll in Babies in Christ Training</h2>
    <p style="color:var(--text-muted);margin-bottom:24px">Click below to request enrolment - the Overseer or First Lady will approve your account, then your training begins.</p>
    <?php if($member): ?>
    <form method="post" action="<?= e(url('/my-portal/enroll')) ?>"><?= csrf_field() ?>
        <button class="btn btn-primary" style="font-size:20px;padding:18px 48px;border-radius:14px">✔ ENROLL NOW</button>
    </form>
    <?php else: ?><p class="empty-state">No student record linked to your account - contact the church office.</p><?php endif; ?>
</div>
