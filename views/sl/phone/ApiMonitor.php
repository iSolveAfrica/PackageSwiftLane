<?php
/**
 * API monitoring on a phone (api_monitor.php): every key, call and error. Same $d as the web page (sl_apiMonitorData);
 * revoke posts to ajax/sl/api_tokens_ajax.php for those who may. Keys only ever show their masked form.
 */
require __DIR__ . '/_r4.php';
$words = ['1h' => 'the last hour', '24h' => '24 hours', '7d' => '7 days', '30d' => '30 days'];
$tone = ['ok' => 'delivered', 'warn' => 'onway', 'bad' => 'overdue'];
$own = $user->cdp_hasPermission(['use_api_tokens', 'manage_api_clients', 'manage_api_settings']);
$delta = strtr((string) ($d['delta'] ?? ''), ['▲ ' => 'up ', '▼ ' => 'down ', 'vs previous period' => 'on the time before']);
$top = $d['topSeries'];
$most = max(1, $top ? max($top) : 1);
$live = array_map(fn($l) => ['title' => $l['line'], 'who' => $l['who'], 'code' => $l['code'], 'ts' => $l['ts']], $d['live']);
$more = [['icon' => 'activity', 'label' => 'Live traffic', 'sub' => 'Calls in and out as they happen', 'href' => sl_route('ApiTraffic')]];
if ($own) $more[] = ['icon' => 'key', 'label' => 'My API keys', 'href' => sl_route('ApiAccess')];
?>
<?= sl_phoneTop('API monitoring', '', ['back' => r4_back($user)], sl_phSetMore('Open the full page', '', $more)) ?>
<main class="mx-body ndp">
<?= r4_seg('Period', array_map(fn($r) => [['1h' => 'Last hour', '24h' => '24 hours', '7d' => '7 days', '30d' => '30 days'][$r] ?? $r, sl_url(['range' => $r]), $r === $d['range']], $d['ranges'])) ?>
<?php if (!$d['ready']): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Calls are not recorded yet. The database needs an upgrade first.</span></div><?php endif; ?>
<section class="mx-k c2">
<?= sl_mxKpi('activity', 'Calls', sl_num($d['n']), $d['n'] ? $delta : 'none in ' . ($words[$d['range']] ?? $d['range'])) ?>
<?= sl_mxKpi('check', 'Went well', $d['n'] ? $d['rate'] . '%' : 'No calls', sl_num($d['err']) . ((int) $d['err'] === 1 ? ' error' : ' errors'), $d['err'] ? 'warn' : '') ?>
<?= sl_mxKpi('clock', 'Slow answers', $d['n'] ? (int) $d['p95'] . ' ms' : 'No calls', '95 of 100 are faster. Goal 300 ms', $d['p95'] > 300 ? 'warn' : '') ?>
<?= sl_mxKpi('key', 'Active keys', sl_num($d['keyN']), sl_num($d['userN']) . ((int) $d['userN'] === 1 ? ' person' : ' people')) ?>
</section>
<?php if (array_sum($d['hourSeries']) > 0): ?><?= r4_line('Calls each hour', 'About ' . $d['avgHour'] . ' an hour, most ' . (int) ($d['hourMax'] ?? 0), $d['hourSeries'], ['24 h ago', '12 h ago', 'Now']) ?><?php endif; ?>
<?php if ($top): ?><?= sl_mxSec('Most used') ?><?= r4_bars(array_map(fn($k, $n) => [$k, '', sl_num($n), $n / $most * 100, 'or'], array_keys($top), $top)) ?><p class="mx-note">Slowest on average: <?= h($d['slow']) ?></p><?php endif; ?>
<?= sl_mxSec('Keys') ?>
<form class="mx-srch" method="get" role="search"><input type="hidden" name="range" value="<?= h($d['range']) ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" enterkeyhint="search" aria-label="Search keys or people" placeholder="Search keys or people"></label></form>
<?php if ($d['keys']): ?><section class="mx-card mx-list ph-wrap r4-wrap"><?php foreach ($d['keys'] as $k): ?>
<button type="button" class="mx-row" aria-haspopup="dialog" data-r4-acts-from="mk-<?= (int) $k['id'] ?>" data-r4-info="<?= h(json_encode(['title' => $k['name'], 'rows' => [['State', $k['st'][0]], ['Key', $k['mask']], ['Calls of this person, 24 h', $k['calls']], ['Errors', $k['err']]]], JSON_UNESCAPED_UNICODE)) ?>"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($k['name']) ?></b><small><?= h($k['calls']) ?> calls in 24 h · <?= h($k['err']) ?> errors</small></span><span class="mx-rr"><?= sl_pill($k['st'][0], $tone[$k['st'][1]] ?? '') ?></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<template id="mk-<?= (int) $k['id'] ?>"><?php if ($d['canRevoke']): ?><button type="button" class="mx-btn bad" data-r4-title="Revoke <?= h($k['name']) ?>?" data-r4-ask="Every shop or app that uses this key stops working at once. A revoked key cannot be used again." data-r4-yes="Revoke key" data-r4-post="ajax/sl/api_tokens_ajax.php" data-p-op="revoke" data-p-id="<?= (int) $k['id'] ?>">Revoke key</button><?php endif; ?></template>
<?php endforeach; ?></section>
<?php else: ?><section class="mx-card"><?= $d['q'] !== '' ? sl_mxEmpty('search', 'Nothing found', 'No active key or person matches.', 'Show all', sl_url(['q' => null])) : sl_mxEmpty('key', 'No active keys', 'Keys people make show here.') ?></section><?php endif; ?>
<?= sl_mxSec('Latest calls', 'Live traffic', sl_route('ApiTraffic')) ?>
<?php if ($live): ?><section class="mx-card mx-list r4-log r4-wrap"><?php foreach ($live as $l): $t = $l['code'] >= 500 ? 'overdue' : ($l['code'] >= 400 ? 'onway' : 'delivered'); ?><div class="mx-row"><span class="mx-rm r4-full"><b><?= h($l['title']) ?></b><small><?= h(ucfirst($l['who']) . ' · ' . $l['ts']) ?></small></span><span class="mx-rr"><?= sl_pill(($l['code'] >= 400 ? 'Error ' : 'OK ') . $l['code'], $t) ?></span></div><?php endforeach; ?></section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('activity', 'No calls yet', 'Calls appear here as they happen.') ?></section><?php endif; ?>
</main>
<?php
sl_phoneSheet('info', 'Key', '<div class="v2-shb"><section class="mx-kv" style="padding:0" data-r4-kv></section><div class="mx-btns" data-r4-acts></div></div>');
r4_askSheet();
