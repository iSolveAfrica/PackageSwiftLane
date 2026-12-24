/* PayCheckout: package checklist of one consolidated bill + gateway hand-off (Paystack/Hubtel GHS, PayPal USD) via ajax/customer/my_bills_ajax.php.
   The amount shown here is a preview; the server recomputes it at checkout and the gateway confirms payment. */
(function () {
  'use strict';
  var cfg = document.getElementById('pc-config');
  if (!cfg) return;
  var URL_ = 'ajax/customer/my_bills_ajax.php';
  var sel = document.getElementById('pc-bill'), box = document.getElementById('pc-packages');
  var sum = document.getElementById('pc-summary'), tot = document.getElementById('pc-total'), pay = document.getElementById('pc-pay');
  var pkgs = [], loadVersion = 0, paying = false, rate = 0, balance = 0;
  var usdRow = document.getElementById('pc-usd'), usdV = document.getElementById('pc-usd-v'), sec = document.getElementById('pc-sec');
  var NAMES = { paystack: 'Paystack', hubtel: 'Hubtel', paypal: 'PayPal' };
  function mode() { var r = document.querySelector('input[name="pc-mode"]:checked'); return r ? r.value : ''; }
  function usd(v) { return 'USD ' + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function toUsd(t) { return rate > 0 ? Math.round(t / rate * 100) / 100 : 0; }
  function showMode() {
    var m = mode();
    document.querySelectorAll('label.pc-m').forEach(function (l) {
      var on = l.querySelector('input').checked;
      l.classList.toggle('on', on); l.querySelector('.sl-radio').classList.toggle('on', on);
    });
    if (sec) sec.textContent = 'Secured by ' + (NAMES[m] || 'the payment provider');
    usdRow.hidden = m !== 'paypal';
    if (pkgs.length) refresh();
  }
  document.querySelectorAll('input[name="pc-mode"]').forEach(function (i) { i.addEventListener('change', showMode); });
  function money(v) { return 'GHS ' + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function esc(s) { var d = document.createElement('div'); d.textContent = String(s == null ? '' : s); return d.innerHTML; }
  function refresh() {
    var chosen = pkgs.filter(function (p) { return !p.cleared && box.querySelector('input[value="' + p.oid + '"]').checked; });
    var t = chosen.reduce(function (a, p) { return a + Number(p.share || 0); }, 0);
    // Same rule as the server: settling every open package charges the exact remaining balance.
    var open = pkgs.filter(function (p) { return !p.cleared; }).length;
    var shares = t;
    if (chosen.length && chosen.length === open && balance > 0) t = balance;
    sum.innerHTML = (chosen.map(function (p) { return '<div><span>' + esc(p.tracking) + '</span><span>' + money(p.share) + '</span></div>'; }).join('') +
      (t - shares > 0.004 ? '<div><span>Rest of this bill</span><span>' + money(t - shares) + '</span></div>' : '')) || '<div><span class="mut">Nothing selected</span><span></span></div>';

    tot.textContent = money(t);
    var pp = mode() === 'paypal';
    usdV.textContent = rate > 0 ? usd(toUsd(t)) : 'No dollar rate on this bill';
    pay.disabled = !chosen.length || !mode() || (pp && !(rate > 0));
    pay.querySelector('span').textContent = !chosen.length ? 'Pay' : (pp ? (rate > 0 ? 'Pay ' + usd(toUsd(t)) + ' with PayPal' : 'PayPal is not available for this bill') : 'Pay ' + money(t));
  }
  function load(cid) {
    var version = ++loadVersion; pkgs = [];
    box.setAttribute('aria-busy', 'true'); sum.textContent = ''; tot.textContent = '—';
    box.innerHTML = '<span class="mut sm">Loading the packages on this bill…</span>';
    pay.disabled = true;
    SL.get(URL_, { action: 'bill', cid: cid }).then(function (j) {
      if (version !== loadVersion) return;
      if (!j.ok) { box.innerHTML = '<div class="sl-banner bad">' + esc(j.message || 'This bill could not be loaded.') + '</div>'; return; }
      pkgs = j.packages || []; rate = Number(j.rate || 0); balance = Number((j.bill || {}).balance || 0);
      box.innerHTML = pkgs.map(function (p) {
        return '<label class="row g10 sl-card" style="padding:10px 12px;cursor:pointer"><input type="checkbox" value="' + p.oid + '"' + (p.cleared ? ' disabled' : ' checked') + '>' +
          '<span class="grow mono">' + esc(p.tracking) + '</span><span class="mono">' + (p.cleared ? '<span class="sl-pill delivered">Paid</span>' : money(p.share)) + '</span></label>';
      }).join('') || '<span class="mut sm">No packages on this bill.</span>';
      box.querySelectorAll('input').forEach(function (i) { i.addEventListener('change', refresh); });
      refresh();
    }).catch(function () { if (version === loadVersion) box.innerHTML = '<div class="sl-banner bad" role="alert">No connection. Reload the page.</div>'; })
      .finally(function () { if (version === loadVersion) box.removeAttribute('aria-busy'); });
  }
  if (sel) sel.addEventListener('change', function () { load(sel.value); });
  pay.addEventListener('click', function () {
    if (paying || pay.disabled || box.getAttribute('aria-busy') === 'true') return;
    var orders = Array.prototype.map.call(box.querySelectorAll('input:checked:not(:disabled)'), function (i) { return parseInt(i.value, 10); });
    if (!orders.length) return;
    paying = true; pay.setAttribute('aria-busy','true');
    pay.disabled = true; pay.classList.add('loading');
    if (sel) sel.disabled = true;
    document.querySelectorAll('input[name="pc-mode"]').forEach(function (i) { i.disabled = true; });
    box.querySelectorAll('input:not(:disabled)').forEach(function (input) { input.dataset.checkoutLocked = 'true'; input.disabled = true; });
    SL.post(URL_ + '?action=checkout', { action: 'checkout', mode: mode(), cid: sel ? sel.value : cfg.getAttribute('data-cid'), orders: JSON.stringify(orders) }).then(function (j) {
      if (j.ok && j.url) { location.href = j.url; return; }
      SL.toast(j.message || 'The payment could not be started.', true);
      pay.disabled = false;
    }).catch(function (err) { SL.toast((err && err.message) || SL.netError, true); pay.disabled = false; })
      .finally(function () {
        paying = false; pay.classList.remove('loading'); pay.removeAttribute('aria-busy');
        if (sel) sel.disabled = false;
        document.querySelectorAll('input[name="pc-mode"]').forEach(function (i) { i.disabled = false; });
        box.querySelectorAll('[data-checkout-locked]').forEach(function (input) { input.disabled = false; delete input.dataset.checkoutLocked; });
      });
  });
  showMode();
  load(sel ? sel.value : cfg.getAttribute('data-cid'));
})();
