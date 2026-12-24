<?php
/**
 * One parcel of the customer, beside their list: route, journey, what is inside, papers and payment.
 * Expects $key: 'a' (air shipment) or 'p' (sea package) and the order id. The data functions only give a customer their own.
 */
require_once CDP_ROOT . '/views/sl/data/shipments.php';
require_once CDP_ROOT . '/views/sl/data/packages.php';
$list = $d;
$p = null;
$pid = (int) substr($key, 1);
if ($key !== '' && $key[0] === 'a' && $pid) {
    $d = sl_shipmentDetailData($user, $core, $pid);
    if (empty($d['missing'])) {
        include CDP_ROOT . '/views/sl/phone/_cparcel_air.php';
        $p += ['ready' => $ready && !$done, 'done' => $done, 'digits' => '', 'unpaid' => !empty($d['canPay']), 'total' => (string) $d['total'],
            'lines' => array_merge(array_map(fn($c) => [$c['l'], sl_moneyDue($c['v'])], (array) ($d['ch']['charges'] ?? [])), (float) ($d['ch']['discount'] ?? 0) > 0 ? [['Discount', '−' . sl_moneyDue($d['ch']['discount'])]] : []),
            'journey' => sl_route('ShipmentDetail', ['id' => $pid, 'journey' => 1]), 'payState' => (string) $d['pay'], 'print' => array_filter($acts, fn($a) => in_array($a[0], ['Label', 'Invoice'], true)), 'bill' => array_values(array_filter($acts, fn($a) => $a[0] === 'Bill changed'))[0][2] ?? ''];
    }
} elseif ($key !== '' && $key[0] === 'p' && $pid && $user->cdp_hasPermission(['view_package_details', 'view_package_list'])) {
    $d = sl_packageDetailData($user, $core, $pid);
    if ($d) {
        include CDP_ROOT . '/views/sl/phone/_cparcel_sea.php';
        $o = $d['owner'];
        $changed = '';
        if (cdp_financeEnabled()) { require_once CDP_ROOT . '/views/sl/data/bill_change.php'; if (!empty(sl_billChangeData((int) $_SESSION['userid'], $pid, 'sea')['change'])) $changed = 'bill_change.php?id=' . $pid . '&t=sea'; }
        $p = ['trk' => (string) $d['trk'], 'st' => (string) $d['st'], 'mode' => 'Sea', 'pct' => $pct, 'eta' => (string) $d['eta'], 'steps' => $steps, 'step' => $stage - 1, 'events' => $events, 'weight' => (string) $d['weight'],
            'items' => array_map(fn($b) => ['qty' => (float) $b['qty'] == (int) $b['qty'] ? (int) $b['qty'] : $b['qty'], 'desc' => $b['what'] !== '' ? $b['what'] : 'Box ' . (int) $b['n'], 'w' => $b['w'], 'val' => $b['declared'], 'dims' => $b['dims']], (array) $d['boxes']),
            'kv' => [['Deliver to', trim(($o['name'] ?? '') . ($d['deliverTo'] !== '—' ? ' · ' . $d['deliverTo'] : ($hub !== '' && $hub !== '—' ? ' · ' . $hub : '')))], ['Supplier', $d['supplier']], ['Postal tracking', $d['postal']], ['Carrier', $d['courier'], $d['courier'] !== '—' ? cdp_carrierMark((int) $d['courierId'], $d['courier'], 'xs') : ''], ['Purchase price', sl_caNum($d['price']) > 0 ? $d['price'] : ''], ['Registered', $d['registered']], ['Container', !empty($d['con']) ? $d['con']['code'] . ' · ' . sl_eSt($d['con']['st']) : '']],
            'files' => array_map(fn($f) => ['name' => $f['name'], 'url' => $f['url'], 'img' => (bool) preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $f['url'])], (array) $d['files']),
            'pay' => [['Method', $d['method']], ['Paid on', $d['paidOn']]], 'payLink' => $unpaid ? 'add_payment_gateways_package.php?id_order=' . $pid : '', 'code' => !empty($code['verified']) ? 'verified' : ($done ? 'done' : ($ready ? 'ready' : '')), 'driver' => null,
            'getHref' => $ready && !$done ? 'get_parcel.php?id=' . $pid . '&t=sea' : '', 'publicUrl' => sl_route('PublicTracking') . '?order_track=' . rawurlencode((string) $d['trk']), 'deliverHref' => !$done ? $deliverHref : '', 'dangerous' => false,
            'ready' => $ready && !$done, 'done' => $done, 'digits' => $digits, 'unpaid' => $unpaid, 'total' => (string) $d['total'], 'lines' => array_values(array_filter($d['charges'], fn($c) => abs(sl_caNum($c[1])) > 0)), 'journey' => $journey, 'payState' => (string) $d['pay'],
            'print' => array_filter([!empty($d['can']['label']) ? ['Label', 'i-print', 'print_label_package.php?id=' . $pid] : null, !empty($d['can']['print']) ? ['Invoice', 'i-receipt', 'print_invoice_package.php?id=' . $pid] : null]), 'bill' => $changed];
    }
}
if ($p && !cdp_financeEnabled()) { $p['payLink'] = $p['bill'] = ''; $p['print'] = array_filter($p['print'], fn($a) => $a[0] !== 'Invoice'); } // nothing to pay when finance is switched off
$parcel = $d;
$d = $list;
if (!$p): ?>
<section class="pn scr" aria-label="Parcel" data-tb-part="detail"><div class="none" style="flex:1"><i class="ic i-box" aria-hidden="true"></i><b><?= $key !== '' ? 'Parcel not found' : 'No parcel chosen' ?></b><?php if ($key !== ''): ?><span>It may have been removed</span><?php endif; ?></div></section>
<?php return; endif;
$names = array_values(array_filter(array_map(fn($i) => trim((string) $i['desc']), $p['items'])));
$title = $names ? ucfirst(mb_strimwidth($names[0], 0, 60, '…')) . (count($names) > 1 ? ' and ' . (count($names) - 1) . ' more' : '') : $p['trk'];
$pill = $p['done'] || $p['ready'] ? 'delivered' : (($p['stCls'] ?? '') === 'bad' ? 'overdue' : (preg_match('/transit|route|distribution|customs|request/i', $p['st']) ? 'transit' : 'pending'));
$eta = $p['eta'] !== '' && $p['eta'] !== 'Not set' ? $p['eta'] : '';
$head = $p['done'] ? 'With you' : ($p['ready'] ? 'Ready to collect' : ($eta !== '' ? 'Expected ' . $eta : sl_eSt($p['st'])));
$live = sl_route('LiveTracking') . '?q=' . rawurlencode($p['trk']);
$main = $p['ready'] ? ['Get my parcel', $p['getHref']] : ($p['payLink'] !== '' ? ['Pay ' . (!empty($parcel['charge']) ? sl_moneyDue((float) $parcel['charge']) : $p['total']), $p['payLink']] : ($p['done'] ? ['Full journey', $p['journey'], 'data-tb-pane'] : ['Track live', $live]));
$at = (int) $p['step'];
if ($p['ready']) foreach ((array) $p['steps'] as $i => $l) if (stripos($l, 'ready') !== false) $at = max($at, $i); // the status can be ahead of the recorded step
$todo = $p['done'] ? [] : array_slice((array) $p['steps'], $at + 1);
$wrong = 'support.php?q=' . rawurlencode('Help with ' . $p['trk']);
$cut = function (string $s): array { // "Dec 22, 2026 14:05 · Accra · note": the time goes to the right
    $x = explode(' · ', $s, 2);
    return preg_match('/\d/', $x[0]) ? [preg_replace('/, ' . date('Y') . '/', '', $x[0]), $x[1] ?? ''] : ['', $s];
};
// the same place on the map as on the Track screen: a parcel leaves New York only when its status says so
$gone = sl_stageOf((int) ($parcel['statusId'] ?? $parcel['raw'] ?? 0));
$frac = $p['done'] || $p['ready'] || $gone >= 4 ? 1.0 : ($gone <= 2 ? ($gone === 2 ? .08 : .03) : max(.12, min(.94, $p['pct'] / 100)));
$tabs = ['way' => 'Journey', 'in' => 'Inside', 'doc' => 'Papers'];
if (cdp_financeEnabled()) $tabs['pay'] = 'Payment';
?>
<section class="pn scr" aria-label="Parcel" data-tb-part="detail">
<div class="cu-hd"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><?= sl_cuArt($title) ?><div style="flex:1;min-width:0"><h2><?= h($title) ?></h2><div class="cu-mu" style="margin-top:4px"><?php if ($title !== $p['trk']): ?><span class="mono"><?= h($p['trk']) ?></span> · <?php endif; ?><?= h($p['mode']) ?> · <?= h($p['weight']) ?></div></div><a class="tbtn cu-ls <?= $p['payLink'] !== '' && !$p['ready'] ? 'gold' : 'pri' ?>" href="<?= h($main[1]) ?>" <?= $main[2] ?? '' ?>><?= h($main[0]) ?></a><span class="sl-pill <?= $pill ?> cu-pt"><?= h(sl_eSt($p['st'])) ?></span></div>
<div class="cu-pt" style="padding:0 20px 16px"><a class="tbtn wide <?= $p['payLink'] !== '' && !$p['ready'] ? 'gold' : 'pri' ?>" href="<?= h($main[1]) ?>" <?= $main[2] ?? '' ?>><?= h($main[0]) ?></a></div>
<?php $pn = ''; foreach ($p['kv'] as $kv) if ($kv[0] === 'Postal tracking') $pn = (string) $kv[1]; if (!in_array($pn, ['', '—'], true)): ?><div style="padding:0 20px 16px"><?= sl_postalRow($pn) ?></div><?php endif; ?>
<?= sl_cuMap($p['mode'], $frac, ['wd' => [760, 212, [50, 180, 58, 180]], 'up' => [440, 230, [52, 70, 62, 70]], 'nw' => [225, 190, [40, 40, 48, 44]]], 'Route of ' . $title, 'cu-mp') ?>
<div class="cu-sgp"><div class="cu-sg" data-tb-tabs role="group" aria-label="About this parcel"><?php foreach ($tabs as $k => $l): ?><button type="button" aria-controls="pc-<?= $k ?>" aria-pressed="<?= $k === 'way' ? 'true' : 'false' ?>"<?= $k === 'way' ? ' class="on"' : '' ?>><?= $l ?></button><?php endforeach; ?></div></div>
<div class="cu-bdy" id="pc-way"><div><div class="rowx" style="margin-bottom:18px"><b style="font-size:19px;font-weight:600;letter-spacing:-.01em"><?= h($head) ?></b><span class="sl-pill <?= $pill ?> push cu-ls"><?= h(sl_eSt($p['st'])) ?></span></div>
<div class="stp">
<?php $ev = array_reverse((array) $p['events']); foreach ($ev as $i => $e): $now = $i === count($ev) - 1 && !$p['done']; [$when, $sub] = $cut((string) $e['s']); ?><div class="<?= $now ? 'now' : 'ok' ?>"><i><i class="ic ic-sm i-<?= $now ? h(sl_eEvIcon($e['t'])) : 'check' ?>" aria-hidden="true"></i></i><div><b><?= h(sl_eSt((string) $e['t'])) ?></b><?php if ($sub !== ''): ?><small><?= h($sub) ?></small><?php endif; ?></div><small><?= h($when) ?></small></div>
<?php endforeach; ?>
<?php if (!$ev): ?><div class="now"><i><i class="ic ic-sm i-<?= h(sl_eEvIcon($p['st'])) ?>" aria-hidden="true"></i></i><div><b><?= h(sl_eSt($p['st'])) ?></b></div><small></small></div><?php endif; ?>
<?php foreach ($todo as $i => $l): ?><div><i><i class="ic ic-sm i-<?= h(sl_eEvIcon($l)) ?>" aria-hidden="true"></i></i><div><b><?= h($l) ?></b></div><small><?= $i === count($todo) - 1 && $eta !== '' ? h($eta) : '' ?></small></div><?php endforeach; ?>
</div></div>
<div class="cu-side">
<div class="cu-bx"><h3>Pickup code</h3><?php if ($p['code'] === 'verified' || $p['code'] === 'done'): ?><small class="cu-mu">Used. This parcel was handed over.</small><?php elseif ($p['digits'] !== ''): ?><div class="cu-code" aria-label="Pickup code <?= h(implode(' ', str_split($p['digits']))) ?>"><?php foreach (str_split($p['digits']) as $c): ?><b><?= h($c) ?></b><?php endforeach; ?></div><small class="cu-mu" style="display:block;margin-top:8px">Show it with your ID</small><?php elseif ($p['code'] === 'ready'): ?><div class="rowx"><small class="cu-mu" style="flex:1">Show it with your ID</small><a class="tbtn" style="min-height:44px;padding:0 14px" href="<?= h(sl_route('PickupCodes', ['sel' => $key])) ?>"><i class="ic i-key" aria-hidden="true"></i>Show code</a></div><?php else: ?><b class="mono" style="font-size:22px;letter-spacing:.12em" aria-hidden="true">- - -</b><small class="cu-mu" style="display:block"><?= $p['ready'] ? 'Not sent yet. Ask the office for it.' : 'We send it when the parcel is ready' ?></small><?php endif; ?></div>
<?php if (!empty($p['driver'])): $dr = $p['driver']; ?><div class="cu-bx rowx"><span class="av" aria-hidden="true"><?= h($dr['ini']) ?></span><span class="tx"><b><?= h($dr['name']) ?></b><small>Brings this parcel</small></span><?php if ($dr['phone'] !== ''): ?><a class="mx-ib" href="tel:<?= h(preg_replace('/[^0-9+]/', '', $dr['phone'])) ?>" aria-label="Call <?= h($dr['name']) ?>"><i class="ic i-phone" aria-hidden="true"></i></a><?php endif; ?></div><?php endif; ?>
<?php if ($p['deliverHref'] !== ''): ?><a class="tbtn wide" href="<?= h($p['deliverHref']) ?>" data-tb-pane><i class="ic i-truck" aria-hidden="true"></i>Bring it to my door</a><?php endif; ?>
<a class="tbtn wide" href="<?= h($p['journey']) ?>" data-tb-pane><i class="ic i-route" aria-hidden="true"></i>Full journey</a>
<a class="tbtn wide" href="<?= h($wrong) ?>"><i class="ic i-flag" aria-hidden="true"></i>Something looks wrong</a>
</div></div>
<div class="cu-one" id="pc-in" hidden>
<?php if ($p['items']): ?><table class="tbl"><thead><tr><th style="padding-left:0">Item</th><th class="n">Qty</th><th class="n">Weight</th><th class="n" style="padding-right:0">Value</th></tr></thead><tbody><?php foreach ($p['items'] as $i): ?><tr><td style="padding-left:0"><b style="font-weight:500"><?= h($i['desc']) ?></b><?php if (!empty($i['dims'])): ?><small class="cu-mu" style="display:block"><?= h($i['dims']) ?></small><?php endif; ?></td><td class="n"><?= h((string) $i['qty']) ?></td><td class="n"><?= h($i['w']) ?></td><td class="n" style="padding-right:0"><?= h($i['val']) ?></td></tr><?php endforeach; ?></tbody></table><?php else: ?><div class="none"><i class="ic i-box" aria-hidden="true"></i><b>Nothing listed yet</b><span>The warehouse lists what is inside when it arrives</span></div><?php endif; ?>
<?php $pics = array_values(array_filter($p['files'], fn($f) => !empty($f['img']))); if ($pics): ?><div class="ph" style="min-height:30px"><h2>Photos</h2></div><div class="pics"><?php foreach (array_slice($pics, 0, 8) as $f): ?><a href="<?= h(preg_match('#^(?:https?:|/)#i', (string) $f['url']) ? $f['url'] : cdp_asset($f['url'])) ?>" target="_blank" rel="noopener" aria-label="<?= h($f['name']) ?>"><img src="<?= h(preg_match('#^(?:https?:|/)#i', (string) $f['url']) ? $f['url'] : cdp_asset($f['url'])) ?>" alt="" loading="lazy"></a><?php endforeach; ?></div><?php endif; ?>
<div class="kv"><?php foreach ($p['kv'] as $kv): if (in_array(trim((string) $kv[1]), ['', '—', 'Not set'], true)) continue; ?><div><small><?= h($kv[0]) ?></small><b<?= !empty($kv[2]) ? ' class="sl-carmark"' : '' ?>><?= ($kv[2] ?? '') . h($kv[1]) ?></b></div><?php endforeach; ?><div><small>Dangerous goods</small><b><?= !empty($parcel['dangerous']) ? 'Yes' . (($parcel['dgTags'] ?? '') !== '' ? ': ' . h($parcel['dgTags']) : '') : 'None' ?></b></div></div>
</div>
<div class="cu-one" id="pc-doc" style="gap:0" hidden>
<?php $row = fn($ic, $t, $s, $u, $b, $x) => '<div class="lr" style="padding-left:0;padding-right:0;cursor:default"><span class="gi"><i class="ic i-' . $ic . '" aria-hidden="true"></i></span><span class="tx"><b>' . h($t) . '</b>' . ($s !== '' ? '<small>' . h($s) . '</small>' : '') . '</span><a class="tbtn" style="min-height:44px" href="' . h($u) . '" ' . $x . ' aria-label="' . h($b . ' ' . $t) . '">' . h($b) . '</a></div>';
foreach ($p['print'] as $a) echo $row(substr($a[1], 2), $a[0], 'Ready to print', $a[2], 'Open', 'target="_blank" rel="noopener"');
foreach ($p['files'] as $f) echo $row(!empty($f['img']) ? 'image' : 'file', (string) $f['name'], '', (string) (preg_match('#^(?:https?:|/)#i', (string) $f['url']) ? $f['url'] : cdp_asset($f['url'])), 'Open', 'target="_blank" rel="noopener"');
echo $row('send', 'Print or share', 'Choose what to put on paper', sl_route('MyPrint', ['items' => $key]), 'Choose', 'data-tb-pane');
echo $row('link', 'Tracking page', 'For whoever collects', $p['publicUrl'], 'Open', ''); ?>
</div>
<?php if (isset($tabs['pay'])): ?><div class="cu-bdy" id="pc-pay" hidden><div><?php foreach ($p['lines'] as $l) echo sl_cuLine($l[0], $l[1]); ?><?= sl_cuLine('Total', $p['total'], 't') ?></div>
<div class="cu-side"><div class="note <?= $p['unpaid'] ? '' : (stripos($p['payState'], 'paid') === 0 ? 'ok' : 'info') ?>"><i class="ic i-receipt" aria-hidden="true"></i><span><?= h(sl_eSt($p['payState'])) ?></span></div>
<?php $pay = array_filter($p['pay'], fn($x) => !in_array(trim((string) $x[1]), ['', '—'], true) && $x[0] !== 'Total'); if ($pay): ?><div class="cu-bx"><?php foreach ($pay as $x) echo sl_cuLine($x[0], (string) $x[1]); ?></div><?php endif; ?>
<?php if ($p['payLink'] !== ''): ?><a class="tbtn gold wide" href="<?= h($p['payLink']) ?>">Pay <?= h($p['total']) ?></a><?php endif; ?><?php if ($p['bill'] !== ''): ?><a class="tbtn wide" href="<?= h($p['bill']) ?>" data-tb-pane><i class="ic i-alert" aria-hidden="true"></i>Why the price changed</a><?php endif; ?><a class="tbtn wide" href="<?= h(sl_route('MyBills')) ?>">Open my bills</a></div></div><?php endif; ?>
</section>
