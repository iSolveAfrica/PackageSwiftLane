<?php
/**
 * M-ExDetail: one cargo exception. $d['x'] = sl_wpException() (views/sl/data/wh_phone.php). Changes use
 * ajax/sl/cargo_exception_ajax.php (status, assign, note, arrived), which needs manage_freight.
 */
require_once __DIR__ . '/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
$x = $d['x'];
if (!$x): ?>
<?= sl_eTop('Exception', '', 'my_queue.php') ?><main class="mx-body"><?= sl_phoneState('alert', 'This exception is not here', 'It does not exist, or it belongs to another branch.', [['All exceptions', sl_route('CargoExceptions')]]) ?></main>
<?php return; endif;
$e = $x['e']; $EP = 'ajax/sl/cargo_exception_ajax.php'; $L = $x['load'];
$n = count($x['parcels']); $pieces = (int) $e->pieces_expected;
$hid = '<input type="hidden" name="id" value="' . $x['id'] . '">';
$act = $x['canManage'];
$sea = ($x['target']['mod'] ?? '') === 'sea';
$tl = [];
foreach ($x['notes'] as $t) $tl[] = [strtotime(substr($t['s'], 0, 12)) ?: strtotime((string) $e->created_at), strpos($t['t'], 'Status') === 0 ? 'refresh' : (strpos($t['t'], 'Assigned') === 0 ? 'user' : 'file'), $t['t'], $t['s']];
$tl[] = [strtotime((string) $e->created_at), 'alert', $x['type'] . ' reported', sl_date($e->created_at, 'M j H:i') . (trim((string) $e->maker) !== '' ? ' · ' . $e->maker : '')];
foreach ($x['track'] as $t) $tl[] = [strtotime((string) $t->t_date), $sea ? 'ship' : sl_eEvIcon(sl_statusLabel($t->status_courier)), sl_eSt(sl_statusLabel($t->status_courier)), implode(' · ', array_filter([sl_date($t->t_date, 'M j H:i'), (string) $t->comments]))];
usort($tl, fn($a, $b) => $b[0] <=> $a[0]); // newest first; notes keep their order inside the same minute
?>
<?= sl_eTop($x['type'], $e->entity_ref . ' · ' . sl_date($e->created_at, 'D j M'), sl_route('CargoExceptions'), [$x['target'] && $x['target']['kind'] === 'parcel' ? ['icon' => 'route', 'label' => 'Custody trail', 'href' => 'custody.php?id=' . $x['target']['id'] . '&t=' . $x['target']['mod']] : null, ['icon' => 'alert', 'label' => 'All exceptions', 'href' => sl_route('CargoExceptions')]]) ?>
<?= sl_wmCss() ?>
<main class="mx-body">
<section class="mx-k c2">
<?= sl_eKpi('clock', $x['open'] ? 'Held for' : 'Took', $x['held'], ['note' => $x['open'] ? ucfirst((string) $e->severity) . ' priority' : 'until ' . sl_date($e->resolved_at, 'M j, H:i'), 'tone' => $x['open'] && in_array($e->severity, ['urgent', 'high'], true) ? 'warn' : '']) ?>
<?php if ($pieces): ?><?= sl_eKpi('box', 'Pieces', (int) $e->pieces_arrived . ' of ' . $pieces, ['note' => max(0, $pieces - (int) $e->pieces_arrived) . ' still to come', 'tone' => (int) $e->pieces_arrived < $pieces ? 'warn' : '']) ?><?php else: ?><?= sl_eKpi('box', 'Parcels', sl_num($n), ['note' => $n ? ($L ? 'in ' . $L['code'] : 'on this record') : 'none linked']) ?><?php endif; ?>
</section>
<div class="mx-sec"><h2>What happened</h2><span class="sl-pill <?= h($x['pc']) ?>"><?= h($x['st']) ?></span></div>
<section class="mx-card mx-intro"><b><?= h($e->title) ?></b><?php if ($x['first'] !== ''): ?><p><?= h($x['first']) ?></p><?php endif; ?></section>
<section class="mx-card"><ol class="mx-tl"><?php foreach ($tl as $i => [, $ic, $t, $s]): ?><li class="<?= $i === 0 && $x['open'] ? 'cur' : 'done' ?>"><span class="mx-td"><i class="ic ic-sm i-<?= h($ic) ?>" aria-hidden="true"></i></span><div><b><?= h($t) ?></b><small><?= h($s) ?></small></div></li><?php endforeach; ?></ol></section>
<?php if ($x['photos']): ?><?= sl_mxSec('Photos') ?><div class="wp-ph"><?php foreach ($x['photos'] as $i => $p): ?><a href="<?= h($p) ?>" target="_blank" rel="noopener"><img src="<?= h($p) ?>" alt="Photo <?= $i + 1 ?> of <?= h($e->entity_ref) ?>" loading="lazy"></a><?php endforeach; ?></div><?php endif; ?>
<?php if ($x['parcels']): ?>
<?= sl_mxSec($n === 1 ? 'The parcel' : 'Parcels', $L ? $L['code'] : '', $L ? $L['href'] : '') ?>
<section class="mx-card mx-list"><?php foreach (array_slice($x['parcels'], 0, 12) as $p): ?><?= sl_mxRow($sea ? 'ship' : 'plane', $p['id'], $p['sub'], '<span class="sl-pill ' . h($p['cls']) . '">' . h($p['pill']) . '</span>', $p['href']) ?><?php endforeach; ?></section>
<?php if ($n > 12 && $L): ?><p class="mx-note">Showing 12 of <?= $n ?>. The consolidation has the full list.</p><?php endif; ?>
<?php endif; ?>
<section class="mx-card mx-kv"><?= sl_eKv('user', 'Owner', h(trim((string) $e->owner) ?: 'Nobody yet')) ?><?= sl_eKv('bell', 'Tell the customer', (int) $e->notify_customer ? 'Yes' : 'No') ?><?php if ((int) $e->claim_id): ?><?= sl_eKv('shield', 'Insurance claim', 'Opened') ?><?php endif; ?><?php if (!$x['open'] && trim((string) $e->fixer) !== ''): ?><?= sl_eKv('check', 'Resolved by', h($e->fixer)) ?><?php endif; ?></section>
<?php if ($act): ?>
<div class="mx-btns">
<?php if ($x['open']): ?>
<button type="button" class="mx-btn" data-sl-action="<?= $EP ?>" data-p-op="status" data-p-status="resolved" data-p-id="<?= $x['id'] ?>" data-sl-reload><i class="ic ic-sm i-check" aria-hidden="true"></i>Mark it resolved</button>
<?php if ($e->type === 'partial' && $pieces > (int) $e->pieces_arrived): ?><button type="button" class="mx-btn sec" data-sl-action="<?= $EP ?>" data-p-op="arrived" data-p-n="1" data-p-id="<?= $x['id'] ?>" data-sl-reload>One more piece arrived</button><?php endif; ?>
<button type="button" class="mx-btn sec" data-sheet="own" aria-haspopup="dialog">Give it to somebody</button>
<?php else: ?><button type="button" class="mx-btn sec" data-sl-action="<?= $EP ?>" data-p-op="status" data-p-status="open" data-p-id="<?= $x['id'] ?>" data-sl-reload>Open it again</button><?php endif; ?>
<button type="button" class="mx-btn sec" data-sheet="note" aria-haspopup="dialog">Add a note</button>
</div>
<?php
$o = '<option value="">Choose a person</option>';
foreach ($x['staff'] as $s) $o .= '<option value="' . (int) $s['id'] . '"' . ((int) $s['id'] === (int) $e->owner_id ? ' selected' : '') . '>' . h($s['label']) . '</option>';
sl_phoneSheet('own', 'Who takes care of it', '<form class="v2-shb e-form" data-sl-form data-sl-reload action="' . $EP . '" method="post"><input type="hidden" name="op" value="assign">' . $hid . sl_eSel('Person', 'owner_id', $o, true) . '<div class="mx-btns"><button type="submit" class="mx-btn">Give it to them</button></div></form>');
sl_phoneSheet('note', 'Add a note', '<form class="v2-shb e-form" data-sl-form data-sl-reload action="' . $EP . '" method="post"><input type="hidden" name="op" value="note">' . $hid . '<label class="mx-f"><small>What happened</small><textarea class="mx-in area" name="note" rows="4" maxlength="2000" required style="width:100%;font-size:16px;padding:12px 14px"></textarea></label><div class="mx-btns"><button type="submit" class="mx-btn">Save the note</button></div></form>');
?>
<p class="mx-note">Notes are for staff. Changing the status here does not message a customer.</p>
<?php else: ?><p class="mx-note">You can read this record. Changing it needs the right to manage freight.</p><?php endif; ?>
</main>
