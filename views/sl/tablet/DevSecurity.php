<?php
/** T-DevSec: the 93 controls beside the chosen one. $d = sl_engSecurityData(). A check is recorded through ajax/sl/dev_evidence_ajax.php (kind=control), which keeps every revision. */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Security';
$c = $d['counts'];
$today = date('Y-m-d');
$applies = max(1, count($d['controls']) - (int) $c['not_applicable']);
$kinds = ['gap' => ['Gap', 'overdue'], 'late' => ['Late', 'dispute'], 'work' => ['In progress', 'pending'], 'todo' => ['To look at', 'pending'], 'ready' => ['Ready', 'delivered'], 'na' => ['Not needed', 'plain']];
$of = function ($r) use ($today): string {
    if (!$r) return 'todo';
    if ($r->review_on && $r->review_on < $today) return 'late';
    return ['verified' => 'ready', 'not_applicable' => 'na', 'in_progress' => 'work'][$r->status] ?? 'gap';
};
$list = [];
$n = array_fill_keys(array_keys($kinds), 0);
foreach ($d['controls'] as $id => $t) { $k = $of($d['by'][$id] ?? null); $n[$k]++; $list[$id] = [$t, $k]; }
$now = isset($n[$_GET['st'] ?? '']) ? (string) $_GET['st'] : '';
$show = $now === '' ? $list : array_filter($list, fn($x) => $x[1] === $now);
$id = isset($list[$_GET['sel'] ?? '']) ? (string) $_GET['sel'] : (string) array_key_first($show ?: $list);
[$title, $kind] = $list[$id];
$r = $d['by'][$id] ?? null;
$old = array_values(array_filter($d['history'] ?? [], fn($x) => $x->record_key === $id && (!$r || (int) $x->id !== (int) $r->id)));
$words = ['open' => 'Gap, not started', 'in_progress' => 'In progress', 'verified' => 'Ready, checked', 'failed' => 'Gap, failed', 'not_applicable' => 'Not needed'];
$plain = ['Strict-Transport-Security' => 'Secure address only, always', 'X-Frame-Options' => 'Cannot be put in a frame', 'X-Content-Type-Options' => 'Files keep their kind', 'Content-Security-Policy' => 'Which scripts may run', 'Referrer-Policy' => 'Addresses stay private', 'Permissions-Policy' => 'Camera and place only here', 'Session cookie HttpOnly' => 'Scripts cannot read the sign-in', 'Session cookie Secure' => 'Sign-in only on a secure address', 'Session cookie SameSite' => 'Other sites cannot use the sign-in'];
$gaps = $c['open'] + $c['in_progress'] + $c['failed'];
if ($d['ready']) {
    $v = fn(string $k, string $e = '') => h((string) ($r->$k ?? $e));
    $o = '';
    foreach ($words as $k => $l) $o .= '<option value="' . $k . '"' . (($r->status ?? 'open') === $k ? ' selected' : '') . '>' . $l . '</option>';
    $s = '';
    foreach (['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $k => $l) $s .= '<option value="' . $k . '"' . (($r->severity ?? 'medium') === $k ? ' selected' : '') . '>' . $l . '</option>';
    sl_phoneSheet('ev', 'Record a check', '<form class="dv-sh" data-sl-form data-sl-reload action="ajax/sl/dev_evidence_ajax.php" method="post"><input type="hidden" name="kind" value="control"><input type="hidden" name="record_key" value="' . h($id) . '"><input type="hidden" name="title" value="' . h($title) . '"><div><b>' . h($title) . '</b><small>' . h($id) . '</small></div>'
        . '<div class="dv-two"><label class="fld">Result<select name="status">' . $o . '</select></label><label class="fld">How serious<select name="severity">' . $s . '</select></label></div>'
        . '<label class="fld">Who looks after it<input name="owner" required maxlength="120" value="' . $v('owner') . '"></label>'
        . '<div class="dv-two"><label class="fld">Looked at<input type="datetime-local" name="observed_at" required value="' . h(date('Y-m-d\TH:i')) . '"></label><label class="fld">Look again on<input type="date" name="review_on" required value="' . h(date('Y-m-d', strtotime('+90 days'))) . '"></label></div>'
        . '<label class="fld">Link to the proof (https)<input type="url" name="evidence_url" required maxlength="1000" pattern="https://.*" value="' . $v('evidence_url') . '" autocapitalize="off"></label><label class="fld">What you saw<textarea name="notes" required maxlength="12000">' . $v('notes') . '</textarea></label><button type="submit" class="tbtn pri wide">Save the check</button></form>');
}
$more = [['icon' => 'file', 'label' => 'ISO readiness', 'sub' => (int) $c['verified'] . ' of ' . $applies . ' checked', 'href' => sl_phDevCan('overview') ? 'iso_readiness.php' : 'security_center.php']];
?>
<?= sl_tabletTop('Security checks', 'ISO 27001 · ' . (int) $c['verified'] . ' of ' . $applies . ' controls ready', sl_phoneMore($more) . (sl_phoneMayOpen('backup.php') ? '<a class="tbtn" href="backup.php"><i class="ic i-cloud" aria-hidden="true"></i>Back up now</a>' : '')) ?>
<main class="tc fit">
<?= sl_tdvTabs('security', 'iso') ?>
<?php if (!$d['ready']): ?><div class="note"><i class="ic i-alert" aria-hidden="true"></i><span>Checks cannot be recorded yet. Run the change 2026_11_29_dev_evidence first.</span></div><?php endif; ?>
<?= sl_tabletTiles([['check', 'Ready', floor(100 * $c['verified'] / $applies) . '%', 'note' => (int) $c['verified'] . ' checked with proof'], ['eye', 'To look at', (string) $n['todo'], 'note' => 'of ' . count($list) . ' controls', 'tone' => $n['todo'] ? 'wn' : ''], ['alert', 'Open gaps', (string) $gaps, 'note' => $gaps ? 'Need work' : 'None recorded', 'tone' => $gaps ? 'dn' : ''], ['clock', 'Look is late', (string) (int) $c['expired'], 'note' => $c['expired'] ? 'Look again' : 'None late']], true) ?>
<div class="sp2">
<section class="pn tl" aria-label="Controls" data-tb-part="list"><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a control" placeholder="Control or number" autocomplete="off" data-dv-find="#sc-rows"></label><nav class="chips" aria-label="Which controls"><a data-tb-swap href="<?= h(sl_url(['st' => null, 'sel' => null])) ?>"<?= $now === '' ? ' class="on" aria-current="true"' : '' ?>>All <em><?= count($list) ?></em></a><?php foreach ($kinds as $k => [$l]): if (!$n[$k]) continue; ?><a data-tb-swap href="<?= h(sl_url(['st' => $k, 'sel' => null])) ?>"<?= $now === $k ? ' class="on" aria-current="true"' : '' ?>><?= $l ?> <em><?= $n[$k] ?></em></a><?php endforeach; ?></nav></div>
<div class="rows" id="sc-rows" data-tb-scroll="rows"><?php foreach ($show as $k => [$t, $s]): $on = $k === $id; ?><a class="lr<?= $on ? ' on' : '' ?>" data-tb-swap href="<?= h(sl_url(['sel' => $k])) ?>"<?= $on ? ' aria-current="true"' : '' ?>><span class="tx"><b><?= h($t) ?></b><small><?= h($k . (isset($d['by'][$k]) ? ' · ' . $d['by'][$k]->owner : '')) ?></small></span><span class="sl-pill <?= $kinds[$s][1] ?>"><?= $kinds[$s][0] ?></span></a><?php endforeach; ?>
<div class="none" data-dv-none<?= $show ? ' hidden' : '' ?>><i class="ic i-shield" aria-hidden="true"></i><b>No control found</b></div></div></section>
<section class="pn scr dv-d" aria-label="Chosen control" data-tb-part="detail">
<button type="button" class="tbtn tb-up" data-tb-list><i class="ic i-left" aria-hidden="true"></i>All controls</button>
<header><div><h2><?= h($title) ?></h2><small><?= h($id . ($r ? ' · ' . $r->owner : ' · nobody yet')) ?></small></div><?php if ($d['ready']): ?><button type="button" class="tbtn pri" data-sheet="ev" aria-haspopup="dialog">Record a check</button><?php endif; ?></header>
<?php if ($r && (string) $r->notes !== ''): ?><p><?= nl2br(h($r->notes)) ?></p><?php endif; ?>
<div class="kv c3"><div><small>State</small><b><?= $r ? $kinds[$kind][0] : 'Not looked at yet' ?></b></div><div><small>Last look</small><b><?= $r ? h(sl_date($r->observed_at, 'j M Y')) : '—' ?></b></div><div><small>Next look</small><b><?= $r && $r->review_on ? h(sl_date($r->review_on, 'j M Y')) : '—' ?></b></div></div>
<h3>Proof</h3>
<?php if ($r): ?><a class="lr" href="<?= h($r->evidence_url) ?>" target="_blank" rel="noopener noreferrer"><span class="gi"><i class="ic i-file" aria-hidden="true"></i></span><span class="tx"><b><?= h((string) (parse_url((string) $r->evidence_url, PHP_URL_HOST) ?: 'Open the proof')) ?></b><small>Recorded <?= h(sl_date($r->recorded_at, 'j M Y H:i')) ?></small></span><i class="ic ic-sm i-ext" aria-hidden="true"></i></a><?php else: ?><div class="dv-em">No proof recorded</div><?php endif; ?>
<?php if ($old): ?><h3>Earlier checks</h3><div class="kv c1"><?php foreach (array_slice($old, 0, 12) as $x): ?><div><small><?= h(sl_date($x->observed_at, 'j F Y') . ' · ' . $x->owner) ?></small><b><?= h($words[$x->status] ?? $x->status) ?></b></div><?php endforeach; ?></div><?php endif; ?>
<h3>What the web app answers now</h3>
<div class="kv"><div><small>Secure address</small><b class="<?= $d['https']['request'] ? 'up' : 'dn' ?>"><?= $d['https']['request'] ? 'On' : 'Off' ?></b></div><?php foreach ($d['headers'] as $x): ?><div><small><?= h($plain[$x['name']] ?? $x['name']) ?></small><b class="<?= $x['status'] === 'set' ? 'up' : ($x['status'] === 'https' ? '' : 'dn') ?>"><?= $x['status'] === 'set' ? 'On' : ($x['status'] === 'https' ? 'Only with a secure address' : 'Missing') ?></b></div><?php endforeach; ?><div><small>Backups on this server</small><b><?= (int) $d['backup']['count'] ?></b></div><div><small>Latest backup</small><b><?= $d['backup']['latest_at'] ? h(date('j M Y H:i', (int) $d['backup']['latest_at'])) : 'None found' ?></b></div></div>
</section></div></main>
