<?php
/** T-DevSec, Server and backups: this machine, its backups and its timed jobs. $d = sl_dinfInfraData(). */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Security';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$tone = ['ok' => 'up', 'warn' => 'wn', 'bad' => 'dn'];
$tiles = [];
foreach ($d['kpis'] as $k) $tiles[] = [['cpu' => 'cpu', 'mem' => 'server', 'disk' => 'folder', 'db' => 'database'][$k['k']] ?? 'gauge', ['cpu' => 'Processor', 'db' => 'Database answers'][$k['k']] ?? $k['t'], $k['v'] === 'down' ? 'Down' : $k['v'] . ($k['u'] === 'ms' ? ' ms' : $k['u']), 'note' => $k['sub'], 'tone' => $k['tone'] === 'ok' ? '' : ($tone[$k['tone']] ?? '')];
$b = $d['backup'];
$q = $d['queue'];
$age = $b['latest'] ? time() - (int) $b['latest_at'] : null;
$facts = array_values(array_filter($d['facts'], fn($f) => empty($f['unset']) && $f['k'] !== 'App root'));
$store = array_values(array_filter($d['storeRows'] ?? [], fn($r) => $r['bytes'] > 0));
?>
<?= sl_phoneChartCss() . sl_tabletTop('Security checks', (string) $d['host'], sl_phoneMore([['icon' => 'activity', 'label' => 'Metrics', 'href' => sl_route('DevMetrics')], ['icon' => 'server', 'label' => 'Services', 'href' => sl_route('DevServices')]]) . (sl_phoneMayOpen('backup.php') ? '<a class="tbtn pri" href="backup.php"><i class="ic i-cloud" aria-hidden="true"></i>Back up now</a>' : '')) ?>
<main class="tc">
<?= sl_tdvTabs('security', 'server') . sl_tabletTiles($tiles, true) ?>
<section class="g">
<div class="col s4 p12 dv-c2"><article class="pn clip"><div class="ph in"><h2>Backups</h2><?php if (sl_phDevCan('database')): ?><a class="lk" href="<?= h(sl_route('DevDeployments', ['tab' => 'database'])) ?>">Open</a><?php endif; ?></div><div class="dv-pd"><?php if (!$b['latest']): ?><div class="note bad"><i class="ic i-alert" aria-hidden="true"></i><span>No backup file on this server yet.</span></div><?php else: ?><div class="kv"><div><small>Latest</small><b class="<?= $age > 7 * 86400 ? 'wn' : 'up' ?>"><?= h(sl_ago(date('Y-m-d H:i:s', (int) $b['latest_at']))) ?></b></div><div><small>Size</small><b><?= h(sl_devBytes($b['latest_size'])) ?></b></div><div><small>Kept</small><b><?= (int) $b['count'] ?></b></div></div><?php endif; ?></div></article>
<article class="pn clip"><div class="ph in"><h2>Messages waiting</h2></div><div class="dv-pd"><?php if (!empty($q['exists'])): ?><div class="kv"><div><small>Waiting</small><b><?= sl_num((int) $q['queued']) ?></b></div><div><small>Oldest</small><b><?= !empty($q['oldest_min']) ? (int) $q['oldest_min'] . ' min' : '—' ?></b></div><div><small>Sent in 24 hours</small><b><?= sl_num((int) $q['sent24']) ?></b></div><div><small>Given up</small><b class="<?= $q['dead'] ? 'dn' : '' ?>"><?= sl_num((int) $q['dead']) ?></b></div></div><?php else: ?><div class="none"><span>No queue yet</span></div><?php endif; ?></div></article></div>
<article class="pn pad s8 p12"><div class="ph"><h2>Space used by the app</h2><?php if (!empty($d['canScan'])): ?><button type="button" class="lk" data-sl-action="<?= h($d['ajax']) ?>" data-p-op="rescan">Measure again</button><?php endif; ?></div><?= $store ? sl_phoneSquareRows(array_map(fn($r) => [$r['label'], $r['bytes'], '', 2, $r['size']], array_slice($store, 0, 5))) : '<div class="none"><span>Not measured yet</span></div>' ?></article>
</section>
<section class="g">
<article class="pn clip s6"><div class="ph in"><h2>Timed jobs</h2></div><div class="dv-l"><?php foreach ($d['crons'] as $c): ?><?= sl_tdvRow('clock', $c['name'], $c['last'] ? 'Last ' . $c['last'] . ' · ' . $c['runs'] . ' runs, ' . $c['fails'] . ' failed in 24 hours' : ($c['sched'] ? 'Runs ' . $c['sched'] : ($c['what'] ?: 'Never recorded')), '<span class="sl-pill ' . h(sl_phDevPill($c['tone'])) . '">' . h(ucfirst($c['state'])) . '</span>') ?><?php endforeach; ?><?php if (!$d['crons']): ?><div class="none"><i class="ic i-clock" aria-hidden="true"></i><b>No timed job found</b></div><?php endif; ?></div></article>
<article class="pn clip s6"><div class="ph in"><h2>The machine</h2></div><div class="dv-pd"><div class="kv dv-br"><?php foreach ($facts as $f): ?><div><small><?= h($f['k']) ?></small><b><?= h($f['v']) ?></b></div><?php endforeach; ?></div></div></article>
</section></main>
