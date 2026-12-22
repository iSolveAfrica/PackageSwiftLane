<?php
/** M-DevPostal: postal tracking numbers missing here, read from the main site. Same $d as the web DevPostal (sl_dplPostalData). Writes: ajax/sl/dev_postal_sync_ajax.php (existing ops; password to apply and undo). */
require_once CDP_ROOT . '/views/sl/data/dev_observe.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone_more.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/dev_postal.js';
$A = 'ajax/sl/dev_postal_sync_ajax.php';
$ps = $d['postal'];
$now = $ps['staged'];
$r = $now['report'] ?? [];
$g = fn(string $k) => (int) ($r[$k] ?? 0);
$fill = $g('fillPurchase') + $g('fillLegacy');
$todo = $g('add') + $fill;
$done = 0;
foreach ($ps['runs'] as $x) if ($x['status'] === 'applied') $done += (int) ($x['report']['applied']['postal'] ?? 0);
$w = fn(int $n, string $one, string $many) => sl_num($n) . ' ' . ($n === 1 ? $one : $many);
$demo = !empty($d['demo']);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-dev-more.css')) ?>">
<?= sl_phoneTop('Postal recovery', '', ['back' => 'dev_more.php'], sl_phDevMore()) ?>
<main class="mx-body ndp">
<?php if ($demo): ?><div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Demo mode: database tools are switched off.</span></div><?php endif; ?>
<?php if ($ps['error']): ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($ps['error']) ?></span></div><?php endif; ?>
<section class="mx-k c2">
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-clock" aria-hidden="true"></i></span><small>Waiting</small></div><b><?= $now ? h(sl_num($todo)) : '0' ?></b><em class="<?= $todo ? 'warn' : '' ?>"><?= $now ? 'not written yet' : 'nothing compared' ?></em></div>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><small>Recovered</small></div><b><?= h(sl_num($done)) ?></b><em>postal numbers added</em></div>
</section>
<?php if ($now): ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>Read <?= h(sl_num($now['rows_n'])) ?> tracking values from <?= h($now['source_label']) ?>, <?= h(sl_ago($now['created_at'])) ?>. Nothing has been written yet.</span></div>
<?= sl_mxSec('What was found') ?>
<?= sl_phdKv(array_values(array_filter([
    ['box', 'Shipments matched', sl_num($g('matched')) . ' of ' . sl_num($g('swifts'))],
    ['plus', 'Postal numbers to add', sl_num($g('add'))],
    ['edit', 'Empty fields to fill', sl_num($fill)],
    ['search', 'Without a postal number', sl_num($g('missingBefore')) . ', then ' . sl_num($g('missingAfter'))],
    $g('notHere') ? ['ban', 'Not on this site', sl_num($g('notHere')) . ', skipped'] : null,
    $g('conflict') ? ['calendar', 'Same number, other date', sl_num($g('conflict')) . ', skipped'] : null,
    $g('ambiguous') + $g('mainDup') ? ['copy', 'Number used twice', sl_num($g('ambiguous') + $g('mainDup')) . ', skipped'] : null,
    $g('tooLong') ? ['type', 'Too long', sl_num($g('tooLong')) . ', skipped'] : null,
    $g('hadOther') ? ['info', 'Already has another number', sl_num($g('hadOther')) . ', both kept'] : null,
]))) ?>
<?php if (!empty($r['samples'])): ?><?= sl_mxSec('What will change') ?>
<section class="mx-card mx-list"><?php foreach ($r['samples'] as $x): ?><div class="mx-row"><span class="mx-li"><i class="ic i-box" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($x['swift']) ?></b><small><?= h($x['what']) ?></small><small class="ph-mono" style="color:var(--ink)"><?= h($x['value']) ?></small></span></div><?php endforeach; ?></section>
<?php if (count($r['samples']) < $todo): ?><p class="mx-note">The newest <?= count($r['samples']) ?> are shown.</p><?php endif; ?><?php endif; ?>
<?php if (!empty($r['conflictSamples']) || !empty($r['notHereSamples'])): ?>
<details class="mx-card ph-more"><summary class="mx-row"><span class="mx-li"><i class="ic i-info" aria-hidden="true"></i></span><span class="mx-rm"><b>Skipped, with examples</b><small>These are never changed</small></span><i class="ic ic-sm mx-ch i-down" aria-hidden="true"></i></summary><div class="ph-in">
<?php foreach ($r['conflictSamples'] ?? [] as $x): ?><span class="ph-mono"><?= h($x['swift']) ?>: main <?= h($x['main']) ?>, here <?= h($x['here']) ?></span><?php endforeach; ?>
<?php foreach ($r['notHereSamples'] ?? [] as $x): ?><span class="ph-mono"><?= h($x) ?>: only on main</span><?php endforeach; ?></div></details>
<?php endif; ?>
<?php if (!$demo): ?><div class="mx-btns"><?php if ($todo): ?><button type="button" class="mx-btn" data-sheet="apply" aria-haspopup="dialog">Add them here</button><button type="button" class="mx-btn sec" data-sheet="drop" aria-haspopup="dialog">Discard</button><?php else: ?><button type="button" class="mx-btn" data-sl-action="<?= $A ?>" data-p-op="ps_discard" data-p-run="<?= (int) $now['id'] ?>" data-sl-reload>Nothing to add. Close</button><?php endif; ?></div><?php endif; ?>
<?php elseif (!$ps['error']): ?>
<p class="mx-note">Finds courier tracking numbers the main site has and this one is missing. Shipments are matched by their own number and date. Nothing already filled in is changed.</p>
<?php if (!$demo): ?>
<?= sl_mxSec('Where to read from') ?>
<section class="mx-card mx-list">
<button type="button" class="mx-row ph-rb" data-sheet="db" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-database" aria-hidden="true"></i></span><span class="mx-rm"><b>The main database</b><small>Quickest when both sites share a server</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<button type="button" class="mx-row ph-rb" data-sheet="csv" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b>A CSV file</b><small>Exported from the main site</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<button type="button" class="mx-row ph-rb" data-sheet="dump" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-archive" aria-hidden="true"></i></span><span class="mx-rm"><b>A database file</b><small>.sql or .sql.gz, up to <?= h(sl_dbBytes($d['limit'])) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
</section>
<?php endif; ?>
<?php endif; ?>
<?= sl_mxSec('Earlier runs') ?>
<section class="mx-card mx-list">
<?php foreach ($ps['runs'] as $x): $ap = $x['report']['applied'] ?? ['postal' => 0, 'fields' => 0]; $undone = $x['status'] === 'undone';
    $in = '<span class="mx-li"><i class="ic i-' . ($undone ? 'refresh' : 'check') . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($w((int) $ap['postal'], 'number', 'numbers') . ', ' . $w((int) $ap['fields'], 'field', 'fields')) . '</b><small>' . h((trim((string) $x['who']) ?: 'Unknown') . ', ' . sl_ago($x['applied_at'] ?: $x['created_at'])) . '</small></span><span class="mx-rr"><span class="sl-pill ' . ($undone ? 'plain' : 'delivered') . '">' . ($undone ? 'Undone' : 'Added') . '</span></span>'; ?>
