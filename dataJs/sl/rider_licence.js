/* Rider page (rider_detail.php): the driver's licence card and the number plate fill in while the
   "Qualified to ride" form is typed. Front / back switch; fields printed on the back flip the card.
   Markup: helpers/rider_profile.php (data-rp, data-rp-class, data-rp-restr) and views/sl/pages/RiderDetail.php
   (data-rp-in, data-rp-cls, data-rp-restr-in). Saving is the normal data-sl-form post. */
(function () {
  'use strict';
  var root = document.getElementById('qualification');
  if (!root) return;
  var REGIONS = { GR: 'Greater Accra', GT: 'Greater Accra', GN: 'Greater Accra', GE: 'Greater Accra', GW: 'Greater Accra', GC: 'Greater Accra', GS: 'Greater Accra', GX: 'Greater Accra',
    GM: 'Greater Accra', GB: 'Greater Accra', GG: 'Greater Accra', AS: 'Ashanti', AW: 'Ashanti', AE: 'Ashanti', AK: 'Ashanti', AP: 'Ashanti', AR: 'Ashanti', BA: 'Bono', BT: 'Bono',
    CR: 'Central', CS: 'Central', CT: 'Central', ER: 'Eastern', EN: 'Eastern', ES: 'Eastern', NR: 'Northern', NT: 'Northern', UE: 'Upper East', UW: 'Upper West',
    VR: 'Volta', VT: 'Volta', VE: 'Volta', WR: 'Western', WS: 'Western', WN: 'Western North' };
  var PH = { name: 'FULL NAME', licence_no: 'AAA-00000000-00000', licence_ref: '00000000A0', nationality: 'Ghanaian', phone: '+233 00 000 0000', licence_classes: '—' };
  var BACK = ['first_renewal', 'second_renewal'];
  var q = function (s) { return root.querySelector(s); };
  var qa = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };
  var val = function (n) { var el = q('[data-rp-in="' + n + '"]'); return el ? el.value.trim() : ''; };

  function put(key, text, ph) {
    qa('[data-rp="' + key + '"]').forEach(function (el) {
      if (text) { el.textContent = text; }
      else { el.innerHTML = ''; var s = document.createElement('span'); s.className = 'gh-empty'; s.textContent = ph || '0000-00-00'; el.appendChild(s); }
    });
  }
  function side(which) {
    qa('[data-rq-card]').forEach(function (c) { c.hidden = c.getAttribute('data-rq-card') !== which; });
    qa('[data-rq-side]').forEach(function (b) { var on = b.getAttribute('data-rq-side') === which; b.classList.toggle('on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
  }
  function region(plate) { var m = plate.toUpperCase().match(/([A-Z]{2})/); return m && REGIONS[m[1]] ? REGIONS[m[1]] : ''; }

  function refresh() {
    var name = (val('fname') + ' ' + val('lname')).trim();
    put('name', name.toUpperCase(), PH.name);
    put('signature', name, ' ');
    put('phone', val('phone'), PH.phone);
    ['licence_no', 'licence_ref'].forEach(function (k) { put(k, val(k).toUpperCase(), PH[k]); });
    put('nationality', val('nationality'), PH.nationality);
    ['date_of_birth', 'issue_date', 'expiry_date', 'first_renewal', 'second_renewal'].forEach(function (k) { put(k, val(k)); });
    var plate = val('enrollment').toUpperCase(), reg = region(plate);
    put('plate', plate, '— — —');
    put('plate_region', (reg || 'Ghana').toUpperCase());
    put('plate_region_txt', reg || '—');
    var vt = q('[data-rp-in="vehicle_type"]');
    put('vehicle', [vt ? vt.value : '', val('vehicle_make'), val('vehicle_colour')].join(' ').replace(/\s+/g, ' ').trim() || '—');
    var held = qa('[data-rp-cls]').filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
    put('licence_classes', held.join(' '), PH.licence_classes);
    qa('[data-rp-class]').forEach(function (tr) { tr.classList.toggle('on', held.indexOf(tr.getAttribute('data-rp-class')) >= 0); });
    var restr = qa('[data-rp-restr-in]').filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
    qa('[data-rp-restr]').forEach(function (s) { s.classList.toggle('on', restr.indexOf(s.getAttribute('data-rp-restr')) >= 0); });
  }

  root.addEventListener('input', function (e) {
    var t = e.target;
    if (!t.matches('[data-rp-in],[data-rp-cls],[data-rp-restr-in]')) return;
    if (t.matches('[data-rp-restr-in]') || BACK.indexOf(t.getAttribute('data-rp-in')) >= 0) side('back');
    else if (t.matches('[data-rp-in]') && t.getAttribute('data-rp-in') !== 'vehicle_type' && t.getAttribute('data-rp-in') !== 'enrollment') side('front');
    refresh();
  });
  root.addEventListener('change', function (e) { if (e.target.matches('[data-rp-cls],[data-rp-restr-in],select')) { if (e.target.matches('[data-rp-restr-in]')) side('back'); refresh(); } });
  qa('[data-rq-side]').forEach(function (b) { b.addEventListener('click', function () { side(b.getAttribute('data-rq-side')); }); });
})();
