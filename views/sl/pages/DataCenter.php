<?php
/**
 * Data Center - control tower over shipments, quotes, AI and revenue.
 * Data: views/sl/data/data_center.php (sl_dataCenterData). Styles: assets/swiftlane/pages/DataCenter.css.
 */
if (!isset($d)) { $d = []; }
$tones = ['blue' => 'var(--ch-2)', 'violet' => 'var(--ch-4)', 'green' => 'var(--ch-1)', 'orange' => 'var(--ch-5)', 'amber' => 'var(--ch-3)', 'pink' => 'var(--ch-6)'];
$periods = [7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '12 months'];
$cSea = 'var(--ch-2)'; $cAir = 'var(--ch-5)'; $cRoad = 'var(--ch-1)';
$mixTot = max(1, array_sum($d['mix']));
$stTot = max(1, array_sum(array_column($d['stages'], 1)));
$care = $d['care'];
$lanePeak = max(1, ...array_map(fn($l) => $l[1], $d['lanes'] ?: [['', 1]]));
?>
<header class="dc-head">
  <div class="dc-title">
    <span class="dc-logo" aria-hidden="true"><i class="ic i-globe"></i></span>
    <div><p class="dc-eyebrow">Control tower</p><h1>Data Center</h1><p class="dc-sub">Shipments, quotes, AI and revenue across air, sea and road — live from your records</p></div>
  </div>
  <div class="dc-tools">
    <nav class="dc-periods" aria-label="Period">
      <?php foreach ($periods as $k => $lbl): ?><a href="<?= h(sl_url(['days' => $k])) ?>"<?= $d['days'] === $k ? ' class="on" aria-current="true"' : '' ?>><?= h($lbl) ?></a><?php endforeach; ?>
    </nav>
    <span class="dc-live"><i></i>Updated <?= h($d['updated']) ?></span>
  </div>
</header>

<section class="dc-kpis" aria-label="Key figures" style="--n:<?= count($d['kpis']) ?>">
  <?php foreach ($d['kpis'] as $k): $col = $tones[$k['tone']] ?? 'var(--ch-2)'; $tag = $k['href'] ? 'a' : 'div'; ?>
    <<?= $tag ?> class="dc-k" style="--tone:<?= $col ?>"<?= $k['href'] ? ' href="' . h($k['href']) . '"' : '' ?>>
      <span class="dc-k-top"><span class="dc-k-ic"><i class="ic ic-sm i-<?= h($k['icon']) ?>" aria-hidden="true"></i></span><span class="dc-k-l"><?= h($k['l']) ?></span></span>
      <span class="dc-k-row">
        <b class="dc-k-v"><?= h($k['v']) ?></b>
        <?php if ($k['delta'] !== null): $good = $k['up'] ? $k['delta'] >= 0 : $k['delta'] <= 0; ?>
          <span class="dc-delta <?= $good ? 'up' : 'down' ?>"><?= $k['delta'] >= 0 ? '▲' : '▼' ?> <?= h(number_format(abs($k['delta']), 1)) ?><?= !empty($k['deltaPts']) ? ' pts' : '%' ?></span>
        <?php endif; ?>
      </span>
      <span class="dc-k-s"><?= h($k['sub']) ?></span>
      <?= dc_spark($k['spark'], $col) ?>
    </<?= $tag ?>>
  <?php endforeach; ?>
</section>

