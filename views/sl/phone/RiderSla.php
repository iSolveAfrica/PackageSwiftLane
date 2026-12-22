<?php
/**
 * M-RiderSla: riders behind their planned times today, from the route planner. Shown here, changed there: the limits.
 * Left out: a target rate, wrong-code counts and the three rule switches; the system has no such settings.
 */
include __DIR__ . '/_ds.php';
$s = $d['set'];
$pct = $d['done'] ? (int) round($d['onTime'] / $d['done'] * 100) : null;
$avg = $d['late'] ? (int) round(array_sum(array_map(fn($x) => $x->by, $d['late'])) / count($d['late'])) : 0;
$live = sl_deskPage('ridertrack');
echo sl_phoneTop('Running late', 'Planned times today', ['back' => sl_deskPage('dispatch') ?: 'menu.php'], sl_deskMore(ds_links('sla', $user)));
?>
<main class="mx-body" id="sl-main" tabindex="-1">
<section class="mx-k c2"><?= sl_mxKpi('alert', 'Late now', (string) $d['lateRiders'], 'of ' . ds_n($d['out'], 'rider') . ' out', $d['lateRiders'] ? 'down' : 'up') ?><?= sl_mxKpi('clock', 'On time', $pct === null ? '—' : $pct . '%', $d['done'] ? $d['onTime'] . ' of ' . $d['done'] . ' today' : 'none done yet', $pct === null ? '' : ($pct >= 90 ? 'up' : 'warn')) ?><?= sl_mxKpi('clock', 'Avg delay', $d['late'] ? ds_ago($avg) : '—', $d['late'] ? 'open late stops' : 'nothing late', $d['late'] ? 'warn' : '') ?><?= sl_mxKpi('truck', 'Delivered', (string) $d['kpis']['delivered_today'], $d['kpis']['failed_today'] ? $d['kpis']['failed_today'] . ' failed today' : 'today', $d['kpis']['failed_today'] ? 'down' : '') ?></section>
<section class="mx-card mx-intro"><b>Running-late alerts</b><p>A stop is late when it is more than <?= (int) $s['late_min'] ?> minutes behind its planned time and still open. Call the rider or the customer before they call you.</p></section>
<?php if ($d['late']): ?>
<div class="mx-sec"><h2>Late stops</h2><small><?= count($d['late']) ?></small></div>
<section class="mx-card mx-list ds-w">
<?php foreach (array_slice($d['late'], 0, 40) as $x): ?>
<a class="mx-row" href="<?= h(dl_manager($user) ? 'delivery_dispatch.php?id=' . (int) $x->request_id : ($live ?: 'dispatch_queues.php?tab=late')) ?>"><span class="mx-ava"><?= h(sl_initials($x->rider)) ?></span><span class="mx-rm"><b><?= h(trim($x->rider) . ' · ' . ds_area($x->address)) ?></b><small><?= $x->status === 'arrived' ? 'At the door' : 'On the way' ?> · planned <?= h(sl_date($x->eta, 'H:i')) ?></small><small>Delivery #<?= (int) $x->request_id ?> · <?= h($x->contact_name) ?></small></span><span class="mx-rr"><?= ds_pill('overdue', ds_ago($x->by) . ' late') ?></span></a>
<?php endforeach; ?>
</section>
<?php else: ?><?= sl_mxEmpty('check', 'Nobody is running late', $d['out'] ? 'Every open stop is inside its planned time.' : 'No rider is on a planned route now.') ?><?php endif; ?>
<?php if ($d['alerts']): ?>
<div class="mx-sec"><h2>Other alerts</h2></div>
<section class="mx-card mx-list ds-w"><?php foreach (array_slice($d['alerts'], 0, 12) as $a): ?><?= sl_mxRow(['offline' => 'cloud', 'stuck' => 'pin', 'idle_loading' => 'warehouse'][$a['type']] ?? 'alert', $a['name'], ltrim(str_replace($a['name'], '', $a['message'])) !== '' ? ucfirst(trim(str_replace($a['name'], '', $a['message']))) : $a['message'], $live ? ds_ch() : '', $live ? $live . (strpos($live, '?') === false ? '?' : '&') . 'rider=' . (int) $a['driver_id'] : '') ?><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($t = $d['trail']): $e = end($t['xy']); ?>
<div class="mx-sec"><h2>Trail · <?= h($t['name']) ?></h2><?php if ($live): ?><a href="<?= h($live) ?>">Live riders</a><?php endif; ?></div>
<section class="dz-map ds-trail"><svg viewBox="0 0 360 180" role="img" aria-label="Path of <?= h($t['name']) ?>, north is up"><polyline points="<?= h(implode(' ', array_map(fn($p) => $p[0] . ',' . $p[1], $t['xy']))) ?>"></polyline><circle class="a" cx="<?= $t['xy'][0][0] ?>" cy="<?= $t['xy'][0][1] ?>" r="4"></circle><circle class="b" cx="<?= $e[0] ?>" cy="<?= $e[1] ?>" r="7"></circle></svg><div class="dz-hint"><?= h(sl_date($t['from'], 'H:i') . ' to ' . sl_date($t['to'], 'H:i')) ?> · red is the last position</div></section>
<?php elseif ($live): ?><section class="mx-card mx-list"><?= sl_mxRow('route', 'Live riders', 'No recent trail to draw here', ds_ch(), $live) ?></section><?php endif; ?>
<div class="mx-sec"><h2>Time limits</h2></div>
<section class="mx-card mx-kv">
  <div><span><i class="ic ic-sm i-clock" aria-hidden="true"></i>Behind planned time</span><b><?= (int) $s['late_min'] ?> min</b></div>
  <div><span><i class="ic ic-sm i-warehouse" aria-hidden="true"></i>Loading at the hub</span><b><?= (int) $s['idle_loading_min'] ?> min</b></div>
  <div><span><i class="ic ic-sm i-pin" aria-hidden="true"></i>Standing still</span><b><?= (int) $s['stuck_min'] ?> min</b></div>
  <div><span><i class="ic ic-sm i-cloud" aria-hidden="true"></i>No position sent</span><b><?= (int) $s['offline_min'] ?> min</b></div>
