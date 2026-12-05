<?php /** @var array $docs @var array $categories @var array $staff @var bool $canManage @var string $q @var string $cat */
$catBadge=['administration'=>'badge-blue','leadership'=>'badge-blue','minutes'=>'badge-blue','policies'=>'badge-blue','gen12'=>'badge-blue','academy'=>'badge-blue','training_video'=>'badge-gold','bible_study'=>'badge-blue','presentation'=>'badge-blue','sunday_school'=>'badge-blue','youth'=>'badge-blue','outreach'=>'badge-blue','finance'=>'badge-gold','pastoral'=>'badge-gold'];
?>
<section class="page-head card-3d"><div><h2>Documents &amp; Resources</h2><p>Central secure document library - categorized, permissioned, audited</p></div></section>

<div class="panel card-3d filter-panel"><form method="get" action="<?= e(url('/documents')) ?>" class="panel-tabs" style="display:flex;gap:8px;align-items:center">
    <input name="q" value="<?= e($q) ?>" placeholder="Search documents..." style="padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px;flex:1">
    <select name="category" style="padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px">
        <option value="">All categories</option><?php foreach($categories as $k=>$lbl):?><option value="<?= $k ?>" <?= $cat===$k?'selected':'' ?>><?= e($lbl) ?></option><?php endforeach;?>
    </select>
    <button class="btn btn-ghost btn-sm">Search</button>
</form></div>

<?php if($canManage): ?>
<div class="panel card-3d" style="margin-bottom:20px"><header class="panel-head"><div><h3>Upload Document</h3><p>PDF, images, Office docs, video - validated &amp; classified</p></div></header>
    <form method="post" action="<?= e(url('/documents/upload')) ?>" enctype="multipart/form-data" class="member-form"><?= csrf_field() ?>
        <div class="form-grid">
            <input name="title" placeholder="Document title" required>
            <select name="category"><?php foreach($categories as $k=>$lbl):?><option value="<?= $k ?>"><?= e($lbl) ?></option><?php endforeach;?></select>
            <select name="access_level"><?php foreach(['public','members','staff','restricted','confidential'] as $l):?><option value="<?= $l ?>"><?= ucfirst($l) ?></option><?php endforeach;?></select>
            <select name="owner_id"><option value="">- Owner -</option><?php foreach($staff as $s):?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach;?></select>
            <input type="file" name="file" required>
            <button class="btn btn-primary btn-sm">Upload</button>
        </div>
        <input name="description" placeholder="Description" style="margin-top:6px;width:100%;padding:8px 12px;border:1px solid rgba(145,169,231,.5);border-radius:10px;font-size:13px">
    </form>
</div>
<?php endif; ?>

<div class="panel card-3d"><div class="table-wrap"><table class="matrix-table">
    <thead><tr><th>Document</th><th>Category</th><th>Access</th><th>Version</th><th>Size</th><th>Uploaded</th><th></th></tr></thead>
    <tbody>
    <?php foreach($docs as $d): ?>
        <tr>
            <td><strong><?= e($d['title']) ?></strong><br><em style="font-size:11px;color:var(--text-muted)"><?= e($d['original_name']??'') ?><?= $d['owner']?' - '.$d['owner']:'' ?></em></td>
            <td><span class="badge <?= $catBadge[$d['category']]??'badge-blue' ?>"><?= e(ucwords(str_replace('_',' ',$d['category']))) ?></span></td>
            <td><span class="badge <?= $d['access_level']==='confidential'?'badge-gold':($d['access_level']==='restricted'?'badge-gold':'badge-blue') ?>"><?= e(ucfirst($d['access_level'])) ?></span></td>
            <td>v<?= (int)$d['version'] ?></td>
            <td style="font-size:12px"><?= $d['file_size']?round($d['file_size']/1024,1).' KB':'-' ?></td>
            <td style="font-size:12px"><?= e(date('d M Y',strtotime($d['created_at']))) ?></td>
            <td><a href="<?= e(url('/documents/'.$d['id'].'/download')) ?>" class="btn btn-ghost btn-sm">Download</a>
            <?php if($canManage): ?><form method="post" action="<?= e(url('/documents/'.$d['id'].'/archive')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Archive</button></form><?php endif; ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if(empty($docs)): ?><tr><td colspan="7" class="empty-state">No documents found.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
