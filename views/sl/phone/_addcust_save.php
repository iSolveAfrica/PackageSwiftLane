<?php /* AddCustomer (phone and tablet): save the customer, then the code sent by email. */ ?>
<script>
(function () {
  var f = document.getElementById('ac-form'), box = document.getElementById('ac-otp'), msg = document.getElementById('ac-otp-msg'), done = <?= json_encode(sl_route('Customers')) ?>;
  function note(t) { msg.textContent = t; }
  document.getElementById('ac-gen').addEventListener('click', function () { var c = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789', s = '', a = new Uint32Array(12); crypto.getRandomValues(a); a.forEach(function (n) { s += c[n % c.length]; }); document.getElementById('ac-pw').value = s; });
  function send() { return SL.post('ajax/customers/client_otp_send_ajax.php', {}).then(function (j) { note(j.ok ? 'Code sent to ' + (j.email || 'the customer') : (j.error || 'Could not send the code')); }); }
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!f.reportValidity()) return;
    var btn = document.getElementById('ac-save'); btn.disabled = true;
    SL.post('ajax/customers/customers_add_ajax.php', new FormData(f)).then(function (j) {
      if (j.status === 'success') { SL.toast(j.message || 'Customer created'); setTimeout(function () { location.href = done; }, 500); return; }
      if (j.status === 'verify') { document.getElementById('ac-otp-mail').textContent = j.email || ''; box.hidden = false; box.scrollIntoView({ behavior: 'smooth' }); send(); return; }
      SL.toast(j.message || 'Please check the form', true);
    }).catch(function (e) { SL.toast((e && e.message) || SL.netError, true); }).finally(function () { setTimeout(function () { btn.disabled = false; }, 900); }); // after a save the next page opens first
  });
  document.getElementById('ac-otp-resend').addEventListener('click', send);
  document.getElementById('ac-otp-ok').addEventListener('click', function () {
    SL.post('ajax/customers/client_otp_verify_ajax.php', { otp_code: document.getElementById('ac-otp-code').value }).then(function (j) {
      if (j.ok) { SL.toast('Email verified, customer created'); setTimeout(function () { location.href = done; }, 500); } else note(j.error || 'Wrong code');
    });
  });
  document.getElementById('ac-otp-cancel').addEventListener('click', function () {
    SL.ask('Discard the new account?', 'Discard', function () {
      SL.post('ajax/customers/client_otp_discard_ajax.php', {}).then(function () { box.hidden = true; SL.toast('Account discarded'); }).catch(function (e) { SL.toast((e && e.message) || SL.netError, true); });
    });
  });
})();
</script>
