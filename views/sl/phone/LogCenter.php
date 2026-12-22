<?php
/**
 * M-LogCenter (log_center.php): one log at a time, with the query language of the web page (helpers/log_intel.php).
 * Data: views/sl/data/log_center_phone.php. Details, the hourly alert and "Ask Mr. GEE": ajax/sl/log_center_ajax.php
 * through dataJs/sl/phone/log_center.js. An alert shows here (cron/log_center_alerts.php); it is not sent anywhere.
 */
$slPhone['tab'] = 'Controls';
$slPhone['scripts'][] = 'dataJs/sl/phone/log_center.js';
$src = $d['src']; $res = $d['res']; $sys = $src === 'system';
$king = function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE';
$rt = ['24h' => 'Last 24 h', '7d' => '7 days', '30d' => '30 days'];
$url = fn(array $p) => 'log_center.php?' . http_build_query(array_filter($p + ['tab' => $src, 'range' => $d['range']] + (isset($_GET['q']) ? ['q' => $d['q']] : []), fn($v) => $v !== null));
$quick = ['system' => ['Errors' => 'level:err', 'Warnings' => 'level:warn', 'Errors by page' => 'level:err | stats count by source', 'Everything' => ''],
    'activity' => ['Everything' => '', 'Failed' => 'outcome:failure', 'By person' => '| stats count by user', 'By area' => '| stats count by module'],
    'messages' => ['Everything' => '', 'Failed' => 'status:failed', 'By channel' => '| stats count by channel'], 'staff' => ['Everything' => '']][$src] ?? [];
$hm = fn($t) => date('Y-m-d', strtotime((string) $t)) === date('Y-m-d') ? date('H:i', strtotime((string) $t)) : date('M j, H:i', strtotime((string) $t));
$line = function (array $r) use ($src, $hm): array { // [title, sub]
    switch ($src) {
        case 'messages': return [($r['recipient'] ?: $r['to']) ?: 'Unknown', implode(' · ', array_filter([$hm($r['time']), ucfirst((string) $r['channel']), $r['origin'], $r['detail']]))];
        case 'activity': return [ucfirst((string) ($r['summary'] ?: $r['label'])), implode(' · ', array_filter([$hm($r['time']), $r['user'], $r['module_label'] ?? '']))];
        case 'staff': return [$r['user'], sl_date($r['day'], 'D, M j') . ' · ' . $r['first_in'] . ' to ' . $r['last_out'] . ' · ' . (int) $r['events'] . ((int) $r['events'] === 1 ? ' action' : ' actions')];
    }
    return [(string) $r['message'], $hm($r['time']) . ($r['file'] !== '' ? ' · ' . $r['file'] : '')];
};
$words = ['err' => ['overdue', 'Error'], 'warn' => ['onway', 'Warning']];
sl_phoneSheet('logline', 'One line', '<div class="v2-shb"><section class="mx-kv q-kv" style="padding:0" data-lc-kv></section><pre class="q-pre" data-lc-text tabindex="0" aria-label="Full text" hidden></pre><div class="mx-ban info" data-lc-answer hidden><i class="ic ic-sm i-ai" aria-hidden="true"></i><span></span></div>'
    . '<div class="mx-btns">' . ($d['ai'] ? '<button type="button" class="mx-btn" data-lc-explain><i class="ic ic-sm i-ai" aria-hidden="true"></i>Ask ' . h($king) . ' to explain</button>' : '') . '<button type="button" class="mx-btn sec" data-sheet-close>Close</button></div>' . ($d['ai'] ? '<p class="mx-note">This line is sent to the AI service set up for ' . h($king) . '.</p>' : '') . '</div>');
sl_phoneSheet('logtips', 'How to search', '<div class="v2-shb"><section class="mx-kv q-kv" style="padding:0">' . implode('', array_map(fn($x) => '<div><span class="mono">' . h($x[0]) . '</span><b>' . h($x[1]) . '</b></div>', $sys
    ? [['timeout', 'Any line with this word'], ['level:err', 'Errors only'], ['file:login', 'From one file'], ['-kind:cron', 'Leave something out'], ['| stats count by file', 'Count them']]
    : [['ama', 'Any line with this word'], ['user:ama', 'One field'], ['-user:admin', 'Leave something out'], ['| stats count by user', 'Count them']])) . '</section><div class="mx-btns"><button type="button" class="mx-btn sec" data-sheet-close>Close</button></div></div>');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-q.css')) ?>">
