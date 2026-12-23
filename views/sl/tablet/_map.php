<?php
/**
 * The Atlantic with flights, sailings and loads on it, for the tablet screens Shipments and Track.
 * sl_tbMoving() lists what is on its way (freight schedule first, then loads without a departure), sl_tbMap() draws it.
 * Mercator, 1000 x 492.6 units: the same projection as assets/swiftlane/pwa/tablet/atlantic.svg.
 */
require_once CDP_ROOT . '/views/sl/data/track_console.php';
require_once CDP_ROOT . '/views/sl/phone/_desk.php';

if (!function_exists('sl_tbMap')) {
    function sl_tbXY(float $lat, float $lon): array
    {
        $m = rad2deg(log(tan(M_PI / 4 + deg2rad($lat) / 2)));
        return [round(794.5 + $lon * 7.344, 1), round((247 + (44.6 - $m) * 14.87) * .4926, 1)];
    }

    /** Name and place of a port or airport on the schedule; null when we do not know it. */
    function sl_tbPort(string $code): ?array
    {
        static $p = ['JFK' => ['New York', 40.64, -73.78], 'NYC' => ['New York', 40.64, -73.78], 'EWR' => ['New York', 40.64, -73.78], 'NEW YORK' => ['New York', 40.64, -73.78], 'NEWARK' => ['New York', 40.64, -73.78],
            'ATL' => ['Atlanta', 33.64, -84.43], 'ATLANTA' => ['Atlanta', 33.64, -84.43], 'IAH' => ['Houston', 29.76, -95.37], 'HOU' => ['Houston', 29.76, -95.37], 'HOUSTON' => ['Houston', 29.76, -95.37],
            'MIA' => ['Miami', 25.79, -80.29], 'IAD' => ['Washington', 38.95, -77.46], 'SAV' => ['Savannah', 32.08, -81.09], 'ORF' => ['Norfolk', 36.85, -76.29],
            'ACC' => ['Accra', 5.6, -0.17], 'ACCRA' => ['Accra', 5.6, -0.17], 'TEM' => ['Tema', 5.6, 0.0], 'TEMA' => ['Tema', 5.6, 0.0]];
        return $p[mb_strtoupper(trim($code))] ?? null;
    }

    /**
     * On the way now, at most $max: id, name, mode, from, to, pct, late, word, cls, eta, load, n (parcels), sub, href.
     * Flights and sailings need the freight permission; loads follow the permissions of the tracking console.
     */
    function sl_tbMoving($user, $core, int $max = 4): array
    {
        $out = $used = [];
        $sea = sl_moduleEnabled('sea');
        if (sl_deskPage('frsched') !== '' && sl_tableExists('cdb_freight_schedules')) {
            foreach (sl_rows("SELECT id, mode, voyage_no, carrier_name, origin, destination, departs_at, arrives_at, status, capacity_booked, capacity_unit, consolidation_ids FROM cdb_freight_schedules
                WHERE arrived_at IS NULL AND status IN ('in_transit','boarding','delayed') AND COALESCE(arrives_at, departs_at) >= NOW() - INTERVAL 3 DAY" . ($sea ? '' : " AND mode <> 'sea'") . " ORDER BY FIELD(status,'in_transit','delayed','boarding'), COALESCE(arrives_at, departs_at) LIMIT " . $max) as $f) {
                $a = strtotime((string) $f->departs_at); $b = strtotime((string) $f->arrives_at);
                $left = $f->status !== 'boarding' && $a && $a < time();
                $pct = $left && $b > $a ? max(3, min(97, (int) round((time() - $a) / ($b - $a) * 100))) : 0;
                $past = $left && $b && $b < time();
                $late = $f->status === 'delayed';
                $loads = array_values(array_filter(array_map('trim', explode(',', (string) $f->consolidation_ids))));
                $used = array_merge($used, $loads);
                $isSea = $f->mode === 'sea';
                // the schedule may count in kg; weights are shown in the unit of the settings
                $lb = stripos((string) ($core->weight_p ?? 'lbs'), 'lb') === 0 && strtolower((string) $f->capacity_unit) === 'kg';
                $unit = $lb ? (string) ($core->weight_p ?? 'lbs') : $f->capacity_unit;
                if ($lb) $f->capacity_booked = round((float) $f->capacity_booked * 2.20462262);
                $booked = (float) $f->capacity_booked > 0 ? rtrim(rtrim(number_format((float) $f->capacity_booked, 1), '0'), '.') . ' ' . $unit . ' booked' : '';
                $out[] = ['id' => 's' . (int) $f->id, 'name' => $f->voyage_no, 'mode' => $isSea ? 'sea' : 'air', 'from' => (string) $f->origin, 'to' => (string) $f->destination, 'pct' => $pct, 'late' => $late || $past,
                    'word' => $late ? 'Delayed' : ($past ? 'Past its time' : ($f->status === 'boarding' ? 'Boarding' : ($isSea ? 'At sea' : 'In the air'))), 'cls' => $late || $past ? 'overdue' : ($f->status === 'boarding' ? 'pending' : 'transit'),
                    'etaL' => $left ? ($past ? 'Was due' : ($isSea ? 'Docks' : 'Lands')) : 'Leaves', 'eta' => $left && $b ? sl_date($f->arrives_at, date('Y-m-d', $b) === date('Y-m-d') ? 'H:i' : 'D j M, H:i') : sl_date($f->departs_at, 'D j M, H:i'),
                    'who' => (string) $f->carrier_name, 'load' => $loads ? implode(', ', $loads) : '', 'board' => $booked, 'sub' => $booked !== '' ? $booked : (string) $f->carrier_name, 'href' => sl_route('FreightSchedule', ['id' => (int) $f->id])];
            }
        }
        if (count($out) < $max) foreach (sl_trackConsoleData($user, $core, 'consolidations', 12, ['filter' => 'transit'])['items'] as $i) {
            if (count($out) >= $max) break;
            if ($i['arrived'] || in_array($i['code'], $used, true) || ($i['mode'] === 'sea' && !$sea)) continue;
            $det = array_column($i['details'], 1, 0);
            $n = (int) ($det['Parcels inside'] ?? 0);
            $out[] = ['id' => 'c' . $i['mode'] . $i['id'], 'name' => $i['code'], 'mode' => $i['mode'], 'from' => $i['from']['code'], 'to' => $i['to']['code'], 'pct' => (int) $i['pct'], 'late' => (bool) $i['late'],
                'word' => $i['late'] ? 'Late' : ($i['mode'] === 'sea' ? 'At sea' : 'On the way'), 'cls' => $i['late'] ? 'overdue' : 'transit', 'etaL' => 'Due', 'eta' => $i['eta'], 'who' => '', 'load' => $i['code'],
                'board' => $n . ($n === 1 ? ' parcel' : ' parcels'), 'sub' => $n . ($n === 1 ? ' parcel · ' : ' parcels · ') . $i['weight'], 'href' => $i['href']];
        }
        return $out;
    }

    /** Place names of a line: "New York to Accra". */
    function sl_tbWay(array $m): string
    {
        return (sl_tbPort($m['from'])[0] ?? $m['from']) . ' to ' . (sl_tbPort($m['to'])[0] ?? $m['to']);
    }

    /** The map. $on: id of the chosen line. $pins: what stands on the map ('' = every line, 'on' = only the chosen one). $pin: attributes for a pin. */
    function sl_tbMap(array $moving, string $on, bool $onlyOn = false, ?callable $pin = null): string
    {
        $arcs = $pins = '';
        $city = [];
        $same = [];
        foreach ($moving as $m) {
            $sea = $m['mode'] === 'sea';
            $lane = sl_tcLanes()[$sea ? 'sea' : 'air'];
            $a = sl_tbPort($m['from']) ?? [$lane['from']['city'], $lane['from']['lat'], $lane['from']['lon']];
            $b = sl_tbPort($m['to']) ?? [$lane['to']['city'], $lane['to']['lat'], $lane['to']['lon']];
            [$ax, $ay] = sl_tbXY($a[1], $a[2]); [$bx, $by] = sl_tbXY($b[1], $b[2]);
            $n = $same[$ax . $bx . $sea] = ($same[$ax . $bx . $sea] ?? -1) + 1;
            $bow = ($sea ? 150 + 34 * $n : -(100 - 55 * $n)); // flights bow north, ships south; two on one line keep apart
            $cx = ($ax + $bx) / 2 + ($sea ? -20 : 40); $cy = ($ay + $by) / 2 + $bow;
            $t = $m['pct'] / 100;
            $px = (1 - $t) ** 2 * $ax + 2 * $t * (1 - $t) * $cx + $t * $t * $bx; $py = (1 - $t) ** 2 * $ay + 2 * $t * (1 - $t) * $cy + $t * $t * $by;
            $is = $m['id'] === $on;
            $line = '<path data-m="' . h($m['id']) . '" class="ts-arc' . ($is ? ' on' : '') . '" d="M' . $ax . ' ' . $ay . 'Q' . round($cx, 1) . ' ' . round($cy, 1) . ' ' . $bx . ' ' . $by . '"/>';
            $arcs = $is ? $arcs . $line : $line . $arcs;
            foreach ([[$a, $ax, $ay], [$b, $bx, $by]] as [$c, $x, $y]) {
                $k = round($x / 12) . '/' . round($y / 12);
                $city[$k] ??= ['x' => $x, 'y' => $y, 'n' => []];
                $city[$k]['n'][$c[0]] = $c[0];
            }
            if ($onlyOn && !$is) continue;
            $tag = $pin ? 'button type="button" ' . $pin($m) : 'span';
            $pins .= '<' . $tag . ' class="pinn ts-mv' . ($is ? ' gd' : '') . '" style="left:' . round($px / 10, 2) . '%;top:' . round($py / 4.926, 2) . '%"' . ($pin ? ' aria-label="' . h($m['name'] . ', ' . $m['word']) . '"' : '') . '><i class="ic i-' . ($sea ? 'ship' : 'plane') . '" aria-hidden="true"></i></' . strtok($tag, ' ') . '>';
        }
        foreach ($city as $c) $pins = '<span class="ts-city ' . ($c['x'] < 500 ? 'l' : 'r') . '" style="left:' . round($c['x'] / 10, 2) . '%;top:' . round($c['y'] / 4.926, 2) . '%">' . h(implode(' and ', $c['n'])) . '</span>' . $pins;
        return '<div class="ts-atl"><svg viewBox="0 0 1000 492.6" aria-hidden="true"><use class="ts-land" href="' . h(cdp_asset('assets/swiftlane/pwa/tablet/atlantic.svg')) . '#land"/>' . $arcs . '</svg>' . $pins . '</div>';
    }
}
