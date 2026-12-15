<?php
/**
 * Customers - from docs/handover/artifact-source/Customers.dc.html.
 * Data: views/sl/data/customers.php (sl_customersData). Every statistic (tiles, growth bars, Ship by,
 * customer status) opens its detail in the insight panel #cx-insight, drawn by
 * dataJs/sl/customers_stats.js from ajax/sl/customers_stats_ajax.php. The links stay as the
 * no-script fallback: the filtered table, scrolled into view (#cx-list).
 * With $d['listOnly'] only the list card is rendered (customers_list.php?partial=list).
 */
if (!isset($d)) { $d = []; }
$listOnly = !empty($d['listOnly']);
$segFilters = array_column($d['filters'], 'f');
$cx = fn(string $key, string $label = '') => 'data-cx-stat="' . h($key) . '" aria-controls="cx-insight" aria-expanded="false"' . ($label !== '' ? ' aria-label="' . h($label) . '"' : '');
$listUrl = fn(array $p) => h(sl_url($p + ['page' => null, 'q' => null, 'city' => null, 'ym' => null, 'partial' => null], 'customers_list.php') . '#cx-list');
?>
<?php if (!$listOnly): $st = $d['status']; $kpiCount = count($d['kpi']); ?>
        <div class="sl-head">
          <div><h1 class="sl-title">Customers</h1><p class="sl-lede"><?= sl_num($d['total']) ?> accounts · <?= (int) $d['newM'] ?> joined this month</p></div>
          <div class="row g8 wrap"><a class="sl-btn ghost" href="<?= h(sl_url(['export' => 'csv'])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export</a><?php if ($user->cdp_hasPermission('add_client')): ?><a class="sl-btn" href="<?= sl_route('AddCustomer') ?>"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add Customer</a><?php endif; ?></div>
        </div>
        <form class="row wrap g8" method="get" action="customers_list.php"><label class="sl-field"><span class="sl-lab">Customer group</span><select class="sl-in" name="group_id"><option value="0">All groups</option><?php foreach($d['customerGroups']??[] as $group):?><option value="<?= (int)$group->id ?>" <?= (int)($d['groupId']??0)===(int)$group->id?'selected':'' ?>><?= h($group->name) ?></option><?php endforeach;?></select></label><button class="sl-btn ghost">Filter group</button></form>
<?php // Statistics: one bar that opens and closes the tiles and charts, so the customer list comes first.
        // Closed by default; the choice is kept in a cookie so the page opens the same way next time (no flicker).
        $cxOpen = ($_COOKIE['sl_cx_stats'] ?? '') === 'open';
        $cxPeek = array_slice($d['kpi'], 0, 4); ?>
        <section class="cx-stats<?= $cxOpen ? ' is-open' : '' ?>" id="cx-stats" aria-labelledby="cx-stats-t">
          <div class="cx-sbar">
            <div class="cx-shead" data-cx-stoggle><span class="cx-sic" aria-hidden="true"><i class="ic ic-sm i-chart"></i></span><span class="cx-stt"><b id="cx-stats-t">Statistics</b><small><?= count($d['kpi']) ?> figures · growth · sign-ups · ship by · status</small></span></div>
            <div class="cx-speek" aria-label="Headline figures"><?php foreach ($cxPeek as $k): ?><button type="button" class="cx-pk" data-cx-peek="<?= h($k['key']) ?>" title="<?= h('Open statistics: ' . $k['label']) ?>"><small><?= h($k['label']) ?></small><b><?= h($k['value']) ?></b></button><?php endforeach; ?></div>
            <button type="button" class="cx-sbtn" data-cx-stoggle aria-controls="cx-sbody" aria-expanded="<?= $cxOpen ? 'true' : 'false' ?>"><span class="cx-s-closed">Show statistics</span><span class="cx-s-open">Hide statistics</span><i class="ic ic-sm i-down" aria-hidden="true"></i></button>
          </div>
          <div class="cx-sbody" id="cx-sbody"<?= $cxOpen ? '' : ' inert' ?>><div class="cx-sin">
        <div class="grid cx-kpis<?= $kpiCount % 5 === 0 ? ' cx-kpis-five' : ($kpiCount % 3 === 0 ? ' cx-kpis-three' : '') ?>" id="cx-kpis"><?php foreach ($d['kpi'] as $i => $k): ?><a class="cx-k<?= $i === $kpiCount - 1 && $kpiCount % 2 ? ' cx-k-odd' : '' ?><?= $kpiCount % 4 === 2 && $i >= $kpiCount - 2 ? ' cx-k-half' : '' ?>" href="<?= h($k['href']) ?>" <?= $cx($k['key']) ?>><small><?= h($k['label']) ?></small><b><?= h($k['value']) ?></b><small><?= h($k['sub']) ?></small><span class="cx-k-go" aria-hidden="true"><i class="ic ic-sm i-down"></i></span></a><?php endforeach; ?></div>
        <div class="cx-ins" id="cx-insight" role="region" aria-labelledby="cx-ins-title" data-endpoint="ajax/sl/customers_stats_ajax.php" hidden><div class="cx-ins-in"><div class="cx-ins-pad"><h2 id="cx-ins-title" class="cx-ins-t" tabindex="-1">Statistic</h2></div></div></div>
