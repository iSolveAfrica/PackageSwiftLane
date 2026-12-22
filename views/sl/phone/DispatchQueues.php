<?php
/**
 * M-DispatchQ: the work of dispatch by state. Assigning uses the existing actions (ajax/sl/delivery_ajax.php op assign for
 * door deliveries, ajax/sl/rider_ajax.php op assign for shipments and pickups). A search box and a bulk action are left
 * out: the full boards have them.
 */
include __DIR__ . '/_ds.php';
$slPhone['tab'] = 'Queue';
$tab = $d['tab']; $b = $d['board'];
$url = fn($t, $z = 0) => 'dispatch_queues.php?tab=' . $t . ($z ? '&zone=' . $z : '');
echo sl_phoneTop('Dispatch queues', '', ['back' => sl_deskPage('dispatch') ?: 'menu.php'], sl_deskMore(ds_links('queues', $user)));
$assign = [];
?>
<main class="mx-body" id="sl-main" tabindex="-1">
<nav class="mx-seg" aria-label="Queue"><?php foreach ($d['tabs'] as $k => $l): ?><a class="<?= $tab === $k ? 'on' : '' ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?> href="<?= h($url($k)) ?>"><?= h($l) ?> <?= (int) $d['n'][$k] ?></a><?php endforeach; ?></nav>
<?php if (count($d['zones']) > 1 || $d['zone']): ?><nav class="mx-chips" aria-label="Zone"><a class="<?= $d['zone'] ? '' : 'on' ?>" href="<?= h($url($tab)) ?>">All zones</a><?php foreach ($d['zones'] as $id => $n): ?><a class="<?= $d['zone'] === $id ? 'on' : '' ?>" href="<?= h($url($tab, $id)) ?>"><?= h($n) ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php $any = false;
if ($d['list']): $any = true; ?>
<?php if ($b && ($tab === 'new' ? $b['waiting'] : ($tab === 'out' ? $b['taken'] : []))): ?><div class="mx-sec"><h2>Door deliveries</h2><small><?= count($d['list']) ?></small></div><?php endif; ?>
<section class="mx-card mx-list ds-w">
<?php foreach (array_slice($d['list'], 0, 60) as $r):
    if ($tab === 'late'): ?><a class="mx-row" href="delivery_dispatch.php?id=<?= (int) $r->request_id ?>"><span class="mx-li"><i class="ic i-clock" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r->contact_name . ' · ' . ds_area($r->address)) ?></b><small><?= h(trim($r->rider)) ?> · planned <?= h(sl_date($r->eta, 'H:i')) ?></small></span><span class="mx-rr"><?= ds_pill('overdue', ds_ago($r->by) . ' late') ?></span></a>
<?php continue; endif;
    $np = count(json_decode((string) $r->parcel_json, true) ?: []);
    $at = $tab === 'out' ? $r->assigned_at : ($tab === 'failed' ? $r->updated_at : ($r->approved_at ?: $r->created_at));
    $sub = 'Delivery #' . (int) $r->id . ' · ' . ds_n($np, 'parcel') . ($tab === 'new' ? '' : ' · ' . (trim((string) $r->rider) ?: 'No rider'));
    $age = time() - (int) strtotime((string) $at);
    if ($tab === 'out'): ?><a class="mx-row" href="delivery_dispatch.php?id=<?= (int) $r->id ?>"><span class="mx-li"><i class="ic i-truck" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r->contact_name . ' · ' . ds_area($r->address)) ?></b><small><?= h($sub) ?></small></span><span class="mx-rr"><?= ds_pill($r->state === 'onroute' ? 'onway' : 'sorting', $r->state === 'onroute' ? 'On the way' : 'Assigned') ?></span></a>
