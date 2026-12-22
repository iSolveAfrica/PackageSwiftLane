/* Photo and name (my_photo.php): upload the picked photo to the profile page's endpoint, save the icon when picked. */
(function () {
  'use strict';
  var SL = window.SL, form = document.getElementById('jp-photo'), face = document.querySelector('[data-jp-face]');
  if (!form || !SL) return;
  var busy = false;
  document.addEventListener('change', function (e) {
    var row = e.target.closest('[data-jp-pick]');
    if (row) {
      var f = e.target.files && e.target.files[0]; if (!f || busy) return;
      if (!/^image\//.test(f.type)) { SL.toast('Pick a photo', true); e.target.value = ''; return; }
      if (f.size > 5 * 1024 * 1024) { SL.toast('The photo must be under 5 MB', true); e.target.value = ''; return; }
      var data = new FormData(form); data.append('avatar', f, f.name || 'photo.jpg');
      busy = true; row.setAttribute('aria-busy', 'true'); SL.toast('Uploading your photo');
      SL.post(form.getAttribute('action'), data).then(function (j) {
        var ok = j.success === true || j.status === 'success';
        SL.toast(j.message || (ok ? 'Photo updated' : 'The photo was not saved'), !ok);
        if (ok) setTimeout(function () { location.reload(); }, 500);
      }).catch(function (x) { SL.toast(x.message || 'No connection. The photo was not saved.', true); })
        .finally(function () { busy = false; row.removeAttribute('aria-busy'); e.target.value = ''; });
      return;
    }
    if (e.target.name === 'jp-icon') {
      var pick = e.target, all = document.querySelectorAll('[name="jp-icon"]'), was = pick.closest('[role="radiogroup"]').getAttribute('data-was') || '';
      SL.post('ajax/sl/profile_studio_ajax.php', { op: 'icon', style: pick.value }).then(function (j) {
        SL.toast(j.message || 'Saved', !j.success);
        if (!j.success) { all.forEach(function (r) { r.checked = r.value === was; }); return; }
        pick.closest('[role="radiogroup"]').setAttribute('data-was', pick.value);
        var n = document.querySelector('[data-jp-iconname]'); if (n) n.textContent = pick.getAttribute('aria-label');
        if (face && !face.hasAttribute('data-photo')) face.innerHTML = pick.parentNode.querySelector('.v2-av').outerHTML;
      }).catch(function (x) { SL.toast(x.message || 'Not saved', true); all.forEach(function (r) { r.checked = r.value === was; }); });
    }
  });
  var g = document.querySelector('.jp-avs'), on = g && g.querySelector('input:checked'); if (g && on) g.setAttribute('data-was', on.value);
})();
