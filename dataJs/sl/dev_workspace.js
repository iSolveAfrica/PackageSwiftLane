/* Refresh server-rendered evidence without losing forms, filters, drawers or keyboard focus. */
(function () {
  'use strict';
  var root = document.querySelector('.dvx-body');
  if (!root || !root.querySelector('[data-workspace-region]')) return;
  var bar = document.createElement('div'); bar.className = 'dvx-livebar';
  bar.innerHTML = '<span data-workspace-status role="status">Snapshot loaded · updates every 30 seconds</span><button type="button" class="dvx-btn sm" data-workspace-pause aria-pressed="false">Pause panel updates</button><button type="button" class="dvx-btn sm" data-workspace-refresh>Refresh now</button>';
  root.prepend(bar);
  var status = bar.querySelector('[data-workspace-status]'), pause = bar.querySelector('[data-workspace-pause]');
  var stopped = false, paused = false, timer, busy = false, failures = 0;
  function schedule() { clearTimeout(timer); if (!stopped) timer = setTimeout(tick, Math.min(120000, 30000 * Math.pow(2, failures))); }
  async function tick(force) {
    if (busy || stopped) return;
    if (!force && (paused || document.hidden)) { schedule(); return; }
    busy = true;
    var requestedLocation = location.href;
    var controller = new AbortController(), timeout = setTimeout(function () { controller.abort(); }, 20000);
    try {
      var url = new URL('ajax/sl/dev_workspace_ajax.php', location.href);
      url.search = location.search;
      url.searchParams.set('page', location.pathname.split('/').pop());
      // The service search is client-side; include its current value in snapshots.
      var search = root.querySelector('[data-dvx-q]'); if (search) url.searchParams.set('q', search.value);
      var response = await fetch(url, { credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if ([401, 403, 423].includes(response.status)) { stopped = true; throw new Error('Access expired or console locked. Reload to continue.'); }
      if (!response.ok || response.redirected) throw new Error('Telemetry unavailable');
      var data = await response.json();
      if (!data.success || typeof data.html !== 'string') throw new Error('Telemetry unavailable');
      // Discard responses if the user paused while they were in flight.
      if ((paused && !force) || location.href !== requestedLocation) return;
      var doc = new DOMParser().parseFromString(data.html, 'text/html');
      var interactive = 'form,input,textarea,select,[data-dvx-tail],[data-dvx-range],[data-dvx-open],[data-dp-copy],details[open]';
      var editing = root.querySelector('.sl-dialog:not([hidden]),[data-dvx-drawer]:not([hidden]),[role="dialog"]:not([hidden]),.dvx-drawer:not([hidden])');
      if (!editing) root.querySelectorAll('[data-workspace-region]').forEach(function (old) {
        if (old.contains(document.activeElement) || old.querySelector(interactive) || (!old.hasAttribute('data-workspace-delegated') && old.querySelector('button')) || old.querySelector('[data-workspace-region]')) return;
        var next = doc.querySelector('[data-workspace-region="' + old.getAttribute('data-workspace-region') + '"]');
        if (!next || next.innerHTML === old.innerHTML) return;
        old.innerHTML = next.innerHTML;
        old.classList.remove('dvx-updated'); void old.offsetWidth; old.classList.add('dvx-updated');
      });
      // Service rows retain their link nodes and delegated drawer behavior.
      doc.querySelectorAll('[data-dvx-row]').forEach(function (next) {
        var old = root.querySelector('[data-dvx-row="' + next.getAttribute('data-dvx-row') + '"]');
        if (!old) return;
        Array.from(next.cells).slice(1).forEach(function (cell, i) { old.cells[i + 1].innerHTML = cell.innerHTML; });
        old.dataset.grp = next.dataset.grp;
        old.dataset.text = next.dataset.text;
      });
      root.dispatchEvent(new CustomEvent('workspace:updated', { bubbles: true }));
      failures = 0;
      status.textContent = (paused ? 'Paused · refreshed ' : 'Live · updated ') + new Date(data.at).toLocaleTimeString();
      if (window.SL && window.SL.initCharts) window.SL.initCharts();
    } catch (e) {
      failures++;
      status.textContent = stopped ? e.message : 'Stale data · update failed; retrying';
    } finally { clearTimeout(timeout); busy = false; schedule(); }
  }
  pause.addEventListener('click', function () { paused = !paused; pause.setAttribute('aria-pressed', String(paused)); pause.textContent = paused ? 'Resume panel updates' : 'Pause panel updates'; status.textContent = paused ? 'Panel updates paused' : 'Resuming updates…'; if (!paused) tick(true); });
  bar.querySelector('[data-workspace-refresh]').addEventListener('click', function () { tick(true); });
  document.addEventListener('visibilitychange', function () { if (!document.hidden && !paused) tick(); });
  window.addEventListener('pagehide', function () { stopped = true; clearTimeout(timer); });
  root.addEventListener('click', function (event) {
    var map = event.target.closest('[data-workspace-map]');
    if (map) { var on = root.classList.toggle('dvx-map'); map.setAttribute('aria-pressed', String(on)); map.textContent = on ? 'Layer view' : 'Topology view'; }
    if (event.target.closest('[data-workspace-fullscreen]')) {
      var operation = document.fullscreenElement ? document.exitFullscreen() : (root.requestFullscreen ? root.requestFullscreen() : Promise.reject());
      Promise.resolve(operation).catch(function () { status.textContent = 'Full screen is unavailable in this browser.'; });
    }
  });
  schedule();
})();
