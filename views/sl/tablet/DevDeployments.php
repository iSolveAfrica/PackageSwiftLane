<?php
/** T-DevDeploy: what was put live, beside the chosen one. $d = sl_dplDeploymentsData(). Recording and GitHub sync: ajax/sl/dev_github_ajax.php. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$db = $d['tab'] === 'database';
$slPhone['tab'] = $db ? 'Database' : 'Releases';
$al = $d['allowed'];
$gh = $d['gh'];
$head = $d['head'] ?? null;
if ($db):
    $lb = $d['lastBackup'] ?? null;
    $at = $lb ? (is_numeric($lb['at'] ?? null) ? date('Y-m-d H:i:s', (int) $lb['at']) : (string) ($lb['at'] ?? '')) : '';
?>
<?= sl_tabletTop('Import and backups', (string) $d['dbName'], sl_phoneMore([]) . '<a class="tbtn pri" href="' . h(sl_url(['view' => 'web'])) . '"><i class="ic i-upload" aria-hidden="true"></i>Import a copy</a>', sl_route('DevDatabase')) ?>
<main class="tc">
<?= sl_tabletTiles([['database', 'Tables', sl_num((int) $d['dbTables']), 'note' => sl_dbBytes((int) $d['dbBytes'])], ['upload', 'Import', $d['importEnabled'] && !$d['demo'] ? 'On' : 'Off', 'note' => $d['importEnabled'] ? '' : 'Switched off in the config'], ['archive', 'Backups kept', sl_num(count($d['backups'])), 'note' => sl_dbBytes((int) $d['backupsBytes'])], ['clock', 'Last backup', $at !== '' ? sl_ago($at) : 'None', 'note' => $at !== '' ? sl_date($at, 'j M H:i') : 'None yet']], true) ?>
<section class="g"><article class="pn clip s6"><div class="ph in"><h2>Backups</h2></div><div class="dv-l"><?php foreach (array_slice($d['backups'], 0, 20) as $b) echo sl_tdvRow('archive', (string) $b['name'], sl_dbBytes((int) $b['bytes'])); ?><?php if (!$d['backups']): ?><div class="none"><i class="ic i-archive" aria-hidden="true"></i><b>No backup yet</b></div><?php endif; ?></div></article>
<article class="pn clip s6"><div class="ph in"><h2>Runs</h2></div><div class="dv-l"><?php foreach ($d['jobs'] as $j) echo sl_tdvRow('layers', ucfirst((string) $j->kind), trim(($j->who ?? '') . ' · ' . sl_date($j->started_at, 'j M Y H:i'), ' ·'), '<span class="sl-pill ' . ($j->status === 'done' ? 'delivered' : ($j->status === 'running' ? 'transit' : 'overdue')) . '">' . h(ucfirst((string) $j->status)) . '</span>'); ?><?php if (!$d['jobs']): ?><div class="none"><i class="ic i-layers" aria-hidden="true"></i><b>Nothing has run yet</b></div><?php endif; ?></div></article></section></main>
<?php return; endif;
$all = $d['dep']['all'];
$words = ['live' => ['Live', 'delivered'], 'success' => ['Done', 'transit'], 'rolled_back' => ['Taken back', 'overdue']];
$pill = fn(string $s) => $words[$s] ?? array_slice(sl_dplState($s), 0, 2);
$chips = [['All', '', count($all)]];
foreach (['live', 'success', 'failure', 'rolled_back', 'running'] as $k) if ($c = count(array_filter($all, fn($r) => $r['state'] === $k))) $chips[] = [$pill($k)[0], $k, $c];
$rows = $d['table'];
$r = $rows[0] ?? null;
foreach ($rows as $x) if ($x['id'] === (string) ($_GET['sel'] ?? '')) $r = $x;
$checks = [];
if ($r && $r['source'] === 'server') {
    foreach (cdp_devDeployments()['pipeline'] ?? [] as $p) if ($p['name'] !== 'Health check') $checks[] = [$p['name'], $p['detail'], ['passed' => ['green', 'check', 'Passed'], 'failed' => ['red', 'x', 'Failed'], 'warning' => ['', 'alert', 'Look']][$p['state']] ?? ['', 'clock', 'No record']];
} elseif ($r && $r['run_id'] && ($run = cdp_devOne('SELECT * FROM cdb_dev_gh_runs WHERE id = :i', [':i' => $r['run_id']]))) {
    foreach (sl_ghPipeline($run) as $p) if ($p['state'] !== 'absent') $checks[] = [$p['label'], $p['detail'], ['success' => ['green', 'check', 'Passed'], 'failure' => ['red', 'x', 'Failed'], 'running' => ['blue', 'refresh', 'Running']][$p['state']] ?? ['', 'clock', sl_dplState($p['state'])[0]]];
}
$changes = [];
if ($r && $r['source'] === 'server' && !empty($al['changelog'])) {
    foreach (sl_ghChangelog(['group' => 'day', 'limit' => 40])['groups'] as $g) foreach ($g['sections'] as $items) foreach ($items as $c) $changes[] = $c;
    usort($changes, fn($a, $b) => strcmp((string) $b['at'], (string) $a['at']));
    $changes = array_slice($changes, 0, 8);
}
$ver = $r && preg_match('/ · (v?\d[\w.\-]*)$/', (string) $r['workflow'], $m) ? $m[1] : '';
$kp = $d['kpis'];
ob_start(); ?><form class="dv-sh" data-sl-form data-sl-reload action="ajax/sl/dev_github_ajax.php" method="post"><input type="hidden" name="op" value="deploy_record">
<div class="dv-two"><label class="fld">Where<input name="environment" value="production" required></label><label class="fld">Result<select name="status"><option value="success">It worked</option><option value="failure">It failed</option><option value="rolled_back">Taken back</option></select></label>
<label class="fld">Version<input name="version" value="<?= h((string) $d['version']) ?>"></label><label class="fld">Branch<input name="branch" value="<?= h((string) ($head['branch'] ?? '')) ?>" autocapitalize="off"></label></div>
<label class="fld">Code<input class="mono" name="commit_sha" value="<?= h((string) ($head['hash'] ?? '')) ?>" maxlength="40" autocapitalize="off"></label>
<div class="dv-two"><label class="fld">Put live<input type="datetime-local" name="deployed_at" value="<?= h(date('Y-m-d\TH:i')) ?>"></label><label class="fld">Took, in minutes<input name="duration_min" inputmode="decimal"></label></div>
<label class="fld">What changed<input name="notes" maxlength="500"></label><button type="submit" class="tbtn pri wide">Record it</button></form><?php
sl_phoneSheet('deploy', 'Record a release', ob_get_clean());
$more = [['icon' => 'git', 'label' => 'GitHub and connected services', 'href' => sl_route('DevIntegrations')]];
if (!empty($al['database'])) $more[] = ['icon' => 'archive', 'label' => 'Database import and backups', 'href' => sl_url(['tab' => 'database', 'run' => null, 'sel' => null])];
?>
<?= sl_tabletTop('Releases', $kp[1]['v'] . ' in 30 days' . ($d['version'] ? ' · version ' . $d['version'] : ''), sl_phoneMore($more) . (!empty($gh['ready']) && !empty($al['github']) ? '<button type="button" class="tbtn" data-sl-action="ajax/sl/dev_github_ajax.php" data-p-op="gh_sync"><i class="ic i-refresh" aria-hidden="true"></i>Read GitHub</button>' : '') . '<button type="button" class="tbtn pri" data-sheet="deploy" aria-haspopup="dialog"><i class="ic i-rocket" aria-hidden="true"></i>Record a release</button>') ?>
<main class="tc fit">
<?= sl_tdvTabs('releases', 'web') ?>
<?php if (empty($gh['ready'])): ?><div class="note info"><i class="ic i-git" aria-hidden="true"></i><span>GitHub is not connected. You see this server and what was recorded by hand.</span><?php if (sl_phDevCan('integrations')): ?><a class="tbtn push" href="<?= h(sl_route('DevIntegrations')) ?>">Connect</a><?php endif; ?></div><?php endif; ?>
<?= sl_tabletTiles([['check', 'Worked', $kp[0]['v'] . $kp[0]['u'], 'note' => 'Last 30 days'], ['rocket', 'Put live', $kp[1]['v'], 'note' => 'Last 30 days'], ['alert', 'Went wrong', $kp[2]['v'], 'note' => (int) $kp[2]['v'] ? 'Last 30 days' : 'None in 30 days', 'tone' => (int) $kp[2]['v'] ? 'dn' : ''], ['clock', 'Usually takes', $kp[3]['v'], 'note' => $kp[3]['v'] === '—' ? 'No time recorded yet' : 'On average']], true) ?>
<div class="sp2">
<section class="pn tl" aria-label="Releases" data-tb-part="list"><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a release" placeholder="Version, change or person" autocomplete="off" data-dv-find="#dp-rows"></label><nav class="chips" aria-label="Which releases"><?php foreach ($chips as [$l, $k, $c]): ?><a data-tb-swap href="<?= h(sl_url(['status' => $k ?: null, 'sel' => null])) ?>"<?= $d['f']['status'] === $k ? ' class="on" aria-current="true"' : '' ?>><?= h($l) ?> <em><?= $c ?></em></a><?php endforeach; ?></nav></div>
<div class="rows" id="dp-rows" data-tb-scroll="rows"><?php foreach ($rows as $x): $on = $r['id'] === $x['id']; [$w, $c] = $pill($x['state']); ?><a class="lr<?= $on ? ' on' : '' ?>" data-tb-swap href="<?= h(sl_url(['sel' => $x['id']])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><span class="tx"><b><?= h($x['title']) ?></b><small><?= h(trim(($x['sha'] ? substr($x['sha'], 0, 7) : '') . ' · ' . $x['actor'], ' ·')) ?></small></span><span class="rt"><span class="sl-pill <?= $c ?>"><?= h($w) ?></span><?= h($x['at'] ? sl_date($x['at'], 'j M') : '') ?></span></a><?php endforeach; ?>
<div class="none" data-dv-none<?= $rows ? ' hidden' : '' ?>><i class="ic i-rocket" aria-hidden="true"></i><b>No release here</b></div></div></section>
<section class="pn scr dv-d" aria-label="Chosen release" data-tb-part="detail"><?php if (!$r): ?><div class="none"><i class="ic i-rocket" aria-hidden="true"></i><b>No release chosen</b></div><?php else: [$w, $c] = $pill($r['state']); ?>
<button type="button" class="tbtn tb-up" data-tb-list><i class="ic i-left" aria-hidden="true"></i>All releases</button>
<header><div><h2><?= h($r['title']) ?></h2><small><?= h($d['sourceLabels'][$r['source']] ?? $r['source']) ?></small></div><span class="sl-pill <?= $c ?>"><?= h($w) ?></span><?php if ($r['url'] !== ''): ?><a class="tbtn" href="<?= h($r['url']) ?>" target="_blank" rel="noopener noreferrer"><i class="ic i-ext" aria-hidden="true"></i>GitHub</a><?php elseif (sl_phDevCan('logs')): ?><a class="tbtn" href="<?= h(sl_route('DevLogs', ['window' => 1440])) ?>"><i class="ic i-file" aria-hidden="true"></i>Logs</a><?php endif; ?></header>
<div class="kv c3"><?php foreach ([['By', $r['actor'] ?: '—'], [$r['source'] === 'server' ? 'Code changed' : 'Put live', $r['at'] ? sl_date($r['at'], 'j M Y H:i') : '—'], ['Took', $r['duration_s'] !== null ? sl_ghDur((int) $r['duration_s']) : 'Not recorded'], ['Code', $r['sha'] ? substr($r['sha'], 0, 7) : '—'], ['Branch', $r['branch'] ?: '—'], ['Where', $r['env'] ? ucfirst($r['env']) : '—'], ['Version', $ver]] as [$l, $v]): if ($v === '') continue; ?><div><small><?= $l ?></small><b<?= in_array($l, ['Code', 'Branch'], true) ? ' class="mono"' : '' ?>><?= h($v) ?></b></div><?php endforeach; ?></div>
<div class="dv-2c"><?php if ($changes): ?><div><h3>Latest changes</h3><div class="kv c1"><?php foreach ($changes as $x): ?><div><b><?= h($x['title']) ?></b><small><?= h(substr((string) $x['sha'], 0, 7) . ' · ' . $x['author'] . ($x['at'] ? ' · ' . sl_date($x['at'], 'j M') : '')) ?></small></div><?php endforeach; ?></div></div><?php endif; ?>
<?php if ($checks): ?><div><h3>Checks</h3><?php foreach ($checks as [$l, $s, [$g, $ic, $w]]): ?><div class="lr"><span class="gi <?= $g ?>"><i class="ic i-<?= $ic ?>" aria-hidden="true"></i></span><span class="tx wr"><b><?= h($l) ?></b><small><?= h($s) ?></small></span><small><?= h($w) ?></small></div><?php endforeach; ?></div><?php endif; ?></div>
<?php endif; ?></section>
</div></main>