<div class="split cx-eq" id="cx-charts"><section class="a sl-card sl-viz-card sl-viz-card--blue col g10" id="cx-growth"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct row g8">Customer growth <span class="live"><span class="ld"></span>Live</span></h2><div class="mut sm">New sign-ups per month, and how many customers are active. Click a month for its detail.</div></div><span class="row g16 sm mut"><span class="row g6"><i class="cx-key cx-key-new"></i>New per month</span><span class="row g6"><i class="cx-key-line"></i>Active customers</span></span></div>
<div class="cx-ch" <?= sl_chartAttrs([['name' => 'New customers', 'values' => array_column($d['months'], 'v')], ['name' => 'Active customers', 'values' => $d['activeSeries']]], array_column($d['months'], 'l'), 'New and active customers, last 12 months') ?> role="group" aria-label="New and active customers, last 12 months"><?php foreach ($d['months'] as $m): ?><button type="button" class="cx-col <?= h($m['now']) ?>" title="<?= h($m['tip']) ?>" data-cx-ym="<?= h($m['ym']) ?>" <?= $cx('month', $m['full'] . ': ' . $m['v'] . ' new, ' . $m['a'] . ' active. Show the month in detail') ?>><span class="mono"><?= (int) $m['v'] ?></span><i style="<?= h($m['h']) ?>"></i><b><?= h($m['l']) ?></b></button><?php endforeach; ?>
<svg class="cx-line" viewBox="0 0 1200 160" preserveAspectRatio="none" aria-hidden="true"><polyline points="<?= h($d['line']) ?>" fill="none" stroke="#E08A3C" stroke-width="2.4" vector-effect="non-scaling-stroke"></polyline><circle class="cx-dot" cx="<?= h($d['dotX']) ?>" cy="<?= h($d['dotY']) ?>" r="5" fill="#E08A3C"></circle></svg></div>
<div class="row between wrap g8"><span class="sm"><b class="fw5"><?= h($d['activeNow']) ?></b> <span class="mut">active right now</span> · <b class="fw5"><?= (int) $d['today'] ?></b> <span class="mut">signed up today</span></span><span class="mut sm">Updated <span data-sl-clock><?= h($d['clock']) ?></span></span></div>
<div class="cx-feed"><?php foreach ($d['feed'] as $f): ?><div class="cx-fi"><span class="sl-av sm"><?= h($f['ini']) ?></span><span class="col"><span><b class="fw5"><?= h($f['name']) ?></b> <?= h($f['what']) ?></span><span class="mut" style="font-size:14px"><?= h($f['city']) ?> · <?= h($f['src']) ?></span></span><span class="mono mut" style="font-size:14px"><?= h($f['at']) ?></span></div><?php endforeach; ?><?php if (!$d['feed']): ?><div class="mut sm">No sign-ups yet.</div><?php endif; ?></div></section>
<?php $ship = ['air' => 'Air only', 'both' => 'Air and sea', 'sea' => 'Sea only']; ?>
<aside class="b sl-card col g10" id="cx-side"><div class="row between g8"><h2 class="sl-ct">Ship by</h2><span class="mut cx-hint">Click a group</span></div><?php if (!array_sum($d['shipByN'])): ?><div class="cx-st cx-st-empty" title="No parcels yet"></div><?php else: ?><div class="cx-st" role="group" aria-label="Customers by how they ship"><?php foreach ($ship as $key => $label): ?><button type="button" class="cx-seg cx-c-<?= $key ?>" style="flex:<?= max(1, $d['shipBy'][$key]) ?>" title="<?= h($label . ': ' . sl_num($d['shipByN'][$key]) . ' customers · ' . $d['shipBy'][$key] . '%') ?>" <?= $cx($key, $label . ': ' . sl_num($d['shipByN'][$key]) . ' customers, ' . $d['shipBy'][$key] . '%') ?>></button><?php endforeach; ?></div><?php endif; ?><div class="col sm cx-legend"><?php foreach ($ship as $key => $label): ?><button type="button" class="cx-leg" <?= $cx($key) ?>><span class="row g6"><i class="cx-key cx-c-<?= $key ?>"></i><?= h($label) ?></span><span class="row g8"><span class="mut"><?= sl_num($d['shipByN'][$key]) ?></span><b class="mono fw5"><?= (int) $d['shipBy'][$key] ?>%</b><i class="ic ic-sm i-right cx-chev" aria-hidden="true"></i></span></button><?php endforeach; ?></div>
<div class="cx-sep"></div><h2 class="sl-ct">Customer status</h2><div class="col g2"><?php foreach ([['active', 'Active (90 days)', 'var(--green)'], ['quiet', 'Gone quiet', 'var(--yellow)'], ['new', 'New this month', '#A9A59C'], ['blocked', 'Blocked', 'var(--red)']] as [$key, $label, $color]): ?><a class="cx-st2" href="<?= $listUrl(['filter' => $key]) ?>" <?= $cx($key) ?>><span class="cx-d" style="background:<?= $color ?>"></span><span class="grow"><?= h($label) ?></span><b class="mono fw5"><?= sl_num($st[$key]) ?></b><i class="ic ic-sm i-right cx-chev" aria-hidden="true"></i></a><?php endforeach; ?></div><?php $topCities = array_slice(array_values(array_filter($d['cities'], fn($c) => $c['label'] !== 'Unknown')), 0, 4); if ($topCities): ?><div class="cx-sep"></div><div class="row between g8"><h2 class="sl-ct">Where they live</h2><span class="mut cx-hint">Top cities</span></div><div class="cx-cities"><?php foreach ($topCities as $c): ?><a class="cx-city" href="<?= h(sl_url(['city' => $c['label'], 'filter' => null, 'page' => null, 'q' => null, 'ym' => null, 'partial' => null], 'customers_list.php') . '#cx-list') ?>" data-cx-list aria-label="<?= h($c['label'] . ': ' . sl_num($c['n']) . ' customers. Show them in the table') ?>"><span class="cx-city-l"><?= h($c['label']) ?></span><i class="cx-bk-t"><span style="width:<?= max(3, (int) $c['w']) ?>%"></span></i><b class="mono fw5"><?= sl_num($c['n']) ?></b></a><?php endforeach; ?></div><?php endif; ?>
<div class="cx-sep"></div><div class="sl-kv"><div><span>Average customer for</span><span><?= h($d['tenure']) ?></span></div><div><span>Ships every</span><span><?= h($d['shipEvery']) ?></span></div></div><a class="sl-btn ghost sm" href="<?= sl_route('ComposeMessage', ['segment' => 'quiet']) ?>" style="margin-top:auto">Win back quiet customers</a></aside></div>
          </div></div>
        </section>
