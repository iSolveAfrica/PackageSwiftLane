<?php
/** Shell frame: header, rail, sidebar and the opening of <main>. Variables come from shell_start.php (or the legacy bridge). */
?>
<a class="sl-skip" href="#sl-main">Skip to main content</a>
<div class="<?= h($slTheme) ?>" id="sl-app" data-page="<?= h($slPage['id'] ?? '') ?>"<?= !empty($GLOBALS['slEmbed']) ? ' data-force-dark' : '' /* inside the Shield the Shield switch sets the theme */ ?>>
  <?php
  /* The menu stays open on every page. Only the tracking and warehouse pages start wide
     (menu folded); a page can still pass navCollapsed => true or false to choose. */
  $slWideIds = ['livetrack', 'shiptrack', 'airtrack', 'seatrack', 'dtrack', 'warehouse', 'intake', 'whpick', 'handout'];
  $slWide = in_array((string) ($slPage['id'] ?? ''), $slWideIds, true)
      || (($slPage['id'] ?? '') === 'sea' && ($_GET['panel'] ?? '') === 'tracking')
      ;
  $slNavCollapsed = (bool) ($slPage['navCollapsed'] ?? $slWide);
  ?>
  <input type="checkbox" id="navtg" class="nav-tg" aria-hidden="true" tabindex="-1"<?= $slNavCollapsed ? ' checked' : '' ?>>
  <?php if ($slNavCollapsed): ?><script>/* on phones the same box opens the drawer, so keep it shut there */ if (matchMedia('(max-width: 900px)').matches) document.getElementById('navtg').checked = false;</script><?php endif; ?>
  <header class="sl-top">
    <button class="sl-ib nav-open" type="button" data-sl-nav aria-controls="sl-navigation" aria-expanded="true" aria-label="Close the menu"><i class="ic i-sidebar" aria-hidden="true"></i></button>
    <a class="sl-switch" href="<?= h($slHome) ?>"><?= sl_brandLogo('color', 30, 'sl-top-logo on-light') ?><?= sl_brandLogo('white', 30, 'sl-top-logo on-dark') ?><span class="sl-top-hub"><?= h($slHub) ?></span><i class="ic ic-sm i-down" aria-hidden="true"></i></a>
    <?php if ($slRate > 0):
        $rateLink = null;
        if ($slIsClient && cdp_financeEnabled() && $user->cdp_hasPermission('view_my_bills')) {
            $rateLink = sl_route('MyBills');
        } elseif (!$slIsClient && $user->cdp_hasPermission('view_tools')) {
            $rateLink = sl_route('SettingsHub') . '#language';
        }
    ?>
    <?php if ($rateLink): ?><a class="fx-chip" href="<?= h($rateLink) ?>" title="<?= $slIsClient ? 'View my bills' : 'Exchange rate settings' ?>"><?php else: ?><span class="fx-chip" title="Exchange rate"><?php endif; ?>
    <i class="ic ic-sm i-dollar" aria-hidden="true"></i><span class="mono">USD 1 = GHS <?= h(number_format($slRate, 2)) ?></span><?php if ($slRateDelta): ?><span class="fx-d"><?= h($slRateDelta) ?></span><?php endif; ?><?php if ($rateLink): ?></a><?php else: ?></span><?php endif; ?>
    <?php endif; ?>
    <?php if ($slIsClient || sl_userIs('driver')): ?><a class="sl-phone-identity" href="<?= h($slIsClient ? sl_route('Main') : sl_route('DriverApp')) ?>"><?= h($core->site_name ?? 'Swift Lane') ?><small><?= $slIsClient ? 'Your shipping companion' : 'Rider workspace' ?></small></a><?php endif; ?>
    <span class="grow"></span>
    <?php if (!empty($slAiPopup)): ?><button type="button" class="sl-ai-top" data-sl-ai aria-label="Ask <?= h(cdp_kingName()) ?> about this page" title="Ask <?= h(cdp_kingName()) ?> about this page (Ctrl+J)"><i class="ic ic-sm i-ai" aria-hidden="true"></i><span>Ask <?= h(cdp_kingName()) ?></span><kbd>Ctrl J</kbd></button><?php endif; ?>
    <?php if (empty($slAiPopup) && $slCanAskAI): ?><a class="sl-ai-top" href="<?= h(sl_route('StaffAI')) ?>" title="Ask <?= h(cdp_kingName()) ?>"><i class="ic ic-sm i-ai" aria-hidden="true"></i><span>Ask <?= h(cdp_kingName()) ?></span></a><?php endif; ?>
    <a class="sl-ib sl-bell" aria-label="Notifications<?= $slUnread ? ', ' . $slUnread . ' unread' : '' ?>" href="<?= h(sl_route($slIsClient ? 'MyNotifications' : 'Notifications')) ?>"><i class="ic i-bell" aria-hidden="true"></i><?php if ($slUnread): ?><b class="sl-bell-n"><?= $slUnread > 99 ? '99+' : $slUnread ?></b><?php endif; ?></a>
    <button class="sl-ib" type="button" aria-label="Switch theme" data-sl-theme><i class="ic i-sun" aria-hidden="true"></i></button>
    <?php if ($slPrimary): ?><a class="sl-btn<?= $slNewAir ? ' ghost' : '' ?>" href="<?= h($slPrimary['href']) ?>"><?= h($slPrimary['label']) ?></a><?php endif; ?>
    <?php if ($slNewAir): ?><a class="sl-btn sl-newair" href="<?= h($slNewAir) ?>" aria-label="New Air Shipment"><i class="ic i-plane" aria-hidden="true"></i><span class="na-tip" aria-hidden="true">New Air Shipment</span></a><?php endif; ?>
    <details class="uptop"><summary aria-label="Your profile and settings, <?= h($slName) ?>"><?= $slPic(34) ?><span class="up-nm"><?= h($slFirst) ?></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><div class="pop" role="menu">
