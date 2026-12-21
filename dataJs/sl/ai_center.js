/* AI centre: settings, test, models, knowledge and page ideas via ajax/ai_assistant/settings_ajax.php ({ok, error}). */
(function () {
  'use strict';
  var url = 'ajax/ai_assistant/settings_ajax.php';
  function post(data) { return SL.post(url, data).then(function (j) { j.success = j.ok === true; if (!j.success) j.message = j.error || j.message || 'Failed'; return j; }); }
  function done(j, okMsg) { SL.toast(j.success ? (j.message || okMsg) : j.message, !j.success); if (j.success && okMsg) setTimeout(function () { location.reload(); }, 400); }
  var f = document.getElementById('aic-form'), out = document.getElementById('aic-out');
  if (f) {
    var model = f.elements.namedItem('model'), hint = document.getElementById('aic-model-hint'), remembered = {};
    var picker = document.querySelector('.aic-mp'), qIn = document.getElementById('aic-model-q'), tierBox = document.getElementById('aic-tier'), info = document.getElementById('aic-model-info');
    var presets = {}; try { presets = JSON.parse(picker.getAttribute('data-presets') || '{}'); } catch (e) {}
    var loaded = {}, state = { list: [], q: '', tier: '' };
    var BADGE = { recommended: '★ Recommended', best: 'Best', value: 'Best value', freebest: 'Best free' };
    function badgeText(m) { return (m.badges || []).map(function (b) { return BADGE[b] || b; }).join(' · '); }
    function label(m) {
      var b = badgeText(m), parts = [];
      if (b) parts.push(b + ' ·');
      parts.push(m.name && m.name !== m.id ? m.name : m.id);
      if (m.tier === 'free') parts.push('— Free');
      if (m.tools === false) parts.push('(no lookups)');
      return parts.join(' ');
    }
    function matches(m) {
      if (state.tier && m.tier !== state.tier) return false;
      if (!state.q) return true;
      var hay = (m.id + ' ' + (m.name || '') + ' ' + badgeText(m) + ' ' + (m.tier || '')).toLowerCase();
      return state.q.split(/\s+/).every(function (w) { return hay.indexOf(w) !== -1; });
    }
    function render() {
      var current = model.value, frag = document.createDocumentFragment(), seen = {}, shown = 0;
      var groups = [['Recommended for ' + (window.SL_KING || 'Mr. GEE'), function (m) { return (m.badges || []).length > 0; }]];
      if (state.list.some(function (m) { return m.tier; })) { groups.push(['Free models', function (m) { return m.tier === 'free'; }]); groups.push(['Paid models', function (m) { return m.tier === 'paid'; }]); }
      else groups.push(['All models', function () { return true; }]);
      groups.forEach(function (g) {
        var og = document.createElement('optgroup'); og.label = g[0];
        state.list.forEach(function (m) {
          if (seen[m.id] || !g[1](m) || !matches(m)) return;
          seen[m.id] = true; shown++;
          var o = new Option(label(m), m.id); o.title = m.id + (m.price ? ' · ' + m.price : ''); og.appendChild(o);
        });
        if (og.children.length) frag.appendChild(og);
      });
      if (current && !seen[current]) { var keep = state.list.filter(function (m) { return m.id === current; })[0]; frag.insertBefore(new Option(keep ? label(keep) : current + ' (saved)', current), frag.firstChild); }
      model.replaceChildren(frag);
      if (current) model.value = current;
      var total = state.list.length, free = state.list.filter(function (m) { return m.tier === 'free'; }).length;
      if (qIn) qIn.placeholder = 'Search ' + total + ' models';
      if (tierBox) tierBox.querySelectorAll('button').forEach(function (b) { var t = b.getAttribute('data-tier'); b.textContent = (t === 'free' ? 'Free' : t === 'paid' ? 'Paid' : 'All') + ' ' + (t === 'free' ? free : t === 'paid' ? total - free : total); });
      if (state.q || state.tier) hint.textContent = shown ? shown + ' of ' + total + ' models match. Open the Model list to choose.' : 'No model matches. Clear the search to see all ' + total + '.';
      else if (total) hint.textContent = total + ' models' + (free ? ' · ' + free + ' free · ' + (total - free) + ' paid' : '') + '. Search above or open the list to choose.';
      describe();
    }
    function describe() {
      var m = state.list.filter(function (x) { return x.id === model.value; })[0];
      if (!info) return;
      if (!m) { info.textContent = model.value ? model.value : ''; return; }
      var bits = [m.id];
      if (badgeText(m)) bits.push(badgeText(m));
      if (m.price) bits.push(m.price);
      if (m.ctx) bits.push((m.ctx >= 1e6 ? (Math.round(m.ctx / 1e5) / 10) + 'M' : Math.round(m.ctx / 1000) + 'k') + ' context');
      bits.push(m.tools === false ? 'cannot look up data (no tool support)' : 'can look up data');
      info.textContent = bits.join(' · ');
      info.classList.toggle('warn', m.tools === false);
    }
    function fillModels(models, current) {
      var seen = {};
      state.list = (models || []).map(function (m) { return typeof m === 'string' ? { id: m, name: m } : m; }).filter(function (m) { if (!m.id || seen[m.id]) return false; seen[m.id] = true; return true; });
      if (current) { if (!seen[current]) model.replaceChildren(new Option(current + ' (saved)', current)); model.value = current; }
      render();
    }
    function setTierUi(p) { if (tierBox) { tierBox.hidden = p !== 'openrouter'; state.tier = ''; tierBox.querySelectorAll('button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-tier') === ''); }); } }
    if (qIn) qIn.addEventListener('input', function () { state.q = qIn.value.trim().toLowerCase(); render(); });
    if (qIn) qIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var first = model.querySelector('option'); if (first) { model.value = first.value; describe(); model.focus(); } } });
    if (tierBox) tierBox.addEventListener('click', function (e) { var b = e.target.closest('[data-tier]'); if (!b) return; state.tier = b.getAttribute('data-tier'); tierBox.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); }); render(); });
    model.addEventListener('change', describe);
    function hasKey(p) { var k = f.elements.namedItem('key_' + p); return !!(k && k.value.trim()); }
    function loadModels(auto) {
      var button = document.getElementById('aic-models-btn'), provider = f.provider.value, current = model.value;
      if (loaded[provider]) { fillModels(loaded[provider], current); return; }
      button.disabled = true; button.textContent = 'Loading…'; hint.textContent = 'Loading every model from ' + provider + '…';
      var fd = new FormData(f); fd.set('action', 'models');
      post(fd).then(function (j) {
        if (f.provider.value !== provider) return;
        if (!j.success) { if (!auto) { out.textContent = j.message; out.style.color = 'var(--red-ink)'; } hint.textContent = auto ? 'Showing the suggested models. Press Load models for the full list.' : 'Your current model is unchanged.'; return; }
        if (!Array.isArray(j.models) || !j.models.length) { hint.textContent = 'No models returned. Your current selection is unchanged.'; return; }
        loaded[provider] = j.models;
        fillModels(j.models, model.value || current);
        hint.textContent = j.models.length + ' models' + (j.paid !== null && j.paid !== undefined ? ' · ' + j.free + ' free · ' + j.paid + ' paid' : '') + '. Search above or open the list to choose.';
        if (!auto) { out.textContent = 'Models loaded'; out.style.color = 'var(--green-ink)'; }
      }).catch(function () { if (f.provider.value === provider && !auto) { out.textContent = 'Could not load models. Try again.'; out.style.color = 'var(--red-ink)'; }
      }).finally(function () { button.disabled = false; button.textContent = 'Load models'; if (/^Loading every model/.test(hint.textContent)) hint.textContent = 'Your current model is unchanged. Try loading again.'; });
    }
    f.addEventListener('submit', function (e) { e.preventDefault(); var fd = new FormData(f); fd.set('action', 'save'); post(fd).then(function (j) { done(j, 'Saved'); }); });
    document.querySelectorAll('[data-prov]').forEach(function (b) {
      b.addEventListener('click', function () {
        var p = b.getAttribute('data-prov'); remembered[f.provider.value] = model.value; f.provider.value = p;
        if (qIn) { qIn.value = ''; state.q = ''; }
        setTierUi(p);
        model.replaceChildren();
        var btnPresets = {}; try { btnPresets = JSON.parse(b.getAttribute('data-models') || '{}'); } catch (e) {}
        fillModels(loaded[p] || presets[p] || Object.keys(btnPresets).map(function (id) { return { id: id, name: btnPresets[id] }; }), remembered[p]);
        hint.textContent = 'Choose a model, or load the full list from your provider.'; out.textContent = '';
        document.querySelectorAll('[data-prov]').forEach(function (x) { x.classList.toggle('on', x === b); });
        document.querySelectorAll('[data-key-for]').forEach(function (x) { var l = x.querySelector('.sl-lab'); if (l) l.textContent = l.textContent.replace(/ · main$/, '') + (x.getAttribute('data-key-for') === p ? ' · main' : ''); });
        if (!loaded[p] && hasKey(p)) loadModels(true);
      });
    });
    document.getElementById('aic-test').addEventListener('click', function () {
      out.textContent = 'Testing…';
      var fd = new FormData(f); fd.set('action', 'test');
      post(fd).then(function (j) { out.textContent = j.success ? j.message : j.message; out.style.color = j.success ? 'var(--green-ink)' : 'var(--red-ink)'; });
    });
    document.getElementById('aic-models-btn').addEventListener('click', function () { loaded[f.provider.value] = null; loadModels(false); });
    fillModels(presets[f.provider.value] || [], model.value);
    if (hasKey(f.provider.value)) loadModels(true);
    /* Models for each job: the model box is used only when the job has its own provider */
    var provNames = {}; document.querySelectorAll('[data-prov]').forEach(function (b) { provNames[b.getAttribute('data-prov')] = b.textContent.trim(); });
    var provDefault = {}; Object.keys(presets).forEach(function (p) { provDefault[p] = (presets[p][0] || {}).id || ''; });
    function routeSync(row, changed) {
      var sel = row.querySelector('[data-route-prov]'), inp = row.querySelector('input'), hint = row.querySelector('[data-route-hint]'), p = sel.value;
      inp.disabled = !p;
      if (changed) inp.value = p ? (provDefault[p] || '') : '';
      inp.placeholder = p ? (provDefault[p] || 'model name') : model.value;
      var noKey = p && !hasKey(p);
      hint.classList.toggle('warn', !!noKey);
      hint.textContent = !p ? 'Uses the main model (' + model.value + ').' : noKey ? 'No ' + (provNames[p] || p) + ' key saved above: using the main model until it is added.' : 'Type a model name or pick one.';
    }
    document.querySelectorAll('[data-route]').forEach(function (row) {
      row.querySelector('[data-route-prov]').addEventListener('change', function () { routeSync(row, true); });
      routeSync(row, false);
    });
    f.addEventListener('input', function (e) { if (e.target.name && e.target.name.indexOf('key_') === 0) document.querySelectorAll('[data-route]').forEach(function (r) { routeSync(r, false); }); });
    /* Compare voices: the same words from ElevenLabs and from OpenAI, timed, with the form's choices before saving */
    var cmpAudio = null, cmpCtl = null;
    function cmpStop() { if (cmpCtl) try { cmpCtl.abort(); } catch (e) {} cmpCtl = null; if (cmpAudio) { cmpAudio.pause(); cmpAudio = null; } document.querySelectorAll('.aic-cmp-row').forEach(function (r) { r.classList.remove('playing'); r.querySelector('[data-cmp-play] span').textContent = 'Hear ' + (r.getAttribute('data-cmp') === 'elevenlabs' ? 'ElevenLabs' : 'OpenAI'); }); }
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-cmp-play]'); if (!b) return;
      var row = b.closest('.aic-cmp-row'), eng = b.getAttribute('data-cmp-play'), out = row.querySelector('[data-cmp-out]');
      if (row.classList.contains('playing')) { cmpStop(); return; }
      cmpStop(); row.classList.add('playing'); b.querySelector('span').textContent = 'Stop';
      cmpAudio = new Audio(); cmpAudio.play().catch(function () {}); // allowed to play: started in this tap
      var fd = new FormData(f); fd.set('action', 'voice_test'); fd.set('engine', eng); fd.set('text', document.getElementById('aic-cmp-text').value); fd.set('voice_name', document.getElementById('aic-cmp-voice').value);
      var tok = document.querySelector('meta[name="csrf-token"]'); if (tok) fd.set('csrf_token', tok.content);
      var t0 = performance.now(), first = 0, parts = [], a = cmpAudio; cmpCtl = new AbortController();
      out.className = 'sm mut'; out.textContent = 'Asking ' + (eng === 'elevenlabs' ? 'ElevenLabs' : 'OpenAI') + '…';
      fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', signal: cmpCtl.signal, headers: { 'X-CSRF-Token': tok ? tok.content : '', 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) {
        if (!/audio/.test(r.headers.get('Content-Type') || '')) return r.json().then(function (j) { throw new Error(j.error || 'The voice service did not answer.'); });
        var rd = r.body.getReader();
        return (function pump() { return rd.read().then(function (x) { if (x.done) return; if (!first) first = performance.now(); parts.push(x.value); return pump(); }); })();
      }).then(function () {
        if (a !== cmpAudio) return;
        var all = performance.now();
        a.src = URL.createObjectURL(new Blob(parts, { type: 'audio/mpeg' }));
        a.onended = function () { if (a === cmpAudio) cmpStop(); };
        return a.play().then(function () {
          out.className = 'sm ok';
          out.textContent = 'First sound after ' + ((first - t0) / 1000).toFixed(1) + ' s (what people wait for in a conversation) · whole answer ready after ' + ((all - t0) / 1000).toFixed(1) + ' s · ' + Math.round(a.duration || 0) + ' s long.';
        });
      }).catch(function (err) { if (err && err.name === 'AbortError') return; out.className = 'sm bad'; out.textContent = (err && err.message) || 'Could not play it.'; cmpStop(); });
    });
    /* ElevenLabs: list the voices in the account, so a voice can be picked by name */
    var elBtn = document.getElementById('aic-el-load'), elOut = document.getElementById('aic-el-out'), elList = document.getElementById('aic-el-voices');
    if (elBtn) elBtn.addEventListener('click', function () {
      elBtn.disabled = true; elOut.textContent = 'Loading your voices…';
      post({ action: 'el_voices', key_elevenlabs: (f.elements.namedItem('key_elevenlabs') || {}).value || '' }).then(function (j) {
        if (!j.success) { elOut.textContent = j.message; return; }
        elList.replaceChildren();
        j.voices.forEach(function (v) { var o = document.createElement('option'); o.value = v.id; o.textContent = v.name + (v.gender ? ' · ' + v.gender : '') + (v.accent ? ' · ' + v.accent : '') + (v.about ? ' · ' + v.about : ''); elList.appendChild(o); });
        elOut.textContent = j.voices.length + ' voices loaded. Click a voice box above to pick one by name' + (j.voices.some(function (v) { return /afric|ghana|nigeria/i.test(v.accent); }) ? ' (African accents are listed first).' : '. None has an African accent yet: add one from the ElevenLabs Voice Library.');
      }).finally(function () { elBtn.disabled = false; });
    });
  }
  document.addEventListener('submit', function (e) {
    var k = e.target.closest('[data-aic-form]'); if (!k) return;
    e.preventDefault(); var fd = new FormData(k); fd.set('action', k.getAttribute('data-aic-form')); post(fd).then(function (j) { done(j, 'Saved'); });
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-aic]'); if (!b || b.disabled) return;
    var data = { action: b.getAttribute('data-aic') };
    Array.prototype.forEach.call(b.attributes, function (a) { if (a.name.indexOf('data-p-') === 0) data[a.name.slice(7)] = a.value; });
    b.classList.add('loading'); post(data).then(function (j) { done(j, data.action === 'analyse' ? (j.added || 0) + ' ideas added' : 'Done'); }).finally(function () { b.classList.remove('loading'); });
  });
  document.addEventListener('change', function (e) {
    var s = e.target.closest('[data-aic-idea]'); if (!s) return;
    post({ action: 'idea_status', id: s.getAttribute('data-aic-idea'), status: s.value }).then(function (j) { SL.toast(j.success ? 'Saved' : j.message, !j.success); });
  });
})();

