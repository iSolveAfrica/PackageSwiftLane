<?php
/**
 * StaffActivity - from docs/handover/artifact-source/StaffActivity.dc.html.
 * Data: views/sl/data/staff_activity.php (sl_staffActivityData, helpers/staff_activity.php).
 */
if (!isset($d)) { $d = []; }
$r = $d['dayRow'];
?>
<div class="row g8 mut sm"><a href="<?= sl_route('StaffRoles') ?>">Staff &amp; Roles</a><i class="ic ic-sm i-right" aria-hidden="true"></i><span style="color:var(--ink)">Staff activity</span></div>
<div class="sl-head"><div><h1 class="sl-title">Staff activity</h1><p class="sl-lede">Day by day for each person: check-in, check-out, active and idle time, and every action with its package number</p></div><div class="row g8 wrap"><div class="sl-seg boxed"><?php foreach ($d['days'] as $x): ?><a class="<?= $x['day'] === $d['day'] ? 'on' : '' ?>" href="<?= h(sl_url(['day' => $x['day'], 'seg' => null])) ?>"><?= h($x['label']) ?></a><?php endforeach; ?></div><form method="get" class="row g6"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><input class="sl-in mono" type="date" name="day" value="<?= h($d['day']) ?>" max="<?= date('Y-m-d') ?>" onchange="this.form.submit()" aria-label="Pick a day" style="height:36px"></form><?php if ($user->cdp_hasPermission('view_staff_productivity')): ?><a class="sl-btn ghost" href="<?= sl_route('StaffProductivity') ?>"><i class="ic ic-sm i-chart" aria-hidden="true"></i>Productivity report</a><?php endif; ?><?php if ($d['canExport']): ?><a class="sl-btn" href="<?= h(sl_url(['export' => 'csv'])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export</a><?php endif; ?></div></div>
<div class="row g8 wrap"><?php foreach ($d['people'] as $p): ?><a class="sa-p <?= $p['id'] === $d['id'] ? 'on' : '' ?>" href="<?= h(sl_url(['id' => $p['id'], 'seg' => null])) ?>"><span class="sl-av sm"><?= h($p['ini']) ?></span><?= h($p['name']) ?></a><?php endforeach; ?></div>
<?php if (!$d['cur']): ?><div class="sl-card"><div class="sl-empty"><span class="sl-tile"><i class="ic i-users" aria-hidden="true"></i></span>No staff you can view.</div></div><?php else: $n = $d['now']; ?>
<div class="sa-now" role="status"><span class="sa-ld"></span><b class="fw5"><?= h($n['state']) ?></b><span>Last on <b class="fw5"><?= h($n['page']) ?></b></span><span class="mut">· last activity <?= h($n['ago']) ?></span><span class="mut">· <?= h($n['device']) ?></span><span class="mut">· <?= h($n['where']) ?></span><span class="grow"></span><span class="mono sm"><?= (int) $n['today'] ?> actions today</span></div>
<section class="sl-card col g16 sa2-day">
<div class="row g12 wrap" style="align-items:center"><span class="sl-av sa2-av"><?= h($d['cur']['ini']) ?></span><div class="col grow"><h2 class="sl-ct" style="font-size:18px"><?= h($d['cur']['name']) ?></h2><span class="mut sm"><?= h($d['cur']['role']) ?> · <?= h($d['dayLabel']) ?></span></div><?php if ($r): ?><span class="sa-cov <?= h($r['cov'][1]) ?>"><i class="ic ic-sm i-info" aria-hidden="true"></i><?= h($r['cov'][0]) ?></span><?php endif; ?></div>
<?php if (!$r): ?><div class="sl-empty"><span class="sl-tile"><i class="ic i-clock" aria-hidden="true"></i></span>No recorded activity on this day.</div><?php else:
    $pct = max(0, min(100, (float) $r['activePctN'])); $C = 2 * M_PI * 22; ?>
