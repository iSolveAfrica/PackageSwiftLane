<?php
/**
 * T-Logs: one log at a time with its lines, and the chosen line in full beside them. $d = views/sl/data/log_center_phone.php.
 * A line, the hourly alert and the explanation: ajax/sl/log_center_ajax.php through dataJs/sl/phone/log_center.js.
 */
require_once __DIR__ . '/_mg.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
array_push($slPhone['scripts'], 'dataJs/sl/phone/log_center.js', 'dataJs/sl/phone/charts.js', 'dataJs/sl/tablet/manage.js');
$src = $d['src']; $res = $d['res']; $sys = $src === 'system';
$king = function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE';
$span = ['24h' => 'last 24 hours', '7d' => 'last 7 days', '30d' => 'last 30 days'][$d['range']];
$url = fn(array $p) => 'log_center.php?' . http_build_query(array_filter($p + ['tab' => $src, 'range' => $d['range']] + (isset($_GET['q']) ? ['q' => $d['q']] : []), fn($v) => $v !== null));
$quick = ['system' => ['Errors' => 'level:err', 'Warnings' => 'level:warn', 'By page' => 'level:err | stats count by source', 'All lines' => ''],
    'activity' => ['All lines' => '', 'Failed' => 'outcome:failure', 'By person' => '| stats count by user', 'By area' => '| stats count by module'],
    'messages' => ['All lines' => '', 'Failed' => 'status:failed', 'By channel' => '| stats count by channel']][$src] ?? [];
$hm = fn($t) => date('Y-m-d', strtotime((string) $t)) === date('Y-m-d') ? date('H:i', strtotime((string) $t)) : date('j M', strtotime((string) $t));
$line = function (array $r) use ($src, $hm): array { // [title, sub, time]
    switch ($src) {
        case 'messages': return [($r['recipient'] ?: $r['to']) ?: 'Unknown', implode(' · ', array_filter([ucfirst((string) $r['channel']), $r['origin'], $r['detail']])), $hm($r['time'])];
        case 'activity': return [ucfirst((string) ($r['summary'] ?: $r['label'])), implode(' · ', array_filter([$r['user'], $r['module_label'] ?? ''])), $hm($r['time'])];
        case 'staff': return [$r['user'], $r['first_in'] . ' to ' . $r['last_out'] . ' · ' . (int) $r['events'] . ((int) $r['events'] === 1 ? ' action' : ' actions'), sl_date($r['day'], 'j M')];
    }
    return [(string) $r['message'], (string) $r['file'], $hm($r['time'])];
};
$mark = fn(array $r) => $src === 'messages' ? ((string) $r['status'] === 'failed' ? ['Failed', 'overdue'] : null) : ($src === 'activity' ? (in_array($r['outcome'] ?? '', ['failure', 'denied'], true) ? ['Failed', 'overdue'] : null) : (['err' => ['Error', 'overdue'], 'warn' => ['Warning', 'pending']][$r['level'] ?? ''] ?? null));
$row = fn(string $id, string $ic, string $t, string $s, string $w, ?array $p, string $right = '') => mg_row($ic, $t, $s, ['button' => true, 'attrs' => 'data-lc-id="' . h($id) . '"', 'wrap' => true, 'tone' => $p ? ($p[1] === 'overdue' ? 'red' : '') : 'plain', 'right' => ($p ? '<span class="sl-pill ' . $p[1] . '">' . h($p[0]) . '</span>' : '') . $right . '<span class="rt mg-when">' . h($w) . '</span>']);
$tips = $sys ? [['timeout', 'Any line with this word'], ['level:err', 'Errors only'], ['file:login', 'From one file'], ['-kind:cron', 'Leave something out'], ['| stats count by file', 'Count them']]
    : [['ama', 'Any line with this word'], ['user:ama', 'One field'], ['-user:admin', 'Leave something out'], ['| stats count by user', 'Count them']];
