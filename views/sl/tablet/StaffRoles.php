<?php
/**
 * T-Staff: staff accounts and the chosen person beside them. $d = views/sl/data/staff.php sl_staffRolesData() (q, role, page), sel = user id.
 * The person comes from sl_staffProfileData(), which refuses people this viewer may not open; then only the list's own facts show.
 */
require_once __DIR__ . '/_mg.php';
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
require_once CDP_ROOT . '/views/sl/data/staff_profile.php';
$slPhone['nav'] = 'staff';
$sel = (int) ($_GET['sel'] ?? 0);
$row = null;
foreach ($d['rows'] as $r) if ($r['id'] === $sel) $row = $r;
$row = $row ?? ($d['rows'][0] ?? null);
$chips = [['All', sl_url(['role' => null, 'page' => null, 'sel' => null]), !$d['role'], (int) $d['total']]];
foreach ($d['byRole'] as $b) $chips[] = [$b['label'], sl_url(['role' => $b['id'], 'page' => null, 'sel' => null]), (int) $d['role'] === $b['id'], $b['n']];
$pill = fn($r) => $r['st'] !== 'Active' ? [$r['st'], $r['cls']] : ($r['seen'] === 'Now' ? ['Online', 'delivered'] : null);
$sub = array_filter([sl_num($d['total']) . ' people', $d['online'] ? sl_num($d['online']) . ' online' : '', $d['suspended'] ? sl_num($d['suspended']) . ' suspended' : '']);
$more = mg_more([$d['hasLog'] ? ['icon' => 'activity', 'label' => 'Staff activity', 'href' => sl_route('StaffActivity')] : null, ['icon' => 'eye', 'label' => 'View the app as a role', 'href' => 'departments.php'], sl_deskPage('staffhub') !== '' ? ['icon' => 'warehouse', 'label' => 'Branches, shifts and tasks', 'href' => sl_deskPage('staffhub')] : null,
    ['icon' => 'download', 'label' => 'Download this list', 'href' => sl_url(['export' => 'csv', 'sel' => null, 'page' => null])]]);
?>
<?= mg_css() . sl_phoneChartCss() ?>
<?= sl_tabletTop('Staff', implode(' · ', $sub), ($d['canPerms'] ? mg_seg([['People', 'users_list.php', true], ['Roles', sl_route('StaffPermissions'), false]], 'Staff and roles') : '') . $more . ($d['canAdd'] ? '<a class="tbtn pri" href="' . h(sl_route('InviteStaff')) . '" data-tb-pane><i class="ic i-plus" aria-hidden="true"></i>Invite</a>' : '')) ?>
<main class="tc fit"><div class="sp2">
<section class="pn tl" aria-label="Staff" data-tb-part="list"><div class="top"><?= mg_search('users_list.php', 'Name, e-mail or username', $d['q'], ['role' => $d['role'] ?: '', 'branch' => $d['branch']]) ?><?= mg_chips($chips, 'Role') ?><?php if ($d['branch'] !== ''): ?><a class="lk-all" data-tb-swap href="<?= h(sl_url(['branch' => null, 'page' => null])) ?>">Only <?= h($d['branch']) ?>. Show all branches</a><?php endif; ?></div>
<div class="rows" data-tb-scroll="rows"><?php foreach ($d['rows'] as $r) echo mg_row('', $r['name'], $r['role'] . ($r['branch'] !== '—' ? ' · ' . $r['branch'] : ''), ['ini' => $r['ini'], 'href' => sl_url(['sel' => $r['id']]), 'attrs' => 'data-tb-swap', 'on' => $row && $r['id'] === $row['id'], 'right' => ($pl = $pill($r)) ? '<span class="sl-pill ' . h($pl[1]) . '">' . h($pl[0]) . '</span>' : '<span class="rt">' . h(str_replace(' ago', '', $r['seen'])) . '</span>']); ?>
<?php if (!$d['rows']): ?><?= mg_none('search', 'Nobody matches', '', '<a class="tbtn" href="users_list.php">Show all</a>') ?><?php endif; ?></div>
<?= sl_tabletPager((int) $d['count'], (int) $d['per'], (int) $d['page']) ?></section>
<section class="pn clip mg-sp" aria-label="Person" data-tb-part="detail"><?php
$p = $row ? sl_staffProfileData($user, $core, $row['id']) : null;
if ($p && empty($p['denied'])) { $ptab = (string) ($_GET['tab'] ?? 'overview'); $puser = true; include __DIR__ . '/_staff_detail.php'; }
elseif ($row) { ?><div class="mg-h"><?= mg_up() ?><span class="av lg" aria-hidden="true"><?= h($row['ini']) ?></span><div><h2><?= h($row['name']) ?></h2><small><?= h($row['role']) ?></small></div></div><div class="mg-in"><?= mg_kv([['Email', $row['mail']], ['Branch', $row['branch'] !== '—' ? $row['branch'] : ''], ['Last here', $row['seen']], ['State', $row['st']]]) ?><div class="note info"><i class="ic i-lock" aria-hidden="true"></i><span>The rest of this profile is for people above this role.</span></div></div><?php }
else echo mg_none('users', 'Nobody chosen'); ?></section>
</div></main>
