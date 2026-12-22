/* Privacy lock (off by default, chosen on sessions.php, kept on this phone): covers Swift Lane the moment another app is
   opened and asks for the account password or a fingerprint before it shows again. Server: ajax/sl/privacy_lock_ajax.php.
   Load it first inside <body> of signed-in phone pages, so nothing is painted before the cover. It is a cover for the
   screen, not a sign-out: the session stays open behind it. */
(function () {
  'use strict';
  if (window.slPrivacyLock) return;
  var EP = 'ajax/sl/privacy_lock_ajax.php', ON = 'sl.lock', OK = 'sl.lock.ok', root = document.documentElement, box = null, leaving = false, picking = 0;
  function get(s, k) { try { return s.getItem(k); } catch (e) { return null; } }
  function put(s, k, v) { try { if (v === null) s.removeItem(k); else s.setItem(k, v); return true; } catch (e) { return false; } }
  function on() { return get(localStorage, ON) === '1'; }
  function opened() { return get(sessionStorage, OK) === '1'; }
  function meta(n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.content : ''; }
  function post(data) {
    var f = new FormData(); f.append(meta('csrf-param') || '_csrf_token', meta('csrf-token'));
    Object.keys(data).forEach(function (k) { f.append(k, data[k]); });
    return fetch(EP, { method: 'POST', body: f, credentials: 'same-origin', headers: { 'X-CSRF-Token': meta('csrf-token'), 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) {
      if (r.status === 401) { location.href = 'login.php?expired=1'; throw new Error('Your session ended. Sign in again.'); }
      return r.json();
    });
  }
  function buf(s) { s = s.replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) s += '='; var b = atob(s), a = new Uint8Array(b.length); for (var i = 0; i < b.length; i++) a[i] = b.charCodeAt(i); return a.buffer; }
  function b64(x) { var a = new Uint8Array(x), s = ''; for (var i = 0; i < a.length; i++) s += String.fromCharCode(a[i]); return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); }
  var canKey = !!(window.PublicKeyCredential && navigator.credentials && window.isSecureContext);

  /* everything behind the cover is out of reach: no taps, no focus, nothing for a screen reader */
  function shut(v) { if (!document.body) return; Array.prototype.forEach.call(document.body.children, function (e) { if (e === box || /^(SCRIPT|STYLE|LINK)$/.test(e.tagName)) return; if (v) { if (!e.inert) { e.inert = true; e.setAttribute('data-lock-inert', ''); } } else if (e.hasAttribute('data-lock-inert')) { e.inert = false; e.removeAttribute('data-lock-inert'); } }); }
  var watch = new MutationObserver(function () { if (box) shut(true); });

  function cover() {
    if (box) return;
    put(sessionStorage, OK, null);
    box = document.createElement('div');
    var ts = get(localStorage, 'sl-pf-ts');
    box.id = 'sl-lock'; box.className = 'mx mx-bare' + (root.classList.contains('sl-dark') ? ' dk' : '') + (/^(130|160|200)$/.test(ts || '') ? ' tsx ts' + ts : '');
    box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true'); box.setAttribute('aria-label', 'Swift Lane is hidden'); box.tabIndex = -1;
    box.style.cssText = 'position:fixed;inset:0;z-index:2147483000;height:auto';
    box.innerHTML = '<main class="mx-body"><div style="flex:1"></div><section class="v2-st"><span class="v2-ico"><i class="ic i-shield" aria-hidden="true"></i></span><h2>Swift Lane is hidden</h2><p>Your screens are covered while you are in another app.</p></section>'
      + '<form data-lk-form data-no-discard style="display:contents"><label class="mx-f" data-lk-pw hidden><small>Your password</small><input class="mx-in" type="password" name="password" autocomplete="current-password" style="width:100%"></label>'
      + '<div class="mx-ban bad" role="alert" data-lk-err hidden><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></div>'
      + '<div class="mx-btns"><button type="button" class="go mx-btn" data-lk-key hidden><i class="ic ic-sm i-key" aria-hidden="true"></i>Unlock with fingerprint</button><button type="submit" class="go mx-btn" data-lk-go hidden>Unlock</button><button type="button" class="mx-btn sec" data-lk-use hidden>Use password</button><a class="mx-btn sec" href="logout.php">Sign out</a></div></form><div style="flex:1"></div></main>';
    document.body.appendChild(box); shut(true);
    watch.observe(document.body, { childList: true });
    var $ = function (s) { return box.querySelector(s); }, pw = $('[data-lk-pw]'), key = $('[data-lk-key]'), use = $('[data-lk-use]'), go = $('[data-lk-go]'), busy = false;
    function err(m) { $('[data-lk-err]').hidden = !m; $('[data-lk-err] span').textContent = m || ''; }
    function password(focus) { pw.hidden = go.hidden = false; use.hidden = true; if (!key.hidden) key.className = 'mx-btn sec'; if (focus) $('input').focus(); }
    function wait(b, v) { busy = v; b.disabled = v; b.setAttribute('aria-busy', String(v)); }
    if (canKey && get(localStorage, 'sl.lock.key') === '1') { key.hidden = use.hidden = false; } else password(false);
    use.addEventListener('click', function () { password(true); });
    $('form').addEventListener('submit', function (e) {
      e.preventDefault(); e.stopPropagation(); if (busy) return; if (pw.hidden) { password(true); return; }
      var i = $('input'); if (!i.value) { err('Enter your password'); i.focus(); return; }
      err(''); wait(go, true);
      post({ op: 'password', password: i.value }).then(function (j) { if (j.success) { open(); return; } i.value = ''; err(j.message || 'That did not work. Try again.'); i.focus(); })
        .catch(function (x) { err(navigator.onLine ? (x.message || 'That did not work. Try again.') : 'No connection. Unlocking needs one.'); }).finally(function () { wait(go, false); });
    });
    key.addEventListener('click', function () {
      if (busy) return; err(''); wait(key, true);
      post({ op: 'pk_options' }).then(function (j) {
        if (!j.success) { if (j.none) { put(localStorage, 'sl.lock.key', null); key.hidden = true; } throw new Error(j.message); }
        var o = j.publicKey; o.challenge = buf(o.challenge); o.allowCredentials = o.allowCredentials.map(function (c) { return { type: c.type, id: buf(c.id) }; });
        return navigator.credentials.get({ publicKey: o });
      }).then(function (c) {
        var r = c.response;
        return post({ op: 'pk_verify', data: JSON.stringify({ id: b64(c.rawId), clientDataJSON: b64(r.clientDataJSON), authenticatorData: b64(r.authenticatorData), signature: b64(r.signature) }) });
      }).then(function (j) { if (!j.success) throw new Error(j.message); open(); })
        .catch(function (x) { password(false); err(x && x.name === 'NotAllowedError' ? 'The fingerprint check was cancelled. Try again, or use your password.' : (navigator.onLine ? (x && x.message) || 'That did not work.' : 'No connection. Unlocking needs one.')); }).finally(function () { wait(key, false); });
    });
    box.focus({ preventScroll: true });
  }
  function open() {
    put(sessionStorage, OK, '1'); watch.disconnect(); shut(false);
    if (box) { box.remove(); box = null; }
  }

  /* leaving for another page of the app also reports "hidden": pagehide comes first then, so that is not a lock */
  addEventListener('pagehide', function () { leaving = true; });
  addEventListener('pageshow', function () { leaving = false; if (on() && !opened()) cover(); });
  /* taking a photo or choosing a file opens another app for a moment: covered meanwhile, but not locked for two minutes */
  document.addEventListener('click', function (e) { var f = e.target.closest && e.target.closest('input[type=file],label,[data-camera]'); if (f && (f.type === 'file' || f.querySelector('input[type=file]') || (f.htmlFor && (document.getElementById(f.htmlFor) || {}).type === 'file'))) picking = Date.now(); }, true);
  document.addEventListener('visibilitychange', function () {
    if (!on() || leaving) return;
    if (document.hidden) { if (picking && Date.now() - picking < 5000) { picking = Date.now(); return; } picking = 0; cover(); }
    else if (picking && Date.now() - picking > 120000) { picking = 0; cover(); }
    else picking = 0;
  });
  if (on() && !opened()) cover();

  /* the switch on sessions.php */
  function row() {
    var r = document.querySelector('[data-lock-row]'), b = r && r.querySelector('[data-lock-toggle]'); if (!b) return;
    r.hidden = false;
    function paint() { b.setAttribute('aria-checked', String(on())); b.querySelector('.mx-sw').classList.toggle('on', on()); }
    b.addEventListener('click', function () {
      var v = !on();
      if (v) {
        if (!put(localStorage, ON, '1') || !put(sessionStorage, OK, '1')) { if (window.SL && SL.toast) SL.toast('This browser does not let Swift Lane keep the setting', true); return; }
        /* offer the fingerprint only when this phone and this account have one */
        if (canKey) post({ op: 'pk_options' }).then(function (j) { put(localStorage, 'sl.lock.key', j.success ? '1' : null); }).catch(function () {});
      } else { put(localStorage, ON, null); put(localStorage, 'sl.lock.key', null); }
      paint(); if (window.SL && SL.toast) SL.toast(v ? 'Privacy lock is on for this phone' : 'Privacy lock is off');
    });
    paint();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', row); else row();
  window.slPrivacyLock = { on: on, cover: cover };
})();
