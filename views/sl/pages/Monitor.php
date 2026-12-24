<?php
/**
 * Activity monitor (monitor.php). Everything is drawn by dataJs/sl/hm_monitor.js from ajax/sl/hm_admin.php.
 * Styles: assets/swiftlane/pages/Monitor.css (loaded by board name).
 */
if (!isset($d)) { $d = []; }
?>
<?php $person = (int) ($d['user'] ?? 0); $embed = !empty($d['embed']); ?>
<div class="hm<?= $person ? ' hm-person-mode' : '' ?><?= $embed ? ' hm-embed' : '' ?>" id="hm" data-tab="<?= h($d['tab']) ?>" data-sid="<?= (int) $d['sid'] ?>" data-user="<?= $person ?>" data-person="<?= $person ? 1 : 0 ?>" data-embed="<?= $embed ? 1 : 0 ?>" data-days="<?= (int) $d['days'] ?>" data-path="<?= h($d['path'] ?? '') ?>" data-api="ajax/sl/hm_admin.php">
<?php if ($person): ?>
  <?php if (!$embed): ?><div class="sl-head"><div><a class="mut sm" href="monitor.php?tab=sessions">Activity monitor</a><h1 class="sl-title">Activity of <?= h($d['name']) ?></h1><p class="sl-lede say">Up to <?= (int) $d['retention'] ?> days</p></div></div><?php endif; ?>
  <div class="hm-period" data-hm-period>
    <div class="sl-seg boxed" data-hm-pdays><a data-v="1">Today</a><a data-v="7">7 days</a><a data-v="30">30 days</a><a data-v="90">90 days</a><a data-v="180">180 days</a></div>
    <label class="hm-range"><span>From</span><input type="date" class="sl-in" data-hm-from></label><label class="hm-range"><span>to</span><input type="date" class="sl-in" data-hm-to></label>
    <span class="mut sm" data-hm-plabel></span>
    <?php if ($embed): ?><a class="sl-btn ghost sm" target="_top" data-hm-full href="monitor.php?user=<?= $person ?>"><i class="ic ic-sm i-expand" aria-hidden="true"></i>Open full screen</a><?php endif; ?>
  </div>
  <nav class="hm-tabs" role="tablist" aria-label="Activity views">
    <button type="button" role="tab" data-hm-tab="overview"><i class="ic ic-sm i-chart" aria-hidden="true"></i>Overview</button>
    <button type="button" role="tab" data-hm-tab="sessions"><i class="ic ic-sm i-clock" aria-hidden="true"></i>Visits</button>
    <button type="button" role="tab" data-hm-tab="heat"><i class="ic ic-sm i-grid" aria-hidden="true"></i>Heatmaps</button>
  </nav>
  <section class="hm-panel" data-hm-panel="overview" hidden><div data-hm-person><p class="mut">Loading…</p></div></section>
  <section class="hm-panel" data-hm-panel="live" hidden><div data-hm-live></div></section>
<?php else: ?>
  <div class="sl-head">
    <div><h1 class="sl-title">Activity monitor</h1><p class="sl-lede say">Visits are kept <?= (int) $d['retention'] ?> days</p></div>
    <div class="row g8 wrap"><?php if (!empty($d['canSet'])): ?><form class="row g8" data-sl-form action="ajax/sl/hm_settings_ajax.php" method="post"><label class="sl-sel native" title="Clicks and taps are kept for every visit. Page recordings use the visitor's data and your storage."><select name="rate" aria-label="Share of visits with a page recording"><?php foreach (array_unique([0, 5, 10, 25, 50, 100, (int) $d['rate']]) as $r): ?><option value="<?= $r ?>"<?= $r === (int) $d['rate'] ? ' selected' : '' ?>><?= $r ? 'Record ' . $r . '% of visits' : 'Record no visits' ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></label><button class="sl-btn sm" type="submit">Save</button></form><?php endif; ?><span class="hm-pulse" data-hm-updated>Updating…</span></div>
  </div>
  <?php if (empty($d['ok'])): ?><div class="sl-banner warn">The monitor tables could not be created. The database user needs the CREATE privilege once.</div><?php endif; ?>

  <div class="hm-kpis" data-hm-kpis>
    <div class="hm-kpi now"><small>On the platform now</small><b data-k="now">—</b><span data-k="now-s">&nbsp;</span></div>
    <div class="hm-kpi"><small>Customers now</small><b data-k="customer">—</b><span>signed-in customers</span></div>
    <div class="hm-kpi"><small>Staff now</small><b data-k="staff">—</b><span data-k="staff-s">staff and riders</span></div>
    <div class="hm-kpi"><small>Visits today</small><b data-k="sessions">—</b><span data-k="sessions-s">&nbsp;</span></div>
    <div class="hm-kpi"><small>Clicks and taps today</small><b data-k="clicks">—</b><span data-k="pages-s">&nbsp;</span></div>
    <div class="hm-kpi"><small>Average active time</small><b data-k="avg">—</b><span>per visit today</span></div>
  </div>

  <nav class="hm-tabs" role="tablist" aria-label="Monitor views">
    <button type="button" role="tab" data-hm-tab="live"><span class="hm-live-dot" aria-hidden="true"></span>Live now <em data-hm-n="live"></em></button>
    <button type="button" role="tab" data-hm-tab="sessions"><i class="ic ic-sm i-clock" aria-hidden="true"></i>All visits</button>
    <button type="button" role="tab" data-hm-tab="heat"><i class="ic ic-sm i-grid" aria-hidden="true"></i>Heatmaps</button>
  </nav>

  <section class="hm-panel" data-hm-panel="live" hidden>
    <div class="hm-bar"><div class="sl-seg boxed" data-hm-livefilter><a class="on" data-v="">Everyone</a><a data-v="customer">Customers</a><a data-v="staff">Staff</a><a data-v="rider">Riders</a><a data-v="visitor">Visitors</a></div><span class="mut sm">Refreshes every 5 seconds. Green: active · amber: idle · grey: on another tab or app.</span></div>
    <div class="hm-live" data-hm-live></div>
  </section>
