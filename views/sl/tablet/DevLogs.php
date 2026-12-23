<?php
/** T-DevLogs: log lines beside the chosen one. $d = sl_dvxLogsData(), same GET filters as the phone and web pages. New lines and Pause: dataJs/sl/tablet/dev.js. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Logs';
$slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
[$src, $lv, $view, $q, $win] = [(string) $d['source'], (string) $d['level'], (string) $d['view'], (string) $d['q'], (int) $d['window']];
$chips = [];
foreach ([['All', []], ['Errors', ['level' => 'ERROR']], ['Warnings', ['level' => 'WARN']], ['Payments', ['view' => 'payments']], ['Messages', ['source' => 'messages']], ['Requests', ['source' => 'requests']], ['PHP', ['source' => 'php']]] as [$l, $p]) {
    $on = ($p['level'] ?? '') === $lv && ($p['view'] ?? '') === $view && ($view !== '' || ($p['source'] ?? '') === $src);
    $chips[] = [$l, $on ? (int) $d['total'] : sl_dvxLogCounts($p + ['source' => '', 'level' => '', 'view' => '', 'q' => $q, 'window' => $win], 1)['total'], sl_url(['level' => $p['level'] ?? null, 'view' => $p['view'] ?? null, 'source' => $p['source'] ?? null, 'row' => null]), $on];
}
$cls = ['e' => 'e', 'w' => 'w', 'i' => ''];
$say = ['e' => ['Error', 'overdue'], 'w' => ['Warning', 'pending'], 'i' => ['Information', 'plain']];
$rows = array_slice($d['rows'], 0, 200);
$s = empty($d['selMissing']) ? $d['sel'] : null; // a line that left the list is not replaced by another one
$json = $s ? (string) json_encode(array_filter(['time' => $s['ts'], 'level' => strtolower($s['level']), 'source' => $s['srcLabel'], 'service' => $s['service'], 'message' => $s['message'], 'detail' => $s['detail']], fn($v) => $v !== null && $v !== ''), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : '';
$raw = $s ? ((string) ($s['raw'] ?? '') ?: $json) : '';
$facts = $s ? array_filter(is_array($s['detail']) ? $s['detail'] : ['detail' => $s['detail']], fn($v) => $v !== null && $v !== '' && $v !== []) : [];
$same = $s ? count(array_filter($d['rows'], fn($r) => $r['message'] === $s['message'] && $r['service'] === $s['service'])) : 0;
$hist = sl_dvxLogCounts(['source' => $src, 'level' => $lv, 'window' => $win, 'q' => $q, 'view' => $view], 12)['hist'];
$from = time() - $win * 60;
$at = fn(int $i, string $f) => date($f, (int) ($from + $i * $win * 5));
$fmt = $win > 1440 ? 'D j' : 'H:i';
$more = [['icon' => 'download', 'label' => 'Save the lines shown', 'attrs' => 'data-dv-save'], ['icon' => 'bell', 'label' => 'Alerts', 'href' => sl_route('DevAlerts')]];
foreach ($d['saved'] as $v) if ($v['n']) $more[] = ['icon' => 'filter', 'label' => $v['t'], 'sub' => sl_num($v['n']) . ' in 24 hours', 'href' => $v['href']];
?>
<?= sl_phoneChartCss() . sl_tabletTop('Logs', 'Private details are hidden', sl_phoneMore($more) . '<button type="button" class="tbtn" id="dv-pause" aria-pressed="false"><i class="ic i-pause" aria-hidden="true"></i><span>Pause</span></button>') ?>
<main class="tc fit">
<?= sl_tdvTabs('logs', 'log') ?>
<div class="dv-lg">
<section class="pn tl" aria-label="Log lines, newest first" data-tb-part="list"><div class="top">
<form class="dv-win" method="get" role="search" action="<?= h(sl_route('DevLogs')) ?>" data-tb-swap><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" maxlength="120" aria-label="Search lines" placeholder="Search lines, parcel or person" autocomplete="off"></label><select name="window" aria-label="Period"><?php foreach ($d['windows'] as $k => $l): ?><option value="<?= (int) $k ?>"<?= (int) $k === $win ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select><?php foreach (['source' => $view === '' ? $src : '', 'level' => $lv, 'view' => $view] as $k => $v): if ($v !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= h($v) ?>"><?php endif; endforeach; ?></form>
<nav class="chips" aria-label="Which lines"><?php foreach ($chips as [$l, $n, $u, $on]): ?><a data-tb-swap href="<?= h($u) ?>"<?= $on ? ' class="on" aria-current="true"' : '' ?>><?= h($l) ?> <em><?= sl_num($n) ?></em></a><?php endforeach; ?></nav></div>
<div class="rows" id="dv-tail" data-tb-scroll="lines" data-ajax="<?= h($d['ajax']) ?>" data-since="<?= h($d['newest']) ?>" data-source="<?= h($src) ?>" data-level="<?= h($lv) ?>" data-q="<?= h($q) ?>" data-view="<?= h($view) ?>">
<?php foreach ($rows as $r): $on = $s && $s['id'] === $r['id']; ?><a class="lr dv-ln<?= $on ? ' on' : '' ?>" data-tb-swap data-id="<?= h($r['id']) ?>"<?= $on ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['row' => $r['id']])) ?>"><time><?= h(substr((string) $r['ts'], 11, 8) ?: $r['time']) ?></time><b class="<?= $cls[$r['lc']] ?? '' ?>"><?= h($r['level']) ?></b><span><?= h($r['message']) ?></span><small><?= h($r['service']) ?></small></a>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="none"><i class="ic i-file" aria-hidden="true"></i><b>No line here</b><span>Try a longer period</span></div><?php endif; ?>
</div><?php if ($d['total'] > count($rows)): ?><div class="tb-pg"><span>Newest <?= count($rows) ?> of <?= sl_num((int) $d['total']) ?></span></div><?php endif; ?></section>
<section class="pn scr dv-d" aria-label="Chosen line" data-tb-part="detail">
<?php if (!$s): ?><div class="none"><i class="ic i-file" aria-hidden="true"></i><b><?= empty($d['selMissing']) ? 'No line chosen' : 'That line is no longer in this list' ?></b></div>
<?php else: [$w, $c] = $say[$s['lc']] ?? $say['i']; ?>
<button type="button" class="tbtn tb-up" data-tb-list><i class="ic i-left" aria-hidden="true"></i>All lines</button>
<header><div><h2><?= h($s['message']) ?></h2><small><?= h($s['srcLabel']) ?> · <?= h(sl_date($s['ts'], 'j M H:i:s')) ?></small></div><span class="sl-pill <?= $c ?>"><?= $w ?></span></header>
<pre class="dv-code"><?= h($raw) ?></pre>
<div class="kv"><div><small>Service</small><b><?= h($s['service']) ?></b></div><?php foreach ($facts as $k => $v): ?><div><small><?= h(ucfirst(str_replace('_', ' ', (string) $k))) ?></small><b><?= h(is_scalar($v) ? (string) $v : (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></b></div><?php endforeach; ?><div><small>Same line in this list</small><b><?= sl_num($same) ?></b></div></div>
<div class="dv-two"><button type="button" class="tbtn" data-sl-copy="<?= h($raw) ?>"><i class="ic i-copy" aria-hidden="true"></i>Copy</button><?php if (!empty($d['issuesOk'])): ?><a class="tbtn pri" data-tb-pane href="<?= h(sl_dvxTicketHref($s)) ?>"><i class="ic i-bug" aria-hidden="true"></i>Make an issue</a><?php endif; ?></div>
<?php endif; ?>
<?php if ($d['total']): ?><h3>Lines, <?= h(lcfirst($d['windows'][$win])) ?></h3>
<?= sl_phoneSquareTable(['x' => array_map(fn($i) => $at($i, $fmt), range(0, 11)), 'xl' => array_map(fn($i) => $at($i, 'j M H:i') . ' to ' . $at($i + 1, 'H:i'), range(0, 11)), 'series' => array_values(array_filter([['Lines', 1, array_map(fn($b) => $b['i'] + $b['w'] + $b['e'], $hist)], $d['nErr'] ? ['Errors', 5, array_column($hist, 'e')] : null])), 'own' => true, 'title' => 'Lines', 'note' => sl_num($d['total'] / $win, 1) . ' a minute']) ?><?php endif; ?>
</section>
</div></main>
