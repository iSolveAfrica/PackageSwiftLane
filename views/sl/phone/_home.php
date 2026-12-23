<?php
/** What the staff home shows, already checked for this person. Used by views/sl/phone/Main.php and views/sl/tablet/Main.php. */
require_once __DIR__ . '/_desk.php';
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/phone_home.php';
require_once CDP_ROOT . '/helpers/sl_role_home.php';
$me = sl_phoneMe();
$ph = sl_phoneHomeData($user);
$rv = sl_roleHome($user, $userData ?? null, $d, $ph);
// Nothing on this screen may lead to a page this person cannot open.
$mayGo = fn($x) => ($x['href'] ?? '') === '' || sl_phoneMayOpen($x['href']);
foreach (['brief', 'queues', 'cards'] as $k) $d[$k] = array_filter($d[$k] ?? [], $mayGo);
$d['queueTotal'] = array_sum(array_map(fn($q) => (int) str_replace(',', '', (string) $q['n']), $d['queues']));
foreach (['work', 'actions'] as $k) $rv[$k] = array_values(array_filter($rv[$k], $mayGo));
$slPhone['tab'] = 'Home';
if ($rv['key'] === 'developer') { $slPhone['nav'] = 'dev'; $slPhone['tab'] = 'Console'; }
$can = fn($p) => $user->cdp_hasPermission($p);
$manager = sl_phoneTabSetFor() === 'admin' && $rv['key'] !== 'developer'; // managers read charts here; the operation itself is on their Shipments screen
$charts = [];
if ($manager) {
    require_once CDP_ROOT . '/views/sl/data/phone_charts.php';
    require_once __DIR__ . '/_charts.php';
    $charts = sl_phoneCharts($user, ['ship', 'money', 'customers', 'stages', 'support', 'people', 'system', 'chats', 'notices']);
    $slPhone['scripts'][] = 'dataJs/sl/phone/charts.js';
}

// Your desk: the briefing cards that need someone (high or medium), plus the work queues.
$brief = array_values(array_filter($d['brief'] ?? [], fn($b) => ($b['tag'] ?? '') !== 'All clear'));
$needs = array_values(array_filter($brief, fn($b) => in_array($b['lvl'], ['hi', 'md'], true)));
$nNeeds = count($needs) + count(array_filter($d['queues'] ?? [], fn($q) => (int) $q['n'] > 0));
$deskSub = array_map(fn($b) => $b['big'] . ' ' . $b['bigS'], array_slice($needs, 0, 3));
if (!$deskSub) {
    foreach (array_slice(array_filter($d['queues'] ?? [], fn($q) => (int) $q['n'] > 0), 0, 3) as $q) $deskSub[] = sl_num($q['n']) . ' ' . strtolower($q['label']);
}
$done = (int) ($d['doneToday'] ?? 0);
$deskPct = $done + $nNeeds > 0 ? sl_pct($done, $done + $nNeeds) : 100;
$pill = ['hi' => ['overdue', 'Needs you'], 'md' => ['pending', 'Watch'], 'ok' => ['delivered', 'Going well'], 'in' => ['delivered', 'Going well']];

$spark = function (array $bars): string {
    $h = '<div class="mx-sp" aria-hidden="true">';
    foreach ($bars as $b) $h .= '<i class="' . h($b['c']) . '" style="' . h($b['h']) . '"></i>';
    return $h . '</div>';
};
$actions = [];
if ($can('add_shipment')) $actions[] = ['plus', 'New shipment', sl_route('NewShipment')];
if ($can(['package_intake', 'add_package'])) $actions[] = ['scan', 'Intake scan', sl_route('PackageIntake')];
if ($can(['view_warehouse_delivery', 'warehouse_deliver_package'])) $actions[] = ['key', 'Hand out', sl_route('HandOut')];
if ($can('dispatch_riders')) $actions[] = ['route', 'Dispatch', sl_route('RiderDispatch')];
if ($can('add_consolidate_shipment')) $actions[] = ['layers', 'Consolidate', sl_route('NewConsolidation')];
if ($can('prealert_list')) $actions[] = ['inbox', 'Pre-alerts', sl_route('PreAlerts')];
if (sl_navAllowed('ops:staff', [])) $actions[] = ['whatsapp', 'WhatsApp', sl_route('CommsInbox')];
if (sl_navAllowed('ai:use', [])) $actions[] = ['ai', 'Ask ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE'), sl_route('StaffAI')];

// Quick actions: the role's own first, then the daily tools, eight at most.
$quick = [];
foreach ($rv['actions'] as $x) $quick[$x['href']] = [$x['icon'], $x['label'], $x['href']];
$ownDesk = in_array($rv['key'], ['developer', 'hr', 'finance', 'cashier'], true); // desks that do not move parcels: only their own work and tools
if (!$ownDesk) foreach ($actions as $x) if (!isset($quick[$x[2]])) $quick[$x[2]] = $x;
$quick = array_slice(array_values($quick), 0, 8);

