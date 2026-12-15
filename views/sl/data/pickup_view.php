<?php
/**
 * M-CPickupView: one home pickup (pickup_view.php?id=N). The pickup is a cdb_add_order row with is_pickup = 1, read with
 * sl_shipmentLoad() (customer scope enforced there); stages follow views/sl/data/pickups.php (14 requested, 1 scheduled,
 * 15 collected, 2/4/10/13 received, 12/16/21 not collected). The window and notes come from the notes the request form wrote.
 */
require_once __DIR__ . '/shipments.php';
require_once __DIR__ . '/pickups.php';

function sl_pickupViewData($user, $core, int $id): array
{
    $s = $id > 0 ? sl_shipmentLoad($id) : null;
    if (!$s || (int) ($s['o']->is_pickup ?? 0) !== 1) {
        return ['missing' => true, 'id' => $id];
    }
    $o = $s['o'];
    $isClient = sl_userIs('client');
    $stage = sl_pkStageOf((int) $o->status_courier);
    $stages = sl_pkStages();
    $order = ['requested', 'scheduled', 'collected', 'warehouse'];
    $step = $stage === 'issues' ? -1 : (int) array_search($stage === 'shipped' ? 'warehouse' : $stage, $order, true);
    // notes: "Window 10:00–12:00 · Home · Phone +233…\nfree text" (ajax/sl/pickup_ajax.php op=create)
    $notes = (string) $o->notes;
    $first = strtok($notes, "\n");
    $win = preg_match('/Window (\S+)/u', $first ?: '', $m) ? $m[1] : sl_date($o->order_datetime, 'H:i');
    $kind = preg_match('/· ([^·]+?)(?: · Phone| ?$)/u', $first ?: '', $m) ? trim($m[1]) : '';
    $phone = preg_match('/Phone (\+?[\d\s()-]+)/u', $first ?: '', $m) ? trim($m[1]) : (string) ($s['sender']->phone ?? '');
    $free = trim((string) substr($notes, strlen((string) $first)));
    $repeat = (int) sl_scalar('SELECT COUNT(*) FROM cdb_add_order WHERE is_pickup = 1 AND is_deleted = 0 AND sender_id = :u AND order_id <> :id AND notes = :n AND DATE(order_datetime) > DATE(:d)', [':u' => (int) $o->sender_id, ':id' => $id, ':n' => $notes, ':d' => $o->order_datetime]);
    // when each stage happened, from the tracking events
    $at = [];
    foreach ($s['events'] as $e) {
        $k = sl_pkStageOf((int) $e->status_courier);
        if (!isset($at[$k])) $at[$k] = $e->t_date;
    }
    $steps = [];
    foreach ([['requested', 'Requested'], ['scheduled', 'Scheduled'], ['collected', 'Collected'], ['warehouse', 'Received']] as $i => [$k, $l]) {
        $cls = $step < 0 ? ($i === 0 ? 'done' : '') : ($i < $step ? 'done' : ($i === $step ? 'cur' : ''));
        $when = $cls !== '' ? ($at[$k] ?? ($k === 'requested' ? $o->order_date : ($k === 'scheduled' ? $o->order_datetime : null))) : null;
        $steps[] = ['label' => $l, 'cls' => $cls, 'when' => $when ? sl_date($when, 'D j M') : ''];
    }
    $items = [];
    foreach ($s['items'] as $it) {
        $items[] = ['desc' => (string) $it->order_item_description, 'qty' => 0 + (float) $it->order_item_quantity, 'kg' => (float) $it->order_item_weight > 0 ? sl_weight($it->order_item_weight) : ''];
    }
    $drv = $s['driver'];
    $code = $isClient ? sl_pickupInfo($id) : ['assigned' => false];
    $due = $o->order_datetime ? strtotime($o->order_datetime) : 0;
    $day = $due ? (date('Y-m-d', $due) === date('Y-m-d') ? 'Today' : (date('Y-m-d', $due) === date('Y-m-d', strtotime('+1 day')) ? 'Tomorrow' : date('D j M', $due))) : '';
    return [
        'id' => $id, 'trk' => $s['track'], 'stage' => $stage, 'st' => $stages[$stage]['label'], 'cls' => $stages[$stage]['cls'],
        'hd' => ['requested' => '', 'scheduled' => 'am', 'collected' => 'am', 'warehouse' => 'ok', 'shipped' => 'ok', 'issues' => 'bad'][$stage],
        'steps' => $steps, 'items' => $items, 'nItems' => (int) array_sum(array_map(fn($i) => max(1, (float) $i->order_item_quantity), $s['items'])),
        'addr' => $s['addr'] ? trim(implode(', ', array_filter([$s['addr']->sender_address, $s['addr']->sender_city])), ', ') : '—',
        'area' => (string) ($s['addr']->sender_city ?? ''), 'hub' => trim((string) (($s['office']->name_off ?? '') . (($s['office']->city ?? '') !== '' ? ' · ' . $s['office']->city : ''))),
        'contact' => sl_userName($s['sender']), 'phone' => $phone,
        'date' => $o->order_datetime ? sl_date($o->order_datetime, 'D j M Y') : sl_date($o->order_date, 'D j M Y'), 'day' => $day, 'win' => $win, 'kind' => $kind,
        'repeat' => $repeat > 0 ? 'Weekly · ' . ($repeat + 1) . ' pickups' : 'Does not repeat', 'notes' => $free,
        'kg' => (float) $o->total_weight > 0 ? sl_weight($o->total_weight) : '',
        'driver' => $drv ? ['name' => sl_userName($drv), 'ini' => sl_initials(sl_userName($drv)), 'phone' => (string) ($drv->phone ?? ''), 'veh' => trim(($drv->vehiclecode ?? '') . ' ' . ($drv->enrollment ?? ''))] : null,
        'code' => !empty($code['assigned']) && empty($code['verified']) ? $code : null,
        'canCancel' => $user->cdp_hasPermission('cancel_pickup') && ($isClient ? $stage === 'requested' : in_array($stage, ['requested', 'scheduled'], true)),
        'canLabel' => $user->cdp_hasPermission(['print_pickup_label', 'print_label']),
        'canReceipt' => $user->cdp_hasPermission('print_shipment') || $isClient,
        'cancelled' => $stage === 'issues', 'cancelNote' => $stage === 'issues' && $s['events'] ? trim((string) (end($s['events'])->comments ?? '')) : '',
        'back' => sl_route('Pickups'), 'isClient' => $isClient,
    ];
}