<?php endif; ?>
<div class="sl-card flush" data-sl-scope id="cx-list" tabindex="-1" aria-label="<?= h('Customer list: ' . $d['filterLabel'] . ', ' . sl_num($d['count']) . ' ' . ($d['count'] === 1 ? 'customer' : 'customers')) ?>">
          <form method="get" action="customers_list.php" class="row wrap g12" style="padding: 14px 16px" id="cx-filter">
            <input type="hidden" name="filter" value="<?= h($d['filter']) ?>"><?php if ($d['ym']): ?><input type="hidden" name="ym" value="<?= h($d['ym']) ?>"><?php endif; ?>
            <div class="sl-search"><i class="ic ic-sm i-search" aria-hidden="true"></i><input name="q" value="<?= h($d['q']) ?>" aria-label="Search customers" placeholder="Search name, email, phone or ID"></div>
            <div class="sl-seg boxed"><?php foreach ($d['filters'] as $x): ?><a class="<?= $x['f'] === $d['filter'] ? 'on' : '' ?>" href="<?= h(sl_url(['filter' => $x['f'] === 'all' ? null : $x['f'], 'page' => null, 'ym' => null, 'partial' => null])) ?>"><?= h($x['label']) ?></a><?php endforeach; ?></div>
            <label class="sl-sel native" style="width: 150px"><select name="city" aria-label="City" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"><option value="">All cities</option><?php foreach ($d['cityOptions'] as $c): ?><option <?= $c === $d['city'] ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></label>
            <?php if (!in_array($d['filter'], $segFilters, true)): ?><span class="cx-chip"><span class="mut">Showing</span> <?= h($d['filterLabel']) ?> <a href="<?= h(sl_url(['filter' => null, 'page' => null, 'ym' => null, 'partial' => null])) ?>" aria-label="Clear the <?= h($d['filterLabel']) ?> filter"><i class="ic ic-sm i-x" aria-hidden="true"></i></a></span><?php endif; ?>
          </form>
          <div class="sl-tw"><table class="sl-table">
            <thead><tr><th style="width: 40px"><span class="sl-chk"></span></th><th data-sort>Customer</th><th>ID</th><th>Phone</th><th data-sort>City</th><th class="num" data-sort>Parcels</th><th class="num" data-sort>Balance</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($d['rows'] as $r): ?>
                <tr class="<?= $r['blocked'] ? 'cb-blocked' : '' ?>" data-sl-row><td><span class="sl-chk"></span></td><td><a href="<?= sl_route('CustomerProfile', ['id' => $r['id']]) ?>" class="sl-cell"><span class="sl-av sm"><?= h($r['ini']) ?></span><span><span class="fw5"><?= h($r['name']) ?></span><span class="sub"><?= h($r['mail']) ?></span></span></a></td><td class="mono sm"><?= h($r['locker']) ?></td><td><?= h($r['phone']) ?></td><td><?= h($r['city']) ?></td><td class="num" title="<?= h($r['nTip']) ?>"><?= (int) $r['n'] ?></td><td class="num"><?= h($r['bal']) ?></td><td><span class="col"><span class="sl-pill <?= h($r['cls']) ?>"><?= h($r['st']) ?></span><span class="mut" style="font-size:13.5px"><?= h($r['why']) ?></span></span></td><td><span class="row g4 cx-act"><?php if ($d['canApprove'] && !$r['approve'] && !$r['blocked']): ?><button class="sl-btn ghost sm" data-sl-action="ajax/sl/customer_status_ajax.php" data-p-op="approve" data-p-id="<?= (int) $r['id'] ?>" data-sl-reload title="Approve"><i class="ic ic-sm i-check" aria-hidden="true"></i><span class="cx-act-t">Approve</span></button><?php endif; ?><?php if ($d['canEdit']): ?><?php if ($r['blocked']): ?><button class="sl-btn ghost sm" data-sl-action="ajax/sl/customer_status_ajax.php" data-p-op="unblock" data-p-id="<?= (int) $r['id'] ?>" data-sl-reload title="Unblock"><i class="ic ic-sm i-check" aria-hidden="true"></i><span class="cx-act-t">Unblock</span></button><?php else: ?><button class="sl-btn ghost sm cb-b" data-sl-open="cb-dialog" data-cb-id="<?= (int) $r['id'] ?>" data-cb-name="<?= h($r['name']) ?>" title="Block"><i class="ic ic-sm i-ban" aria-hidden="true"></i><span class="cx-act-t">Block</span></button><?php endif; ?><?php endif; ?><span class="cx-mw"><button type="button" class="sl-ib sm cx-more" aria-haspopup="menu" aria-expanded="false" aria-label="More actions for <?= h($r['name']) ?>" data-cx-more><i class="ic i-more" aria-hidden="true"></i></button>
                  <div class="cx-menu" role="menu" aria-label="Actions for <?= h($r['name']) ?>" hidden>
                    <div class="cx-mh"><span class="sl-av sm"><?= h($r['ini']) ?></span><span class="col" style="min-width:0"><b class="fw5"><?= h($r['name']) ?></b><span class="mut" style="font-size:13px"><?= h($r['locker']) ?> · <?= h($r['mail']) ?></span></span></div>
                    <a role="menuitem" href="<?= sl_route('CustomerProfile', ['id' => $r['id']]) ?>"><i class="ic ic-sm i-user" aria-hidden="true"></i>Open profile</a>
                    <?php if (!empty($d['canViewAs'])): ?><a role="menuitem" href="view_as.php?id=<?= (int) $r['id'] ?>" data-sl-confirm="View the portal as <?= h($r['name']) ?>? This is recorded."><i class="ic ic-sm i-eye" aria-hidden="true"></i>View as customer</a><?php endif; ?>
                    <?php if (!empty($d['canShip'])): ?><a role="menuitem" href="<?= sl_route('NewShipment', ['sender' => $r['id']]) ?>"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New shipment</a><?php endif; ?>
                    <a role="menuitem" href="<?= sl_route('ComposeMessage', ['to' => $r['id']]) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Send a message</a>
                    <?php if ($r['locker'] !== '—' && !empty($d['canShipList'])): ?><a role="menuitem" href="<?= sl_route('AirShipments', ['q' => $r['locker']]) ?>"><i class="ic ic-sm i-plane" aria-hidden="true"></i>Their shipments</a><?php endif; ?>
                    <?php if ($r['locker'] !== '—' && !empty($d['canPkgList'])): ?><a role="menuitem" href="<?= sl_route('SeaPackages', ['q' => $r['locker']]) ?>"><i class="ic ic-sm i-box" aria-hidden="true"></i>Their packages</a><?php endif; ?>
                    <?php if ($d['canEdit']): ?><span class="cx-msep" role="separator"></span><a role="menuitem" href="customers_edit.php?user=<?= (int) $r['id'] ?>"><i class="ic ic-sm i-edit" aria-hidden="true"></i>Edit details</a><?php endif; ?>
                    <?php if ($d['canApprove'] && !$r['approve'] && !$r['blocked']): ?><button type="button" role="menuitem" data-sl-action="ajax/sl/customer_status_ajax.php" data-p-op="approve" data-p-id="<?= (int) $r['id'] ?>" data-sl-confirm="Approve <?= h($r['name']) ?>?" data-sl-reload><i class="ic ic-sm i-check" aria-hidden="true"></i>Approve account</button><?php endif; ?>
                    <?php if ($d['canEdit']): ?><?php if ($r['blocked']): ?><button type="button" role="menuitem" data-sl-action="ajax/sl/customer_status_ajax.php" data-p-op="unblock" data-p-id="<?= (int) $r['id'] ?>" data-sl-reload><i class="ic ic-sm i-check" aria-hidden="true"></i>Unblock</button><?php else: ?><button type="button" role="menuitem" class="cx-mdanger" data-sl-open="cb-dialog" data-cb-id="<?= (int) $r['id'] ?>" data-cb-name="<?= h($r['name']) ?>"><i class="ic ic-sm i-ban" aria-hidden="true"></i>Block customer</button><?php endif; ?><?php endif; ?>
                    <?php if (!empty($d['canDelete'])): ?><button type="button" role="menuitem" class="cx-mdanger" data-sl-action="ajax/sl/customer_profile_ajax.php" data-p-op="delete" data-p-id="<?= (int) $r['id'] ?>" data-sl-confirm="Delete <?= h($r['name']) ?> permanently? Only possible without shipments." data-sl-reload><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete customer</button><?php endif; ?>
                  </div></span></span></td></tr>
              <?php endforeach; ?>
              <?php if (!$d['rows']): ?><tr><td colspan="9"><div class="sl-empty"><span class="sl-tile"><i class="ic i-users" aria-hidden="true"></i></span>No customers match this search.</div></td></tr><?php endif; ?>
            </tbody>
          </table></div>
          <?= sl_pager($d['page'], $d['per'], $d['count'], 'customers') ?>
        </div>