<?= sl_phoneTop('Log centre', '', ['back' => 'admin_controls.php'], sl_phoneMore(array_merge([['icon' => 'help', 'label' => 'How to search', 'attrs' => 'data-sheet="logtips" aria-haspopup="dialog"']], $user->cdp_hasPermission('view_system_logs') ? [['icon' => 'eye', 'label' => 'Activity monitor', 'href' => 'monitor.php']] : [], [['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')]]))) ?>
<main class="mx-body" data-lc="<?= h($src) ?>" data-range="<?= h($d['range']) ?>">
<?php if (count($d['sources']) > 1): ?><nav class="mx-seg" aria-label="Which log"><?php foreach ($d['sources'] as $k => $l): ?><a href="log_center.php?tab=<?= h($k) ?>&amp;range=<?= h($d['range']) ?>"<?= $k === $src ? ' class="on" aria-current="page"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></nav><?php endif; ?>
<form class="mx-srch" method="get" action="log_center.php" role="search"><input type="hidden" name="tab" value="<?= h($src) ?>"><input type="hidden" name="range" value="<?= h($d['range']) ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" class="mono" name="q" aria-label="Search this log" placeholder="<?= $sys ? 'level:err' : 'A word or user:ama' ?>" value="<?= h($d['q']) ?>" autocapitalize="none" autocomplete="off" spellcheck="false" enterkeyhint="search"></label></form>
<nav class="b1-chips" aria-label="Period"><?php foreach ($rt as $k => $l): ?><a href="<?= h($url(['range' => $k])) ?>"<?= $k === $d['range'] ? ' class="on" aria-current="true"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></nav>
<?php if (count($quick) > 1): ?><nav class="b1-chips" aria-label="Ready searches"><?php foreach ($quick as $l => $v): ?><a href="<?= h($url(['q' => $v])) ?>"<?= $v === $d['q'] ? ' class="on" aria-current="true"' : '' ?>><?= h($l) ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php if (!$d['ready']): ?>
<?= sl_phoneState('file', 'This log is not set up', 'Its table does not exist on this system yet.', []) ?>
<?php elseif (empty($res['ok'])): ?>
<div class="mx-ban bad" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($res['error'] ?? 'That search did not work.') ?></span></div>
<?php else: ?>
<?php foreach ($d['alerts'] as $a): ?><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><b><?= h($a['name']) ?></b>: <?= (int) $a['value'] ?> lines, <?= h($a['ago']) ?>.</span></div><?php endforeach; ?>
<?php foreach (array_slice($res['warnings'] ?? [], 0, 3) as $w): ?><div class="mx-ban warn"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= h($w) ?></span></div><?php endforeach; ?>
<?php if ($d['chart']): $v = $d['chart']['data']; $n = count($v); $max = max(1, max($v ?: [0])); $X = fn($i) => round(6 + ($n > 1 ? $i / ($n - 1) : 0) * 318, 1); $Y = fn($y) => round(106 - $y / $max * 88, 1);
$path = ''; foreach ($v as $i => $y) $path .= ($i ? ' L' : 'M') . $X($i) . ' ' . $Y($y);
$noun = $sys && $d['q'] === 'level:err' ? 'Errors' : 'Lines'; $hd = $noun . ($d['range'] === '24h' ? ' each hour' : ' each day'); $sum = number_format($d['chart']['sum']) . ' in ' . ['24h' => '24 hours', '7d' => '7 days', '30d' => '30 days'][$d['range']] . ', most ' . number_format($max) . ' at once';
if ($d['chart']['sum'] === 0) $sum = 'None in ' . ['24h' => '24 hours', '7d' => '7 days', '30d' => '30 days'][$d['range']];
$lab = []; foreach ([0, .25, .5, .75, 1] as $p) if ($n) $lab[] = date($d['range'] === '24h' ? 'H:i' : 'M j', strtotime($d['chart']['labels'][(int) round($p * ($n - 1))])); ?>
<section class="mx-card v2-ch"><div class="v2-chh"><b><?= h($hd) ?></b><small><?= h($sum) ?></small></div>
<svg class="v2-line" viewBox="0 0 330 116" preserveAspectRatio="none" role="img" aria-label="<?= h($hd . '. ' . $sum) ?>"><line class="g" x1="0" x2="330" y1="18" y2="18"></line><line class="g" x1="0" x2="330" y1="62" y2="62"></line><line class="g" x1="0" x2="330" y1="106" y2="106"></line><?php if ($n > 1): ?><path class="a" d="<?= $path ?> L<?= $X($n - 1) ?> 106 L6 106 Z"></path><path class="l" d="<?= $path ?>"></path><circle class="p" cx="<?= $X($n - 1) ?>" cy="<?= $Y($v[$n - 1]) ?>" r="5"></circle><?php endif; ?></svg>
<div class="v2-xl"><?php foreach (array_values(array_unique($lab)) as $x): ?><span><?= h($x) ?></span><?php endforeach; ?></div></section>
<?php endif; ?>
<?php if ($d['groups'] !== null): ?>
<?php if (!$d['groups']): ?><section class="mx-card"><?= sl_mxEmpty('check', 'No errors', 'Nothing went wrong in this period.') ?></section>
<?php else: ?><div class="mx-sec"><h2>What went wrong</h2></div><section class="mx-card mx-list"><?php foreach (array_slice($d['groups'], 0, 25) as $g): ?>
<button type="button" class="mx-row" data-lc-id="<?= h($g['id']) ?>" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-alert" aria-hidden="true"></i></span><span class="mx-rm"><b class="q-x"><?= h($g['sample']) ?></b><small><?= h($hm($g['last']) . ($g['is_new'] ? ' · new' : '') . ($g['file'] !== '' ? ' · ' . $g['file'] : '')) ?></small></span><span class="mx-rr"><b><?= number_format($g['n']) ?>×</b></span></button><?php endforeach; ?></section><?php endif; ?>
<?php elseif ($res['mode'] === 'rows'): ?>
<div class="mx-sec"><h2><?= number_format((int) $res['total']) ?> <?= (int) $res['total'] === 1 ? 'line' : 'lines' ?></h2></div>
<?php if (!$res['rows']): ?><section class="mx-card"><?= sl_mxEmpty('search', 'Nothing found', 'Try another word or a longer period.') ?></section>
<?php else: ?><section class="mx-card mx-list"><?php foreach ($res['rows'] as $r): [$t, $s] = $line($r); $bad = $src === 'messages' ? ((string) $r['status'] === 'failed' ? ['overdue', 'Failed'] : null) : ($src === 'activity' ? (in_array($r['outcome'] ?? '', ['failure', 'denied'], true) ? ['overdue', 'Failed'] : null) : ($words[$r['level'] ?? ''] ?? null)); ?>
<button type="button" class="mx-row" data-lc-id="<?= h($r['id']) ?>" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-<?= h(sl_logIcon($r, $src)) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b class="q-x"><?= h($t) ?></b><small><?= h($s) ?></small></span><?php if ($bad): ?><span class="mx-rr"><span class="sl-pill <?= $bad[0] ?>"><?= $bad[1] ?></span></span><?php endif; ?></button><?php endforeach; ?></section>
<?php $pages = (int) ceil($res['total'] / $d['per']); if ($pages > 1): ?><div class="mx-two"><?php if ($d['page'] > 1): ?><a class="mx-btn sec" href="<?= h($url(['page' => $d['page'] - 1])) ?>">Newer</a><?php else: ?><span></span><?php endif; ?><?php if ($d['page'] < $pages): ?><a class="mx-btn sec" href="<?= h($url(['page' => $d['page'] + 1])) ?>">Older</a><?php endif; ?></div><p class="mx-note">Page <?= $d['page'] ?> of <?= number_format($pages) ?></p><?php endif; ?>
<?php endif; ?>
<?php elseif ($res['mode'] === 'table'): $cols = $res['columns']; $num = array_values(array_filter($cols, fn($c) => $c['type'] === 'num')); $nk = $num[0]['key'] ?? null; $top = $nk ? max(1, max(array_map(fn($r) => (float) ($r[$nk] ?? 0), $res['rows'] ?: [[$nk => 1]]))) : 1; ?>
<div class="mx-sec"><h2><?= h(implode(' by ', array_filter([$num[0]['label'] ?? 'Result', implode(', ', array_map(fn($c) => strtolower($c['label']), array_filter($cols, fn($c) => $c['type'] !== 'num')))]))) ?></h2></div>
<section class="mx-card mx-mts"><?php foreach ($res['rows'] as $r): $name = implode(' · ', array_map(fn($c) => (string) ($r[$c['key']] ?? ''), array_filter($cols, fn($c) => $c['type'] !== 'num'))); ?><div class="mx-mt"><div><span style="overflow-wrap:anywhere;min-width:0"><?= h($name !== '' ? $name : 'Not set') ?></span><b><?= h($nk ? number_format((float) ($r[$nk] ?? 0), fmod((float) ($r[$nk] ?? 0), 1) ? 1 : 0) : '') ?></b></div><?php if ($nk): ?><span class="mx-trk"><i style="width:<?= max(2, round((float) ($r[$nk] ?? 0) / $top * 100)) ?>%"></i></span><?php endif; ?></div><?php endforeach; ?><?php if (!$res['rows']): ?><small class="mx-note" style="margin:0">Nothing to count in this period.</small><?php endif; ?></section>
<?php else: ?><p class="mx-note">The chart above is the result of this search.</p><?php endif; ?>
<?php endif; ?>
<?php if ($sys && $d['ready']): ?><section class="mx-card mx-tgs"><div class="mx-tg"><span class="mx-rm"><b style="white-space:normal">Tell me when errors pass 10 an hour</b><small>Shows at the top of this screen for a day</small></span><button type="button" class="mx-sw<?= $d['alert'] ? ' on' : '' ?>" role="switch" aria-checked="<?= $d['alert'] ? 'true' : 'false' ?>" aria-label="Tell me when errors pass 10 an hour" data-lc-alert="<?= (int) $d['alert'] ?>"></button></div></section><?php endif; ?>
</main>
