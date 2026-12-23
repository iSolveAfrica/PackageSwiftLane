<?php
/**
 * M-Home: the staff home screen on a phone. $d = views/sl/data/overview.php, plus views/sl/data/phone_home.php.
 * The top of the screen is the role home of the design (M-HSuper, M-HAdmin, M-HBranch, M-HOps, M-HWh, M-HDispatch,
 * M-HCs, M-HFin, M-HCash, M-HHr, M-HDev, M-HAgent, helpers/sl_role_home.php): workspace line, identity card, the next
 * flight or vessel (.v2-next), the desk card with what needs this person, four role KPIs, more work, quick actions,
 * the numbers of the operation behind tabs, live activity and "Your menu".
 */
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
$tile = fn(string $href, string $in) => sl_phoneMayOpen($href) ? '<a class="mx-kt" href="' . h($href) . '">' . $in . '</a>' : '<div class="mx-kt">' . $in . '</div>';
$slPhone['tab'] = 'Home';
if ($rv['key'] === 'developer') { $slPhone['nav'] = 'dev'; $slPhone['tab'] = 'Console'; }
$greet = (int) date('G') < 12 ? 'Good morning' : ((int) date('G') < 17 ? 'Good afternoon' : 'Good evening');
$can = fn($p) => $user->cdp_hasPermission($p);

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

$pulse = [];
foreach ($d['pulse'] ?? [] as $x) $pulse[$x['l']] = $x;
$cards = [];
foreach ($d['cards'] ?? [] as $c) $cards[$c['key']] = $c;
$transit = (int) str_replace(',', '', (string) ($pulse['In transit']['v'] ?? 0));
$inBay = (int) ($d['warehouse']['used'] ?? 0);
$out = $cards['delivery']['sub'][0]['n'] ?? ($pulse['Out for delivery']['v'] ?? '0');
$riders = (int) ($d['pickups']['drivers'] ?? 0);
$regToday = 0;
foreach ($d['deskStats'] ?? [] as $s) if ($s['label'] === 'Registered today') $regToday = (int) $s['n'];
if (isset($pulse['Registered today'])) $regToday = (int) str_replace(',', '', (string) $pulse['Registered today']['v']);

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

$why = ['superadmin' => 'You see every module, branch and setting, and can view the app as any role.', 'admin' => 'You see everything except developer tools.'][$rv['key']] ?? sl_deskRule($rv['why']);
$site = trim((string) ($core->site_name ?? '')) ?: 'Swift Lane';
$wsPlace = $rv['place'] !== '' ? $rv['place'] : $rv['scope'];
$chips = array_values(array_filter($rv['chips'], fn($c) => $c['href'] !== ''));
$menuGroups = sl_navResolve('');
$slPhone['scripts'][] = 'dataJs/sl/phone/staff_menu.js';
sl_phoneMore(); // Mr. GEE is in the workspace sheet of this screen, so no floating button over the content
$wsRows = sl_phoneSheetRow(['icon' => 'grid', 'label' => 'My workspace', 'sub' => 'Shift, tasks and requests', 'href' => sl_route('Workspace')]);
if (sl_navAllowed('ops:staff', [])) $wsRows .= sl_phoneSheetRow(['icon' => 'warehouse', 'label' => 'Staff and branches', 'sub' => 'Who works where today', 'href' => sl_route('StaffHub')]);
$wsRows .= sl_phoneSheetRow(['icon' => 'users', 'label' => 'Roles and departments', 'sub' => $chips ? 'See the app as another role' : 'Why you see this home', 'href' => 'departments.php']);
if (sl_navAllowed('ai:use', [])) $wsRows .= sl_phoneSheetRow(['icon' => 'ai', 'label' => 'Ask ' . cdp_kingName(), 'sub' => 'About anything in the system', 'attrs' => 'data-sl-ai data-sheet-close']);
$wsRows .= sl_phoneSheetRow(['icon' => 'monitor', 'label' => 'View the full website', 'sub' => 'The computer layout, on this phone', 'href' => 'index.php?view=web']);
sl_phoneSheet('ws', 'Where you work', '<p class="mx-note dsk-note">' . h($rv['label'] . ' · ' . $rv['scope']) . '</p>' . $wsRows);

