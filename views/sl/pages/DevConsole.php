<?php
/**
 * Developer console, Shield design (dev_console.php). Standalone page: its own top bar, sidebar and
 * views, styled by assets/swiftlane/devconsole/shield.css and driven by shield.js. Live figures come
 * from views/sl/data/dev_console.php (inlined below as window.SL) and are refreshed by
 * ajax/sl/dev_console_ajax.php. Views without a Swift Lane data source keep the design's reference
 * content and say so with a "Reference data" pill.
 *
 * Variables: $sl_dcBrand, $sl_dcCompany, $sl_dcEnv, $sl_dcMe [name, ini, role, mail], $sl_dcTools
 * [label, href, icon], $sl_dcLive (payload), $sl_dcAjax. Asset URLs go through cdp_asset() so they
 * resolve from the site root inside the staff app (apps/staff/app.php/...) and carry a version stamp.
 */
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
</head>
<body>

<!-- ===================== TOP BAR ===================== -->
<header class="topbar">
  <div class="brand">
    <img src="<?= h(cdp_asset('assets/swiftlane/brand/swift-mark.png')) ?>" alt="<?= h($sl_dcBrand) ?>">
    <div class="sl-brand-t" title="<?= h($sl_dcCompany) ?> · Developer console"><b><?= h($sl_dcBrand) ?></b><small>Developer console</small></div>
    <button class="iconbtn collapse" id="navToggle" aria-label="Toggle navigation"><i class="ph ph-sidebar-simple"></i></button>
  </div>
  <div class="page-head">
    <h1 id="pageTitle">Overview</h1>
    <span class="mono faint utc" id="utc">--:--:-- UTC</span>
    <span class="pill-status" id="sysPill"><span class="dot pulse"></span><span>All systems operational</span></span>
  </div>
  <div class="search" id="openPalette" role="button" tabindex="0"><i class="ph ph-magnifying-glass"></i><span>Search events, merchants (masked), findings, rails…</span><span class="kbd">⌘K</span></div>
  <button class="iconbtn" id="termBtn" title="Live tail logs"><i class="ph ph-terminal-window"></i></button>
  <button class="iconbtn" id="themeBtn" title="Toggle light / dark"><i class="ph ph-moon-stars"></i></button>
  <button class="iconbtn" id="bellBtn" title="Notifications"><i class="ph ph-bell"></i><span class="badge-n" id="bellN">4</span></button>
  <button class="iconbtn" title="Settings" data-go="settings"><i class="ph ph-gear-six"></i></button>
  <div class="user" id="userBtn" tabindex="0">
    <div class="avatar" id="meAv" style="background:#2f6fb0"><?= h($sl_dcMe['ini']) ?></div>
    <div><b id="meName"><?= h($sl_dcMe['name']) ?></b><small id="meRole"><?= h($sl_dcMe['role']) ?></small></div>
    <i class="ph ph-caret-down muted"></i>
  </div>
  <div class="dd" id="bellDD" style="right:110px"></div>
  <div class="dd" id="userDD" style="right:14px;width:290px"></div>
</header>

<!-- ===================== SIDEBAR ===================== -->
<aside class="side" id="side">
  <div class="side-body">
    <div class="nav-label">Command Centers</div>
    <button class="nav-item" data-go="management"><i class="ph ph-squares-four"></i>Management Center</button>
    <button class="nav-item" data-go="ai"><i class="ph ph-robot"></i>AI Automation Center</button>
    <button class="nav-item" data-go="comms"><i class="ph ph-broadcast"></i>Communications Control</button>
    <button class="nav-item" data-go="wallets"><i class="ph ph-wallet"></i>Wallets</button>
    <button class="nav-item" data-go="gateways"><i class="ph ph-credit-card"></i>Payment Gateways<span class="tag n">In-house · Emergent</span></button>
    <button class="nav-item" data-go="pos"><i class="ph ph-storefront"></i>Market Warehouse · POS</button>
    <button class="nav-item" data-go="partners"><i class="ph ph-handshake"></i>Partners Center</button>

    <div class="nav-label">Security Center</div>
    <div class="nav-sub" style="margin-left:4px">
      <button class="nav-item" data-go="overview"><i class="ph ph-gauge"></i>Overview</button>
      <button class="nav-item" data-go="money"><i class="ph ph-currency-circle-dollar"></i>Money Movement<span class="tag">LIVE</span></button>
      <button class="nav-item" data-go="incidents"><i class="ph ph-siren"></i>Threats &amp; Incidents<span class="tag" id="incTag">3</span></button>
      <button class="nav-item" data-go="logs"><i class="ph ph-list-magnifying-glass"></i>Logs Explorer</button>
      <button class="nav-item" data-go="identity"><i class="ph ph-identification-badge"></i>Identity &amp; Access</button>
      <button class="nav-item" data-go="compliance"><i class="ph ph-seal-check"></i>Compliance</button>
      <button class="nav-item" data-go="iso"><i class="ph ph-certificate"></i>ISO 27001:2022<span class="tag n" style="color:var(--rf-ok)">Certified</span></button>
      <button class="nav-item" data-go="soc2"><i class="ph ph-shield-check"></i>SOC 2 Type II<span class="tag n">Day 70</span></button>
      <button class="nav-item" data-go="remediation"><i class="ph ph-wrench"></i>Remediation<span class="tag n">11 open</span></button>
    </div>
    <div class="nav-label">Platform Health</div>
    <button class="nav-item" data-go="services"><i class="ph ph-stack"></i>Services<span class="tag">1 down</span></button>
    <button class="nav-item" data-go="infra"><i class="ph ph-tree-structure"></i>Infrastructure</button>
    <button class="nav-item" data-go="metrics"><i class="ph ph-chart-line"></i>Metrics &amp; Traces</button>
    <button class="nav-item" data-go="changes"><i class="ph ph-git-branch"></i>Change &amp; Deploys</button>
    <div class="nav-label">Administration</div>
    <button class="nav-item" data-go="apikeys"><i class="ph ph-key"></i>API Keys</button>
    <button class="nav-item" data-go="manual"><i class="ph ph-hand"></i>Manual data<span class="tag n" id="manTag">Auto</span></button>
    <button class="nav-item" data-go="billing"><i class="ph ph-coins"></i>Billing &amp; Pricing</button>
    <button class="nav-item" data-go="settings"><i class="ph ph-gear-six"></i>Settings</button>
    <button class="nav-item" data-go="account"><i class="ph ph-user-circle"></i>My Account Security</button>
    <div class="nav-label">Swift Lane DevOps</div>
<?php foreach ($sl_dcTools as $t): ?>
    <a class="nav-item sl-tool" href="<?= h($t['href']) ?>"><i class="ph <?= h($t['icon']) ?>"></i><?= h($t['label']) ?><i class="ph ph-arrow-right sl-out"></i></a>
