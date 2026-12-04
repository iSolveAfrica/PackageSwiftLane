<?php
/**
 * M-CJourney "Full journey": one normalised array for the ParcelJourney view (web and phone), for the
 * customer's own air shipment (courier_view.php?journey=1) or sea package (customer_packages_view.php?journey=1).
 *
 * Keys: mode air|sea, id, trk, what, back, st, stCls, from, to, ago, eta, travelled, risk, riskSty, riskWhy, riskPos,
 *       invoiceHref, labelHref, ms[{cls done|cur|todo, icon, t, sub, where}], customs[[label, value]]|null, cusNote,
 *       tries[{st, pc, t, d}], pod{st, who, photo}, code{digits, note}, notifs[{icon, t, at, pc, pcLabel}], pubUrl,
 *       dispute{action, id, reasons}|null, supportHref.
 */
require_once __DIR__ . '/ops_common.php';

function sl_parcelJourneyAir($user, $core, int $id): ?array
{
    require_once __DIR__ . '/shipments.php';
    if ($id <= 0) return null;
    $t = sl_shipmentTrackingData($user, $core, $id);
    if (empty($t['id'])) return null;
    $s = sl_shipmentLoad($id);
    $o = $s['o'];
    $what = '';
    foreach ($s['items'] as $it) { if (trim((string) $it->order_item_description) !== '') { $what = trim((string) $it->order_item_description); break; } }
    $from = $s['addr'] ? trim($s['addr']->sender_city . ', ' . $s['addr']->sender_country, ', ') : (($s['office']->city ?? '') ?: ($s['office']->name_off ?? ''));
    $to = $s['addr'] ? trim(($s['rtype'] === 'user' ? $s['addr']->sender_city : $s['addr']->recipient_city) . ', ' . ($s['rtype'] === 'user' ? $s['addr']->sender_country : $s['addr']->recipient_country), ', ') : '';
    $delivered = cdp_isHandedOver($o->status_courier);
    // Milestones: the recorded events, then the remaining steps of the air journey.
    $ms = [];
    $n = count($t['ms']);
    foreach (array_reverse($t['ms']) as $i => $m) {
        $ms[] = ['cls' => $i === $n - 1 && !$delivered ? 'cur' : 'done', 'icon' => sl_journeyIcon($m['t']), 't' => $m['t'], 'sub' => trim($m['date'] . ' · ' . $m['time']), 'where' => $m['where'] !== '—' ? $m['where'] : ''];
    }
    if (!$delivered) {
        $statusName = str_replace('_', ' ', $s['eff']->mod_style);
        $journey = cdp_airJourney((int) $s['eff']->status_id, $statusName, $s['events'], $core->site_name ?? '');
        $steps = (array) ($journey['steps'] ?? []);
        $idx = (int) ($journey['index'] ?? 0);
        $k = 0;
        foreach (array_slice($steps, $idx + 1) as $st) {
            $label = (string) ($st['label'] ?? '');
            if ($label === '') continue;
            $ms[] = ['cls' => 'todo', 'icon' => sl_journeyIcon($label), 't' => $label, 'sub' => $k === 0 && $t['eta'] !== 'Not set' ? 'Expected ' . $t['eta'] : 'Pending', 'where' => ''];
            $k++;
        }
    }
    if (!$ms) $ms[] = ['cls' => 'cur', 'icon' => 'i-clock', 't' => $t['status'], 'sub' => 'No tracking events yet', 'where' => ''];
    $customs = null;
    if (!empty($t['cusVis']) || !empty($t['cus'])) {
        $now = '';
        foreach ((array) $t['cus'] as $c) { if ($c['cls'] === 'now') $now = $c['t']; if ($c['cls'] === 'done') $now = $now ?: ''; }
        $doneAll = $delivered || (($t['cus'][3]['cls'] ?? '') === 'done');
        $declared = 0.0;
        foreach ($s['items'] as $it) $declared += (float) $it->order_item_declared_value * max(1, (float) $it->order_item_quantity);
        $customs = [
            ['i-activity', 'Status', $doneAll ? 'Cleared' : ($now !== '' ? $now : 'Starts when the flight lands')],
            ['i-tag', 'Declared', trim(sl_money($declared) . ($what !== '' ? ' · ' . mb_strimwidth($what, 0, 40, '…') : ''))],
            ['i-receipt', 'Duty', $doneAll ? 'Settled with your invoice' : 'Included in your price'],
        ];
        if ((int) ($o->is_dangerous_good ?? 0) === 1) $customs[] = ['i-alert', 'Declaration', 'Dangerous goods declared'];
    }
    $notifs = [];
    foreach ((array) $t['notifs'] as $x) {
        $notifs[] = ['icon' => $x['icon'], 't' => $x['t'], 'at' => $x['at'], 'pc' => $x['cls'] === 'ok' ? 'delivered' : 'plain', 'pcLabel' => $x['cls'] === 'ok' ? 'Sent' : 'Pending'];
    }
    $risk = (string) $t['risk'];
    return [
        'mode' => 'air', 'id' => $id, 'trk' => (string) $t['track'], 'what' => $what, 'back' => sl_route('ShipmentDetail', ['id' => $id]),
        'st' => (string) $t['status'], 'stCls' => $delivered ? 'ok' : (in_array((int) $o->status_courier, [6, 32], true) ? 'ok' : ($risk === 'High' ? 'bad' : '')),
        'from' => $from ?: '—', 'to' => $to ?: '—', 'ago' => (string) $t['ago'], 'eta' => (string) $t['eta'], 'travelled' => $n . ' update' . ($n === 1 ? '' : 's'),
        'risk' => $risk, 'riskSty' => (string) $t['riskSty'], 'riskWhy' => (string) $t['riskWhy'], 'riskPos' => $risk === 'High' ? 86 : ($risk === 'Medium' ? 50 : 14),
        'invoiceHref' => $user->cdp_hasPermission('print_shipment') ? sl_route('ReceiptNotPaid', ['id' => $id, 'type' => 'air']) : '',
        'labelHref' => $user->cdp_hasPermission('print_label') ? sl_route('Label4x6', ['id' => $id]) : '',
        'ms' => $ms, 'customs' => $customs, 'cusNote' => (string) $t['cusNote'], 'tries' => (array) $t['tries'],
        'pod' => ['st' => (string) $t['podSt'], 'who' => (string) $t['podWho'], 'photo' => (string) $t['podPhoto']],
        'code' => ['digits' => (string) $t['pcDigits'], 'note' => $delivered ? 'This parcel has been handed over.' : ($t['pcDigits'] !== '' ? 'Show it with your ID at the hub.' : 'The 6 digits arrive by WhatsApp or SMS when the parcel is ready.')],
        'notifs' => $notifs, 'pubUrl' => (string) $t['pubUrl'],
        'dispute' => ['action' => 'ajax/sl/shipment_action_ajax.php', 'id' => $id, 'reasons' => (array) $t['dis']],
        'supportHref' => 'support.php?about=shipment:' . $id,
        'deliveryHref' => sl_route('DeliveryDone'),
    ];
}

