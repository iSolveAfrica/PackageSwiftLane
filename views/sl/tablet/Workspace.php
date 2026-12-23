<?php
/**
 * T-Profile: your own day on a tablet (workspace.php): shift, tasks, week, requests, what you did; ?tab=settings is "My preferences".
 * The data is cdp_staffWorkspace(), always the signed-in person's own; the buttons post through dataJs/sl/phone/workspace.js.
 */
require_once __DIR__ . '/_mg.php';
require_once CDP_ROOT . '/helpers/sl_people.php';
require_once CDP_ROOT . '/helpers/staff_workspace.php';
require_once CDP_ROOT . '/helpers/sl_nav.php';
require_once CDP_ROOT . '/helpers/sl_role_home.php';
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
$slPhone['tab'] = 'Home';
$slPhone['scripts'][] = 'dataJs/sl/phone/workspace.js';
$member = !empty($d['member']); // on the staff list; a partner agency has the settings only
$tab = !$member || ($_GET['tab'] ?? '') === 'settings' ? 'settings' : 'work';
$me = sl_phoneMe();
if ($tab === 'settings'):
    $roles = false; // is there somebody this person may view the app as? departments.php finds them
    if (sl_userIs('superadmin') || sl_userIs('admin')) {
        require_once CDP_ROOT . '/helpers/rbac.php';
        $lvl = (int) ($_SESSION['imp_original_userlevel'] ?? $user->userlevel);
        foreach (sl_rows('SELECT DISTINCT userlevel FROM cdb_users WHERE active = 1 AND id <> :me', [':me' => (int) $user->uid]) as $r) if ($roles = cdp_canViewAs($lvl, (int) $r->userlevel)) break;
    }
    $mine = array_filter(sl_phoneProfileTools(), fn($r) => !in_array($r[3], ['comfort.php', 'appearance.php'], true));
    if ($roles) $mine[] = ['View the app as another role', 'People below your own rank', 'users', 'departments.php'];
    $mine[] = ['View the full website', 'The computer layout, on this tablet', 'globe', 'index.php?view=web'];
    $co = sl_phoneCompanySettings(); ?>
<?= mg_css() ?>
<?= sl_tabletTop('My preferences', 'Only for you, on this tablet', '<a class="tbtn" href="logout.php"><i class="ic i-logout" aria-hidden="true"></i>Sign out</a>', $member ? sl_route('Workspace') : sl_route('Main')) ?>
<main class="tc"><div class="g"><?php include __DIR__ . '/_prefs.php'; ?>
<?= mg_card('My account', implode('', array_map(fn($r) => mg_row($r[2], $r[0], $r[1], ['href' => $r[3], 'tone' => 'plain', 'attrs' => $r[3] === 'index.php?view=web' ? '' : 'data-tb-pane']), $mine)), $co ? 's6' : 's12') ?>
<?php if ($co): ?><?= mg_card('For the whole company', implode('', array_map(fn($r) => mg_row($r[1], $r[0], '', ['href' => $r[2], 'tone' => 'plain']), $co)), 's6', ['Find a setting', 'settings_search.php']) ?><?php endif; ?>
</div></main>
<?php return; endif;