<?php endforeach; ?>
    <a class="nav-item sl-tool" href="index.php"><i class="ph ph-arrow-u-up-left"></i>Back to <?= h($sl_dcCompany) ?></a>
  </div>
  <div class="side-foot">
    <div class="envcard" id="envBtn"><i class="ph ph-stack"></i><div><small>Environment</small><b id="envName"><?= h($sl_dcEnv) ?></b></div><i class="ph ph-caret-right chev muted"></i></div>
    <div class="envcard sl-short-hide" data-go="infra"><i class="ph ph-globe-hemisphere-east"></i><div><small>Regions</small><b>3 active · Accra primary</b></div><i class="ph ph-caret-right chev muted"></i></div>
    <div class="envcard sl-short-hide" data-go="services"><i class="ph ph-pulse"></i><div><small>Status</small><b class="warn-t" style="font-size:12px">2 degraded · 1 down</b></div><i class="ph ph-caret-right chev muted"></i></div>
    <div class="envcard" id="sideUser" data-go="account" style="background:none"><div class="avatar sm" id="sideAv" style="background:#2f6fb0"><?= h($sl_dcMe['ini']) ?></div><div style="min-width:0"><b id="sideName"><?= h($sl_dcMe['name']) ?></b><small id="sideMail"><?= h($sl_dcMe['mail']) ?></small></div><i class="ph ph-caret-right chev muted"></i></div>
  </div>
</aside>

