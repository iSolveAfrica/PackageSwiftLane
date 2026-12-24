<?php
/** What a staff member may do with the air shipment in $d (sl_shipmentDetailData()), as rows and flags. Used by the phone and tablet screens. */
require_once CDP_ROOT . '/helpers/delivery_service.php';
$id = (int) $d['id'];
$o = sl_row('SELECT * FROM cdb_add_order WHERE order_id = :id', [':id' => $id]);
$acts = [];
foreach ($o ? sl_shipmentActions($user, $o, false) : [] as $a) $acts[$a['action'] ?? $a['dialog'] ?? $a['label']] = $a;
$pk = $d['pickup'] ?? ['assigned' => false];
$done = !empty($d['ch']['done']);
$steps = count($d['steps']); // the published journey has ten steps
$pct = (int) round(($d['step'] - 1) / max(1, $steps - 1) * 100);
$items = implode(', ', array_map(fn($i) => ($i['qty'] > 1 ? $i['qty'] . '× ' : '') . $i['desc'], $d['items']));
$declared = (float) ($d['ch']['declared'] ?? 0);
$insured = array_sum(array_map(fn($c) => $c['l'] === 'Insurance' ? $c['v'] : 0, $d['ch']['charges'] ?? []));
$canHand = $user->cdp_hasPermission(['view_warehouse_delivery', 'warehouse_deliver_package']) && !$done && !in_array((int) $d['statusId'], [12, 21], true) && in_array((int) $d['shownId'], [4, 6, 32], true); // here with us: not refused, cancelled or still on the way
$hand = sl_route('HandOut', ['customer' => $d['sender']['id']]);
$link = function_exists('dl_parcelLink') ? dl_parcelLink('air', $id) : null;
$track = sl_route('ShipmentTracking', ['id' => $id]);
$phone = $d['sender']['phone'] !== '—' ? preg_replace('/\D+/', '', (string) $d['sender']['phone']) : '';
$mail = $acts['Send email']['href'] ?? '';
$canCode = !empty($pk['assigned']) || $canHand;
$rows = [];
if ($canCode) $rows[] = ['icon' => 'key', 'label' => 'Pickup code', 'attrs' => 'data-sheet="code"'];
if ($d['canEdit']) $rows[] = ['icon' => 'edit', 'label' => 'Edit shipment', 'href' => 'courier_edit.php?id=' . $id];
if (isset($acts['Accept shipment'])) $rows[] = ['icon' => 'check', 'label' => 'Accept shipment', 'href' => $acts['Accept shipment']['href']];
if ($d['canTrack']) $rows[] = ['icon' => 'sliders', 'label' => 'Update status', 'href' => $track];
if (isset($acts['driver'])) $rows[] = ['icon' => 'wheel', 'label' => $d['driver'] ? 'Change rider' : 'Assign rider', 'attrs' => 'data-sheet="rider"'];
$rows[] = ['icon' => 'route', 'label' => 'Shipment tracking', 'href' => $track];
if ($link) $rows[] = ['icon' => 'truck', 'label' => 'Delivery history and proof', 'href' => $link['href'], 'sub' => (string) $link['state']];
$rows[] = ['icon' => 'layers', 'label' => 'Custody trail', 'sub' => 'Who had it, where and when', 'href' => 'custody.php?t=air&id=' . $id];
if ($d['canLabel']) $rows[] = ['icon' => 'print', 'label' => 'Print label', 'href' => sl_route('Label4x6', ['id' => $id]), 'attrs' => 'target="_blank" rel="noopener"'];
if ($d['canPrint']) $rows[] = ['icon' => 'file', 'label' => 'Print shipment', 'href' => 'print_inv_ship.php?id=' . $id, 'attrs' => 'target="_blank" rel="noopener"'];
if ($mail !== '') $rows[] = ['icon' => 'mail', 'label' => 'Send email', 'href' => $mail];
if ($d['canVerify']) $rows[] = ['icon' => 'dollar', 'label' => 'Verify payment', 'href' => 'payments_verify.php'];
if (!empty($d['canClear'])) $rows[] = ['icon' => 'check', 'label' => 'Clear for delivery', 'sub' => 'Accounts lets it be handed over', 'attrs' => 'data-sheet-close data-sl-action="ajax/sl/shipment_action_ajax.php" data-p-op="clear_delivery" data-p-id="' . $id . '" data-sl-confirm="Clear ' . h($d['track']) . ' for delivery? It can then be handed over, also if it is not paid." data-sl-reload'];
if ($d['consol']) $rows[] = ['icon' => 'layers', 'label' => 'Consolidation ' . $d['consol']['code'], 'href' => sl_route('ConsolidationDetail', ['id' => $d['consol']['id']])];
$rows[] = ['icon' => 'eye', 'label' => 'Public tracking page', 'href' => $d['publicUrl'], 'attrs' => 'target="_blank" rel="noopener"'];
if ($canHand) $rows[] = ['icon' => 'check', 'label' => 'Deliver package', 'href' => $hand];
if (isset($acts['cancel'])) $rows[] = ['icon' => 'x', 'label' => 'Cancel shipment', 'attrs' => 'data-sheet="cancel"', 'bad' => true];
if (isset($acts['delete'])) $rows[] = ['icon' => 'trash', 'label' => 'Remove shipment', 'attrs' => 'data-sheet="delete"', 'bad' => true];
$next = sl_parcelNext($d, 'air', ['verify' => $d['canVerify'], 'hand' => $canHand, 'track' => $d['canTrack'], 'pay' => $user->cdp_hasPermission(['fs_record_payment', 'manage_account_payments', 'verify_payments', 'verify_consolidate_payment', 'verify_consolidate_package_payment'])]); // the one main button, or null
$meta = array_filter([$d['carrier'], $done || $d['eta'] === 'Not set' ? '' : 'due ' . $d['eta'], $d['consol'] ? 'in ' . $d['consol']['code'] : '', 'step ' . $d['step'] . ' of ' . $steps]);