// More of the desktop dashboard on the phone: the "today" cards, work queues, the 14-day forecast,
// the US packages pipeline and live shipments (all already in $d, scoped to this user's permissions).
$ovBars = function (array $bars): string {
    if (!$bars) return '';
    $o = '<div class="ph-sb" aria-hidden="true">';
    $n = count($bars);
    foreach ($bars as $i => $b) $o .= '<i class="' . ($i === $n - 1 ? 'now' : '') . '" style="' . h($b['s'] ?? '') . '"></i>';
    return $o . '</div>';
};
$todayCards = array_values(array_filter($d['cards'] ?? [], fn($c) => ($c['big'] ?? '') !== ''));
$queues = array_values($d['queues'] ?? []);
usort($queues, fn($a, $b) => ((int) $b['n'] > 0) <=> ((int) $a['n'] > 0));
$fc = $d['fc'] ?? [];
$fcSum = 0;
foreach ($fc as $f) if (preg_match('/: (\d+) expected/', (string) $f['tip'], $m)) $fcSum += (int) $m[1];
$pipe = $can('view_package_list') ? ($d['pipe'] ?? []) : [];
$tracks = array_slice($d['tracking']['items'] ?? [], 0, 5);
$wh = $d['warehouse'] ?? [];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-ops.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-home.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-rv.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<header class="mx-top"><a class="mx-av" href="<?= h(sl_route('Workspace')) ?>" aria-label="My account"><?= h($me['ini']) ?><i aria-hidden="true"></i></a><div class="mx-ttl"><h1><?= h($me['first']) ?></h1><small><span data-sl-greet><?= h($greet) ?></span> · <?= h($rv['label']) ?><?= $rv['place'] !== '' ? h(' · ' . $rv['place']) : '' ?></small></div><?= sl_phoneIcon('search', 'Search', sl_route('LockerSearch')) . sl_phoneIcon('bell', 'Notifications', sl_route('Notifications'), $ph['unread']) ?></header>
<main class="mx-body" data-sm-me="<?= (int) $user->uid ?>">
<button type="button" class="v2-ws" data-sheet="ws" aria-haspopup="dialog" aria-label="<?= h('Workspace ' . $site . ', ' . $wsPlace . '. More about where you work') ?>"><i class="ic ic-sm i-warehouse" aria-hidden="true"></i><span><b><?= h($site) ?></b> · <?= h($wsPlace) ?></span><i class="ic ic-sm i-down" aria-hidden="true"></i></button>
<section class="mx-card rv-id"><?= $rv['badge'] ?><div class="mx-rm"><b><?= h($rv['label']) ?></b><small><?= h($rv['scope']) ?></small><small><?= $rv['menuItems'] ? h(sl_num($rv['menuItems']) . ' menu item' . ($rv['menuItems'] === 1 ? '' : 's') . ' · ' . $rv['menuGroups'] . ' group' . ($rv['menuGroups'] === 1 ? '' : 's')) : 'Menu not available' ?></small></div></section>
<p class="mx-note rv-why"><i class="ic ic-sm i-shield" aria-hidden="true"></i><span><?= h($why) ?></span></p>
<?php if ($ph['fx'] !== ''): ?>
<div class="mx-fx"><i class="ic ic-sm i-globe" aria-hidden="true"></i><span>USD <b><?= h($ph['fx']) ?></b></span><small>GH₵ · our rate</small></div>
<?php endif; ?>
<?php if ($next): ?>
<a class="mx-card v2-next" href="<?= h(sl_route('FreightSchedule', ['id' => (int) $next->id])) ?>" aria-label="<?= h(($next->mode === 'sea' ? 'Vessel ' : 'Flight ') . $next->voyage_no . ' ' . $nextSay) ?>"><?= sl_phoneRoute($nextSteps, $nextAt) ?><div class="v2-last"><i class="ic ic-sm i-<?= $next->mode === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i><span><b><?= h($next->voyage_no . ' ' . $nextSay) ?>.</b> <?= h($next->origin . ' to ' . $next->destination . ', ' . $nextBooked . $nextWhen) ?>.</span></div></a>
<?php endif; ?>
<section class="dk-card"><div class="dk-top"><div class="dk-ring" role="img" aria-label="<?= h($done . ' of ' . $deskAll . ' done today') ?>"><svg viewBox="0 0 64 64" aria-hidden="true"><circle class="t" cx="32" cy="32" r="27"></circle><circle class="v" cx="32" cy="32" r="27" stroke-dasharray="169.6" stroke-dashoffset="<?= round(169.6 * (1 - $ring), 1) ?>"></circle></svg><b><?= (int) $done ?><small>/<?= (int) $deskAll ?></small></b></div><div class="dk-t"><small>Your desk · <?= h(date('D j M')) ?></small><b><?= $nNeeds ? h($nNeeds . ' thing' . ($nNeeds === 1 ? '' : 's') . ' need' . ($nNeeds === 1 ? 's' : '') . ' you') : 'Nothing needs you' ?></b><span><?= h($done . ' done today' . ($shift && $shift->end_time ? ' · shift ends ' . substr((string) $shift->end_time, 0, 5) : '')) ?></span></div></div>
<?php if ($deskTop): ?><div class="dk-items"><?php foreach ($deskTop as [$di, $dt, $ds, $dp, $dbad, $dh]): ?><a href="<?= h($dh) ?>"><span class="dk-ic<?= $dbad ? ' bad' : '' ?>"><i class="ic i-<?= h($di) ?>" aria-hidden="true"></i></span><span class="dk-tx"><b><?= h($dt) ?></b><?php if ($ds !== ''): ?><small><?= h($ds) ?></small><?php endif; ?></span><em class="<?= $dbad ? 'bad' : '' ?>"><?= h($dp) ?></em></a><?php endforeach; ?></div><?php endif; ?>
<div class="dk-foot"><a class="dk-go" href="<?= h($deskHref) ?>">Open my desk<i class="ic ic-sm i-right" aria-hidden="true"></i></a><a class="dk-sec" href="<?= sl_navAllowed('ops:member', []) ? 'attendance.php' : h(sl_route('Workspace')) ?>"><i class="ic ic-sm i-clock" aria-hidden="true"></i><?= h($shiftL) ?></a></div></section>
<?php if ($rv['kpis']): ?>
<section class="mx-k c2">
<?php foreach ($rv['kpis'] as $k): ?>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-<?= h($k['icon']) ?>" aria-hidden="true"></i></span><small><?= h($k['label']) ?></small></div><b><?= h($k['value']) ?></b><?php if ($k['note'] !== ''): ?><em class="<?= h($k['trend']) ?>"><?= h($k['note']) ?></em><?php endif; ?><?= $k['spark'] ? $spark($k['spark']) : '' ?></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($chips): ?>
<div class="mx-sec"><h2>View the app as</h2><a href="departments.php">All roles</a></div>
<div class="rv-chips"><?php foreach ($chips as $c): ?><a href="<?= h($c['href']) ?>" aria-label="<?= h('View the app as ' . $c['label'] . ', ' . $c['who']) ?>"><?= sl_roleHomeBadge($c['key'], 24) ?><?= h($c['label']) ?></a><?php endforeach; ?></div>
<?php endif; ?>
<?php if ($moreWork): ?>
<div class="mx-sec"><h2>Your work today</h2></div>
<section class="mx-card mx-list">
<?php foreach ($moreWork as $w): ?>
<a class="mx-row" href="<?= h($w['href']) ?>"><span class="mx-li"><i class="ic i-<?= h($w['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($w['title']) ?></b><?php if ($w['sub'] !== ''): ?><small><?= h($w['sub']) ?></small><?php endif; ?></span><span class="mx-rr"><span class="sl-pill <?= h($w['cls']) ?>"><?= h($w['pill']) ?></span></span></a>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($brief): ?>
<div class="mx-pc">
<?php foreach (array_slice($brief, 0, 6) as $b): $pl = $pill[$b['lvl']] ?? $pill['in']; ?>
<div><span class="sl-pill <?= h($pl[0]) ?>"><?= h($pl[1]) ?></span><b><?= h($b['big'] . ' ' . $b['bigS']) ?></b><small><?= h($b['d']) ?></small><a class="mx-lnk" href="<?= h($b['href']) ?>"><?= h($b['cta']) ?> →</a></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($quick): ?>
<div class="mx-sec"><h2>Quick actions</h2></div>
<section class="mx-act c4">
<?php foreach ($quick as $a): ?><a href="<?= h($a[2]) ?>"><span><i class="ic i-<?= h($a[0]) ?>" aria-hidden="true"></i></span><small><?= h($a[1]) ?></small></a><?php endforeach; ?>
</section>
<?php endif; ?>
<?php
$tabs = ['now' => 'Now'];
if ($todayCards) $tabs['today'] = 'Today';
if ($queues) $tabs['queues'] = 'Queues';
if ($fc || $pipe) $tabs['in'] = 'Arrivals';
if ($tracks) $tabs['move'] = 'On the move';
$showOps = !in_array($rv['key'], ['developer', 'hr'], true);
if ($showOps): ?>
<div class="mx-sec"><h2>The operation</h2><small class="ph-clock" data-sl-clock><?= h($d['clock'] ?? date('H:i')) ?></small></div>
<div class="mx-seg" role="tablist" aria-label="The operation" data-v2-tabs><?php foreach ($tabs as $tk => $tl): ?><button type="button" role="tab" aria-controls="op-<?= $tk ?>" aria-selected="<?= $tk === 'now' ? 'true' : 'false' ?>" class="<?= $tk === 'now' ? 'on' : '' ?>"><?= h($tl) ?></button><?php endforeach; ?></div>
<div class="dsk-pane" id="op-now" role="tabpanel" aria-label="Now">
<section class="mx-k c2">
<?php ob_start(); ?><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-plane" aria-hidden="true"></i></span><small>In transit</small></div><b><?= h(sl_num($transit)) ?></b><em class="<?= $regToday ? 'up' : '' ?>">+<?= h(sl_num($regToday)) ?> today</em><?= $spark($ph['sparkAir']) ?><?= $tile(sl_route('AirShipments', ['status' => 3]), (string) ob_get_clean()) ?>
<?php ob_start(); ?><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-warehouse" aria-hidden="true"></i></span><small>In warehouse</small></div><b><?= h(sl_num($inBay)) ?></b><em class=""><?= h(sl_num($d['warehouse']['awaiting'] ?? 0)) ?> ready</em><?= $spark($ph['sparkSea']) ?><?= $tile(sl_route('Warehouse'), (string) ob_get_clean()) ?>
<?php ob_start(); ?><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-truck" aria-hidden="true"></i></span><small>Out for delivery</small></div><b><?= h($out) ?></b><em class=""><?= h($riders . ' rider' . ($riders === 1 ? '' : 's')) ?></em><?= $spark($ph['sparkOut']) ?><?= $tile(sl_route('DeliveryTracking'), (string) ob_get_clean()) ?>
<?php if ($ph['paid'] !== null): ?>
<?php ob_start(); ?><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-dollar" aria-hidden="true"></i></span><small>Paid today</small></div><b><?= h(sl_money($ph['paid']['today'])) ?></b><em class="<?= $ph['paid']['up'] ? 'up' : '' ?>"><?= h($ph['paid']['note']) ?></em><?= $spark($ph['paid']['spark']) ?><?= $tile(sl_route('FinancialOverview'), (string) ob_get_clean()) ?>
<?php else: ?>
<?php ob_start(); ?><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><small>Delivered today</small></div><b><?= h($pulse['Delivered today']['v'] ?? '0') ?></b><em class="">since midnight</em><?= $spark($ph['sparkOut']) ?><?= $tile(sl_route('AirShipments', ['status' => 8]), (string) ob_get_clean()) ?>
<?php endif; ?>
</section>
<section class="mx-card mx-bars"><div class="mx-bh"><b>Parcels received this week</b><small><?= h($ph['week']['split']) ?></small></div><div class="mx-bc" role="img" aria-label="<?= h('Parcels received per day, last 7 days: ' . implode(', ', array_column($ph['week']['bars'], 't'))) ?>">
<?php foreach ($ph['week']['bars'] as $b): ?><span class="<?= h($b['c']) ?>" title="<?= h($b['t']) ?>"><i style="<?= h($b['h']) ?>"></i><small><?= h($b['l']) ?></small></span><?php endforeach; ?>
</div></section>
</div>
<?php if ($todayCards): ?>
<div class="dsk-pane" id="op-today" role="tabpanel" aria-label="Today" hidden>
<?php foreach ($todayCards as $c): ?>
<a class="mx-card ph-tc t-<?= h($c['tone'] ?? '') ?>" href="<?= h($c['href']) ?>">
<div class="ph-tc-h"><span class="ph-tc-ic"><i class="ic ic-sm <?= h($c['icon']) ?>" aria-hidden="true"></i></span><small><?= h($c['eyebrow']) ?></small><?php if (!empty($c['alert'])): ?><span class="sl-pill overdue"><?= h($c['alert']) ?></span><?php else: ?><i class="ic ic-sm i-right ph-go" aria-hidden="true"></i><?php endif; ?></div>
<b class="ph-tc-big"><?= h($c['big']) ?></b>
<?php if (($c['lede'] ?? '') !== ''): ?><small class="ph-tc-lede"><?= h($c['lede']) ?></small><?php endif; ?>
<?php if (!empty($c['sub'])): ?><div class="ph-tc-sub" style="--n:<?= min(4, count($c['sub'])) ?>"><?php foreach (array_slice($c['sub'], 0, 4) as $x): ?><span><b><?= h($x['n']) ?></b><small><?= h($x['l']) ?></small></span><?php endforeach; ?></div><?php endif; ?>
<?= $ovBars($c['bars'] ?? []) ?>
<?php if (($c['barsL'] ?? '') !== ''): ?><div class="ph-tc-f"><span><?= h($c['barsL']) ?></span><span><?= h($c['barsR'] ?? '') ?></span></div><?php endif; ?>
</a>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($queues): ?>
<div class="dsk-pane" id="op-queues" role="tabpanel" aria-label="Queues" hidden>
<div class="mx-sec"><h2>Work queues</h2><small class="ph-clock"><?= h(sl_num($d['queueTotal'] ?? 0)) ?> waiting</small></div>
<section class="mx-card mx-list ph-q">
<?php foreach (array_slice($queues, 0, 8) as $q): $qn = (int) $q['n']; ?>
<a class="mx-row<?= $qn ? '' : ' zero' ?>" href="<?= h($q['href']) ?>"><span class="mx-li" style="color:<?= h($q['tone'] ?? 'var(--ink-2)') ?>"><i class="ic ic-sm <?= h($q['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($q['label']) ?></b><small><?= h($q['sub']) ?></small></span><span class="ph-cnt"><?= h(sl_num($qn)) ?></span></a>
<?php endforeach; ?>
</section>
</div>
<?php endif; ?>