/* Sections as tabs (views/sl/pages/AiCenter.php): one at a time, remembered in the address (#settings, #knowledge, …). */
(function () {
  var bar = document.querySelector('[data-aic-tabs]'); if (!bar) return;
  var tabs = Array.prototype.slice.call(bar.querySelectorAll('[data-aic-tab]')), panels = Array.prototype.slice.call(document.querySelectorAll('[data-aic-panel]'));
  var names = tabs.map(function (t) { return t.getAttribute('data-aic-tab'); });
  function show(n, push) {
    if (names.indexOf(n) === -1) n = 'overview';
    tabs.forEach(function (t) { var on = t.getAttribute('data-aic-tab') === n; t.classList.toggle('on', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); t.tabIndex = on ? 0 : -1; });
    panels.forEach(function (p) { p.hidden = p.getAttribute('data-aic-panel') !== n; });
    if (push) history.replaceState(null, '', '#' + n);
  }
  bar.addEventListener('click', function (e) { var t = e.target.closest('[data-aic-tab]'); if (t) show(t.getAttribute('data-aic-tab'), true); });
  bar.addEventListener('keydown', function (e) { var i = tabs.indexOf(document.activeElement); if (i < 0 || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) return; e.preventDefault(); var n = tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length]; n.focus(); show(n.getAttribute('data-aic-tab'), true); });
  document.addEventListener('click', function (e) { var g = e.target.closest('[data-aic-go]'); if (g) { e.preventDefault(); show(g.getAttribute('data-aic-go'), true); bar.scrollIntoView({ block: 'start', behavior: 'smooth' }); } });
  addEventListener('hashchange', function () { show(location.hash.slice(1)); });
  var h = location.hash.slice(1); show(h === 'questions-ov' ? 'questions' : h);
})();