// The next flight or vessel for people who may see freight: on its way first, then the next to leave.
$next = null;
if ($can('view_freight') && sl_rhHas('cdb_freight_schedules')) {
    $next = sl_rhRow("SELECT id, mode, voyage_no, origin, destination, departs_at, arrives_at, status, capacity_booked, capacity_unit FROM cdb_freight_schedules WHERE status IN ('in_transit','boarding','delayed','scheduled') AND COALESCE(arrives_at, departs_at) >= NOW() - INTERVAL 2 DAY ORDER BY FIELD(status,'in_transit','delayed','boarding','scheduled'), COALESCE(arrives_at, departs_at) LIMIT 1") ?: null;
}
$nextSteps = $next ? ['Scheduled', $next->mode === 'sea' ? 'Loading' : 'Boarding', $next->mode === 'sea' ? 'At sea' : 'In the air', 'Arrived'] : [];
$nextAt = $next ? ['scheduled' => 0, 'boarding' => 1, 'in_transit' => 2][$next->status] ?? (strtotime((string) $next->departs_at) < time() ? 2 : 0) : 0;
$nextSay = $next ? ['scheduled' => 'is scheduled', 'boarding' => $next->mode === 'sea' ? 'is loading' : 'is boarding', 'in_transit' => $next->mode === 'sea' ? 'is at sea' : 'is in the air', 'delayed' => 'is delayed'][$next->status] : '';
$nextWhen = $next ? ($nextAt < 2 ? 'leaves ' . sl_date($next->departs_at, 'D j M, H:i') : ($next->arrives_at ? 'due ' . sl_date($next->arrives_at, 'D j M, H:i') : 'no arrival time yet')) : '';
$nextBooked = $next && (float) $next->capacity_booked > 0 ? sl_num($next->capacity_booked) . ' ' . (['pkgs' => 'parcels', 'ft3' => 'ft³'][$next->capacity_unit] ?? $next->capacity_unit) . ' booked, ' : '';

// The desk: the role's work first, then what the briefing says needs someone.
$desk = [];
foreach ($rv['work'] as $w) $desk[] = [$w['icon'], $w['title'], $w['sub'], $w['pill'], $w['cls'] === 'overdue', $w['href']];
$nWork = count($desk);
if (!$ownDesk) foreach ($needs as $b) if (count($desk) < 3) $desk[] = ['alert', $b['big'] . ' ' . $b['bigS'], (string) $b['d'], $b['lvl'] === 'hi' ? 'Now' : 'Watch', $b['lvl'] === 'hi', $b['href']];
$deskTop = array_slice($desk, 0, 3);
$nNeeds = $ownDesk ? count($desk) : max($nNeeds, count($desk));
$brief = $ownDesk ? [] : $brief;
$deskAll = $done + $nNeeds;
$ring = $deskAll > 0 ? $done / $deskAll : 1;
$moreWork = array_slice($rv['work'], 3);

// My shift today (Staff & Branches), for the button beside "Open my desk".
$shift = sl_rhHas('cdb_staff_shifts') ? sl_rhRow("SELECT status, start_time, end_time, check_in_at FROM cdb_staff_shifts WHERE user_id = :u AND shift_date = CURDATE() AND status <> 'cancelled' ORDER BY id DESC LIMIT 1", [':u' => (int) $user->uid]) : null;
$deskHref = is_file(CDP_ROOT . '/my_queue.php') ? 'my_queue.php' : sl_route('Workspace');
$shiftL = 'My shifts';
if ($shift && $shift->status === 'checked_in' && $shift->check_in_at) { $m = max(0, (int) ((time() - strtotime($shift->check_in_at)) / 60)); $shiftL = 'On shift ' . floor($m / 60) . 'h ' . ($m % 60) . 'm'; }
elseif ($shift && $shift->status === 'scheduled') $shiftL = 'Starts ' . substr((string) $shift->start_time, 0, 5);
elseif ($shift && $shift->status === 'completed') $shiftL = 'Shift done';

$site = trim((string) ($core->site_name ?? '')) ?: 'Swift Lane';
$wsPlace = $rv['place'] !== '' ? $rv['place'] : $rv['scope'];
$chips = array_values(array_filter($rv['chips'], fn($c) => $c['href'] !== ''));
sl_phoneMore(); // Mr. GEE is in the workspace sheet of this screen, so no floating button over the content
$wsRows = sl_phoneSheetRow(['icon' => 'grid', 'label' => 'My profile', 'sub' => 'Your work, activity and settings', 'href' => sl_route('Workspace')]);
if (sl_navAllowed('ops:staff', [])) $wsRows .= sl_phoneSheetRow(['icon' => 'warehouse', 'label' => 'Staff and branches', 'sub' => 'Who works where today', 'href' => sl_route('StaffHub')]);
if ($chips) $wsRows .= sl_phoneSheetRow(['icon' => 'users', 'label' => 'View the app as another role', 'sub' => 'People below your own rank', 'href' => 'departments.php']);
if (sl_navAllowed('ai:use', [])) $wsRows .= sl_phoneSheetRow(['icon' => 'ai', 'label' => 'Ask ' . cdp_kingName(), 'sub' => 'About anything in the system', 'attrs' => 'data-sl-ai data-sheet-close']);
$wsRows .= sl_phoneSheetRow(['icon' => 'monitor', 'label' => 'View the full website', 'sub' => 'The computer layout, on this phone', 'href' => 'index.php?view=web']);
sl_phoneSheet('ws', 'Where you work', '<p class="mx-note dsk-note">' . h($rv['label'] . ' · ' . $rv['scope']) . '</p>' . $wsRows);