<button type="button" class="mx-row ph-rb" data-sheet="run<?= (int) $x['id'] ?>" aria-haspopup="dialog"><?= $in ?></button>
<?php sl_phoneSheet('run' . (int) $x['id'], 'Run ' . (int) $x['id'], '<div class="v2-shb ndp">' . sl_phdKv([['plus', 'Postal numbers', sl_num($ap['postal'])], ['edit', 'Fields filled', sl_num($ap['fields'])], ['database', 'Read from', (string) $x['source_label']], ['user', 'By', trim((string) $x['who']) ?: 'Unknown'], ['clock', 'When', sl_date($x['applied_at'] ?: $x['created_at'], 'j M Y H:i')]])
    . (!$undone && !$demo ? '<form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post"><input type="hidden" name="op" value="ps_undo"><input type="hidden" name="run" value="' . (int) $x['id'] . '"><p class="mx-note">Undoing takes these numbers out again. Anything changed since then is left alone.</p>' . sl_phdPw() . '<button type="submit" class="mx-btn bad">Undo this run</button></form>' : '') . '</div>'); ?>
<?php endforeach; ?>
<?php if (!$ps['runs']): ?><?= sl_mxEmpty('mail', 'No run yet', 'Numbers you add are listed here and can be undone.') ?><?php endif; ?>
</section>
</main>
<?php
if (!$demo && $now && $todo) {
    sl_phoneSheet('apply', 'Add the missing numbers?', '<div class="v2-shb ndp"><form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post"><input type="hidden" name="op" value="ps_apply"><input type="hidden" name="run" value="' . (int) $now['id'] . '"><p class="mx-note">Adds ' . h($w($g('add'), 'postal number', 'postal numbers')) . ' and fills ' . h($w($fill, 'empty field', 'empty fields')) . ' in ' . h($d['dbName']) . '. It is compared once more first, and you can undo it.</p>' . sl_phdPw() . '<button type="submit" class="mx-btn">Add them</button></form></div>');
    sl_phoneSheet('drop', 'Discard this comparison?', '<div class="v2-shb ndp"><p class="mx-note">Nothing on this site changes. To see it again you read the main site again.</p><button type="button" class="mx-btn bad" data-sl-action="' . $A . '" data-p-op="ps_discard" data-p-run="' . (int) $now['id'] . '" data-sl-reload>Discard</button></div>');
}
if (!$demo && !$now && !$ps['error']) {
    $f = fn(string $n, string $l, string $v, string $x = '') => '<label class="mx-f"><small>' . h($l) . '</small><input class="mx-in" name="' . $n . '" value="' . h($v) . '" autocapitalize="off" autocomplete="off" spellcheck="false" ' . $x . '></label>';
    sl_phoneSheet('db', 'Read the main database', '<div class="v2-shb ndp"><form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post" autocomplete="off"><input type="hidden" name="op" value="ps_db"><p class="mx-note">Only reads. The password is used this once and not kept.</p>' . $f('host', 'Host', $d['postalHost'] ?: 'localhost', 'required') . $f('port', 'Port', '3306', 'inputmode="numeric" required') . $f('database', 'Main database name', '', 'required') . $f('username', 'Main database user', '', 'required') . '<label class="mx-f"><small>Main database password</small><input class="mx-in" type="password" name="main_password" autocomplete="new-password"></label><button type="submit" class="mx-btn">Read and compare</button></form></div>');
    sl_phoneSheet('csv', 'Upload a CSV file', '<div class="v2-shb ndp"><ol class="ph-ol mx-note"><li>On the main site, run this query in phpMyAdmin.</li><li>Export the result as CSV with the column names in the first row.</li><li>Choose the file here.</li></ol><pre class="ph-pre" id="ps-q" tabindex="0">' . h($d['postalQuery']) . '</pre><button type="button" class="mx-btn sec" data-ps-copy="#ps-q">Copy the query</button><form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post" enctype="multipart/form-data"><input type="hidden" name="op" value="ps_file"><label class="mx-f"><small>CSV file</small><input class="mx-in" type="file" name="file" accept=".csv,.txt,text/csv" required></label><button type="submit" class="mx-btn">Upload and compare</button></form></div>');
    sl_phoneSheet('dump', 'Upload a database file', '<div class="v2-shb ndp"><form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post" enctype="multipart/form-data"><input type="hidden" name="op" value="ps_file"><p class="mx-note">Only shipments and postal numbers are read. Nothing in the file is run. A large file can take a few minutes.</p><label class="mx-f"><small>Database file</small><input class="mx-in" type="file" name="file" accept=".sql,.gz,application/sql,application/gzip" required></label><button type="submit" class="mx-btn">Upload and compare</button></form></div>');
}
