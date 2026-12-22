<?php
/**
 * M-DevEng: Engineering health. Same $d as the web DevEngineering (views/sl/data/dev_engineering.php sl_engData):
 * evidence ledger stats, DORA figures, tests, healing. Tabs are the web page's ?tab= views. Recording evidence
 * posts to ajax/sl/dev_evidence_ajax.php (partials/dev_evidence_form.php).
 */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Menu';
$s = $d['stats'];
$tab = $d['tab'];
$number = fn($v) => $v === null ? '—' : number_format((float) $v);
$mean = fn(array $values) => $values ? sl_devMs(array_sum($values) / count($values) * 1000) : '—';
$findings = array_sum($s['severity']);
$healSeries = array_values(sl_engHealingSeries($d['records']));
$tiles = [
    ['check', 'Bugs healed', $number($s['bugs']), 'Verified remediation', $s['bugs'] ? 'up' : '', sl_phDevSpark($healSeries)],
    ['git', 'Lines refactored', $number($s['lines']), 'Verified refactors', '', []],
    ['ai', 'Bot PRs', $number($d['botPrs'] ?? null), 'GitHub cache · 30 d', '', []],
    ['alert', 'Open findings', $number($findings), 'Recorded findings', $findings ? 'warn' : '', []],
];
$sevCls = ['critical' => 'nd-c', 'high' => 'nd-h', 'medium' => 'nd-m', 'low' => 'nd-l'];
$recordRows = function (array $records, string $icon, string $empty) {
    if (!$records) { echo sl_mxEmpty($icon, $empty); return; }
    foreach ($records as $r) {
        $pill = $r->status === 'verified' ? 'delivered' : ($r->status === 'failed' ? 'overdue' : 'pending');
        echo '<a class="mx-row" href="' . h($r->evidence_url) . '" target="_blank" rel="noopener noreferrer"><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($r->title) . '</b><small>' . h($r->owner . ' · ' . $r->observed_at . ($r->review_on ? ' · review ' . $r->review_on : '')) . '</small></span><span class="mx-rr"><span class="sl-pill ' . $pill . '">' . h(ucfirst(str_replace('_', ' ', $r->status))) . '</span></span></a>';
    }
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<?= sl_phoneTop('Engineering health', '', ['back' => sl_route('DevOverview')], sl_phDevMore()) ?>
<main class="mx-body ndp">
<?php if ($tab === 'dashboard'): ?>
<section class="mx-k c2">
<?php foreach ($tiles as [$icon, $t, $v, $note, $cls, $sp]): ?>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-<?= h($icon) ?>" aria-hidden="true"></i></span><small><?= h($t) ?></small></div><b><?= h($v) ?></b><em class="<?= h($cls) ?>"><?= h($note) ?></em><?= sl_phDevSparkHtml($sp) ?></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<div class="nd-tabs" role="tablist" aria-label="Engineering views">
<?php foreach ($d['tabs'] as $key => $label): ?><a role="tab" class="<?= $tab === $key ? 'on' : '' ?>" aria-selected="<?= $tab === $key ? 'true' : 'false' ?>" href="<?= h(sl_url(['tab' => $key === 'dashboard' ? null : $key])) ?>"><?= h($label) ?></a><?php endforeach; ?>
</div>
<?php if (in_array($tab, ['dashboard', 'risk'], true)): ?>
<section class="mx-card nd-pad"><div class="nd-ch"><b>Code stability overview</b><small>Recorded findings</small></div>
<?php if ($findings): ?>
<div class="nd-rb" role="img" aria-label="<?= (int) $findings ?> unresolved findings by severity"><?php foreach ($s['severity'] as $sev => $n): if (!$n) continue; ?><span class="<?= $sevCls[$sev] ?>" style="width:<?= round(100 * $n / $findings, 1) ?>%"></span><?php endforeach; ?></div>
<?php endif; ?>
<?php foreach ($s['severity'] as $sev => $n): ?><div class="nd-sv"><i class="<?= $sevCls[$sev] ?>"></i><span><?= h(ucfirst($sev)) ?></span><b class="mono"><?= (int) $n ?></b><small><?= $findings ? round(100 * $n / $findings) . '%' : '—' ?></small></div><?php endforeach; ?>
<p class="nd-cs">No code health score is inferred from an empty ledger: it needs a defined scanner and coverage baseline.</p></section>
<?php if ($tab === 'risk'): ?>
<?= sl_mxSec('Risk register') ?>
<section class="mx-card mx-list"><?php $recordRows(array_values(array_filter($d['records'], fn($r) => $r->kind === 'finding')), 'alert', 'No finding recorded'); ?></section>
<?php endif; ?>
<?php endif; ?>
<?php if (in_array($tab, ['dashboard', 'dora'], true)): ?>
<section class="mx-card nd-pad"><div class="nd-ch"><b>DORA delivery performance</b><small>30 days</small></div>
<div class="nd-dora">
<div><small>Deployment frequency</small><b><?= $s['deploys'] ? h(number_format($s['deploys'] / 30, 2) . ' / day') : '—' ?></b><em><?= (int) $s['deploys'] ?> completed production deployments</em></div>
<div><small>Change failure rate</small><b><?= $s['deploys'] ? h(number_format(100 * $s['failed'] / $s['deploys'], 1) . '%') : '—' ?></b><em><?= (int) $s['failed'] ?> failed of <?= (int) $s['deploys'] ?> production changes</em></div>
<div><small>Lead time for changes</small><b><?= h($mean($s['lead'])) ?></b><em><?= count($s['lead']) ?> measured commit-to-production</em></div>
<div><small>Failed deployment recovery</small><b><?= h($mean($s['recovery'])) ?></b><em><?= count($s['recovery']) ?> measured recovery intervals</em></div>
</div>
<p class="nd-cs">From sourced production deployment evidence. CI builds and pull requests are not deployments; missing measurements are left out, not counted as zero.</p></section>
<?php endif; ?>
<?php if (in_array($tab, ['dashboard', 'tests'], true)): ?>
<?= sl_mxSec('Test reliability', 'Most failures first', $tab === 'tests' ? '' : sl_url(['tab' => 'tests'])) ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($s['tests'], 0, $tab === 'tests' ? 30 : 3) as $test): $r = $test['record']; $m = $test['m']; $fails = (int) ($m['failures'] ?? 0); ?>
<a class="mx-row" href="<?= h($r->evidence_url) ?>" target="_blank" rel="noopener noreferrer"><span class="mx-li"><i class="ic i-<?= $fails ? 'bug' : 'check' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r->title) ?></b><small>Passes <?= h($number($m['passes'] ?? null)) ?> · failures <?= h($number($m['failures'] ?? null)) ?><?= isset($m['duration_s']) ? ' · ' . h($m['duration_s']) . ' s' : '' ?></small></span><span class="mx-rr"><span class="sl-pill <?= $fails ? 'pending' : 'delivered' ?>"><?= $fails ? 'Mixed' : 'Stable' ?></span></span></a>
<?php endforeach; ?>
<?php if (!$s['tests']): ?><?= sl_mxEmpty('check', 'No test evidence yet', 'Record a CI run URL and its measured results below.') ?><?php endif; ?>
</section>
<?php endif; ?>
<?php if (in_array($tab, ['dashboard', 'healing'], true)): ?>
<?= sl_mxSec('Recent healing') ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($s['healing'], 0, $tab === 'healing' ? 20 : 2) as $r): $m = json_decode($r->measurements, true) ?: []; ?>
<a class="mx-row" href="<?= h($r->evidence_url) ?>" target="_blank" rel="noopener noreferrer"><span class="mx-li"><i class="ic i-check" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r->title) ?></b><small><?= ($m['category'] ?? 'manual') === 'auto' ? 'Automated fix' : 'Manual fix' ?> · <?= h($r->owner) ?></small></span><span class="mx-rr"><small><?= h(sl_ago($r->observed_at)) ?></small></span></a>
<?php endforeach; ?>
<?php if (!$s['healing']): ?><?= sl_mxEmpty('check', 'No verified healing events yet') ?><?php endif; ?>
</section>
<?php if ($tab === 'healing'): ?>
<section class="mx-card mx-kv"><div><span>Automated fixes</span><b><?= h($number($s['auto'])) ?></b></div><div><span>Manual fixes</span><b><?= h($number($s['manual'])) ?></b></div></section>
<?php endif; ?>
<?php endif; ?>
<?php if ($tab === 'memory'): ?>
<?= sl_mxSec('Memory cortex & living docs') ?>
<section class="mx-card mx-list"><?php $recordRows(array_values(array_filter($d['records'], fn($r) => $r->kind === 'document')), 'file', 'No document recorded'); ?></section>
<?php endif; ?>
<?php if ($tab === 'automation'): ?>
<?= sl_mxSec('Automation sequences') ?>
<section class="mx-card mx-list"><?php $recordRows(array_values(array_filter($d['records'], fn($r) => $r->kind === 'automation')), 'bolt', 'No automation evidence recorded'); ?></section>
<?= sl_mxSec('Smart PR engine · review queue', 'GitHub workflows', sl_route('DevIntegrations')) ?>
<section class="mx-card mx-list">
<?php foreach ($d['pulls'] as $pr): ?><a class="mx-row" href="<?= h($pr->url) ?>" target="_blank" rel="noopener noreferrer"><span class="mx-li"><i class="ic i-git" aria-hidden="true"></i></span><span class="mx-rm"><b>#<?= (int) $pr->number ?> <?= h($pr->title) ?></b><small><?= h($pr->author . ' · synced ' . $pr->synced_at) ?></small></span><span class="mx-rr"><span class="sl-pill plain"><?= h($pr->state) ?></span></span></a><?php endforeach; ?>
<?php if (!$d['pulls']): ?><?= sl_mxEmpty('git', 'No synced pull requests', 'None available for your section permissions.') ?><?php endif; ?>
</section>
<?php endif; ?>
<?php if ($tab === 'tools'): ?>
<?= sl_mxSec('Connected tools') ?>
<section class="mx-card mx-list">
<?php foreach ([['Repositories & connected tools', 'GitHub, workflow runs, releases and service integrations', sl_route('DevIntegrations'), 'git'], ['System overview', 'Measured service health and architecture', sl_route('DevOverview'), 'terminal'], ['Billing & seats', 'Message costs and developer access', 'message_costs.php', 'card'], ['API keys', 'API access through the existing credential controls', 'api_access.php', 'key'], ['Settings & access', 'Developer sections and console access', 'dev_access.php', 'lock'], ['ISO 27001 evidence', 'All 93 Annex A controls and their evidence', sl_route('DevSecurity'), 'shield']] as [$t, $sub, $href, $ic]): ?>
<a class="mx-row" href="<?= h($href) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t) ?></b><small><?= h($sub) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
<p class="mx-note">Recorded results, not autonomous fixes or scanner output. Evidence registration does not change your repositories.</p>
<div class="mx-btns"><a class="mx-btn" href="#record-evidence" onclick="document.getElementById('record-evidence').open=true"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Record evidence</a><a class="mx-btn sec" href="<?= h(sl_route('DevSecurity')) ?>">ISO 27001 evidence</a></div>
<?php include CDP_ROOT . '/views/sl/phone/partials/dev_evidence_form.php'; ?>
<?php if (!empty($d['history'])): ?>
<details class="mx-card"><summary class="mx-row" style="list-style:none;cursor:pointer"><span class="mx-li"><i class="ic i-clock" aria-hidden="true"></i></span><span class="mx-rm"><b>Revision history</b><small>Most recent <?= count($d['history']) ?> entries</small></span><i class="ic ic-sm mx-ch i-down" aria-hidden="true"></i></summary>
<div class="mx-list"><?php foreach (array_slice($d['history'], 0, 30) as $rev): ?><a class="mx-row" href="<?= h($rev->evidence_url) ?>" target="_blank" rel="noopener noreferrer"><span class="mx-rm"><b class="mono" style="font-size:12.5px">#<?= (int) $rev->id ?> · <?= h($rev->kind . ' / ' . $rev->record_key) ?></b><small><?= h($rev->status . ' · ' . $rev->owner . ' · ' . $rev->recorded_at) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?></div></details>
<?php endif; ?>
</main>