function sl_parcelJourneySea($user, $core, array $d): array
{
    $id = (int) $d['id'];
    $done = !empty($d['done']);
    $ready = in_array((int) ($d['raw'] ?? 0), [6, 32], true);
    $events = (array) ($d['events'] ?? []);   // newest first
    $n = count($events);
    $ms = [];
    foreach (array_reverse($events) as $i => $e) {
        $parts = array_map('trim', explode(' · ', (string) $e['s']));
        $ms[] = ['cls' => $i === $n - 1 && !$done ? 'cur' : 'done', 'icon' => sl_journeyIcon($e['t']), 't' => ucfirst((string) $e['t']), 'sub' => (string) ($parts[0] ?? ''), 'where' => implode(' · ', array_slice($parts, 1))];
    }
    $stage = max(1, min(5, (int) ($d['stage'] ?? 1)));
    if (!$done) {
        foreach (array_slice((array) ($d['steps'] ?? []), $stage) as $k => $label) {
            $ms[] = ['cls' => 'todo', 'icon' => sl_journeyIcon($label), 't' => $label, 'sub' => $k === 0 && ($d['eta'] ?? 'Not set') !== 'Not set' && !$ready ? 'Expected ' . $d['eta'] : ($label === 'Handed over' ? 'Waiting for you' : 'Pending'), 'where' => ''];
        }
    }
    if (!$ms) $ms[] = ['cls' => 'cur', 'icon' => 'i-clock', 't' => ucfirst(strtolower((string) $d['st'])), 'sub' => 'Registered ' . ($d['registered'] ?? ''), 'where' => (string) ($d['office'] ?? '')];
    $last = $events[0]['s'] ?? '';
    $lastDate = trim((string) (explode(' · ', (string) $last)[0] ?? ''));
    $etaTs = ($d['eta'] ?? 'Not set') !== 'Not set' ? strtotime((string) $d['eta']) : false;
    if ($done) { $risk = 'None'; $sty = 'color:var(--green-ink)'; $why = 'Handed over'; $pos = 4; }
    elseif ($etaTs && $etaTs < strtotime('today') && !$ready) { $risk = 'High'; $sty = 'color:var(--red-ink)'; $why = 'Estimated arrival passed'; $pos = 86; }
    elseif ($lastDate !== '' && strtotime($lastDate) && strtotime($lastDate) < strtotime('-21 days') && !$ready) { $risk = 'Medium'; $sty = 'color:var(--yellow-ink, #8a6d00)'; $why = 'No update for ' . sl_ago($lastDate); $pos = 50; }
    else { $risk = 'Low'; $sty = 'color:var(--green-ink)'; $why = 'Moving as planned'; $pos = 14; }
    // Delivery attempts from the status history (out with a rider, delivered).
    $tries = [];
    foreach (array_reverse($events) as $e) {
        $s = strtolower((string) $e['t']);
        if (str_contains($s, 'route') || str_contains($s, 'rider') || str_contains($s, 'delivered') || str_contains($s, 'not picked') || str_contains($s, 'failed')) {
            $ok = str_contains($s, 'delivered');
            $bad = str_contains($s, 'failed') || str_contains($s, 'not picked');
            $tries[] = ['st' => $ok ? 'Delivered' : ($bad ? 'Failed' : 'Out for delivery'), 'pc' => $ok ? 'delivered' : ($bad ? 'overdue' : 'onway'), 't' => (string) (explode(' · ', (string) $e['s'])[0] ?? ''), 'd' => implode(' · ', array_slice(array_map('trim', explode(' · ', (string) $e['s'])), 1))];
        }
    }
    $notifs = [];
    foreach (sl_rows('SELECT n.notification_description, n.notification_date FROM cdb_notifications n WHERE n.order_id = :id AND n.shipping_type = 2 ORDER BY n.notification_id DESC LIMIT 8', [':id' => $id]) as $x) {
        $notifs[] = ['icon' => 'i-bell', 't' => (string) $x->notification_description, 'at' => sl_ago($x->notification_date), 'pc' => 'delivered', 'pcLabel' => 'Sent'];
    }
    $digits = '';
    if ($ready && !$done && empty($d['code']['verified']) && sl_tableExists('cdb_pickup_codes')) {
        try { require_once CDP_ROOT . '/helpers/pickup_code.php'; $live = cdp_pickupCodeLiveFor('sea', [$id]); $digits = !empty($live[0]) && ctype_digit((string) $live[0]->code) && !empty($live[0]->last_sent_at) ? (string) $live[0]->code : ''; } catch (Throwable $e) { $digits = ''; }
    }
    $con = $d['con'] ?? null;
    return [
        'mode' => 'sea', 'id' => $id, 'trk' => (string) $d['trk'], 'what' => (int) ($d['boxN'] ?? 0) > 1 ? $d['boxN'] . ' boxes' : (string) ($d['boxes'][0]['what'] ?? ''), 'back' => sl_route('PackageDetail', ['id' => $id]),
        'st' => $done ? ($d['handLabel'] ?: 'Handed over') : ucfirst(strtolower((string) $d['st'])), 'stCls' => $done || $ready ? 'ok' : ($risk === 'High' ? 'bad' : ''),
        'from' => (string) (($d['office'] ?? '—') !== '—' ? $d['office'] : 'Warehouse'), 'to' => (string) (($d['deliverTo'] ?? '—') !== '—' ? $d['deliverTo'] : 'Pickup hub'),
        'ago' => $lastDate !== '' && strtotime($lastDate) ? sl_ago($lastDate) : 'no events yet', 'eta' => (string) ($d['eta'] ?? 'Not set'), 'travelled' => $n . ' update' . ($n === 1 ? '' : 's'),
        'risk' => $risk, 'riskSty' => $sty, 'riskWhy' => $why, 'riskPos' => $pos,
        'invoiceHref' => !empty($d['can']['print']) ? 'print_invoice_package.php?id=' . $id : '',
        'labelHref' => !empty($d['can']['label']) ? 'print_label_package.php?id=' . $id : '',
        'ms' => $ms,
        'customs' => $con ? [['i-ship', 'Container', $con['code'] . ' · ' . ucfirst(strtolower($con['st']))], ['i-layers', 'Packages in it', (string) $con['n']], ['i-tag', 'Declared', sl_money(array_sum(array_map(fn($b) => (float) preg_replace('/[^0-9.]/', '', (string) $b['declared']), (array) ($d['boxes'] ?? []))))], ['i-receipt', 'Duty', 'Included in your price']] : null,
        'cusNote' => $con ? 'Customs clears the whole container at the port; your package follows it.' : '',
        'tries' => $tries,
        'pod' => ['st' => $done ? 'Delivered' : 'Pending', 'who' => $done ? 'Handed over' : 'Received by, photo and signature show here', 'photo' => ''],
        'code' => ['digits' => $digits, 'note' => $done ? 'This package has been handed over.' : ($digits !== '' ? 'Show it with your ID at the hub.' : 'The 6 digits arrive by WhatsApp or SMS when the package is ready.')],
        'notifs' => $notifs,
        'pubUrl' => rtrim((string) ($core->site_url ?? ''), '/') . '/track.php?order_track=' . rawurlencode((string) $d['trk']),
        'dispute' => null,
        'supportHref' => 'support.php?about=package:' . $id,
        'deliveryHref' => sl_route('DeliveryDone'),
    ];
}