<main id="main">
  <div class="ro-banner card" style="margin-bottom:14px;align-items:center;gap:10px;border-left:3px solid var(--rf-info)"><i class="ph ph-eye info-t" style="font-size:20px"></i><div><b>External Auditor: read-only, scoped session granted by Henry Cobblah.</b> <span class="muted">Comments, unmasking and response actions are disabled. Access auto-expires 30 Nov 2026.</span></div></div>

  <!-- ============ OVERVIEW ============ -->
  <section class="view" id="v-overview">
    <div class="vhead">
      <div><h2>Security Command Center</h2><p><?= h($sl_dcCompany) ?> platform and its external gateways, one view. Live from this installation; read-only to production.</p></div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <span class="synthetic sl-live" id="slLivePill"><i class="ph ph-broadcast"></i>Live data</span>
        <div class="seg" data-range><button>24h</button><button class="on">7d</button><button>30d</button><button>90d</button></div>
        <button class="btn rw" id="boardPack"><i class="ph ph-file-pdf"></i>Board pack</button>
      </div>
    </div>
    <div class="grid g4" id="ovHealth" style="margin-bottom:16px"></div>
    <div class="grid g4" id="ovKpis"></div>

    <div class="grid g-main mt">
      <div class="stack">
        <div class="card">
          <div class="chead"><h3>Platform Architecture</h3><span class="sub">Trust boundaries &amp; live traffic</span>
            <div class="right"><div class="seg" id="archMode"><button class="on">Architecture</button><button>Threat overlay</button></div><button class="iconbtn" id="archRefresh" title="Refresh"><i class="ph ph-arrows-clockwise"></i></button></div></div>
          <div class="arch" id="arch"></div>
          <div class="legend" style="margin-top:12px"><span><i class="sw" style="background:var(--rf-accent)"></i>In-house traffic</span><span><i class="sw" style="background:var(--emergent)"></i>Via Emergent (external, mTLS + HMAC)</span><span><span class="dot" style="color:var(--rf-ok)"></span>Healthy</span><span><span class="dot" style="color:var(--rf-warn)"></span>Degraded</span><span><span class="dot" style="color:var(--rf-bad)"></span>Down / alert</span></div>
        </div>
        <div class="grid g2">
          <div class="card"><div class="chead"><h3>Response time</h3><span class="sub">ms</span><div class="right"><select class="sel" data-reseed="rtChart"><option>Last 24 hours</option><option>Last 7 days</option></select><select class="sel"><option>5m</option><option>1h</option></select></div></div><div id="rtChart" style="height:190px;position:relative"></div><div class="legend"><span><i class="sw" style="background:var(--rf-c-sky)"></i>Average response time (ms)</span></div></div>
          <div class="card"><div class="chead"><h3>Security events / min</h3><div class="right"><select class="sel" data-reseed="evChart"><option>Last 24 hours</option><option>Last 7 days</option></select></div></div><div id="evChart" style="height:190px;position:relative"></div>
            <div class="legend"><span><i class="sw" style="background:var(--inhouse)"></i>In-house core</span><span><i class="sw" style="background:var(--emergent)"></i>Emergent connector</span></div></div>
          </div><div class="grid g2"><div class="card"><div class="chead"><h3>Payment API error rate</h3><span class="sub">%</span><div class="right"><select class="sel" data-reseed="errChart"><option>Last 24 hours</option><option>Last 7 days</option></select></div></div><div id="errChart" style="height:190px;position:relative"></div>
            <div class="legend"><span><i class="sw" style="background:var(--rf-c-peri)"></i>All rails (5xx + timeouts)</span><span><i class="sw" style="background:var(--rf-bad);height:1px"></i>SLO 1.0%</span></div></div>
          <div class="card"><div class="chead"><h3>Recent deployments</h3><div class="right"><button class="link" data-go="changes">View all</button></div></div><div class="tscroll"><table class="tbl" id="ovDeps"></table></div></div>
        </div>
        <div class="grid g2">
          <div class="card"><div class="chead"><h3>Privileged money actions</h3><div class="right"><button class="link" data-go="money">View all <i class="ph ph-arrow-right"></i></button></div></div><div class="tscroll"><table class="tbl" id="ovMoney"></table></div></div>
          <div class="card"><div class="chead"><h3>Active alerts</h3><div class="right"><button class="link" data-go="incidents">View all alerts <i class="ph ph-arrow-right"></i></button></div></div><div id="ovAlerts"></div></div>
        </div>
      </div>
      <div class="stack">
        <div class="card"><div class="chead"><h3>Integration status</h3><div class="right"><button class="link" data-go="gateways">View all</button></div></div><div id="ovStatus"></div><div class="faint" style="font-size:11.5px;margin-top:8px;display:flex;align-items:center;gap:6px"><span class="dot" style="color:var(--rf-ok)"></span>Updated <span id="updAgo">2s</span> ago</div></div>
        <div class="card"><div class="chead"><h3>Live security log</h3><div class="right"><button class="link" data-go="logs">View all</button></div></div><div class="minilog" id="miniLog"></div>
          <div style="margin-top:10px;display:flex;align-items:center;gap:6px" class="faint mono"><span>&gt;_</span><input class="inp" id="miniFilter" placeholder="Type to filter logs…" style="height:28px;flex:1;font-family:var(--mono);font-size:11px"></div></div>
      </div>
    </div>

    <div class="grid g-5-7 mt">
      <div class="card"><div class="chead"><span class="cap">Security posture <i class="ph ph-info" title="Weighted: controls 40%, vulns 20%, identity 20%, detection 20%"></i></span><div class="right"><select class="sel"><option>Last month</option><option>Last quarter</option></select></div></div>
        <div><span class="score" id="postScore">78/100</span> <span class="muted" style="font-weight:700">Overall posture</span></div>
        <div class="sevbar" id="sevbar"></div>
        <div class="sevlist" id="sevlist"></div>
        <div style="margin-top:14px;font-size:12.5px" class="muted"><span class="ok-t" style="font-weight:800"><i class="ph ph-trend-down"></i> 3</span> fewer critical findings than last month</div>
      </div>
      <div class="card"><div class="chead"><span class="cap">Top detection rules firing <i class="ph ph-info"></i></span><div class="right"><select class="sel"><option>Last month</option></select></div></div>
        <div class="tscroll"><table class="tbl" id="topRules"></table></div></div>
    </div>

    <div class="grid g3 mt">
      <div class="card"><div class="chead"><span class="cap">Detection &amp; response</span><div class="right"><select class="sel"><option>Last month</option></select></div></div>
        <div style="display:flex;gap:20px;font-size:13px;font-weight:700"><span><span class="ok-t"><i class="ph ph-trend-up"></i> 64.2%</span> Auto-contained</span><span><span class="info-t"><i class="ph ph-trend-up"></i> 35.8%</span> Analyst</span></div>
        <div id="drChart" style="height:150px;position:relative;margin-top:8px"></div></div>
      <div class="card"><div class="chead"><span class="cap">Recent remediation</span><div class="right"><button class="link" data-go="remediation">Tracker</button></div></div><div class="feed" id="healFeed"></div></div>
      <div class="card" data-go="iso" style="cursor:pointer"><div class="chead"><span class="cap">ISO 27001 Annex A — audit result</span></div><div class="donut-wrap"><div id="covDonut"></div><div class="dl" id="covLegend" style="flex:1"></div></div></div>
    </div>

    <div class="card mt"><div class="dora" id="dora"></div></div>
    <div class="footnote"><span>Masking: PAN 6/4 · MSISDN last 3 · bank a/c last 4 · emails j***@ — unmasking is break-glass only.</span><span>ISO/IEC 27001:2022 · SOC 2 Type II · PCI DSS v4.0.1 · BoG CISD · Act 843 · Act 1038</span></div>
  </section>

  <!-- ============ MONEY MOVEMENT ============ -->
  <section class="view" id="v-money">
    <div class="vhead"><div><h2>Privileged Actions &amp; Money-Movement Monitor</h2><p>Every crown-jewel action in the Swift Lane console and the Emergent connector, masked. F1 · F2 · F6 · F7 · F8</p></div>
      <div style="display:flex;gap:8px;align-items:center"><span class="pill-status"><span class="dot pulse"></span>Streaming</span><button class="btn" id="pauseFeed"><i class="ph ph-pause"></i>Pause</button><button class="btn rw" data-export><i class="ph ph-download-simple"></i>Export (logged)</button></div></div>
    <div class="grid g4" id="mmKpis"></div>
    <div class="grid g-8-4 mt">
      <div class="card"><div class="chead"><h3>High-risk action feed</h3>
        <div class="right"><select class="sel" id="mmFilter"><option value="">All actions</option></select><select class="sel" id="mmSrc"><option value="">All sources</option><option>In-house</option><option>Emergent</option></select></div></div>
        <div class="tscroll"><table class="tbl" id="mmTable"></table></div></div>
      <div class="stack">
        <div class="card" style="border:1px solid color-mix(in srgb,var(--rf-bad) 40%,transparent)"><div class="chead"><i class="ph-fill ph-warning-octagon bad-t" style="font-size:20px"></i><h3>Settlement-redirection pattern</h3></div>
          <p style="margin:0 0 10px;font-size:13px" class="muted">Bank account changed → settlement triggered within 72h.</p>
          <div class="tl" id="redirTL"></div>
          <button class="btn danger rw" style="width:100%;justify-content:center" data-open-case><i class="ph ph-siren"></i>Open INC-2026-0417</button></div>
        <div class="card"><div class="chead"><h3>Maker-checker coverage</h3><span class="sub">target 100%</span></div><div style="display:flex;align-items:center;gap:16px"><div id="mcRing"></div><div class="dl" style="flex:1" id="mcList"></div></div></div>
      </div>
    </div>
    <div class="grid g2 mt">
      <div class="card"><div class="chead"><h3>Transfers &amp; wallet fundings by hour</h3><span class="sub">GMT · after-hours shaded</span></div><div id="hourBars" style="height:200px;position:relative"></div></div>
      <div class="card"><div class="chead"><h3>Fee / commission lever changes</h3><span class="sub">F7 · no approval workflow yet</span></div><table class="tbl" id="feeTbl"></table></div>
    </div>
  </section>

  <!-- ============ GATEWAYS ============ -->
  <section class="view" id="v-gateways">
    <div class="vhead"><div><h2>Payment Gateways — In-house &amp; Emergent</h2><p>Rails, partner banks and the Emergent Payments orchestration layer. Uptime, latency, auth failures, cert expiry.</p></div>
      <div class="seg" id="gwSeg"><button class="on" data-v="">All</button><button data-v="In-house">In-house</button><button data-v="Emergent">Emergent</button></div></div>
    <div class="grid g4" id="gwKpis"></div>
    <div class="card mt"><div class="chead"><h3>Integrations</h3><div class="right"><input class="inp" id="gwSearch" placeholder="Search integrations…" style="width:220px"></div></div>
      <div class="tscroll"><table class="tbl" id="gwTable"></table></div><div class="faint" style="font-size:11.5px;margin-top:8px" id="gwCount"></div></div>
    <div class="grid g-5-7 mt">
      <div class="card" style="background:linear-gradient(160deg,color-mix(in srgb,var(--emergent) 12%,var(--rf-surface)),var(--rf-surface) 60%)">
        <div class="chead"><div class="ic" style="width:34px;height:34px;border-radius:10px;display:grid;place-items:center;background:color-mix(in srgb,var(--emergent) 20%,transparent);color:var(--emergent);font-size:19px"><i class="ph ph-plugs-connected"></i></div><div><h3>Emergent Payments — vendor scorecard</h3><div class="sub">Critical third party · Tier 1</div></div><div class="right"><span class="chip warn">Score 74 / 100</span></div></div>
        <div class="statmini" id="emStats"></div>
        <dl class="kv mt" id="emKv"></dl>
      </div>
      <div class="card"><div class="chead"><h3>Connector latency p95</h3><span class="sub">ms · in-house vs Emergent</span></div><div id="latChart" style="height:220px;position:relative"></div>
        <div class="legend"><span><i class="sw" style="background:var(--inhouse)"></i>In-house rails</span><span><i class="sw" style="background:var(--emergent)"></i>Emergent rails</span></div></div>
    </div>
    <div class="card mt"><div class="chead"><h3>Data flows — Swift Lane ⇄ Emergent</h3><span class="sub">Classification, direction, controls</span></div><div class="tscroll"><table class="tbl" id="flowTbl"></table></div></div>
  </section>

  <!-- ============ INCIDENTS ============ -->
  <section class="view" id="v-incidents">
    <div class="vhead"><div><h2>Threats &amp; Incident Operations</h2><p>Alert queue, case management, playbooks, regulator clocks (BoG CISD · Data Protection Commission).</p></div>
      <div style="display:flex;gap:8px"><div class="seg" id="sevSeg"><button class="on" data-v="">All</button><button data-v="Critical">Critical</button><button data-v="High">High</button><button data-v="Medium">Medium</button></div></div></div>
    <div class="grid g-5-7">
      <div class="stack">
        <div class="card"><div class="chead"><h3>Alert queue</h3><span class="sub" id="aqCount"></span></div><div id="alertQueue"></div></div>
        <div class="card"><div class="chead"><h3>MITRE ATT&amp;CK coverage</h3><span class="sub">techniques seen · 30d</span></div><div class="hm" id="mitre"></div></div>
      </div>
      <div class="card" id="caseCard">
        <div class="chead" style="align-items:flex-start"><div><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><span class="chip bad">Critical</span><span class="chip acc">Insider fraud · PB-07</span><span class="mono faint">INC-2026-0417</span></div>
          <h3 style="font-size:17px;margin-top:8px">Settlement redirection — merchant ••7731 bank account changed, then Trigger Selected</h3>
          <div class="sub" style="margin-top:3px">Opened 08:09 GMT by rule CR-02 · Commander Henry Cobblah · Analyst Samson · Watchers 7</div></div></div>
        <div class="grid g3" style="gap:10px;margin-bottom:14px">
          <div class="card" style="background:var(--rf-surface-2);padding:12px"><div class="cap">BoG CISD notice</div><div class="clock bad-t" id="clkBog">--:--:--</div><small class="faint">24h window · started 08:30</small></div>
          <div class="card" style="background:var(--rf-surface-2);padding:12px"><div class="cap">DPC (Act 843)</div><div class="clock" style="color:var(--rf-faint);font-size:18px;padding:6px 0 4px">Not triggered</div><small class="faint">No PII exfil confirmed</small></div>
          <div class="card" style="background:var(--rf-surface-2);padding:12px"><div class="cap">Amount held</div><div class="clock">GHS 48,2••</div><small class="faint">Pulled from T+1 batch</small></div>
        </div>
        <div class="tabs" id="caseTabs"><button class="on" data-t="disc">Discussion <span class="chip grey" id="cmtN">6</span></button><button data-t="tl">Timeline</button><button data-t="pb">Playbook</button><button data-t="ev">Evidence</button></div>
        <div data-pane="disc"><div class="thread" id="thread"></div>
          <div class="typing" id="typing"></div>
          <div class="composer rw mt" id="composer"><textarea id="cmtText" placeholder="Add a comment… use @ to mention (internal notes are hidden from Third-Party Liaison)"></textarea>
            <div class="row"><button class="iconbtn" title="Attach evidence" id="attBtn"><i class="ph ph-paperclip"></i></button><button class="iconbtn" title="Mention" id="atBtn"><i class="ph ph-at"></i></button>
              <label style="display:flex;gap:6px;align-items:center;font-size:12px;font-weight:700" class="muted"><input type="checkbox" id="internalChk" checked> Internal note</label>
              <span id="attList"></span>
              <button class="btn primary" style="margin-left:auto" id="postCmt"><i class="ph ph-paper-plane-tilt"></i>Comment</button></div></div></div>
        <div data-pane="tl" hidden><div class="tl" id="caseTL"></div></div>
        <div data-pane="pb" hidden><div id="playbook"></div></div>
        <div data-pane="ev" hidden><table class="tbl" id="evidence"></table></div>
      </div>
    </div>
  </section>

  <!-- ============ LOGS ============ -->
  <section class="view" id="v-logs">
    <div class="vhead"><div><h2>Logs Explorer</h2><p>Unified stream: Swift Lane admin audit, Emergent webhooks, WAF, IAM, POS. Append-only, SHA-256 hash-chained.</p></div></div>
    <div class="card" style="padding:12px 14px;margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <select class="sel" id="lgSrc"><option value="">All sources</option></select>
      <select class="sel" id="lgLv"><option value="">All levels</option><option>INFO</option><option>WARN</option><option>ERROR</option><option>CRIT</option><option>AUDIT</option></select>
      <select class="sel"><option>Last 1 hour</option><option>Last 24 hours</option><option>Last 7 days</option></select>
      <button class="btn primary" id="liveTail"><span class="dot pulse"></span>Live tail</button>
      <input class="inp" id="lgSearch" placeholder="Search logs… e.g. hmac, settle, 429" style="flex:1;min-width:180px">
      <span class="faint mono" id="lgCount" style="font-size:11.5px"></span>
    </div>
    <div class="grid g-7-5">
      <div class="card"><div class="logs loglive" id="logList" style="max-height:620px;overflow:auto"></div></div>
      <div class="card"><div class="chead"><h3>Log details</h3></div><div id="logDetail"></div></div>
    </div>
  </section>

  <!-- ============ IDENTITY ============ -->
  <section class="view" id="v-identity">
    <div class="vhead"><div><h2>Identity &amp; Access</h2><p>Console users (internal + external tenants), MFA, dormant accounts, segregation of duties. F3 · F11 · F12</p></div><button class="btn rw" id="startReview"><i class="ph ph-user-check"></i>Launch Q4 access review</button></div>
    <div class="grid g4" id="idKpis"></div>
    <div class="grid g-7-5 mt">
      <div class="card"><div class="chead"><h3>Segregation-of-duties conflicts</h3><span class="sub">live · click a cell</span></div><div class="hm" id="sodHm"></div>
        <div class="legend"><span><span class="sq" style="background:color-mix(in srgb,var(--rf-bad) 70%,transparent)"></span>Conflict</span><span><span class="sq" style="background:color-mix(in srgb,var(--rf-warn) 55%,transparent)"></span>Excess privilege</span><span><span class="sq" style="background:var(--rf-line)"></span>None</span></div></div>
      <div class="card"><div class="chead"><h3>Users by role</h3></div><div id="roleBars"></div></div>
    </div>
    <div class="grid g2 mt">
      <div class="card"><div class="chead"><h3>Risky sign-ins</h3><span class="sub">impossible travel · no MFA · after-hours</span></div><table class="tbl" id="signins"></table></div>
      <div class="card"><div class="chead"><h3>Tenant-isolation tests (BOLA)</h3><span class="sub">Merchant / Sub-Merchant / Partner Bank</span></div><table class="tbl" id="bola"></table></div>
    </div>
  </section>

  <!-- ============ COMPLIANCE ============ -->
  <section class="view" id="v-compliance">
    <div class="vhead"><div><h2>Compliance Readiness</h2><p>Evidence over opinion — nothing shows "Compliant" without dated evidence and a named owner.</p></div><div class="seg"><button class="on">Type II</button><button>Type I</button></div></div>
    <div class="card"><div class="rings" id="rings"></div></div>
    <div class="grid g-7-5 mt">
      <div class="card"><div class="chead"><h3>Unified control mapping</h3><span class="sub">test once, satisfy many</span></div><div class="hm" id="mapHm"></div></div>
      <div class="card"><div class="chead"><h3>ISO 27001 Annex A themes</h3><span class="sub">conforming at May audit</span><div class="right"><button class="link" data-go="iso">Full review</button></div></div><div id="annex"></div>
        <div class="chead mt"><h3>Auditor PBC queue</h3></div><table class="tbl" id="pbc"></table></div>
    </div>
  </section>

  <!-- ============ REMEDIATION ============ -->
  <section class="view" id="v-remediation">
    <div class="vhead"><div><h2>Remediation Tracker — Swift Lane walkthrough findings</h2><p>iSolve Africa walkthrough, F1–F14. Owner, target date, evidence of fix, retest result.</p></div><button class="btn rw"><i class="ph ph-plus"></i>New finding</button></div>
    <div class="card"><div class="chead"><h3>Remediation pipeline</h3></div><div class="pipe" id="remPipe" style="--p:58%"></div></div>
    <div class="grid g-8-4 mt">
      <div class="card"><div class="chead"><h3>Findings</h3><div class="right"><div class="seg" id="remSeg"><button class="on" data-v="">All</button><button data-v="Critical">Critical</button><button data-v="High">High</button><button data-v="Medium">Medium</button><button data-v="Low">Low</button></div></div></div><div class="tscroll"><table class="tbl" id="remTbl"></table></div></div>
      <div class="stack"><div class="card"><div class="chead"><h3>Burn-down</h3><span class="sub">open findings</span></div><div id="burn" style="height:200px;position:relative"></div></div>
        <div class="card"><div class="chead"><h3>By owner</h3></div><div id="byOwner"></div></div></div>
    </div>
  </section>

  <!-- ============ CHANGES ============ -->
  <section class="view" id="v-changes">
    <div class="vhead"><div><h2>Change &amp; Deployments</h2><p>Secure pipeline gates and config drift detected in Swift Lane without an approved change ticket.</p></div>
      <div class="seg"><button class="on">All</button><button>Production</button><button>Staging</button></div></div>
    <div class="grid g4" id="chKpis"></div>
    <div class="card mt"><div class="chead"><h3>Deployment pipeline</h3><span class="sub">merchant-portal v3.14.2</span></div><div class="pipe" id="depPipe" style="--p:72%"></div></div>
    <div class="grid g-7-5 mt">
      <div class="card"><div class="chead"><h3>Recent deployments</h3></div><div class="tscroll"><table class="tbl" id="depTbl"></table></div></div>
      <div class="card"><div class="chead"><h3>Unticketed config changes</h3><span class="chip bad">4</span></div><div id="drift"></div></div>
    </div>
  </section>

  <!-- ============ POS / INFRA ============ -->
  <section class="view" id="v-pos">
    <div class="vhead"><div><h2>POS Terminals &amp; Infrastructure</h2><p>Market Warehouse POS fleet, APK integrity, regions and resource health. F13</p></div>
      <div class="tabs" id="posTabs" style="margin:0;border:0"><button class="on">Overview</button><button>Terminals</button><button>Nodes</button></div></div>
    <div class="grid g-8-4">
      <div class="card"><div class="chead"><h3>Infrastructure map</h3><span class="sub">regions, edges, terminal clusters</span></div><div class="map" id="map"></div></div>
      <div class="stack">
        <div class="card"><div class="chead"><h3>Resource distribution</h3></div><div class="donut-wrap"><div id="resDonut"></div><div class="dl" id="resLegend" style="flex:1"></div></div></div>
        <div class="grid g3" style="gap:10px" id="resTiles"></div>
      </div>
    </div>
    <div class="grid g4 mt" id="posKpis"></div>
    <div class="card mt"><div class="chead"><h3>Terminal fleet</h3><div class="right"><select class="sel" id="posFilter"><option value="">All terminals</option><option value="bad">Non-compliant</option><option value="stale">No check-in &gt; 7d</option></select></div></div><div class="tscroll"><table class="tbl" id="posTbl"></table></div></div>
  </section>

  <!-- ============ ACCOUNT ============ -->
  <section class="view" id="v-account">
    <div class="vhead"><div><h2>My Account Security</h2><p>Your sign-in methods, sessions and break-glass history.</p></div></div>
    <div class="grid g3">
      <div class="card"><div class="chead"><h3>Sign-in methods</h3></div><div id="mfa"></div></div>
      <div class="card"><div class="chead"><h3>Session policy</h3></div><dl class="kv"><dt>Idle timeout</dt><dd>15 min</dd><dt>Absolute session</dt><dd>8 h</dd><dt>Concurrent sessions</dt><dd>max 2</dd><dt>SSO</dt><dd>OIDC · Entra ID</dd><dt>Session expires in</dt><dd id="sessLeft" class="mono">--</dd></dl></div>
      <div class="card"><div class="chead"><h3>Break-glass history</h3></div><div id="bgHist" class="muted" style="font-size:12.8px">No unmasking in the last 30 days.</div></div>
    </div>
    <div class="card mt"><div class="chead"><h3>Active sessions</h3></div><table class="tbl" id="sessTbl"></table></div>
  </section>

  <!-- ============ MANAGEMENT CENTER ============ -->
  <section class="view" id="v-management">
    <div class="vhead"><div><h2>Management Center — Platform Command</h2><p>Commander: <b>Henry Cobblah</b> (CTO &amp; ISMS Lead). Security, operations and delivery for Swift Lane in one view.</p></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap"><div class="seg"><button class="on">Today</button><button>Week</button><button>Quarter</button></div><button class="btn primary rw" id="cmdBrief"><i class="ph ph-file-text"></i>Generate command brief</button></div></div>
    <div class="grid g4" id="mgKpis"></div>
    <div class="card mt"><div class="chead"><h3>Leadership &amp; command team</h3><span class="sub">who owns what right now</span></div><div class="team" id="team"></div></div>
    <div class="grid g-7-5 mt">
      <div class="card"><div class="chead"><h3>Approvals inbox</h3><span class="sub">maker-checker · Commander is checker</span><div class="right"><span class="chip warn" id="apprN"></span></div></div><div class="tscroll"><table class="tbl" id="apprTbl"></table></div></div>
      <div class="card"><div class="chead"><h3>Governance calendar</h3><span class="sub">ISMS · SOC 2 · regulators</span></div><div id="govCal"></div></div>
    </div>
    <div class="grid g-7-5 mt">
      <div class="card"><div class="chead"><h3>Security programme portfolio</h3><span class="sub">PMO · Samson</span></div><div class="tscroll"><table class="tbl" id="projTbl"></table></div></div>
      <div class="card"><div class="chead"><h3>Risk register — top risks</h3><span class="sub">likelihood × impact</span></div><div class="rrwrap"><div class="rr" id="rr"></div><div id="rrList" class="dl" style="font-size:12px"></div></div></div>
    </div>
    <div class="card mt"><div class="chead"><h3>Decisions &amp; action items</h3><span class="sub">from ISMS committee · 04 Nov 2026</span></div><div class="tscroll"><table class="tbl" id="actTbl"></table></div></div>
  </section>

  <!-- ============ AI AUTOMATION ============ -->
  <section class="view" id="v-ai">
    <div class="vhead"><div><h2>AI Automation Center</h2><p>Detection models, response automations and human-in-the-loop approvals. Nothing moves money; every automation that changes state needs a checker.</p></div><button class="btn rw" id="newAuto"><i class="ph ph-plus"></i>New automation</button></div>
    <div class="grid g4" id="aiKpis"></div>
    <div class="grid g-7-5 mt">
      <div class="card"><div class="chead"><h3>Automations</h3><span class="sub">toggle to enable · changes are logged</span></div><div class="tscroll"><table class="tbl" id="autoTbl"></table></div></div>
      <div class="card chatcard"><div class="chead"><div class="ic" style="width:32px;height:32px;border-radius:10px;display:grid;place-items:center;background:color-mix(in srgb,var(--rf-accent) 20%,transparent);color:var(--rf-a300);font-size:18px"><i class="ph ph-sparkle"></i></div><div><h3>Ask Shield AI</h3><div class="sub">Answers come from this dashboard's data</div></div></div>
        <div class="chat" id="chat"></div>
        <div class="chips" id="aiChips"></div>
        <div class="composer" style="display:flex;gap:8px;align-items:center;padding:6px 8px"><input class="inp" id="aiIn" placeholder="Ask about incidents, Emergent, ISO, SOC 2, wallets…" style="flex:1;border:0;background:none"><button class="btn primary sm" id="aiSend"><i class="ph ph-paper-plane-tilt"></i></button></div></div>
    </div>
    <div class="grid g2 mt">
      <div class="card"><div class="chead"><h3>Detection models</h3><span class="sub">precision · recall · drift</span></div><div class="tscroll"><table class="tbl" id="modelTbl"></table></div></div>
      <div class="card"><div class="chead"><h3>AI decisions awaiting human review</h3></div><div id="aiReview"></div></div>
    </div>
    <div class="card mt"><div class="chead"><h3>Automation runs</h3><span class="sub">30 days · auto vs analyst</span></div><div id="autoChart" style="height:200px;position:relative"></div><div class="legend"><span><i class="sw" style="background:var(--rf-accent)"></i>Automated</span><span><i class="sw" style="background:var(--rf-c-teal)"></i>Analyst-handled</span></div></div>
  </section>

  <!-- ============ COMMUNICATIONS ============ -->
  <section class="view" id="v-comms">
    <div class="vhead"><div><h2>Communications Control</h2><p>SMS, email, WhatsApp, USSD and push: delivery health, sender security, regulator and stakeholder notices. F9</p></div></div>
    <div class="grid g4" id="cmKpis"></div>
    <div class="grid g-7-5 mt">
      <div class="card"><div class="chead"><h3>Channel health</h3></div><div class="tscroll"><table class="tbl" id="chanTbl"></table></div></div>
      <div class="card"><div class="chead"><h3>Delivery rate</h3><span class="sub">24h · all channels</span></div><div id="dlvChart" style="height:210px;position:relative"></div></div>
    </div>
    <div class="grid g-7-5 mt">
      <div class="card"><div class="chead"><h3>Incident, regulator &amp; stakeholder notices</h3></div><div class="tscroll"><table class="tbl" id="noticeTbl"></table></div></div>
      <div class="card"><div class="chead"><h3>Broadcast</h3><span class="sub">needs Commander approval</span></div>
        <label class="fl">Audience</label><select class="sel" id="bcAud" style="width:100%;height:34px"><option>Leadership team</option><option>All staff</option><option>Affected merchants (masked list)</option><option>Partner banks</option><option>Emergent Payments liaison</option></select>
        <label class="fl">Channels</label><div style="display:flex;gap:14px;font-size:12.5px;font-weight:700"><label><input type="checkbox" checked> Email</label><label><input type="checkbox" checked> SMS</label><label><input type="checkbox"> WhatsApp</label></div>
        <label class="fl">Message</label><textarea class="inp" id="bcMsg">Security notice: settlement for one merchant is on hold while we verify a bank account change (INC-2026-0417). No other merchants are affected. — Henry Cobblah, CTO</textarea>
        <button class="btn primary rw mt" id="bcSend" style="width:100%;justify-content:center"><i class="ph ph-paper-plane-tilt"></i>Submit for approval</button></div>
    </div>
    <div class="grid g2 mt">
      <div class="card"><div class="chead"><h3>"Additional SMS recipients" watchlist</h3><span class="chip warn">F9</span></div><div class="tscroll"><table class="tbl" id="smsWatch"></table></div></div>
      <div class="card"><div class="chead"><h3>Phishing simulation — October</h3><span class="sub">click rate by team</span></div><div id="phish"></div></div>
    </div>
  </section>

  <!-- ============ WALLETS ============ -->
  <section class="view" id="v-wallets">
    <div class="vhead"><div><h2>Wallets &amp; Float</h2><p>OVA float per telco, wallet funding, reversals and reconciliation. View-only; funding happens in the Swift Lane console with maker-checker.</p></div><span class="synthetic"><i class="ph ph-flask"></i>Synthetic balances</span></div>
    <div class="grid g4" id="wlKpis"></div>
    <div class="grid g-8-4 mt">
      <div class="card"><div class="chead"><h3>Float by OVA</h3><span class="sub">GHS millions · 30 days</span></div><div id="floatChart" style="height:230px;position:relative"></div><div class="legend"><span><i class="sw" style="background:var(--rf-warn)"></i>MTN</span><span><i class="sw" style="background:var(--rf-bad)"></i>Telecel</span><span><i class="sw" style="background:var(--emergent)"></i>AirtelTigo (via Emergent)</span></div></div>
      <div class="card"><div class="chead"><h3>Float thresholds</h3></div><div id="floatTh"></div></div>
    </div>
    <div class="grid g-7-5 mt">
      <div class="card"><div class="chead"><h3>Wallet ledger activity</h3><div class="right"><select class="sel" id="wlFilter"><option value="">All</option><option>Funding</option><option>Reversal</option><option>Payout</option></select></div></div><div class="tscroll"><table class="tbl" id="ledger"></table></div></div>
      <div class="card"><div class="chead"><h3>Reconciliation breaks</h3><span class="sub">ledger vs telco statement</span></div><div class="tscroll"><table class="tbl" id="recon"></table></div></div>
    </div>
  </section>

  <!-- ============ PARTNERS ============ -->
  <section class="view" id="v-partners">
    <div class="vhead"><div><h2>Partners Center</h2><p>Banks, telcos, card schemes, switches and processors, including Emergent Payments. Assurance, contracts, SLA and risk.</p></div><button class="btn rw" id="ddq"><i class="ph ph-clipboard-text"></i>Send due-diligence questionnaire</button></div>
    <div class="grid g4" id="ptKpis"></div>
    <div class="card mt"><div class="chead"><h3>Partner register</h3><div class="right"><select class="sel" id="ptType"><option value="">All types</option><option>Bank</option><option>Telco</option><option>Scheme</option><option>Processor</option><option>Switch</option><option>Infrastructure</option></select></div></div><div class="tscroll"><table class="tbl" id="ptTbl"></table></div></div>
    <div class="grid g-5-7 mt">
      <div class="card"><div class="chead"><h3>Concentration risk</h3><span class="sub">share of TPV routed</span></div><div class="donut-wrap"><div id="concDonut"></div><div class="dl" id="concLegend" style="flex:1"></div></div></div>
      <div class="card"><div class="chead"><h3>Vendor reviews due</h3></div><div class="tscroll"><table class="tbl" id="ptReview"></table></div></div>
    </div>
  </section>

  <!-- ============ ISO 27001 ============ -->
  <section class="view" id="v-iso">
    <div class="vhead"><div><h2>ISO/IEC 27001:2022 — Certification Audit Review</h2><p>Stage 2 certification audit, 12–16 May 2026. <b class="ok-t">Passed: certification granted.</b> Full findings, Statement of Applicability and CAPA.</p></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn" id="isoReport"><i class="ph ph-file-pdf"></i>Audit report</button><button class="btn" id="isoSoa"><i class="ph ph-table"></i>Export SoA</button></div></div>
    <div class="grid g-5-7">
      <div class="card cert"><div class="certseal"><i class="ph-fill ph-seal-check"></i></div>
        <div class="cap">Certificate of registration</div><h3 style="font-size:20px;margin:6px 0 2px">ISO/IEC 27001:2022</h3><div class="muted" style="font-size:12.5px"><?= h($sl_dcCompany) ?> · Swift Lane platform</div>
        <dl class="kv mt" id="certKv"></dl></div>
      <div class="card"><div class="chead"><h3>Audit outcome</h3><span class="chip ok">Recommended &amp; certified</span></div>
        <div class="statmini" id="isoStats"></div>
        <div class="cap mt" style="margin-bottom:8px">Scope</div><p style="margin:0;font-size:13px" class="muted">The information security management system supporting the design, development, operation and support of the Swift Lane payments platform (admin console, merchant portal, APIs, settlement and wallet services, POS terminal management), operated from Accra HQ, Kumasi DR site and cloud hosting, per Statement of Applicability v3.2 dated 28 Apr 2026.</p>
        <div class="cap mt" style="margin-bottom:6px">Lead auditor's conclusion</div><p style="margin:0;font-size:13px">"The ISMS is effectively implemented and maintained. Leadership commitment is strong, with a CEO-chaired ISMS committee. Three minor nonconformities were raised; none affects the integrity of the ISMS. Certification is recommended." <span class="faint">— Lead auditor (certification body), Lead Auditor</span></p></div>
    </div>
    <div class="card mt"><div class="chead"><h3>Certification cycle</h3></div><div class="pipe" id="isoPipe" style="--p:43%"></div></div>
    <div class="grid g-7-5 mt">
      <div class="card"><div class="chead"><h3>Clauses 4–10 — audit results</h3></div><div class="tscroll"><table class="tbl" id="clauseTbl"></table></div></div>
      <div class="card"><div class="chead"><h3>Annex A by theme</h3><span class="sub">93 controls · SoA v3.2</span></div><div id="isoThemes"></div><div class="cap mt" style="margin-bottom:8px">Auditor-noted strengths</div><div id="isoStrengths"></div></div>
    </div>
    <div class="card mt"><div class="chead"><h3>Nonconformities &amp; CAPA</h3><span class="chip ok">3 / 3 closed · verified by CB 12 Aug 2026</span></div><div class="tscroll"><table class="tbl" id="ncTbl"></table></div></div>
    <div class="grid g2 mt">
      <div class="card"><div class="chead"><h3>Opportunities for improvement</h3><span class="sub">7 OFIs</span></div><div class="tscroll"><table class="tbl" id="ofiTbl"></table></div></div>
      <div class="card" style="border:1px solid color-mix(in srgb,var(--rf-warn) 40%,transparent)"><div class="chead"><i class="ph-fill ph-binoculars warn-t" style="font-size:20px"></i><h3>Surveillance watch-list (May 2027)</h3></div><p class="muted" style="margin:0 0 10px;font-size:12.8px">These controls were conforming on the May sample. The November console walkthrough (F1–F14) found gaps, which must be closed before the first surveillance audit.</p><div class="tscroll"><table class="tbl" id="watchTbl"></table></div></div>
    </div>
    <div class="card mt"><div class="chead"><h3>Statement of Applicability — all 93 Annex A controls</h3>
      <div class="right"><select class="sel" id="soaTheme"><option value="">All themes</option><option>Organizational</option><option>People</option><option>Physical</option><option>Technological</option></select><select class="sel" id="soaRes"><option value="">All results</option><option>Conforming</option><option>Minor NC</option><option>OFI</option><option>Excluded</option><option>Watch</option></select><input class="inp" id="soaQ" placeholder="Search control…" style="width:180px"></div></div>
      <div class="tscroll" style="max-height:620px;overflow:auto"><table class="tbl" id="soaTbl"></table></div><div class="faint" id="soaCount" style="font-size:11.5px;margin-top:8px"></div></div>
    <div class="grid g2 mt">
      <div class="card"><div class="chead"><h3>Internal audit programme 2026–27</h3></div><div class="tscroll"><table class="tbl" id="iaTbl"></table></div></div>
      <div class="card"><div class="chead"><h3>Management review</h3><span class="sub">Clause 9.3</span></div><div id="mrev"></div></div>
    </div>
  </section>

  <!-- ============ SOC 2 ============ -->
  <section class="view" id="v-soc2">
    <div class="vhead"><div><h2>SOC 2 Type II — Engagement Center</h2><p>AICPA Trust Services Criteria: Security, Availability, Processing Integrity, Confidentiality. Type I issued with an unqualified opinion; Type II observation period in progress.</p></div>
      <div class="seg" id="socType"><button class="on">Type II</button><button>Type I</button></div></div>
    <div class="grid g-5-7">
      <div class="card"><div class="chead"><h3>Engagement</h3></div><dl class="kv" id="socKv"></dl></div>
      <div class="card"><div class="chead"><h3>Observation period</h3><span class="sub" id="obsDay"></span></div>
        <div class="obs" id="obs"></div>
        <div class="statmini mt" id="socStats"></div></div>
    </div>
    <div class="card mt"><div class="chead"><h3>Readiness by criterion</h3><span class="sub">click a row to filter controls</span></div><div class="tscroll"><table class="tbl" id="tscTbl"></table></div></div>
    <div class="card mt"><div class="chead"><h3>Control matrix &amp; testing</h3><span class="sub" id="ctlFilterLbl">All criteria</span><div class="right"><select class="sel" id="ctlSt"><option value="">All results</option><option>No exceptions</option><option>Exception</option><option>In testing</option><option>Not yet tested</option></select><input class="inp" id="ctlQ" placeholder="Search controls…" style="width:180px"></div></div><div class="tscroll" style="max-height:560px;overflow:auto"><table class="tbl" id="ctlTbl"></table></div></div>
    <div class="grid g2 mt">
      <div class="card"><div class="chead"><h3>Exceptions &amp; management responses</h3></div><div id="socExc"></div></div>
      <div class="card"><div class="chead"><h3>Auditor PBC requests</h3><span class="sub" id="pbcN"></span></div><div class="tscroll"><table class="tbl" id="socPbc"></table></div></div>
    </div>
    <div class="grid g3 mt">
      <div class="card"><div class="chead"><h3>System description (Section III)</h3></div><div id="sysDesc"></div></div>
      <div class="card"><div class="chead"><h3>Subservice organisations</h3><span class="sub">carve-out</span></div><div id="subsvc"></div></div>
      <div class="card"><div class="chead"><h3>User entity controls (CUECs)</h3></div><div id="cuec"></div></div>
    </div>
  </section>

  <!-- ============ SERVICES ============ -->
  <section class="view" id="v-services">
    <div class="vhead"><div><h2>Services Monitoring</h2><p>Swift Lane internal services: status, response time, uptime, throughput, instances.</p></div><span class="pill-status" id="svcPill"><span class="dot pulse"></span>11 of 12 operational</span></div>
    <div class="grid g4" id="svKpis"></div>
    <div class="card mt"><div class="chead"><input class="inp" id="svQ" placeholder="Search services…" style="width:260px"><div class="right"><select class="sel" id="svSt"><option value="">All services</option><option value="ok">Operational</option><option value="warn">Degraded</option><option value="bad">Down</option></select></div></div><div class="tscroll"><table class="tbl" id="svTbl"></table></div><div class="faint" id="svCount" style="font-size:11.5px;margin-top:8px"></div></div>
  </section>

  <!-- ============ INFRASTRUCTURE ============ -->
  <section class="view" id="v-infra">
    <div class="vhead"><div><h2>Infrastructure</h2><p>Topology, nodes, containers, databases, networks and storage.</p></div><select class="sel" id="infEnv"><option>Production</option><option>Staging (synthetic)</option></select></div>
    <div class="tabs" id="infTabs"><button class="on" data-i="ov">Overview</button><button data-i="nodes">Nodes</button><button data-i="cont">Containers</button><button data-i="db">Databases</button><button data-i="net">Networks</button><button data-i="sto">Storage</button></div>
    <div data-ipane="ov">
      <div class="card"><div class="chead"><h3>Infrastructure architecture</h3><div class="right"><div class="zoom"><button class="iconbtn" id="zOut"><i class="ph ph-minus"></i></button><span id="zLbl">100%</span><button class="iconbtn" id="zIn"><i class="ph ph-plus"></i></button><button class="iconbtn" id="zFit" title="Fit"><i class="ph ph-corners-out"></i></button></div></div></div>
        <div class="flowwrap" id="flowWrap"><div class="flow" id="flow"></div><div class="minimap" id="minimap"></div></div>
        <div class="legend" style="margin-top:10px"><span><span class="dot" style="color:var(--rf-ok)"></span>Healthy</span><span><span class="dot" style="color:var(--rf-warn)"></span>Degraded</span><span><span class="dot" style="color:var(--rf-bad)"></span>Down</span><span><i class="sw" style="background:var(--rf-accent)"></i>Traffic flow</span><span><i class="sw" style="background:repeating-linear-gradient(90deg,var(--rf-faint) 0 3px,transparent 3px 6px)"></i>Dependency</span></div></div>
      <div class="grid g-8-4 mt">
        <div class="card"><div class="chead"><h3>Infrastructure map</h3><span class="sub">regions and sites</span></div><div class="map" id="map2"></div></div>
        <div class="stack"><div class="card"><div class="chead"><h3>Resource distribution</h3></div><div class="donut-wrap"><div id="resDonut2"></div><div class="dl" id="resLegend2" style="flex:1"></div></div></div><div class="grid g3" style="gap:10px" id="resTiles2"></div></div>
      </div>
    </div>
    <div data-ipane="tbl" hidden><div class="card"><div class="tscroll"><table class="tbl" id="infTbl"></table></div></div></div>
  </section>

  <!-- ============ METRICS & TRACES ============ -->
  <section class="view" id="v-metrics">
    <div class="vhead"><div><h2>Metrics &amp; Traces</h2><p>Platform telemetry and distributed traces across Swift Lane core and the Emergent connector.</p></div>
      <div style="display:flex;gap:8px"><select class="sel" id="mtRange"><option>Last 24 Hours</option><option>Last 7 Days</option></select><select class="sel"><option>5m</option><option>1m</option><option>1h</option></select><button class="iconbtn" id="mtRefresh"><i class="ph ph-arrows-clockwise"></i></button><button class="iconbtn" id="mtFull"><i class="ph ph-corners-out"></i></button></div></div>
    <div class="grid" style="grid-template-columns:220px minmax(0,1fr)" id="mtGrid">
      <div class="card" style="padding:10px"><div id="mtList"></div></div>
      <div class="stack">
        <div class="card"><div class="chead"><h3 id="mtTitle">CPU Usage (%)</h3></div><div id="mtChart" style="height:300px;position:relative"></div></div>
        <div class="grid g4" id="mtTiles"></div>
      </div>
    </div>
    <div class="card mt"><div class="chead"><h3>Recent traces</h3><span class="sub">click to open waterfall</span></div><div class="tscroll"><table class="tbl" id="trTbl"></table></div></div>
  </section>

  <!-- ============ API KEYS ============ -->
  <section class="view" id="v-apikeys">
    <div class="vhead"><div><h2>API Keys &amp; Secrets</h2><p>Keys are stored in the vault and never shown. Rotation and creation go through approval.</p></div><button class="btn primary rw" id="newKey"><i class="ph ph-plus"></i>Request new key</button></div>
    <div class="grid g4" id="akKpis"></div>
    <div class="card mt"><div class="tscroll"><table class="tbl" id="akTbl"></table></div></div>
  </section>

  <!-- ============ SETTINGS ============ -->
  <section class="view" id="v-settings">
    <div class="vhead"><div><h2>Settings</h2><p>Detection thresholds, business hours, masking policy and alert routing. Changes need approval and are audit-logged.</p></div><button class="btn primary rw" id="saveSet"><i class="ph ph-floppy-disk"></i>Submit changes for approval</button></div>
    <div class="grid g2">
      <div class="card"><div class="chead"><h3>Detection thresholds</h3></div><div class="form" id="thr"></div></div>
      <div class="card"><div class="chead"><h3>Masking policy</h3><span class="chip grey"><i class="ph ph-lock-simple"></i>Locked by ISMS policy</span></div><div id="maskPol"></div>
        <div class="chead mt"><h3>Alert routing</h3></div><div id="routing"></div></div>
    </div>
  </section>

  <!-- ============ MANUAL DATA (Swift Lane addition) ============ -->
  <section class="view" id="v-manual">
    <div class="vhead"><div><h2>Manual data</h2><p>Every figure the console measures, with a switch per figure: <b>Auto</b> uses the live measurement, <b>Manual</b> uses the value you enter. Manual values apply on every developer page.</p></div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><span class="synthetic sl-live"><i class="ph ph-broadcast"></i>Live data</span><span class="chip grey" id="manRights"></span></div></div>
    <div class="grid g4" id="manKpis" style="margin-bottom:16px"></div>
    <div class="card"><div class="chead"><h3>Figures</h3><span class="sub" id="manSub"></span><div class="right"><select class="sel" id="manGroup"><option value="">All groups</option></select><input class="sel" id="manQ" placeholder="Search figures…" style="min-width:180px"></div></div>
      <div class="tscroll"><table class="tbl" id="manTbl"></table></div></div>
  </section>

  <!-- ============ BILLING & PRICING (Swift Lane addition) ============ -->
  <section class="view" id="v-billing">
    <div class="vhead"><div><h2>Billing &amp; Pricing</h2><p>What the platform costs to run: per-message prices against real usage, and the fixed price of each server and service. Prices are shared with Message costs and Operating costs.</p></div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><span class="synthetic sl-live"><i class="ph ph-broadcast"></i>Live data</span><span class="chip grey" id="billRights"></span></div></div>
    <div class="grid g4" id="billKpis" style="margin-bottom:16px"></div>
    <div class="grid g-main">
      <div class="stack">
        <div class="card"><div class="chead"><h3>Spend per day</h3><span class="sub">last 30 days · messages + fixed resources</span></div><div id="billChart" style="height:210px;position:relative"></div>
          <div class="legend"><span><i class="sw" style="background:var(--rf-c-sky)"></i>SMS</span><span><i class="sw" style="background:var(--rf-ok)"></i>WhatsApp</span><span><i class="sw" style="background:var(--rf-c-peri)"></i>E-mail</span><span><i class="sw" style="background:var(--rf-warn)"></i>Fixed resources</span></div></div>
        <div class="card"><div class="chead"><h3>Usage-priced resources</h3><span class="sub">price per message · usage this month</span></div><div class="tscroll"><table class="tbl" id="billMsg"></table></div></div>
        <div class="card"><div class="chead"><h3>Fixed resources</h3><span class="sub">servers, backups, staging and services</span><div class="right"><button class="btn sm rw" id="billAdd"><i class="ph ph-plus"></i>Add resource</button></div></div><div class="tscroll"><table class="tbl" id="billFixed"></table></div></div>
      </div>
      <div class="stack">
        <div class="card"><div class="chead"><h3>Where the money goes</h3><span class="sub">this month</span></div><div class="donut-wrap"><div id="billDonut"></div><div class="dl" id="billLegend" style="flex:1"></div></div></div>
        <div class="card"><div class="chead"><h3>How spend is worked out</h3></div><div class="feed" id="billHow"></div></div>
      </div>
    </div>
  </section>

</main>

<!-- overlays -->
<div class="scrim" id="scrim"></div>
<aside class="drawer" id="drawer" aria-hidden="true"></aside>
<div class="modal" id="modal"></div>
<div class="palette" id="palette"><input id="palIn" placeholder="Jump to a view, finding, rail or action…"><div class="res" id="palRes"></div></div>
<div class="toasts" id="toasts"></div>
<div class="ct" id="ct"></div>

<script>window.SL=<?= json_encode($sl_dcLive, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;window.SL_AJAX=<?= json_encode($sl_dcAjax) ?>;</script>
<script src="<?= h(cdp_asset('assets/swiftlane/devconsole/shield.js')) ?>"></script>
<script src="<?= h(cdp_asset('assets/swiftlane/devconsole/live.js')) ?>"></script>
</body>
</html>
