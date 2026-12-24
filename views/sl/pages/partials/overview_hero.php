<?php
/**
 * Overview top: header with actions, view bar, "you" card, today cards and the freight section.
 * Data: views/sl/data/overview_hero.php ($d['view'], $d['profile'], $d['cards'], $d['freight']).
 * Styles: assets/swiftlane/overview-hero.css.
 */
$hv = $d['view']; $hp = $d['profile']; $hc = $d['cards']; $hf = $d['freight'];
$canAddCon = $user->cdp_hasPermission(['add_consolidate_shipment', 'add_consolidate_package']);
$canFin = function_exists('cdp_financeEnabled') && cdp_financeEnabled() && $user->cdp_hasPermission('financial_sheet') && cdp_canViewMoney($user);
require_once CDP_ROOT . '/views/sl/pages/partials/square_bars.php';
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/overview-hero.css')) ?>">
<header class="ovh-head">
  <div class="ovh-title"><i class="ic i-grid" aria-hidden="true"></i><h1 class="sl-title">Overview</h1></div>
  <div class="ovh-acts">
    <span class="ovh-who"><?= h($hp['name']) ?> · <?= h(date('M Y')) ?></span>
    <?php if ($user->cdp_hasPermission('add_package')): ?><a class="sl-btn sm ghost" href="<?= sl_route('NewPackage') ?>">New Package</a><?php endif; ?>
    <?php if ($canAddCon): ?><a class="sl-btn sm ghost" href="<?= sl_route('NewConsolidation') ?>">New Consolidation</a><?php endif; ?>
    <?php if ($canFin): ?><a class="sl-btn sm ghost" href="<?= sl_route('FinancialSheet') ?>">Financial Sheet</a><?php endif; ?>
    <?php if ($user->cdp_hasPermission('add_shipment')): ?><a class="sl-btn sm" href="<?= sl_route('NewShipment') ?>"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New Shipment</a><?php endif; ?>
  </div>
</header>
<?php
$adminView = cdp_dashboardType($user->userlevel) === 'admin';
// The operations briefing (partials/overview_brief.php) is not shown on the Overview.
if (!$adminView) include __DIR__ . '/overview_work.php';
?>

<?php if ($hv['mode'] !== 'none'): ?>
<form class="ovh-view" method="get" action="index.php" aria-label="Dashboard view">
  <span class="ovh-vl"><i class="ic ic-sm i-filter" aria-hidden="true"></i>View</span>
  <?php if ($hv['canAir'] && $hv['canSea'] && (!function_exists('sl_moduleEnabled') || sl_moduleEnabled('sea'))): ?>
  <div class="ovh-seg" role="group" aria-label="Freight mode">
    <?php foreach (['all' => ['Air & Sea', 'i-layers'], 'air' => ['Air', 'i-plane'], 'sea' => ['Sea', 'i-ship']] as $m => [$ml, $mi]): ?>
    <a class="<?= $hv['mode'] === $m ? 'on' : '' ?>" href="<?= h(sl_url(['v' => $m === 'all' ? null : $m])) ?>"<?= $hv['mode'] === $m ? ' aria-current="true"' : '' ?>><i class="ic ic-sm <?= $mi ?>" aria-hidden="true"></i><?= $ml ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <span class="grow"></span>
  <div class="ovh-periods" role="group" aria-label="Period">
    <?php foreach (['today' => 'Today', 'week' => 'This Week', 'month' => 'This Month', 'year' => 'This Year'] as $pk => $pl): ?>
    <a class="<?= $hv['period'] === $pk ? 'on' : '' ?>" href="<?= h(sl_url(['p' => $pk === 'month' ? null : $pk, 'from' => null, 'to' => null])) ?>"<?= $hv['period'] === $pk ? ' aria-current="true"' : '' ?>><?= $pl ?></a>
    <?php endforeach; ?>
  </div>
  <div class="ovh-range">
    <?php if ($hv['mode'] !== 'all'): ?><input type="hidden" name="v" value="<?= h($hv['mode']) ?>"><?php endif; ?>
    <input type="hidden" name="p" value="custom">
    <label aria-label="From"><input type="date" name="from" value="<?= h($hv['from']) ?>" max="<?= h(date('Y-m-d')) ?>"></label>
    <span class="mut">to</span>
    <label aria-label="To"><input type="date" name="to" value="<?= h($hv['toShow']) ?>" max="<?= h(date('Y-m-d')) ?>"></label>
    <button class="sl-btn sm ghost" type="submit">Apply</button>
  </div>
