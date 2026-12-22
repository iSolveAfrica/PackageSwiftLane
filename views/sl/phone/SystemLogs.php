<?php
/**
 * System logs on a phone (system_logs.php). Same $d and filters as the web page (sl_systemLogsData); read only.
 * Four parts: the lines, what keeps going wrong, where and when, and the checks (security, scheduled jobs, backup).
 */
require __DIR__ . '/_r4.php';
require_once CDP_ROOT . '/views/sl/data/account_edit.php'; // sl_backupData(): the real backup folder
$words = ['1h' => 'Last hour', '24h' => '24 hours', '7d' => '7 days', '30d' => '30 days'];
$lv = ['err' => ['overdue', 'Error'], 'warn' => ['onway', 'Warning'], '' => ['', 'Info']];
$pill = fn($p) => $p === 'bad' ? $lv['err'] : ($p === 'warn' ? $lv['warn'] : $lv['']);
$sec = $d['sec'];
$all = [];
foreach ($d['bucketSeries'] as $s) foreach ($s['values'] as $i => $n) $all[$i] = ($all[$i] ?? 0) + $n;
$labs = $d['bucketLabels'];
$short = fn($i) => $d['range'] === '24h' || $d['range'] === '1h' ? substr((string) ($labs[$i] ?? ''), -5) : preg_replace('/ \d\d:\d\d$/', '', (string) ($labs[$i] ?? ''));
$bk = array_values(array_filter(sl_backupData($core)['files'], fn($f) => preg_match('/\.sql(\.gz)?$/', $f['name'])))[0] ?? null;
$busy = [0, ''];
foreach ($d['heat'] as $row) foreach ($row['cells'] as $c) if (preg_match('/^(.*) · (\d+)$/', (string) $c['tip'], $m) && (int) $m[2] > $busy[0]) $busy = [(int) $m[2], $m[1]];
$filtered = $d['q'] !== '' || $d['src'] !== '' || $d['lvl'] !== 'all';
$can = fn($p) => $user->cdp_hasPermission($p);
$more = [['icon' => 'refresh', 'label' => 'Refresh', 'href' => sl_url([])], ['icon' => 'search', 'label' => 'Log centre', 'sub' => 'Search and count in every log', 'href' => sl_route('LogCenter', ['tab' => 'system'])]];
if ($can('view_activity_logs')) $more[] = ['icon' => 'clock', 'label' => 'Who did what', 'sub' => 'The activity log', 'href' => sl_route('ActivityLogs')];
require_once CDP_ROOT . '/views/sl/data/dev_infra.php';
if ($can('view_developer') && sl_dinfAllowed($user, 'alerts')) $more[] = ['icon' => 'bell', 'label' => 'Alert rules', 'href' => sl_route('DevAlerts')];
$line = fn($t, $l, $src, $msg) => h(json_encode(['title' => $l, 'rows' => [['Time', $t], ['Where', $src]], 'text' => $msg], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
$tabs = ['lines' => 'Lines', 'repeat' => 'Repeating', 'where' => 'Where and when', 'checks' => 'Checks'];
?>
<?= sl_phoneTop('System logs', '', ['back' => sl_userIs('superadmin') || sl_userIs('admin') ? 'admin_controls.php' : 'menu.php'], sl_phSetMore('Open the full page', '', $more)) ?>
<main class="mx-body ndp">
<?= r4_seg('Period', array_map(fn($r) => [$words[$r], sl_url(['range' => $r, 'page' => null]), $r === $d['range']], $d['ranges'])) ?>
<?php if ($d['file'] === '' && !$d['hasLog']): ?><?= sl_mxEmpty('activity', 'Nothing is recorded', 'This server has no error log set and no activity log. Ask your developer to switch them on.') ?><?php endif; ?>
<section class="mx-k c2">
<?= sl_mxKpi('alert', 'Errors', sl_num($d['errs']), $d['errs'] ? 'of ' . sl_num($d['total']) . ' events' : 'none', $d['errs'] ? 'down' : '') ?>
<?= sl_mxKpi('info', 'Warnings', sl_num($d['warns']), 'refused and failed sign-ins too', $d['warns'] ? 'warn' : '') ?>
</section>
<?php if ($d['total']): ?><?= r4_line('Everything that happened', sl_num($d['total']) . ' events, ' . $d['health'] . '% without an error', $all, [$short(0), $short(12), 'Now']) ?><?php endif; ?>
<div class="mx-seg" role="tablist" aria-label="Parts of this page" data-v2-tabs><?php foreach ($tabs as $k => $l): ?><button type="button" role="tab" id="sy-t-<?= $k ?>" aria-controls="sy-<?= $k ?>" aria-selected="<?= $k === 'lines' ? 'true' : 'false' ?>" class="<?= $k === 'lines' ? 'on' : '' ?>"><?= h($l) ?></button><?php endforeach; ?></div>

<div class="v2-rest" role="tabpanel" id="sy-lines" aria-labelledby="sy-t-lines">
<form class="mx-srch" method="get" role="search"><?php foreach (['range', 'lvl', 'src'] as $k): if ($d[$k] !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= h($d[$k]) ?>"><?php endif; endforeach; ?><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" enterkeyhint="search" aria-label="Search the lines" placeholder="Search a word or a file"></label></form>
<?= r4_seg('Kind', [['All', sl_url(['lvl' => null, 'page' => null]), $d['lvl'] === 'all'], ['Errors ' . $d['errs'], sl_url(['lvl' => 'err', 'page' => null]), $d['lvl'] === 'err'], ['Warnings ' . $d['warns'], sl_url(['lvl' => 'warn', 'page' => null]), $d['lvl'] === 'warn'], ['Info', sl_url(['lvl' => 'info', 'page' => null]), $d['lvl'] === 'info']], 'b1-chips') ?>
<?php if ($d['srcOptions']): ?><form method="get"><?php foreach (['range', 'lvl', 'q'] as $k): if ($d[$k] !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= h($d[$k]) ?>"><?php endif; endforeach; ?><select class="mx-in" name="src" aria-label="From which part" onchange="this.form.submit()"><option value="">From every part</option><?php foreach ($d['srcOptions'] as $s): ?><option<?= $s === $d['src'] ? ' selected' : '' ?>><?= h($s) ?></option><?php endforeach; ?></select></form><?php endif; ?>
<?php if ($d['rows']): ?><section class="mx-card mx-list r4-log r4-wrap"><?php foreach ($d['rows'] as $l): $p = $pill($l['pill']); ?><button type="button" class="mx-row" aria-haspopup="dialog" data-r4-info="<?= $line($l['t'], $p[1], $l['src'], $l['msg']) ?>"><span class="mx-rm"><b class="r4-msg"><?= h($l['msg']) ?></b><small><?= h($l['t'] . ' · ' . $l['src']) ?></small></span><?php if ($p[0] !== ''): ?><span class="mx-rr"><?= sl_pill($p[1], $p[0]) ?></span><?php endif; ?></button><?php endforeach; ?></section>
<?= r4_pager($d['page'], $d['per'], $d['count'], 'Newer', 'Older') ?>
<?php else: ?><section class="mx-card"><?= $filtered ? sl_mxEmpty('search', 'No lines match', '', 'Show every line', sl_url(['q' => null, 'src' => null, 'lvl' => null, 'page' => null])) : sl_mxEmpty('check', 'Nothing logged', 'Nothing happened in this period.') ?></section><?php endif; ?>
</div>

<div class="v2-rest" role="tabpanel" id="sy-repeat" aria-labelledby="sy-t-repeat" hidden>
<?php if ($d['recurring']): ?><section class="mx-card mx-list r4-log r4-wrap"><?php foreach ($d['recurring'] as $g): ?><button type="button" class="mx-row" aria-haspopup="dialog" data-r4-info="<?= h(json_encode(['title' => 'Happened ' . (int) $g['n'] . ((int) $g['n'] === 1 ? ' time' : ' times'), 'rows' => [['First', $g['first']], ['Last', $g['last']], ['Where', $g['src']]], 'text' => $g['msg']], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>"><span class="mx-rm"><b class="r4-msg"><?= h($g['msg']) ?></b><small>Last <?= h($g['last']) ?> · <?= h($g['src']) ?></small></span><span class="mx-rr"><b><?= (int) $g['n'] ?>×</b><?php if ($g['status'][0] === 'New'): ?><?= sl_pill('New', 'overdue') ?><?php endif; ?></span></button><?php endforeach; ?></section>
<p class="mx-note">The same error or warning counted together, newest first.</p>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('check', 'Nothing repeats', 'No errors or warnings in this period.') ?></section><?php endif; ?>
</div>

<div class="v2-rest" role="tabpanel" id="sy-where" aria-labelledby="sy-t-where" hidden>
<?php if ($d['sources']): $mx = max(1, max(array_column($d['sources'], 'n'))); ?><?= r4_bars(array_map(fn($s) => [$s['label'], (float) $s['rate'] > 0 ? $s['rate'] . ' errors' : 'No errors', sl_num($s['n']), $s['n'] / $mx * 100, $s['cls'] === 'r' ? 'bad' : ($s['cls'] === 'y' ? 'warn' : 'ok')], $d['sources'])) ?>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('activity', 'Nothing logged', 'Nothing happened in this period.') ?></section><?php endif; ?>
<section class="mx-card r4-pad v2-rest"><div class="v2-chh" style="margin:0"><b>When it goes wrong</b><small><?= $busy[0] ? 'Most: ' . h($busy[1]) . ', ' . $busy[0] : 'Nothing in 7 days' ?></small></div>
<div class="r4-heat" role="img" aria-label="Errors and warnings by day and hour, last 7 days. <?= $busy[0] ? 'Most on ' . h($busy[1]) : 'None' ?>"><?php foreach ($d['heat'] as $row): ?><span><?= h($row['label']) ?></span><?php foreach ($row['cells'] as $c): ?><b class="<?= h($c['cls']) ?>"></b><?php endforeach; endforeach; ?></div>
<div class="v2-xl" style="padding-left:36px"><span>00:00</span><span>12:00</span><span>23:00</span></div></section>
</div>

<div class="v2-rest" role="tabpanel" id="sy-checks" aria-labelledby="sy-t-checks" hidden>
<?= sl_mxSec('Security', $can('view_activity_logs') ? 'Activity log' : '', sl_route('ActivityLogs', ['filter' => 'security'])) ?>
<section class="mx-card mx-kv"><?php foreach ([['alert', 'Failed sign-ins', $sec['fails']], ['ban', 'Addresses refused', $sec['blocked']], ['sms', 'One-time codes made', $sec['otp']], ['eye', 'View as another person', $sec['viewas']], ['lock', 'Permission changes', $sec['perm']], ['key', 'API keys revoked', $sec['keys']]] as [$i, $l, $n]): ?><div><span><i class="ic ic-sm i-<?= $i ?>" aria-hidden="true"></i><?= h($l) ?></span><b><?= sl_num($n) ?></b></div><?php endforeach; ?></section>
<?= sl_mxSec('Backup') ?>
<section class="mx-card mx-list"><?php $bt = $bk ? 'Last one ' . sl_ago($bk['time']) : 'No backup on this server'; $bs = $bk ? sl_fileSize((int) $bk['size']) : ''; require_once CDP_ROOT . '/helpers/sl_phone_tools.php'; echo $user->cdp_is_Admin() && sl_phoneMayOpen('backup.php') ? sl_mxRow('database', $bt, $bs, '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', 'backup.php') : sl_mxRow('database', $bt, $bs); ?></section>
<?= sl_mxSec('Jobs that run by themselves') ?>
<p class="mx-note"><?= (int) $d['cronOk'] ?> of <?= (int) $d['cronN'] ?> have left a record. No record does not always mean it did not run: some jobs do not write one.</p>
<section class="mx-card mx-list ph-wrap r4-wrap"><?php foreach ($d['cron'] as $c): ?><div class="mx-row"><span class="mx-li"><i class="ic i-clock" aria-hidden="true"></i></span><span class="mx-rm r4-full"><b><?= h(ucfirst(str_replace(['_', '.php'], [' ', ''], $c['name']))) ?></b><small><?= h(trim(($c['sched'] !== '—' ? ucfirst($c['sched']) . ' · ' : '') . ($c['last'] === 'no record' ? 'no record' : 'last ' . $c['last']))) ?></small></span><span class="mx-rr"><?= sl_pill($c['status'][1] === 'warn' ? 'No record' : $c['status'][0], $c['status'][1] === 'ok' ? 'delivered' : ($c['status'][1] === 'bad' ? 'overdue' : '')) ?></span></div><?php endforeach; ?></section>
</div>
</main>
<?php
sl_phoneSheet('info', 'One line', '<div class="v2-shb"><section class="mx-kv" style="padding:0" data-r4-kv></section><p class="r4-full-text" data-r4-text tabindex="0"></p><div class="mx-btns"><button type="button" class="mx-btn sec" data-r4-copytext data-sl-copy=""><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy the text</button></div></div>');
