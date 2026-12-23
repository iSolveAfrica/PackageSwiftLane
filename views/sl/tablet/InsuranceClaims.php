<?php
/**
 * T-Claims: claims as a board, by how far they are, and the chosen claim in a side panel. GET q, id, new, track, exception, type.
 * $d = sl_insuranceClaimsData(). Writes go to ajax/sl/insurance_claim_ajax.php (op create, advance, reject, note) as on the phone.
 */
require_once __DIR__ . '/_freight.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/tablet/freight.js';
echo sl_ftCss();
if (empty($d['ready'])): ?>
<?= sl_tabletTop('Claims') ?>
<main class="tc"><section class="pn"><div class="none"><i class="ic i-shield" aria-hidden="true"></i><b>Claims are not set up</b><span>Ask an administrator to switch them on.</span></div></section></main>
<?php return; endif;
$can = !empty($d['canManage']);
$money = cdp_financeEnabled() && cdp_canViewMoney($user, 'dashboard');
$q = trim((string) ($_GET['q'] ?? ''));
$id = (int) ($_GET['id'] ?? 0);
if ($id && (int) ($d['c']['id'] ?? 0) !== $id) { $_GET['filter'] = 'all'; $d = sl_insuranceClaimsData($user, $core); unset($_GET['filter']); } // a closed claim
$c = $id && (int) ($d['c']['id'] ?? 0) === $id ? $d['c'] : null;
$bind = $q !== '' ? array_fill_keys([':a', ':b', ':c'], '%' . $q . '%') : [];
$list = fn(string $w, string $o) => sl_rows("SELECT * FROM cdb_insurance_claims WHERE $w" . ($bind ? ' AND (claim_no LIKE :a OR customer_name LIKE :b OR order_track LIKE :c)' : '') . " ORDER BY $o LIMIT 100", $bind);
$cols = [['New', $list("status = 'reported'", 'created_at DESC')], ['Checking', $list("status = 'reviewing'", 'created_at')], ['Approved', $list("status = 'approved'", 'created_at')], ['Closed', $list("status IN ('paid','rejected')", 'COALESCE(paid_at, updated_at, created_at) DESC')]];
$k = array_column($d['kpis'], null, 'l');
$none = fn(string $v) => $v === '—' ? 'None yet' : $v;
$tiles = [['shield', 'Insured parcels', $none($k['Insured shipments']['v']), 'note' => 'Of ' . str_replace(' shipments', '', $k['Insured shipments']['s'])]];
if ($money) $tiles[] = ['receipt', 'Cover paid in', $k['Premium income']['v'], 'note' => date('F') . ' so far'];
$tiles[] = $money ? ['send', 'Paid out', $d['paidYear'], 'note' => 'This year'] : ['alert', 'Open claims', $k['Open claims']['v'], 'note' => 'Not settled yet'];
$tiles[] = ['clock', 'Usual time to settle', $none($k['Average payout time']['v']), 'note' => $k['Average payout time']['v'] === '—' ? 'No claim paid so far' : $k['Average payout time']['s']];
if (!$money) $tiles[] = ['file', 'Claims this year', $k['Claims this year']['v'], 'note' => $k['Claims this year']['s'] === '—' ? '' : $k['Claims this year']['s']];
$pf = $d['prefill'];
if ($can) sl_phoneSheet('new', 'New claim', '<form class="v2-shb ft-form" data-sl-form action="ajax/sl/insurance_claim_ajax.php" method="post" enctype="multipart/form-data"><input type="hidden" name="op" value="create"><input type="hidden" name="exception_id" value="' . (int) $pf['exception'] . '">' . sl_ftField('Tracking number', 'order_track', $pf['track'], 'required autocomplete="off"') . '<div class="ft-two">' . sl_ftPick('What went wrong', 'type', ['damaged' => 'Damaged', 'lost' => 'Lost'], $pf['type']) . sl_ftField('Amount asked for', 'claim_amount', '', 'step="0.01" min="0.01" inputmode="decimal" required', 'number') . '</div><label class="fld"><span>What happened</span><textarea name="notes" rows="4"></textarea></label><label class="fld"><span>Photos and receipts</span><input type="file" name="documents[]" accept="image/jpeg,image/png,image/webp,application/pdf" multiple></label><button type="submit" class="tbtn pri wide">Open the claim</button></form>');
if ($c) {
    $live = !in_array($c['status'], ['paid', 'rejected'], true);
    ob_start(); ?><div class="v2-shb ft-form"><div class="rowx"><span class="sl-pill <?= h($c['pc']) ?>"><?= h($c['st']) ?></span><b class="push" style="font-size:22px;font-weight:600"><?= h($c['amt']) ?></b></div>
<div class="kv"><div><small>Customer</small><b><?= h($c['cust'] === '—' ? 'Not known' : $c['cust']) ?></b></div><div><small>Parcel</small><b><a class="mono ft-u" href="<?= h($c['trackHref']) ?>"><?= h($c['ship']) ?></a></b></div><div><small>What went wrong</small><b><?= h($c['type']) ?></b></div><div><small>Declared</small><b><?= h($c['decl']) ?></b></div><div><small>Insured</small><b><?= h($c['insured']) ?></b></div><div><small>Our offer</small><b><?= h($c['offer']) ?></b></div></div>
<?php if ($c['d'] !== ''): ?><p style="margin:0;white-space:pre-line"><?= h($c['d']) ?></p><?php endif; ?>
<?php if ($can && $live && $c['next'] !== ''): ?><form class="ft-form" data-sl-form data-sl-reload action="ajax/sl/insurance_claim_ajax.php" method="post"><input type="hidden" name="op" value="advance"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><?php if ($c['next'] === 'approved') echo sl_ftField('We will pay', 'offer_amount', (string) $c['offerVal'], 'step="0.01" min="0" inputmode="decimal"', 'number'); ?><button type="submit" class="tbtn pri wide"><?= ['reviewing' => 'Start checking', 'approved' => 'Approve', 'paid' => 'Mark as paid'][$c['next']] ?? h($c['nextLabel']) ?></button></form><?php endif; ?>
<?php if ($c['docs']): ?><div><?php foreach ($c['docs'] as $f): ?><a class="lr" href="<?= h($f['path'] ?? '') ?>" target="_blank" rel="noopener"><span class="gi plain"><i class="ic i-file" aria-hidden="true"></i></span><span class="tx"><b><?= h($f['name'] ?? 'File') ?></b></span></a><?php endforeach; ?></div><?php endif; ?>
<?php if ($c['timeline']): ?><div class="stp"><?php foreach ($c['timeline'] as $t): ?><div class="ok"><i><i class="ic ic-sm i-check" aria-hidden="true"></i></i><div><b><?= h($t['text'] ?? '') ?></b><small><?= h(trim(($t['by'] ?? '') . ' · ' . (!empty($t['at']) ? sl_ago($t['at']) : ''), ' ·')) ?></small></div></div><?php endforeach; ?></div><?php endif; ?>
<?php if ($can): ?><form class="ft-form" data-sl-form data-sl-reload action="ajax/sl/insurance_claim_ajax.php" method="post" enctype="multipart/form-data"><input type="hidden" name="op" value="note"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><label class="fld"><span>Add a note</span><textarea name="note" rows="3"></textarea></label><label class="fld"><span>Add photos or papers</span><input type="file" name="documents[]" accept="image/jpeg,image/png,image/webp,application/pdf" multiple></label><button type="submit" class="tbtn wide">Save the note</button></form>
<?php if ($live): ?><form class="ft-form" data-sl-form data-sl-reload action="ajax/sl/insurance_claim_ajax.php" method="post"><input type="hidden" name="op" value="reject"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><?= sl_ftField('Or refuse it, because', 'reason', '', 'required') ?><button type="submit" class="tbtn bad wide">Refuse the claim</button></form><?php endif; endif; ?></div><?php
    sl_phoneSheet('claim', $c['no'], ob_get_clean());
}
?>
<?= sl_tabletTop('Claims', $k['Open claims']['v'] . ' open · ' . str_replace(' claimed', ' asked for', $k['Open claims']['s']), '<form class="ft-find" method="get" action="' . h(sl_route('InsuranceClaims')) . '" role="search" data-tb-swap><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="' . h($q) . '" aria-label="Claim, name or parcel" placeholder="Claim, name or parcel" autocomplete="off" enterkeyhint="search"></label></form>' . ($can ? '<button type="button" class="tbtn pri" data-sheet="new" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>New claim</button>' : '')) ?>
<main class="tc fit"<?= $c ? ' data-ft-show="claim"' : ($can && $pf['open'] ? ' data-ft-show="new"' : '') ?>><?= sl_tabletTiles($tiles, true) ?>
<div class="ft-board" data-tb-part="board"><?php foreach ($cols as [$name, $xs]): ?><section class="ft-col" aria-label="<?= $name ?>"><header><h2><?= $name ?></h2><span><?= count($xs) ?></span></header><div data-tb-scroll="<?= $name ?>">
<?php foreach ($xs as $x): $what = trim(strtok((string) $x->notes, "\n") ?: ''); [$word, $cls] = ['reported' => ['New', 'transit'], 'reviewing' => $x->offer_amount !== null ? ['Offer ready', 'delivered'] : ['Being checked', 'pending'], 'approved' => ['Waiting to be paid', 'pending'], 'paid' => ['Paid', 'delivered'], 'rejected' => ['Refused', 'overdue']][$x->status]; ?><a class="ft-card" data-tb-swap data-ft-open="claim" href="<?= h(sl_url(['id' => (int) $x->id, 'new' => null, 'track' => null, 'exception' => null, 'type' => null, 'flash' => null])) ?>"><span class="rowx"><small class="mono"><?= h($x->claim_no) ?></small><small class="push"><?= h(sl_ago($x->status === 'paid' && $x->paid_at ? $x->paid_at : $x->created_at)) ?></small></span><b><?= h($what !== '' ? mb_strimwidth($what, 0, 60, '…') : ($x->type === 'lost' ? 'Parcel lost' : 'Parcel damaged')) ?></b><small><?= h(($x->customer_name ?: 'No name') . ' · ' . $x->order_track) ?></small><span class="rowx"><strong><?= h(sl_money($x->claim_amount)) ?></strong><span class="sl-pill <?= $cls ?> push"><?= $word ?></span></span></a><?php endforeach; ?>
<?php if (!$xs): ?><p class="ft-no">Nothing here</p><?php endif; ?></div></section><?php endforeach; ?></div></main>
