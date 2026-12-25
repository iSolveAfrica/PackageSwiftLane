(async function () {
  'use strict';
  const meta = document.querySelector('meta[name="swiftlane-pwa"]');
  if (!meta) return;
  const role = meta.content, root = new URL(meta.dataset.root, location.origin), scope = new URL(meta.dataset.scope, location.origin);
  const inside = meta.dataset.context === 'app';
  const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  let framed = false; try { framed = window.top !== window.self; } catch (e) { framed = true; }
  // inside the PC app window (views/sl/inc/app_frame.php) the page is phone-width but on a computer: no app redirect, no install screen
  const phone = !framed && matchMedia('(max-width:767px), (max-height:500px) and (max-width:950px) and (pointer:coarse)').matches;
  const name = meta.dataset.name || (role === 'rider' ? 'Swift Lane Rider' : (role === 'staff' ? 'Swift Lane Staff' : 'Swift Lane'));
  const force = meta.dataset.force === '1';
  const home = role === 'rider' ? 'driver_app.php' : 'index.php';
  const entry = new URL('app.php/' + home, scope);
  async function supportsAppRoutes() {
    try { const response = await fetch(new URL('app.php/pwa-check.php', scope), { cache: 'no-store' }); const result = await response.json(); return response.ok && result.routing === true && result.role === role; }
    catch (e) { return false; }
  }
  // Signed-in phone browsers enter the correct app, preserving the current page/query.
  // Auth pages have no mobile role until login; print documents remain outside it.
  if (!inside && phone && document.body.dataset.mobileRole === role && !/^print_|^download/.test(location.pathname.split('/').pop())) {
    const page = location.pathname.slice(root.pathname.length);
    if (/^[a-z0-9_-]+\.php$/i.test(page) && await supportsAppRoutes()) {
      // next time the server goes there itself (sl_appRoute in helpers/sl_mobile.php), without loading this page first
      document.cookie = 'sl_approute=' + role + ';path=/;max-age=86400;SameSite=Lax' + (location.protocol === 'https:' ? ';Secure' : '');
      location.replace(new URL('app.php/' + (role === 'rider' && page === 'index.php' ? home : page) + location.search + location.hash, scope));
      return;
    }
  }
  if (inside) {
    document.body.dataset.pwaApp = role;
    document.body.classList.toggle('sl-installed', standalone);
  }
  let promptEvent, registration, askedToUpdate = false;
  const installButtons = () => document.querySelectorAll('[data-pwa-install]');
  function refreshInstall() {
    installButtons().forEach(button => { button.hidden = standalone; button.textContent = inside ? 'Install ' + name : 'Open ' + name + ' app'; });
  }
  refreshInstall();
  addEventListener('beforeinstallprompt', event => { if (!inside) return; event.preventDefault(); promptEvent = event; refreshInstall(); gateReady(); });
  addEventListener('appinstalled', () => { promptEvent = null; remember('installed', '1'); installButtons().forEach(button => { button.hidden = true; }); gateInstalled(); });

  /* ---------- install screen on phones ----------
   * A phone browser that is not running the installed app gets a full-screen "install the app" screen
   * (Settings > Modules > Install the phone app; off = a slim banner instead). Android / Chrome / Edge /
   * Samsung use the browser's own install prompt; iPhone shows the Share > Add to Home Screen steps.
   * A browser cannot be forced to install, so "Continue in the browser" is always available and
   * holds the screen back for 6 hours; the screen comes back until the app is installed. */
  function remember(k, v) { try { localStorage.setItem('slpwa.' + role + '.' + k, v); } catch (e) {} }
  function recall(k) { try { return localStorage.getItem('slpwa.' + role + '.' + k); } catch (e) { return null; } }
  if (standalone) remember('installed', '1');
  const ua = navigator.userAgent;
  const isIOS = /iPhone|iPad|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  const iosSafari = isIOS && /Safari/.test(ua) && !/CriOS|FxiOS|EdgiOS|OPiOS|GSA|FBAN|FBAV|Instagram|Line\//.test(ua);
  const inAppBrowser = /FBAN|FBAV|Instagram|Line\/|WhatsApp|Snapchat|TikTok/.test(ua);
  const ipad = isIOS && (/iPad/.test(ua) || navigator.platform === 'MacIntel');
  let plan = {}; try { plan = JSON.parse(meta.dataset.install || '{}') || {}; } catch (e) { plan = {}; }
  const browserName = meta.dataset.browserName || '';
  const deviceName = isIOS ? (ipad ? 'iPad' : 'iPhone') : (meta.dataset.device || 'phone');
  function esc(t) { return String(t).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c])); }
  let gate = null, previousFocus = null;
  function dismissGate() {
    remember('snooze', String(Date.now() + 6 * 3600e3));
    closeGate();
    const back = previousFocus?.isConnected && previousFocus !== document.body
      ? previousFocus : document.querySelector('[data-pwa-install]:not([hidden]), main input:not([type="hidden"])');
    back?.focus();
    previousFocus = null;
  }
  function gateKeys(event) {
    if (event.key === 'Escape') {
      event.preventDefault();
      dismissGate();
    } else if (event.key === 'Tab') {
      const buttons = [...gate.querySelectorAll('button:enabled, a[href]')].filter(el => el.getClientRects().length);
      const first = buttons[0], last = buttons[buttons.length - 1];
      if (first && (!gate.contains(document.activeElement) || document.activeElement === (event.shiftKey ? first : last))) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
      }
    }
  }
  function el(tag, cls, text) { const n = document.createElement(tag); if (cls) n.className = cls; if (text != null) n.textContent = text; return n; }
  function shareIcon() { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M8 7l4-4 4 4"/><path d="M6 11H5a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-8a1 1 0 0 0-1-1h-1"/></svg>'; }
  function plusIcon() { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="M12 8v8M8 12h8"/></svg>'; }
  function dotsIcon() { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>'; }
  function steps(list) {
    const ol = el('ol', 'pwa-gate-steps');
    list.forEach((s, i) => { const li = el('li'); li.innerHTML = '<span class="pwa-gate-n">' + (i + 1) + '</span><span class="pwa-gate-st">' + s + '</span>'; ol.append(li); });
    return ol;
  }
  function gateReady() {
    if (!gate) return;
    const b = gate.querySelector('[data-gate-install]'); if (b) { b.hidden = false; b.disabled = false; b.querySelector('span').textContent = 'Install the app'; }
    const help = gate.querySelector('[data-gate-help]'); if (help) help.hidden = true;
  }
  function gateInstalled() {
    if (!gate) return;
    gate.querySelector('.pwa-gate-body').innerHTML = '<div class="pwa-gate-done"><span class="pwa-gate-tick" aria-hidden="true">✓</span><h2>Installed</h2><p>Open ' + name.replace(/</g, '&lt;') + ' from your home screen. You can close this browser tab.</p></div>';
    setTimeout(closeGate, 4000);
  }
  function closeGate() { if (!gate) return; document.removeEventListener('keydown', gateKeys); gate.remove(); gate = null; document.documentElement.classList.remove('pwa-gated'); }
  function openGate() {
    if (gate || document.getElementById('pwa-gate')) return;
    previousFocus = document.activeElement;
    document.addEventListener('keydown', gateKeys);
    gate = el('div', 'pwa-gate'); gate.id = 'pwa-gate'; gate.setAttribute('role', 'dialog'); gate.setAttribute('aria-modal', 'true'); gate.setAttribute('aria-labelledby', 'pwa-gate-title');
    const body = el('div', 'pwa-gate-body');
    const icon = el('img', 'pwa-gate-icon'); icon.src = meta.dataset.icon || ''; icon.alt = ''; icon.width = 88; icon.height = 88;
    const eb = el('span', 'pwa-gate-eb', 'Get the app');
    const h = el('h2', null, 'Install ' + name + ' on your ' + (/^(Android|This)/.test(deviceName) ? 'phone' : deviceName)); h.id = 'pwa-gate-title';
    body.append(icon, eb, h);
    // Steps for this exact browser come from the server (helpers/sl_device.php); the browser corrects the one
    // thing a User-Agent hides: an iPad that says it is a Mac.
    const copyLink = label => {
      const copy = el('button', 'pwa-gate-btn sec'); copy.type = 'button'; copy.innerHTML = '<span></span>'; copy.querySelector('span').textContent = label;
      copy.addEventListener('click', async () => { try { await navigator.clipboard.writeText(location.href); copy.querySelector('span').textContent = 'Link copied. Paste it in ' + (plan.open || plan.fallback || 'your browser'); } catch (e) { copy.querySelector('span').textContent = location.href; } });
      return copy;
    };
    const stepHtml = text => esc(text).replace(/\bShare\b/, 'Share ' + shareIcon()).replace(/Add to Home Screen/i, m => '<b>' + m + '</b> ' + plusIcon()).replace(/(Install app|Add to Home screen|Add to phone|Add to Dock|Open in (?:Safari|Chrome|browser)|Install)(?![^<]*>)/g, '<b>$1</b>');
    if (plan.way === 'leave') {
      body.append(el('p', 'pwa-gate-note', 'This page is open inside ' + (browserName && browserName !== 'your browser' ? browserName.replace(/ browser$/, '') : 'another app') + ', which cannot install apps.'));
      body.append(steps(plan.steps.map(stepHtml)), copyLink('Copy link to open in ' + (plan.open || 'your browser')));
    } else if (isIOS) {
      const list = iosSafari ? ['Tap Share in the bar ' + (ipad ? 'at the top' : 'at the bottom'), 'Scroll down and choose Add to Home Screen', 'Tap Add. The app appears on your home screen'] : (plan.way === 'share' ? plan.steps : ['Tap Share, at the top right next to the address', 'Choose Add to Home Screen', 'Tap Add. If you do not see it, open this page in Safari']);
      body.append(steps(list.map(stepHtml)));
      if (iosSafari && !ipad) body.append(el('div', 'pwa-gate-arrow'));
      if (!iosSafari) body.append(copyLink('Copy link to open in Safari'));
    } else {
      const b = el('button', 'pwa-gate-btn'); b.type = 'button'; b.dataset.gateInstall = '1'; b.innerHTML = '<span>' + (promptEvent ? 'Install the app' : 'Preparing install…') + '</span>'; b.disabled = !promptEvent;
      b.addEventListener('click', async () => { if (!promptEvent) return; const pending = promptEvent; promptEvent = null; await pending.prompt(); const r = await pending.userChoice; if (r && r.outcome === 'accepted') { remember('installed', '1'); gateInstalled(); } else { b.querySelector('span').textContent = 'Install the app'; } });
      const help = el('div', 'pwa-gate-help'); help.dataset.gateHelp = '1'; help.hidden = !!promptEvent;
      const list = plan.steps && plan.steps.length ? plan.steps : ['Open the browser menu', 'Choose Install app or Add to Home screen', 'Confirm Install'];
      help.append(el('p', 'pwa-gate-note', 'Install it from the ' + (browserName && browserName !== 'your browser' ? browserName : 'browser') + ' menu:'));
      help.append(steps(list.map(stepHtml)));
      if (plan.open) help.append(copyLink('Copy link to open in ' + plan.open));
      body.append(b, help);
      // Browsers that never show their own install dialog go straight to the menu steps.
      if (plan.way !== 'prompt') { help.hidden = false; b.hidden = true; } else setTimeout(() => { if (!promptEvent && help) { help.hidden = false; b.hidden = true; } }, 2500);
    }
    const later = el('button', 'pwa-gate-later', 'Continue in the browser for now'); later.type = 'button';
    later.addEventListener('click', dismissGate);
    body.append(later);
    gate.append(body); document.body.append(gate); document.documentElement.classList.add('pwa-gated');
    later.focus();
  }
  function bannerOpen(installed) {
    if (document.getElementById('pwa-banner')) return;
    const b = el('div', 'pwa-banner'); b.id = 'pwa-banner';
    b.innerHTML = '<img alt="" width="36" height="36"><span class="grow"><b></b><small></small></span><button type="button" class="pwa-banner-go">Install</button><button type="button" class="pwa-banner-x" aria-label="Not now">×</button>';
    b.querySelector('img').src = meta.dataset.icon || ''; b.querySelector('b').textContent = name;
    if (installed) { b.querySelector('small').textContent = 'Installed: open it from your home screen'; b.querySelector('.pwa-banner-go').remove(); }
    else b.querySelector('.pwa-banner-go').addEventListener('click', () => { b.remove(); openGate(); });
    b.querySelector('.pwa-banner-x').addEventListener('click', () => { remember('snooze', String(Date.now() + 24 * 3600e3)); b.remove(); });
    document.body.append(b);
  }
  if (inside && phone && !standalone) {
    const snoozed = +(recall('snooze') || 0) > Date.now();
    const installed = recall('installed') === '1';
    if (!snoozed) {
      if (installed) bannerOpen(true); // installed earlier: remind them the app is on the home screen, never block
      else if (force) openGate();
      else bannerOpen();
    }
  }
  document.addEventListener('click', async event => {
    const install = event.target.closest('[data-pwa-install]');
    if (install) {
      if (!inside) { if (await supportsAppRoutes()) location.href = entry.href; else if (window.SL) SL.toast('The installed app is not available on this server yet. You can keep using the website.', true); return; }
      if (promptEvent) {
        const pending = promptEvent; promptEvent = null;
        await pending.prompt(); await pending.userChoice; return;
      }
      showInstallInstructions();
    }
    const update = event.target.closest('[data-pwa-update]');
    if (update && registration && registration.waiting) {
      if (document.querySelector('[aria-busy="true"]')) { window.SL && SL.toast('Finish the current action before updating.'); return; }
      // An explicit update click protects unsent forms; never reload while the user is working.
      const go = () => { if (registration && registration.waiting) { askedToUpdate = true; registration.waiting.postMessage({ type: 'APPLY_UPDATE' }); } };
      if (window.SL && SL.ask) SL.ask('Update the app now? Save or finish any form first.', 'Update', go, true); else go();
    }
  });
  function showInstallInstructions() {
    const existing = document.getElementById('pwa-install-dialog');
    if (existing) { existing.hidden = false; document.body.style.overflow = 'hidden'; return; }
    const wrapper = document.createElement('div'); wrapper.className = 'sl-dialog'; wrapper.id = 'pwa-install-dialog';
    const panel = document.createElement('section'); panel.className = 'sl-card sl-modal'; panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-modal', 'true'); panel.setAttribute('aria-labelledby', 'pwa-install-title');
    const title = document.createElement('h2'); title.id = 'pwa-install-title'; title.className = 'sl-ct'; title.textContent = 'Keep ' + name + ' on your home screen';
    const text = document.createElement('p');
    const list = plan.steps && plan.steps.length ? plan.steps : (isIOS ? ['Tap Share', 'Choose Add to Home Screen', 'Tap Add'] : ['Open your browser menu', 'Choose Install app or Add to Home screen']);
    text.textContent = (plan.way === 'leave' ? 'This page is open inside another app. ' : (browserName && browserName !== 'your browser' ? 'In ' + browserName + ': ' : '')) + list.join('. ') + '.';
    const close = document.createElement('button'); close.type = 'button'; close.className = 'sl-btn'; close.textContent = 'Got it'; close.dataset.slClose = 'pwa-install-dialog';
    close.addEventListener('click', () => { wrapper.hidden = true; });
    document.body.style.overflow = 'hidden';
    panel.append(title, text, close); wrapper.append(panel); wrapper.hidden = true; document.body.append(wrapper); wrapper.hidden = false;
    const previous = document.activeElement;
    requestAnimationFrame(() => close.focus());
    // Shared runtime handles Escape; restore focus for either dismissal path.
    new MutationObserver(() => { if (wrapper.hidden) { document.body.style.overflow = ''; if (previous && previous.isConnected) previous.focus(); } }).observe(wrapper, { attributes: true, attributeFilter: ['hidden'] });
  }
  if (inside && 'serviceWorker' in navigator && isSecureContext) {
    navigator.serviceWorker.register(new URL('sw.js', scope), { scope: scope.pathname, updateViaCache: 'none' }).then(reg => {
      registration = reg;
      function updateReady() { document.querySelectorAll('[data-pwa-update]').forEach(button => { button.hidden = !reg.waiting; }); }
      updateReady();
      reg.addEventListener('updatefound', () => {
        const installing = reg.installing;
        if (installing) installing.addEventListener('statechange', () => { if (installing.state === 'installed') updateReady(); });
      });
      navigator.serviceWorker.addEventListener('controllerchange', () => { if (askedToUpdate) location.reload(); });
      // Existing registrations update on app launch. No polling while the rider is using a form.
    }).catch(() => { /* The online app remains usable if the browser blocks installation. */ });
  }
  if (inside) {
    // Inside the app every page has <base href=".../app.php/">, which would send "#section" links to the app root.
    // Keep them on the current page.
    document.addEventListener('click', event => {
      const a = event.target.closest && event.target.closest('a[href^="#"]');
      if (!a || event.defaultPrevented || a.hasAttribute('data-sl-open') || a.getAttribute('href') === '#') return;
      event.preventDefault();
      const id = decodeURIComponent(a.getAttribute('href').slice(1));
      history.pushState(null, '', location.pathname + location.search + '#' + id);
      const target = document.getElementById(id) || document.querySelector('[name="' + CSS.escape(id) + '"]');
      if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      dispatchEvent(new HashChangeEvent('hashchange'));
    });
    // Same-origin apps share the site's session. Revalidate history restores after account changes.
    addEventListener('pagehide', () => {
      document.querySelectorAll('input[type="password"],input[name="code"],input[type="file"]').forEach(input => { input.value = ''; });
      const cover = document.createElement('div'); cover.className = 'sl-session-cover'; cover.textContent = 'Opening ' + name + '…'; cover.id = 'pwa-session-cover'; document.body.append(cover);
    });
    addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
    document.querySelectorAll('[data-pwa-back]').forEach(button => button.addEventListener('click', () => {
      const referrer = document.referrer;
      if (referrer && new URL(referrer).origin === location.origin && new URL(referrer).pathname.startsWith(scope.pathname)) history.back();
      else location.href = entry.href;
    }));
  }
})();
