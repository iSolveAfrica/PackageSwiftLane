<?php
/**
 * T-Queue: the person's own work beside what it is about. $d = views/sl/data/wh_phone.php sl_wpQueue(). GET show, q, sel.
 * A problem is worked on here (ajax/sl/cargo_exception_ajax.php), a task too (ajax/staffops/staffops_ajax.php), parcels waiting at
 * the counter are listed, and every other kind of work shows its own page.
 */
require_once __DIR__ . '/_freight.php';
require_once CDP_ROOT . '/helpers/staffops.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Queue';
$slPhone['scripts'][] = 'dataJs/sl/tablet/freight.js';
$uid = (int) ($_SESSION['userid'] ?? 0);
$tasks = array_filter($d['now'], fn($r) => $r['icon'] === 'check') && sl_tableExists('cdb_staff_tasks') ? sl_rows("SELECT t.*, CONCAT(u.fname,' ',u.lname) AS maker FROM cdb_staff_tasks t LEFT JOIN cdb_users u ON u.id = t.created_by WHERE t.assignee_id = :u AND t.completed_at IS NULL AND t.status NOT IN ('done','cancelled','completed')", [':u' => $uid]) : [];
$key = fn(array $r) => substr(md5($r['href'] . '|' . $r['t'] . '|' . $r['icon']), 0, 8);
$late = array_values(array_filter($d['now'], fn($r) => $r['cls'] === 'overdue'));
$sets = ['todo' => ['To do', $d['now']]] + ($late ? ['late' => ['Late', $late]] : []) + ($d['showAir'] && $d['air'] ? ['air' => ['Air', $d['air']]] : []) + ($d['showSea'] && $d['sea'] ? ['sea' => ['Sea', $d['sea']]] : []) + ['done' => ['Done', $d['done']]];
$show = isset($sets[$_GET['show'] ?? '']) ? $_GET['show'] : 'todo';
$q = trim((string) ($_GET['q'] ?? ''));
$rows = array_values(array_filter($sets[$show][1], fn($r) => $q === '' || mb_stripos($r['t'] . ' ' . $r['s'], $q) !== false));
$cur = null; $sel = (string) ($_GET['sel'] ?? '');
if ($show !== 'done') { foreach ($rows as $r) if ($key($r) === $sel) $cur = $r; if (!$cur && $rows) $cur = $rows[0]; }
$give = cdp_staffCan('tasks.manage');
if ($give) {
    $who = [$uid => 'Me']; foreach (cdp_staffDirectory() as $p) if ((int) $p->id !== $uid) $who[(int) $p->id] = (string) $p->name;
    $br = []; foreach (cdp_staffBranches(true) as $b) $br[(int) $b->id] = (string) $b->name;
    sl_phoneSheet('task', 'Add a task', '<form class="v2-shb ft-form" data-ft-form data-ok="Task added" action="ajax/staffops/staffops_ajax.php" method="post"><input type="hidden" name="action" value="save_task">' . sl_ftField('What has to be done', 'title', '', 'required maxlength="190"') . sl_ftPick('Who does it', 'assignee_id', $who, (string) $uid) . '<div class="ft-two">' . sl_ftField('By when', 'due_at', '', '', 'datetime-local') . sl_ftPick('How urgent', 'priority', ['normal' => 'Normal', 'high' => 'Urgent', 'low' => 'Can wait'], 'normal') . ($br ? sl_ftPick('Branch', 'branch_id', cdp_staffCan('tasks.manage', null) ? ['' => 'Any branch'] + $br : $br) : '') . sl_ftField('Parcel or load', 'entity_ref', '', 'maxlength="80" autocomplete="off"') . '</div><label class="fld"><span>More about it</span><textarea name="description" rows="4"></textarea></label><button type="submit" class="tbtn pri wide">Add the task</button></form>');
}
$more = array_map(fn($b) => ['icon' => $b[0], 'label' => $b[1], 'sub' => $b[2], 'href' => $b[3]], $d['browse']);
$more[] = ['icon' => 'user', 'label' => 'My profile', 'sub' => 'Tasks, shifts and requests', 'href' => sl_route('Workspace')];
sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', $more)));
$sub = count($d['now']) . ' to do' . ($late ? ' · ' . count($late) . ' late' : '') . ($d['due'] ? ' · ' . sl_num($d['due']) . ' due today' : '') . ' · ' . count($d['done']) . ' done today';
$gi = fn(array $r) => $r['cls'] === 'overdue' ? ' red' : ($r['icon'] === 'ship' ? ' blue' : '');
?>
<?= sl_ftCss() . sl_tabletTop('My queue', $sub, sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . ($give ? '<button type="button" class="tbtn pri" data-sheet="task" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>Add a task</button>' : '')) ?>
<main class="tc fit"><div class="sp2 ft-q">
<section class="pn tl ft-two-l" data-tb-part="list" aria-label="My work"><div class="top"><form method="get" action="my_queue.php" role="search" data-tb-swap><?php if ($show !== 'todo'): ?><input type="hidden" name="show" value="<?= h($show) ?>"><?php endif; ?><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="<?= h($q) ?>" aria-label="Task, parcel or load" placeholder="Task, parcel or load" autocomplete="off" enterkeyhint="search"></label></form>
<div class="chips"><?php foreach ($sets as $k => [$l, $xs]): ?><a data-tb-swap class="<?= $k === $show ? 'on' : '' ?>"<?= $k === $show ? ' aria-current="true"' : '' ?> href="<?= h(sl_url(['show' => $k === 'todo' ? null : $k, 'sel' => null])) ?>"><?= $l ?> <em><?= count($xs) ?></em></a><?php endforeach; ?></div></div>
<div class="rows" data-tb-scroll="rows"><?php if ($show === 'done'): foreach ($rows as $r): ?><div class="lr"><span class="gi green"><i class="ic i-check" aria-hidden="true"></i></span><span class="tx"><b><?= h($r['t']) ?></b><small><?= h($r['s']) ?></small></span></div><?php endforeach; else: foreach ($rows as $r): $on = $r === $cur; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> data-tb-swap href="<?= h(sl_url(['sel' => $key($r)])) ?>"><span class="gi<?= $gi($r) ?>"><i class="ic i-<?= h($r['icon']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($r['t']) ?></b><?php if ($r['s'] !== ''): ?><small><?= h($r['s']) ?></small><?php endif; ?></span><?php if ($r['pill'] !== ''): ?><span class="rt"><span class="sl-pill <?= h($r['cls'] ?: 'plain') ?>"><?= h($r['pill']) ?></span></span><?php endif; ?></a><?php endforeach; endif; ?>
<?php if (!$rows): ?><div class="none"><i class="ic i-check" aria-hidden="true"></i><b><?= $q !== '' ? 'Nothing matches' : ($show === 'done' ? 'Nothing finished yet today' : 'Nothing is waiting for you') ?></b></div><?php endif; ?></div></section>
<section class="pn ft-wb" data-tb-part="detail" aria-label="Chosen work"><?php
$file = $cur ? basename((string) strtok($cur['href'], '?#')) : '';
parse_str((string) parse_url($cur['href'] ?? '', PHP_URL_QUERY), $arg);
$x = $file === 'exception.php' ? sl_wpException($user, (int) ($arg['id'] ?? 0)) : null;
$task = null; if ($cur && $cur['icon'] === 'check') foreach ($tasks as $t) if ($t->title === $cur['t']) { $task = $t; break; }
$head = function (string $title, string $sub, string $pill) use ($cur, $gi): string {
    return '<div class="ft-wh"><button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list"><i class="ic i-left" aria-hidden="true"></i></button><span class="gi' . $gi($cur) . '"><i class="ic i-' . h($cur['icon']) . '" aria-hidden="true"></i></span><div class="ft-wt"><h2>' . h($title) . '</h2>' . ($sub !== '' ? '<small class="ft-mu">' . h($sub) . '</small>' : '') . '</div>' . $pill . '</div>';
};
$pill = $cur && $cur['pill'] !== '' ? '<span class="sl-pill ' . h($cur['cls'] ?: 'plain') . '">' . h($cur['pill']) . '</span>' : '';
if ($x): $e = $x['e']; $EP = 'data-sl-action="ajax/sl/cargo_exception_ajax.php" data-sl-reload data-p-id="' . $x['id'] . '"'; ?>
<?= $head((string) $e->title, $x['type'] . ' · ' . $e->entity_ref, '<span class="sl-pill ' . h($x['pc']) . '">' . h($x['st']) . '</span>') ?>
<div class="ft-scr"><div class="ft-in"><div class="kv c3"><div><small>Open for</small><b><?= h($x['held']) ?></b></div><div><small>How urgent</small><b><?= h(['urgent' => 'Urgent', 'high' => 'High', 'medium' => 'Normal', 'low' => 'Low'][$e->severity] ?? ucfirst((string) $e->severity)) ?></b></div><div><small>Who has it</small><b><?= h(trim((string) $e->owner) ?: 'Nobody yet') ?></b></div></div>
<?php if ($x['first'] !== ''): ?><p style="margin:0;white-space:pre-line"><?= h($x['first']) ?></p><?php endif; ?>
<div class="ft-cols"><div class="ft-form"><b class="ft-h">What happened</b><div class="stp"><?php foreach ($x['notes'] as $i => $t): ?><div class="<?= $i ? 'ok' : 'now' ?>"><i><i class="ic ic-sm i-<?= $i ? 'check' : 'edit' ?>" aria-hidden="true"></i></i><div><b><?= h(str_replace('Status → ', 'Marked ', $t['t'])) ?></b><small><?= h($t['s']) ?></small></div></div><?php endforeach; ?><div class="<?= $x['notes'] ? 'ok' : 'now' ?>"><i><i class="ic ic-sm i-alert" aria-hidden="true"></i></i><div><b>Reported</b><small><?= h(sl_date($e->created_at, 'M j H:i') . (trim((string) $e->maker) !== '' ? ' · ' . trim($e->maker) : '')) ?></small></div></div></div>
<?php if ($x['canManage']): ?><form class="ft-note" data-sl-form data-sl-reload action="ajax/sl/cargo_exception_ajax.php" method="post"><input type="hidden" name="op" value="note"><input type="hidden" name="id" value="<?= $x['id'] ?>"><label class="fld"><input type="text" name="note" maxlength="2000" required aria-label="Write a note" placeholder="Write a note" autocomplete="off"></label><button type="submit" class="mx-ib" aria-label="Save the note"><i class="ic i-send" aria-hidden="true"></i></button></form><?php endif; ?></div>
<div><b class="ft-h"><?= count($x['parcels']) === 1 ? 'The parcel' : 'Parcels' ?></b><?php foreach (array_slice($x['parcels'], 0, 12) as $p): ?><<?= $p['href'] ? 'a href="' . h($p['href']) . '" data-tb-pane' : 'div' ?> class="lr"><span class="tx"><b class="mono"><?= h($p['id']) ?></b><small><?= h($p['sub']) ?></small></span><span class="sl-pill <?= h($p['cls']) ?>"><?= h($p['pill']) ?></span></<?= $p['href'] ? 'a' : 'div' ?>><?php endforeach; ?><?php if (!$x['parcels']): ?><p class="ft-mu" style="margin:10px 0">No parcel is linked</p><?php endif; ?><?php if ($x['photos']): ?><div class="ft-ph"><?php foreach ($x['photos'] as $i => $p): ?><a href="<?= h($p) ?>" target="_blank" rel="noopener"><img src="<?= h($p) ?>" alt="Photo <?= $i + 1 ?>" loading="lazy"></a><?php endforeach; ?></div><?php endif; ?></div></div></div></div>
<div class="ft-ft"><?php if ($x['canManage']): ?><button type="button" class="tbtn" data-sheet="own" aria-haspopup="dialog"><i class="ic i-user" aria-hidden="true"></i>Pass on</button><?php if ($x['open']): ?><?php if ($e->status === 'open'): ?><button type="button" class="tbtn" <?= $EP ?> data-p-op="status" data-p-status="in_progress"><i class="ic i-play" aria-hidden="true"></i>Start</button><?php endif; ?><button type="button" class="tbtn pri push" <?= $EP ?> data-p-op="status" data-p-status="resolved"><i class="ic i-check" aria-hidden="true"></i>Mark done</button><?php endif; ?><?php else: ?><a class="tbtn" href="<?= h($cur['href']) ?>" data-tb-pane>Open it</a><?php endif; ?></div>
<?php if ($x['canManage']) { $who = ['' => 'Choose a person']; foreach ($x['staff'] as $s) $who[(int) $s['id']] = $s['label']; sl_phoneSheet('own', 'Pass it on', '<form class="v2-shb ft-form" data-sl-form data-sl-reload action="ajax/sl/cargo_exception_ajax.php" method="post"><input type="hidden" name="op" value="assign"><input type="hidden" name="id" value="' . $x['id'] . '">' . sl_ftPick('Who takes it', 'owner_id', $who, (string) (int) $e->owner_id, 'required') . '<button type="submit" class="tbtn pri wide">Pass it on</button></form>'); } ?>
<?php elseif ($task): $T = 'data-ft-act="ajax/staffops/staffops_ajax.php" data-p-action="task_status" data-p-id="' . (int) $task->id . '"'; ?>
<?= $head((string) $task->title, (string) $task->entity_ref, $pill) ?>
<div class="ft-scr"><div class="ft-in"><div class="kv"><div><small>Due</small><b><?= h($task->due_at ? sl_ftWhen($task->due_at) : 'Any time') ?></b></div><div><small>Given by</small><b><?= h(trim((string) $task->maker) ?: 'Not known') ?></b></div><div><small>How urgent</small><b><?= h(['high' => 'Urgent', 'low' => 'Can wait'][$task->priority] ?? 'Normal') ?></b></div><div><small>Started</small><b><?= h($task->started_at ? sl_ftWhen($task->started_at) : 'Not yet') ?></b></div></div><?php if (trim((string) $task->description) !== ''): ?><p style="margin:0;white-space:pre-line"><?= h($task->description) ?></p><?php endif; ?></div></div>
<div class="ft-ft"><?php if ($task->status === 'open'): ?><button type="button" class="tbtn" <?= $T ?> data-p-status="in_progress" data-ok="Started"><i class="ic i-play" aria-hidden="true"></i>Start</button><?php endif; ?><button type="button" class="tbtn pri push" <?= $T ?> data-p-status="done" data-ok="Done"><i class="ic i-check" aria-hidden="true"></i>Mark done</button></div>
<?php elseif ($file === 'handover_ready.php'):
$past = ($arg['show'] ?? '') === 'past'; $wait = defined('CDP_PA_READY_DAYS') ? (int) CDP_PA_READY_DAYS : 14;
$ps = []; foreach (sl_whReady('', [], 3000) as $r) { $r->days = (int) floor((time() - strtotime((string) ($r->ready_at ?: $r->order_date))) / 86400); if ($past ? $r->days > $wait : $r->module === ($cur['icon'] === 'key' && $show === 'sea' ? 'sea' : 'air')) $ps[] = $r; }
$us = sl_usersById(array_map(fn($r) => (int) $r->sender_id, $first = array_slice($ps, 0, 40))); ?>
<?= $head($cur['t'], $cur['s'], $pill) ?>
<div class="ft-scr"><div class="ft-in"><div class="kv c3"><div><small>Parcels</small><b><?= sl_num(count($ps)) ?></b></div><div><small>Customers</small><b><?= sl_num(count(array_unique(array_map(fn($r) => (int) $r->sender_id, $ps)))) ?></b></div><div><small>Longest wait</small><b><?= $ps ? max(array_map(fn($r) => $r->days, $ps)) . ' days' : 'None' ?></b></div></div>
<div><?php foreach ($first as $r): $u = sl_wpHref($r->module, (int) $r->order_id); ?><<?= $u ? 'a href="' . h($u) . '" data-tb-pane' : 'div' ?> class="lr"><span class="gi<?= $r->module === 'sea' ? ' blue' : '' ?>"><i class="ic i-<?= $r->module === 'sea' ? 'ship' : 'plane' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h(sl_userName($us[(int) $r->sender_id] ?? null)) ?></b><small class="mono"><?= h($r->trk) ?></small></span><span class="rt"><?= h($r->days . ' day' . ($r->days === 1 ? '' : 's')) ?><small><?= h(trim((string) $r->bay) !== '' ? 'Shelf ' . $r->bay : sl_weight($r->total_weight)) ?></small></span></<?= $u ? 'a' : 'div' ?>><?php endforeach; ?></div></div></div>
<div class="ft-ft"><?php if (count($ps) > 40): ?><span>40 of <?= sl_num(count($ps)) ?></span><?php endif; ?><a class="tbtn pri push" href="<?= h($cur['href']) ?>"><i class="ic i-key" aria-hidden="true"></i>Hand out</a></div>
<?php elseif ($cur): ?>
<?= $head($cur['t'], $cur['s'], '<a class="tbtn" href="' . h($cur['href']) . '">Open full page</a>') ?>
<iframe class="tb-pane ft-frame" src="<?= h($cur['href']) ?>" title="<?= h($cur['t']) ?>"></iframe>
<?php else: ?><div class="none" style="flex:1"><i class="ic i-check" aria-hidden="true"></i><b><?= $show === 'done' ? count($d['done']) . ' done today' : 'Nothing is waiting for you' ?></b></div><?php endif; ?></section>
</div></main>
