"use strict";
// Sign in for work (hr_signin.php): read the device location and let the server decide.
(function () {
    var btn = document.getElementById('hrs_go'), msg = document.getElementById('hrs_msg'), pin = document.getElementById('hrs_pin');
    var meta = function (n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.content : ''; };
    function say(t, tone) { msg.textContent = t; msg.className = 'hrs-msg' + (tone ? ' is-' + tone : ''); pin.className = 'hrs-pin' + (tone === 'bad' ? ' is-bad' : ''); }
    function send(pos) {
        var fd = new FormData();
        fd.append(meta('csrf-param') || '_csrf_token', meta('csrf-token'));
        if (pos) { fd.append('lat', pos.coords.latitude); fd.append('lng', pos.coords.longitude); fd.append('accuracy', Math.round(pos.coords.accuracy || 0)); }
        fetch('ajax/hrm/signin_ajax.php?action=check', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': meta('csrf-token') } })
            .then(function (r) { return r.json(); })
            .then(function (r) {
                if (r.ok) { say(r.message || 'Signed in. Have a good day.', 'ok'); setTimeout(function () { location.href = r.redirect || 'index.php'; }, 700); return; }
                say(r.error || 'Not signed in.', 'bad'); btn.disabled = false; btn.textContent = 'Try again';
            })
            .catch(function () { say('Could not reach the server. Check your connection.', 'bad'); btn.disabled = false; });
    }
    btn.addEventListener('click', function () {
        btn.disabled = true;
        say('Finding your location…');
        if (!navigator.geolocation) { send(null); return; }
        navigator.geolocation.getCurrentPosition(send, function (e) {
            say(e.code === 1 ? 'Location is blocked. Allow location for this site in your browser settings, then try again.' : 'Could not get your location. Turn on location / GPS and try again.', 'bad');
            btn.disabled = false;
        }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    });
})();