/** Timeline icon for a milestone label. */
function sl_journeyIcon(string $label): string
{
    $s = strtolower($label);
    if (str_contains($s, 'ready') || str_contains($s, 'pickup') || str_contains($s, 'collect')) return 'i-key';
    if (str_contains($s, 'deliver') || str_contains($s, 'picked') || str_contains($s, 'handed') || str_contains($s, 'received by')) return 'i-check';
    if (str_contains($s, 'custom') || str_contains($s, 'clear')) return 'i-shield';
    if (str_contains($s, 'warehouse') || str_contains($s, 'received')) return 'i-warehouse';
    if (str_contains($s, 'weigh') || str_contains($s, 'price')) return 'i-tag';
    if (str_contains($s, 'flight') || str_contains($s, 'airline') || str_contains($s, 'left') || str_contains($s, 'departed')) return 'i-plane';
    if (str_contains($s, 'vessel') || str_contains($s, 'load') || str_contains($s, 'sea') || str_contains($s, 'ship')) return 'i-ship';
    if (str_contains($s, 'arriv') || str_contains($s, 'port') || str_contains($s, 'accra') || str_contains($s, 'ghana')) return 'i-pin';
    if (str_contains($s, 'route') || str_contains($s, 'rider')) return 'i-truck';
    return 'i-clock';
}