<a class="up-me" href="<?= h($slProfileUrl) ?>"><?= $slPic(48) ?><span class="col" style="min-width:0"><b><?= h($slName) ?></b><small><?= h($slSub) ?></small><small class="mono"><?= h($userData->email ?? '') ?></small></span></a>
<div class="up-st"><span class="row g6 sm"><span class="ld" style="width:8px;height:8px;border-radius:50%;background:var(--green);display:inline-block"></span>Available</span><a class="sm fw5" href="<?= h($slProfileUrl) ?>">Edit profile</a></div>
<?php if ($slIsClient): ?>
<div class="up-h">Short links</div><div class="up-g"><a class="up-l" role="menuitem" href="<?= h(sl_route('UserHome')) ?>"><i class="ic ic-sm i-grid" aria-hidden="true"></i>My account</a><a class="up-l" role="menuitem" href="<?= h(sl_route('PublicTracking')) ?>"><i class="ic ic-sm i-route" aria-hidden="true"></i>Track a parcel</a><?php if (cdp_financeEnabled()): ?><a class="up-l" role="menuitem" href="<?= h(sl_route('MyBills')) ?>"><i class="ic ic-sm i-receipt" aria-hidden="true"></i>My bills</a><?php endif; ?><a class="up-l" role="menuitem" href="pickup_add.php"><i class="ic ic-sm i-truck" aria-hidden="true"></i>Request pickup</a><a class="up-l" role="menuitem" href="<?= h(sl_route('UserHome')) ?>#addresses"><i class="ic ic-sm i-pin" aria-hidden="true"></i>My shipping addresses</a><a class="up-l" role="menuitem" href="<?= h(sl_route('Notifications')) ?>"><i class="ic ic-sm i-bell" aria-hidden="true"></i>Notifications</a></div>
<div class="up-h">Settings</div><a class="up-l" role="menuitem" href="<?= h($slProfileUrl) ?>"><i class="ic ic-sm i-ai" aria-hidden="true"></i>Profile and photo</a><?php if (!empty($slPasskeys)): ?><button type="button" class="up-l" role="menuitem" data-sl-open="pk-manage"><svg class="ic-fp" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 11v4.5a6.5 6.5 0 0 1-1.6 4.3"/><path d="M8.5 11.5a3.5 3.5 0 0 1 7 0V14a10 10 0 0 1-.8 4"/><path d="M5.5 15.5c.3-1.2.5-2.5.5-4a6 6 0 0 1 9.8-4.6"/><path d="M3.7 11a8.5 8.5 0 0 1 2-5.2M8 3.9A8.5 8.5 0 0 1 20.2 8"/></svg>Fingerprint sign-in</button><?php endif; ?><a class="up-l" role="menuitem" href="<?= h(sl_route('PasswordReset')) ?>"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Password and sign-in</a><a class="up-l" role="menuitem" href="<?= h(sl_route('CustomerNotifications')) ?>"><i class="ic ic-sm i-sliders" aria-hidden="true"></i>Notification settings</a>
<?php else: ?>
<div class="up-h">Short links</div><div class="up-g"><a class="up-l" role="menuitem" href="<?= h($slHome) ?>"><i class="ic ic-sm i-grid" aria-hidden="true"></i>Overview</a><?php if ($user->cdp_hasPermission(['dispatch_riders', 'assign_drivers', 'assign_driver_pickup'])): ?><a class="up-l" role="menuitem" href="<?= h(sl_route('RiderDispatch')) ?>"><i class="ic ic-sm i-truck" aria-hidden="true"></i>Dispatch board</a><?php endif; ?><?php if ($user->cdp_hasPermission(['send_prices', 'push_notifications'])): ?><a class="up-l" role="menuitem" href="<?= h(sl_route('SendPrices')) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Send prices</a><?php endif; ?><?php if ($user->cdp_hasPermission('view_general_reports')): ?><a class="up-l" role="menuitem" href="<?= h(sl_route('Reports')) ?>"><i class="ic ic-sm i-chart" aria-hidden="true"></i>Reports</a><?php endif; ?><?php if ($user->cdp_hasPermission(['view_documents', 'view_general_reports'])): ?><a class="up-l" role="menuitem" href="<?= h(sl_route('Documents')) ?>"><i class="ic ic-sm i-file" aria-hidden="true"></i>Documents</a><?php endif; ?><?php if ($user->cdp_hasPermission(['view_staff_activity', 'view_staff_productivity'])): ?><a class="up-l" role="menuitem" href="<?= h(sl_route('StaffActivity', ['id' => (int) $_SESSION['userid']])) ?>"><i class="ic ic-sm i-clock" aria-hidden="true"></i>My activity</a><?php endif; ?></div>
<div class="up-h">Settings</div><a class="up-l" role="menuitem" href="<?= h($slProfileUrl) ?>"><i class="ic ic-sm i-ai" aria-hidden="true"></i>Profile and photo</a><?php if (!empty($slPasskeys)): ?><button type="button" class="up-l" role="menuitem" data-sl-open="pk-manage"><svg class="ic-fp" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 11v4.5a6.5 6.5 0 0 1-1.6 4.3"/><path d="M8.5 11.5a3.5 3.5 0 0 1 7 0V14a10 10 0 0 1-.8 4"/><path d="M5.5 15.5c.3-1.2.5-2.5.5-4a6 6 0 0 1 9.8-4.6"/><path d="M3.7 11a8.5 8.5 0 0 1 2-5.2M8 3.9A8.5 8.5 0 0 1 20.2 8"/></svg>Fingerprint sign-in</button><?php endif; ?><?php if ($user->cdp_hasPermission('view_tools')): ?><a class="up-l" role="menuitem" href="<?= h(sl_route('SettingsHub')) ?>"><i class="ic ic-sm i-cog" aria-hidden="true"></i>Settings</a><?php endif; ?><?php if ($user->cdp_hasPermission('manage_api_settings')): ?><a class="up-l" role="menuitem" href="<?= h(sl_route('ApiConnections')) ?>"><i class="ic ic-sm i-link" aria-hidden="true"></i>API connections</a><?php endif; ?><?php if ($user->cdp_hasPermission('view_role_assignment')): ?><a class="up-l" role="menuitem" href="<?= h(sl_route('StaffPermissions')) ?>"><i class="ic ic-sm i-shield" aria-hidden="true"></i>Permissions</a><?php endif; ?>
<?php endif; ?>
<div class="up-row"><span class="sm mut">Theme</span><span class="sl-seg boxed" style="height:30px" data-sl-theme-seg><button type="button" class="on" data-sl-set-theme="light" style="height:26px;padding:0 10px;display:inline-flex;align-items:center">Light</button><button type="button" data-sl-set-theme="dark" style="height:26px;padding:0 10px;display:inline-flex;align-items:center">Dark</button></span></div>
<?php if ($slHasSupport): ?><a class="up-l" role="menuitem" href="<?= h($slHelpUrl) ?>"><i class="ic ic-sm i-help" aria-hidden="true"></i>Help and support</a><?php endif; ?>
<a class="up-l out" role="menuitem" href="logout.php"><i class="ic ic-sm i-logout" aria-hidden="true"></i>Sign out</a>
</div></details>
  </header>
  <div class="sl-body">
    <label class="nav-bd" for="navtg" aria-hidden="true"></label>
    <div class="sl-rail" aria-label="Quick actions">
      <?php if ($slIsClient): ?>
      <?php if ($user->cdp_hasPermission('courier_add_client')): ?><a class="<?= ($slPage['id'] ?? '') === 'new' ? 'is-on' : '' ?>" href="courier_add_client.php" aria-label="New shipment" title="New shipment"><i class="ic i-newdoc" aria-hidden="true"></i></a><?php endif; ?>
      <a href="<?= h(sl_route('Notifications')) ?>" aria-label="Messages" title="Messages"><i class="ic i-message" aria-hidden="true"></i></a>
      <a href="<?= h(sl_route('PublicTracking')) ?>" aria-label="Tracking" title="Tracking"><i class="ic i-route" aria-hidden="true"></i></a>
      <?php else: ?>
      <?php if ($user->cdp_hasPermission('add_shipment')): ?><a class="<?= ($slPage['id'] ?? '') === 'new' ? 'is-on' : '' ?>" href="<?= h(sl_route('NewShipment')) ?>" aria-label="New shipment" title="New shipment"><i class="ic i-newdoc" aria-hidden="true"></i></a><?php endif; ?>
      <?php if (sl_navAllowed('ai:use', [])): ?><a href="<?= h(sl_route('StaffAI')) ?>" aria-label="Ask <?= h(cdp_kingName()) ?>" title="Ask <?= h(cdp_kingName()) ?>"><i class="ic i-ai" aria-hidden="true"></i></a><?php endif; ?>
      <a href="<?= h(sl_route('PublicTracking')) ?>" aria-label="Tracking" title="Tracking"><i class="ic i-track" aria-hidden="true"></i></a>
      <?php if ($user->cdp_hasPermission('view_shipment_list')): ?><a href="<?= h(sl_route('LockerSearch')) ?>" aria-label="Search tracking number" title="Search tracking number"><i class="ic i-tsearch" aria-hidden="true"></i></a><?php endif; ?>
      <?php if ($user->cdp_hasPermission(['view_consolidate_list', 'view_consolidate_package_list'])): ?><a href="<?= h(sl_route('Consolidations')) ?>" aria-label="Consolidation" title="Consolidation"><i class="ic i-layers" aria-hidden="true"></i></a><?php endif; ?>
      <?php if ($user->cdp_hasPermission(['warehouse_view', 'view_warehouse_delivery'])): ?><a href="<?= h(sl_route('Warehouse')) ?>" aria-label="Warehouse" title="Warehouse"><i class="ic i-warehouse" aria-hidden="true"></i></a><?php endif; ?>
      <?php if (function_exists('sl_displayCurrency') && !sl_userIs('client')): $slGhs = sl_displayCurrency() === 'GHS'; ?><button type="button" class="sl-ccy-rail<?= $slGhs ? ' is-on on' : '' ?>" role="switch" aria-checked="<?= $slGhs ? 'true' : 'false' ?>" aria-label="Show amounts in <?= $slGhs ? 'USD' : 'GHS' ?>" title="Showing <?= $slGhs ? 'GHS' : 'USD' ?> · click to show <?= $slGhs ? 'USD' : 'GHS' ?>" data-sl-action="ajax/sl/display_currency_ajax.php" data-sl-reload><span class="ccy-pill" aria-hidden="true"><b class="<?= $slGhs ? '' : 'act' ?>">USD</b><b class="<?= $slGhs ? 'act' : '' ?>">GHS</b></span></button><?php endif; ?>
      <?php endif; ?>
      <div class="sl-shortcuts" data-shortcuts-user="<?= (int) $_SESSION['userid'] ?>" aria-label="My shortcuts"><span class="sl-shortcuts-caption">Pinned</span><div class="sl-shortcuts-list"></div><span class="sl-shortcuts-hint">Drop here</span></div>
      <a class="me-pic" href="<?= h($slProfileUrl) ?>" data-me-open aria-haspopup="dialog" aria-expanded="false" aria-label="Quick links, <?= h($slName) ?>" style="width:34px;height:34px;margin-top:auto;font-size:14px;<?= $slPicStyle ?>"><?= $slAvatar ? '' : h($slInitials) ?></a>
    </div>
    <aside class="sl-side" id="sl-navigation" aria-label="<?= $slIsClient ? 'Customer navigation' : 'Main navigation' ?>">
      <div class="nav-x"><span class="fw5">Menu</span><button class="sl-ib" type="button" data-sl-nav aria-controls="sl-navigation" aria-expanded="true" aria-label="Close the menu"><i class="ic i-x" aria-hidden="true"></i></button></div>
      <?php include __DIR__ . '/nav_groups.php'; ?>
      <div class="sl-mobile-shortcuts" aria-label="My shortcuts"><div class="sl-gl">My shortcuts</div><nav class="sl-shortcuts-list sl-nav"></nav></div>
      <div class="sl-gl">Other</div>
      <nav class="sl-nav">
        <?php if (!$slIsClient && $user->cdp_hasPermission('view_tools')): ?><a href="<?= h(sl_route('SettingsHub') . '#language') ?>"><i class="ic i-globe" aria-hidden="true"></i><span>Language</span></a><?php endif; ?>
        <?php if ($slHasSupport): ?><a href="<?= h($slHelpUrl) ?>"><i class="ic i-help" aria-hidden="true"></i><span>Get help</span></a><?php endif; ?>
        <a href="logout.php" class="danger"><i class="ic i-logout" aria-hidden="true"></i><span>Sign out</span></a>
      </nav>
      <?php if ($slIsClient): ?>
      <a class="me-sub" href="<?= h(sl_route('Main')) ?>"><i class="ic ic-sm i-phone" aria-hidden="true"></i>My shipping dashboard</a>
      <?php elseif (sl_navAllowed('cs:agent', [])): ?>
      <a class="me-sub" href="<?= h(sl_route('CsInbox')) ?>"><i class="ic ic-sm i-ticket" aria-hidden="true"></i>Customer service</a>
      <?php endif; ?>
      <div class="sl-side-foot">
        <a class="me-card" href="<?= h($slProfileUrl) ?>" data-me-open aria-haspopup="dialog" aria-expanded="false" aria-label="Signed in as <?= h($slName) ?><?= $slSub ? ', ' . h($slSub) : '' ?>. Open quick links">
          <?= $slPic(44) ?>
          <span class="grow col" style="min-width:0"><b><?= h($slName) ?></b><small><?= h($slSub) ?></small></span>
          <i class="ic ic-sm i-more mut" aria-hidden="true"></i>
        </a>
      </div>
    </aside>
    <script>/* keep the menu exactly where it was between pages (no jump back to the top) */
    (function(){var s=document.getElementById('sl-navigation');if(!s)return;var k='sl-side-y';
      try{var y=sessionStorage.getItem(k);if(y!==null)s.scrollTop=+y;else{var a=s.querySelector('[aria-current=page],.is-on');if(a&&a.offsetTop>s.clientHeight-80)s.scrollTop=a.offsetTop-s.clientHeight/3;}}catch(e){}
      function save(){try{sessionStorage.setItem(k,String(s.scrollTop));}catch(e){}}
      s.addEventListener('click',save,true);addEventListener('pagehide',save);
      /* the menu and the icon strip always reach the bottom of the screen, also while the header scrolls away */
      var b=s.parentNode,q=0;function fit(){q=0;b.style.setProperty('--side-top',Math.max(12,Math.round(b.getBoundingClientRect().top))+'px');}
      function ask(){if(!q)q=requestAnimationFrame(fit);}fit();addEventListener('scroll',ask,{passive:true});addEventListener('resize',ask);
      var hd=b.parentNode.querySelector('.sl-top');if(hd&&window.ResizeObserver)new ResizeObserver(ask).observe(hd);})();</script>
