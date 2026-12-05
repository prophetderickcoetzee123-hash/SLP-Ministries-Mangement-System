<?php /** @var array $member */ ?>
<section class="page-head card-3d"><div><h2>Awaiting Approval</h2><p>Your enrolment request is being reviewed</p></div></section>
<div class="panel card-3d" style="text-align:center;padding:48px 24px;max-width:560px;margin:40px auto">
    <div style="font-size:56px;margin-bottom:12px">⏳</div>
    <h2 style="margin-bottom:8px">Enrolment Pending</h2>
    <p style="color:var(--text-muted);margin-bottom:8px">Hi <?= e(explode(' ',$member['name'])[0]) ?> - your request to join <strong>Babies in Christ Training</strong> has been sent to the Overseer.</p>
    <p style="color:var(--text-muted);font-size:13px">Once approved you'll get access to all training videos, PDFs and topics. Check back soon or watch your notifications.</p>
</div>
