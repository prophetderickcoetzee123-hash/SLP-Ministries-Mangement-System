<?php /** @var array $cert @var array $member */
?>
<div class="panel card-3d" style="max-width:720px;margin:40px auto;padding:48px;text-align:center">
    <div style="font-size:14px;letter-spacing:3px;color:var(--gold);font-weight:700">SPRINGS OF LIFE PROPHETIC MINISTRIES</div>
    <h1 style="margin:18px 0;font-size:34px;color:var(--navy-700)">Certificate of Completion</h1>
    <p style="font-size:16px">This certifies that</p>
    <h2 style="margin:10px 0;color:var(--blue-500)"><?= e($member['name']) ?></h2>
    <p style="font-size:15px">has successfully completed <strong><?= e($cert['title']) ?></strong></p>
    <p style="color:var(--text-muted)"><?= $cert['issued_at']?e(date('d F Y',strtotime($cert['issued_at']))):'' ?> - Otjiwarongo, Namibia</p>
    <div style="margin-top:30px;display:flex;justify-content:space-around">
        <div><div style="border-top:1px solid var(--navy-700);padding-top:6px;font-size:12px">Prophet Derick Coetzee<br>Apostolic Overseer</div></div>
        <div><div style="border-top:1px solid var(--navy-700);padding-top:6px;font-size:12px">Academy Director<br>SLPM</div></div>
    </div>
    <p style="margin-top:24px;font-size:11px;color:var(--text-muted)"><?= e($cert['certificate_no']??'') ?> - Verify at slpm.org.na</p>
    <button onclick="window.print()" class="btn btn-primary" style="margin-top:16px">Print / Save PDF</button>
</div>
