<?php
/**
 * M-StaffAct: one staff member's day on a phone (staff_activity.php). Same $d as the web page
 * (views/sl/data/staff_activity.php sl_staffActivityData): day tabs (day), person (id), every action.
 */
require_once CDP_ROOT . '/views/sl/data/phone_people.php';
require_once __DIR__ . '/_g.php';
$slPhone['nav'] = 'staff';
$r = $d['dayRow'] ?? null;
$cur = $d['cur'] ?? null;
$pill = ['create' => ['New', 'delivered'], 'update' => ['Changed', 'pending'], 'delete' => ['Deleted', 'overdue']];
$one = isset($_GET['id']) || isset($_GET['day']);
$span = in_array($_GET['span'] ?? '', ['live', 'today', 'week'], true) ? $_GET['span'] : 'live';
$feed = $one ? [] : sl_ppTeamFeed($d['people'], $span);
$rows = [
    ['icon' => 'user', 'label' => 'One person, one day', 'sub' => 'Check-in, active time and every action', 'href' => 'staff_activity.php?id=' . (int) $d['id']],
    $user->cdp_hasPermission('view_staff_productivity') ? ['icon' => 'chart', 'label' => 'Productivity report', 'href' => sl_route('StaffProductivity')] : null,
];
if ($one) $rows[0] = null;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-people.css')) ?>">
<?= sl_gTop('Staff activity', $one && $cur ? $cur['name'] . ' · ' . ($d['dayLabel'] ?? '') : '', $one ? 'staff_activity.php' : 'menu.php', $rows) ?>
<main class="mx-body">
<?php if (!$one): ?>
<nav class="mx-seg" aria-label="Period">
<?php foreach (['live' => 'Live', 'today' => 'Today', 'week' => 'Week'] as $k => $l): ?>
  <a class="<?= $k === $span ? 'on' : '' ?>" href="<?= h('staff_activity.php?span=' . $k) ?>"<?= $k === $span ? ' aria-current="page"' : '' ?>><?= h($l) ?></a>
<?php endforeach; ?>
</nav>
<?php if ($feed): ?>
<section class="mx-card mx-list pp-wrap">
<?php foreach ($feed as $a): $p = $pill[$a['verb']] ?? null; ?>
  <a class="mx-row" href="<?= h('staff_activity.php?id=' . $a['id']) ?>"><span class="mx-ava"><?= h($a['ini']) ?></span><span class="mx-rm"><b><?= h($a['name']) ?></b><small><?= h(ucfirst($a['what'])) ?><?= $a['n'] > 1 ? ' · ' . (int) $a['n'] . ' times' : '' ?> · <?= h($a['where']) ?></small></span><span class="mx-rr"><?php if ($p && $a['verb'] !== 'create'): ?><span class="sl-pill <?= $p[1] ?>"><?= $p[0] ?></span><?php endif; ?><small><?= h($a['ago']) ?></small></span></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('activity', $span === 'live' ? 'Nothing in the last hour' : 'No actions recorded', 'Work done by the team shows here as it happens.', $span === 'live' ? 'See today' : '', 'staff_activity.php?span=today') ?>
<?php endif; ?>
<?php else: ?>
<nav class="mx-seg" aria-label="Day">
<?php foreach ($d['days'] as $x): ?>
  <a class="<?= $x['day'] === $d['day'] ? 'on' : '' ?>" href="<?= h(sl_url(['day' => $x['day'], 'seg' => null])) ?>"<?= $x['day'] === $d['day'] ? ' aria-current="true"' : '' ?>><?= h($x['label']) ?></a>
<?php endforeach; ?>
</nav>
<?php if (count($d['people']) > 1): ?>
<form method="get" class="mx-card mx-form">
  <div class="mx-two">
    <label class="mx-f"><small>Staff member</small><select class="mx-in" name="id" onchange="this.form.submit()"><?php foreach ($d['people'] as $p): ?><option value="<?= (int) $p['id'] ?>"<?= $p['id'] === $d['id'] ? ' selected' : '' ?>><?= h($p['name']) ?></option><?php endforeach; ?></select></label>
    <label class="mx-f"><small>Day</small><input class="mx-in" type="date" name="day" value="<?= h($d['day']) ?>" max="<?= date('Y-m-d') ?>" onchange="this.form.submit()"></label>
  </div>
  <noscript><button type="submit" class="mx-btn">Show</button></noscript>
</form>
<?php endif; ?>
<?php if (!$cur): ?>
<?= sl_mxEmpty('users', 'No staff you can view') ?>
<?php else: $n = $d['now']; ?>
<div class="mx-ban <?= $n['state'] === 'Online' ? 'ok' : 'info' ?>"><i class="ic ic-sm i-activity" aria-hidden="true"></i><span><b><?= h($n['state']) ?></b> · last on <?= h($n['page']) ?> · <?= h($n['ago']) ?> · <?= h($n['device']) ?> · <?= (int) $n['today'] ?> actions today</span></div>
<?php if ($r): ?>
<section class="mx-card mx-kv">
  <div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Checked in</span><b><?= h($r['checkIn']) ?> · <?= h($r['checkWhy']) ?></b></div>
  <div><span><i class="ic ic-sm i-logout" aria-hidden="true"></i>Checked out</span><b><?= h($r['checkOut']) ?></b></div>
  <div><span><i class="ic ic-sm i-activity" aria-hidden="true"></i>Active</span><b><?= h($r['active']) ?> (<?= h($r['activePct']) ?>)</b></div>
  <div><span><i class="ic ic-sm i-moon" aria-hidden="true"></i>Idle</span><b><?= h($r['idle']) ?></b></div>
  <div><span><i class="ic ic-sm i-check" aria-hidden="true"></i>Actions</span><b><?= (int) $r['actions'] ?> · <?= h($r['pkgs']) ?></b></div>
</section>
<?php if ($r['acts']): ?>
<section class="mx-card mx-list">
<?php foreach ($r['acts'] as $i => $a): $p = $pill[$a['verb']] ?? null; if ($i === 20): ?><details class="g-more"><summary>Show <?= count($r['acts']) - 20 ?> more</summary><?php endif; ?>
  <<?= $a['ref'] !== '' ? 'a href="' . h($a['href']) . '"' : 'div' ?> class="mx-row"><span class="mx-ava"><?= h($cur['ini']) ?></span><span class="mx-rm"><b><?= h($a['label']) ?></b><small><?= h($a['verbL']) ?><?= $a['ref'] !== '' ? ' · ' . h($a['ref']) : '' ?></small></span><span class="mx-rr"><?php if ($p): ?><span class="sl-pill <?= $p[1] ?>"><?= $p[0] ?></span><?php endif; ?><small><?= h($a['at']) ?></small></span></<?= $a['ref'] !== '' ? 'a' : 'div' ?>>
<?php endforeach; ?>
<?= count($r['acts']) > 20 ? '</details>' : '' ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('clock', 'No actions recorded', 'Nothing was created or changed on this day.') ?>
<?php endif; ?>
<?php else: ?>
<?= sl_mxEmpty('clock', 'No recorded activity on this day', $cur['name'] . ' did not check in.') ?>
<?php endif; ?>
<?php endif; ?>
<?php endif; ?>
</main>