sl_phoneSheet('logtips', 'How to search', '<div class="v2-shb"><section class="mx-kv" style="padding:0">' . implode('', array_map(fn($x) => '<div><span class="mono">' . h($x[0]) . '</span><b>' . h($x[1]) . '</b></div>', $tips)) . '</section></div>');
if ($sys && $d['ready']) sl_phoneSheet('logalert', 'Tell me', '<div class="v2-shb"><div class="mx-tg" style="padding:0"><span class="mx-rm"><b style="white-space:normal">When errors pass 10 an hour</b><small>Shows at the top of this screen for a day</small></span><button type="button" class="mx-sw' . ($d['alert'] ? ' on' : '') . '" role="switch" aria-checked="' . ($d['alert'] ? 'true' : 'false') . '" aria-label="Tell me when errors pass 10 an hour" data-lc-alert="' . (int) $d['alert'] . '"></button></div></div>');
$more = mg_more([$user->cdp_hasPermission('view_activity_logs') ? ['icon' => 'users', 'label' => 'Who did what', 'sub' => 'The activity log', 'href' => sl_route('ActivityLogs')] : null, $user->cdp_hasPermission('view_system_logs') ? ['icon' => 'alert', 'label' => 'System health', 'sub' => 'Repeats, jobs and backup', 'href' => sl_route('SystemLogs')] : null], sl_phoneSheetRow(['icon' => 'help', 'label' => 'How to search', 'attrs' => 'data-sheet="logtips" aria-haspopup="dialog"']));
$ok = $d['ready'] && !empty($res['ok']);
$n = $d['groups'] !== null ? count($d['groups']) : (int) ($res['total'] ?? 0);
$first = false;
?>
<?= mg_css() . sl_phoneChartCss() ?>
<?= sl_tabletTop('Logs', $ok && $res['mode'] === 'rows' && $d['groups'] === null ? number_format($n) . ($n === 1 ? ' line, ' : ' lines, ') . $span : ucfirst($span), (count($d['sources']) > 1 ? mg_seg(array_map(fn($k, $l) => [$l, 'log_center.php?tab=' . $k . '&range=' . $d['range'], $k === $src], array_keys($d['sources']), $d['sources']), 'Which log') : '') . $more . ($sys && $d['ready'] ? sl_tabletIcon('bell', 'Tell me when errors pass 10 an hour', '', 'data-sheet="logalert" aria-haspopup="dialog"') : '')) ?>
<main class="tc fit" data-lc="<?= h($src) ?>" data-range="<?= $sys ? '30d' : h($d['range']) ?>"><?php /* a repeated error may have begun before the chosen period, so its line is looked up further back */ ?>
<section class="pn mg-lhead"><div class="mg-lq"><?= mg_search('log_center.php', $sys ? 'A word, or level:err' : 'A word, or user:ama', $d['q'], ['tab' => $src, 'range' => $d['range']]) ?><nav class="chips" aria-label="Period"><?php foreach (['24h' => '24 hours', '7d' => '7 days', '30d' => '30 days'] as $k => $l): ?><a href="<?= h($url(['range' => $k])) ?>"<?= $k === $d['range'] ? ' class="on" aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav></div>
<div data-tb-part="chart"><?php if ($ok && $d['chart']): $v = $d['chart']['data']; $hr = $d['range'] === '24h'; $noun = $sys && $d['q'] === 'level:err' ? 'Errors' : 'Lines'; $hd = $noun . ($hr ? ' each hour' : ' each day'); ?><div class="mg-lchart"><small><?= h($hd . ($d['chart']['sum'] ? ', ' . number_format($d['chart']['sum']) . ' in all' : ', none')) ?></small><?= sl_phoneSquareRow($hd, $v, array_map(fn($l) => date($hr ? 'H' : 'j', strtotime($l)), $d['chart']['labels']), ['xl' => array_map(fn($l) => date($hr ? 'D H:00' : 'D j M', strtotime($l)), $d['chart']['labels']), 'c' => $noun === 'Errors' ? 5 : 2, 'last' => false]) ?></div><?php endif; ?></div></section>
<div class="sp2 mg-log">
<section class="pn tl" aria-label="Lines" data-tb-part="list"><?php if (count($quick) > 1): ?><div class="top"><?= mg_chips(array_map(fn($l, $v) => [$l, $url(['q' => $v, 'page' => null]), $v === $d['q'], null], array_keys($quick), $quick), 'Ready searches') ?></div><?php endif; ?>
<div class="rows" data-tb-scroll="rows">
<?php if (!$d['ready']) echo mg_none('file', 'This log is not set up', 'Its table does not exist on this system yet.');
elseif (!$ok) echo '<div class="note bad" role="alert"><i class="ic i-alert" aria-hidden="true"></i><span>' . h($res['error'] ?? 'That search did not work.') . '</span></div>';
else {
    foreach ($d['alerts'] as $a) echo '<div class="note"><i class="ic i-alert" aria-hidden="true"></i><span><b>' . h($a['name']) . '</b>: ' . (int) $a['value'] . ' lines, ' . h($a['ago']) . '.</span></div>';
    foreach (array_slice($res['warnings'] ?? [], 0, 3) as $w) echo '<div class="note"><i class="ic i-info" aria-hidden="true"></i><span>' . h($w) . '</span></div>';
    if ($d['groups'] !== null) {
        foreach (array_slice($d['groups'], 0, 25) as $g) echo $row((string) $g['id'], 'alert', (string) $g['sample'], ($g['is_new'] ? 'New' . ($g['file'] !== '' ? ' · ' : '') : '') . $g['file'], $hm($g['last']), null, '<b class="mg-x">' . number_format($g['n']) . '×</b>');
        if (!$d['groups']) echo mg_none('check', 'No errors', 'Nothing went wrong in the ' . $span . '.', '<a class="tbtn" data-tb-swap href="' . h($url(['q' => ''])) . '">Show all lines</a>');
    } elseif ($res['mode'] === 'rows') {
        foreach ($res['rows'] as $r) { [$t, $s, $w] = $line($r); echo $row((string) $r['id'], sl_logIcon($r, $src), $t, $s, $w, $mark($r)); }
        if (!$res['rows']) echo mg_none('search', 'Nothing found', 'Try another word or a longer period.');
    } else {
        $cols = $res['columns']; $num = array_values(array_filter($cols, fn($c) => $c['type'] === 'num')); $nk = $num[0]['key'] ?? null; $txt = array_filter($cols, fn($c) => $c['type'] !== 'num');
        echo '<table class="tbl"><thead><tr><th>' . h(implode(', ', array_column($txt, 'label')) ?: 'Result') . '</th><th class="n">' . h($num[0]['label'] ?? '') . '</th></tr></thead><tbody>';
        foreach ($res['rows'] as $r) echo '<tr><td>' . h(implode(' · ', array_map(fn($c) => (string) ($r[$c['key']] ?? ''), $txt)) ?: 'Not set') . '</td><td class="n"><b>' . h($nk ? number_format((float) ($r[$nk] ?? 0), fmod((float) ($r[$nk] ?? 0), 1) ? 1 : 0) : '') . '</b></td></tr>';
        echo '</tbody></table>' . ($res['rows'] ? '' : mg_none('search', 'Nothing to count'));
    }
} ?></div>
<?= $ok && $d['groups'] === null && $res['mode'] === 'rows' ? sl_tabletPager((int) $res['total'], (int) $d['per'], (int) $d['page']) : '' ?></section>
<section class="pn clip mg-sp" aria-label="The chosen line" data-lc-pane><div class="mg-pick"><?= mg_none('file', 'Choose a line') ?></div>
<div class="mg-body" hidden><div class="mg-h" style="padding:0 0 12px"><?= mg_up() ?><h2>One line</h2></div><section class="kv mg-lkv" data-lc-kv></section><pre class="mg-pre" data-lc-text tabindex="0" aria-label="Full text" hidden></pre><div class="note info" data-lc-answer hidden><i class="ic i-ai" aria-hidden="true"></i><span></span></div></div>
<?php if ($d['ai']): ?><div class="mg-act" hidden><button type="button" class="tbtn pri wide" data-lc-explain><i class="ic i-ai" aria-hidden="true"></i>Ask <?= h($king) ?> why</button></div><?php endif; ?></section>
</div></main>