<?php if (!$listOnly): ?>
<script>
/* Three-dot menu on each customer row: opens a drop-down of actions next to the button. */
(function () {
  var open = null;
  function shut() { if (!open) return; open.menu.hidden = true; open.btn.setAttribute('aria-expanded', 'false'); open.btn.classList.remove('on'); open = null; }
  function place(btn, menu) {
    var r = btn.getBoundingClientRect(), w = menu.offsetWidth, h = menu.offsetHeight;
    var left = Math.max(8, Math.min(innerWidth - w - 8, r.right - w));
    var top = r.bottom + 6; if (top + h > innerHeight - 8 && r.top - h - 6 > 8) top = r.top - h - 6;
    menu.style.left = left + 'px'; menu.style.top = Math.max(8, top) + 'px';
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-cx-more]');
    if (btn) {
      e.preventDefault();
      var menu = btn.parentElement.querySelector('.cx-menu');
      if (open && open.btn === btn) { shut(); return; }
      shut();
      menu.hidden = false; place(btn, menu);
      btn.setAttribute('aria-expanded', 'true'); btn.classList.add('on');
      open = { btn: btn, menu: menu, at: Date.now() };
      var first = menu.querySelector('[role=menuitem]'); if (first) first.focus({ preventScroll: true });
      return;
    }
    if (open && !open.menu.contains(e.target)) shut();
    else if (open && e.target.closest('.cx-menu [role=menuitem]')) setTimeout(shut, 0);
  });
  document.addEventListener('keydown', function (e) {
    if (!open) return;
    if (e.key === 'Escape') { var b = open.btn; shut(); b.focus(); return; }
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      var items = Array.prototype.slice.call(open.menu.querySelectorAll('[role=menuitem]')), i = items.indexOf(document.activeElement);
      e.preventDefault(); items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length].focus();
    }
  });
  // scrolling closes the menu, except the small scroll a tap itself causes (the table sliding to the button)
  window.addEventListener('scroll', function () { if (open && Date.now() - open.at > 400) shut(); else if (open) place(open.btn, open.menu); }, true);
  window.addEventListener('resize', shut);
})();
</script>
<?php endif; ?>
<?php if (!$listOnly && $d['canEdit']): ?>
<div class="sl-dialog" id="cb-dialog" hidden><form class="sl-modal cb-dlg" data-sl-form data-sl-reload action="ajax/sl/customer_status_ajax.php" method="post" role="dialog" aria-label="Block customer">
  <input type="hidden" name="op" value="block"><input type="hidden" name="id" id="cb-id" value="">
  <div class="row g10"><span class="sl-tile" style="background:var(--red-bg);color:var(--red-ink)"><i class="ic i-ban" aria-hidden="true"></i></span><div class="col grow"><b class="fw5">Block <span id="cb-name"></span>?</b><span class="mut sm">They can't log in, book pickups or receive offers. Parcels already in the system stay on hold until you unblock them.</span></div></div>
  <div class="row wrap g6" data-sl-filter-seg><?php foreach (['Fake payment receipt', 'Abusive to staff', 'Unpaid balance', 'Suspicious parcels', 'Other'] as $i => $reason): ?><button type="button" class="cb-r <?= $i === 0 ? 'on' : '' ?>" data-reason="<?= h($reason) ?>"><?= h($reason) ?></button><?php endforeach; ?></div>
  <input type="hidden" name="reason" id="cb-reason" value="Fake payment receipt">
  <div class="grid cols2" style="gap:10px"><label class="row g8 sm"><span class="sl-toggle on" role="switch" aria-checked="true" aria-label="Hold parcels"><input type="hidden" name="hold" value="1"></span>Hold their parcels at the warehouse</label><label class="row g8 sm"><span class="sl-toggle" role="switch" aria-checked="false" aria-label="Tell the customer"><input type="hidden" name="notify" value="0"></span>Tell them by e-mail why</label></div>
  <div class="row g8"><button type="submit" class="sl-btn cb-danger"><i class="ic ic-sm i-ban" aria-hidden="true"></i>Block customer</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div>
</form></div>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-cb-id]');
  if (b) { document.getElementById('cb-id').value = b.getAttribute('data-cb-id'); document.getElementById('cb-name').textContent = b.getAttribute('data-cb-name'); }
  var r = e.target.closest('#cb-dialog .cb-r');
  if (r) { document.getElementById('cb-reason').value = r.getAttribute('data-reason'); }
});
</script>
<?php endif; ?>
