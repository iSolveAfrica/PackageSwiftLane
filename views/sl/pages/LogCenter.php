<?php
/**
 * LogCenter — query, chart and question every log (log_center.php).
 * Data: views/sl/data/log_center.php (client config only). Panels are drawn by
 * dataJs/sl/log_center.js from ajax/sl/log_center_ajax.php.
 */
if (!isset($d)) { $d = []; }
$c = $d['config'];
$icons = ['overview' => 'i-grid', 'activity' => 'i-clock', 'staff' => 'i-users', 'messages' => 'i-message', 'system' => 'i-server'];
?>
<div class="lc" id="lc" data-tab="<?= h($c['tab']) ?>">
  <div class="sl-head lc-head">
    <div>
      <h1 class="sl-title">Log Center</h1>
      <p class="sl-lede">Query, chart and question every log — activity, staff productivity, messages and the system</p>
    </div>
    <div class="row g8 wrap lc-head-tools">
      <div class="sl-seg boxed" role="group" aria-label="Time range" data-lc-ranges>
        <?php foreach (['1h' => '1 hour', '24h' => '24 hours', '7d' => '7 days', '30d' => '30 days', '90d' => '90 days', 'custom' => 'Custom'] as $r => $rl): ?><button type="button" data-range="<?= h($r) ?>" class="<?= $r === $c['range'] ? 'on' : '' ?>"><?= h($rl) ?></button><?php endforeach; ?>
      </div>
      <span class="lc-custom row g6" data-lc-custom <?= $c['range'] === 'custom' ? '' : 'hidden' ?>>
        <input class="sl-in mono" type="date" aria-label="From" data-lc-from value="<?= h(substr($c['from'], 0, 10)) ?>">
        <span class="mut">→</span>
        <input class="sl-in mono" type="date" aria-label="To" data-lc-to value="<?= h(substr($c['to'], 0, 10)) ?>">
      </span>
      <button type="button" class="sl-btn ghost" data-lc-alerts><i class="ic ic-sm i-bell" aria-hidden="true"></i>Alerts <span class="lc-count" data-lc-alert-count hidden>0</span></button>
      <button type="button" class="sl-btn ghost" data-sl-open="lc-help"><i class="ic ic-sm i-help" aria-hidden="true"></i>Query guide</button>
    </div>
  </div>

  <nav class="lc-tabs" role="tablist" aria-label="Logs">
    <?php foreach ($c['tabs'] as $t): ?>
      <button type="button" role="tab" data-lc-tab="<?= h($t) ?>" aria-selected="<?= $t === $c['tab'] ? 'true' : 'false' ?>" class="<?= $t === $c['tab'] ? 'on' : '' ?>">
        <i class="ic ic-sm <?= h($icons[$t] ?? 'i-file') ?>" aria-hidden="true"></i><?= h($d['labels'][$t] ?? $t) ?>
      </button>
    <?php endforeach; ?>
    <span class="grow"></span>
    <?php if ($c['ai']): ?><span class="lc-ai-pill"><i class="ic ic-sm i-ai" aria-hidden="true"></i><?= h($c['king']) ?> on</span><?php else: ?><span class="lc-ai-pill off" title="Set him up under Tools › Mr. GEE to ask questions in plain English">Mr. GEE off</span><?php endif; ?>
  </nav>

  <div class="lc-body" data-lc-body aria-live="polite">
    <div class="sl-card"><div class="sl-empty"><span class="sl-tile"><i class="ic i-clock" aria-hidden="true"></i></span>Loading the logs…</div></div>
  </div>
  <noscript><div class="sl-card"><div class="sl-empty">The Log Center needs JavaScript. The plain pages still work: <a href="<?= h($c['links']['activity']) ?>">Activity Logs</a>, <a href="<?= h($c['links']['system']) ?>">System Logs</a>.</div></div></noscript>
</div>

