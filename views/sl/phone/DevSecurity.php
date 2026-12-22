<?php
/**
 * M-DevSec: ISO 27001 control centre. Same $d as the web DevSecurity (sl_engSecurityData): control counts,
 * runtime signals, backup evidence and the 93 Annex A controls. Assessments post to ajax/sl/dev_evidence_ajax.php
 * (partials/dev_evidence_form.php, kind=control). The filter box runs in the browser (mx.js menu filter).
 */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Menu';
$c = $d['counts'];
$gaps = $c['open'] + $c['in_progress'] + $c['failed'];
$tiles = [
    ['shield', 'Evidence verified', (string) (int) $c['verified'], 'Within review date', $c['verified'] ? 'up' : ''],
    ['clock', 'To assess', (string) (int) $c['not_assessed'], 'Nothing recorded', ''],
    ['alert', 'Open gaps', (string) $gaps, 'Needs treatment', $gaps ? 'warn' : ''],
    ['calendar', 'Review overdue', (string) (int) $c['expired'], 'Reassess evidence', $c['expired'] ? 'warn' : ''],
];
$today = date('Y-m-d');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<?= sl_phoneTop('ISO 27001 control centre', '', ['back' => sl_route('DevOverview')], sl_phDevMore()) ?>
<main class="mx-body ndp">
<?php $applies = max(1, count($d['controls']) - (int) $c['not_applicable']); ?>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_phDevCan('overview') ? 'iso_readiness.php' : 'security_center.php') ?>"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><b>ISO readiness</b><small><?= (int) $c['verified'] ?> of <?= $applies ?> controls verified (<?= (int) floor(100 * $c['verified'] / $applies) ?>%)</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<section class="mx-k c2">
<?php foreach ($tiles as [$icon, $t, $v, $note, $cls]): ?>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-<?= h($icon) ?>" aria-hidden="true"></i></span><small><?= h($t) ?></small></div><b><?= h($v) ?></b><em class="<?= h($cls) ?>"><?= h($note) ?></em></div>
<?php endforeach; ?>
</section>
<div class="mx-ban info"><i class="ic ic-sm i-shield" aria-hidden="true"></i><span>An evidence and applicability register, not certification. ISO/IEC 27001:2022 · <?= count($d['controls']) ?> Annex A controls.</span></div>
<?= sl_mxSec('Runtime security signals') ?>
<section class="mx-card mx-list">
<div class="mx-row"><span class="mx-li"><i class="ic i-lock" aria-hidden="true"></i></span><span class="mx-rm"><b>HTTPS request observed</b></span><span class="mx-rr"><span class="sl-pill <?= $d['https']['request'] ? 'delivered' : 'pending' ?>"><?= $d['https']['request'] ? 'Yes' : 'No' ?></span></span></div>
<?php foreach ($d['headers'] as $hd): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-shield" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($hd['name']) ?></b><small><?= h($hd['purpose']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $hd['status'] === 'set' ? 'delivered' : ($hd['status'] === 'https' ? 'plain' : 'pending') ?>"><?= h($hd['status'] === 'https' ? 'https only' : $hd['status']) ?></span></span></div>
<?php endforeach; ?>
</section>
<p class="mx-note">Point-in-time observations. Headers injected by a proxy or CDN are not visible to PHP.</p>
<?= sl_mxSec('Continuity evidence') ?>
<section class="mx-card mx-kv">
<div><span>Local backup files observed</span><b><?= (int) $d['backup']['count'] ?></b></div>
<div><span>Latest local backup</span><b><?= $d['backup']['latest_at'] ? h(date('j M Y H:i', (int) $d['backup']['latest_at'])) : 'Not observed' ?></b></div>
</section>
<p class="mx-note">A backup file does not prove it can be restored. Link restore tests to A.8.13 and continuity to A.5.30.</p>
<div class="mx-sec"><h2>Statement of applicability</h2><span><?= (int) $c['not_applicable'] ?> excluded</span></div>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Filter control, owner or status" placeholder="Filter control, owner or status" data-mx-menu-q></label></div>
<section class="mx-card mx-list" data-mx-menu-group>
<?php foreach ($d['controls'] as $id => $title): $r = $d['by'][$id] ?? null; $expired = $r && $r->review_on && $r->review_on < $today;
    $status = $expired ? 'Review overdue' : ($r ? ucfirst(str_replace('_', ' ', $r->status)) : 'Not assessed');
    $pill = $expired ? 'overdue' : ($r && $r->status === 'verified' ? 'delivered' : ($r && $r->status === 'not_applicable' ? 'plain' : 'pending')); ?>
<div class="nd-ctl" data-mx-menu-item><span class="nd-cid mono"><?= h($id) ?></span><span class="mx-rm"><b><?= h($title) ?></b><small><?= h($r->owner ?? 'Unassigned') ?> · review <?= h($r->review_on ?? 'Unscheduled') ?></small><?php if ($r): ?><small><a href="<?= h($r->evidence_url) ?>" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:underline">Open evidence</a> · revision #<?= (int) $r->id ?></small><?php endif; ?></span><span class="nd-cr"><span class="sl-pill <?= $pill ?>"><?= h($status) ?></span><?php if ($d['ready']): ?><button type="button" class="nd-sb" data-control-record="<?= h($id) ?>" data-control-title="<?= h($title) ?>">Assess</button><?php endif; ?></span></div>
<?php endforeach; ?>
</section>
<div class="mx-btns"><a class="mx-btn" href="#record-evidence" onclick="document.getElementById('record-evidence').open=true"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Record assessment</a><a class="mx-btn sec" href="<?= h(sl_route('DevInfrastructure')) ?>">Inspect infrastructure</a></div>
<?php include CDP_ROOT . '/views/sl/phone/partials/dev_evidence_form.php'; ?>
<?php if (!empty($d['history'])): ?>
<details class="mx-card"><summary class="mx-row" style="list-style:none;cursor:pointer"><span class="mx-li"><i class="ic i-clock" aria-hidden="true"></i></span><span class="mx-rm"><b>Revision history</b><small>Most recent <?= count($d['history']) ?> entries</small></span><i class="ic ic-sm mx-ch i-down" aria-hidden="true"></i></summary>
<div class="mx-list"><?php foreach (array_slice($d['history'], 0, 30) as $rev): ?><a class="mx-row" href="<?= h($rev->evidence_url) ?>" target="_blank" rel="noopener noreferrer"><span class="mx-rm"><b class="mono" style="font-size:12.5px">#<?= (int) $rev->id ?> · <?= h($rev->record_key) ?></b><small><?= h($rev->status . ' · ' . $rev->owner . ' · ' . $rev->recorded_at) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?></div></details>
<?php endif; ?>
</main>
