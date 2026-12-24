<?php
/**
 * Shared pieces of the nb- phone screens (air and sea control towers, load plan, hand-out log, rider live
 * tracking, Smart Routing, route planner): sparklines, the "More" sheet, the cargo aircraft / container ship
 * figure with real bay counts, and a map container that dataJs/sl/phone_nb.js mounts with the project's
 * SLRouteMap (assets/swiftlane/route-map.js: Google / OpenStreetMap tiles from Settings, schematic fallback).
 */
if (!defined('SL_NB_SCRIPTS')) define('SL_NB_SCRIPTS', ['assets/swiftlane/route-map.js', 'dataJs/sl/phone_nb.js']);
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
if (!function_exists('sl_nbSpark')) {

    /** The squares inside a KPI tile (.mx-sp): the last seven values. Empty when there is too little to draw. */
    function sl_nbSpark(array $vals): string
    {
        $vals = array_slice(array_values(array_map('floatval', $vals)), -7);
        if (count(array_filter($vals, fn($v) => $v > 0)) < 3) return '';
        $mx = max($vals);
        $out = '';
        foreach ($vals as $i => $v) $out .= '<i class="' . trim(($v > 0 ? '' : 'z') . ($i === count($vals) - 1 ? ' now' : '')) . '" style="--v:' . (int) round(max(0, $v) / $mx * 100) . '"></i>';
        return $out;
    }

    /** One KPI tile (.mx-kt) with an optional trend note and sparkline. $valueHtml is trusted HTML. */
    function sl_nbKpi(string $icon, string $label, string $valueHtml, string $note = '', string $trend = '', array $spark = []): string
    {
        return '<div class="mx-kt"><div class="mx-kh"><span class="mx-kb"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></div><b>' . $valueHtml . '</b>'
            . ($note !== '' ? '<em class="' . h($trend) . '">' . h($note) . '</em>' : '')
            . ($spark ? '<div class="mx-sp" aria-hidden="true">' . sl_nbSpark($spark) . '</div>' : '') . '</div>';
    }

    /** The design's "More" sheet (#more): home, smart search, notifications, Ask Mr. GEE, full menu, share. */
    function sl_nbMore(string $shareTitle = ''): string
    {
        global $user;
        $row = fn(string $icon, string $label, string $href) => '<a class="mx-row" href="' . h($href) . '"><span class="mx-li"><i class="ic i-' . $icon . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($label) . '</b></span></a>';
        $out = '<section class="mx-card mx-sheet" id="more"><div class="mx-grab" aria-hidden="true"></div><b class="mx-sht">More</b>'
            . $row('grid', 'Home', sl_route('Main'))
            . $row('search', 'Smart search', sl_route('LockerSearch'))
            . $row('bell', 'Notifications', sl_route('Notifications'));
        if (function_exists('sl_navAllowed') && sl_navAllowed('ai:use', [])) $out .= $row('ai', 'Ask ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE'), sl_route('StaffAI'));
        $out .= $row('more', 'Full menu', sl_phoneMenuUrl());
        $out .= '<button type="button" class="mx-row nb-sharebtn" data-mx-share="" data-title="' . h($shareTitle) . '" aria-label="Share this screen"><span class="mx-li"><i class="ic i-send" aria-hidden="true"></i></span><span class="mx-rm"><b>Share</b></span></button></section>';
        return $out;
    }

    /**
     * The cargo aircraft main deck (10 positions) or the container ship (12 bays) of the design, shaded with
     * real counts: $bays = [bay => packages] from the consolidation's saved cargo positions; $tiers = [bay => [tier => n]]
     * for the ship stacks. $sel highlights one bay. Empty positions stay outlined.
     */
    function sl_nbCraft(string $mode, array $bays = [], int $sel = 0, string $label = ''): string
    {
        $font = 'font-family="Figtree, Helvetica, Arial, sans-serif"';
        $peak = max(1, ...array_values($bays ?: [0]));
        if ($mode === 'sea') {
            $svg = '<svg class="nb-craft" viewBox="0 0 360 140" role="img" aria-label="' . h($label ?: 'Container ship with 12 bays') . '">'
                . '<path d="M0 118 Q 45 112 90 118 T 180 118 T 270 118 T 360 118 V140 H0Z" fill="#D7DFE2"/>'
                . '<rect x="292" y="34" width="26" height="36" rx="2" fill="#F7F5F1" stroke="#161615" stroke-width="1.4"/><rect x="298" y="40" width="14" height="6" fill="#161615"/>'
                . '<path d="M30 70 H336 L 322 112 H52 Z" fill="#34322D"/><path d="M30 70 H336 L333 80 H34Z" fill="#B23B2E"/>';
            $colors = ['#2F7FC8', '#F6AD00', '#0EAD78', '#7A5FBF', '#C98A2B', '#161615'];
            for ($b = 1; $b <= 12; $b++) {
                $x = 60 + ($b - 1) * 19;
                $n = (int) ($bays[$b] ?? 0);
                $stack = $n > 0 ? min(3, (int) ceil($n / $peak * 3)) : 0;
                for ($t = 0; $t < $stack; $t++) {
                    $svg .= '<rect data-nb-bay="' . $b . '" x="' . $x . '" y="' . (58 - 12 * $t) . '" width="17" height="11" rx="1.5" fill="' . ($b === $sel ? '#F6AD00' : $colors[($b + $t) % 6]) . '" fill-opacity=".85"' . ($b === $sel ? ' stroke="#161615" stroke-width="1.2"' : '') . '/>';
                }
                if ($stack === 0) $svg .= '<rect data-nb-bay="' . $b . '" x="' . $x . '" y="58" width="17" height="11" rx="1.5" fill="none" stroke="#A9A8A2" stroke-width="1" stroke-dasharray="2 2"/>';
                $svg .= '<text x="' . ($x + 8) . '" y="104" text-anchor="middle" font-size="8" fill="#F7F5F1" ' . $font . '>' . $b . '</text>';
            }
            return $svg . '</svg>';
        }
        $svg = '<svg class="nb-craft" viewBox="0 0 360 140" role="img" aria-label="' . h($label ?: 'Cargo aircraft main deck with 10 positions') . '">'
            . '<path d="M44 70 C 44 52, 66 44, 92 44 H300 L336 62 Q 344 70 336 78 L300 96 H92 C 66 96, 44 88, 44 70Z" fill="#F7F5F1" stroke="#161615" stroke-width="1.6"/>'
            . '<path d="M150 44 L 176 6 H200 L 196 44Z M150 96 L 176 134 H200 L 196 96Z" fill="#F7F5F1" stroke="#161615" stroke-width="1.6" stroke-linejoin="round"/>'
            . '<path d="M70 52 L 58 30 H72 L 90 48Z M70 88 L 58 110 H72 L 90 92Z" fill="#F7F5F1" stroke="#161615" stroke-width="1.4" stroke-linejoin="round"/>'
            . '<path d="M318 64 h8 M318 76 h8" stroke="#161615" stroke-width="1.2"/>';
        for ($p = 1; $p <= 10; $p++) {
            $x = 96 + ($p - 1) * 19;
            $n = (int) ($bays[$p] ?? 0);
            $op = $n > 0 ? round(0.3 + 0.55 * $n / $peak, 2) : 0;
            $on = $p === $sel;
            $svg .= '<g data-nb-bay="' . $p . '"><rect x="' . $x . '" y="48" width="16" height="44" rx="3" fill="' . ($on ? '#F6AD00' : '#161615') . '" fill-opacity="' . ($on ? '0.85' : $op) . '" stroke="' . ($on ? '#F6AD00' : '#A9A8A2') . '" stroke-width="' . ($on ? 2 : 1) . '"/>'
                . '<text x="' . ($x + 8) . '" y="74" text-anchor="middle" font-size="9" font-weight="600" fill="' . ($n > 0 || $on ? '#fff' : '#6F6B63') . '" ' . $font . '>' . $p . '</text></g>';
        }
        return $svg . '<text x="300" y="120" font-size="9" fill="#6F6B63" ' . $font . '>Nose</text><text x="44" y="120" font-size="9" fill="#6F6B63" ' . $font . '>Tail</text></svg>';
    }

    /**
     * A live map tile (.nb-map) for dataJs/sl/phone_nb.js (templates add SL_NB_SCRIPTS to $slPhone['scripts']): $map = SLRouteMap.mount options (depot, stops, routes,
     * riders, path). $overlay: trusted HTML drawn over the map (controls, tally, legend). Without coordinates the
     * tile says so instead of showing an empty map.
     */
    function sl_nbMap(array $map, string $overlay = '', string $label = 'Map', int $height = 230): string
    {
        $has = false;
        foreach (['stops', 'riders'] as $k) foreach ((array) ($map[$k] ?? []) as $p) if (!empty($p['lat']) || !empty($p['lng'])) $has = true;
        foreach ((array) ($map['routes'] ?? []) as $r) foreach ((array) ($r['stops'] ?? []) as $p) if (!empty($p['lat']) || !empty($p['lng'])) $has = true;
        if (!empty($map['depot']['lat'])) $has = true;
        if (!$has) {
            return '<section class="mx-dmap nb-map nb-mapoff" aria-label="' . h($label) . '"><div class="nb-mapc" style="height:' . (int) ($height * 0.6) . 'px"><span class="mx-li"><i class="ic i-pin" aria-hidden="true"></i></span><small>No map positions yet. Pins appear once addresses carry coordinates or riders send their location.</small></div>' . $overlay . '</section>';
        }
        $json = json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
        return '<section class="mx-dmap nb-map" aria-label="' . h($label) . '"><div class="nb-mapc" data-nb-map style="height:' . (int) $height . 'px" role="img" aria-label="' . h($label) . '"><script type="application/json">' . $json . '</script></div>'
            . '<div class="mx-dmc"><button type="button" class="mx-ib" data-nb-zoom="in" aria-label="Zoom in"><i class="ic ic-sm i-plus" aria-hidden="true"></i></button><button type="button" class="mx-ib" data-nb-zoom="fit" aria-label="Fit everything"><i class="ic ic-sm i-expand" aria-hidden="true"></i></button></div>'
            . $overlay . '</section>';
    }
}
