<?php
/** M-PreAlerts: pre-alerts on a staff phone. $d = views/sl/data/prealerts.php sl_preAlertsData() (GET q, filter, page, new). */
require_once __DIR__ . '/_e.php';
$slPhone['tab'] = 'Menu';
$canIntake = $user->cdp_hasPermission(['package_intake', 'add_package']);
$count = ['open' => $d['openN']];
$label = ['open' => 'To match', 'matched' => 'Matched'];
$tabs = [];
foreach (['open', 'matched', 'week', 'overdue', 'closed', 'all'] as $f) foreach ($d['filters'] as $x) if ($x['f'] === $f)
    $tabs[] = [($label[$f] ?? $x['label']) . (isset($count[$f]) ? ' ' . sl_num($count[$f]) : ''), sl_route('PreAlerts', array_filter(['filter' => $f, 'q' => $d['q']])), $d['filter'] === $f];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-ops.css')) ?>">
<?= sl_eTop('Pre-alerts', '', 'menu.php', $canIntake ? [['icon' => 'scan', 'label' => 'Scan a parcel in', 'href' => sl_route('PackageIntake')]] : []) ?>
<main class="mx-body">
<?= sl_eSeg($tabs) ?>
<form method="get" action="<?= h(sl_route('PreAlerts')) ?>" role="search" class="mx-srch"><input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($d['q']) ?>" aria-label="Tracking, store, contents or customer" placeholder="Tracking, store or customer" autocomplete="off" enterkeyhint="search"></label><?php if ($canIntake): ?><a class="mx-ib" href="<?= h(sl_route('PackageIntake')) ?>" aria-label="Scan"><i class="ic i-scan" aria-hidden="true"></i></a><?php endif; ?></form>
<?php if ($d['rows']): ?>
<section class="sh-list">
<?php foreach ($d['rows'] as $r):
    $e = $r['edit'];
    $href = $e['refHref'] !== '' ? $e['refHref'] : ($r['open'] && $canIntake ? sl_route('PackageIntake', ['tracking' => $r['trk']]) : sl_route('LockerSearch', ['q' => $r['trk']]));
    $pill = $r['open'] ? ($r['lateBy'] ? [$r['lateBy'] . ' days late', 'overdue'] : ['Expected', 'transit']) : ($e['state'] === 1 ? ['Matched', 'delivered'] : [$r['st'], $r['cls']]);
?>
<article class="pa-card"><div class="pa-top"><span class="pa-store"><?= h($r['sup'] !== '' ? $r['sup'] : 'Store not given') ?></span><span class="sl-pill <?= h($pill[1]) ?>"><?= h($pill[0]) ?></span></div>
<a class="pa-name" href="<?= h($href) ?>"><?= h($r['what'] !== '' ? $r['what'] : 'Contents not given') ?></a>
<div class="pa-trk"><?php if ($r['carrier'] !== '—'): ?><span class="pa-car"><?= h($r['carrierS']) ?></span><?php endif; ?><span class="mono"><?= h($r['trk']) ?></span><button type="button" data-sl-copy="<?= h($r['trk']) ?>" aria-label="Copy <?= h($r['trk']) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i></button></div>
<div class="pa-foot"><span class="pa-who"><span class="mx-ava" aria-hidden="true"><?= h($r['ini']) ?></span><span><b><?= h($r['name']) ?></b><small><?= h($r['locker']) ?></small></span></span><span class="pa-meta"><small><i class="ic ic-sm i-calendar" aria-hidden="true"></i><?= h(($r['open'] ? 'Expected ' : 'Was due ') . $r['eta']) ?></small><?php if ($r['invoice']): ?><small class="ok"><i class="ic ic-sm i-check" aria-hidden="true"></i>Invoice · <?= h($r['price']) ?></small><?php else: ?><small class="bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i>No invoice · <?= h($r['price']) ?></small><?php endif; ?></span></div><?php if ($r['open'] && ($d['canPackage'] || $d['canShipment'])): ?><div class="mx-btns pa-acts"><?php if ($d['canShipment']): ?><a class="mx-btn sec" href="courier_add.php?prealert_id=<?= (int) $r['id'] ?>"><i class="ic ic-sm i-plane" aria-hidden="true"></i>Air shipment</a><?php endif; ?><?php if ($d['canPackage']): ?><a class="mx-btn sec" href="<?= h(sl_route('NewPackage', ['prealert_id' => $r['id']])) ?>"><i class="ic ic-sm i-ship" aria-hidden="true"></i>Sea package</a><?php endif; ?></div><?php endif; ?></article>
<?php endforeach; ?>
</section>
<?= sl_ePager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?>
<?php else: ?>
<?= sl_phoneState('inbox', 'No pre-alerts here', $d['q'] !== '' ? 'Nothing matches “' . $d['q'] . '”.' : 'Nothing is waiting in this list.', [['Show all pre-alerts', sl_route('PreAlerts', ['filter' => 'all']), 1]]) ?>
<?php endif; ?>
<div class="mx-ban ok"><i class="ic ic-sm i-bolt" aria-hidden="true"></i><span>When a scanned parcel matches a pre-alert, it is linked and the customer is told automatically.</span></div>
</main>
<?php if ($d['canAdd']): ?><button type="button" class="mx-fab" data-sheet="new" aria-haspopup="dialog" aria-label="Add pre-alert"><i class="ic i-plus" aria-hidden="true"></i></button>
<?php ob_start(); ?>
<form class="v2-shb" data-sl-form data-sl-reload action="ajax/sl/prealert_ajax.php" method="post" enctype="multipart/form-data">
<input type="hidden" name="op" value="create">
<label class="mx-fld"><span>Customer</span><select name="customer_id" required><option value="">Select customer</option><?php foreach ($d['customers'] as $c): ?><option value="<?= (int) $c->id ?>"><?= h(trim($c->fname . ' ' . $c->lname)) ?><?= $c->locker ? ' · ' . h($c->locker) : '' ?></option><?php endforeach; ?></select></label>
<label class="mx-fld"><span>Carrier tracking number</span><input name="tracking" class="mono" required autocomplete="off" autocapitalize="characters"></label>
<div class="mx-nsgrp"><span class="mx-fldl">Carrier bringing it</span><?= cdp_carrierPicker('courier', $d['couriers'], $d['couriers'][0]->id ?? 0, ['size' => 'sm', 'label' => 'Carrier bringing it', 'required' => true]) ?></div>
<label class="mx-fld"><span>What is in it</span><input name="description" required></label>
<label class="mx-fld"><span>Purchase price</span><input name="price" type="number" step="0.01" min="0.01" inputmode="decimal" class="mono" required></label>
<label class="mx-fld"><span>Expected at the warehouse</span><input name="date" type="date" value="<?= h(date('Y-m-d', strtotime('+5 days'))) ?>" required></label>
<label class="mx-fld"><span>Invoice (optional)</span><input type="file" name="file_invoice" accept=".pdf,image/*"></label>
<button type="submit" class="mx-btn">Submit pre-alert</button>
</form>
<?php sl_phoneSheet('new', 'New pre-alert', (string) ob_get_clean());
if ($d['openForm']): ?><script>document.addEventListener('DOMContentLoaded', function () { SL.sheet('new'); });</script><?php endif; endif; ?>
