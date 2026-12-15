<?php
$dvxActive='engineering'; include CDP_ROOT.'/views/sl/pages/partials/dev_subnav.php';
$s=$d['stats']; $tab=$d['tab'];
$number=fn($v)=>$v===null?'—':number_format($v);
$mean=fn($values)=>$values ? sl_devMs(array_sum($values)/count($values)*1000) : '—';
$recordTable=function(array $records) {
    if (!$records) { echo '<div class="dvx-empty">No evidence recorded. Add a sourced record below to start tracking this area.</div>'; return; }
    echo '<div class="dvx-tw"><table class="dvx-table"><thead><tr><th>Record / source</th><th>Type</th><th>Status</th><th>Owner</th><th>Observed</th><th>Review</th></tr></thead><tbody>';
    foreach ($records as $r) {
        echo '<tr><td><a class="dvx-link" href="'.h($r->evidence_url).'" target="_blank" rel="noopener noreferrer">'.h($r->title).'</a><small class="dvx-ell mono dvx-mut">'.h($r->record_key).'</small><details><summary>Evidence notes</summary><p class="dvx-p">'.nl2br(h($r->notes)).'</p><small>Revision #'.(int)$r->id.' · '.h($r->recorded_at).' · actor #'.(int)$r->actor_id.'</small></details></td><td>'.h($r->kind).'</td><td><span class="dvx-pill '.($r->status==='verified'?'ok':($r->status==='failed'?'bad':'warn')).'">'.h(str_replace('_',' ',$r->status)).'</span></td><td>'.h($r->owner).'</td><td class="mono">'.h($r->observed_at).'</td><td>'.h($r->review_on??'Unscheduled').'</td></tr>';
    }
    echo '</tbody></table></div>';
};
?>
<div class="dvx-page">
<header class="dvx-head"><div><p class="dvx-cs">DEVELOPER WORKSPACE / ENGINEERING INTELLIGENCE</p><h1 class="dvx-title">Engineering health</h1><p class="dvx-lede">Code health, delivery performance and the evidence behind every improvement.</p></div><a class="dvx-btn" href="#record-evidence">+ Record evidence</a></header>
<nav class="dvx-work-tabs" aria-label="Engineering views"><?php foreach($d['tabs'] as $key=>$label): ?><a href="dev_engineering.php?tab=<?= h($key) ?>" class="<?= $tab===$key?'on':'' ?>" <?= $tab===$key?'aria-current="page"':'' ?>><?= h($label) ?></a><?php endforeach; ?></nav>
<p class="dvx-cs">Evidence metrics use the latest revision of each record. Activity metrics cover the last 30 days; risk includes all unresolved findings. These are recorded results, not autonomous fixes or scanner output.</p>
<?php if ($tab==='dashboard'): ?>
<section class="dvx-kpis" data-workspace-region="eng-kpis" aria-label="Engineering outcomes">
<?php foreach ([['Bugs healed',$number($s['bugs']),'Verified remediation evidence','#34D399'],['Lines refactored',$number($s['lines']),'Verified refactor evidence','#60A5FA'],['Bot-authored PRs',$number($d['botPrs']??null),'Cached GitHub PRs · 30 days','#A78BFA'],['Open findings',$number(array_sum($s['severity'])),'Recorded findings; coverage depends on sources','#FBBF24']] as [$label,$value,$note,$color]): ?>
<div class="dvx-kpi" style="--k:<?= h($color) ?>"><span class="dvx-kpi-t"><?= h($label) ?></span><span class="dvx-kpi-v"><b><?= h($value) ?></b></span><span class="dvx-kpi-s"><?= h($note) ?></span></div>
<?php endforeach; ?></section>
<?php endif; ?>
<?php if (in_array($tab,['dashboard','risk'],true)): ?>
<div class="dvx-grid dvx-g2">
<section class="dvx-card" data-workspace-region="eng-stability"><div class="dvx-ch"><h2 class="dvx-ct">Code stability overview</h2><span class="dvx-mut">Recorded findings</span></div>
<?php $total=array_sum($s['severity']); $colors=['critical'=>'#F87171','high'=>'#FB923C','medium'=>'#FBBF24','low'=>'#60A5FA']; ?>
<div class="dvx-risk-bar" role="img" aria-label="<?= (int)$total ?> unresolved findings by severity"><?php foreach($s['severity'] as $severity=>$count): if (!$count) continue; ?><span style="width:<?= 100*$count/max(1,$total) ?>%;background:<?= $colors[$severity] ?>"></span><?php endforeach; ?></div>
<?php foreach($s['severity'] as $severity=>$count): ?><div class="dvx-row"><span style="color:<?= $colors[$severity] ?>">●</span><span class="grow"><?= h(ucfirst($severity)) ?></span><b class="mono"><?= (int)$count ?></b><span class="dvx-mut"><?= $total?round(100*$count/$total).'%':'—' ?></span></div><?php endforeach; ?>
<p class="dvx-cs">A code health score requires a defined scanner and coverage baseline. No score is inferred from an empty ledger.</p></section>
<section class="dvx-card" data-workspace-region="eng-refactor"><div class="dvx-ch"><h2 class="dvx-ct">Refactor impact</h2><span class="dvx-mut">30 days</span></div>
<?php if ($s['lines']): $offset=0; ?>
<svg class="dvx-impact-ring" viewBox="0 0 120 120" role="img" aria-label="Verified refactoring distribution by lines changed"><circle cx="60" cy="60" r="44" fill="none" stroke="var(--line)" stroke-width="16"/>
<?php foreach(['legacy'=>'#A78BFA','modularized'=>'#F87171','upgraded'=>'#FB923C'] as $key=>$color): $share=100*($s['refactor'][$key]??0)/$s['lines']; ?><circle cx="60" cy="60" r="44" pathLength="100" fill="none" stroke="<?= h($color) ?>" stroke-width="16" stroke-dasharray="<?= $share ?> <?= 100-$share ?>" stroke-dashoffset="<?= -$offset ?>" transform="rotate(-90 60 60)"/><?php $offset+=$share; endforeach; ?>
<text x="60" y="59" text-anchor="middle" fill="currentColor" font-size="15"><?= h($number($s['lines'])) ?></text><text x="60" y="75" text-anchor="middle" fill="currentColor" font-size="9">LINES</text></svg>
<?php endif; ?>
<?php if (!$s['refactor']): ?><div class="dvx-empty">No verified refactoring evidence yet.</div><?php endif; ?>
<?php foreach(['legacy'=>'Legacy code removed','modularized'=>'Components modularized','upgraded'=>'Stack upgraded'] as $key=>$label): $count=$s['refactor'][$key]??null; ?><div class="dvx-row"><span class="grow"><?= h($label) ?></span><b class="mono"><?= h($number($count)) ?></b><small>lines</small></div><?php endforeach; ?>
</section></div>
<?php if ($tab==='risk'): ?><section class="dvx-card" data-workspace-region="eng-risks"><h2 class="dvx-ct">Risk register</h2><?php $recordTable(array_values(array_filter($d['records'],fn($r)=>$r->kind==='finding'))); ?></section><?php endif; ?>
<?php endif; ?>
<?php if (in_array($tab,['dashboard','tests'],true)): ?>
<section class="dvx-card" data-workspace-region="eng-tests"><div class="dvx-ch"><h2 class="dvx-ct">Test reliability</h2><span class="dvx-mut">Most failures first · 30 days</span></div><p class="dvx-cs">Mixed pass/fail results identify candidates for investigation; confirming flakiness requires repeated runs of the same code.</p>
<div class="dvx-tw"><table class="dvx-table"><thead><tr><th>Test / source</th><th>Passes</th><th>Failures</th><th>Average time</th><th>Observed</th></tr></thead><tbody>
<?php foreach(array_slice($s['tests'],0,30) as $test): $r=$test['record']; $m=$test['m']; ?><tr><td><a class="dvx-link" href="<?= h($r->evidence_url) ?>" target="_blank" rel="noopener noreferrer"><?= h($r->title) ?></a></td><td class="dvx-ok mono"><?= $number($m['passes']??null) ?></td><td class="dvx-bad mono"><?= $number($m['failures']??null) ?></td><td class="mono"><?= isset($m['duration_s'])?h($m['duration_s'].' s'):'—' ?></td><td><?= h($r->observed_at) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php if (!$s['tests']): ?><div class="dvx-empty">Connect test evidence by recording a CI run URL and its measured results below.</div><?php endif; ?></section>
<?php endif; ?>
<?php if (in_array($tab,['dashboard','healing'],true)): ?>
<div class="dvx-grid dvx-g2"><section class="dvx-card" data-workspace-region="eng-fixes"><h2 class="dvx-ct">Bug fix activity</h2>
<?php foreach(['auto'=>'Automated fixes','manual'=>'Manual fixes'] as $key=>$label): ?><div class="dvx-row"><span class="grow"><?= h($label) ?></span><b class="mono"><?= $number($s[$key]) ?></b></div><?php endforeach; ?>
<?php if ($s['bugs']!==null): $series=sl_engHealingSeries($d['records']); $max=max(1,...array_values($series)); $points=[]; foreach(array_values($series) as $i=>$value) $points[]=round(8+$i*484/29,2).','.round(92-$value/$max*76,2); ?>
<svg class="dvx-healing-chart" viewBox="0 0 500 110" role="img" aria-label="Daily verified fixes over the past 30 days"><path d="M8 92H492" stroke="var(--line)"/><polyline points="<?= h(implode(' ',$points)) ?>" fill="none" stroke="#A78BFA" stroke-width="2.5"/><text x="8" y="107" fill="currentColor" font-size="10">30 days ago</text><text x="492" y="107" fill="currentColor" font-size="10" text-anchor="end">Today</text></svg>
<?php endif; ?>
<p class="dvx-cs">Verified results only. Evidence registration does not execute changes in your repositories.</p></section>
<section class="dvx-card" data-workspace-region="eng-healing"><h2 class="dvx-ct">Recent healing</h2><?php foreach(array_slice($s['healing'],0,6) as $r): ?><a class="dvx-row" href="<?= h($r->evidence_url) ?>" target="_blank" rel="noopener noreferrer"><span class="dvx-dot ok"></span><span class="grow"><?= h($r->title) ?></span><small><?= h($r->owner) ?></small></a><?php endforeach; ?><?php if (!$s['healing']): ?><div class="dvx-empty">No verified healing events yet.</div><?php endif; ?></section></div>
<?php endif; ?>
<?php if (in_array($tab,['dashboard','dora'],true)): ?>
<section class="dvx-card" data-workspace-region="eng-dora"><div class="dvx-ch"><h2 class="dvx-ct">DORA delivery performance</h2><span class="dvx-mut">Production · 30 days</span></div>
<div class="dvx-evidence-grid"><?php foreach([
 ['Deployment frequency',$s['deploys']?number_format($s['deploys']/30,2).' / day':'—','Completed production deployment records'],
 ['Change failure rate',$s['deploys']?number_format(100*$s['failed']/$s['deploys'],1).'%':'—','Failed changes / completed production changes'],
 ['Lead time for changes',$mean($s['lead']),count($s['lead']).' measured commit-to-production intervals'],
 ['Failed deployment recovery',$mean($s['recovery']),count($s['recovery']).' measured recovery intervals']
] as [$label,$value,$note]): ?><div><p class="dvx-cs"><?= h($label) ?></p><div class="dvx-kpi-v"><b><?= h($value) ?></b></div><p class="dvx-cs"><?= h($note) ?></p></div><?php endforeach; ?></div>
<p class="dvx-cs">Calculated from sourced production deployment evidence below. CI builds and pull request counts are not treated as deployments. Missing lead or recovery measurements are excluded, not counted as zero.</p></section>
<?php endif; ?>
<?php if ($tab==='memory'): ?><section class="dvx-card" data-workspace-region="eng-memory"><h2 class="dvx-ct">Memory cortex &amp; living docs</h2><p class="dvx-cs">Architecture decisions, runbooks, incident lessons and repository knowledge with accountable owners and review dates.</p><?php $recordTable(array_values(array_filter($d['records'],fn($r)=>$r->kind==='document'))); ?></section><?php endif; ?>
<?php if ($tab==='automation'): ?>
<section class="dvx-card" data-workspace-region="eng-automation"><h2 class="dvx-ct">Evolution engine &amp; automation sequences</h2><p class="dvx-cs">Track workflow definitions, execution evidence and rollout reviews. Execution stays with your connected CI provider.</p><?php $recordTable(array_values(array_filter($d['records'],fn($r)=>$r->kind==='automation'))); ?></section>
<section class="dvx-card" data-workspace-region="eng-pulls"><div class="dvx-ch"><h2 class="dvx-ct">Smart PR engine · review queue</h2><a class="dvx-link" href="dev_integrations.php">GitHub workflows</a></div><p class="dvx-cs">Pull requests from the connected GitHub cache, including author and sync time. Automated authorship is not inferred.</p>
<?php foreach($d['pulls'] as $pr): ?><a class="dvx-row" href="<?= h($pr->url) ?>" target="_blank" rel="noopener noreferrer"><span class="mono">#<?= (int)$pr->number ?></span><span class="grow"><?= h($pr->title) ?></span><span><?= h($pr->state) ?></span><small><?= h($pr->author.' · synced '.$pr->synced_at) ?></small></a><?php endforeach; ?><?php if (!$d['pulls']): ?><div class="dvx-empty">No synced pull requests available for your section permissions.</div><?php endif; ?></section>
<?php endif; ?>
<?php if ($tab==='tools'): ?><div class="dvx-evidence-grid">
<?php foreach([
 ['Repositories & connected tools','Manage GitHub, workflow runs, releases and service integrations.','dev_integrations.php'],
 ['System overview','Inspect measured service health and architecture.','dev_overview.php'],
 ['Billing & seats','Review message costs and developer access assignments.','message_costs.php'],
 ['API keys','Manage API access through the existing credential controls.','api_access.php'],
 ['Settings & access','Assign developer sections and manage console access.','dev_access.php'],
 ['ISO 27001 evidence','Review all 93 Annex A controls and their supporting evidence.','dev_security.php']
] as [$title,$text,$href]): ?><a class="dvx-card dvx-node" href="<?= h($href) ?>"><div><h2 class="dvx-ct"><?= h($title) ?></h2><p class="dvx-cs"><?= h($text) ?></p></div></a><?php endforeach; ?></div><?php endif; ?>
<?php include CDP_ROOT.'/views/sl/pages/partials/dev_evidence_form.php'; include CDP_ROOT.'/views/sl/pages/partials/dev_evidence_history.php'; ?>
<details class="dvx-card"><summary class="dvx-ct">Evidence register · latest revisions</summary><?php $recordTable($d['records']); ?></details>
</div><?= sl_dvxSubnavEnd() ?>