<?php endif; ?>

  <section class="hm-panel" data-hm-panel="sessions" hidden>
    <form class="hm-bar" data-hm-sform>
      <div class="sl-seg boxed" data-hm-role<?= $person ? ' hidden' : '' ?>><a class="on" data-v="">Everyone</a><a data-v="customer">Customers</a><a data-v="staff">Staff</a><a data-v="rider">Riders</a><a data-v="visitor">Visitors</a></div>
      <label class="sl-search"><i class="ic ic-sm i-search" aria-hidden="true"></i><input name="q" placeholder="Name, IP address or page" aria-label="Search visits"></label>
      <?php if (!$person): ?><input class="sl-in hm-day" type="date" name="day" aria-label="Day"><?php else: ?><input type="hidden" name="day" value=""><?php endif; ?>
      <span class="mut sm" data-hm-stotal></span>
    </form>
    <div class="sl-card flush"><div class="sl-tw"><table class="sl-table hm-table"><thead><tr><th>Person</th><th>Arrived</th><th>Left</th><th>Time</th><th>Active · idle · away</th><th class="num">Pages</th><th class="num">Clicks</th><th>Device</th><th>Last page</th></tr></thead><tbody data-hm-srows></tbody></table></div></div>
    <div class="hm-pager" data-hm-pager></div>
  </section>

  <section class="hm-panel" data-hm-panel="heat" hidden>
    <div class="hm-bar">
      <label class="sl-sel native hm-page-sel"><select data-hm-hpath aria-label="Page"></select><i class="ic ic-sm i-down" aria-hidden="true"></i></label>
      <div class="sl-seg boxed" data-hm-hdev><a class="on" data-v="desktop">Computer</a><a data-v="tablet">Tablet</a><a data-v="phone">Phone</a></div>
      <?php if (!$person): ?><div class="sl-seg boxed" data-hm-hrole><a class="on" data-v="">Everyone</a><a data-v="customer">Customers</a><a data-v="staff">Staff</a><a data-v="visitor">Visitors</a></div>
      <div class="sl-seg boxed" data-hm-hdays><a data-v="1">Today</a><a class="on" data-v="7">7 days</a><a data-v="30">30 days</a><a data-v="90">90 days</a><a data-v="180">180 days</a></div><?php endif; ?>
    </div>
    <div class="hm-heat">
      <div class="hm-stage-wrap"><div class="hm-stage-h"><b data-hm-htitle>Pick a page</b><span class="mut sm" data-hm-hmeta></span><label class="hm-op"><span>Heat</span><input type="range" min="0" max="100" value="75" data-hm-hop aria-label="Heat strength"></label></div><div class="hm-stage" data-hm-stage><p class="mut">Choose a page above to see where people click and tap on it.</p></div></div>
      <aside class="hm-heat-side">
        <section class="sl-card col g8"><h3 class="sl-ct">How far down people scroll</h3><div data-hm-scroll></div></section>
        <section class="sl-card col g8"><h3 class="sl-ct">Most clicked on this page</h3><ol class="hm-top" data-hm-top></ol></section>
        <section class="sl-card col g6"><h3 class="sl-ct">Key</h3><p class="mut sm" style="margin:0"><span class="hm-key hot"></span> many clicks · <span class="hm-key cold"></span> few · <span class="hm-key rage"></span> repeated (frustrated) clicks · <span class="hm-key dead"></span> clicks on things that are not buttons or links</p></section>
      </aside>
    </div>
  </section>

  <section class="hm-panel hm-visit" data-hm-panel="visit" hidden>
    <div class="hm-visit-h" data-hm-vhead></div>
    <div class="hm-visit-b">
      <div class="hm-play">
        <div class="hm-pages" data-hm-vpages role="tablist" aria-label="Pages in this visit"></div>
        <div class="hm-player" data-hm-player><p class="mut">Loading the recording…</p></div>
        <p class="mut sm hm-note">This is the real page as the person saw it, rebuilt from the recording (not a screenshot). What they typed shows as ●●●.</p>
      </div>
      <aside class="hm-tl-wrap">
        <div class="hm-tl-h"><b>What they did</b><div class="sl-seg boxed sm" data-hm-tlf><a class="on" data-v="">All</a><a data-v="click">Clicks</a><a data-v="form">Forms</a><a data-v="away">Idle &amp; away</a></div></div>
        <ol class="hm-tl" data-hm-tl></ol>
      </aside>
    </div>
  </section>
</div>