<?php if ($fc || $pipe): ?>
<div class="dsk-pane" id="op-in" role="tabpanel" aria-label="Arrivals" hidden>
<?php if ($fc): ?>
<section class="mx-card mx-bars ph-fc"><div class="mx-bh"><b>Arrivals, next 14 days</b><span class="sl-pill <?= h($d['fcPill'] ?? '') ?>"><?= h($d['fcNote'] ?? '') ?></span></div>
<div class="ph-fc-c" role="img" aria-label="<?= h('Parcels expected at the hub, next 14 days: ' . sl_num($fcSum) . ' in total') ?>">
<?php foreach ($fc as $f): ?><span class="<?= h($f['c']) ?>" title="<?= h($f['tip']) ?>"><i style="<?= h($f['h']) ?>"></i><small><?= h($f['l'] !== '' ? explode(' ', $f['l'])[1] ?? $f['l'] : '') ?></small></span><?php endforeach; ?>
<em class="ph-cap" style="<?= h($d['capY'] ?? '') ?>"></em>
</div>
<div class="ph-fc-f"><span><b><?= h(sl_num($fcSum)) ?></b> expected</span><span><?= h($d['capacityLabel'] ?? '') ?></span></div>
<?php if (!empty($wh)): ?><div class="ph-wh"><div><small>In the bays</small><b><?= h(sl_num($wh['used'] ?? 0)) ?><?= !empty($wh['capacity']) ? '<em>/' . h(sl_num($wh['capacity'])) . '</em>' : '' ?></b></div><div><small>Arriving</small><b><?= h(sl_num($wh['arriving'] ?? 0)) ?></b></div><div><small>Ready to collect</small><b><?= h(sl_num($wh['awaiting'] ?? 0)) ?></b></div></div>
<?php if (!empty($wh['capacity'])): ?><div class="ph-meter" role="img" aria-label="<?= (int) $wh['pct'] ?>% of the bays used"><i style="width:<?= min(100, (int) $wh['pct']) ?>%" class="<?= (int) $wh['pct'] >= 90 ? 'bad' : ((int) $wh['pct'] >= 75 ? 'warn' : '') ?>"></i></div><?php endif; ?><?php endif; ?>
</section>
<?php endif; ?>

