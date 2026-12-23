<?php
/**
 * Parts of the customer screens on a tablet: pictures of what is in a parcel, the route on a map of the world, and the stylesheet.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/phone/_ca_more.php';
require_once CDP_ROOT . '/views/sl/phone/_e.php';
require_once CDP_ROOT . '/views/sl/data/track_console.php';
$slPhone['nav'] = 'customer';
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/tablet/cust.css')) . '">';

if (!function_exists('sl_cuArt')) {
    /** The picture for a description such as "Laptop and charger"; boxes when no word is known. */
    function sl_cuArt(string $what, string $cls = '', string $tag = 'span'): string
    {
        static $words = ['laptop' => 'laptop|macbook|notebook|computer', 'tablet' => 'tablet|ipad|kindle', 'headphones' => 'headphone|earphone|earbud|airpod|headset', 'phone' => 'phone|iphone|samsung|mobile',
            'books' => 'book|novel|magazine', 'shoes' => 'shoe|trainer|sneaker|boot|sandal|slipper', 'jacket' => 'coat|jacket|hoodie|sweater|shirt', 'dress' => 'dress|cloth|skirt|fashion|lace', 'suitcase' => 'suitcase|luggage|trolley',
            'bag' => 'bag|purse', 'bed' => 'bed|duvet|pillow|mattress|sheet', 'speaker' => 'speaker|stereo|radio|sound', 'generator' => 'generator|engine|motor|pump', 'dryer' => 'dryer|clipper|straighten|wig',
            'pot' => 'kitchen|pot|fryer|cooker|pan|blender|kettle', 'mirror' => 'mirror', 'gift' => 'gift|toy|present'];
        $art = 'boxes';
        $at = PHP_INT_MAX; // the first thing named
        foreach ($words as $k => $w) if (preg_match('/\b(' . $w . ')(s|es)?\b/i', $what, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $at) [$art, $at] = [$k, $m[0][1]];
        return '<' . $tag . ' class="cu-art cu-a-' . $art . ($cls !== '' ? ' ' . $cls : '') . '" aria-hidden="true"></' . $tag . '>';
    }

    /**
     * What is inside each of the customer's own parcels: ['a12' => 'Shoes', 'p7' => 'Laptop and 2 more'].
     * $keys: 'a' (cdb_add_order) or 'p' (cdb_customers_packages) and the order id, from a list already limited to the customer.
     */
    function sl_cuWhat(array $keys): array
    {
        $out = [];
        foreach (['a' => 'cdb_add_order_item', 'p' => 'cdb_customers_packages_detail'] as $k => $tbl) {
            $ids = array_values(array_unique(array_filter(array_map(fn($x) => $x[0] === $k ? (int) substr($x, 1) : 0, $keys))));
            if (!$ids || !sl_tableExists($tbl)) continue;
            $b = $names = [];
            foreach ($ids as $i => $id) $b[':i' . $i] = $id;
            foreach (sl_rows('SELECT order_id, order_item_description AS d FROM ' . $tbl . ' WHERE order_id IN (' . implode(',', array_keys($b)) . ') ORDER BY order_item_id', $b) as $r) if (trim((string) $r->d) !== '') $names[(int) $r->order_id][] = trim((string) $r->d);
            foreach ($names as $id => $n) $out[$k . $id] = ucfirst(mb_strimwidth($n[0], 0, 60, '…')) . (count($n) > 1 ? ' and ' . (count($n) - 1) . ' more' : '');
        }
        return $out;
    }

    /** A place on assets/swiftlane/maps/land.svg. */
    function sl_cuPoint(array $p): array
    {
        return [10.025 * ($p['lon'] + 104.7), 10.017 * (65.9 - $p['lat'])];
    }

    /**
     * The lane of a parcel on the world map and how far along it is ($t 0..1). $boxes: ['wd' => [width, height, [top, right, bottom, left]], 'up' => …],
     * the size on screen held sideways and upright, with the room to keep free around the route.
     */
    function sl_cuMap(string $mode, float $t, array $boxes, string $say, string $cls = ''): string
    {
        $sea = strtolower($mode) === 'sea';
        $lane = sl_tcLanes()[$sea ? 'sea' : 'air'];
        $a = sl_cuPoint($lane['from']);
        $b = sl_cuPoint($lane['to']);
        $c = $sea ? [$a[0] + 410, $b[1] + 96] : [$a[0] + 410, $a[1] - 43]; // ships keep to the ocean
        $pts = [];
        for ($i = 0; $i <= 60; $i++) { $s = $i / 60; $u = 1 - $s; $pts[] = [$u * $u * $a[0] + 2 * $u * $s * $c[0] + $s * $s * $b[0], $u * $u * $a[1] + 2 * $u * $s * $c[1] + $s * $s * $b[1]]; }
        $t = max(0.0, min(1.0, $t));
        $at = (int) round($t * 60);
        $u = 1 - $t;
        $m = [$u * $u * $a[0] + 2 * $u * $t * $c[0] + $t * $t * $b[0], $u * $u * $a[1] + 2 * $u * $t * $c[1] + $t * $t * $b[1]];
        $turn = rad2deg(atan2(2 * $u * ($c[1] - $a[1]) + 2 * $t * ($b[1] - $c[1]), 2 * $u * ($c[0] - $a[0]) + 2 * $t * ($b[0] - $c[0]))) + 90;
        $line = fn(array $p) => 'M' . implode('L', array_map(fn($q) => round($q[0], 1) . ' ' . round($q[1], 1), $p));
        $xs = array_column($pts, 0);
        $ys = array_column($pts, 1);
        $out = '<div class="cu-map' . ($cls !== '' ? ' ' . $cls : '') . '" role="img" aria-label="' . h($say) . '">';
        foreach ($boxes as $k => [$w, $hh, $pad]) {
            $z = max((max($xs) - min($xs)) / ($w - $pad[1] - $pad[3]), (max($ys) - min($ys)) / ($hh - $pad[0] - $pad[2]));
            $cx = (min($xs) + max($xs)) / 2 + ($pad[1] - $pad[3]) / 2 * $z;
            $cy = (min($ys) + max($ys)) / 2 + ($pad[2] - $pad[0]) / 2 * $z;
            $put = fn(array $p) => 'translate(' . round($p[0], 1) . ' ' . round($p[1], 1) . ') scale(' . round($z, 3) . ')';
            $vb = array_map(fn($n) => round($n, 1), [$cx - $w * $z / 2, $cy - $hh * $z / 2, $w * $z, $hh * $z]);
            $out .= '<svg class="' . $k . '" viewBox="' . implode(' ', $vb) . '" data-at="' . round($m[0], 1) . ' ' . round($m[1], 1) . '" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><use class="cu-land" href="assets/swiftlane/maps/land.svg#land"/><path class="cu-rb" d="' . $line($pts) . '"/><path class="cu-rd" d="' . $line(array_merge(array_slice($pts, 0, max(1, $at)), [$m])) . '"/>'
                . '<g transform="' . $put($a) . '"><circle class="cu-dt" r="7"/><text y="' . ($t < .06 ? -30 : -16) . '" text-anchor="middle">' . h($lane['from']['city']) . '</text></g><g transform="' . $put($b) . '"><circle class="cu-dt" r="7"/><text y="' . ($t > .93 ? 44 : 30) . '" text-anchor="middle">' . h($lane['to']['city']) . '</text></g>'
                . '<g transform="' . $put($m) . '"><circle class="cu-mv" r="21"/><path class="cu-gl"' . ($sea ? '' : ' transform="rotate(' . round($turn, 1) . ')"') . ' d="' . ($sea ? 'M-9 1h18l-3.5 7h-11zM-6-1v-6h5v6zM1-1v-5h5v5z' : 'M0-10l2.3 6.5 8.2 5v2.3l-8.2-2.3v4.5l2.6 2v2L0 8.7-4.9 10V8l2.6-2V1.5l-8.2 2.3V1.5l8.2-5z') . '"/></g></svg>';
        }
        return $out . '</div>';
    }

    /** One line of a price or a fact. */
    function sl_cuLine(string $label, string $value, string $cls = ''): string
    {
        return '<div class="cu-ln' . ($cls !== '' ? ' ' . $cls : '') . '"><span>' . h($label) . '</span><b>' . h($value) . '</b></div>';
    }
}