</form>
<?php endif; ?>

<div class="ovh-wrap"><div class="ovh-grid<?= count($hc) <= 2 ? ' few' : '' ?>" style="--rows:<?= max(1, (int) ceil(count($hc) / 2)) ?>">
  <section class="ovh-me" aria-label="You">
    <div class="ovh-me-top">
      <div class="ovh-hi">
        <?= $slPic(64, false) ?>
        <div class="ovh-greet">
          <span class="ovh-hello"><?= h($hp['greet']) ?>,</span>
          <b class="ovh-first"><?= h($slFirst ?? $hp['name']) ?></b>
          <?php if (!empty($slOffice)): ?><span class="ovh-office"><i class="ic ic-sm i-pin" aria-hidden="true"></i><?= h($slOffice) ?></span><?php endif; ?>
        </div>
      </div>
      <?php $ck = (array) ($hp['clocks'] ?? []); ?>
      <div class="ovh-when">
        <span class="ovh-date" data-ovh-date><?= h(ucwords(strtolower((string) ($ck[0]['day'] ?? '')))) ?></span>
        <span class="ovh-times" data-ovh-clocks><?php foreach ($ck as $i => $c): ?><?= $i ? '<span class="ovh-sep">·</span>' : '' ?><span data-tz="<?= h($c['tz']) ?>"><b data-t><?= h($c['time']) ?></b> <?= h($c['label']) ?></span><?php endforeach; ?></span>
      </div>
    </div>
    <div class="ovh-chips">
      <?php foreach ($hp['chips'] as $c): ?><a href="<?= h($c['href']) ?>"><i class="ic ic-sm <?= h($c['icon']) ?>" aria-hidden="true"></i><?= h($c['l']) ?> <b><?= sl_num($c['n']) ?></b></a><?php endforeach; ?>
      <?php if ($hp['logOn']): ?><a href="<?= h(sl_route('ActivityLogs')) ?>"><i class="ic ic-sm i-activity" aria-hidden="true"></i>My activity</a><?php endif; ?>
      <a href="<?= h($slProfileUrl ?? '#') ?>"><i class="ic ic-sm i-user" aria-hidden="true"></i>My profile</a>
    </div>
  </section>

  <?php foreach ($hc as $c): ?>
  <article class="ovh-card t-<?= h($c['tone']) ?>">
    <a class="ovh-ch" href="<?= h($c['href']) ?>"><span class="ovh-eyebrow"><i class="ic ic-sm <?= h($c['icon']) ?>" aria-hidden="true"></i><?= h(str_replace('Mr. GEE', 'Mr. GEE today', $c['eyebrow'])) ?></span><?php if (!empty($c['alert'])): ?><span class="ovh-alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><?= h($c['alert']) ?></span><?php else: ?><i class="ic ic-sm i-expand ovh-go" aria-hidden="true"></i><?php endif; ?></a>
    <b class="ovh-big"><?= h($c['big']) ?></b>
    <span class="ovh-lede"><?= h($c['lede']) ?></span>
    <?php if ($c['sub']): ?><div class="ovh-sub" style="--n:<?= count($c['sub']) ?>"><?php foreach ($c['sub'] as $s): ?><span><b><?= h($s['n']) ?></b><small><?= h($s['l']) ?></small></span><?php endforeach; ?></div><?php endif; ?>
    <?= sl_squareBars($c['bars'], ['mint' => 3, 'blue' => 2][$c['tone']] ?? 1, (string) ($c['barsL'] ?? 'Last 14 days')) ?>
    <div class="ovh-foot"><span><?= h(str_replace('Chats', 'Chats with Mr. GEE', $c['barsL'])) ?></span><span><?= h($c['barsR']) ?></span></div>
  </article>
  <?php endforeach; ?>
