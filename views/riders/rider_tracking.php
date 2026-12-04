<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Staff rider live tracking board (desktop + mobile/PWA responsive).

$userData = $user->cdp_getUserData();
?>
<!DOCTYPE html>
<html dir="<?php echo $direction_layout; ?>" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1b2a6b">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/<?php echo $core->favicon ?>">
    <link rel="manifest" href="assets/pwa/rider-tracking.webmanifest">
    <title>Rider Live Tracking | <?php echo $core->site_name ?></title>
    <?php include 'views/inc/head_scripts.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">
    <link rel="stylesheet" href="<?= cdp_asset('assets/css/rider_tracking.css') ?>">
</head>

<body class="rt-app">
    <?php include 'views/inc/preloader.php'; ?>
    <div id="main-wrapper">
        <?php include 'views/inc/topbar.php'; ?>
        <?php include 'views/inc/left_sidebar.php'; ?>

        <div class="page-wrapper">
            <?php cdp_pageHeader('Rider Live Tracking'); ?>
            <div class="container-fluid">

                <!-- KPI tiles -->
                <div class="rt-kpis">
                    <div class="rt-card rt-kpi">
                        <div class="rt-kpi-head"><iconify-icon icon="solar:users-group-rounded-linear"></iconify-icon> Riders Online</div>
                        <div class="rt-kpi-value"><span id="kpiOnline">0</span><small style="font-size:15px;color:var(--rt-muted);font-weight:600"> / <span id="kpiTotal">0</span></small></div>
                        <div class="rt-kpi-sub"><span>sharing live GPS</span><span class="rt-kpi-trend up" id="kpiOnlinePct">0%</span></div>
                    </div>
                    <div class="rt-card rt-kpi">
                        <div class="rt-kpi-head"><iconify-icon icon="solar:delivery-linear"></iconify-icon> On Route</div>
                        <div class="rt-kpi-value" id="kpiOnRoute">0</div>
                        <div class="rt-kpi-sub"><span>deliveries in motion</span><span class="rt-kpi-trend up">live</span></div>
                    </div>
                    <div class="rt-card rt-kpi">
                        <div class="rt-kpi-head"><iconify-icon icon="solar:danger-triangle-linear"></iconify-icon> Delayed</div>
                        <div class="rt-kpi-value" id="kpiDelayed">0</div>
                        <div class="rt-kpi-sub"><span>need attention</span><span class="rt-kpi-trend down" id="kpiDelayedTag">0</span></div>
                    </div>
                    <div class="rt-card rt-kpi">
                        <div class="rt-kpi-head"><iconify-icon icon="solar:check-circle-linear"></iconify-icon> Delivered Today</div>
                        <div class="rt-kpi-value" id="kpiDelivered">0</div>
                        <div class="rt-kpi-sub"><span>completed drops</span><span class="rt-kpi-trend up">today</span></div>
                    </div>
                </div>

                <!-- Map + panel board -->
                <div class="rt-board">
                    <div class="rt-card rt-map-wrap">
                        <div class="rt-map-title"><iconify-icon icon="solar:map-point-wave-linear"></iconify-icon> Live Tracking</div>
                        <div id="rtMap"></div>
                        <div class="rt-legend">
                            <div class="rt-leg"><span class="rt-dot" style="background:var(--rt-amber)"></span> Loading <b id="legLoading">0</b></div>
                            <div class="rt-leg"><span class="rt-dot" style="background:var(--rt-blue)"></span> On Route <b id="legOnRoute">0</b></div>
                            <div class="rt-leg"><span class="rt-dot" style="background:var(--rt-red)"></span> Delayed <b id="legDelayed">0</b></div>
                        </div>
                        <!-- floating detail card (desktop) -->
                        <div class="rt-card rt-detail" id="rtDetail"></div>
                    </div>

                    <div class="rt-card rt-panel">
                        <div class="rt-panel-head">
                            <div class="rt-panel-title">All Riders</div>
                            <div class="rt-search" style="width:150px">
                                <iconify-icon icon="ph:magnifying-glass-light"></iconify-icon>
                                <input type="text" id="rtSearch" placeholder="Search...">
                            </div>
                        </div>
                        <div class="rt-pills" id="rtPills">
                            <button class="rt-pill active" data-f="all">All</button>
                            <button class="rt-pill" data-f="live">Online</button>
                            <button class="rt-pill" data-f="on_route">On Route</button>
                            <button class="rt-pill" data-f="delayed">Delayed</button>
                        </div>
                        <div class="rt-panel-body" id="rtList">
                            <div class="rt-empty"><iconify-icon icon="solar:radar-2-linear"></iconify-icon>Loading riders...</div>
                        </div>
                    </div>
                </div>

            </div>
            <?php include 'views/inc/footer.php'; ?>
        </div>
    </div>

    <div class="rt-toast" id="rtToast"></div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script>
    (function () {
        "use strict";

        var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        var state = { riders: [], shipments: [], filter: 'all', search: '', selected: null };
        var markers = {};
        var firstFit = true;
        var trailLine = null;

        function loadTrail(id) {
            fetch('ajax/riders/rider_trail_ajax.php?driver_id=' + id + '&hours=3', { headers: { 'X-CSRF-Token': CSRF } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (trailLine) { map.removeLayer(trailLine); trailLine = null; }
                    if (d.success && d.points.length > 1 && state.selected === id) {
                        trailLine = L.polyline(d.points, { color: '#2f6bff', weight: 3, opacity: .6, dashArray: '1 6' }).addTo(map);
                    }
                })
                .catch(function () {});
        }

        // ---- map -----------------------------------------------------------
        var map = L.map('rtMap', { zoomControl: false, attributionControl: true });
        L.control.zoom({ position: 'topleft' }).addTo(map);
        map.setView([5.6037, -0.1870], 12); // sensible default until positions arrive
        L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap &copy; CARTO'
        }).addTo(map);

        function initials(name) {
            return (name || '?').split(/\s+/).map(function (p) { return p[0]; }).join('').substr(0, 2).toUpperCase();
        }
        function esc(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }
        function ago(s) {
            if (s == null) return 'never';
            if (s < 60) return s + 's ago';
            if (s < 3600) return Math.floor(s / 60) + 'm ago';
            if (s < 86400) return Math.floor(s / 3600) + 'h ago';
            return Math.floor(s / 86400) + 'd ago';
        }
        function toast(msg) {
            var t = document.getElementById('rtToast');
            t.textContent = msg; t.classList.add('show');
            setTimeout(function () { t.classList.remove('show'); }, 2600);
        }

        function riderShipments(r) {
            return state.shipments.filter(function (s) { return s.driver_id === r.id && s.state !== 'delivered'; });
        }
        function riderState(r) {
            var sh = riderShipments(r);
            if (sh.some(function (s) { return s.state === 'delayed'; })) return 'delayed';
            if (sh.some(function (s) { return s.state === 'on_route'; })) return 'on_route';
            if (sh.length) return 'loading';
            return r.live ? 'live' : 'offline';
        }
        var stateLabel = { on_route: 'On Route', delayed: 'Delayed', loading: 'Loading', delivered: 'Delivered', live: 'Online', offline: 'Offline' };

        // ---- markers -------------------------------------------------------
        function renderMarkers() {
            var bounds = [];
            state.riders.forEach(function (r) {
                if (r.lat == null || r.lng == null) return;
                var st = riderState(r);
                var cls = r.live ? 'live' : 'stale';
                var html = '<div class="pin ' + cls + '" style="' + (st === 'delayed' ? 'background:var(--rt-red)' : (st === 'on_route' ? 'background:var(--rt-blue)' : '')) + '">' + esc(initials(r.name)) + '</div>';
                var icon = L.divIcon({ className: 'rt-marker', html: html, iconSize: [34, 34], iconAnchor: [17, 17] });
                if (markers[r.id]) {
                    markers[r.id].setLatLng([r.lat, r.lng]).setIcon(icon);
                } else {
                    markers[r.id] = L.marker([r.lat, r.lng], { icon: icon }).addTo(map).on('click', function () { select(r.id, true); });
                }
                bounds.push([r.lat, r.lng]);
            });
            if (firstFit && bounds.length) {
                map.fitBounds(bounds, { padding: [60, 60], maxZoom: 14 });
                firstFit = false;
            }
        }

        // ---- cards ---------------------------------------------------------
        function shipmentRow(s) {
            var linkCls = s.state === 'delayed' ? 'bad' : 'ok';
            var linkIcon = s.state === 'delayed' ? 'solar:close-circle-bold' : 'solar:check-circle-bold';
            return '<div class="rt-route">' +
                '<div class="rt-end"><small>From</small><span>' + esc(s.origin || '-') + '</span></div>' +
                '<div class="rt-link ' + linkCls + '"><iconify-icon icon="' + linkIcon + '"></iconify-icon></div>' +
                '<div class="rt-end to"><small>To</small><span>' + esc(s.destination || '-') + '</span></div>' +
                '</div>';
        }

        function card(r) {
            var st = riderState(r);
            var sh = riderShipments(r);
            var top = sh[0];
            var html = '<div class="rt-item' + (state.selected === r.id ? ' selected' : '') + '" data-id="' + r.id + '">' +
                '<div class="rt-item-top">' +
                '<div class="rt-ava">' + esc(initials(r.name)) + '</div>' +
                '<div class="rt-id"><b>' + esc(r.name) + '</b><span>' + esc(r.vehicle || 'Rider') + (r.vehicle_code ? ' &middot; ' + esc(r.vehicle_code) : '') + '</span></div>' +
                '<span class="rt-badge ' + st + '">' + stateLabel[st] + '</span>' +
                '</div>';
            if (top) {
                html += shipmentRow(top);
                html += '<div class="rt-meta"><span>' + esc(top.track) + (sh.length > 1 ? ' +' + (sh.length - 1) + ' more' : '') + '</span>' +
                    '<span>' + (r.live && r.speed_kmh != null ? '<b class="ok">' + r.speed_kmh + ' km/h</b>' : '<b>' + ago(r.age_s) + '</b>') + '</span></div>';
            } else {
                html += '<div class="rt-meta"><span>No active delivery</span><span><b>' + ago(r.age_s) + '</b></span></div>';
            }
            return html + '</div>';
        }

        function renderList() {
            var el = document.getElementById('rtList');
            var q = state.search.toLowerCase();
            var rows = state.riders.filter(function (r) {
                var st = riderState(r);
                if (state.filter === 'live' && !r.live) return false;
                if (state.filter === 'on_route' && st !== 'on_route') return false;
                if (state.filter === 'delayed' && st !== 'delayed') return false;
                if (q) {
                    var hay = (r.name + ' ' + (r.vehicle || '') + ' ' + (r.vehicle_code || '') + ' ' + riderShipments(r).map(function (s) { return s.track; }).join(' ')).toLowerCase();
                    if (hay.indexOf(q) === -1) return false;
                }
                return true;
            });
            if (!rows.length) {
                el.innerHTML = '<div class="rt-empty"><iconify-icon icon="solar:ghost-smile-linear"></iconify-icon>No riders match.</div>';
                return;
            }
            el.innerHTML = rows.map(card).join('');
            Array.prototype.forEach.call(el.querySelectorAll('.rt-item'), function (item) {
                item.addEventListener('click', function () { select(parseInt(item.getAttribute('data-id'), 10), true); });
            });
        }

        // ---- detail overlay ------------------------------------------------
        function renderDetail() {
            var box = document.getElementById('rtDetail');
            var r = state.riders.find(function (x) { return x.id === state.selected; });
            if (!r) { box.classList.remove('open'); return; }
            var sh = riderShipments(r);
            var html = '<div style="padding:14px 14px 6px;display:flex;align-items:center;gap:8px">' +
                '<b style="flex:1;font-size:14px">Detail Tracking</b>' +
                '<button class="rt-icon-btn" id="rtDetailClose" title="Close"><iconify-icon icon="solar:close-circle-linear"></iconify-icon></button></div>';
            html += '<div style="padding:0 14px 14px;display:flex;flex-direction:column;gap:10px">';
            html += '<div class="rt-item" style="cursor:default">' +
                '<div class="rt-item-top"><div class="rt-ava">' + esc(initials(r.name)) + '</div>' +
                '<div class="rt-id"><b>' + esc(r.name) + '</b><span>' + esc(r.vehicle || 'Rider') + '</span></div>' +
                '<span class="rt-badge ' + (r.live ? 'live' : 'offline') + '">' + (r.live ? 'Online' : 'Offline') + '</span></div>' +
                '<div class="rt-meta"><span>Speed <b>' + (r.speed_kmh != null ? r.speed_kmh + ' km/h' : '-') + '</b></span>' +
                '<span>Battery <b>' + (r.battery != null ? r.battery + '%' : '-') + '</b></span>' +
                '<span>Seen <b>' + ago(r.age_s) + '</b></span></div>' +
                '<div class="rt-actions" style="margin-top:10px">' +
                (r.phone ? '<a class="rt-icon-btn" href="tel:' + esc(r.phone) + '" title="Call"><iconify-icon icon="solar:phone-linear"></iconify-icon></a>' : '') +
                (r.email ? '<a class="rt-icon-btn" href="mailto:' + esc(r.email) + '" title="Email"><iconify-icon icon="solar:letter-linear"></iconify-icon></a>' : '') +
                '</div></div>';
            sh.slice(0, 4).forEach(function (s) {
                var stage = '';
                if (s.stage_mins != null) {
                    stage = '<div class="rt-meta"><span>In this stage</span><span><b' +
                        (s.overdue ? ' style="color:var(--rt-red)"' : '') + '>' + s.stage_mins + ' min' +
                        (s.overdue ? ' - overdue' : '') + '</b></span>' +
                        (s.price != null ? '<span>Fee <b>' + Number(s.price).toFixed(2) + '</b></span>' : '') + '</div>';
                }
                html += '<div class="rt-item" style="cursor:default">' +
                    '<div class="rt-item-top"><div class="rt-id"><b>' + esc(s.track) + '</b><span>' + esc(s.status_label) + '</span></div>' +
                    '<span class="rt-badge ' + s.state + '">' + stateLabel[s.state] + '</span></div>' +
                    shipmentRow(s) + stage + '</div>';
            });
            html += '</div>';
            box.innerHTML = html;
            box.classList.add('open');
            document.getElementById('rtDetailClose').addEventListener('click', function () {
                state.selected = null; box.classList.remove('open'); renderList();
                if (trailLine) { map.removeLayer(trailLine); trailLine = null; }
            });
        }

        function select(id, pan) {
            state.selected = id;
            var r = state.riders.find(function (x) { return x.id === id; });
            if (r && pan && r.lat != null) map.panTo([r.lat, r.lng]);
            renderList();
            renderDetail();
            loadTrail(id);
        }

        // ---- data ----------------------------------------------------------
        function refresh() {
            fetch('ajax/riders/rider_positions_ajax.php', { headers: { 'X-CSRF-Token': CSRF } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d.success) return;
                    state.riders = d.riders;
                    state.shipments = d.shipments;
                    var k = d.kpis;
                    document.getElementById('kpiOnline').textContent = k.riders_online;
                    document.getElementById('kpiTotal').textContent = k.riders_total;
                    document.getElementById('kpiOnlinePct').textContent = (k.riders_total ? Math.round(100 * k.riders_online / k.riders_total) : 0) + '%';
                    document.getElementById('kpiOnRoute').textContent = k.on_route;
                    document.getElementById('kpiDelayed').textContent = k.delayed;
                    document.getElementById('kpiDelayedTag').textContent = k.delayed;
                    document.getElementById('kpiDelivered').textContent = k.delivered_today;
                    document.getElementById('legLoading').textContent = k.loading;
                    document.getElementById('legOnRoute').textContent = k.on_route;
                    document.getElementById('legDelayed').textContent = k.delayed;
                    renderMarkers();
                    renderList();
                    if (state.selected !== null) renderDetail();
                })
                .catch(function () { /* transient polling error - keep last state */ });
        }

        // ---- wiring --------------------------------------------------------
        document.getElementById('rtSearch').addEventListener('input', function (e) {
            state.search = e.target.value; renderList();
        });
        Array.prototype.forEach.call(document.querySelectorAll('#rtPills .rt-pill'), function (p) {
            p.addEventListener('click', function () {
                document.querySelector('#rtPills .rt-pill.active').classList.remove('active');
                p.classList.add('active');
                state.filter = p.getAttribute('data-f');
                renderList();
            });
        });

        refresh();
        setInterval(refresh, 10000);

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw_rider_tracking.js').catch(function () {});
        }
    })();
    </script>
    <?php include('helpers/languages/translate_to_js.php'); ?>
</body>

</html>
