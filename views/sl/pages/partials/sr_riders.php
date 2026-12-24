<?php
/**
 * Smart Routing, "Riders and vehicles": riders grouped by starred and vehicle type, the chosen rider's
 * vehicle card, today's route with a small map, earlier routes and statistics.
 * Input: $d['rv'] (srv_ridersView), $srAv. Only recorded figures are shown; nothing is filled in.
 */
$rv = $d['rv'] ?? ['groups' => [], 'sel' => null, 'count' => 0];
$s = $rv['sel'];
require_once CDP_ROOT . '/helpers/sl_phone.php';
require_once CDP_ROOT . '/views/sl/phone/_sr.php'; // vehicle picture and squares, shared with the phone and tablet
echo rt_css();
?>
<div class="sr-rv">
  <aside class="sl-card sr-rvlist" aria-label="Riders">
    <label class="sr-rvsearch"><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" data-sr-rv-search placeholder="Search riders or vehicles" aria-label="Search riders or vehicles" autocomplete="off"></label>
    <div class="sr-rvgroups">
      <?php foreach ($rv['groups'] as $g): ?>
      <details class="sr-rvg" open data-sr-rvg="<?= h($g['key']) ?>">
        <summary><span><?php if ($g['star']): ?><i class="ic ic-sm i-star sr-star-on" aria-hidden="true"></i><?php endif; ?><?= h($g['label']) ?> <small><?= count($g['rows']) ?></small></span><i class="ic ic-sm i-up" aria-hidden="true"></i></summary>
        <?php foreach ($g['rows'] as $r): ?>
        <div class="sr-rvrow<?= $s && (int) $s['id'] === (int) $r['id'] ? ' sel' : '' ?>" data-search="<?= h(mb_strtolower($r['name'] . ' ' . $r['vehicle']['name'] . ' ' . $r['vehicle']['plate'])) ?>">
          <a href="<?= h($r['href']) ?>"<?= $s && (int) $s['id'] === (int) $r['id'] ? ' aria-current="true"' : '' ?>>
            <span class="sr-avwrap"><?= $srAv($r) ?><?php if ($r['online']): ?><i class="sr-online" title="Phone seen in the last few minutes"></i><?php endif; ?></span>
            <span class="sr-rider-t"><b><?= h($r['name']) ?></b><span class="mut"><?= h($r['vehicle']['name']) ?></span></span>
            <span class="sr-state st-<?= h($r['stateKey']) ?>"><?php if ($r['alert']): ?><i class="sr-alertdot" title="Needs attention"></i><span class="sl-chart-sr">Needs attention: </span><?php endif; ?><?= h($r['state']) ?></span>
          </a>
          <button type="button" class="sr-starbtn<?= $r['fav'] ? ' on' : '' ?>" data-sr-fav="<?= (int) $r['id'] ?>" aria-pressed="<?= $r['fav'] ? 'true' : 'false' ?>" aria-label="<?= $r['fav'] ? 'Remove ' . h($r['name']) . ' from favourites' : 'Add ' . h($r['name']) . ' to favourites' ?>"><i class="ic ic-sm i-star" aria-hidden="true"></i></button>
        </div>
        <?php endforeach; ?>
        <?php if (!$g['rows'] && $g['empty']): ?><p class="sr-rvnone mut"><?= h($g['empty']) ?></p><?php endif; ?>
      </details>
      <?php endforeach; ?>
      <p class="sr-rvnone mut" data-sr-rv-none hidden>No rider matches.</p>
      <?php if (!$rv['count']): ?><p class="sr-rvnone mut">No active riders yet. Riders are staff with the rider role; add one under Riders.</p><?php endif; ?>
    </div>
    <div class="sr-rvfoot"><button type="button" class="sl-btn block" data-sr-veh-open<?= $rv['count'] ? '' : ' disabled' ?>><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add vehicle</button></div>
  </aside>

  <?php if (!$s): ?>
  <section class="sl-card sr-rvmain"><div class="sr-emptybox">Pick a rider to see their vehicle, routes and statistics.</div></section>
  <?php else: $v = $s['vehicle']; $st = $s['stats']; ?>
  <section class="sl-card sr-rvmain" aria-label="<?= h($s['name']) ?>">
    <header class="sr-rvhead">
      <?= $srAv($s, 'lg') ?>
      <div class="grow"><h2 class="sr-h2"><?= h($s['name']) ?></h2><span class="mut">ID: <?= (int) $s['id'] ?><?= $s['zone'] ? ' · ' . h($s['zone']) : '' ?> · <?= h($s['stLabel']) ?></span></div>
      <?php if ($s['wa']): ?><a class="sr-round" href="<?= h($s['wa']) ?>" target="_blank" rel="noopener" aria-label="Message <?= h($s['name']) ?> on WhatsApp" title="Message on WhatsApp"><i class="ic ic-sm i-whatsapp" aria-hidden="true"></i></a><?php endif; ?>
      <?php if ($s['tel']): ?><a class="sr-round" href="<?= h($s['tel']) ?>" aria-label="Call <?= h($s['name']) ?>" title="Call <?= h($s['phone']) ?>"><i class="ic ic-sm i-phone" aria-hidden="true"></i></a><?php endif; ?>
      <a class="sr-round" href="<?= h($s['history']) ?>" aria-label="Open <?= h($s['name']) ?>'s full rider profile" title="Rider profile"><i class="ic ic-sm i-more" aria-hidden="true"></i></a>
    </header>

    <div class="sr-vcard" data-sr-vcard>
      <div class="sr-vinfo">
        <h3><?= h($v['name']) ?><?php if (!$v['active']): ?> <span class="sl-pill pending">Out of service</span><?php endif; ?></h3>
        <dl>
          <?php if ($v['max_kg']): ?><div><dt>Payload</dt><dd><?= h(srv_wt($v['max_kg'])) ?></dd></div><?php endif; ?>
          <?php if ($v['max_l']): ?><div><dt>Load volume</dt><dd><?= h(srv_num($v['max_l'], 0)) ?> L</dd></div><?php endif; ?>
          <?php if ($v['l']): ?><div><dt>Load length</dt><dd><?= (int) $v['l'] ?> cm</dd></div><?php endif; ?>
          <?php if ($v['w']): ?><div><dt>Load width</dt><dd><?= (int) $v['w'] ?> cm</dd></div><?php endif; ?>
          <?php if ($v['max_n']): ?><div><dt>Most pieces</dt><dd><?= (int) $v['max_n'] ?></dd></div><?php endif; ?>
        </dl>
        <div class="row g16 wrap">
          <?php if ($v['plate']): ?><span class="sr-plate" aria-label="Number plate <?= h($v['plate']) ?>"><small>GH</small><?= h($v['plate']) ?></span><?php else: ?><span class="sr-plate none">No plate saved</span><?php endif; ?>
          <a class="sr-dash" href="<?= h($s['docsUrl']) ?>">Documents<?= $v['docs'] ? ' (' . count($v['docs']) . ')' : '' ?></a>
          <button type="button" class="sr-dash" data-sr-veh-open="<?= (int) $s['id'] ?>">Edit vehicle</button>
        </div>
        <?php if (!$v['saved']): ?><p class="mut sr-fine">These are the standard figures for a <?= h($v['type']) ?>. Save this rider's own vehicle to plan with its real capacity.</p><?php endif; ?>
      </div>
      <?= rt_vehicleSvg($v['type']) ?>
    </div>

    <div class="sr-rvcols">
      <div class="sr-rvcol">
        <div class="row between g8"><h3 class="sr-h3">Routes</h3><a class="sr-dash" href="<?= h($s['history']) ?>">History</a></div>
        <?php if ($n = $s['now']): ?>
        <div class="sr-cap"><span><?= h($n['heading']) ?></span></div>
        <a class="sr-rt" href="<?= h($n['url']) ?>"><b>ID: <?= (int) $n['id'] ?> · <?= (int) $n['packages'] ?> package<?= $n['packages'] === 1 ? '' : 's' ?></b><span class="mut"><?= h($n['from']) ?> <i class="ic ic-sm i-arrow" aria-hidden="true"></i> <?= h($n['to'] ?: 'last stop') ?> · <?= (int) $n['done'] ?> of <?= (int) $n['stops'] ?> stops done</span></a>
        <div class="sr-mini" data-sr-mini role="img" aria-label="Map of route <?= (int) $n['id'] ?>"></div>
        <dl class="sr-figs"><div><dt>Distance</dt><dd><?= h($n['distance']) ?></dd></div><div><dt>Time left</dt><dd><?= h($n['timeLeft']) ?></dd></div><div><dt>Weight</dt><dd><?= h($n['weight']) ?></dd></div><div><dt>Volume</dt><dd><?= h($n['volume']) ?></dd></div></dl>
        <?php else: ?>
        <div class="sr-cap"><span>Today</span></div>
        <div class="sr-emptybox">No route today. <a href="<?= h(sl_route('SmartRouting', ['rider' => (int) $s['id']])) ?>">Create one in the routing overview</a>.</div>
        <?php endif; ?>
        <?php if ($s['earlier']): ?><div class="sr-cap"><span>Earlier routes</span></div>
        <?php foreach ($s['earlier'] as $e): ?><a class="sr-rt" href="<?= h($e['url']) ?>"><b>ID: <?= (int) $e["id"] ?> · <?= $e["packages"] ? (int) $e["packages"] . " package" . ($e["packages"] === 1 ? "" : "s") : (int) $e["stops"] . " stop" . ($e["stops"] === 1 ? "" : "s") ?></b><span class="mut"><?= h($e['date']) ?> · <?= h($e['from']) ?> <i class="ic ic-sm i-arrow" aria-hidden="true"></i> <?= h($e['to']) ?> · <?= h($e['distance']) ?></span></a><?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="sr-rvcol rt-w" id="sr-stats"><?= rt_stats($st, array_map(fn($x) => [$x['label'], $x['href'], $x['on'], $x['title']], $s['ranges'])) ?></div>
    </div>
  </section>
  <?php endif; ?>
</div>