<?php
    // Quick links behind the profile card: the main menus this person may open, or, when there are only a few menus, their pages.
    $slQuick = [];
    foreach (['Finance & Accounting', 'Finance', 'Dev & Sec', 'Developer', 'Air Shipping', 'Sea Shipping', 'Warehouse', 'Delivery & Riders', 'Command Centers', 'People', 'Insights', 'Settings'] as $slQl) {
        foreach ($slNav as $g) {
            if ($g['label'] === $slQl && !empty($g['items'][0]['href'])) $slQuick[] = [$g['items'][0]['href'], 'i-' . ($groupIcons[$slQl] ?? 'grid'), $slQl, $groupKeys[$slQl] ?? 'ops'];
        }
    }
    if (count($slQuick) < 3) {
        $slQuick = [];
        foreach ($slNav as $g) foreach ($g['items'] as $it) $slQuick[] = [$it['href'], $it['icon'], $it['label'], $groupKeys[$g['label']] ?? 'ops'];
    }
?>
    <div class="sl-mepop" id="sl-mepop" popover role="dialog" aria-label="Quick links" hidden>
      <div class="mp-h">Quick links</div>
      <nav class="mp-g" aria-label="Quick links">
        <?php foreach (array_slice($slQuick, 0, 8) as [$slQh, $slQi, $slQt, $slQg]): ?><a class="mp-l" data-group="<?= h($slQg) ?>" href="<?= h($slQh) ?>"><span class="sl-group-icon"><i class="ic <?= h($slQi) ?>" aria-hidden="true"></i></span><span><?= h($slQt) ?></span></a><?php endforeach; ?>
      </nav>
      <div class="mp-f">
        <a href="<?= h($slProfileUrl) ?>"><i class="ic ic-sm i-user" aria-hidden="true"></i>My profile</a>
        <a class="out" href="logout.php"><i class="ic ic-sm i-logout" aria-hidden="true"></i>Log out</a>
      </div>
    </div>
    <script>/* the profile card and the small picture on the icon strip open the quick links; without popover support they stay links to the profile */
    (function(){var p=document.getElementById('sl-mepop');if(!p||!p.showPopover)return;p.hidden=false;var by=null,was=false;
      document.querySelectorAll('[data-me-open]').forEach(function(a){
        /* a press outside closes the pop-up before the click arrives: remember it was open, so a second click closes it */
        a.addEventListener('pointerdown',function(){was=p.matches(':popover-open')&&by===a;});
        a.addEventListener('click',function(e){if(e.metaKey||e.ctrlKey||e.shiftKey)return;e.preventDefault();if(was){was=false;if(p.matches(':popover-open'))p.hidePopover();return;}
          by=a;if(!p.matches(':popover-open'))p.showPopover();var r=a.getBoundingClientRect(),w=p.offsetWidth;
          p.style.left=Math.max(8,Math.min(r.left,innerWidth-w-8))+'px';p.style.bottom=Math.max(8,innerHeight-r.top+8)+'px';p.style.maxHeight=Math.max(160,r.top-16)+'px';
          if(e.detail===0){var f=p.querySelector('a');if(f)f.focus();}});});
      p.addEventListener('toggle',function(e){if(by)by.setAttribute('aria-expanded',e.newState==='open'?'true':'false');});
      addEventListener('resize',function(){if(p.matches(':popover-open'))p.hidePopover();});})();</script>

