<?php
/** T-DevLogs, Requests: the latest recorded requests beside the chosen one. $d = sl_engTracesData(), same ?q= and ?errors= as the phone. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Logs';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
$rows = $d['rows'];
$w = cdp_reqmWindow(time() - 86400, time() + 1);
$pts = sl_phDevSeries('24h')['points'] ?? [];
$peak = null;
foreach ($rows as $r) if ($r->mem_kb !== null && ($peak === null || $r->mem_kb > $peak->mem_kb)) $peak = $r;
$want = (string) ($_GET['sel'] ?? '');
$s = $want === '' ? ($rows[0] ?? null) : null; // a request that left the list is not replaced by another one
foreach ($rows as $r) if ((string) $r->id === $want) $s = $r;
$mem = fn($r) => $r->mem_kb !== null ? sl_devBytes((int) $r->mem_kb * 1024) : '—';
$look = fn($n) => $n >= 500 ? ['e', 'Failed', 'overdue'] : ($n >= 400 ? ['w', 'Refused', 'pending'] : ['o', 'Answered', 'delivered']);
$tiles = [
    ['activity', 'Requests, 24 hours', sl_num((int) $w['n']), 'note' => 'Latest ' . count($rows) . ' below'],
    ['gauge', 'Slowest 5%', $w['p95'] !== null ? sl_dvxMs($w['p95']) : '—', 'note' => $w['p50'] !== null ? 'Half within ' . sl_dvxMs($w['p50']) : ''],
    ['alert', 'Server errors', sl_num((int) $w['err5']), 'note' => 'Last 24 hours', 'tone' => $w['err5'] ? 'dn' : ''],
    ['cpu', 'Most memory', $peak ? $mem($peak) : '—', 'note' => $peak ? $peak->route : ''],
];
$one = $s ? cdp_reqmWindow(time() - 86400, time() + 1, $s->route) : null;
?>
<?= sl_phoneChartCss() . sl_tabletTop('Logs', 'Recorded requests, last 24 hours', sl_phoneMore([['icon' => 'activity', 'label' => 'Metrics', 'href' => sl_route('DevMetrics')], ['icon' => 'gauge', 'label' => 'Health', 'href' => sl_route('DevOverview')]])) ?>
<main class="tc fit">
<?= sl_tdvTabs('logs', 'req') . sl_tabletTiles($tiles, true) ?>
<div class="dv-lg">
<section class="pn tl" aria-label="Latest requests" data-tb-part="list"><div class="top">
<form class="dv-win" method="get" role="search" action="<?= h(sl_route('DevTraces')) ?>" data-tb-swap><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" maxlength="120" aria-label="Find a page" placeholder="Find a page" autocomplete="off"></label><?php if ($d['errors']): ?><input type="hidden" name="errors" value="1"><?php endif; ?></form>
<nav class="chips" aria-label="Which requests"><a data-tb-swap href="<?= h(sl_url(['errors' => null, 'sel' => null])) ?>"<?= $d['errors'] ? '' : ' class="on" aria-current="true"' ?>>All</a><a data-tb-swap href="<?= h(sl_url(['errors' => 1, 'sel' => null])) ?>"<?= $d['errors'] ? ' class="on" aria-current="true"' : '' ?>>Errors only</a></nav></div>
<div class="rows" data-tb-scroll="lines"><?php foreach ($rows as $r): $on = $s && $s->id === $r->id; ?><a class="lr dv-ln rq<?= $on ? ' on' : '' ?>" data-tb-swap<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['sel' => $r->id])) ?>"><b><?= h($r->method) ?></b><span><?= h($r->route) ?></span><b class="<?= $look((int) $r->status)[0] ?>"><?= (int) $r->status ?></b><span><?= h(sl_dvxMs((int) $r->ms)) ?></span><small><?= h($mem($r)) ?></small><time><?= h(substr((string) $r->ts, 11, 8)) ?></time></a><?php endforeach; ?>
<?php if (!$rows): ?><div class="none"><i class="ic i-route" aria-hidden="true"></i><b>No request here</b></div><?php endif; ?></div></section>
<section class="pn scr dv-d" aria-label="Chosen request" data-tb-part="detail">
<?php if (!$s): ?><div class="none"><i class="ic i-route" aria-hidden="true"></i><b><?= $want === '' ? 'No request chosen' : 'That request is no longer in this list' ?></b></div><?php else: [, $word, $c] = $look((int) $s->status); ?>
<button type="button" class="tbtn tb-up" data-tb-list><i class="ic i-left" aria-hidden="true"></i>All requests</button>
<header><div><h2 class="mono"><?= h($s->route) ?></h2><small>#<?= (int) $s->id ?> · <?= h(sl_date($s->ts, 'j M H:i:s')) ?></small></div><span class="sl-pill <?= $c ?>"><?= $word ?></span></header>
<div class="kv"><?php foreach ([['Answer', (int) $s->status], ['Method', $s->method], ['Took', sl_dvxMs((int) $s->ms)], ['Memory', $mem($s)], ['Kind', ['page' => 'Page', 'ajax' => 'Button or list', 'api' => 'Outside app'][$s->kind] ?? ucfirst((string) $s->kind)], ['Stopped by an error', $s->fatal ? 'Yes' : 'No']] as [$l, $v]): ?><div><small><?= h($l) ?></small><b><?= h((string) $v) ?></b></div><?php endforeach; ?></div>
<h3>This page, last 24 hours</h3>
<div class="kv"><?php foreach ([['Requests', sl_num((int) $one['n'])], ['Half within', $one['p50'] !== null ? sl_dvxMs($one['p50']) : '—'], ['Slowest 5%', $one['p95'] !== null ? sl_dvxMs($one['p95']) : '—'], ['Server errors', sl_num((int) $one['err5'])]] as [$l, $v]): ?><div><small><?= h($l) ?></small><b><?= h((string) $v) ?></b></div><?php endforeach; ?></div>
<?php if (sl_phDevCan('logs')): ?><a class="tbtn pri" href="<?= h(sl_route('DevLogs', ['source' => 'requests', 'q' => $s->route, 'window' => 1440])) ?>"><i class="ic i-file" aria-hidden="true"></i>Lines of this page</a><?php endif; ?>
<?php endif; ?>
</section></div></main>
