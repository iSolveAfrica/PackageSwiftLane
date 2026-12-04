<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Dispatch board: assign riders to shipments ready for pickup. Zone prices
// auto-apply from the delivery zone list; out-of-zone destinations require
// a manual price.

$userData = $user->cdp_getUserData();
?>
<!DOCTYPE html>
<html dir="<?php echo $direction_layout; ?>" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/<?php echo $core->favicon ?>">
    <title>Rider Dispatch | <?php echo $core->site_name ?></title>
    <?php include 'views/inc/head_scripts.php'; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= cdp_asset('assets/css/rider_tracking.css') ?>">
</head>

<body class="rt-app">
    <?php include 'views/inc/preloader.php'; ?>
    <div id="main-wrapper">
        <?php include 'views/inc/topbar.php'; ?>
        <?php include 'views/inc/left_sidebar.php'; ?>

        <div class="page-wrapper">
            <?php cdp_pageHeader('Rider Dispatch'); ?>
            <div class="container-fluid">

                <div class="rt-dispatch-grid">

                    <!-- Ready for pickup -->
                    <div class="rt-card rt-table-card">
                        <div class="rt-panel-head">
                            <div class="rt-panel-title">Ready For Pickup <span id="orderCount" style="color:var(--rt-muted);font-weight:600;font-size:12.5px"></span></div>
                            <div class="rt-search" style="width:220px">
                                <iconify-icon icon="ph:magnifying-glass-light"></iconify-icon>
                                <input type="text" id="dSearch" placeholder="Track no, destination...">
                            </div>
                        </div>
                        <div style="overflow:auto">
                            <table class="rt-table">
                                <thead>
                                    <tr>
                                        <th>Tracking ID</th>
                                        <th>Destination</th>
                                        <th>Status</th>
                                        <th>Zone / Price</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="dRows">
                                    <tr><td colspan="5"><div class="rt-empty"><iconify-icon icon="solar:radar-2-linear"></iconify-icon>Loading shipments...</div></td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Zones side panel -->
                    <div class="rt-dispatch-side">
                        <div class="rt-card">
                            <div class="rt-panel-head">
                                <div class="rt-panel-title">Delivery Zones</div>
                                <button class="rt-btn ghost" id="zoneAddBtn"><iconify-icon icon="solar:add-circle-linear"></iconify-icon> Add</button>
                            </div>
                            <div style="padding:12px" id="zoneList"></div>
                            <div style="padding:0 14px 14px;color:var(--rt-muted);font-size:12px">
                                Zone prices apply automatically when the destination matches a zone.
                                Out-of-zone shipments prompt for a manual price.
                            </div>
                        </div>
                    </div>
                </div>

            </div>
            <?php include 'views/inc/footer.php'; ?>
        </div>
    </div>

    <!-- Assign modal -->
    <div class="rt-modal-mask" id="assignMask">
        <div class="rt-modal">
            <h5>Assign Rider</h5>
            <div class="rt-modal-sub" id="amTrack"></div>
            <div id="amZoneNote"></div>
            <div class="rt-field">
                <label>Rider</label>
                <select id="amRider"></select>
            </div>
            <div class="rt-field">
                <label id="amPriceLabel">Delivery Price</label>
                <input type="number" step="0.01" min="0" id="amPrice" placeholder="0.00">
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px">
                <button class="rt-btn ghost" id="amCancel">Cancel</button>
                <button class="rt-btn" id="amSave"><iconify-icon icon="solar:user-check-linear"></iconify-icon> Assign Rider</button>
            </div>
        </div>
    </div>

    <!-- Zone modal -->
    <div class="rt-modal-mask" id="zoneMask">
        <div class="rt-modal">
            <h5 id="zmTitle">Add Delivery Zone</h5>
            <div class="rt-modal-sub">Shipments whose destination matches the zone name get this price automatically.</div>
            <input type="hidden" id="zmId">
            <div class="rt-field">
                <label>Zone Name (city / area)</label>
                <input type="text" id="zmName" placeholder="e.g. East Legon">
            </div>
            <div class="rt-field">
                <label>Price (<?php echo htmlspecialchars((string) $core->currency, ENT_QUOTES, 'UTF-8'); ?>)</label>
                <input type="number" step="0.01" min="0" id="zmPrice" placeholder="0.00">
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px">
                <button class="rt-btn ghost" id="zmCancel">Cancel</button>
                <button class="rt-btn" id="zmSave">Save Zone</button>
            </div>
        </div>
    </div>

    <div class="rt-toast" id="rtToast"></div>

    <script>
    (function () {
        "use strict";

        var CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        var CURRENCY = <?php echo json_encode((string) $core->currency); ?>;
        var data = { orders: [], riders: [], zones: [] };
        var current = null; // order being assigned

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
        function money(v) { return CURRENCY + ' ' + Number(v).toFixed(2); }
        function post(url, params) {
            return fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-Token': CSRF, 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params.toString()
            }).then(function (r) { return r.json(); });
        }

        // ---- render --------------------------------------------------------
        function renderOrders() {
            var tbody = document.getElementById('dRows');
            document.getElementById('orderCount').textContent = '(' + data.orders.length + ')';
            if (!data.orders.length) {
                tbody.innerHTML = '<tr><td colspan="5"><div class="rt-empty"><iconify-icon icon="solar:check-circle-linear"></iconify-icon>Nothing waiting for dispatch.</div></td></tr>';
                return;
            }
            tbody.innerHTML = data.orders.map(function (o, i) {
                var zone = o.in_zone
                    ? '<span class="rt-zone-ok"><iconify-icon icon="solar:check-circle-bold"></iconify-icon> ' + esc(o.zone_name) + ' &middot; ' + esc(money(o.zone_price)) + '</span>'
                    : '<span class="rt-zone-out"><iconify-icon icon="solar:danger-triangle-bold"></iconify-icon> Out of zone</span>';
                return '<tr>' +
                    '<td><b>' + esc(o.track) + '</b><br><small style="color:var(--rt-muted)">' + esc(o.order_date || '') + '</small></td>' +
                    '<td>' + esc(o.destination || '-') + (o.destination_full && o.destination_full !== o.destination ? '<br><small style="color:var(--rt-muted)">' + esc(o.destination_full) + '</small>' : '') + '</td>' +
                    '<td><span class="rt-badge ' + o.state + '">' + esc(o.status_label) + '</span></td>' +
                    '<td>' + zone + '</td>' +
                    '<td style="text-align:right"><button class="rt-btn" data-assign="' + i + '"><iconify-icon icon="solar:user-plus-linear"></iconify-icon> Assign</button></td>' +
                    '</tr>';
            }).join('');
            Array.prototype.forEach.call(tbody.querySelectorAll('[data-assign]'), function (btn) {
                btn.addEventListener('click', function () { openAssign(data.orders[parseInt(btn.getAttribute('data-assign'), 10)]); });
            });
        }

        function renderZones() {
            var el = document.getElementById('zoneList');
            if (!data.zones.length) {
                el.innerHTML = '<div class="rt-empty" style="padding:14px"><iconify-icon icon="solar:map-linear"></iconify-icon>No zones yet - add your first delivery zone.</div>';
                return;
            }
            el.innerHTML = data.zones.map(function (z) {
                return '<div style="display:flex;align-items:center;gap:8px;padding:9px 4px;border-bottom:1px solid var(--rt-line);opacity:' + (z.active ? 1 : .45) + '">' +
                    '<div style="flex:1;min-width:0"><b style="font-size:13px">' + esc(z.name) + '</b><br><small style="color:var(--rt-muted)">' + esc(money(z.price)) + (z.active ? '' : ' &middot; inactive') + '</small></div>' +
                    '<button class="rt-icon-btn" data-zedit="' + z.id + '" title="Edit"><iconify-icon icon="solar:pen-linear"></iconify-icon></button>' +
                    '<button class="rt-icon-btn" data-ztoggle="' + z.id + '" title="Enable/disable"><iconify-icon icon="solar:power-linear"></iconify-icon></button>' +
                    '<button class="rt-icon-btn" data-zdel="' + z.id + '" title="Delete" style="color:var(--rt-red)"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>' +
                    '</div>';
            }).join('');
            el.querySelectorAll('[data-zedit]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var z = data.zones.find(function (x) { return x.id == b.getAttribute('data-zedit'); });
                    openZoneModal(z);
                });
            });
            el.querySelectorAll('[data-ztoggle]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var p = new URLSearchParams(); p.set('action', 'toggle'); p.set('id', b.getAttribute('data-ztoggle'));
                    post('ajax/riders/rider_zone_prices_ajax.php', p).then(refresh);
                });
            });
            el.querySelectorAll('[data-zdel]').forEach(function (b) {
                b.addEventListener('click', function () {
                    if (!confirm('Delete this zone?')) return;
                    var p = new URLSearchParams(); p.set('action', 'delete'); p.set('id', b.getAttribute('data-zdel'));
                    post('ajax/riders/rider_zone_prices_ajax.php', p).then(refresh);
                });
            });
        }

        // ---- assign modal --------------------------------------------------
        function openAssign(order) {
            current = order;
            document.getElementById('amTrack').innerHTML = '<b>' + esc(order.track) + '</b> &rarr; ' + esc(order.destination || order.destination_full || '-');
            document.getElementById('amRider').innerHTML = data.riders.map(function (r) {
                return '<option value="' + r.id + '"' + (r.suggested ? ' selected' : '') + '>' +
                    (r.suggested ? '★ ' : '') + esc(r.name) + (r.live ? ' (online)' : ' (offline)') +
                    ' - ' + r.open_jobs + ' open job' + (r.open_jobs === 1 ? '' : 's') +
                    (r.suggested ? ' - Suggested' : '') + '</option>';
            }).join('') || '<option value="">No active riders</option>';

            var note = document.getElementById('amZoneNote');
            var priceInput = document.getElementById('amPrice');
            if (order.in_zone) {
                note.innerHTML = '<div class="rt-zone-note in"><iconify-icon icon="solar:check-circle-bold"></iconify-icon>' +
                    'In zone <b>&nbsp;' + esc(order.zone_name) + '&nbsp;</b> - zone price ' + esc(money(order.zone_price)) + ' applied automatically. You can still override it.</div>';
                priceInput.value = order.zone_price;
                document.getElementById('amPriceLabel').textContent = 'Delivery Price (zone rate applied)';
            } else {
                note.innerHTML = '<div class="rt-zone-note out"><iconify-icon icon="solar:danger-triangle-bold"></iconify-icon>' +
                    'This destination is <b>&nbsp;out of zone&nbsp;</b> - enter the delivery price manually.</div>';
                priceInput.value = '';
                document.getElementById('amPriceLabel').textContent = 'Delivery Price (manual - required)';
            }
            document.getElementById('assignMask').classList.add('open');
            if (!order.in_zone) priceInput.focus();
        }

        document.getElementById('amCancel').addEventListener('click', function () {
            document.getElementById('assignMask').classList.remove('open');
        });
        document.getElementById('amSave').addEventListener('click', function () {
            if (!current) return;
            var riderId = document.getElementById('amRider').value;
            var price = document.getElementById('amPrice').value;
            if (!riderId) { toast('Select a rider.'); return; }
            if (!current.in_zone && (price === '' || isNaN(parseFloat(price)))) {
                toast('Out of zone - a manual delivery price is required.');
                document.getElementById('amPrice').focus();
                return;
            }
            var btn = this; btn.disabled = true;
            var p = new URLSearchParams();
            p.set('order_id', current.order_id);
            p.set('driver_id', riderId);
            if (price !== '') p.set('price', price);
            if (current.in_zone) p.set('zone_id', current.zone_id);
            post('ajax/riders/rider_dispatch_assign_ajax.php', p).then(function (res) {
                btn.disabled = false;
                toast(res.message || (res.success ? 'Assigned.' : 'Failed.'));
                if (res.success) {
                    document.getElementById('assignMask').classList.remove('open');
                    if (res.delivery_code) {
                        window.alert('Delivery confirmation code: ' + res.delivery_code +
                            '\n\nShare this code with the recipient. The rider must enter it at the door to mark the package as delivered.');
                    }
                    refresh();
                }
            }).catch(function () { btn.disabled = false; toast('Network error.'); });
        });

        // ---- zone modal ----------------------------------------------------
        function openZoneModal(zone) {
            document.getElementById('zmTitle').textContent = zone ? 'Edit Delivery Zone' : 'Add Delivery Zone';
            document.getElementById('zmId').value = zone ? zone.id : '';
            document.getElementById('zmName').value = zone ? zone.name : '';
            document.getElementById('zmPrice').value = zone ? zone.price : '';
            document.getElementById('zoneMask').classList.add('open');
            document.getElementById('zmName').focus();
        }
        document.getElementById('zoneAddBtn').addEventListener('click', function () { openZoneModal(null); });
        document.getElementById('zmCancel').addEventListener('click', function () {
            document.getElementById('zoneMask').classList.remove('open');
        });
        document.getElementById('zmSave').addEventListener('click', function () {
            var p = new URLSearchParams();
            p.set('action', 'save');
            p.set('id', document.getElementById('zmId').value);
            p.set('zone_name', document.getElementById('zmName').value);
            p.set('price', document.getElementById('zmPrice').value);
            post('ajax/riders/rider_zone_prices_ajax.php', p).then(function (res) {
                if (res.success) {
                    document.getElementById('zoneMask').classList.remove('open');
                    refresh();
                } else {
                    toast(res.message || 'Could not save the zone.');
                }
            });
        });

        // close modals on mask click
        ['assignMask', 'zoneMask'].forEach(function (id) {
            document.getElementById(id).addEventListener('click', function (e) {
                if (e.target === this) this.classList.remove('open');
            });
        });

        // ---- data ----------------------------------------------------------
        var searchTimer = null;
        document.getElementById('dSearch').addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(refresh, 350);
        });

        function refresh() {
            var q = encodeURIComponent(document.getElementById('dSearch').value || '');
            fetch('ajax/riders/rider_dispatch_list_ajax.php?search=' + q, { headers: { 'X-CSRF-Token': CSRF } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d.success) return;
                    data = d;
                    renderOrders();
                    renderZones();
                })
                .catch(function () {});
        }

        refresh();
        setInterval(refresh, 30000);
    })();
    </script>
    <?php include('helpers/languages/translate_to_js.php'); ?>
</body>

</html>