<?php
    // Restricted zones (Dev & Sec, Finance, Command Centers): hazard tape, amber frame and accents (assets/swiftlane/zone.css)
    $slZoneMap = ['Dev & Sec' => ['dev', 'Restricted zone · Dev & Sec', 'Changes here affect the whole platform'], 'Finance & Accounting' => ['finance', 'Restricted zone · Finance', 'Money, payments and the books'], 'Command Centers' => ['centers', 'Control zone · Command Centers', 'Live controls for the whole business']];
    $slZone = null;
    $slProtArea = (string) ($GLOBALS['slProtected'] ?? '');
    if ($slProtArea === 'developer') $slZone = $slZoneMap['Dev & Sec'];
    elseif ($slProtArea === 'finance') $slZone = $slZoneMap['Finance & Accounting'];
    else foreach (($slNav ?? []) as $g) if (!empty($g['open']) && isset($slZoneMap[$g['label']])) { $slZone = $slZoneMap[$g['label']]; break; }
    require_once CDP_ROOT . '/helpers/secops.php';
    $slIsSecops = in_array((string) ($slPage['board'] ?? ''), sl_secopsBoards(), true);
    if ($slIsSecops) $slZone = $slZoneMap['Dev & Sec'];
    if (!empty($GLOBALS['slEmbed'])) $slZone = null; // inside the Shield: the Shield is the frame
