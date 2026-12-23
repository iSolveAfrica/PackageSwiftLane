<?php
/** T-Delivery: what the four delivery screens share (requests, offers, prices, zones): the header with its views and the words of a request. */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/helpers/sl_phone_centres.php';
require_once CDP_ROOT . '/helpers/delivery_service.php';
require_once CDP_ROOT . '/views/sl/phone/_e.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/tablet/ops.js';
if (!function_exists('sl_opDelTop')) {
    function sl_opDelTop(string $on, string $sub, $user): string
    {
        $boss = !dl_agency() && $user->cdp_hasPermission(['manage_freight', 'manage_rider_fees']);
        $v = ['requests' => ['Requests', 'delivery_dispatch.php'], 'offers' => ['Offers', 'delivery_offers.php'], 'prices' => ['Prices', 'delivery_prices.php']] + ($boss ? ['zones' => ['Zones', 'delivery_zones.php']] : []);
        $o = '';
        foreach ($v as $k => [$l, $u]) $o .= '<a' . ($k === $on ? ' class="on" aria-current="page"' : '') . ' href="' . $u . '">' . $l . '</a>';
        sl_phoneSheet('more', 'More actions', implode('', array_map('sl_phoneSheetRow', sl_phoneMayRows([
            ['icon' => 'layers', 'label' => 'Dispatch queues', 'href' => 'dispatch_queues.php'], ['icon' => 'route', 'label' => 'Dispatch board', 'href' => sl_route('RiderDispatch')], ['icon' => 'clock', 'label' => 'Running late', 'href' => 'rider_sla.php'], ['icon' => 'pin', 'label' => 'Routes', 'href' => 'route_planner.php'],
            $boss ? ['icon' => 'sliders', 'label' => 'Delivery settings', 'href' => 'delivery_settings.php'] : null, $boss ? ['icon' => 'dollar', 'label' => 'Rider fees', 'href' => sl_route('RiderSettings')] : null,
        ]))));
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/tablet/ops.css')) . '">' . sl_tabletTop('Delivery requests', $sub, '<nav class="op-seg" aria-label="Delivery requests">' . $o . '</nav>' . sl_tabletIcon('more', 'More actions', '', 'data-sheet="more" aria-haspopup="dialog"'));
    }
    function sl_opDelPill(string $st): string
    {
        $p = ['awaiting_price' => ['pending', 'To price'], 'pending' => ['pending', 'New'], 'assigned' => ['sorting', 'Assigned'], 'onroute' => ['transit', 'On route'], 'failed' => ['overdue', 'Failed'], 'delivered' => ['delivered', 'Delivered'], 'cancelled' => ['plain', 'Cancelled']][$st] ?? ['plain', ucfirst(str_replace('_', ' ', $st))];
        return '<span class="sl-pill ' . $p[0] . '">' . $p[1] . '</span>';
    }
    function sl_opN(int $n, string $one, string $many = ''): string
    {
        return sl_num($n) . ' ' . ($n === 1 ? $one : ($many ?: $one . 's'));
    }
    /** Where riders start (route planner settings), for the maps; null when the planner is not installed. */
    function sl_opStart(): ?array
    {
        if (!is_file(CDP_ROOT . '/helpers/route_planner.php')) return null;
        require_once CDP_ROOT . '/helpers/route_planner.php';
        try { $p = rp_startPlace(); } catch (Throwable $e) { return null; }
        return empty($p['lat']) ? null : ['lat' => (float) $p['lat'], 'lng' => (float) $p['lng'], 'label' => (string) ($p['label'] ?? 'Start')];
    }
    function sl_opNotReady(): string
    {
        return '<main class="tc fit"><section class="pn"><div class="none" style="height:100%"><i class="ic i-truck" aria-hidden="true"></i><b>Deliveries are not set up yet</b></div></section></main>';
    }
}
