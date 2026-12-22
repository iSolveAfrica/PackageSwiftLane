<?php
/** M-DevMirror: live mirror on a phone. Same $d as the web DevMirror (sl_lmPageData). Writes: ajax/sl/dev_mirror_ajax.php (existing ops; owner only, password for connection, start, run and final copy). */
require_once CDP_ROOT . '/views/sl/data/dev_observe.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once CDP_ROOT . '/views/sl/data/dev_phone_more.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Menu';
$s = $d['state'];
$on = !empty($s['enabled']);
$own = !empty($d['owner']) && empty($d['demo']);
$ready = $s['database'] !== '';
$A = 'ajax/sl/dev_mirror_ajax.php';
$form = fn(string $op, string $fields, string $btn, string $cls = '') => '<div class="v2-shb ndp"><form class="mx-form" data-sl-form data-sl-reload action="' . $A . '" method="post"><input type="hidden" name="op" value="' . $op . '">' . $fields . '<button type="submit" class="mx-btn' . $cls . '">' . h($btn) . '</button></form></div>';
$run = null;
foreach ($d['runs'] as $r) if ($r['status'] !== 'running') { $run = $r; break; }
$st = fn(string $x) => ['ok' => ['Done', 'delivered'], 'running' => ['Running', 'transit'], 'failed' => ['Failed', 'overdue']][$x] ?? [ucfirst($x), 'pending'];
$who = fn(array $r) => ['cron' => 'on schedule', 'page' => 'after a page visit', 'manual' => 'by ' . (trim((string) $r['who']) ?: 'hand'), 'final' => 'final copy by ' . (trim((string) $r['who']) ?: 'hand')][$r['trigger_by']] ?? $r['trigger_by'];
$changed = fn(array $r) => (int) $r['inserted'] + (int) $r['updated'] + (int) $r['deleted'];
$acts = ['blocked' => ['Cannot copy', 'overdue'], 'live' => ['Only on live', 'pending'], 'mirror' => ['Follows live', 'delivered'], 'keep' => ['Staging keeps its own', 'plain'], 'here' => ['Only on staging', 'plain']];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-nd-dev.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-dev-more.css')) ?>">
<?= sl_phoneTop('Live mirror', '', ['back' => 'dev_more.php'], sl_phDevMore('Open the full page', '', array_values(array_filter([
    $own && $ready ? ['icon' => 'refresh', 'label' => 'Check the tables again', 'sub' => 'Reads live, changes nothing', 'attrs' => 'data-sl-action="' . $A . '" data-p-op="lm_plan" data-sl-reload data-sheet-close'] : null,
    $own && $ready ? ['icon' => 'trash', 'label' => 'Forget the live connection', 'bad' => true, 'attrs' => 'data-sheet="forget"'] : null,
])))) ?>
<main class="mx-body ndp">
<div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>One way only: live to staging. Live is never written to.</span></div>
<?php if (!empty($d['demo'])): ?><div class="mx-ban info"><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Demo mode: the live mirror is switched off.</span></div><?php endif; ?>
<?php if (!$d['canSeal'] && $own): ?><div class="mx-ban bad"><i class="ic ic-sm i-key" aria-hidden="true"></i><span>This server cannot store the live password safely yet. Set the app key on the server first.</span></div><?php endif; ?>
<?= sl_phdKv([
    ['refresh', 'Mirror', $on ? 'On' : 'Off'],
    ['clock', 'Last copy', $d['running'] ? 'Running now' : ($run ? sl_ago($run['started_at']) : 'No copy yet')],
    ['calendar', 'Every', !$on ? 'Not running' : ($d['cron'] ? '15 minutes' : '15 minutes, after staff open a page')],
    ['layers', 'Rows changed', $run ? sl_num($changed($run)) : 'No copy yet'],
    ['message', 'Customer messages', $d['hold'] ? 'Held' : 'Sent as usual'],
    ['database', 'Live database', $ready ? ($own ? $s['database'] : 'Connected') : 'Not connected'],
]) ?>
<?php if ($on && $s['stopAt']): ?><p class="mx-note">It stops by itself on <?= h(sl_date($s['stopAt'], 'j M Y H:i')) ?>.</p><?php elseif (!$on && $s['stopped']): ?><p class="mx-note"><?= h($s['stopped']) ?></p><?php endif; ?>
<?= sl_mxSec('Last run') ?>
<?php if (!$run): ?><section class="mx-card"><?= sl_mxEmpty('copy', 'No copy yet', $ready ? 'Start the mirror to copy live to staging.' : 'Connect to the live database first.') ?></section>
<?php else: $bk = (string) ($run['detail']['_backup']['file'] ?? ''); $tabs = array_filter($run['detail'], fn($k) => $k !== '_backup', ARRAY_FILTER_USE_KEY); $okRun = $run['status'] === 'ok'; ?>
<section class="mx-card"><ol class="mx-tl">
<li class="<?= $bk !== '' || !empty($s['firstBackup']) ? 'done' : '' ?>"><span class="mx-td"><i class="ic ic-sm i-archive" aria-hidden="true"></i></span><span><b>Back up staging</b><small><?= $bk !== '' ? 'Taken before this run' : (!empty($s['firstBackup']) ? 'Kept from before the first run' : 'No backup recorded') ?></small></span></li>
<li class="<?= $tabs ? 'done' : 'bad' ?>"><span class="mx-td"><i class="ic ic-sm i-eye" aria-hidden="true"></i></span><span><b>Read live</b><small><?= h(sl_num(count($tabs))) ?> <?= count($tabs) === 1 ? 'table' : 'tables' ?> had changes or notes</small></span></li>
<li class="<?= $okRun ? 'done' : 'bad' ?>"><span class="mx-td"><i class="ic ic-sm i-database" aria-hidden="true"></i></span><span><b>Write staging</b><small><?= h(sl_num($run['inserted'])) ?> added, <?= h(sl_num($run['updated'])) ?> changed, <?= h(sl_num($run['deleted'])) ?> removed<?= (int) $run['errors'] ? '. ' . h(sl_num($run['errors'])) . ((int) $run['errors'] === 1 ? ' table' : ' tables') . ' put back after an error' : '' ?></small></span></li>
<li class="<?= $d['hold'] ? 'done' : '' ?>"><span class="mx-td"><i class="ic ic-sm i-message" aria-hidden="true"></i></span><span><b>Hold messages</b><small><?= $d['hold'] ? 'Nothing goes from staging to live customers' : 'Not held now' ?></small></span></li>
</ol><?php if (!$okRun && $run['message']): ?><div class="ph-in"><p><?= h((string) $run['message']) ?></p></div><?php endif; ?></section>
<?php endif; ?>
<?php if ($own): ?>
<div class="mx-btns">
<?php if (!$ready): ?><button type="button" class="mx-btn" data-sheet="conn" aria-haspopup="dialog">Connect to live</button>
<?php else: ?>
<button type="button" class="mx-btn" data-sheet="run" aria-haspopup="dialog">Copy now</button>
<?php if ($on): ?><button type="button" class="mx-btn sec" data-sheet="off" aria-haspopup="dialog">Pause</button><?php else: ?><button type="button" class="mx-btn sec" data-sheet="on" aria-haspopup="dialog">Copy every 15 minutes</button><?php endif; ?>
<?php endif; ?>
</div>
<?php endif; ?>
<p class="mx-note">Only the owner can start or pause this.</p>
<?php $let = $own && !$on && $d['hold']; if ($own && ($ready || $let)): ?>
<section class="mx-card mx-list">
<?php if ($ready): ?><button type="button" class="mx-row ph-rb" data-sheet="conn" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-database" aria-hidden="true"></i></span><span class="mx-rm"><b>Live connection</b><small><?= h($s['username'] . ' on ' . $s['host']) ?>. Password <?= $s['hasPass'] ? 'saved' : 'not saved' ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<button type="button" class="mx-row ph-rb" data-sheet="final" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-flag" aria-hidden="true"></i></span><span class="mx-rm"><b>Final copy and stop</b><small>On the day staging becomes the live site</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<?php endif; ?><?php if ($let): ?><button type="button" class="mx-row ph-rb" data-sheet="release" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b>Let messages go out again</b><small>Customer messages are held</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button><?php endif; ?>
</section>
<?php endif; ?>
<?php if ($d['runs']): ?>
<?= sl_mxSec('Earlier runs') ?>
<section class="mx-card">
<?php foreach ($d['runs'] as $r): [$word, $cls] = $st($r['status']); $det = array_filter($r['detail'], fn($k) => $k !== '_backup', ARRAY_FILTER_USE_KEY); ?>
<details class="ph-more"><summary class="v2-chk ph-sum"><span style="min-width:0;flex:1"><b><?= h(sl_num($changed($r))) ?> rows changed</b><small><?= h(sl_ago($r['started_at']) . ', ' . $who($r)) ?></small></span><span class="sl-pill <?= $cls ?>"><?= h($word) ?></span><i class="ic ic-sm mx-ch i-down" aria-hidden="true"></i></summary>
<div class="ph-in"><?php if ($r['message']): ?><p><?= h((string) $r['message']) ?></p><?php endif; ?>
<?php foreach ($det as $t => $x): ?><span class="ph-mono"><?= h($t) ?>: <?= h(sl_num($x['ins'] ?? 0)) ?> added, <?= h(sl_num($x['upd'] ?? 0)) ?> changed, <?= h(sl_num($x['del'] ?? 0)) ?> removed<?= !empty($x['conflicts']) ? ', ' . h(sl_num($x['conflicts'])) . ' clash' : '' ?><?= ($x['error'] ?? '') !== '' ? '. Put back: ' . h($x['error']) : '' ?></span><?php endforeach; ?></div></details>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($d['plan']): ?>
<?= sl_mxSec('Tables') ?>
<p class="mx-note"><?= h(sl_num($d['counts']['mirror'] ?? 0)) ?> follow live, <?= h(sl_num(($d['counts']['keep'] ?? 0) + ($d['counts']['here'] ?? 0))) ?> stay staging's own. Checked <?= h(sl_ago($d['planAt'])) ?>.</p>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a table" placeholder="Find a table" data-mx-menu-q></label></div>
<?php foreach ($acts as $act => [$word, $cls]): $rows = array_filter($d['plan'], fn($p) => $p['action'] === $act); if (!$rows) continue; ksort($rows); ?>
<details class="mx-card ph-more" data-mx-menu-group<?= in_array($act, ['blocked', 'live'], true) ? ' open' : '' ?>><summary class="mx-row"><span class="mx-rm"><b><?= h($word) ?></b><small><?= count($rows) ?> <?= count($rows) === 1 ? 'table' : 'tables' ?></small></span><i class="ic ic-sm mx-ch i-down" aria-hidden="true"></i></summary><div class="mx-list">
<?php foreach ($rows as $t => $p): $to = $act === 'mirror' ? 'keep' : ($act === 'keep' ? (($s['tables'][$t] ?? '') === 'keep' ? 'default' : 'mirror') : ''); ?>
<div class="mx-row" data-mx-menu-item><span class="mx-rm"><b class="ph-mono" style="color:var(--ink)"><?= h($t) ?></b><small><?= h($p['why']) ?></small></span><?php if ($own && $to !== ''): ?><button type="button" class="nd-sb" data-sl-action="<?= $A ?>" data-p-op="lm_table" data-p-table="<?= h($t) ?>" data-p-to="<?= $to ?>" data-sl-reload aria-label="<?= h(($to === 'keep' ? 'Keep staging\'s ' : 'Follow live for ') . $t) ?>"><?= $to === 'keep' ? 'Keep staging\'s' : ($to === 'default' ? 'Back to normal' : 'Follow live') ?></button><?php endif; ?></div>
<?php endforeach; ?></div></details>
<?php endforeach; ?>
<?php endif; ?>
</main>
<?php
if ($own) {
    $f = fn(string $n, string $l, string $v, string $x = '') => '<label class="mx-f"><small>' . h($l) . '</small><input class="mx-in" name="' . $n . '" value="' . h($v) . '" autocapitalize="off" autocomplete="off" spellcheck="false" ' . $x . '></label>';
    sl_phoneSheet('conn', 'Live connection', $form('lm_save', '<p class="mx-note">The connection only reads. The password is locked away on this server and never shown again.</p>'
        . $f('host', 'Host', $s['host'] ?: 'localhost', 'required') . $f('port', 'Port', (string) (int) ($s['port'] ?: 3306), 'inputmode="numeric" required') . $f('database', 'Live database name', (string) $s['database'], 'required') . $f('username', 'Live database user', (string) $s['username'], 'required')
        . '<label class="mx-f"><small>Live database password</small><input class="mx-in" type="password" name="main_password" autocomplete="new-password"' . ($s['hasPass'] ? ' placeholder="Saved. Leave empty to keep it"' : '') . '></label>' . sl_phdPw(), 'Save and test'));
}
if ($own && $ready) {
    $first = empty($s['firstBackup']);
    $warn = '<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Staging\'s shipments, customers and payments are replaced with live\'s. Anything typed on staging in those tables is lost.</span></div>';
    $note = '<p class="mx-note">' . ($first ? 'A full backup of staging is taken first.' : 'The backup from before the first run is kept. This run takes no new one.') . ' Messages to customers are held.</p>';
    sl_phoneSheet('run', 'Copy live to staging?', $form('lm_run', $warn . $note . sl_phdPw(), $first ? 'Back up and copy' : 'Copy now', ' bad'));
    if (!$on) sl_phoneSheet('on', 'Copy every 15 minutes?', $form('lm_on', $warn . $note . '<label class="mx-f"><small>Stop by itself at (optional)</small><input class="mx-in" type="datetime-local" name="stop_at"></label>' . sl_phdPw(), 'Start', ' bad'));
    if ($on) sl_phoneSheet('off', 'Pause the live mirror?', '<div class="v2-shb ndp"><p class="mx-note">Staging stops following live. Messages to live\'s customers stay held until you let them go out.</p><button type="button" class="mx-btn bad" data-sl-action="' . $A . '" data-p-op="lm_off" data-sl-reload>Pause</button></div>');
    sl_phoneSheet('final', 'Final copy and stop?', $form('lm_final', $warn . '<p class="mx-note">Close the live site for changes first. The mirror switches itself off when this copy ends well.</p>' . sl_phdPw(), 'Copy and stop', ' bad'));
    sl_phoneSheet('forget', 'Forget the live connection?', '<div class="v2-shb ndp"><p class="mx-note">The saved password is removed and the mirror stops. To copy again you type the connection again.</p><button type="button" class="mx-btn bad" data-sl-action="' . $A . '" data-p-op="lm_forget" data-sl-reload>Forget it</button></div>');
}
if ($let) sl_phoneSheet('release', 'Let messages go out again?', $form('lm_release', '<p class="mx-note">Only do this when staging no longer holds live\'s customers. Real people get these messages.</p>' . sl_phdPw(), 'Let messages go out', ' bad'));