<?php if ($pipe): ?>
<div class="mx-sec"><h2>US packages</h2><?php if (sl_phoneMayOpen(sl_route('SeaPackages'))): ?><a href="<?= h(sl_route('SeaPackages')) ?>">Open</a><?php endif; ?></div>
<div class="ph-pipe">
<?php foreach ($pipe as $k => $st): ?><div><span class="ph-pipe-ic"><i class="ic ic-sm <?= h($st['icon']) ?>" aria-hidden="true"></i></span><b><?= h(sl_num($st['n'])) ?></b><span><?= h($st['label']) ?></span><small><?= h($st['sub']) ?></small></div><?php endforeach; ?>
</div>
<?php if (!empty($d['departures']) || !empty($d['carriers'])): ?>
<section class="mx-card ph-dep">
<?php foreach ($d['departures'] ?? [] as $dep): ?><div class="ph-dep-r"><span class="mx-li"><i class="ic ic-sm <?= h($dep['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($dep['title']) ?></b><small><?= h($dep['sub']) ?></small></span><span class="ph-cnt"><?= (int) $dep['n'] ?> pkgs</span></div><?php endforeach; ?>
<?php if (!empty($d['carriers'])): ?><div class="ph-car"><small>Collected by carrier · 30 days</small><?php foreach (array_slice($d['carriers'], 0, 4) as $c): ?><div><?= cdp_carrierMark((int) ($c['id'] ?? 0), (string) $c['name'], 'xs', true) ?><span class="ph-car-b"><i style="width:<?= (int) $c['w'] ?>%"></i></span><b><?= (int) $c['pct'] ?>%</b></div><?php endforeach; ?></div><?php endif; ?>
</section>
<?php endif; ?>
<?php endif; ?>

