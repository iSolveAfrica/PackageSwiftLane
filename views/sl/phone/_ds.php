<?php
/** Shared pieces of the staff delivery screens (rider_sla, dispatch_queues, delivery_offers, delivery_prices, delivery_zones). */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';
$slPhone['nav'] = 'staff';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/delivery_desk.js';
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-centres.css')) . '"><link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-dispatch.css')) . '">';

if (!function_exists('ds_ch')) {
    function ds_ch(): string
    {
        return '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>';
    }
    function ds_pill(string $cls, string $text): string
    {
        return '<span class="sl-pill ' . h($cls) . '">' . h($text) . '</span>';
    }
    function ds_n(int $n, string $one, string $many = ''): string
    {
        return $n . ' ' . ($n === 1 ? $one : ($many !== '' ? $many : $one . 's'));
    }
    /** The weight unit of the site; stored weights are already in it. */
    function ds_unit(): string
    {
        return trim((string) ($GLOBALS['core']->weight_p ?? '')) ?: 'kg';
    }
    /** First part of an address: the area is enough in a list. */
    function ds_area(string $address): string
    {
        return trim((string) strtok($address, ','));
    }
    /** The other delivery screens this person may open, for the "..." sheet. */
    function ds_links(string $skip, $user): array
    {
        $rows = [];
        $m = dl_manager($user);
        $o = $user->cdp_hasPermission(['dispatch_riders', 'assign_drivers', 'assign_driver_pickup']);
        if ($m || $o) $rows['queues'] = ['icon' => 'layers', 'label' => 'Dispatch queues', 'href' => 'dispatch_queues.php'];
        if ($o) $rows['sla'] = ['icon' => 'clock', 'label' => 'Running late', 'href' => 'rider_sla.php'];
        if ($m) {
            $rows['requests'] = ['icon' => 'truck', 'label' => 'Delivery requests', 'href' => 'delivery_dispatch.php'];
            $rows['prices'] = ['icon' => 'tag', 'label' => 'Price requests', 'href' => 'delivery_prices.php'];
            $rows['offers'] = ['icon' => 'send', 'label' => 'Offer home delivery', 'href' => 'delivery_offers.php'];
        }
        if ($m && !dl_agency() && $user->cdp_hasPermission(['manage_freight', 'manage_rider_fees'])) $rows['zones'] = ['icon' => 'pin', 'label' => 'Delivery zones', 'href' => 'delivery_zones.php'];
        unset($rows[$skip]);
        return array_values($rows);
    }
}
