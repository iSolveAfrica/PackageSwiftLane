<?php
/**
 * A person's activity on the platform inside their profile (customer or staff): visits, pages, clicks, idle and away
 * times, replays and their own heatmaps over any period up to 180 days. It is monitor.php?user=…&embed=1 in a frame
 * (one implementation: dataJs/sl/hm_monitor.js), loaded when the section comes into view.
 * Expects $paUser (user id), $paName, optionally $paLazy (true: load when shown, e.g. inside a tab). Shown only to
 * people with view_system_logs, like the Activity monitor itself.
 */
global $user;
if (empty($paUser) || !isset($user) || !$user->cdp_hasPermission('view_system_logs')) return;
$paSrc = 'monitor.php?user=' . (int) $paUser . '&embed=1&days=30';
?>
<section class="sl-card col g10 pa-card" id="platform-activity" aria-labelledby="pa-h-<?= (int) $paUser ?>">
  <div class="row between wrap g8">
    <div class="col g2"><h2 class="sl-ct row g8" id="pa-h-<?= (int) $paUser ?>"><i class="ic ic-sm i-eye" aria-hidden="true"></i>Activity on the platform</h2><span class="mut sm">Every visit, page, click and tap by <?= h($paName ?? 'this person') ?> with times, replays of the real pages and their heatmaps. Up to 180 days.</span></div>
    <a class="sl-btn ghost sm" href="monitor.php?user=<?= (int) $paUser ?>"><i class="ic ic-sm i-expand" aria-hidden="true"></i>Open in Activity monitor</a>
  </div>
  <iframe class="pa-frame" title="Activity of <?= h($paName ?? 'this person') ?>" data-pa-src="<?= h($paSrc) ?>" loading="lazy" style="width:100%;height:640px;border:0;border-radius:14px;background:var(--bg)"></iframe>
</section>
<script>
(function () {
  var f = document.currentScript.previousElementSibling.querySelector('.pa-frame'); if (!f) return;
  function load() { if (!f.src) f.src = f.getAttribute('data-pa-src'); }
  if ('IntersectionObserver' in window) { var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting && e.target.offsetParent !== null) { load(); io.disconnect(); } }); }, { rootMargin: '200px' }); io.observe(f); }
  else load();
  document.addEventListener('click', function (e) { if (e.target.closest('[data-sl-tab="platform"]')) setTimeout(load, 50); });
  addEventListener('message', function (e) { if (e.origin === location.origin && e.data && e.data.type === 'sl-hm-height' && e.source === f.contentWindow) f.style.height = Math.max(420, Math.min(4000, e.data.h + 8)) + 'px'; });
})();
</script>
