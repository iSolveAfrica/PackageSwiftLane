<?php
/** T-DevDb: database changes beside the chosen one, and what has run. $d from dev_database.php; every button is that page's own POST (op=run_all|run|mark|upload|delete|private_create|lock). */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Database';
$files = $d['files'];
$n = array_count_values(array_column($files, 'status')) + ['pending' => 0, 'applied' => 0, 'looks_applied' => 0, 'changed' => 0, 'failed' => 0];
$st = ['applied' => ['Done', 'delivered', 'green', 'check'], 'pending' => ['Waiting', 'pending', '', 'database'], 'changed' => ['Changed', 'pending', '', 'edit'], 'failed' => ['Failed', 'overdue', 'red', 'alert'], 'looks_applied' => ['Looks done', 'transit', 'blue', 'search']];
$title = fn(string $f) => ucfirst(str_replace('_', ' ', preg_replace('/^\d{4}[_-]\d{2}[_-]\d{2}[_-]/', '', $f)));
$csrf = '<input type="hidden" name="_csrf_token" value="' . h(cdp_csrf_token()) . '">';
$unlocked = (int) $d['unlockedUntil']; // asked once per sign-in
$can = !$d['demo'] && !$d['wait'];
$pass = $unlocked ? '' : '<label class="fld">Your password<input type="password" name="password" required autocomplete="current-password"></label>';
$backup = '<label class="dv-ck"><input type="checkbox" name="backup" value="1"' . ($d['privateOk'] ? ' checked' : ' disabled') . '><span>Back up the database first' . ($d['privateOk'] ? '' : '<small>Needs the private folder</small>') . '</span></label>';
$ask = fn(string $s) => ' onsubmit="return confirm(' . h(json_encode($s, JSON_HEX_APOS | JSON_UNESCAPED_UNICODE)) . ')"';
$runs = ($_GET['v'] ?? '') === 'runs';
$last = null;
foreach ($files as $f) if (!empty($f['rec']['applied_at']) && ($last === null || $f['rec']['applied_at'] > $last)) $last = $f['rec']['applied_at'];
$lastB = null;
foreach ($d['jobs'] as $j) if ($j->kind === 'backup' && $j->status === 'done' && !$lastB) $lastB = $j;
$tiles = [
    ['clock', 'Waiting', (string) $n['pending'], 'note' => $n['pending'] ? 'Oldest runs first' : 'Nothing to run', 'tone' => $n['pending'] ? 'wn' : ''],
    ['check', 'Done', (string) $n['applied'], 'note' => $last ? 'Last ' . sl_date($last, 'j M Y') : ''],
    ['search', 'Looks done', (string) $n['looks_applied'], 'note' => $n['looks_applied'] ? 'Not in the list yet' : ''],
    ['archive', 'Last backup', $lastB ? sl_ago($lastB->started_at) : 'None', 'note' => $lastB ? sl_date($lastB->started_at, 'j M H:i') : 'None made here yet', 'tone' => $lastB ? '' : 'wn'],
];
$order = ['failed' => 0, 'pending' => 1, 'changed' => 2, 'looks_applied' => 3, 'applied' => 4];
$list = array_reverse($files, true);
uasort($list, fn($a, $b) => $order[$a['status']] <=> $order[$b['status']]);
$now = (string) ($_GET['st'] ?? '');
if (!isset($st[$now])) $now = '';
$show = $now === '' ? $list : array_filter($list, fn($f) => $f['status'] === $now);
$f = $files[$d['show']] ?? ($show ? $show[array_key_first($show)] : null);
$sql = $f ? ($d['preview'] ?? mb_substr((string) @file_get_contents($f['path']), 0, 200000)) : '';
$job = $d['jobs'][0] ?? null;
foreach ($d['jobs'] as $j) if ((int) $j->id === (int) ($_GET['job'] ?? 0)) $job = $j;
$tabs = [['database', 'Changes', sl_url(['v' => null, 'job' => null]), !$runs], ['layers', 'Runs', sl_url(['v' => 'runs', 'show' => null]), $runs]];
if (sl_phDevCan('deployments')) $tabs[] = ['archive', 'Import and backups', sl_route('DevDeployments', ['tab' => 'database']), false];
if (sl_phoneMayOpen('data_center.php')) $tabs[] = ['trend', 'Data centre', 'data_center.php', false];