<div class="dc-grid2">
  <section class="dc-card" aria-labelledby="dc-qb">
    <div class="dc-ch"><div><h2 id="dc-qb">Quote vs booking trend</h2><p>Last six months · <?= sl_num($d['totals']['q']) ?> quotes and <?= sl_num($d['totals']['b']) ?> bookings in the selected period</p></div>
      <div class="dc-legend"><span><i style="background:var(--ch-4)"></i>Quotes</span><span><i style="background:var(--ch-2)"></i>Bookings</span></div></div>
    <?= dc_svgLines($d['months'], [['Quotes', $d['mQuotes'], 'var(--ch-4)'], ['Bookings', $d['mBook'], 'var(--ch-2)']], 'Quotes and bookings by month') ?>
    <?php $q6 = array_sum($d['mQuotes']); $b6 = array_sum($d['mBook']); $best = $b6 > 0 ? $d['months'][array_search(max($d['mBook']), $d['mBook'])] : '—'; ?>
    <div class="dc-mix">
      <div class="dc-mix-i"><span class="dc-mix-ic" style="--tone:var(--ch-4)"><i class="ic ic-sm i-file" aria-hidden="true"></i></span><span class="col"><small>Quotes · 6 months</small><b><?= sl_num($q6) ?></b></span></div>
      <div class="dc-mix-i"><span class="dc-mix-ic" style="--tone:var(--ch-2)"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><span class="col"><small>Bookings · 6 months</small><b><?= sl_num($b6) ?></b></span></div>
      <div class="dc-mix-i"><span class="dc-mix-ic" style="--tone:var(--ch-1)"><i class="ic ic-sm i-chart" aria-hidden="true"></i></span><span class="col"><small>Busiest month</small><b><?= h($best) ?></b></span></div>
    </div>
  </section>
  <section class="dc-card" aria-labelledby="dc-mode">
    <div class="dc-ch"><div><h2 id="dc-mode">Shipment volume by mode</h2><p>Shipments booked each month</p></div>
      <div class="dc-legend"><span><i style="background:<?= $cSea ?>"></i>Sea</span><span><i style="background:<?= $cAir ?>"></i>Air</span><span><i style="background:<?= $cRoad ?>"></i>Road</span></div></div>
    <?= dc_svgBars($d['months'], [['Sea', $d['mSea'], $cSea], ['Air', $d['mAir'], $cAir], ['Road', $d['mRoad'], $cRoad]], 'Shipments by mode and month') ?>
    <div class="dc-mix" role="img" aria-label="Active now: <?= h(implode(', ', array_map(fn($k, $v) => "$k $v", array_keys($d['mix']), $d['mix']))) ?>">
      <?php foreach ($d['mix'] as $m => $v): $c = ['Sea' => $cSea, 'Air' => $cAir, 'Road' => $cRoad][$m]; ?>
        <div class="dc-mix-i"><span class="dc-mix-ic" style="--tone:<?= $c ?>"><i class="ic ic-sm i-<?= ['Sea' => 'ship', 'Air' => 'plane', 'Road' => 'truck'][$m] ?>" aria-hidden="true"></i></span><span class="col"><small><?= h($m) ?> · active</small><b><?= sl_num($v) ?></b></span><span class="dc-mix-pct"><?= sl_pct($v, $mixTot) ?>%</span></div>
      <?php endforeach; ?>
    </div>
  </section>
</div>

