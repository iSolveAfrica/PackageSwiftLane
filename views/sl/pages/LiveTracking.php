<?php
/**
 * Live tracking: the full-page tracking console. Entry: live_tracking.php.
 * Staff: every air shipment, sea package and air / sea consolidation in their scope, searched on the server.
 * Customers: the same view over their own parcels and consolidations.
 * Data: views/sl/data/track_console.php (sl_trackConsoleData, source 'all' or 'mine').
 */
if (!isset($d)) { $d = []; }
$tc = $d['tc'];
$client = $d['client'];
$t = $tc['tally'];
$tiles = [
    ['air', 'i-plane', $client ? 'My air shipments' : 'Air shipments', $t['air'] ?? null, 'air'],
    ['sea', 'i-ship', $client ? 'My sea shipments' : 'Sea shipments & packages', $t['sea'] ?? null, 'sea'],
    ['con', 'i-layers', 'Air consolidations', $t['air_con'] ?? null, 'air'],
    ['con', 'i-layers', 'Sea consolidations', $t['sea_con'] ?? null, 'sea'],
];
// Air shows air only, Sea shows sea only: no sea tiles on the Air view and the other way round.
if (in_array($d['filter'], ['air', 'sea'], true)) $tiles = array_values(array_filter($tiles, fn($x) => $x[4] === $d['filter']));
$labels = sl_tcFilters();
if ($client) $labels['all'] = 'Everything moving';
?>
<div class="sl-head"><div><h1 class="sl-title row g8" style="font-size:22px"><i class="ic i-route" aria-hidden="true"></i><?= $client ? 'Track my parcels' : 'Live tracking' ?></h1>
<p class="sl-lede"><?= $client ? 'Every parcel you ship with us, by air and by sea, and the consolidations they travel in. Pick one to see where it is.' : 'Every air shipment, sea package and consolidation you can see, on one map. Search a tracking number, customer, locker, store tracking, container or a parcel inside a consolidation.' ?></p></div>
</div>
<form method="get" class="lt-q" role="search" data-lt-form>
  <i class="ic i-search" aria-hidden="true"></i>
  <input type="search" name="q" data-lt-q autocomplete="off" enterkeyhint="search" aria-label="Search all tracking" placeholder="<?= $client ? 'Type a tracking number or store tracking…' : 'Search everything: tracking number, customer, locker, store tracking, container…' ?>" value="<?= h($d['q']) ?>">
  <?php if ($d['filter'] !== 'all'): ?><input type="hidden" name="f" value="<?= h($d['filter']) ?>"><?php endif; ?>
  <span class="lt-spin" data-lt-spin hidden aria-hidden="true"></span>
  <button type="button" class="lt-x" data-lt-clear<?= $d['q'] === '' ? ' hidden' : '' ?> aria-label="Clear search"><i class="ic ic-sm i-x" aria-hidden="true"></i></button>
  <span class="lt-live mut sm" data-lt-status aria-live="polite">Results appear as you type</span>
</form>
<div data-lt-region>

<div class="lt-tiles">
  <?php foreach ($tiles as [$tf, $ti, $tl, $tn]): if ($tn === null) continue; ?>
  <a class="lt-tile<?= $d['filter'] === $tf ? ' on' : '' ?>" href="<?= h(sl_url(['f' => $tf === 'all' ? null : $tf])) ?>"><i class="ic <?= $ti ?>" aria-hidden="true"></i><span class="col"><b><?= sl_num($tn) ?></b><small><?= h($tl) ?> open</small></span></a>
  <?php endforeach; ?>
</div>