$ws = !empty($d['ready']) ? cdp_staffWorkspace() : null;
$roleL = sl_roleHomeCatalog()[sl_roleHomeDetect($user, $user->cdp_getUserData())['key']]['label'] ?? 'Staff';
$o = fn($x, $k, $def = '') => is_object($x) ? ($x->$k ?? $def) : (is_array($x) ? ($x[$k] ?? $def) : $def);
$hm = fn($t) => substr((string) $t, 0, 5);
$bar = '<a class="tbtn" href="' . h(sl_route('Workspace')) . '?tab=settings"><i class="ic i-sliders" aria-hidden="true"></i>Preferences</a><a class="tbtn" href="my_photo.php" data-tb-pane><i class="ic i-edit" aria-hidden="true"></i>Edit</a>';
echo mg_css() . sl_tabletTop('My profile', sl_date(date('Y-m-d'), 'l j F'), $bar);
if (!$ws): ?><main class="tc"><?= mg_none('alert', 'The workspace is not ready', 'An administrator needs to finish the setup.') ?></main><?php return; endif;
$s = $ws['shift'] ?? null;
$st = (string) $o($s, 'status');
$me2 = $ws['personal'] ?? [];
$k = [];
foreach ($ws['panels'] ?? [] as $p) foreach ($p['kpis'] ?? [] as $x) $k[] = $x;
foreach ($me2['day'] ?? [] as $x) $k[] = $x;
$hrs = $o($s, 'start_time') !== '' ? $hm($o($s, 'start_time')) . ' to ' . $hm($o($s, 'end_time')) : '';
$stop = $st === 'completed' ? 'Shift done today' : 'No shift planned today';
$part = 0;
if ($st === 'checked_in') { $from = strtotime((string) $o($s, 'check_in_at')); $mins = max(0, (int) ((time() - $from) / 60)); $len = max(1, (strtotime($o($s, 'end_time')) - strtotime($o($s, 'start_time'))) / 60); $part = (int) min(100, round($mins / $len * 100)); $stop = intdiv($mins, 60) . ' h ' . $mins % 60 . ' min'; }
elseif ($st === 'scheduled') $stop = $hrs;
$pill = ['checked_in' => ['On shift', 'delivered'], 'scheduled' => ['Not checked in', 'pending'], 'completed' => ['Done', 'plain'], 'absent' => ['Absent', 'overdue']];
$tasks = implode('', array_map(function ($t) use ($o) {
    $id = (int) $o($t, 'id');
    return '<div class="lr still"><button type="button" class="mg-tick" data-ws-op="task_status" data-p-id="' . $id . '" data-p-status="done" aria-label="' . h('Done: ' . $o($t, 'title')) . '"><i class="ic ic-sm i-check" aria-hidden="true"></i></button><span class="tx"><b>' . h($o($t, 'title')) . '</b><small>' . h(implode(' · ', array_filter([$o($t, 'entity_ref'), $o($t, 'branch_name'), $o($t, 'due_at') ? 'Due ' . sl_date($o($t, 'due_at'), 'j M, H:i') : '']))) . '</small></span>'
        . ((int) $o($t, 'overdue') ? '<span class="sl-pill overdue">Overdue</span>' : '') . ($o($t, 'status') === 'open' ? '<button type="button" class="tbtn" data-ws-op="task_status" data-p-id="' . $id . '" data-p-status="in_progress">Start</button>' : '<span class="sl-pill onway">Started</span>') . '</div>';
}, (array) $ws['tasks']));
$did = implode('', array_map(fn($a) => mg_row($a['ok'] ? 'check' : 'alert', ucfirst($a['what']), implode(' · ', array_filter([$a['on'], $a['ok'] ? '' : 'Did not go through', $a['times'] > 1 ? $a['times'] . ' times' : ''])), ['tone' => $a['ok'] ? 'plain' : 'red', 'right' => '<span class="rt">' . h(str_replace(' ago', '', sl_ago($a['at']))) . '</span>']), array_slice((array) ($me2['recent'] ?? []), 0, 8)));
$week = implode('', array_map(fn($x) => mg_row('calendar', sl_date($o($x, 'shift_date'), 'l j M'), $hm($o($x, 'start_time')) . ' to ' . $hm($o($x, 'end_time')) . ($o($x, 'branch_name') !== '' ? ' · ' . $o($x, 'branch_name') : ''), ['tone' => 'plain', 'pill' => $pill[(string) $o($x, 'status')] ?? [($o($x, 'status') === 'scheduled' ? 'Planned' : ucfirst(str_replace('_', ' ', (string) $o($x, 'status')))), 'plain']]), (array) $ws['week']));
$req = implode('', array_map(fn($a) => mg_row('send', $o($a, 'title'), '', ['tone' => 'plain', 'pill' => ['approved' => ['Approved', 'delivered'], 'rejected' => ['Refused', 'overdue']][(string) $o($a, 'status')] ?? ['Waiting', 'pending']]), array_slice((array) $ws['requests'], 0, 8)));
$dec = implode('', array_map(fn($a) => mg_row('check', $o($a, 'title'), $o($a, 'requested_name'), ['href' => 'approvals.php']), array_slice((array) $ws['to_decide'], 0, 5)));
$team = implode('', array_map(fn($m) => mg_row('', $o($m, 'name'), implode(' · ', array_filter([$o($m, 'branch'), 'since ' . $o($m, 'since')])), ['ini' => sl_initials($o($m, 'name') ?: '?'), 'pill' => ['On shift', 'delivered']]), array_slice((array) ($me2['team'] ?? []), 0, 6)));
$cards = [mg_card('My tasks', $tasks ?: mg_none('check', 'No open tasks'), 's6')];
if ($dec !== '') $cards[] = mg_card('Waiting for my decision', $dec, 's6', ['All', 'approvals.php']);
if ($week !== '') $cards[] = mg_card('My week', $week, 's6', ['Attendance', 'attendance.php?view=me']);
if ($did !== '') $cards[] = mg_card('What I did', $did, 's6');
if ($req !== '') $cards[] = mg_card('My requests', $req, 's6', sl_navAllowed('ops:staff', []) ? ['Ask', 'staff_hub.php#approvals', 'data-tb-pane'] : []);
$cards[] = mg_card('On shift now', $team ?: mg_none('users', 'Nobody else is on shift'), 's6', sl_navAllowed('internal:chat', []) ? ['Chat', sl_route('InternalChat')] : []);
if (!empty($me2['numbers'])) $cards[] = '<article class="pn pad s6"><div class="ph"><h2>My numbers</h2><small>Last 30 days</small></div>' . mg_kv(array_map(fn($x) => [$o($x, 'label'), sl_num($o($x, 'value'))], $me2['numbers']), 'c3') . '</article>';
foreach ($ws['panels'] as $p) {
    $in = !empty($p['note']) ? '<div class="note info"><i class="ic i-info" aria-hidden="true"></i><span>' . h($p['note']) . '</span></div>' : '';
    foreach (array_slice((array) ($p['table']['rows'] ?? []), 0, 8) as $r) { $v = array_map(fn($c) => str_replace('_', ' ', (string) $o($r, $c[0])), $p['table']['cols']); $in .= mg_row('box', $v[0] ?? '', implode(' · ', array_filter(array_slice($v, 1), fn($y) => $y !== '')), ['tone' => 'plain']); }
    if (($p['action'] ?? '') === 'driver_arriving') $in .= '<form id="ws-arrive" class="mg-in"><div class="mg-c"><label class="fld"><span>Tracking number</span><input name="tracking" required autocomplete="off" autocapitalize="characters"></label><label class="fld"><span>Minutes away</span><input name="eta" type="number" inputmode="numeric" min="0" max="600" value="15"></label></div><button class="tbtn pri" type="submit">Tell the customer I am arriving</button></form>';
    foreach ((array) ($p['links'] ?? []) as $l) $in .= mg_row('grid', str_replace([' & ', 'Gerald Master View'], [' and ', 'Master view'], (string) $o($l, 'label')), '', ['href' => (string) $o($l, 'href'), 'tone' => 'plain']);
    if ($in !== '') $cards[] = mg_card($p['title'], $in, 's6');
}
?>
<main class="tc">
<section class="hero mg-me"><span class="av lg" aria-hidden="true"><?= h($me['ini']) ?></span><div class="mg-who"><h2><?= h($me['name']) ?></h2><small><?= h($roleL . ($ws['me']['branch_names'] ? ' · ' . implode(', ', $ws['me']['branch_names']) : '')) ?></small><?php if (isset($pill[$st])): ?><span class="sl-pill <?= $pill[$st][1] ?>"><?= $pill[$st][0] ?></span><?php endif; ?></div>
<div class="mg-fig"><?php foreach (array_slice($k, 0, 2) as $x): ?><div><small><?= h($o($x, 'label')) ?></small><b><?= h(is_numeric($o($x, 'value')) ? sl_num($o($x, 'value')) : $o($x, 'value')) ?></b><small><?= h($o($x, 'sub')) ?></small></div><?php endforeach; ?>
<div><small><?= $st === 'checked_in' ? 'On shift since ' . h(date('H:i', $from)) : 'My shift' ?></small><b><?= h($stop) ?></b><?php if ($st === 'checked_in'): ?><span class="bar"><i style="width:<?= $part ?>%"></i></span><?php elseif ($o($s, 'branch_name') !== ''): ?><small><?= h($o($s, 'branch_name')) ?></small><?php endif; ?></div></div>
<?php if ($st === 'checked_in' || $st === 'scheduled'): ?><button type="button" class="tbtn gold" data-ws-op="clock" data-p-op="<?= $st === 'checked_in' ? 'out' : 'in' ?>"><i class="ic i-clock" aria-hidden="true"></i><?= $st === 'checked_in' ? 'Check out' : 'Check in' ?></button><?php else: ?><a class="tbtn gold" href="attendance.php?view=me"><i class="ic i-clock" aria-hidden="true"></i>My attendance</a><?php endif; ?></section>
<?php foreach ($ws['announcements'] as $a): if ($o($a, 'read_at') && !((int) $o($a, 'requires_ack') && !$o($a, 'ack_at'))) continue; ?>
<section class="pn pad mg-say"><i class="ic i-bell" aria-hidden="true"></i><div><b><?= h($o($a, 'title')) ?></b><p><?= nl2br(h($o($a, 'body'))) ?></p><small><?= h($o($a, 'author') . ' · ' . sl_ago($o($a, 'created_at'))) ?></small></div><button type="button" class="tbtn" data-ws-op="read_announcement" data-p-id="<?= (int) $o($a, 'id') ?>" data-p-ack="<?= (int) $o($a, 'requires_ack') ? 1 : 0 ?>"><?= (int) $o($a, 'requires_ack') ? 'I understand' : 'Mark as read' ?></button></section>
<?php endforeach; ?>
<div class="mg-two-col"><?php foreach ([0, 1] as $c): ?><div><?php foreach ($cards as $i => $x) if ($i % 2 === $c) echo $x; ?></div><?php endforeach; ?></div>
</main>
