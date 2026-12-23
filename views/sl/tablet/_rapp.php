<?php
/**
 * Shared pieces of the rider app on a tablet: Today, Jobs, one job, Route, Proof, Wallet, Shifts, Chat, Problems and Me.
 * Data comes from the same functions as the phone screens (views/sl/data/rider_ops.php, rider_stop_screens.php, rider_route.php),
 * which list the signed-in rider's own work only.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once CDP_ROOT . '/views/sl/data/rider_stop_screens.php';
$slPhone['nav'] = 'rider';
$slPhone['scripts'] = array_merge((array) ($slPhone['scripts'] ?? []), ['assets/swiftlane/route-map.js', 'dataJs/sl/tablet/rider.js']);
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/route-map.css')) . '"><link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/tablet/rider.css')) . '">';

if (!function_exists('rx_ic')) {
    function rx_ic(string $i, string $c = ''): string
    {
        return '<i class="ic ' . $c . ' i-' . h($i) . '" aria-hidden="true"></i>';
    }

    /** The red safety button every rider screen has. */
    function rx_sos(): string
    {
        return '<a class="mx-ib rx-sos" href="' . h(sl_route('RiderSafety')) . '" aria-label="SOS, safety help">SOS</a>';
    }

    /** A staff member who opens a rider screen. */
    function rx_notRider(string $title): void
    {
        echo sl_tabletTop($title, 'Rider app') . '<main class="tc"><section class="pn"><div class="none">' . rx_ic('wheel') . '<b>This is the rider app</b><span>Sign in as a rider to see jobs here.</span><a class="tbtn pri" href="' . h(sl_route('RiderDispatch')) . '">Open the dispatch board</a></div></section></main>';
    }

    /** A row of a list: icon, words, something at the right. Tone: gold (default), red, green, blue, plain. */
    function rx_li(string $icon, string $title, string $sub = '', string $right = '', string $href = '', string $attrs = '', string $tone = 'gold', bool $on = false): string
    {
        $in = '<span class="rx-i ' . $tone . '">' . rx_ic($icon) . '</span><span class="tx"><b>' . h($title) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span>' . ($right !== '' ? $right : ($href !== '' ? rx_ic('right', 'ic-sm') : ''));
        return $href !== '' ? '<a class="lr' . ($on ? ' on" aria-current="true' : '') . '" href="' . h($href) . '" ' . $attrs . '>' . $in . '</a>' : '<div class="lr" ' . $attrs . '>' . $in . '</div>';
    }

    /** The four money pages of the rider. */
    function rx_paySeg(string $on): string
    {
        return rx_seg(array_map(fn($x) => [$x[0], sl_route($x[1]), $x[1] === $on], [['Pay', 'RiderWallet'], ['Weeks', 'RiderEarnings'], ['Quests', 'RiderQuests'], ['Ratings', 'RiderRatings']]), 'Money');
    }

    /** What a day of the week earned, as squares. $e = sl_riderEarningsData(). */
    function rx_weekSquares(array $e): string
    {
        global $core;
        require_once CDP_ROOT . '/views/sl/phone/_charts.php';
        $day = fn($i) => date('Y-m-d', strtotime($e['mon'] . " +$i day"));
        $past = fn(array $v) => array_map(fn($i) => $day($i) > date('Y-m-d') ? null : $v[$i], range(0, 6));
        return sl_phoneChartCss() . sl_phoneSquareTable(['x' => array_map(fn($i) => sl_date($day($i), 'D j'), range(0, 6)), 'xl' => array_map(fn($i) => sl_date($day($i), 'l j F'), range(0, 6)), 'title' => 'Earned by day', 'own' => true, 'last' => false, 'note' => $e['spanSub'], 'series' => [[trim('Pay ' . ($core->for_symbol ?? '')), 1, $past($e['dayV'])], ['Trips', 4, $past($e['dayN'])]]]);
    }

    /** Finished trips with the rider's share. */
    function rx_trips(array $trips): string
    {
        $o = '';
        foreach ($trips as $t) $o .= '<a class="lr" href="' . h($t['href']) . '" data-tb-pane><span class="rx-i gold">' . rx_ic('box') . '</span><span class="tx"><b>' . h($t['name']) . '</b><small>' . h(str_replace(' · ', ', ', $t['line'])) . '</small></span><span class="rt"><b>' . h($t['share']) . '</b>' . h(str_replace([' · ', ' 00:00'], [', ', ''], $t['ref'])) . '</span></a>';
        return $o;
    }

    /** Pages of one place side by side in the bar: [label, url, on]. */
    function rx_seg(array $items, string $label): string
    {
        $o = '';
        foreach ($items as [$l, $u, $on]) $o .= '<a href="' . h($u) . '"' . ($on ? ' class="on" aria-current="page"' : '') . '>' . h($l) . '</a>';
        return '<nav class="rx-seg" aria-label="' . h($label) . '">' . $o . '</nav>';
    }

    /** Today's planned route of the rider (sl_riderRouteView()), or null. */
    function rx_plan(): ?array
    {
        static $rv = false;
        global $user, $core;
        if ($rv === false) $rv = sl_userIs('driver') ? (sl_driverAppData($user, $core)['rv'] ?? null) : null;
        return $rv ?: null;
    }

    /**
     * The rider's stops in the order they are ridden: finished, the planned route in its own order, on the way, to start, with dispatch.
     * Adds 'rp' (the stop of the planned route or null), 'grp' (done|route|way|start|dispatch), 'no' (place in the run) and 'next'.
     */
    function rx_stops(array $d): array
    {
        $rv = rx_plan();
        $rp = [];
        foreach ($rv['stops'] ?? [] as $s) $rp[$s['request_id']] = $s;
        $out = [];
        foreach ($d['stops'] ?? [] as $s) {
            $s['rp'] = $s['src'] === 'request' ? ($rp[$s['id']] ?? null) : null;
            $s['grp'] = $s['state'] === 'done' ? 'done' : ($s['state'] === 'failed' ? 'dispatch' : ($s['rp'] && $s['rp']['open'] ? 'route' : ($s['state'] === 'active' ? 'way' : 'start')));
            $s['who'] = $s['name'] === $s['ref'] ? $s['kindTxt'] : $s['name'];
            $out[] = $s;
        }
        $rank = ['done' => 0, 'route' => 1, 'way' => 2, 'start' => 3, 'dispatch' => 4];
        $i = 0;
        foreach ($out as &$s) $s['i'] = $i++;
        unset($s);
        usort($out, fn($a, $b) => ($rank[$a['grp']] <=> $rank[$b['grp']]) ?: ($a['grp'] === 'route' ? $a['rp']['seq'] <=> $b['rp']['seq'] : 0) ?: ($a['i'] <=> $b['i']));
        $n = 0; $next = '';
        // a stop the rider has reached comes before the one planned next
        if ($rv && $rv['onroute'] && $rv['next']) $next = 'd' . $rv['next']['request_id'];
        foreach ($out as $k => $s) {
            $out[$k]['no'] = $s['grp'] === 'dispatch' ? 0 : ++$n;
            if ($next === '' && in_array($s['grp'], ['route', 'way', 'start'], true)) $next = $s['key'];
            $out[$k]['next'] = false;
        }
        foreach ($out as $k => $s) if ($s['key'] === $next) $out[$k]['next'] = true;
        return $out;
    }

    /** Open stops as on Today and Jobs: deliveries to the door count as well, not only the parcels of the office. */
    function rx_open(): int
    {
        global $user, $core;
        return count(array_filter(rx_stops(ro_data($user, $core)), fn($s) => in_array($s['grp'], ['route', 'way', 'start'], true)));
    }

    function rx_find(array $stops, string $key): ?array
    {
        foreach ($stops as $s) if ($s['key'] === $key) return $s;
        return null;
    }

    /** "14:20" today, else "17 Dec, 14:20". */
    function rx_when(string $at): string
    {
        return $at === '' ? '' : sl_date($at, substr($at, 0, 10) === date('Y-m-d') ? 'H:i' : 'j M, H:i');
    }

    /** What stands at the right of a stop: [big, small]. */
    function rx_time(array $s): array
    {
        if ($s['state'] === 'done') return [$s['atTxt'], $s['pickup'] ? 'Collected' : 'Delivered'];
        if ($s['state'] === 'failed') return [$s['payTxt'], 'With dispatch'];
        if ($s['rp']) return [$s['rp']['eta'] ?: $s['payTxt'], $s['rp']['status'] === 'arrived' ? 'You are here' : $s['rp']['leg']];
        return [$s['payTxt'], $s['km'] !== null ? $s['km'] . ' km' : $s['st']];
    }

    function rx_pill(array $s): string
    {
        [$c, $t] = $s['rp'] && $s['rp']['status'] === 'arrived' && $s['state'] !== 'done' ? ['pending', 'Arrived'] : ($s['next'] && $s['state'] !== 'done' ? ['onway', 'Next'] : [$s['cls'], $s['st']]);
        return '<span class="sl-pill ' . h($c) . '">' . h($t) . '</span>';
    }

    /**
     * A street map of stops (assets/swiftlane/route-map.js), mounted by dataJs/sl/tablet/rider.js. Without a connection to the map it draws the stops to scale.
     * $points: [['id', 'seq', 'lat', 'lng', 'label', 'status', 'next' => bool]]. $o: depot, path, line (join the stops), pad [top, right, bottom, left] kept free under cards.
     */
    function rx_map(array $points, string $label, array $o = [], string $inside = ''): string
    {
        $pts = [];
        foreach ($points as $p) $pts[] = ['id' => $p['id'], 'seq' => $p['seq'], 'lat' => $p['lat'], 'lng' => $p['lng'], 'label' => $p['label'], 'status' => $p['status'] ?? 'pending', 'eta' => $p['eta'] ?? null, 'color' => !empty($p['next']) ? '#EA1C24' : '#FAF9F7'];
        $data = ['depot' => $o['depot'] ?? null, 'path' => $o['path'] ?? null, 'riders' => $o['riders'] ?? []];
        if (($o['line'] ?? true) || count($pts) < 2) $data['stops'] = $pts;
        else $data['routes'] = array_map(fn($p) => ['color' => $p['color'], 'stops' => [$p]], $pts); // one route a stop: no line between them
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
        return '<div class="rx-map ' . h($o['class'] ?? '') . '"><div data-rx-map role="group" aria-label="' . h($label) . '"><script type="application/json">' . $json . '</script></div>' . $inside . '</div>';
    }

    /** Buttons over a map: safety, where am I, zoom (hidden while the map is offline), all stops. */
    function rx_mapBtns(): string
    {
        $b = fn($k, $i, $l) => '<button type="button" class="mx-ib" data-rx-zoom="' . $k . '" aria-label="' . $l . '">' . rx_ic($i) . '</button>';
        return '<div class="rx-z">' . rx_sos() . '<button type="button" class="mx-ib" data-rx-me aria-label="Show where I am">' . rx_ic('pin') . '</button>' . $b('in', 'plus', 'Zoom in') . $b('out', 'minus', 'Zoom out') . $b('fit', 'expand', 'Show all stops') . '</div>';
    }

    /** Map point of a stop, or null when it has no coordinates. */
    function rx_point(array $s): ?array
    {
        $g = $s['geo']['stop'] ?? null;
        if (!$g) return null;
        return ['id' => $s['key'], 'seq' => $s['no'] ?: '', 'lat' => $g['lat'], 'lng' => $g['lng'], 'label' => $s['who'], 'status' => $s['state'] === 'done' ? 'delivered' : ($s['state'] === 'failed' ? 'failed' : 'pending'), 'next' => $s['next'], 'eta' => $s['rp']['eta_iso'] ?? null];
    }

    /** One row of a stop list. */
    function rx_row(array $s, string $href, bool $on, string $attrs = 'data-tb-swap'): string
    {
        [$big, $small] = rx_time($s);
        $cls = $s['state'] === 'done' ? 'ok' : ($s['state'] === 'failed' ? 'bad' : ($s['next'] ? 'now' : ''));
        $in = $s['state'] === 'done' ? rx_ic('check') : ($s['state'] === 'failed' ? rx_ic('alert') : (string) $s['no']);
        $sub = $s['pickup'] ? 'Pickup' . ($s['addr'] !== '' ? ', ' . $s['addr'] : '') : ($s['addr'] !== '' ? strtok($s['addr'], ',') . (($a = trim((string) strtok(','))) !== '' ? ', ' . $a : '') : $s['ref']);
        return '<a class="lr' . ($on ? ' on' : '') . '"' . ($on ? ' aria-current="true"' : '') . ' href="' . h($href) . '" ' . $attrs . '><span class="rx-n ' . $cls . '">' . $in . '</span><span class="tx"><b>' . h($s['who']) . '</b><small>' . h($sub) . '</small></span><span class="rt"><b>' . h($big) . '</b>' . h($small) . '</span></a>';
    }

    /** Buttons to call and write to somebody. */
    function rx_reach(array $s, bool $big = false): string
    {
        $c = $big ? ' rx-rb' : '';
        $first = strtok($s['who'], ' ');
        return ($s['tel'] !== '' ? '<a class="mx-ib rx-o' . $c . '" href="' . h($s['tel']) . '" aria-label="Call ' . h($first) . '">' . rx_ic('phone') . '</a>' : '')
            . ($s['wa'] !== '' ? '<a class="mx-ib rx-o' . $c . '" href="' . h($s['wa']) . '" target="_blank" rel="noopener" aria-label="WhatsApp ' . h($first) . '">' . rx_ic('whatsapp') . '</a>' : '');
    }

    /** Small printed facts of the parcels of a stop: [contents or number, number and weight, scanned]. */
    function rx_parcels(array $s): array
    {
        $f = rk_facts($s['parcels'] && isset($s['parcels'][0]['module']) ? $s['parcels'] : []);
        $c = [];
        foreach ($s['rp']['parcels'] ?? [] as $p) $c[($p['module'] ?? 'air') . ':' . (int) ($p['order_id'] ?? 0)] = (string) ($p['contents'] ?? '');
        $out = [];
        foreach ($s['parcels'] as $p) {
            $k = ($p['module'] ?? 'air') . ':' . (int) ($p['id'] ?? 0);
            $what = trim($c[$k] ?? '');
            $out[] = [$what !== '' ? $what : $p['trk'], implode(' · ', array_filter([$what !== '' ? $p['trk'] : '', $f[$k]['w'] ?? '', ($p['module'] ?? 'air') === 'sea' ? 'By sea' : 'By air'])), !empty($p['scanned']), ($p['module'] ?? 'air') === 'sea' ? 'ship' : 'box', $what === ''];
        }
        return $out;
    }

    /** What already happened at a stop and what is still to come (.stp). */
    function rx_steps(array $s): string
    {
        $o = '';
        $done = ro_tripSteps($s);
        $last = count($done) - 1;
        foreach ($done as $i => [$ic, $t, $at]) $o .= '<div class="' . ($i === $last && $s['state'] === 'active' ? 'now' : 'ok') . '"><i>' . rx_ic($s['state'] === 'active' && $i === $last ? $ic : 'check', 'ic-sm') . '</i><b>' . h($t) . '</b><span>' . h(str_replace('Today ', '', $at)) . '</span></div>';
        if ($s['state'] === 'new' && !$s['rp']) $o .= '<div><i>' . rx_ic('truck', 'ic-sm') . '</i><b>Start</b><span></span></div>';
        if (in_array($s['state'], ['new', 'active'], true)) {
            $here = $s['rp'] && $s['rp']['status'] === 'arrived';
            if ($s['rp']) $o .= '<div' . ($here ? ' class="now"' : '') . '><i>' . rx_ic('pin', 'ic-sm') . '</i><b>' . ($here ? 'You are here' : 'Arrive') . '</b><span>' . h($s['rp']['eta']) . '</span></div>';
            $o .= '<div><i>' . rx_ic('check', 'ic-sm') . '</i><b>' . h($s['src'] === 'request' ? 'Code, photo and name' : ($s['pickup'] ? 'Name of who hands it over' : 'Name and photo')) . '</b><span></span></div>';
        }
        return $o === '' ? '' : '<div class="stp">' . $o . '</div>';
    }

    /** The main actions of a stop, as links and buttons of the existing pages and endpoints. */
    function rx_actions(array $s, int $held): string
    {
        $rv = rx_plan();
        $nav = $s['nav'] !== '' ? $s['nav'] : '';
        $go = fn(string $cls) => $nav !== '' ? '<a class="tbtn ' . $cls . '" href="' . h($nav) . '" target="_blank" rel="noopener">' . rx_ic('route') . 'Navigate</a>' : '';
        $problem = '<a class="tbtn rx-sq" href="' . h(rk_url('issue', $s['key'])) . '" aria-label="Report a problem">' . rx_ic('alert') . '<span>Problem</span></a>';
        if ($s['state'] === 'done') return '<a class="tbtn pri rx-go" href="' . h($s['donePage']) . '" data-tb-pane>' . rx_ic('check') . 'See the trip</a>';
        if ($s['state'] === 'failed') return '<a class="tbtn rx-go" href="' . h(sl_route('RiderChat')) . '">' . rx_ic('message') . 'Message dispatch</a><a class="tbtn pri rx-go" href="' . h(rk_url('return')) . '">' . rx_ic('reply') . 'Take it back to the hub</a>';
        if ($held) return $problem . '<a class="tbtn red rx-go" href="' . h(rk_url('hold', $s['key'])) . '" data-tb-pane>' . rx_ic('lock') . 'See the hold</a>';
        if ($s['rp'] && $s['grp'] === 'route') {
            if (!$rv['onroute']) return $go('') . '<a class="tbtn red rx-go" href="' . h(sl_route('RiderMap', ['view' => 'load'])) . '">' . rx_ic('scan') . 'Load the parcels to start</a>';
            $mine = $s['rp']['status'] === 'arrived';
            return ($s['state'] === 'active' ? $problem : '') . $go($mine ? 'rx-go' : 'red rx-go') . ($mine ? '<a class="tbtn red rx-go" href="' . h($s['state'] === 'active' ? 'rider_proof.php?id=' . $s['key'] : $s['open'] . '&from=route') . '">' . rx_ic('check') . 'Hand over</a>'
                : '<button type="button" class="tbtn pri rx-go" data-sl-action="ajax/sl/rider_route_ajax.php" data-p-op="arrive" data-p-route_id="' . (int) $rv['id'] . '" data-p-stop_id="' . (int) $s['rp']['id'] . '" data-sl-reload>I have arrived</button>');
        }
        if ($s['pickup']) return $problem . $go('rx-go') . '<a class="tbtn red rx-go" href="' . h($s['open']) . '">' . rx_ic('check') . 'Record the collection</a>';
        if ($s['state'] === 'new') {
            $door = $s['src'] === 'request';
            return '<a class="tbtn rx-sq" href="' . h(sl_route('RiderScan', ['id' => $s['key']])) . '">' . rx_ic('scan') . '<span>Scan first</span></a>' . $go('')
                . '<button type="button" class="tbtn red rx-go" data-sl-action="ajax/sl/' . ($door ? 'delivery_ajax.php' : 'rider_ajax.php') . '" data-p-op="' . ($door ? 'start' : 'onroute') . '" data-p-id="' . (int) $s['id'] . '" data-sl-confirm="' . h(($s['n'] === 1 ? 'Is the parcel' : 'Are all ' . $s['n'] . ' parcels') . ' with you? This starts the delivery.') . '" data-sl-reload>' . rx_ic('truck') . 'I have ' . ($s['n'] === 1 ? 'it' : 'them') . ', start</button>';
        }
        return $problem . $go('red rx-go') . '<a class="tbtn pri rx-go" href="' . h($s['src'] === 'request' ? 'rider_proof.php?id=' . $s['key'] : $s['open']) . '">Hand over</a>';
    }

    /** One stop with its map, facts, parcels, steps and actions: the detail beside the job list, and the page of one job. */
    function rx_job(array $s, bool $back = true): string
    {
        $rv = rx_plan();
        $rp = $s['rp'];
        $held = count(rk_heldParcels($s));
        $p = rx_point($s);
        $from = $s['geo']['from'] ?? null;
        if ($rp) { // from the stop before it on the route, else from where the route starts
            $o = $rv['json']['map']['depot'] ?? null;
            foreach ($rv['stops'] as $x) if ($x['seq'] < $rp['seq'] && $x['lat']) $o = ['lat' => $x['lat'], 'lng' => $x['lng'], 'label' => $x['name']];
            $from = $o ?? $from;
        }
        $facts = $s['state'] === 'done' ? [['Finished', $s['atTxt']], ['You got', $s['payTxt']]] : array_filter([$rp && $rp['eta'] !== '' ? ['Arrive', $rp['eta']] : null, ['Distance', $rp ? $rp['leg'] : ($s['km'] !== null ? $s['km'] . ' km' : 'Not set')], ['Your pay', $s['payTxt']]]);
        $box = '<div class="rx-eta">' . implode('', array_map(fn($f) => '<span><small>' . h($f[0]) . '</small><b>' . h($f[1]) . '</b></span>', $facts)) . '</div>';
        $map = $p ? rx_map([['next' => true] + $p], 'Map of ' . $s['who'], ['depot' => $from, 'class' => 'rx-mp'], $box) : '<div class="rx-mp rx-nomap">' . rx_ic('pin') . '<span>' . h($s['addr'] !== '' ? $s['addr'] : 'No address yet. Ask dispatch.') . '</span>' . $box . '</div>';
        $kv = [];
        if ($s['collect'] && $s['state'] !== 'done') $kv[] = ['Collect at the door', $s['feeTxt']];
        elseif ($s['collect']) $kv[] = ['Delivery fee', $s['feeTxt'] . ($s['collected'] ? ', collected' : '')];
        else $kv[] = ['Delivery fee', $s['feeTxt']];
        $kv[] = ['Your share', $s['payTxt'] . ($s['pct'] ? ', ' . $s['pct'] . '%' : '')];
        if ($rp && $rp['window'] !== '') $kv[] = ['Window', $rp['window'] . ($rp['late'] && $rp['open'] ? ', may be late' : '')];
        if ($rp && $rp['priority'] >= 1) $kv[] = ['Priority', $rp['priority'] >= 2 ? 'Urgent' : 'High'];
        $kv[] = [$s['src'] === 'request' ? 'Delivery' : 'Shipment', str_replace('Delivery ', '', $s['ref'])];
        if ($s['phone'] !== '') $kv[] = ['Phone', $s['phone']];
        if ($s['receiver'] !== '') $kv[] = ['Received by', $s['receiver']];
        if ($s['from'] !== '') $kv[] = ['From', $s['from']];
        $why = $s['state'] === 'failed' ? trim((string) ($s['src'] === 'request' ? sl_scalar("SELECT note FROM cdb_delivery_events WHERE request_id = :i AND state = 'failed' ORDER BY id DESC LIMIT 1", [':i' => $s['id']], '') : '')) : '';
        $par = '';
        foreach (rx_parcels($s) as [$a, $b, $ticked, $ic, $mono]) $par .= '<div class="rx-it"><span class="rx-i">' . rx_ic($ic) . '</span><span class="tx"><b' . ($mono ? ' class="mono"' : '') . '>' . h($a) . '</b><small>' . h($b) . '</small></span>' . ($s['state'] === 'done' ? '' : '<span class="sl-pill ' . ($ticked || $s['state'] === 'active' ? 'onway' : 'plain') . '">' . ($s['state'] === 'active' ? 'With you' : ($ticked ? 'Ticked' : 'To check')) . '</span>') . '</div>';
        $steps = rx_steps($s);
        return $map . '<div class="rx-hd">' . ($back ? '<button type="button" class="mx-ib tb-up" data-tb-list aria-label="Back to the list">' . rx_ic('left') . '</button>' : '') . '<div class="tx wr"><h2>' . h($s['who']) . '</h2><small>' . h($s['addr'] !== '' ? $s['addr'] : 'Address not supplied') . '</small></div>' . rx_reach($s, true) . rx_pill($s) . '</div>'
            . '<div class="rx-bd" data-tb-scroll="job"><div>'
            . ($held ? '<a class="note bad" href="' . h(rk_url('hold', $s['key'])) . '" data-tb-pane>' . rx_ic('lock') . '<span>Accounts has a hold on ' . ($held === 1 ? 'a parcel' : $held . ' parcels') . '. Do not hand over yet.</span></a>' : '')
            . ($s['state'] === 'failed' ? '<div class="note bad">' . rx_ic('alert') . '<span>' . h($why !== '' ? $why : 'The attempt failed. Dispatch decides what happens next.') . '</span></div>' : '')
            . ($s['note'] !== '' ? '<p class="rx-nt">' . h($s['note']) . '</p>' : '')
            . '<div class="kv">' . implode('', array_map(fn($k) => '<div><small>' . h($k[0]) . '</small><b>' . h($k[1]) . '</b></div>', $kv)) . '</div></div>'
            . '<div>' . ($par !== '' ? '<h3>' . ($s['n'] === 1 ? 'Parcel' : 'Parcels') . '</h3>' . $par : '') . ($steps !== '' ? '<h3>So far</h3>' . $steps : '')
            . ($s['src'] === 'request' && $s['state'] === 'active' && sl_tableExists('cdb_rider_positions') ? '<div class="rx-it rx-sh"><span class="rx-i">' . rx_ic('pin') . '</span><span class="tx wr"><b>Your location</b><small data-rx-share-say role="status">Dispatch can follow this delivery while you share it</small></span><button type="button" class="tbtn" data-rx-share="' . (int) $s['id'] . '" aria-pressed="false">Share</button></div>' : '')
            . '</div></div><div class="rx-ft">' . rx_actions($s, $held) . '</div>';
    }

    /** The page of one job when it is opened by its own address. */
    function rx_jobPage(?array $d, string $key, string $gone = 'This job is no longer yours'): void
    {
        $s = rx_find(rx_stops($d), $key);
        echo sl_tabletTop($s ? ($s['pickup'] ? 'Pickup' : 'Drop-off') : 'Job', $s ? $s['ref'] : '', rx_sos() . '<a class="tbtn" href="' . h(sl_route('RiderMap')) . '">' . rx_ic('route') . 'Route</a>', sl_route('RiderQueue'));
        echo $s ? '<main class="tc fit"><section class="pn clip rx-d rx-one" aria-label="Job">' . rx_job($s, false) . '</section></main>'
            : '<main class="tc"><section class="pn"><div class="none">' . rx_ic('box') . '<b>' . h($gone) . '</b><span>It was finished, cancelled or given to another rider.</span><a class="tbtn pri" href="' . h(sl_route('RiderQueue')) . '">See my jobs</a></div></section></main>';
    }
}
