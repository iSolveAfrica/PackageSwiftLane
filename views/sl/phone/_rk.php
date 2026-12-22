<?php
/**
 * Shared start of the rider stop screens (hold, problem, return, sent, collect, location, proof): style sheets,
 * tab, page script and small pieces. Data: views/sl/data/rider_stop_screens.php.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['cls'] = 'rs-r';
$slPhone['tab'] = ($slPhone['tab'] ?? '') ?: 'Jobs';
$slPhone['scripts'][] = 'dataJs/sl/phone/rider_stops.js';
foreach (['phone-rider-flow.css', 'phone-rider-v2.css', 'phone-rider-stops.css'] as $rkCss) echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/' . $rkCss)) . '">';

if (!function_exists('rk_top')) {
    /** App bar with Back and the "..." sheet every rider screen of the design has. $rows: this screen's own rows first. */
    function rk_top(string $title, string $sub, string $back, array $rows = []): string
    {
        return sl_phoneTop($title, $sub, ['back' => $back], sl_phoneMore(array_merge($rows, [
            ['icon' => 'home', 'label' => 'Home', 'href' => sl_route('RiderHome')],
            ['icon' => 'shield', 'label' => 'Safety help', 'href' => sl_route('RiderSafety')],
            ['icon' => 'menu', 'label' => 'Everything', 'href' => sl_route('RiderAccount')],
        ]))) . '<main class="mx-body" id="sl-main" tabindex="-1">';
    }

    /** The customer's name; for a shipment without one, what kind of job it is (its number stands beside it). */
    function rk_who(array $s): string
    {
        return $s['name'] === $s['ref'] ? $s['kindTxt'] : $s['name'];
    }

    function rk_ch(): string
    {
        return '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>';
    }

    function rk_pill(string $cls, string $text): string
    {
        return '<span class="sl-pill ' . h($cls) . '">' . h($text) . '</span>';
    }

    /** "Today 14:03" or "3 Dec, 14:03". */
    function rk_when(string $at): string
    {
        return $at === '' ? '' : (substr($at, 0, 10) === date('Y-m-d') ? sl_date($at, 'H:i') : sl_date($at, 'M j, H:i'));
    }

    /** Call the office (first number) or, without one, the ways to reach dispatch. */
    function rk_call(array $contacts, string $label, string $cls = 'sec'): string
    {
        $c = $contacts[0] ?? null;
        return $c ? '<a class="mx-btn ' . $cls . '" href="' . h($c['tel']) . '"><i class="ic ic-sm i-phone" aria-hidden="true"></i>' . h($label) . '</a>'
            : '<a class="mx-btn ' . $cls . '" href="' . h(sl_route('RiderChat')) . '"><i class="ic ic-sm i-message" aria-hidden="true"></i>Message dispatch</a>';
    }

    /** A line of the "Good to know" lists (.v2-chk). $tone: add | del | ''. */
    function rk_note(string $icon, string $title, string $text, string $tone = ''): string
    {
        return '<div class="v2-chk"><span class="v2-dm ' . $tone . '"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><span><b>' . h($title) . '</b><small>' . h($text) . '</small></span></div>';
    }
}
