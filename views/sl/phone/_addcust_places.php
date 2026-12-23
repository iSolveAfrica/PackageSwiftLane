<?php /* AddCustomer (phone and tablet): region and city lists that follow the country. */ ?>
<script>
/* region and city lists follow the country, from the same lists as the sign-up page */
(function () {
  var co = document.querySelector('[data-sl-address-country]'), st = document.querySelector('[data-g-state]'), ci = document.querySelector('[data-g-city]');
  if (!co || !st || !ci) return;
  function fill(sel, url, first) {
    sel.innerHTML = ''; sel.disabled = true; sel.add(new Option('Loading', ''));
    fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (rows) {
      sel.innerHTML = ''; sel.add(new Option(rows.length ? first : 'None listed', ''));
      rows.forEach(function (r) { sel.add(new Option(r.text, r.id)); }); sel.disabled = !rows.length;
    }).catch(function () { sel.innerHTML = ''; sel.add(new Option('Could not load the list', '')); });
  }
  function city() { ci.innerHTML = ''; ci.add(new Option('Choose a region first', '')); ci.disabled = true; }
  co.addEventListener('change', function () { city(); if (co.value) fill(st, 'ajax/select2_states.php?id=' + encodeURIComponent(co.value), 'Choose'); });
  st.addEventListener('change', function () { if (st.value) fill(ci, 'ajax/select2_cities.php?id=' + encodeURIComponent(st.value), 'Choose'); else city(); });
})();
</script>