<div class="sa2-kpis">
  <div class="sa2-k"><span class="sa2-ic in"><i class="ic ic-sm i-logout" style="transform:scaleX(-1)" aria-hidden="true"></i></span><div><small>Checked in</small><b><?= h($r['checkIn']) ?></b><em><?= h($r['checkWhy']) ?></em></div></div>
  <div class="sa2-k"><span class="sa2-ic out"><i class="ic ic-sm i-logout" aria-hidden="true"></i></span><div><small>Checked out</small><b><?= h($r['checkOut']) ?></b><em>last recorded action</em></div></div>
  <div class="sa2-k"><svg class="sa2-ring" viewBox="0 0 56 56" role="img" aria-label="Active <?= h($r['activePct']) ?> of the working window"><circle cx="28" cy="28" r="22"/><circle class="v" cx="28" cy="28" r="22" stroke-dasharray="<?= round($C, 1) ?>" stroke-dashoffset="<?= round($C * (1 - $pct / 100), 1) ?>"/><text x="28" y="32" text-anchor="middle"><?= (int) round($pct) ?>%</text></svg><div><small>Active</small><b><?= h($r['active']) ?></b><em>of the working window</em></div></div>
  <div class="sa2-k"><span class="sa2-ic idle"><i class="ic ic-sm i-hourglass" aria-hidden="true"></i></span><div><small>Idle</small><b><?= h($r['idle']) ?></b><em><?= h($r['idleNote']) ?></em></div></div>
  <div class="sa2-k"><span class="sa2-ic act"><i class="ic ic-sm i-activity" aria-hidden="true"></i></span><div><small>Actions</small><b><?= sl_num($r['actions']) ?></b><em><?= h($r['pkgs']) ?></em></div></div>
  <div class="sa2-k"><span class="sa2-ic pre"><i class="ic ic-sm i-clock" aria-hidden="true"></i></span><div><small>Before check-in</small><b><?= h($r['before']) ?></b><em>not part of the working window</em></div></div>
</div>
<div class="sa2-tlwrap">
  <div class="row between sm"><span class="fw5 row g6"><i class="ic ic-sm i-clock" aria-hidden="true"></i>The day</span><span class="row g12 mut sm"><span class="row g6"><i class="sa2-lg a"></i>Active</span><span class="row g6"><i class="sa2-lg i"></i>Idle</span><span class="row g6"><i class="sa2-lg m"></i>Check-in / out</span></span></div>
  <div class="sa2-marks"><span class="in" style="<?= h($r['inPos']) ?>">In <?= h($r['checkIn']) ?></span><span class="out" style="<?= h($r['outPos']) ?>">Out <?= h($r['checkOut']) ?></span></div>
  <div class="sa-tl sa2-tl" role="img" aria-label="Active and idle time through the day"><?php foreach ($r['segs'] as $sg): ?><a class="sa-seg <?= h($sg['k'] . ' ' . $sg['sel']) ?>" style="<?= h($sg['pos']) ?>" aria-label="<?= h($sg['tip']) ?>" title="<?= h($sg['tip']) ?>" href="<?= h(sl_url(['seg' => $sg['i']])) ?>"></a><?php endforeach; ?><i class="sa2-mk" style="<?= h($r['inPos']) ?>"></i><i class="sa2-mk out" style="<?= h($r['outPos']) ?>"></i></div>
  <div class="sa-ax" style="grid-template-columns:repeat(<?= count($r['hours']) ?>,1fr)"><?php foreach ($r['hours'] as $hh): ?><span><?= h($hh) ?></span><?php endforeach; ?></div>