sl_phoneSheet('dlgrun', 'Run ' . $n['pending'] . ' waiting', '<form method="post" action="dev_database.php" class="dv-sh"' . $ask('Run ' . $n['pending'] . ' waiting changes on ' . $d['db'] . '?') . '>' . $csrf . '<input type="hidden" name="op" value="run_all"><p>On database <b>' . h($d['db']) . '</b>. It stops at the first one that fails.</p>' . $backup . $pass . '<button type="submit" class="tbtn red wide"' . ($can && $n['pending'] ? '' : ' disabled') . '><i class="ic i-play" aria-hidden="true"></i>Run them now</button></form>');
sl_phoneSheet('add', 'Add a change', '<form method="post" action="dev_database.php" enctype="multipart/form-data" class="dv-sh">' . $csrf . '<input type="hidden" name="op" value="upload"><label class="fld">SQL file, up to 5 MB<input type="file" name="file" accept=".sql" required></label>' . $pass . '<button type="submit" class="tbtn pri wide"' . ($d['privateOk'] && $can ? '' : ' disabled') . '><i class="ic i-upload" aria-hidden="true"></i>Upload</button>' . ($d['privateOk'] ? '' : '<div class="note"><i class="ic i-lock" aria-hidden="true"></i><span>Set up the private folder first.</span></div>') . '</form>');
if (!$d['privateOk']) {
    $t = '';
    foreach ($d['privateReport'] as $r) $t .= '<div><small class="mono">' . h($r['path']) . '</small><b>' . h($r['problem']) . '</b></div>';
    sl_phoneSheet('priv', 'Private folder', '<div class="dv-sh"><p>Backups and uploaded files are kept outside the website, so nobody can download them.</p><form method="post" action="dev_database.php">' . $csrf . '<input type="hidden" name="op" value="private_create"><button type="submit" class="tbtn pri wide"><i class="ic i-plus" aria-hidden="true"></i>Create it now</button></form>' . ($t !== '' ? '<div class="kv c1">' . $t . '</div>' : '')
        . '<p>By hand on Cloudways: connect with SFTP, open private_html next to public_html and create swiftlane_private. Then press the button again.</p></div>');
}
?>
<?= sl_tabletTop('Database', $d['db'] . ' · ' . count($files) . ' change files' . ($last ? ' · last run ' . sl_ago($last) : ''), sl_phoneMore([]) . '<button type="button" class="tbtn" data-sheet="add" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>Add change</button><button type="button" class="tbtn red" data-sheet="dlgrun" aria-haspopup="dialog"' . ($can && $n['pending'] ? '' : ' disabled') . '><i class="ic i-play" aria-hidden="true"></i>Run waiting</button>') ?>
<main class="tc fit">
<div class="rowx dv-tabs"><nav class="chips" aria-label="Pages of this place"><?php foreach ($tabs as [$ic, $l, $u, $on]): ?><a href="<?= h($u) ?>"<?= $on ? ' class="on" aria-current="page"' : '' ?>><i class="ic i-<?= $ic ?>" aria-hidden="true"></i><?= $l ?></a><?php endforeach; ?></nav><?php if ($unlocked): ?><form method="post" action="dev_database.php" class="push rowx"><?= $csrf ?><input type="hidden" name="op" value="lock"><small>Unlocked until <?= h(date('H:i', $unlocked)) ?></small><button class="tbtn" type="submit"><i class="ic i-lock" aria-hidden="true"></i>Lock now</button></form><?php endif; ?></div>
<?php if ($d['flash']): ?><div class="note <?= $d['flash']['ok'] ? 'ok' : 'bad' ?>" role="status"><i class="ic i-<?= $d['flash']['ok'] ? 'check' : 'alert' ?>" aria-hidden="true"></i><span><?= h($d['flash']['message']) ?></span></div><?php endif; ?>
<?php if ($d['demo'] || $d['wait']): ?><div class="note bad"><i class="ic i-lock" aria-hidden="true"></i><span><?= $d['demo'] ? 'Demo mode: nothing can be run.' : 'Too many wrong passwords. Try again in ' . (int) ceil($d['wait'] / 60) . ' minutes.' ?></span></div><?php endif; ?>
<?php if (!$d['privateOk']): ?><div class="note"><i class="ic i-lock" aria-hidden="true"></i><span>No private folder yet, so backups and uploads are off.</span><button type="button" class="tbtn push" data-sheet="priv" aria-haspopup="dialog">Set it up</button></div><?php endif; ?>
<?= sl_tabletTiles($tiles, true) ?>
<div class="dv-lg">
<?php if ($runs): ?>
<section class="pn tl" aria-label="Runs" data-tb-part="list"><div class="rows" style="padding-top:8px" data-tb-scroll="rows"><?php foreach ($d['jobs'] as $j): $on = $job && $job->id === $j->id; $ok = $j->status === 'done'; ?><a class="lr<?= $on ? ' on' : '' ?>" data-tb-swap href="<?= h(sl_url(['job' => $j->id])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><span class="gi <?= $ok ? 'green' : ($j->status === 'running' ? 'blue' : 'red') ?>"><i class="ic i-<?= $j->kind === 'backup' ? 'archive' : ($ok ? 'check' : 'alert') ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($j->kind === 'backup' ? 'Backup' : $title((string) ($j->file_name ?: 'Change'))) ?></b><small><?= h(trim(($j->who ?? '') . ' · ' . sl_date($j->started_at, 'j M Y H:i'), ' ·')) ?></small></span><span class="sl-pill <?= $ok ? 'delivered' : ($j->status === 'running' ? 'transit' : 'overdue') ?>"><?= $ok ? 'Done' : h(ucfirst($j->status)) ?></span></a><?php endforeach; ?>
<?php if (!$d['jobs']): ?><div class="none"><i class="ic i-layers" aria-hidden="true"></i><b>Nothing has run yet</b></div><?php endif; ?></div></section>
<section class="pn scr dv-d" aria-label="Chosen run" data-tb-part="detail"><?php if (!$job): ?><div class="none"><i class="ic i-file" aria-hidden="true"></i><b>No run chosen</b></div><?php else: ?><button type="button" class="tbtn tb-up" data-tb-list><i class="ic i-left" aria-hidden="true"></i>All runs</button>
<header><div><h2><?= h($job->kind === 'backup' ? 'Backup' : $title((string) ($job->file_name ?: 'Change'))) ?></h2><small>Run <?= (int) $job->id ?> · <?= h(sl_date($job->started_at, 'j M Y H:i')) ?></small></div></header><pre class="dv-code" style="max-height:none"><?= h((string) $job->log ?: 'Nothing was written down.') ?></pre><?php endif; ?></section>
<?php else: ?>
<section class="pn tl" aria-label="Changes" data-tb-part="list"><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a change" placeholder="Find a change" autocomplete="off" data-dv-find="#db-rows"></label>
<nav class="chips" aria-label="Which changes"><a data-tb-swap href="<?= h(sl_url(['st' => null, 'show' => null])) ?>"<?= $now === '' ? ' class="on" aria-current="true"' : '' ?>>All <em><?= count($files) ?></em></a><?php foreach (['failed', 'pending', 'looks_applied', 'changed', 'applied'] as $k): if (!$n[$k]) continue; ?><a data-tb-swap href="<?= h(sl_url(['st' => $k, 'show' => null])) ?>"<?= $now === $k ? ' class="on" aria-current="true"' : '' ?>><?= $st[$k][0] ?> <em><?= $n[$k] ?></em></a><?php endforeach; ?></nav></div>
<div class="rows" id="db-rows" data-tb-scroll="rows"><?php foreach ($show as $x): [$w, $c, $g, $ic] = $st[$x['status']]; $on = $f && $f['name'] === $x['name']; ?><a class="lr<?= $on ? ' on' : '' ?>" data-tb-swap href="<?= h(sl_url(['show' => $x['name']])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><span class="gi <?= $g ?>"><i class="ic i-<?= $ic ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($title($x['name'])) ?></b><small class="mono"><?= h($x['name']) ?></small></span><span class="sl-pill <?= $c ?>"><?= $w ?></span></a><?php endforeach; ?>
<div class="none" data-dv-none<?= $show ? ' hidden' : '' ?>><i class="ic i-database" aria-hidden="true"></i><b>No change found</b></div></div></section>
<section class="pn scr dv-d" aria-label="Chosen change" data-tb-part="detail">
<?php if (!$f): ?><div class="none"><i class="ic i-database" aria-hidden="true"></i><b>No change chosen</b></div><?php else: [$w, $c] = $st[$f['status']]; $rec = $f['rec'] ?? []; $again = in_array($f['status'], ['applied', 'changed'], true); $act = 'dev_database.php?show=' . rawurlencode($f['name']); $nm = '<input type="hidden" name="name" value="' . h($f['name']) . '">'; ?>
<button type="button" class="tbtn tb-up" data-tb-list><i class="ic i-left" aria-hidden="true"></i>All changes</button>
<header><div><h2><?= h($title($f['name'])) ?></h2><small class="mono"><?= h($f['name']) ?></small></div><span class="sl-pill <?= $c ?>"><?= $w ?></span></header>
<?php if (!empty($rec['error']) && $f['status'] === 'failed'): ?><div class="note bad"><i class="ic i-alert" aria-hidden="true"></i><span><?= h(mb_strimwidth((string) $rec['error'], 0, 400, '…')) ?></span></div><?php endif; ?>
<div class="kv"><?php foreach ([['Steps', sl_num((int) $f['statements'])], ['Size', sl_dbBytes($f['bytes'])], ['New tables', $f['creates'] ? implode(', ', $f['creates']) : 'None'], ['Comes from', $f['source'] === 'repo' ? 'The code' : 'An upload'], ['Run', !empty($rec['applied_at']) ? sl_date($rec['applied_at'], 'j M Y H:i') : ($f['status'] === 'pending' ? 'Not yet' : 'Not written down')], ['By', trim((string) ($rec['who'] ?? ''))], ['Took', !empty($rec['duration_ms']) ? sl_num($rec['duration_ms'] / 1000, 1) . ' s' : ''], ['Marked because', ($rec['status'] ?? '') === 'marked' ? (string) $rec['note'] : ''], ['Not in the database', $f['missing'] ? implode(', ', $f['missing']) : '']] as [$l, $v]): if ($v === '') continue; ?><div><small><?= $l ?></small><b><?= h($v) ?></b></div><?php endforeach; ?></div>
<pre class="dv-code" tabindex="0" aria-label="SQL"><?= h($sql) ?></pre>
<?php if (in_array($f['status'], ['pending', 'failed'], true)): ?><form method="post" action="<?= h($act) ?>" class="dv-fm"<?= $ask('Run ' . $f['name'] . ' on ' . $d['db'] . '?') ?>><?= $csrf . $nm . $backup . $pass ?><input type="hidden" name="op" value="run"><button type="submit" class="tbtn pri wide"<?= $can ? '' : ' disabled' ?>><i class="ic i-play" aria-hidden="true"></i><?= $f['status'] === 'failed' ? 'Try again' : 'Run this one' ?></button></form><?php endif; ?>
<?php if ($f['status'] !== 'applied'): ?><form method="post" action="<?= h($act) ?>" class="dv-fm"><?= $csrf . $nm ?><input type="hidden" name="op" value="mark"><label class="fld">Why it counts as done<input name="reason" required maxlength="255" placeholder="Installed by the module"></label><button type="submit" class="tbtn wide"><i class="ic i-check" aria-hidden="true"></i>Write down as done</button></form><?php endif; ?>
<?php if ($again || $f['status'] === 'looks_applied'): ?><details class="dv-de"><summary class="lr"><span class="tx"><b><?= $again ? 'Run it again' : 'Run it anyway' ?></b></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><form method="post" action="<?= h($act) ?>" class="dv-fm"<?= $ask('Run ' . $f['name'] . ' on ' . $d['db'] . '?') ?>><?= $csrf . $nm . $backup . $pass ?><input type="hidden" name="op" value="run"><button type="submit" class="tbtn wide"<?= $can ? '' : ' disabled' ?>><i class="ic i-play" aria-hidden="true"></i>Run</button></form></details><?php endif; ?>
<?php if ($f['source'] === 'upload' && !$again): ?><form method="post" action="dev_database.php"<?= $ask('Delete this uploaded change?') ?>><?= $csrf . $nm ?><input type="hidden" name="op" value="delete"><button type="submit" class="tbtn bad wide"><i class="ic i-trash" aria-hidden="true"></i>Delete the upload</button></form><?php endif; ?>
<?php endif; ?></section>
<?php endif; ?>
</div></main>