</div></div>

<?php if ($hf):
    $n = count($hf['cur']);
    $pace = $hf['pace'];
?>
<section class="ovh-freight ovh-freight--focus" id="freight" aria-label="<?= h($hf['title']) ?>">
  <?php
  $ffPer = ['today' => 'Today', 'yesterday' => 'Yesterday', 'week' => 'This week', '7d' => 'Last 7 days', 'month' => 'This month', '30d' => 'Last 30 days', 'lastmonth' => 'Last month',
      'quarter' => 'This quarter', '90d' => 'Last 90 days', 'year' => 'This year', '12m' => 'Last 12 months', 'lastyear' => 'Last year', 'custom' => 'Pick dates…'];
  $ffAct = strtok($_SERVER['REQUEST_URI'] ?? '', '?') . '#freight';
  ?>
  <form class="ovh-ff" method="get" action="<?= h($ffAct) ?>" aria-label="Filter air and sea freight">
    <?php if ($hv['mode'] !== 'all' && $hv['mode'] !== 'none'): ?><input type="hidden" name="v" value="<?= h($hv['mode']) ?>"><?php endif; ?>
    <label class="ovh-ff-p"><i class="ic ic-sm i-calendar" aria-hidden="true"></i><span class="sl-sr">Period</span>
      <select name="p" data-ff-p><?php foreach ($ffPer as $pk => $pl): ?><option value="<?= h($pk) ?>"<?= $hv['period'] === $pk ? ' selected' : '' ?>><?= h($pl) ?></option><?php endforeach; ?></select></label>
    <span class="ovh-ff-d"<?= $hv['period'] === 'custom' ? '' : ' hidden' ?> data-ff-d>
      <label><span class="sl-sr">From</span><input type="date" name="from" value="<?= h($hv['from']) ?>" max="<?= h(date('Y-m-d')) ?>"></label><span class="mut">to</span>
      <label><span class="sl-sr">To</span><input type="date" name="to" value="<?= h($hv['toShow']) ?>" max="<?= h(date('Y-m-d')) ?>"></label>
      <button class="sl-btn sm" type="submit">Show</button>
    </span>
    <span class="ovh-ff-r mut sm"><?= h(date('j M Y', strtotime($hv['from']))) ?> – <?= h(date('j M Y', strtotime($hv['toShow']))) ?></span>
  </form>
  <script>
  (function () {
    var f = document.currentScript.previousElementSibling, sel = f.querySelector('[data-ff-p]'), dd = f.querySelector('[data-ff-d]');
    function sync() { var c = sel.value === 'custom'; dd.hidden = !c; dd.querySelectorAll('input').forEach(function (i) { i.disabled = !c; }); }
    sel.addEventListener('change', function () { sync(); if (sel.value !== 'custom') f.submit(); else dd.querySelector('input').focus(); });
    sync();
  })();
  </script>
  <header class="ovh-freight-head">
    <div class="ovh-fl">    <span class="ovh-eyebrow"><i class="ic ic-sm i-layers" aria-hidden="true"></i><?= h($hf['title']) ?></span>
    <div class="ovh-tot"><b class="ovh-huge"><?= sl_num($hf['total']) ?></b><span class="mut">registered</span></div>
    <?php if ($pace === null): ?><p class="ovh-delta mut">Nothing registered at this point in <?= h($hf['prevLabel']) ?></p>
    <?php elseif ((float) $pace === 0.0): ?><p class="ovh-delta"><span class="eq">= on pace</span> with <?= h($hf['prevLabel']) ?></p>
    <?php else: ?><p class="ovh-delta"><span class="<?= $pace < 0 ? 'dn' : 'up' ?>"><?= $pace < 0 ? '↘' : '↗' ?> <?= abs($pace) ?>%</span> <?= $pace < 0 ? 'behind' : 'ahead of' ?> <?= h($hf['prevLabel']) ?> · <?= sl_num($hf['prevSame']) ?> then</p><?php endif; ?>
    </div>
    <div class="ovh-freight-modes">    <?php if ($hf['showSplit']): ?>
    <div class="ovh-split" role="img" aria-label="Air <?= (int) $hf['airPct'] ?>%, sea <?= (int) $hf['seaPct'] ?>%"><i class="air" style="width:<?= (int) $hf['airPct'] ?>%"></i><i class="sea" style="width:<?= (int) $hf['seaPct'] ?>%"></i></div>
    <div class="ovh-legend"><span><i class="air"></i>Air <?= (int) $hf['airPct'] ?>% · <?= sl_num($hf['air']) ?></span><span><i class="sea"></i>Sea <?= (int) $hf['seaPct'] ?>% · <?= sl_num($hf['sea']) ?></span></div>
    <?php endif; ?>
    </div>
  </header>
  <div class="ovh-fr">
    <h2 class="sl-ct">Registered per <?= h($hf['unit']) ?></h2>
    <?= sl_phoneSquareTable(['x' => count($hf['labels']) > 13 ? array_map(fn($l) => preg_match('/\d{1,2}/', (string) $l, $m) ? $m[0] : (string) $l, $hf['labels']) : $hf['labels'], 'xl' => $hf['labels'], 'series' => [['This period', 1, array_slice($hf['cur'], 0, max(1, count(array_filter($hf['cumCur'], fn($v) => $v !== null))))], [ucfirst((string) $hf['prevLabel']), 2, $hf['prev']]], 'title' => 'Registered per ' . $hf['unit']]) ?>
  </div>
    <div class="ovh-fstats">
      <div><span>Average a <?= h($hf['unit']) ?></span><b><?= sl_num($hf['avg']) ?></b></div>
      <div><span>Best <?= h($hf['unit']) ?></span><b><?= sl_num($hf['best']['n']) ?></b><small><?= h($hf['best']['l']) ?></small></div>
      <?php if ($hf['forecast'] !== null): ?><div><span>Projected period total</span><b><?= sl_num($hf['forecast']) ?></b><small><?= h($hf['forecastLabel']) ?> at this pace</small></div>
      <?php else: ?><div><span>Total registrations</span><b><?= sl_num($hf['book']) ?></b><small>all time</small></div><?php endif; ?>
      <div><span><?= ucfirst(h($hf['unit'])) ?>s with no registrations</span><b<?= $hf['quiet'] ? ' class="warn"' : '' ?>><?= (int) $hf['quiet'] ?></b><small>of <?= (int) $hf['buckets'] ?> with none</small></div>
    </div>
</section>
<?php endif; ?>

<?php if ($adminView) include __DIR__ . '/overview_work.php'; ?>

<script>(function(){var b=document.querySelector('[data-ovh-clocks]');if(!b||!window.Intl)return;var dt=document.querySelector('[data-ovh-date]');function t(){var n=new Date();try{b.querySelectorAll('[data-tz]').forEach(function(c){c.querySelector('[data-t]').textContent=new Intl.DateTimeFormat('en-GB',{timeZone:c.getAttribute('data-tz'),hour:'2-digit',minute:'2-digit',hour12:false}).format(n);});if(dt)dt.textContent=new Intl.DateTimeFormat('en-GB',{timeZone:'Africa/Accra',weekday:'short',day:'numeric',month:'short'}).format(n).replace(',','');}catch(e){}}t();setInterval(t,20000);})();</script>