</div>
<?php endif; ?></section>
<?php if ($r): ?>
<div class="sa2-grid">
  <div class="col g16" style="min-width:0">
    <section class="sl-card col g8"><div class="sl-ch" style="margin:0 0 4px"><div><h2 class="sl-ct">Stretches of the day</h2><div class="mut sm">Click one to see exactly what was done in it</div></div><?php if ($_GET['seg'] ?? null): ?><a class="sl-btn ghost sm" href="<?= h(sl_url(['seg' => null])) ?>">Show all</a><?php endif; ?></div>
      <?php foreach ($r['rows'] as $x): ?><a class="sa2-row <?= h($x['sel']) ?>" href="<?= h(sl_url(['seg' => $x['i']])) ?>"><span class="sa2-dot <?= $x['active'] ? 'a' : 'i' ?>"></span><span class="mono"><?= h($x['span']) ?></span><span class="sa2-what"><b><?= h($x['what']) ?></b><?php if ($x['chips']): ?><span><?php foreach ($x['chips'] as $c): ?><span class="sa-chip"><?= h($c) ?></span><?php endforeach; ?></span><?php endif; ?></span><span class="sa2-dur"><i style="width:<?= (int) $x['pct'] ?>%" class="<?= $x['active'] ? 'a' : 'i' ?>"></i></span><span class="mono sm"><?= h($x['dur']) ?></span></a><?php endforeach; ?>
    </section>
    <section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">Active minutes by hour</h2><div class="mut sm">How busy each hour was</div></div></div>
      <div class="sa2-hours" role="img" aria-label="Active minutes per hour"><?php foreach ($r['hm'] as $k => $x): ?><span class="sa2-hb" title="<?= h($x['t']) ?>"><b><?= $x['m'] ? (int) $x['m'] : '' ?></b><i class="<?= h($x['c']) ?>" style="height:<?= max(2, (int) $x['p']) ?>%"></i><small><?= h($r['hmL'][$k]) ?></small></span><?php endforeach; ?></div>
    </section>
    <div class="sa2-two">
      <section class="sl-card col g10"><h2 class="sl-ct">What the time was spent on</h2><?php foreach ($d['mods'] as $m): ?><div class="sa-bar"><span><?= h($m['n']) ?></span><i style="<?= h($m['w']) ?>"></i><b class="mono fw5" style="text-align:right"><?= (int) $m['c'] ?></b></div><?php endforeach; ?><?php if (!$d['mods']): ?><div class="mut sm">No logged actions this day.</div><?php endif; ?>
        <div class="row g8 wrap sm" style="margin-top:4px"><span class="sa-v create"><i class="ic ic-sm i-plus" aria-hidden="true"></i><?= (int) $d['verbs']['c'] ?> created</span><span class="sa-v update"><i class="ic ic-sm i-edit" aria-hidden="true"></i><?= (int) $d['verbs']['u'] ?> updated</span><span class="sa-v delete"><i class="ic ic-sm i-trash" aria-hidden="true"></i><?= (int) $d['verbs']['d'] ?> deleted</span><span class="sa-v other"><?= (int) $d['verbs']['o'] ?> other</span></div></section>
      <section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">This week</h2><div class="mut sm">Active and idle hours · click a day</div></div><span class="mono sm"><?= h($d['wkTotal']) ?></span></div>
        <div class="sa-wk sa2-wk"><?php foreach ($d['week'] as $w): ?><a class="sa-wd <?= h($w['cls']) ?>" href="<?= h(sl_url(['day' => $w['day'], 'seg' => null])) ?>" title="<?= h($w['tip']) ?>" style="color:inherit"><span class="mono" style="font-size:12.5px;color:var(--muted)"><?= h($w['h']) ?></span><i class="id" style="<?= h($w['ih']) ?>"></i><i class="ac" style="<?= h($w['ah']) ?>"></i><small><?= h($w['d']) ?></small><small class="mono"><?= h($w['in']) ?></small></a><?php endforeach; ?></div></section>
    </div>
  </div>
  <aside class="sl-card col sa2-acts"><div class="sl-ch" style="margin:0 0 6px"><div><h2 class="sl-ct"><?= h($r['selTitle']) ?></h2><div class="mut sm"><?= h($r['selSub']) ?><?= $r['actsTotal'] > count($r['acts']) ? ' · first ' . count($r['acts']) . ' of ' . sl_num($r['actsTotal']) : ' · ' . sl_num($r['actsTotal']) . ' actions' ?></div></div></div>
    <div class="sa2-list"><?php foreach ($r['acts'] as $a): $vi = ['create' => 'i-plus', 'update' => 'i-edit', 'delete' => 'i-trash'][$a['verb']] ?? 'i-activity'; ?><div class="sa2-act"><span class="mono mut"><?= h($a['at']) ?></span><span class="sa2-vi <?= h($a['verb']) ?>" title="<?= h($a['verbL']) ?>"><i class="ic ic-sm <?= $vi ?>" aria-hidden="true"></i></span><span class="grow" style="min-width:0"><?= h($a['label']) ?></span><?php if ($a['ref'] !== ''): ?><a class="sa-chip" href="<?= h($a['href']) ?>"><?= h($a['ref']) ?></a><?php endif; ?></div><?php endforeach; ?>
    <?php if (!$r['acts']): ?><div class="mut sm" style="padding:12px 0">No actions. Nothing was clicked or typed for longer than the idle limit.</div><?php endif; ?></div>
  </aside>
</div>
<?php endif; ?>
<?php endif; ?>