<nav class="lt-filters" aria-label="Show">
  <?php foreach ($labels as $fk => $fl): if ($fk === 'con' && !isset($t['air_con']) && !isset($t['sea_con'])) continue; ?>
  <a class="<?= $d['filter'] === $fk ? 'on' : '' ?>" href="<?= h(sl_url(['f' => $fk === 'all' ? null : $fk])) ?>"<?= $d['filter'] === $fk ? ' aria-current="true"' : '' ?>><?= h($fl) ?></a>
  <?php endforeach; ?>
  <span class="grow"></span>
  <span class="mut sm" data-lt-count><?= $d['q'] !== '' ? 'Results for “' . h($d['q']) . '” · ' : '' ?><?= $tc['shown'] < $tc['total'] ? 'Showing ' . sl_num($tc['shown']) . ' of ' . sl_num($tc['total']) : sl_num($tc['total']) . ' found' ?></span>
  <?php if ($tc['shown'] < $tc['total'] && $d['limit'] < 1200): ?><a class="lt-more" data-lt-more href="<?= h(sl_url(['n' => $d['limit'] + 60])) ?>">Load <?= sl_num(min(60, $tc['total'] - $tc['shown'])) ?> more</a><?php endif; ?>
</nav>

<?php $tcTitle = $client ? 'My parcels' : 'Tracking list'; $tcNoun = 'records'; $tcExpand = ''; $tcFilters = false; ?>
<div class="lt-console">
<?php if ($tc['items']): include __DIR__ . '/partials/track_console.php'; else: ?>
<div class="sl-empty"><span class="sl-tile"><i class="ic i-route" aria-hidden="true"></i></span><?= $d['q'] !== '' ? 'Nothing matches “' . h($d['q']) . '”. Check the number, or try the customer name.' : ($client ? 'Nothing on the way right now. Parcels appear here as soon as they reach our warehouse.' : 'Nothing to show for this filter.') ?></div>
<?php endif; ?>
</div>
<?php if ($tc['shown'] < $tc['total'] && $d['limit'] < 1200): ?><div class="lt-more-row"><a class="sl-btn ghost" data-lt-more href="<?= h(sl_url(['n' => $d['limit'] + 60])) ?>"><i class="ic ic-sm i-down" aria-hidden="true"></i>Load more · <?= sl_num($tc['shown']) ?> of <?= sl_num($tc['total']) ?> shown</a></div><?php endif; ?>
</div>
<style>
.lt-q { position: relative; display: flex; align-items: center; gap: 12px; padding: 0 16px 0 20px; min-height: 60px; border-radius: 18px; background: var(--card); border: 2px solid var(--accent, #E08A3C); box-shadow: 0 0 0 6px color-mix(in srgb, var(--accent, #E08A3C) 14%, transparent), 0 10px 30px -18px rgba(0,0,0,.35); }
.lt-q:focus-within { box-shadow: 0 0 0 8px color-mix(in srgb, var(--accent, #E08A3C) 22%, transparent), 0 10px 30px -18px rgba(0,0,0,.35); }
.lt-q > .ic { width: 22px; height: 22px; color: var(--accent, #E08A3C); flex: none; }
.lt-q input { flex: 1; min-width: 0; border: 0; background: none; outline: 0; font: inherit; font-size: 18px; color: var(--ink); padding: 14px 0; }
.lt-q input::-webkit-search-cancel-button { display: none; }
.lt-x { display: inline-grid; place-items: center; width: 34px; height: 34px; border: 0; border-radius: 10px; background: var(--hover); color: var(--muted); cursor: pointer; }
.lt-x[hidden], .lt-spin[hidden] { display: none; }
.lt-spin { width: 18px; height: 18px; border-radius: 50%; border: 2px solid var(--line-2); border-top-color: var(--accent, #E08A3C); animation: ltspin .7s linear infinite; }
@keyframes ltspin { to { transform: rotate(360deg); } }
.lt-live { white-space: nowrap; }
.lt-more { font-weight: 600; font-size: 14px; }
.lt-more-row { display: flex; justify-content: center; }
[data-lt-region].busy { opacity: .55; transition: opacity .15s; }
.lt-console .tc-search { display: none; }
@media (max-width: 680px) { .lt-live { display: none; } .lt-q input { font-size: 16px; } }
.lt-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; }
.lt-tile { display: flex; align-items: center; gap: 12px; padding: 14px 16px; border-radius: var(--r-lg); background: var(--card); border: 1px solid var(--line); color: inherit; }
.lt-tile .ic { width: 22px; height: 22px; color: var(--muted); }
.lt-tile b { font-size: 22px; font-weight: 600; line-height: 1.1; }
.lt-tile small { color: var(--muted); font-size: 13px; }
.lt-tile:hover { border-color: var(--line-2); }
.lt-tile.on { border-color: var(--ink); }
.lt-filters { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
.lt-filters a { padding: 7px 14px; border-radius: 999px; border: 1px solid var(--line-2); font-size: 14px; color: var(--ink-2); background: var(--field); white-space: nowrap; }
.lt-filters a.on { background: var(--ink); color: var(--inverse); border-color: var(--ink); }
.lt-filters .grow { flex: 1; }
.lt-console .tc-wrap .tc-list { max-height: 980px; }
@media (max-width: 680px) { .lt-filters { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; } .lt-filters .grow, .lt-filters .mut { display: none; } }
</style>
<script>
/* Live tracking: the search box searches every shipment as you type, without reloading the page */
(function () {
  var form = document.querySelector('[data-lt-form]'), input = form && form.querySelector('[data-lt-q]');
  if (!form || !input || !window.fetch || !window.DOMParser) return;
  var spin = form.querySelector('[data-lt-spin]'), clear = form.querySelector('[data-lt-clear]'), status = form.querySelector('[data-lt-status]');
  var timer = null, seq = 0, last = input.value.trim();
  function urlFor(q, n) {
    var u = new URL(location.href);
    if (q) u.searchParams.set('q', q); else u.searchParams.delete('q');
    if (n) u.searchParams.set('n', n); else u.searchParams.delete('n');
    return u;
  }
  function load(u, keepScroll) {
    var my = ++seq, region = document.querySelector('[data-lt-region]');
    spin.hidden = false; if (region) region.classList.add('busy');
    return fetch(u.toString(), { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
      .then(function (html) {
        if (my !== seq) return;   // a newer search has started
        var fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-lt-region]');
        var cur = document.querySelector('[data-lt-region]');
        if (!fresh || !cur) { location.href = u.toString(); return; }
        var y = window.scrollY;
        cur.replaceWith(document.importNode(fresh, true));
        if (keepScroll) window.scrollTo(0, y);
        var tc = document.querySelector('[data-lt-region] [data-tc]');
        if (tc && window.slTrackRealInit) window.slTrackRealInit(tc);
        history.replaceState(null, '', u.pathname + u.search);
        var c = document.querySelector('[data-lt-count]');
        status.textContent = c ? c.textContent.trim() : 'Done';
      })
      .catch(function () { if (my === seq) status.textContent = 'Search failed. Check the connection.'; })
      .finally(function () { if (my === seq) { spin.hidden = true; var r2 = document.querySelector('[data-lt-region]'); if (r2) r2.classList.remove('busy'); } });
  }
  function run() {
    var q = input.value.trim();
    clear.hidden = !q;
    if (q === last) return;
    if (q.length === 1) { status.textContent = 'Keep typing…'; return; }
    last = q; status.textContent = q ? 'Searching…' : 'Loading…';
    load(urlFor(q, 0));
  }
  input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 280); });
  form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); last = null; run(); });
  clear.addEventListener('click', function () { input.value = ''; input.focus(); clearTimeout(timer); run(); });
  document.addEventListener('click', function (e) {
    var more = e.target.closest('[data-lt-more]');
    if (!more) return;
    e.preventDefault();
    status.textContent = 'Loading more…';
    load(new URL(more.href, location.href), true);
  });
  // "/" jumps to the search from anywhere on the page
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName || '')) { e.preventDefault(); input.focus(); input.select(); }
  });
})();
</script>
