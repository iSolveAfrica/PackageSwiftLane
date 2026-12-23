<?php
/**
 * M-Workspace: your profile on a phone, opened from your name: "My work" (shift, tasks, numbers, what you did) and "Settings" (?tab=settings). The web page fills itself from ajax/staffops/staffops_ajax.php?action=workspace;
 * the phone screen prints the same data (cdp_staffWorkspace(), the signed-in person's own workspace) and posts its
 * buttons to the same endpoint (dataJs/sl/phone/workspace.js).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_desk.php';
require_once CDP_ROOT . '/helpers/staff_workspace.php';
require_once CDP_ROOT . '/helpers/sl_nav.php';
$slPhone['tab'] = 'Home';
require_once CDP_ROOT . '/helpers/sl_role_home.php';
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
$member = !empty($d['member']); // on the staff list; a partner agency has the settings only
$tab = !$member || ($_GET['tab'] ?? '') === 'settings' ? 'settings' : 'work';
$me = sl_phoneMe();
$slPhone['scripts'][] = 'dataJs/sl/phone/workspace.js';
$ws = $tab === 'work' && !empty($d['ready']) ? cdp_staffWorkspace() : null;
$roleL = sl_roleHomeCatalog()[sl_roleHomeDetect($user, $user->cdp_getUserData())['key']]['label'] ?? 'Staff';
// "View the app as another role": only whether there is somebody to view as; departments.php finds the people.
$roles = false;
if (sl_userIs('superadmin') || sl_userIs('admin')) {
    require_once CDP_ROOT . '/helpers/rbac.php';
    $lvl = (int) ($_SESSION['imp_original_userlevel'] ?? $user->userlevel);
    foreach (sl_rows('SELECT DISTINCT userlevel FROM cdb_users WHERE active = 1 AND id <> :me', [':me' => (int) $user->uid]) as $r) if ($roles = cdp_canViewAs($lvl, (int) $r->userlevel)) break;
}
if ($tab === 'settings') sl_deskAppearance();
$o = fn($x, $k, $def = '') => is_object($x) ? ($x->$k ?? $def) : (is_array($x) ? ($x[$k] ?? $def) : $def);
$hm = fn($t) => substr((string) $t, 0, 5);
$s = $ws['shift'] ?? null;
$st = (string) $o($s, 'status');
$kpis = [];
foreach ($ws['panels'] ?? [] as $p) foreach ($p['kpis'] ?? [] as $k) $kpis[] = $k;
$me2 = $ws['personal'] ?? [];
foreach ($me2['day'] ?? [] as $k) if (count($kpis) < 4) $kpis[] = $k;
$navIcon = [];
foreach (sl_navResolve('') as $g) foreach ($g['items'] as $it) foreach (array_merge([$it], $it['children'] ?? []) as $x) $navIcon[strtok($x['href'], '?#')] ??= $x['icon'];
$kIcon = function (string $l): string { // icon of a figure, by what it counts
    foreach (['whatsapp' => 'whatsapp', 'ticket' => 'ticket', 'assigned' => 'ticket', 'task' => 'check', 'late' => 'alert', 'overdue' => 'alert', 'hours' => 'clock', 'shift' => 'users', 'scan' => 'scan', 'hand' => 'key', 'notif' => 'bell', 'paid' => 'dollar', 'payment' => 'dollar', 'owe' => 'dollar', 'balance' => 'dollar', 'route' => 'truck', 'deliver' => 'truck', 'shelf' => 'warehouse', 'arriv' => 'plane', 'approval' => 'send'] as $w => $i) if (stripos($l, $w) !== false) return $i;
    return 'box';
};
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-ops.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<?= sl_phoneTop('My profile', '', ['back' => sl_route('Main')], sl_phoneIcon('bell', 'Notifications', sl_route('Notifications'))) ?>
<main class="mx-body">
<section class="v2-who"><span class="mx-av" aria-hidden="true"><?= h($me['ini']) ?><i></i></span><div class="mx-rm"><b><?= h($me['name']) ?></b><small><?= h($roleL . ($ws && $ws['me']['branch_names'] ? ' · ' . implode(', ', $ws['me']['branch_names']) : '')) ?></small></div></section>
<?php if ($member): ?><nav class="mx-seg" aria-label="My profile"><?php foreach (['work' => 'My work', 'settings' => 'Settings'] as $k => $l): ?><a<?= $tab === $k ? ' class="on" aria-current="true"' : '' ?> href="<?= h(sl_route('Workspace') . ($k === 'settings' ? '?tab=settings' : '')) ?>"><?= $l ?></a><?php endforeach; ?></nav><?php endif; ?>
<?php if ($tab === 'settings'): ?>
<section class="mx-card mx-list">
<button type="button" class="mx-row dsk-b" data-sheet="appearance" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-moon" aria-hidden="true"></i></span><span class="mx-rm"><b>Appearance</b><small>Light, dark or match the device</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<?php if (sl_navAllowed('ai:use', [])): ?><button type="button" class="mx-row dsk-b" data-sl-ai><span class="mx-li"><i class="ic i-ai" aria-hidden="true"></i></span><span class="mx-rm"><b>Ask <?= h(cdp_kingName()) ?></b></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button><?php endif; ?>
<?php foreach (sl_phoneProfileTools() as [$l, $sub, $ic, $u]): if ($u === 'appearance.php') continue; ?><a class="mx-row" href="<?= h($u) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($l) ?></b><small><?= h($sub) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<?php endforeach; ?>
<?php if ($roles): ?><a class="mx-row" href="departments.php"><span class="mx-li"><i class="ic i-users" aria-hidden="true"></i></span><span class="mx-rm"><b>View the app as another role</b><small>People below your own rank</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endif; ?>
<a class="mx-row" href="index.php?view=web"><span class="mx-li"><i class="ic i-globe" aria-hidden="true"></i></span><span class="mx-rm"><b>View the full website</b><small>The computer layout, on this phone</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</section>
<?php $co = sl_phoneCompanySettings(); if ($co): ?>
<div class="mx-sec"><h2>Company settings</h2><a href="settings_search.php">Find</a></div>
<section class="mx-card mx-list"><?php foreach ($co as [$l, $ic, $u]): ?><a class="mx-row" href="<?= h($u) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($l) ?></b></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?></section>
<?php endif; ?>
<section class="mx-card mx-list"><a class="mx-row" href="menu.php"><span class="mx-li"><i class="ic i-menu" aria-hidden="true"></i></span><span class="mx-rm"><b>Menu</b></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<section class="mx-card mx-list"><a class="mx-row bad" href="logout.php"><span class="mx-li"><i class="ic i-logout" aria-hidden="true"></i></span><span class="mx-rm"><b>Sign out</b></span></a></section>
<?php elseif (!$ws): ?>
<?= sl_mxEmpty('alert', 'The workspace is not ready', 'The staff tables could not be created. An administrator needs to finish the setup.') ?>
<?php else: ?>
<?php if ($kpis): ?>
<section class="mx-k c2">
<?php foreach (array_slice($kpis, 0, 4) as $k): ?>
<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-<?= $kIcon((string) $o($k, 'label')) ?>" aria-hidden="true"></i></span><small><?= h($o($k, 'label')) ?></small></div><b><?= h(is_numeric($o($k, 'value')) ? sl_num($o($k, 'value')) : $o($k, 'value')) ?></b><?php if ($o($k, 'sub') !== ''): ?><em class=""><?= h($o($k, 'sub')) ?></em><?php endif; ?></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<section class="mx-hero"><div class="mx-hk">Shift<?= $o($s, 'branch_name') !== '' ? ' · ' . h($o($s, 'branch_name')) : '' ?><?php if ($st === 'checked_in'): ?><span class="mx-tag">On shift</span><?php elseif ($st === 'scheduled'): ?><span class="mx-tag">Planned</span><?php endif; ?></div>
<?php if ($st === 'checked_in'): $from = strtotime((string) $o($s, 'check_in_at')); $mins = max(0, (int) ((time() - $from) / 60)); $len = max(1, (strtotime($o($s, 'end_time')) - strtotime($o($s, 'start_time'))) / 60); ?>
<b class="mx-hv">Checked in <?= h(date('H:i', $from)) ?></b><small>On shift <?= h(floor($mins / 60) . ' h ' . ($mins % 60) . ' min') ?><?= $o($s, 'end_time') !== '' ? ' · until ' . h($hm($o($s, 'end_time'))) : '' ?></small><div class="mx-prog"><i style="width:<?= (int) min(100, round($mins / $len * 100)) ?>%"></i></div>
<?php elseif ($st === 'scheduled'): ?>
<b class="mx-hv"><?= h($hm($o($s, 'start_time')) . '–' . $hm($o($s, 'end_time'))) ?></b><small>Not checked in yet</small>
<?php elseif ($st === 'completed'): ?>
<b class="mx-hv">Shift done today</b><small>Thank you</small>
<?php else: ?>
<b class="mx-hv">No shift planned today</b><small>Your manager plans shifts in Staff &amp; Branches</small>
<?php endif; ?>
</section>
<section class="mx-act c4">
<?php if ($st === 'checked_in'): ?><button type="button" data-ws-op="clock" data-p-op="out"><span><i class="ic i-check" aria-hidden="true"></i></span><small>Check out</small></button>
<?php elseif ($st === 'scheduled'): ?><button type="button" data-ws-op="clock" data-p-op="in"><span><i class="ic i-clock" aria-hidden="true"></i></span><small>Check in</small></button><?php endif; ?>
<a href="attendance.php"><span><i class="ic i-calendar" aria-hidden="true"></i></span><small>My shifts</small></a>
<?php if (!empty($me2['numbers'])): ?><button type="button" data-sheet="mynum" aria-haspopup="dialog"><span><i class="ic i-chart" aria-hidden="true"></i></span><small>My numbers</small></button><?php endif; ?>
<?php if (sl_navAllowed('ops:staff', [])): ?><a href="staff_hub.php#approvals"><span><i class="ic i-send" aria-hidden="true"></i></span><small>Ask approval</small></a><?php endif; ?>
<?php if ($st !== 'checked_in' && $st !== 'scheduled'): ?><a href="<?= h(sl_route('Notifications')) ?>"><span><i class="ic i-bell" aria-hidden="true"></i></span><small>Alerts</small></a><?php endif; ?>
</section>
<?php foreach ($ws['announcements'] as $a): if ($o($a, 'read_at') && !((int) $o($a, 'requires_ack') && !$o($a, 'ack_at'))) continue; ?>
<section class="mx-card" style="padding:14px 16px;display:flex;flex-direction:column;gap:6px"><b><?= h($o($a, 'title')) ?></b><small class="mx-mut"><?= h($o($a, 'author') . ' · ' . sl_ago($o($a, 'created_at'))) ?></small><span style="white-space:pre-line"><?= h($o($a, 'body')) ?></span><button type="button" class="mx-btn sec" data-ws-op="read_announcement" data-p-id="<?= (int) $o($a, 'id') ?>" data-p-ack="<?= (int) $o($a, 'requires_ack') ? 1 : 0 ?>"><?= (int) $o($a, 'requires_ack') ? 'I have read and understood this' : 'Mark as read' ?></button></section>
<?php endforeach; ?>
<div class="mx-sec"><h2>My tasks</h2></div>
<?php if ($ws['tasks']): ?>
<section class="mx-card mx-list">
<?php foreach ($ws['tasks'] as $t): $over = (int) $o($t, 'overdue'); ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-check" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($o($t, 'title')) ?></b><small><?= h(implode(' · ', array_filter([$o($t, 'entity_ref'), $o($t, 'branch_name'), $o($t, 'due_at') ? 'Due ' . sl_date($o($t, 'due_at'), 'M j, H:i') : '']))) ?></small></span><span class="mx-rr"><?php if ($over): ?><span class="sl-pill overdue">Overdue</span><?php endif; ?><?php if ($o($t, 'status') === 'open'): ?><button type="button" class="mx-chipbtn" data-ws-op="task_status" data-p-id="<?= (int) $o($t, 'id') ?>" data-p-status="in_progress">Start</button><?php endif; ?><button type="button" class="mx-chipbtn on" data-ws-op="task_status" data-p-id="<?= (int) $o($t, 'id') ?>" data-p-status="done">Done</button></span></div>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('check', 'No open tasks', 'Tasks your manager gives you show up here.') ?>
<?php endif; ?>
<?php if (!empty($me2['recent'])): ?>
<div class="mx-sec"><h2>What I did</h2></div>
<section class="mx-card mx-list">
<?php foreach (array_slice($me2['recent'], 0, 8) as $a): ?>
<div class="mx-row<?= $a['ok'] ? '' : ' bad' ?>"><span class="mx-li"><i class="ic i-<?= $a['ok'] ? 'check' : 'alert' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(ucfirst($a['what'])) ?></b><?php $sub = implode(' · ', array_filter([$a['on'], $a['ok'] ? '' : 'Did not go through', $a['times'] > 1 ? $a['times'] . ' times' : ''])); if ($sub !== ''): ?><small><?= h($sub) ?></small><?php endif; ?></span><span class="mx-rr"><small><?= h(sl_ago($a['at'])) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php foreach ($ws['panels'] as $p): if (empty($p['table']['rows']) && empty($p['links']) && empty($p['note']) && ($p['action'] ?? '') !== 'driver_arriving') continue; ?>
<div class="mx-sec"><h2><?= h($p['title']) ?></h2></div>
<?php if (!empty($p['note'])): ?><div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span><?= h($p['note']) ?></span></div><?php endif; ?>
<?php if (!empty($p['table']['rows'])): $cols = $p['table']['cols']; ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($p['table']['rows'], 0, 8) as $r): $vals = array_map(fn($c) => str_replace('_', ' ', (string) $o($r, $c[0])), $cols); ?>
<div class="mx-row"><span class="mx-rm"><b><?= h($vals[0] ?? '') ?></b><small><?= h(implode(' · ', array_filter(array_slice($vals, 1), fn($v) => $v !== ''))) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if (($p['action'] ?? '') === 'driver_arriving'): ?>
<form class="mx-card" id="ws-arrive" style="padding:14px 16px;display:flex;flex-direction:column;gap:10px"><label class="mx-fld"><span>Tracking number</span><input name="tracking" required autocomplete="off" autocapitalize="characters"></label><label class="mx-fld"><span>Minutes away</span><input name="eta" type="number" inputmode="numeric" min="0" max="600" value="15"></label><button class="mx-btn" type="submit">Tell the customer I am arriving</button></form>
<?php endif; ?>
<?php if (!empty($p['links'])): ?>
<section class="mx-card mx-list"><?php foreach ($p['links'] as $l): ?><a class="mx-row" href="<?= h($o($l, 'href')) ?>"><span class="mx-li"><i class="ic <?= h($navIcon[strtok((string) $o($l, 'href'), '?#')] ?? 'i-' . $kIcon((string) $o($l, 'label'))) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($o($l, 'label')) ?></b></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?></section>
<?php endif; ?>
<?php endforeach; ?>
<?php if (!empty($me2['numbers'])) {
    $nr = '<p class="mx-note dsk-note">Your own work in the last 30 days</p>';
    foreach ($me2['numbers'] as $k) $nr .= '<div class="mx-row"><span class="mx-rm"><b>' . h($o($k, 'label')) . '</b></span><span class="mx-rr"><b>' . h(sl_num($o($k, 'value'))) . '</b></span></div>';
    sl_phoneSheet('mynum', 'My numbers', $nr);
} ?>
<div class="mx-sec"><h2>My team</h2><?php if (sl_navAllowed('internal:chat', [])): ?><a href="<?= h(sl_route('InternalChat')) ?>">Chat</a><?php endif; ?></div>
<?php if (!empty($me2['team'])): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice($me2['team'], 0, 6) as $m): ?>
<div class="mx-row"><span class="mx-ava"><?= h(sl_initials($o($m, 'name') ?: '?')) ?></span><span class="mx-rm"><b><?= h($o($m, 'name')) ?></b><small><?= h(implode(' · ', array_filter([$o($m, 'branch'), 'since ' . $o($m, 'since')]))) ?></small></span><span class="mx-rr"><span class="sl-pill delivered">On shift</span></span></div>
<?php endforeach; ?>
</section>
<?php else: ?>
<p class="mx-note">Nobody else is on shift right now.</p>
<?php endif; ?>
<?php if ($ws['week']): ?>
<div class="mx-sec"><h2>My week</h2></div>
<section class="mx-card mx-list">
<?php foreach ($ws['week'] as $x): ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-calendar" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(sl_date($o($x, 'shift_date'), 'D, M j')) ?></b><small><?= h($hm($o($x, 'start_time')) . '–' . $hm($o($x, 'end_time')) . ($o($x, 'branch_name') !== '' ? ' · ' . $o($x, 'branch_name') : '')) ?></small></span><span class="mx-rr"><small><?= h(ucfirst(str_replace('_', ' ', (string) $o($x, 'status')))) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($ws['to_decide']): ?>
<div class="mx-sec"><h2>Waiting for my decision</h2><a href="approvals.php">Decide</a></div>
<section class="mx-card mx-list">
<?php foreach ($ws['to_decide'] as $a): ?><a class="mx-row" href="approvals.php"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($o($a, 'title')) ?></b><small><?= h($o($a, 'requested_name')) ?></small></span><?php if ($o($a, 'amount', null) !== null): ?><span class="mx-rr"><b><?= h(sl_num($o($a, 'amount'), 2)) ?></b></span><?php endif; ?></a><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($ws['requests']): ?>
<div class="mx-sec"><h2>My requests</h2></div>
<section class="mx-card mx-list">
<?php foreach (array_slice($ws['requests'], 0, 8) as $a): $rs = (string) $o($a, 'status'); ?><div class="mx-row"><span class="mx-rm"><b><?= h($o($a, 'title')) ?></b></span><span class="mx-rr"><span class="sl-pill <?= $rs === 'approved' ? 'delivered' : ($rs === 'rejected' ? 'overdue' : 'pending') ?>"><?= h(ucfirst($rs)) ?></span></span></div><?php endforeach; ?>
</section>
<?php endif; ?>
<?php endif; ?>
</main>