<aside class="lc-drawer" data-lc-drawer hidden role="dialog" aria-modal="false" aria-label="Details">
  <div class="lc-drawer-hd"><b data-lc-drawer-title>Details</b><span class="grow"></span><button type="button" class="sl-ib" data-lc-drawer-close aria-label="Close"><i class="ic ic-sm i-x" aria-hidden="true"></i></button></div>
  <div class="lc-drawer-bd" data-lc-drawer-body></div>
</aside>

<div class="sl-dialog" id="lc-help" hidden>
  <div class="sl-modal col g12 lc-help" role="dialog" aria-label="Query guide">
    <div class="sl-ch" style="margin:0"><h2 class="sl-ct">Query guide</h2><button type="button" class="sl-ib" data-sl-close aria-label="Close"><i class="ic ic-sm i-x" aria-hidden="true"></i></button></div>
    <p class="mut sm">A query is <b>filters</b>, then optional <b>commands</b> after <code> | </code>. Click any value in a table or in the field panel to add it as a filter (hold Alt to exclude it).</p>
    <div class="lc-help-grid">
      <div>
        <h3>Filters</h3>
        <table class="lc-help-t"><tbody>
          <tr><td><code>SL10050</code> <code>"wrong password"</code></td><td>Text anywhere</td></tr>
          <tr><td><code>user:"Ama Mensah"</code></td><td>Field equals (any case)</td></tr>
          <tr><td><code>user:ama*</code></td><td>Wildcard</td></tr>
          <tr><td><code>status:failed|error</code></td><td>Any of</td></tr>
          <tr><td><code>-module:auth</code> <code>verb!=view</code></td><td>Not</td></tr>
          <tr><td><code>summary~refund</code></td><td>Contains</td></tr>
          <tr><td><code>duration>2000</code> <code>hour<6</code></td><td>Numbers</td></tr>
          <tr><td><code>has:entity</code> <code>missing:ip</code></td><td>Present / empty</td></tr>
          <tr><td><code>last:2h</code> <code>on:2026-12-14</code> <code>from:2026-12-01 to:2026-12-07</code></td><td>Time (overrides the range buttons)</td></tr>
          <tr><td><code>verb:delete OR outcome:failure</code></td><td>Either group</td></tr>
        </tbody></table>
      </div>
      <div>
        <h3>Commands</h3>
        <table class="lc-help-t"><tbody>
          <tr><td><code>| stats count, dc(ip) by user</code></td><td>Group and count (sum avg min max p90 dc)</td></tr>
          <tr><td><code>| top 10 module</code> <code>| rare 5 ip</code></td><td>Most / least common values</td></tr>
          <tr><td><code>| timechart span=1h by status</code></td><td>Chart over time</td></tr>
          <tr><td><code>| sessions gap=30m</code></td><td>Working sessions per person</td></tr>
          <tr><td><code>| sort -count</code> <code>| head 20</code></td><td>Order and limit</td></tr>
          <tr><td><code>| fields time, user, ip</code></td><td>Choose columns</td></tr>
          <tr><td><code>| dedup user</code></td><td>Latest row per value</td></tr>
        </tbody></table>
        <h3>Examples</h3>
        <ul class="lc-help-ex">
          <li><code>outcome:failure|denied | stats count by user, endpoint</code></li>
          <li><code>verb:delete last:24h | top 10 user</code></li>
          <li><code>status:failed | timechart span=1d by channel</code></li>
          <li><code>level:err | top 20 group</code></li>
          <li><code>utilisation&lt;50 window&gt;120 | sort utilisation</code></li>
        </ul>
      </div>
    </div>
    <p class="mut sm">Press <kbd>Enter</kbd> to run, <kbd>Shift</kbd>+<kbd>Enter</kbd> for a new line, <kbd>/</kbd> to jump to the query box. Field names autocomplete as you type.</p>
  </div>
</div>

<script>window.LC = <?= json_encode($c, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>