<div class="dc-grid3">
  <section class="dc-card" aria-labelledby="dc-pipe">
    <div class="dc-ch"><div><h2 id="dc-pipe">Shipment pipeline</h2><p>Open shipments by stage, plus those delivered in the period</p></div></div>
    <ol class="dc-pipe">
      <?php $pc = ['var(--ch-3)', 'var(--ch-4)', 'var(--ch-2)', 'var(--ch-5)', 'var(--ch-1)']; $i = 0; foreach ($d['stages'] as [$lbl, $n]): ?>
        <li><span class="dc-pipe-l"><i style="background:<?= $pc[$i] ?>"></i><?= h($lbl) ?></span><b><?= sl_num($n) ?></b><span class="dc-bar"><i style="width:<?= max($n ? 3 : 0, (int) round($n / $stTot * 100)) ?>%;background:<?= $pc[$i++] ?>"></i></span></li>
      <?php endforeach; ?>
    </ol>
    <?php if ($d['lanes']): ?>
      <h3 class="dc-h3">Busiest destinations</h3>
      <ul class="dc-lanes"><?php foreach ($d['lanes'] as [$city, $n]): ?><li><span><i class="ic ic-sm i-pin" aria-hidden="true"></i><?= h($city) ?></span><span class="dc-bar sm"><i style="width:<?= (int) round($n / $lanePeak * 100) ?>%"></i></span><b><?= sl_num($n) ?></b></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
  <section class="dc-card" aria-labelledby="dc-ai">
    <div class="dc-ch"><div><h2 id="dc-ai">AI &amp; customer care</h2><p>Conversations in the period</p></div><a class="dc-link" href="<?= h(sl_route('AiCenter')) ?>">AI centre<i class="ic ic-sm i-right" aria-hidden="true"></i></a></div>
    <div class="dc-ai">
      <div class="dc-ai-hero"><img src="<?= h(cdp_asset('assets/swiftlane/king-headset.png')) ?>" alt="" width="44" height="44"><div><b><?= sl_num($care['gee']) ?></b><span>Mr. GEE chats with customers</span></div></div>
      <dl class="dc-stats">
        <div><dt>Staff AI sessions</dt><dd><?= sl_num($care['staff']) ?></dd></div>
        <div><dt>Care chats AI answered</dt><dd><?= sl_num($care['carebot']) ?></dd></div>
        <div><dt>AI messages</dt><dd><?= sl_num($care['aiMsgs']) ?></dd></div>
        <div><dt>New care conversations</dt><dd><?= sl_num($care['new']) ?></dd></div>
        <div><dt>Handed to a person</dt><dd><?= sl_num($care['handover']) ?></dd></div>
        <div><dt>Resolved</dt><dd><?= sl_num($care['resolved']) ?></dd></div>
        <div><dt>Open now</dt><dd><?= sl_num($care['open']) ?></dd></div>
        <div><dt>Average rating</dt><dd><?= $care['rating'] > 0 ? number_format($care['rating'], 1) . ' ★' : '—' ?></dd></div>
      </dl>
      <div class="dc-gauge" style="--p:<?= $care['selfServe'] === null ? 0 : (int) round($care['selfServe']) ?>"><span class="dc-bar"><i></i></span><span><b><?= $care['selfServe'] === null ? '—' : (int) round($care['selfServe']) . '%' ?></b> of care conversations solved without a handover</span></div>
    </div>
  </section>
  <section class="dc-card" aria-labelledby="dc-exc">
    <div class="dc-ch"><div><h2 id="dc-exc">Exceptions</h2><p>What needs a person now</p></div></div>
    <ul class="dc-exc">
      <?php foreach ($d['exc'] as [$lbl, $n, $ic, $tone, $href]): $tag = $href ? 'a' : 'div'; ?>
        <li><<?= $tag ?> class="dc-exc-i<?= $n ? '' : ' zero' ?>" style="--tone:<?= $tones[$tone] ?>"<?= $href ? ' href="' . h($href) . '"' : '' ?>><span class="dc-k-ic"><i class="ic ic-sm i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="grow"><?= h($lbl) ?></span><b><?= sl_num($n) ?></b><?php if ($href): ?><i class="ic ic-sm i-right dc-go" aria-hidden="true"></i><?php endif; ?></<?= $tag ?>></li>
      <?php endforeach; ?>
    </ul>
    <p class="dc-note"><i class="ic ic-sm i-info" aria-hidden="true"></i>Quotes are road delivery prices issued and shipments saved as quotations. Conversion is the share of quotes the customer approved.</p>
  </section>
</div>

<section class="dc-track" aria-labelledby="dc-tr">
  <div class="dc-ch"><div><h2 id="dc-tr">Shipment tracking &amp; live transit</h2><p>Pick a shipment to see its route, carrier, times and progress on the map</p></div><a class="dc-link" href="<?= h(sl_route('LiveTracking')) ?>">Open live tracking<i class="ic ic-sm i-right" aria-hidden="true"></i></a></div>
  <?php $tc = $d['tc']; $tcTitle = 'Shipment tracking'; $tcNoun = 'shipments'; $tcExpand = sl_route('LiveTracking'); $tcLight = true; include __DIR__ . '/partials/track_console.php'; ?>
  <?php if (empty($tc['items'])): ?><div class="dc-empty"><i class="ic i-box" aria-hidden="true"></i><span>No open shipments to track right now.</span></div><?php endif; ?>
</section>
