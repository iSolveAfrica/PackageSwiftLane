<?php
/**
 * CampaignMonitor - one campaign, live: where every message stands (queued, sent,
 * delivered, seen, clicked, failed) per channel, the send over time, what went
 * out (the customer's own WhatsApp chat, SMS thread, inbox on a phone or a
 * computer, the in-app bell), why messages failed, the links clicked, the
 * activity trail and every recipient, searchable, each message openable.
 * Pause, resume and cancel while it sends.
 * Entry: campaigns.php?id=. Script: dataJs/sl/campaign_monitor.js.
 * Endpoints: ajax/comms/campaign_monitor_ajax.php (read), ajax/comms/send_ajax.php (actions).
 * Receipts: helpers/comms_campaign_insights.php.
 */
if (!isset($d)) { $d = []; }
$commsTab = 'commssend';
include __DIR__ . '/partials/comms_tabs.php';
?>
<div class="cmn" id="cmn" data-id="<?= (int) $d['id'] ?>" data-send="<?= h($d['sendUrl']) ?>">

<div class="sl-head cmn-head">
  <div class="col g4">
    <a class="sm mut cmn-back" href="<?= h($d['sendUrl']) ?>#campaigns"><i class="ic ic-sm i-reply" aria-hidden="true"></i>All campaigns</a>
    <h1 class="sl-title row g8 wrap"><span id="cmn-name">Campaign #<?= (int) $d['id'] ?></span><span class="sl-pill" id="cmn-status">…</span><span class="cmn-live" id="cmn-live" hidden><i aria-hidden="true"></i>Live</span></h1>
    <p class="sl-lede say" id="cmn-sub">Loading the campaign…</p>
  </div>
  <div class="row g8 wrap cmn-acts">
    <?php if ($d['canManage']): ?>
    <button type="button" class="sl-btn ghost" id="cmn-pause" hidden><i class="ic ic-sm i-x" aria-hidden="true"></i>Pause</button>
    <button type="button" class="sl-btn" id="cmn-resume" hidden><i class="ic ic-sm i-send" aria-hidden="true"></i>Resume</button>
    <button type="button" class="sl-btn ghost" id="cmn-copy"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Duplicate</button>
    <button type="button" class="sl-btn ghost cmn-danger" id="cmn-cancel" hidden><i class="ic ic-sm i-trash" aria-hidden="true"></i>Cancel</button>
    <?php endif; ?>
    <a class="sl-btn ghost" id="cmn-export" href="ajax/comms/campaign_monitor_ajax.php?action=export&amp;id=<?= (int) $d['id'] ?>"><i class="ic ic-sm i-down" aria-hidden="true"></i>Export CSV</a>
    <button type="button" class="sl-btn ghost" id="cmn-refresh" aria-label="Refresh"><i class="ic ic-sm i-reply" aria-hidden="true"></i></button>
  </div>
</div>

<section class="sl-card cmn-prog" aria-label="Progress">
  <div class="row between wrap g8"><b class="fw5" id="cmn-prog-t">—</b><span class="mut sm" id="cmn-prog-s"></span></div>
  <div class="cmn-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="cmn-bar"><i style="width:0"></i></div>
</section>

<section class="cmn-kpis" id="cmn-kpis" aria-label="Headline numbers"></section>

<section class="col g8" aria-labelledby="cmn-ch-h">
  <div class="row between wrap g8"><h2 class="sl-ct" id="cmn-ch-h">By channel</h2><span class="mut sm">Each bar is a share of the messages sent on that channel.</span></div>
  <div class="cmn-chs" id="cmn-chs"></div>
</section>

