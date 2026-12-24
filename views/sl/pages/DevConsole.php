<?php
/**
 * Swift Lane Shield, the developer console (dev_console.php). Standalone page: its own top bar, sidebar and
 * views, styled by assets/swiftlane/devconsole/shield.css + live.css and drawn by console.js.
 *
 * Every view describes this platform only: its architecture, the server it runs on and what passes through it,
 * the payments it receives and the payment methods set up in Settings, its staff, alerts, logs, connected
 * services, AI and the ISO/IEC 27001:2022 policy register (not certified unless an administrator records a
 * certificate). Data: views/sl/data/dev_console.php + dev_shield_data.php, inlined as window.SL and refreshed by
 * ajax/sl/dev_console_ajax.php. Writes: ajax/sl/dev_shield_ajax.php (register, evidence, prices) and
 * ajax/sl/dev_infra_ajax.php (manual figures). An empty source shows as empty: nothing is invented.
 *
 * Variables: $sl_dcBrand, $sl_dcCompany, $sl_dcEnv, $sl_dcMe [name, ini, role, mail], $sl_dcTools
 * [label, href, icon], $sl_dcLive (payload), $sl_dcAjax, $sl_dcCsrf.
 */
$nav = [
    'Platform' => [
        ['overview', 'ph-gauge', 'Overview'],
        ['management', 'ph-squares-four', 'Manage'],
        ['server', 'ph-hard-drives', 'Server & Transactions'],
        ['services', 'ph-stack', 'Services & Connections'],
        ['metrics', 'ph-chart-line', 'Metrics & Traces'],
        ['changes', 'ph-git-branch', 'Change & Deploys'],
    ],
    'Money' => [
        ['payments', 'ph-coins', 'Payments Received'],
        ['gateways', 'ph-credit-card', 'Payment Gateways'],
    ],
    'Security Center' => [
        ['incidents', 'ph-siren', 'Threats & Incidents'],
        ['logs', 'ph-list-magnifying-glass', 'Logs Explorer'],
        ['identity', 'ph-identification-badge', 'Identity & Access'],
        ['iso', 'ph-certificate', 'ISO 27001 Policies'],
        ['issues', 'ph-wrench', 'Issues & Improvements'],
    ],
    'Operations' => [
        ['ai', 'ph-robot', 'Mr. GEE & automations'],
        ['comms', 'ph-broadcast', 'Communications'],
        ['partners', 'ph-handshake', 'Partners & Integrations'],
    ],
    'Administration' => [
        ['apikeys', 'ph-key', 'API Keys'],
        ['manual', 'ph-hand', 'Manual data'],
        ['billing', 'ph-coins', 'Billing & Pricing'],
        ['account', 'ph-user-circle', 'My Account Security'],
    ],
];
$views = [];
foreach ($nav as $items) {
    foreach ($items as [$id, $ic, $label]) {
        $views[$id] = $label;
    }
}
// Every Dev & Sec page, as a view of the Shield (helpers/secops.php sl_shieldPages): the page itself is
// loaded into the view, without the app's menu, the first time the view is opened.
$pages = [];
foreach (($sl_dcPages ?? []) as [$group, $rows]) {
    foreach ($rows as [$id, $label, $board, $href, $ic, $hint]) {
        $views[$id] = $label;
        $pages[$id] = ['href' => $href, 'hint' => $hint];
    }
}
?><!doctype html>
<html lang="en" data-rf-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="csrf-token" content="<?= h($sl_dcCsrf) ?>">
<title><?= h($sl_dcBrand) ?></title>
<link rel="icon" href="<?= h(cdp_asset('assets/swiftlane/brand/favicon-64.png')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/devconsole/shield.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/devconsole/live.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/devconsole/console.css')) ?>">
</head>
<body>

<header class="topbar">
  <div class="brand">
    <img src="<?= h(cdp_asset('assets/swiftlane/brand/swift-mark.png')) ?>" alt="<?= h($sl_dcBrand) ?>">
    <div class="sl-brand-t" title="<?= h($sl_dcCompany) ?> · Developer console"><b><?= h($sl_dcBrand) ?></b><small>Developer console</small></div>
    <button class="iconbtn collapse" id="navToggle" aria-label="Toggle navigation"><i class="ph ph-sidebar-simple"></i></button>
  </div>
  <div class="page-head">
    <h1 id="pageTitle">Overview</h1>
    <span class="mono faint utc" id="clock">--:--:--</span>
    <span class="pill-status" id="sysPill"><span class="dot pulse"></span><span>Checking…</span></span>
  </div>
  <div class="search" id="openPalette" role="button" tabindex="0"><i class="ph ph-magnifying-glass"></i><span>Jump to a view, control or log…</span><span class="kbd">⌘K</span></div>
  <button class="iconbtn" id="termBtn" title="Logs explorer"><i class="ph ph-terminal-window"></i></button>
  <button class="iconbtn" id="themeBtn" title="Toggle light / dark"><i class="ph ph-moon-stars"></i></button>
  <button class="iconbtn" id="bellBtn" title="Open alerts"><i class="ph ph-bell"></i><span class="badge-n" id="bellN" style="display:none">0</span></button>
  <div class="user" id="userBtn" tabindex="0">
    <div class="avatar" style="background:#2f6fb0"><?= h($sl_dcMe['ini']) ?></div>
    <div><b><?= h($sl_dcMe['name']) ?></b><small><?= h($sl_dcMe['role']) ?></small></div>
    <i class="ph ph-caret-down muted"></i>
  </div>
  <div class="dd" id="bellDD" style="right:110px"></div>
  <div class="dd" id="userDD" style="right:14px;width:290px"></div>
