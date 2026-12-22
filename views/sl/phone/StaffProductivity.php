<?php
/**
 * M-StaffProd: staff productivity on a phone (staff_productivity.php). Same $d as the web page
 * (views/sl/data/staff_activity.php sl_staffProductivityData): period, sort, ranking, team chart by day.
 */
require_once CDP_ROOT . '/views/sl/data/phone_people.php';
require_once __DIR__ . '/_g.php';
$slPhone['nav'] = 'staff';
$sorts = ['active_seconds' => 'Active time', 'packages_added' => 'Packages created', 'packages_edited' => 'Packages edited', 'utilisation' => 'Utilisation', 'days_worked' => 'Days worked', 'name' => 'Name'];
$bars = array_slice($d['dayEvents'], -14, 14, true);
$mx = max(1, max($bars ?: [0]));
$lastDay = array_key_last($bars);
$icons = ['users', 'clock', 'moon', 'activity'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-people.css')) ?>">
<?= sl_gTop('Staff productivity', '', 'menu.php', [$d['canExport'] ? ['icon' => 'download', 'label' => 'Export report', 'sub' => 'CSV file of these dates', 'href' => 'ajax/reports/staff_productivity_export_ajax.php?from=' . rawurlencode($d['from']) . '&to=' . rawurlencode($d['to']), 'attrs' => 'download'] : null, $user->cdp_hasPermission('view_staff_activity') ? ['icon' => 'activity', 'label' => 'Staff activity', 'href' => sl_route('StaffActivity')] : null]) ?>
<main class="mx-body">
<nav class="mx-seg" aria-label="Period">
<?php foreach ($d['periods'] as $p): ?>
  <a class="<?= $p['k'] === $d['period'] ? 'on' : '' ?>" href="<?= h(sl_url(['period' => $p['k'], 'from' => null, 'to' => null])) ?>"<?= $p['k'] === $d['period'] ? ' aria-current="true"' : '' ?>><?= h($p['label']) ?></a>
<?php endforeach; ?>
</nav>
<form method="get" class="mx-card mx-form">
  <div class="mx-two"><label class="mx-f"><small>From</small><input class="mx-in" type="date" name="from" value="<?= h($d['from']) ?>" max="<?= date('Y-m-d') ?>" onchange="this.form.submit()"></label><label class="mx-f"><small>To</small><input class="mx-in" type="date" name="to" value="<?= h($d['to']) ?>" max="<?= date('Y-m-d') ?>" onchange="this.form.submit()"></label></div>
  <div class="mx-two"><label class="mx-f"><small>Staff member</small><select class="mx-in" name="uid" onchange="this.form.submit()"><option value="">Everyone</option><?php foreach ($d['scopePeople'] as $id => $n): ?><option value="<?= (int) $id ?>"<?= $id === $d['uid'] ? ' selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select></label>
  <label class="mx-f"><small>Rank by</small><select class="mx-in" name="sort" onchange="this.form.submit()"><?php foreach ($sorts as $k => $l): ?><option value="<?= h($k) ?>"<?= $k === $d['sort'] ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select></label></div>
  <noscript><button type="submit" class="mx-btn">Show</button></noscript>
</form>
<section class="mx-k c2">
<?php foreach (array_slice($d['kpis'], 0, 4) as $i => $k) echo sl_gKpi($icons[$i], $k['l'], (string) $k['v'], ['note' => $k['s']]); ?>
</section>
<div class="mx-sec"><h2>Ranking</h2></div>
<?php if ($d['rows']): ?>
<section class="mx-card mx-list">
<?php foreach ($d['rows'] as $r): ?>
  <a class="mx-row" href="<?= h(sl_route('StaffActivity', ['id' => $r['id']])) ?>"><span class="mx-ava"><?= h($r['ini']) ?></span><span class="mx-rm"><b><?= h($r['name']) ?></b><small><?= (int) $r['days'] ?> day<?= $r['days'] === 1 ? '' : 's' ?> · <?= h($r['active']) ?> active · <?= (int) $r['created'] ?> created</small></span><span class="mx-rr"><b><?= sl_num($r['events']) ?></b><small>actions</small></span></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('chart', 'No staff activity in this period') ?>
<?php endif; ?>
<?php if (count($bars) > 1): ?>
<section class="mx-card mx-bars" role="img" aria-label="Actions per day for the team, <?= h($d['chartSub']) ?>">
  <div class="mx-bh"><b>Actions per day (team)</b></div>
  <div class="mx-bc"><?php foreach ($bars as $day => $v): ?><span class="<?= $day === $lastDay ? 'now' : '' ?>" title="<?= h(sl_date($day, 'D j M') . ': ' . sl_num($v)) ?>"><i style="height:<?= max(6, (int) round($v / $mx * 100)) ?>%"></i><small><?= h(sl_date($day, count($bars) > 7 ? 'j' : 'D')) ?></small></span><?php endforeach; ?></div>
</section>
<?php endif; ?>
</main>
