<?php /** @var array $rules @var array $runs @var array $stats */
$areaBadge=['members'=>'badge-blue','visitors'=>'badge-blue','gen12'=>'badge-blue','academy'=>'badge-gold','leadership'=>'badge-blue','events'=>'badge-blue'];
?>
<section class="page-head card-3d">
    <div><h2>Automation &amp; Workflows</h2><p>Rules engine - deduplicated, consent-aware, fully logged</p></div>
    <div class="head-actions"><form method="post" action="<?= e(url('/automation/run')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn btn-gold">Run now</button></form></div>
</section>

<section class="kpi-strip">
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['enabled'] ?></span><span class="strip-label">Active rules</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['disabled'] ?></span><span class="strip-label">Disabled</span></div>
    <div class="strip-card card-3d"><span class="strip-value"><?= $stats['runs_today'] ?></span><span class="strip-label">Runs today</span></div>
    <div class="strip-card card-3d <?= $stats['failed']?'strip-finance':'' ?>"><span class="strip-value"><?= $stats['failed'] ?></span><span class="strip-label">Failures</span></div>
</section>

<div class="panel-grid">
    <div class="panel card-3d"><header class="panel-head"><div><h3>Workflow Rules</h3><p><?= count($rules) ?> configured</p></div></header>
        <div class="table-wrap"><table class="matrix-table">
            <thead><tr><th>Rule</th><th>Area</th><th>Trigger</th><th>Action</th><th>Channel</th><th>Last run</th><th></th></tr></thead>
            <tbody>
            <?php foreach($rules as $r): ?>
                <tr>
                    <td><strong><?= e($r['name']) ?></strong></td>
                    <td><span class="badge <?= $areaBadge[$r['area']]??'badge-blue' ?>"><?= e(ucfirst($r['area'])) ?></span></td>
                    <td style="font-size:12px"><?= e(str_replace('_',' ',$r['trigger_type'])) ?></td>
                    <td style="font-size:12px"><?= e($r['action']) ?></td>
                    <td><?= e(ucfirst($r['channel'])) ?></td>
                    <td style="font-size:12px"><?= $r['last_run_at']?e(date('d M H:i',strtotime($r['last_run_at']))):'-' ?></td>
                    <td><form method="post" action="<?= e(url('/automation/'.$r['id'].'/toggle')) ?>" class="inline-form"><?= csrf_field() ?><button class="btn <?= $r['enabled']?'btn-ghost':'btn-gold' ?> btn-sm"><?= $r['enabled']?'Disable':'Enable' ?></button></form></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </div>

    <div class="panel card-3d"><header class="panel-head"><div><h3>Automation Log</h3><p>Dedupe + failure tracking</p></div></header>
        <ul class="timeline-list" style="max-height:420px;overflow-y:auto">
            <?php foreach($runs as $run): ?>
                <li><span class="tl-date"><?= e(date('d M H:i',strtotime($run['created_at']))) ?></span>
                    <span class="tl-body"><strong><?= e($run['rule_name']) ?></strong>
                    <em><?= e($run['action']) ?> - <?= e(ucfirst($run['status'])) ?><?= $run['detail']?' - '.e(substr($run['detail'],0,40)):'' ?></em></span></li>
            <?php endforeach; ?>
            <?php if(empty($runs)): ?><li class="empty-state">No automation runs yet - click "Run now".</li><?php endif; ?>
        </ul>
    </div>
</div>