</section>
<?php if ($d['next']): $q = $d['next']['q']; ?>
<div class="mx-sec"><h2>Who should take the next job</h2><a href="delivery_dispatch.php?id=<?= (int) $q->id ?>">Assign</a></div>
<p class="mx-note">Delivery #<?= (int) $q->id ?> to <?= h(ds_area($q->address)) ?></p>
<section class="mx-card mx-list ds-w"><?php foreach ($d['next']['best'] as $i => $c): ?><div class="mx-row"><span class="mx-ava"><?= h(sl_initials($c['name'])) ?></span><span class="mx-rm"><b><?= h($c['name']) ?></b><small><?= h(ds_n($c['stops'], 'stop') . ' left' . ($c['nearby'] !== null ? ' · nearest ' . $c['nearby'] . ' km away' : '')) ?></small></span><span class="mx-rr"><?php if ($i === 0): ?><?= ds_pill('delivered', 'Best') ?><?php endif; ?><small>Score <?= (int) round($c['score']) ?></small></span></div><?php endforeach; ?></section>
<p class="mx-note">Lower is better: 3 points for each stop left, plus the distance in km.</p>
<?php endif; ?>
<div class="mx-btns"><a class="mx-btn" href="dispatch_queues.php?tab=late">Open the late queue</a><?php if ($d['planner']): ?><a class="mx-btn sec" href="route_planner.php">Edit the time limits</a><?php endif; ?></div>
<p class="mx-note">Each door delivery needs the customer’s code and a photo. A delivery that is on the way must be recalled before another rider can take it.</p>
</main>