?>
    <main class="sl-main<?= !empty($slPage['mainClass']) ? ' ' . h($slPage['mainClass']) : '' ?><?= $slZone ? ' sl-zone zone-' . h($slZone[0]) : '' ?>" id="sl-main" tabindex="-1">
      <?php if ($slZone): ?><div class="sl-zone-tape" role="note"><span class="sl-zone-chip"><i class="ic ic-sm i-alert" aria-hidden="true"></i><b><?= h($slZone[1]) ?></b><small><?= h($slZone[2]) ?></small></span></div><?php endif; ?>
      <div class="sl-wrap<?= !empty($slPage['wide']) ? ' wide' : '' ?>">
<?php if (!empty($GLOBALS['slEmbed']) && ($slWmIcon = sl_shieldIconOf((string) ($slPage['board'] ?? ''))) !== ''): /* Shield watermark: the page's icon, large and faint */ ?><i class="ic sh-wm <?= h($slWmIcon) ?>" aria-hidden="true"></i><?php endif; ?>
<?php if (!empty($GLOBALS['slProtected']) && function_exists('sl_protectedChrome')) sl_protectedChrome(); /* Developer / Finance: protection strip, watermark, idle lock */ ?>
<?php if (empty($slPage['plain']) && $slIsSecops && empty($GLOBALS['slEmbed'])) include CDP_ROOT . '/views/sl/inc/secops_bar.php'; /* Dev & Sec module bar */ ?>
<?php if (!empty($_SESSION['imp_original_username'])): ?>
        <div class="sl-banner warn"><i class="ic ic-sm i-eye" aria-hidden="true"></i>You are viewing the app as <b><?= h($slName) ?></b>. <a href="view_as.php?stop=1" class="fw5">Exit view mode</a></div>
<?php endif; ?>
<?php if (!empty($_SESSION['sl_flash'])): $slFlash = $_SESSION['sl_flash']; unset($_SESSION['sl_flash']); ?>
        <div class="sl-banner <?= h($slFlash['type'] ?? 'ok') ?>" role="status"><?= h($slFlash['text'] ?? '') ?></div>
<?php endif; ?>
<?php if ($slIsClient && ($slPage['board'] ?? '') !== 'ClientDashboard') { require_once CDP_ROOT . '/views/sl/inc/promo.php'; sl_promoRibbon(); } /* a running promo, on every customer page */ ?>
