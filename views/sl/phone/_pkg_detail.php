<?php
/** What a person may do with one sea package, and what stands under its number: the phone screen PackageDetail.staff.php and the tablet's Sea packages. $d = sl_packageDetailData(). */
$can = $d['can'];
$id = (int) $d['id'];
$pct = (int) round(($d['stage'] - 1) / 4 * 100);
$canHand = $user->cdp_hasPermission(['view_warehouse_delivery', 'warehouse_deliver_package']) && !$d['done'] && in_array((int) $d['shownId'], [4, 6, 32], true); // here with us
$canVerify = $user->cdp_hasPermission('verify_payments') && $d['payCls'] === 'onway';
$canDrive = $user->cdp_hasPermission('assign_driver_package') && !$d['done'] && !$d['con'];
$canPay = cdp_financeEnabled() && in_array($d['payCls'], ['pending', 'overdue'], true) && $user->cdp_hasPermission(['view_global_payments', 'view_payment_list']);
$hand = sl_route('HandOut', ['customer' => $d['owner']['id']]);
$link = function_exists('dl_parcelLink') ? dl_parcelLink('sea', $id) : null;
$rows = [];
if ($can['code']) $rows[] = ['icon' => 'key', 'label' => 'Pickup code', 'attrs' => 'data-sheet="code"'];
if ($can['edit']) $rows[] = ['icon' => 'edit', 'label' => 'Edit package', 'href' => 'customer_package_edit.php?id=' . $id];
if ($can['track']) $rows[] = ['icon' => 'sliders', 'label' => 'Update status', 'attrs' => 'data-sheet="status"'];
if ($canDrive) $rows[] = ['icon' => 'wheel', 'label' => 'Assign rider', 'attrs' => 'data-sheet="rider"'];
if ($link) $rows[] = ['icon' => 'truck', 'label' => 'Delivery history and proof', 'href' => $link['href'], 'sub' => (string) $link['state']];
$rows[] = ['icon' => 'layers', 'label' => 'Custody trail', 'sub' => 'Who had it, where and when', 'href' => 'custody.php?t=sea&id=' . $id];
if ($can['label']) $rows[] = ['icon' => 'print', 'label' => 'Print label', 'href' => 'print_label_package.php?id=' . $id, 'attrs' => 'target="_blank" rel="noopener"'];
if ($can['print']) $rows[] = ['icon' => 'file', 'label' => 'Print package', 'href' => 'print_invoice_package.php?id=' . $id, 'attrs' => 'target="_blank" rel="noopener"'];
if ($user->cdp_hasPermission('send_email_attachment')) $rows[] = ['icon' => 'mail', 'label' => 'Send email', 'href' => sl_route('ComposeMessage', ['order' => $d['trk'], 'user' => $d['owner']['id']])];
if ($d['con']) $rows[] = ['icon' => 'layers', 'label' => 'Container ' . $d['con']['code'], 'href' => sl_route('ConsolidationDetail', ['id' => $d['con']['id'], 'type' => 'sea'])];
if ($can['deliver'] && in_array((int) $d['shownId'], [4, 6, 32], true)) $rows[] = ['icon' => 'check', 'label' => 'Deliver package', 'href' => $canHand ? $hand : 'customer_package_deliver.php?id=' . $id . '&view=web'];
if ($can['delete']) $rows[] = ['icon' => 'trash', 'label' => 'Remove package', 'attrs' => 'data-sheet="delete"', 'bad' => true];
$next = sl_parcelNext($d, 'sea', ['verify' => $canVerify, 'hand' => $canHand, 'track' => $can['track'], 'pay' => $user->cdp_hasPermission(['fs_record_payment', 'manage_account_payments', 'verify_payments', 'verify_consolidate_payment', 'verify_consolidate_package_payment'])]); // the one main button, or null
$meta = array_filter([$d['office'] !== '—' ? explode(',', $d['office'])[0] : '', $d['done'] || $d['eta'] === 'Not set' ? '' : 'due ' . $d['eta'], $d['con'] ? 'container ' . $d['con']['code'] : '']);