<?php else: ?><button type="button" class="mx-row ds-row" data-ds-assign="request" data-id="<?= (int) $r->id ?>" data-agency="<?= (int) $r->agency_id ?>" data-name="<?= h('Delivery #' . (int) $r->id . ' · ' . $r->contact_name) ?>" data-addr="<?= h($r->address) ?>" data-href="delivery_dispatch.php?id=<?= (int) $r->id ?>" data-sheet="ds-assign" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-<?= $tab === 'failed' ? 'alert' : 'box' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r->contact_name . ' · ' . ds_area($r->address)) ?></b><small><?= h($sub) ?></small></span><span class="mx-rr"><?= ds_pill($tab === 'failed' ? 'overdue' : ($age > 86400 ? 'overdue' : 'pending'), $age < 60 ? 'Now' : ds_ago($age)) ?></span></button>
<?php endif; endforeach; ?>
</section>
<?php if (count($d['list']) > 60): ?><div class="mx-btns"><a class="mx-btn sec" href="delivery_dispatch.php?state=<?= $tab === 'new' ? 'pending' : ($tab === 'failed' ? 'failed' : 'open') ?>">See all in Delivery requests</a></div><?php endif; ?>
<?php endif;
if ($b && $tab === 'new' && $b['waiting']): $any = true; ?>
<div class="mx-sec"><h2>Shipments and pickups</h2><small><?= (int) $b['count'] ?></small></div>
<section class="mx-card mx-list ds-w"><?php foreach ($b['waiting'] as $o): ?><button type="button" class="mx-row ds-row" data-ds-assign="order" data-id="<?= (int) $o['id'] ?>" data-agency="0" data-name="<?= h($o['trk'] . ' · ' . $o['cust']) ?>" data-addr="<?= h($o['area'] === '—' ? 'No address supplied' : $o['area']) ?>" data-href="" data-sheet="ds-assign" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-<?= $o['pickup'] ? 'download' : 'box' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(trim($o['cust'] . ' · ' . trim(ds_area($o['area']), '—'), ' ·—') ?: $o['trk']) ?></b><small><?= h($o['trk'] . ' · ' . ($o['pickup'] ? 'pickup' : 'delivery')) ?></small></span><span class="mx-rr"><?= ds_pill('plain', ucfirst(strtolower(str_replace('_', ' ', (string) $o['st']))) ?: 'Waiting') ?></span></button><?php endforeach; ?></section>
<?php if ($b['count'] > count($b['waiting'])): ?><div class="mx-btns"><a class="mx-btn sec" href="<?= h(sl_route('RiderDispatch')) ?>">See all <?= (int) $b['count'] ?> on the dispatch board</a></div><?php endif; ?>
<?php elseif ($b && $tab === 'out' && $b['taken']): $any = true; ?>
<div class="mx-sec"><h2>Shipments and pickups</h2><small><?= count($b['taken']) ?></small></div>
<section class="mx-card mx-list ds-w"><?php foreach (array_slice($b['taken'], 0, 40) as $o): ?><div class="mx-row"><span class="mx-li"><i class="ic i-<?= (int) $o->is_pickup ? 'download' : 'truck' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(trim((string) $o->cust) ?: 'Contact not supplied') ?></b><small><?= h($o->order_prefix . $o->order_no . ' · ' . trim($o->rider)) ?></small></span><span class="mx-rr"><?= ds_pill((int) $o->status_courier === 7 ? 'onway' : 'sorting', ucfirst(strtolower(str_replace('_', ' ', (string) $o->status_name))) ?: 'Assigned') ?></span></div><?php endforeach; ?></section>
<?php endif;
if (!$any): ?><?= sl_mxEmpty(['new' => 'check', 'out' => 'truck', 'late' => 'clock', 'failed' => 'check'][$tab], ['new' => 'Everything has a rider', 'out' => 'No rider has work now', 'late' => 'Nobody is running late', 'failed' => 'No failed delivery to handle'][$tab], $d['zone'] ? 'Try another zone.' : ($tab === 'late' ? 'Only stops of a planned route have a time to compare.' : 'New work appears here.')) ?><?php endif; ?>
<section class="mx-card mx-list"><?php if ($m = sl_deskPage('ridertrack')): ?><?= sl_mxRow('pin', 'See riders on the map', 'Every rider and open job', ds_ch(), $m) ?><?php endif; ?><?php if ($m = sl_deskPage('activity')): ?><?= sl_mxRow('clock', 'Changes today', 'Who moved which job', ds_ch(), $m) ?><?php endif; ?><?php if ($d['orders']): ?><?= sl_mxRow('alert', 'Running late', $d['n']['late'] ? ds_n($d['n']['late'], 'late stop') : 'Nothing late now', ds_ch(), 'rider_sla.php') ?><?php endif; ?><?php if ($d['door']): ?><?= sl_mxRow('tag', 'Price requests', 'Deliveries that need a price first', ds_ch(), 'delivery_prices.php') ?><?php endif; ?></section>
</main>
<?php
if (in_array($tab, ['new', 'failed'], true)) {
    $opt = '<option value="">Choose a rider</option>';
    foreach ($d['riders'] as $r) $opt .= '<option value="' . (int) $r->id . '" data-agency="' . (int) $r->agency_id . '">' . h($r->name . ($r->vehicle_type ? ' · ' . $r->vehicle_type : '')) . '</option>';
    sl_phoneSheet('ds-assign', 'Assign a rider', '<form class="pc-shf v2-shb" data-ds-form data-sl-form data-sl-reload method="post" action="ajax/sl/delivery_ajax.php" data-request="ajax/sl/delivery_ajax.php" data-order="ajax/sl/rider_ajax.php"><input type="hidden" name="op" value="assign"><input type="hidden" name="id" value=""><p><b data-ds-name></b><br><span data-ds-addr></span></p>'
        . '<label class="mx-f"><small>Rider</small><select class="mx-in mx-inp" name="driver_id" required>' . $opt . '</select></label><p class="mx-note" data-ds-none hidden>No active rider belongs to the branch of this delivery.</p><button class="mx-btn" type="submit">Assign rider</button><a class="mx-btn sec" data-ds-open href="delivery_dispatch.php">Open the request</a></form>');
}
