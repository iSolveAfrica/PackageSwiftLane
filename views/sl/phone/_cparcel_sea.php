<?php
/** One sea package of the customer, phone and tablet: where it is, what it costs and its pickup code, from $d = sl_packageDetailData(). */
if (in_array((int) ($d['raw'] ?? 0), [6, 32], true)) $d['st'] = 'Ready for pickup'; // the customer's word for the status
$stage = max(1, min(5, (int) ($d['stage'] ?? 1)));
$ready = in_array((int) ($d['raw'] ?? 0), [6, 32], true);
$done = !empty($d['done']);
$unpaid = !empty($d['can']['pay']);
$pct = $done ? 100 : (int) round($stage / 5 * 100);
$boxN = (int) ($d['boxN'] ?? 0);
$what = $boxN > 1 ? $boxN . ' boxes' : (($d['boxes'][0]['what'] ?? '') !== '' ? mb_strimwidth((string) $d['boxes'][0]['what'], 0, 26, '…') : '1 box');
$events = (array) ($d['events'] ?? []);          // newest first
$steps = (array) ($d['steps'] ?? []);
$todo = array_slice($steps, $stage);
$code = $d['code'] ?? ['verified' => false, 'live' => null];
$digits = '';
if ($ready && !$done && empty($code['verified']) && sl_tableExists('cdb_pickup_codes')) {
    try { $live = cdp_pickupCodeLiveFor('sea', [(int) $d['id']]); $digits = !empty($live[0]) && ctype_digit((string) $live[0]->code) && !empty($live[0]->last_sent_at) ? (string) $live[0]->code : ''; } catch (Throwable $e) { $digits = ''; }
}
$journey = sl_route('PackageDetail', ['id' => (int) $d['id'], 'journey' => 1]);
$deliverHref = sl_route('DeliveryRequest', ['parcel' => (int) $d['id'], 'module' => 'sea']);
$hub = (string) ($d['office'] ?? '');