</div>
<?php endif; ?>
<?php if ($tracks): ?>
<div class="dsk-pane" id="op-move" role="tabpanel" aria-label="On the move" hidden>
<div class="mx-sec"><h2>Shipments on the move</h2><a href="<?= h(sl_route('LiveTracking')) ?>">Track all</a></div>
<section class="mx-card mx-list ph-trk">
<?php foreach ($tracks as $t): ?>
<a class="mx-row" href="<?= h($t['href']) ?>"><span class="mx-li <?= $t['mode'] === 'sea' ? 'sea' : 'air' ?>"><i class="ic ic-sm <?= $t['mode'] === 'sea' ? 'i-ship' : 'i-plane' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b class="mono"><?= h($t['code']) ?></b><small><?= h(trim($t['customer'] . ' · ' . ($t['from']['city'] ?? '') . ' → ' . ($t['to']['city'] ?? ''), ' ·→')) ?></small><span class="ph-trk-p" aria-hidden="true"><i style="width:<?= (int) $t['pct'] ?>%"></i></span></span><span class="ph-trk-r"><span class="sl-pill <?= h($t['cls']) ?>"><?= h($t['st']) ?></span><small class="<?= h($t['estCls']) ?>"><?= h($t['estimate'] === 'On time' ? 'ETA ' . $t['etaShort'] : $t['estimate']) ?></small></span></a>
<?php endforeach; ?>
</section>
</div>
<?php endif; ?>

