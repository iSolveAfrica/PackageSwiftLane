<?php
/** The live street map of the rider screens: assets/swiftlane/route-map.js (SLRouteMap.mount options in $map), mounted by dataJs/sl/tablet/ops.js. */
if (!function_exists('sl_opMap')) {
    function sl_opMap(array $map, string $label): string
    {
        $json = json_encode($map, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
        $b = fn($k, $i, $l) => '<button type="button" class="mx-ib" data-op-zoom="' . $k . '" aria-label="' . $l . '"><i class="ic i-' . $i . '" aria-hidden="true"></i></button>';
        return '<div class="op-map"><div data-op-map role="group" aria-label="' . h($label) . '"><script type="application/json">' . $json . '</script></div><div class="op-zoom">' . $b('in', 'plus', 'Zoom in') . $b('out', 'minus', 'Zoom out') . $b('fit', 'expand', 'Show all of it') . '</div></div>';
    }

    /** One stop list (.stp) of a confirmed route: rows [label, sub, right, class ok|now|bad|'' , href]. */
    function sl_opStops(array $rows): string
    {
        $o = '';
        foreach ($rows as $s) $o .= '<div class="' . h($s[3] === 'bad' ? 'op-late' : $s[3]) . '"><i><i class="ic ic-sm i-' . ($s[3] === 'ok' ? 'check' : ($s[3] === 'bad' ? 'x' : 'pin')) . '" aria-hidden="true"></i></i>' . ($s[4] !== '' ? '<a class="op-stl" href="' . h($s[4]) . '" data-tb-pane>' : '<span class="op-stl">') . '<b>' . h($s[0]) . '</b><small>' . h($s[1]) . '</small>' . ($s[4] !== '' ? '</a>' : '</span>') . '<span>' . h($s[2]) . '</span></div>';
        return '<div class="stp">' . $o . '</div>';
    }
}