</header>

<aside class="side" id="side">
  <div class="side-body">
<?php foreach ($nav as $group => $items): ?>
    <div class="nav-label"><?= h($group) ?></div>
<?php foreach ($items as [$id, $ic, $label]): ?>
    <button class="nav-item" data-go="<?= h($id) ?>"><i class="ph <?= h($ic) ?>"></i><span class="nav-tx"><?= h($label) ?></span><span class="tag n" role="img" data-tag="<?= h($id) ?>" hidden></span></button>
<?php endforeach; ?>
<?php endforeach; ?>
<?php foreach (($sl_dcPages ?? []) as [$group, $rows]): ?>
    <div class="nav-label"><?= h($group) ?> · pages</div>
<?php foreach ($rows as [$id, $label, $board, $href, $ic, $hint]): ?>
    <button class="nav-item" data-go="<?= h($id) ?>" title="<?= h($hint) ?>"><i class="ph <?= h($ic) ?>"></i><?= h($label) ?></button>
<?php endforeach; ?>
<?php endforeach; ?>
<?php if ($sl_dcTools): ?>
    <div class="nav-label">More</div>
<?php foreach ($sl_dcTools as $t): ?>
    <a class="nav-item sl-tool" href="<?= h($t['href']) ?>"><i class="ph <?= h($t['icon']) ?>"></i><?= h($t['label']) ?><i class="ph ph-arrow-right sl-out"></i></a>
<?php endforeach; ?>
<?php endif; ?>
    <a class="nav-item sl-tool" href="index.php"><i class="ph ph-arrow-u-up-left"></i>Back to <?= h($sl_dcCompany) ?></a>
  </div>
  <div class="side-foot">
    <div class="envcard"><i class="ph ph-stack"></i><div><small>Environment</small><b><?= h($sl_dcEnv) ?></b></div></div>
    <div class="envcard sl-short-hide" data-go="server"><i class="ph ph-hard-drives"></i><div><small>Server</small><b id="sideHost">—</b></div><i class="ph ph-caret-right chev muted"></i></div>
    <div class="envcard sl-short-hide" data-go="services"><i class="ph ph-pulse"></i><div><small>Status</small><b id="sideStatus" style="font-size:12px">—</b></div><i class="ph ph-caret-right chev muted"></i></div>
    <div class="envcard" data-go="account" style="background:none"><div class="avatar sm" style="background:#2f6fb0"><?= h($sl_dcMe['ini']) ?></div><div style="min-width:0"><b><?= h($sl_dcMe['name']) ?></b><small><?= h($sl_dcMe['mail']) ?></small></div><i class="ph ph-caret-right chev muted"></i></div>
  </div>
</aside>

<main id="main">
<?php foreach ($views as $id => $label): ?>
<?php if (isset($pages[$id])): ?>
  <section class="view is-page" id="v-<?= h($id) ?>"><div class="vbody" data-body="<?= h($id) ?>" data-src="<?= h($pages[$id]['href']) ?>"></div></section>
<?php else: ?>
  <section class="view" id="v-<?= h($id) ?>"><div class="vbody" data-body="<?= h($id) ?>"></div></section>
<?php endif; ?>
<?php endforeach; ?>
</main>

<div class="scrim" id="scrim"></div>
<aside class="drawer" id="drawer" aria-hidden="true"></aside>
<div class="palette" id="palette"><input id="palIn" placeholder="Jump to a view, ISO control or page…"><div class="res" id="palRes"></div></div>
<div class="toasts" id="toasts"></div>
<div class="ct" id="ct"></div>

<script>window.SL=<?= json_encode($sl_dcLive, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;window.SL_AJAX=<?= json_encode($sl_dcAjax) ?>;window.SL_VIEWS=<?= json_encode($views) ?>;</script>
<script src="<?= h(cdp_asset('dataJs/sl/protected_lock.js')) ?>"></script>
<script src="<?= h(cdp_asset('assets/swiftlane/devconsole/console.js')) ?>"></script>
</body>
</html>