<?php endif; ?>
<div class="mx-sec"><h2><?= $can('view_activity_logs') ? 'Live activity' : 'Your recent activity' ?></h2><?php if ($can('view_activity_logs')): ?><a href="<?= h(sl_route('ActivityLogs')) ?>">All</a><?php endif; ?></div>
<?php if ($ph['activity']): ?>
<section class="mx-card mx-list">
<?php foreach ($ph['activity'] as $a): ?>
<div class="mx-row<?= $a['bad'] ? ' bad' : '' ?>"><span class="mx-ava"><?= h($a['ini']) ?></span><span class="mx-rm"><b><?= h(ucfirst($a['what'])) ?></b><small><?= h($a['who'] . ($a['sub'] !== '' ? ' · ' . $a['sub'] : '')) ?></small></span><span class="mx-rr"><small><?= h(str_replace(' ago', '', $a['at'])) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('activity', 'Nothing recorded yet', 'Work done in the system shows up here as it happens.') ?></section>
<?php endif; ?>
<div class="mx-sec"><h2>Your menu</h2></div>
<p class="mx-note">Only what <?= h(in_array($rv['key'], ['superadmin', 'admin', 'hr'], true) ? $rv['label'] : 'your role (' . $rv['label'] . ')') ?> can open.<?= $rv['key'] === 'superadmin' ? '' : ' Ask a super admin for more access.' ?></p>
<?= sl_deskGroups($menuGroups, 'Chat') ?>
<?php if ($chips): ?>
<a class="mx-card mx-row" href="departments.php"><span class="mx-li"><i class="ic i-users" aria-hidden="true"></i></span><span class="mx-rm"><b>View the app as another role</b><small>Only people below your own rank</small></span><i class="ic ic-sm i-right mx-ch" aria-hidden="true"></i></a>
<?php endif; ?>
</main>