<div class="cmn-grid">
  <section class="sl-card col g12" aria-labelledby="cmn-tl-h">
    <div class="row between wrap g8"><h2 class="sl-ct" id="cmn-tl-h">Over time</h2><span class="mut sm" id="cmn-tl-step"></span></div>
    <div class="cmn-legend" id="cmn-legend"></div>
    <div class="cmn-chart" id="cmn-chart"></div>
    <details class="cmn-tbl"><summary class="sm">Show as a table</summary><div class="sl-tw" id="cmn-tl-table"></div></details>
  </section>

  <section class="sl-card col g12" aria-labelledby="cmn-pv-h">
    <div class="row between wrap g8"><h2 class="sl-ct" id="cmn-pv-h">What they received</h2>
      <span class="sl-seg boxed sm" id="cmn-pv-tabs" role="tablist" aria-label="Channel"></span></div>
    <div class="row g8 wrap cmn-dev" id="cmn-dev" hidden><span class="sl-seg boxed sm" role="group" aria-label="Device"><button type="button" class="on" data-dev="phone">Phone</button><button type="button" data-dev="desktop">Computer</button></span></div>
    <div class="cmn-pv" id="cmn-pv"></div>
  </section>
</div>

<div class="cmn-grid three">
  <section class="sl-card col g8" aria-labelledby="cmn-f-h"><h2 class="sl-ct" id="cmn-f-h">Why messages failed</h2><div class="col g6" id="cmn-fails"></div></section>
  <section class="sl-card col g8" aria-labelledby="cmn-l-h"><h2 class="sl-ct" id="cmn-l-h">Links clicked</h2><div class="col g6" id="cmn-links"></div></section>
  <section class="sl-card col g8" aria-labelledby="cmn-a-h"><h2 class="sl-ct" id="cmn-a-h">Activity</h2><ol class="cmn-act" id="cmn-act"></ol></section>
</div>

<section class="sl-card col g12" aria-labelledby="cmn-r-h">
  <div class="row between wrap g8"><div class="col"><h2 class="sl-ct" id="cmn-r-h">Recipients</h2><span class="mut sm">Every message of this campaign. Open one to see it as the customer did, with its timeline.</span></div>
    <div class="row g8 wrap">
      <span class="sl-sel native"><select id="cmn-rch" aria-label="Channel"><option value="">All channels</option></select><i class="ic ic-sm i-down" aria-hidden="true"></i></span>
      <div class="snd-search cmn-q"><i class="ic ic-sm i-search" aria-hidden="true"></i><input class="sl-in" id="cmn-rq" placeholder="Name, locker, phone or email" aria-label="Find a recipient"></div>
    </div></div>
  <div class="cmn-states" id="cmn-states" role="group" aria-label="State"></div>
  <div class="sl-tw"><table class="sl-table cmn-rt"><thead><tr><th>Recipient</th><th>Channel</th><th>State</th><th>Sent</th><th>Delivered</th><th>Seen</th><th>Clicked</th><th></th></tr></thead><tbody id="cmn-rows"></tbody></table></div>
  <div class="row between g8"><span class="mut sm" id="cmn-rcount"></span><span class="row g6"><button type="button" class="sl-btn ghost sm" id="cmn-prev">Previous</button><button type="button" class="sl-btn ghost sm" id="cmn-next">Next</button></span></div>
</section>
</div>

<div class="sl-dialog" id="cmn-dlg" hidden><div class="sl-modal cmn-modal col g12" role="dialog" aria-modal="true" aria-labelledby="cmn-dlg-h">
  <div class="row between g8"><div class="col"><h2 class="sl-ct" id="cmn-dlg-h">Message</h2><span class="mut sm" id="cmn-dlg-s"></span></div><button type="button" class="sl-ib" data-sl-close aria-label="Close"><i class="ic ic-sm i-x" aria-hidden="true"></i></button></div>
  <div class="cmn-msg" id="cmn-msg"></div>
</div></div>
<script type="application/json" id="cmn-boot"><?= json_encode(['id' => (int) $d['id'], 'sendUrl' => $d['sendUrl'], 'canManage' => (bool) $d['canManage'], 'sample' => $d['sample'], 'senderSms' => $d['senderSms']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
