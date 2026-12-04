<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Rider self-tracking screen: mobile-first, installable as a PWA.
// The rider goes online, their GPS is published while the tab/app is open,
// and they advance each delivery through the rider status flow.

require_once 'helpers/csrf.php';
$riderName = trim($userData->fname . ' ' . $userData->lname);
$currency = $core->currency;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1b2a6b">
    <meta name="csrf-param" content="<?php echo htmlspecialchars(cdp_csrf_param(), ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="csrf-token" content="<?php echo htmlspecialchars(cdp_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/<?php echo $core->favicon ?>">
    <link rel="apple-touch-icon" href="assets/<?php echo $core->favicon ?>">
    <link rel="manifest" href="assets/pwa/rider-app.webmanifest">
    <title>My Deliveries | <?php echo $core->site_name ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
    <link rel="stylesheet" href="<?= cdp_asset('assets/css/rider_tracking.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/iconify-icon@2.1.0/dist/iconify-icon.min.js"></script>
    <style> body { margin: 0; background: var(--rt-bg); } </style>
</head>

<body class="rt-app">
    <div class="rt-mobile-shell">

        <div class="rt-mobile-head">
            <div class="rt-hello">
                <div class="rt-ava-lg" id="riderInitials"></div>
                <div class="rt-who">
                    <b><?php echo htmlspecialchars($riderName, ENT_QUOTES, 'UTF-8'); ?></b>
                    <span><?php echo htmlspecialchars($userData->enrollment ?: 'Rider', ENT_QUOTES, 'UTF-8'); ?><?php echo $userData->vehiclecode ? ' &middot; ' . htmlspecialchars($userData->vehiclecode, ENT_QUOTES, 'UTF-8') : ''; ?></span>
                </div>
                <div class="rt-toggle" id="onlineToggle">
                    <span class="rt-tg-label" id="toggleLabel">Offline</span>
                    <span class="rt-tg-track"></span>
                </div>
            </div>
        </div>

        <div class="rt-mobile-body">

            <div class="rt-stats-row">
                <div class="rt-card rt-stat"><b id="stActive">0</b><span>Active</span></div>
                <div class="rt-card rt-stat"><b id="stDelivered">0</b><span>Delivered Today</span></div>
                <div class="rt-card rt-stat"><b id="stEarnings">-</b><span>Earned Today</span></div>
            </div>

            <div class="rt-card rt-my-map-card">
                <div class="rt-gps-chip" id="gpsChip">
                    <span class="rt-dot" style="background:var(--rt-muted)"></span>
                    <span id="gpsChipText">GPS off</span>
                </div>
                <div id="rtMyMap"></div>
            </div>

            <div class="rt-section-title">
                <b>My Deliveries</b>
                <span id="listCount"></span>
            </div>

            <div id="myList">
                <div class="rt-card rt-offline-hero">
                    <iconify-icon icon="solar:box-linear"></iconify-icon>
                    <b>Loading your deliveries...</b>
                </div>
            </div>

        </div>
    </div>

    <div class="rt-toast" id="rtToast"></div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script>
    (function () {
        "use strict";

        var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        var CURRENCY = <?php echo json_encode((string) $currency); ?>;
        var online = false;
        var watchId = null;
        var lastSent = 0;
        var marker = null;
        var accCircle = null;
        var followed = false;

        document.getElementById('riderInitials').textContent =
            <?php echo json_encode($riderName); ?>.split(/\s+/).map(function (p) { return p[0]; }).join('').substr(0, 2).toUpperCase();

        var map = L.map('rtMyMap', { zoomControl: false, attributionControl: false });
        map.setView([5.6037, -0.1870], 13);
        L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', { maxZoom: 19 }).addTo(map);

        function esc(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }
        function toast(msg) {
            var t = document.getElementById('rtToast');
            t.textContent = msg; t.classList.add('show');
            setTimeout(function () { t.classList.remove('show'); }, 2800);
        }
        function money(v) {
            return v == null ? '-' : CURRENCY + ' ' + Number(v).toFixed(2);
        }

        function setGpsChip(stateName, text) {
            var colors = { off: 'var(--rt-muted)', wait: 'var(--rt-amber)', live: 'var(--rt-green)', err: 'var(--rt-red)' };
            document.querySelector('#gpsChip .rt-dot').style.background = colors[stateName];
            document.getElementById('gpsChipText').textContent = text;
        }

        // ---- GPS publishing ------------------------------------------------
        function sendFix(pos, isOnline) {
            var body = new URLSearchParams();
            if (pos) {
                body.set('lat', pos.coords.latitude);
                body.set('lng', pos.coords.longitude);
                if (pos.coords.accuracy != null) body.set('accuracy', pos.coords.accuracy);
                if (pos.coords.speed != null && !isNaN(pos.coords.speed)) body.set('speed', (pos.coords.speed * 3.6).toFixed(1));
                if (pos.coords.heading != null && !isNaN(pos.coords.heading)) body.set('heading', pos.coords.heading);
            }
            body.set('online', isOnline ? '1' : '0');

            var send = function () {
                return fetch('ajax/riders/rider_location_update_ajax.php', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': CSRF, 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                });
            };
            if (navigator.getBattery) {
                navigator.getBattery().then(function (b) {
                    body.set('battery', Math.round(b.level * 100)); send();
                }).catch(send);
            } else {
                send();
            }
        }

        function onFix(pos) {
            setGpsChip('live', 'GPS live');
            var ll = [pos.coords.latitude, pos.coords.longitude];
            if (!marker) {
                var icon = L.divIcon({
                    className: 'rt-marker',
                    html: '<div class="pin live"><iconify-icon icon="solar:scooter-linear" style="font-size:16px"></iconify-icon></div>',
                    iconSize: [34, 34], iconAnchor: [17, 17]
                });
                marker = L.marker(ll, { icon: icon }).addTo(map);
            } else {
                marker.setLatLng(ll);
            }
            if (accCircle) { accCircle.setLatLng(ll).setRadius(pos.coords.accuracy || 0); }
            else { accCircle = L.circle(ll, { radius: pos.coords.accuracy || 0, color: '#2f6bff', weight: 1, fillOpacity: .08 }).addTo(map); }
            if (!followed) { map.setView(ll, 15); followed = true; }

            var now = Date.now();
            if (now - lastSent > 12000) { // throttle beacons to ~12s
                lastSent = now;
                sendFix(pos, true);
            }
        }

        function onFixError(err) {
            setGpsChip('err', err.code === 1 ? 'Location permission denied' : 'GPS unavailable');
            if (err.code === 1) toast('Enable location access to go online.');
        }

        function goOnline() {
            if (!navigator.geolocation) { toast('This browser has no GPS support.'); return; }
            online = true;
            document.getElementById('onlineToggle').classList.add('on');
            document.getElementById('toggleLabel').textContent = 'Online';
            setGpsChip('wait', 'Locating...');
            watchId = navigator.geolocation.watchPosition(onFix, onFixError, {
                enableHighAccuracy: true, maximumAge: 5000, timeout: 20000
            });
            try { localStorage.setItem('rt_rider_online', '1'); } catch (e) {}
        }

        function goOffline() {
            online = false;
            document.getElementById('onlineToggle').classList.remove('on');
            document.getElementById('toggleLabel').textContent = 'Offline';
            setGpsChip('off', 'GPS off');
            if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; }
            sendFix(null, false);
            try { localStorage.setItem('rt_rider_online', '0'); } catch (e) {}
        }

        document.getElementById('onlineToggle').addEventListener('click', function () {
            online ? goOffline() : goOnline();
        });

        // ---- deliveries ----------------------------------------------------
        var actionIcons = {
            'Rider Package Pickup': 'solar:box-linear',
            'Rider On The Move': 'solar:scooter-linear',
            'Rider Delivered': 'solar:check-circle-linear'
        };
        var actionText = {
            'Rider Package Pickup': 'Confirm Package Pickup',
            'Rider On The Move': 'Start Delivery - On The Move',
            'Rider Delivered': 'Mark As Delivered'
        };
        var stateLabel = { on_route: 'On Route', delayed: 'Delayed', loading: 'Loading', delivered: 'Delivered' };

        function shipmentCard(s) {
            var navUrl = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(s.destination_full || s.destination || '');
            var html = '<div class="rt-card rt-item" style="cursor:default;margin-bottom:10px">' +
                '<div class="rt-item-top">' +
                '<div class="rt-ava"><iconify-icon icon="solar:box-minimalistic-linear"></iconify-icon></div>' +
                '<div class="rt-id"><b>' + esc(s.track) + '</b><span>' + esc(s.status_label) + '</span></div>' +
                (s.delivery_price != null ? '<span class="rt-price-tag">' + esc(money(s.delivery_price)) + '</span>' : '') +
                '<span class="rt-badge ' + s.state + '">' + stateLabel[s.state] + '</span>' +
                '</div>' +
                '<div class="rt-route">' +
                '<div class="rt-end"><small>Pickup</small><span>' + esc(s.origin || '-') + '</span></div>' +
                '<div class="rt-link ok"><iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon></div>' +
                '<div class="rt-end to"><small>Deliver To</small><span>' + esc(s.destination || '-') + '</span></div>' +
                '</div>';
            // Journey stepper: assigned -> picked up -> on the move -> delivered.
            if (s.timeline) {
                var steps = [
                    { label: 'Assigned', at: s.timeline.assigned_at },
                    { label: 'Picked Up', at: s.timeline.picked_at },
                    { label: 'On The Move', at: s.timeline.moving_at },
                    { label: 'Delivered', at: null }
                ];
                html += '<div style="display:flex;gap:4px;margin-top:10px">';
                steps.forEach(function (st) {
                    var done = !!st.at;
                    html += '<div style="flex:1;text-align:center">' +
                        '<div style="height:4px;border-radius:4px;background:' + (done ? 'var(--rt-green)' : 'var(--rt-line)') + '"></div>' +
                        '<small style="font-size:9.5px;color:' + (done ? 'var(--rt-green)' : 'var(--rt-muted)') + ';font-weight:700">' + st.label + '</small></div>';
                });
                html += '</div>';
            }
            if (s.zone || s.stage_mins != null) {
                html += '<div class="rt-meta">' +
                    (s.zone ? '<span>Zone <b>' + esc(s.zone) + '</b></span>' : '<span></span>') +
                    (s.stage_mins != null ? '<span' + (s.overdue ? ' style="color:var(--rt-red);font-weight:700"' : '') + '>' +
                        s.stage_mins + ' min in stage' + (s.overdue ? ' - running late!' : '') + '</span>' : '') +
                    '</div>';
            }
            if (s.next_action) {
                html += '<button class="rt-nav-btn" data-advance="' + s.order_id + '" data-needscode="' + (s.needs_code ? '1' : '0') + '" data-next="' + esc(s.next_action) + '">' +
                    '<iconify-icon icon="' + actionIcons[s.next_action] + '"></iconify-icon> ' + actionText[s.next_action] + '</button>';
            }
            html += '<a class="rt-nav-btn secondary" target="_blank" rel="noopener" href="' + navUrl + '">' +
                '<iconify-icon icon="solar:map-point-wave-linear"></iconify-icon> Navigate</a>';
            return html + '</div>';
        }

        function renderList(d) {
            var el = document.getElementById('myList');
            document.getElementById('stActive').textContent = d.stats.active;
            document.getElementById('stDelivered').textContent = d.stats.delivered_today;
            document.getElementById('stEarnings').textContent = d.stats.earnings_today ? money(d.stats.earnings_today) : '-';
            document.getElementById('listCount').textContent = d.shipments.length + ' active';

            if (!d.shipments.length) {
                el.innerHTML = '<div class="rt-card rt-offline-hero">' +
                    '<iconify-icon icon="solar:sleeping-square-linear"></iconify-icon>' +
                    '<b>No active deliveries</b><p>New jobs assigned by dispatch will appear here.</p></div>';
                return;
            }
            el.innerHTML = d.shipments.map(shipmentCard).join('');
            Array.prototype.forEach.call(el.querySelectorAll('[data-advance]'), function (btn) {
                btn.addEventListener('click', function () {
                    var body = new URLSearchParams();
                    body.set('order_id', btn.getAttribute('data-advance'));
                    // Door delivery confirmation: ask the recipient for their code.
                    if (btn.getAttribute('data-next') === 'Rider Delivered' && btn.getAttribute('data-needscode') === '1') {
                        var code = window.prompt('Ask the recipient for their 4-digit delivery code:');
                        if (code === null) return;
                        body.set('code', code.trim());
                    }
                    btn.disabled = true;
                    fetch('ajax/riders/rider_status_update_ajax.php', {
                        method: 'POST',
                        headers: { 'X-CSRF-Token': CSRF, 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body.toString()
                    }).then(function (r) { return r.json(); }).then(function (res) {
                        toast(res.message || (res.success ? 'Updated.' : 'Failed.'));
                        if (!res.success) btn.disabled = false;
                        refresh();
                    }).catch(function () { btn.disabled = false; toast('Network error - try again.'); });
                });
            });
        }

        function refresh() {
            fetch('ajax/riders/rider_my_data_ajax.php', { headers: { 'X-CSRF-Token': CSRF } })
                .then(function (r) { return r.json(); })
                .then(function (d) { if (d.success) renderList(d); })
                .catch(function () {});
        }

        refresh();
        setInterval(refresh, 20000);

        // Resume online state after reopening the app.
        try { if (localStorage.getItem('rt_rider_online') === '1') goOnline(); } catch (e) {}

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw_rider_tracking.js').catch(function () {});
        }
    })();
    </script>
</body>

</html>
