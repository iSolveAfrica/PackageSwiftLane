<?php
/**
 * Smart Routing pieces shared by the phone and the tablet (SmartRouting) and the rider's own vehicle page (RiderVehicle).
 * Styles: assets/swiftlane/pwa/routing.css. Script: dataJs/sl/phone/routing.js. Data: views/sl/data/smart_routing.php.
 */
require_once __DIR__ . '/_charts.php';
if (!function_exists('rt_css')) {
    function rt_css(): string
    {
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/route-map.css')) . '"><link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/routing.css')) . '">' . sl_phoneChartCss();
    }

    function rt_ic(string $i, string $c = ''): string
    {
        return '<i class="ic ' . $c . ' i-' . h($i) . '" aria-hidden="true"></i>';
    }

    function rt_n(int $n, string $one, string $many = ''): string
    {
        return sl_num($n) . ' ' . ($n === 1 ? $one : ($many ?: $one . 's'));
    }

    function rt_first(string $name): string
    {
        return explode(' ', trim($name))[0];
    }

    function rt_av(array $r, string $cls = ''): string
    {
        return '<span class="rt-av ' . $cls . '" style="--rc:' . h($r['color'] ?? '#8A8780') . '" aria-hidden="true">' . h($r['initials'] ?? '?') . (!empty($r['online']) ? '<i></i>' : '') . '</span>';
    }

    /** A form routing.js sends; when the server says "it does not fit" the form offers to do it anyway. */
    function rt_form(string $op, array $fields, string $inner, string $attrs = ''): string
    {
        $f = '<input type="hidden" name="op" value="' . h($op) . '">';
        foreach ($fields as $k => $v) $f .= '<input type="hidden" name="' . h($k) . '" value="' . h((string) $v) . '">';
        return '<form class="rt-fm" data-rt-form method="post" action="ajax/sl/smart_routing_ajax.php" ' . $attrs . '>' . $f . $inner . '</form>';
    }

    function rt_btn(string $label, string $icon = '', string $cls = '', string $attrs = 'type="submit"'): string
    {
        return '<button class="rt-b ' . $cls . '" ' . $attrs . '>' . ($icon !== '' ? rt_ic($icon) : '') . '<span>' . h($label) . '</span></button>';
    }

    /** A post with nothing to fill in. */
    function rt_act(string $op, array $fields, string $label, string $icon = '', string $cls = '', string $sure = ''): string
    {
        return rt_form($op, $fields, rt_btn($label, $icon, $cls), 'data-rt-one' . ($sure !== '' ? ' data-rt-sure="' . h($sure) . '"' : ''));
    }

    function rt_fld(string $label, string $control): string
    {
        return '<label class="rt-f"><span>' . h($label) . '</span>' . $control . '</label>';
    }

    /** What needs the office today; every row does it or opens it. */
    function rt_todo(array $todo, int $max = 4): string
    {
        if (!$todo) return '';
        $row = function (array $t): string {
            $in = '<span class="rt-ti ' . h($t['tone']) . '">' . rt_ic($t['icon']) . '</span><span class="rt-tx"><b>' . h($t['title']) . '</b>' . ($t['sub'] !== '' ? '<small>' . h($t['sub']) . '</small>' : '') . '</span>';
            if ($t['act'] === 'share') return '<button type="button" class="rt-r" data-sheet="rt-share" aria-haspopup="dialog">' . $in . '<em class="rt-go dark">Share out</em></button>';
            if ($t['act'] === 'send') return '<div class="rt-r"><a class="rt-ra" href="' . h($t['url']) . '">' . $in . '</a>' . rt_act('send_route', ['route_id' => $t['route']], 'Send', '', 'sm') . '</div>';
            return '<a class="rt-r" href="' . h($t['url']) . '">' . $in . rt_ic('right', 'ic-sm') . '</a>';
        };
        $o = implode('', array_map($row, array_slice($todo, 0, $max)));
        if (count($todo) > $max) $o .= '<details class="rt-more"><summary>' . (count($todo) - $max) . ' more</summary>' . implode('', array_map($row, array_slice($todo, $max))) . '</details>';
        return '<section class="rt-todo" aria-label="Needs you">' . $o . '</section>';
    }

    function rt_bar(array $load, string $label = 'Vehicle load'): string
    {
        return '<span class="rt-bar ' . h($load['cls'] ?? 'ok') . '" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . min(100, (int) $load['pct']) . '" aria-label="' . h($label) . '"><i style="width:' . (int) $load['w'] . '%"></i></span>';
    }

    /** A rider of the day with the load of the vehicle. $href: the route, or the rider when there is none. */
    function rt_riderRow(array $r, string $href, string $attrs = '', bool $on = false): string
    {
        return '<a class="rt-rd' . ($on ? ' on" aria-current="true' : '') . '" data-rt-k="' . h($r['group']) . '" data-rt-text="' . h(mb_strtolower($r['name'] . ' ' . $r['vehicle']['typeLabel'] . ' ' . $r['vehicle']['plate'])) . '" href="' . h($href) . '" ' . $attrs . '>' . rt_av($r)
            . '<span class="rt-tx"><b>' . h($r['name']) . '</b><small>' . h(implode(' · ', array_filter([$r['vehicle']['typeLabel'], $r['stops'] ? $r['done'] . ' of ' . rt_n($r['stops'], 'stop') : 'No route']))) . '</small></span><span class="sl-pill ' . h($r['stCls']) . '">' . h($r['stLabel']) . '</span>'
            . '<span class="rt-ld">' . rt_bar($r['load']) . '<small>' . (int) $r['load']['pct'] . '% full</small></span></a>';
    }

    function rt_vehicleSvg(string $type): string
    {
        $v = [
            'bicycle' => '<circle cx="76" cy="118" r="36" class="w"/><circle cx="224" cy="118" r="36" class="w"/><path class="o" d="M76 118 122 62h72l30 56M122 62l30 56h-76M152 118l42-56"/><path class="f" d="M122 62l-8-20M100 40h30M194 62l-8-26h24"/><circle cx="152" cy="118" r="9" class="k"/>',
            'motorbike' => '<circle cx="66" cy="122" r="33" class="w"/><circle cx="236" cy="122" r="33" class="w"/><path class="f" d="M66 122l58-14M236 122 204 48"/><path class="k" d="M118 88h70l8 34c-10 10-26 14-44 14s-30-6-38-18Z"/><path class="b" d="M42 92c10-14 28-18 50-16h66c10-16 24-24 40-24 10 0 16 6 18 14l6 20c-16 0-28 6-34 18H122c-10-8-22-12-38-12-16-2-30-2-42 0Z"/><path class="k" d="M84 66h72l-8 14H88c-8 0-10-10-4-14Z"/><rect class="box" x="30" y="14" width="66" height="50" rx="9"/><path class="p" d="M30 34h66"/><path class="f" d="M204 48l-20-14h-14"/><path class="k" d="M204 46h16c8 0 12 6 12 12s-4 12-12 12h-10Z"/><path class="b" d="M200 104c12-18 32-24 52-20-18 4-30 12-38 26Z"/><circle cx="66" cy="122" r="7" class="k"/><circle cx="236" cy="122" r="7" class="k"/>',
            'car' => '<path class="b" d="M22 112c0-16 10-24 26-26l34-34c6-6 14-8 22-8h64c10 0 18 4 24 10l30 30 40 8c10 2 16 10 16 20v14c0 6-4 10-10 10H32c-6 0-10-4-10-10Z"/><path class="g" d="M92 84 116 58h34v26ZM160 58h10c6 0 10 2 14 6l18 20h-42Z"/><path class="p" d="M154 58v66M24 104h14M262 104h12"/><circle cx="82" cy="136" r="24" class="w"/><circle cx="216" cy="136" r="24" class="w"/>',
            'van' => '<path class="b" d="M14 44c0-8 6-14 14-14h150c10 0 18 4 24 12l32 40 36 10c8 2 14 10 14 18v20c0 6-4 10-10 10H24c-6 0-10-4-10-10Z"/><path class="g" d="M176 46h8c6 0 10 2 14 8l22 30h-44Z"/><path class="l" d="M168 34v100M96 34v100"/><circle cx="70" cy="140" r="24" class="w"/><circle cx="224" cy="140" r="24" class="w"/>',
            'truck' => '<rect class="b" x="10" y="22" width="170" height="104" rx="8"/><path class="b" d="M188 54h44c8 0 14 4 18 10l22 34c4 4 6 10 6 16v14c0 6-4 10-10 10h-80Z"/><path class="g" d="M204 68h24c4 0 8 2 10 6l14 22h-48Z"/><path class="l" d="M10 126h178"/><circle cx="58" cy="140" r="24" class="w"/><circle cx="118" cy="140" r="24" class="w"/><circle cx="234" cy="140" r="24" class="w"/>',
        ];
        return '<svg class="rt-veh" viewBox="0 0 300 172" role="img" aria-label="' . h(ucfirst($type)) . '"><ellipse cx="150" cy="164" rx="128" ry="6" class="sh"/>' . ($v[$type] ?? $v['motorbike']) . '</svg>';
    }

    /** The vehicle: picture, plate, what it takes. $edit: the button that opens the vehicle and paper sheets. */
    function rt_vehicleCard(array $v, bool $edit = false, bool $docs = true): string
    {
        $size = $v['l'] && $v['w'] && $v['h'] ? $v['l'] . ' × ' . $v['w'] . ' × ' . $v['h'] . ' cm' : '';
        $kv = array_filter([['Load', $v['max_kg'] ? srv_wt($v['max_kg']) : ''], ['Space', $v['max_l'] ? srv_num($v['max_l']) . ' L' : ''], ['Pieces', $v['max_n'] ? (string) $v['max_n'] : ''], ['Box', $size]], fn($x) => $x[1] !== '');
        $tags = array_filter([$v['fragile'] ? 'Fragile' : '', $v['cold'] ? 'Cold box' : '', $v['hv'] ? 'High value' : '']);
        $bad = 0;
        foreach ($v['docs'] as $doc) if (($x = srv_expiry($doc['expires'] ?? null)) && $x['cls'] !== 'delivered') $bad++;
        $o = '<section class="rt-card rt-vc" aria-label="Vehicle"><div class="rt-vh"><span class="rt-tx"><small>' . h($v['typeLabel']) . ($v['active'] ? '' : ', out of service') . '</small><b>' . h($v['name']) . '</b></span>' . ($v['plate'] !== '' ? '<span class="rt-pl">' . h($v['plate']) . '</span>' : '') . '</div>' . rt_vehicleSvg($v['type']);
        $o .= '<div class="rt-kv">' . implode('', array_map(fn($x) => '<div><small>' . h($x[0]) . '</small><b>' . h($x[1]) . '</b></div>', $kv)) . '</div>';
        if ($tags) $o .= '<div class="rt-tags">' . implode('', array_map(fn($t) => '<span>' . rt_ic('check', 'ic-sm') . h($t) . '</span>', $tags)) . '</div>';
        if ($docs) $o .= '<div class="rt-bs">' . rt_btn('Documents ' . count($v['docs']), 'file', $bad ? 'warn' : '', 'type="button" data-sheet="rt-docs" aria-haspopup="dialog"') . ($edit ? rt_btn('Edit vehicle', 'edit', '', 'type="button" data-sheet="rt-vehicle" aria-haspopup="dialog"') : '') . '</div>';
        return $o . '</section>';
    }

    function rt_docs(array $docs): string
    {
        $o = '';
        foreach ($docs as $doc) {
            $x = srv_expiry($doc['expires'] ?? null);
            $o .= '<div class="rt-r"><span class="rt-ti ' . ($x && $x['cls'] === 'overdue' ? 'red' : 'gold') . '">' . rt_ic('file') . '</span><span class="rt-tx"><b>' . h($doc['name']) . '</b></span>' . ($x ? '<span class="sl-pill ' . h($x['cls']) . '">' . h($x['text']) . '</span>' : '') . '</div>';
        }
        return $o !== '' ? '<div class="rt-list">' . $o . '</div>' : '<div class="rt-none">' . rt_ic('file') . '<b>No documents yet</b></div>';
    }

    /** The sheets of a rider's page: documents and, for the office, the vehicle with its papers. */
    function rt_vehicleSheets(array $r, bool $edit): void
    {
        $v = $r['vehicle'];
        sl_phoneSheet('rt-docs', 'Documents', '<div class="rt-sh">' . rt_docs($v['docs']) . ($edit ? rt_btn('Change documents', 'edit', '', 'type="button" data-sheet="rt-vehicle" aria-haspopup="dialog"') : '') . '</div>');
        if (!$edit) return;
        [$unit, $f] = srv_unit();
        $in = fn($k, $l, $val, $x = 'type="number" inputmode="decimal" min="0"') => rt_fld($l, '<input name="' . $k . '" value="' . h((string) $val) . '" ' . $x . '>');
        $sw = fn($k, $l, $on) => '<label class="rt-ck"><input type="hidden" name="' . $k . '" value="0"><input type="checkbox" name="' . $k . '" value="1"' . ($on ? ' checked' : '') . '><span>' . $l . '</span></label>';
        $types = '<div class="rt-types" role="radiogroup" aria-label="Type">';
        foreach (['bicycle', 'motorbike', 'car', 'van', 'truck'] as $t) $types .= '<label><input type="radio" name="vehicle_type" value="' . $t . '"' . ($v['type'] === $t ? ' checked' : '') . '><span>' . rt_vehicleSvg($t) . ucfirst($t) . '</span></label>';
        $papers = '';
        foreach (array_merge(array_filter($v['docs'], fn($x) => empty($x['upload'])), [['name' => '', 'expires' => '', 'file_id' => 0]]) as $doc) $papers .= '<div class="rt-doc" data-rt-doc data-file="' . (int) ($doc['file_id'] ?? 0) . '"><input data-k="name" maxlength="60" placeholder="Licence, insurance…" aria-label="Document" value="' . h($doc['name']) . '"><input data-k="expires" type="date" aria-label="Valid to" value="' . h((string) ($doc['expires'] ?? '')) . '"><button type="button" class="rt-x" data-rt-docx aria-label="Remove document">' . rt_ic('x', 'ic-sm') . '</button></div>';
        sl_phoneSheet('rt-vehicle', rt_first($r['name']) . "\u{2019}s vehicle", rt_form('vehicle_save', ['driver_id' => $r['id']] + ($unit === 'lbs' ? ['weight_unit' => 'lb'] : []),
            $types . '</div><div class="rt-two">' . $in('plate', 'Number plate', $v['plate'], 'maxlength="20" autocapitalize="characters" autocomplete="off"') . $in('make_model', 'Make and model', $v['make'], 'maxlength="80" autocomplete="off"')
            . $in('max_kg', 'Load, ' . $unit, round($v['max_kg'] * $f, 1), 'type="number" inputmode="decimal" min="1" step="any"') . $in('max_l', 'Space, litres', $v['max_l'], 'type="number" inputmode="decimal" min="1" step="any"') . $in('max_parcels', 'Most pieces', $v['max_n'], 'type="number" inputmode="numeric" min="1"') . '</div>'
            . '<div class="rt-three">' . $in('cargo_l_cm', 'Length, cm', $v['l']) . $in('cargo_w_cm', 'Width, cm', $v['w']) . $in('cargo_h_cm', 'Height, cm', $v['h']) . '</div>'
            . '<div class="rt-cks">' . $sw('can_fragile', 'Takes fragile', $v['fragile']) . $sw('can_cold', 'Cold box', $v['cold']) . $sw('can_high_value', 'High value', $v['hv']) . $sw('active', 'In service', $v['active']) . '</div>'
            . '<div class="rt-docs" data-rt-docs><b>Documents</b>' . $papers . '</div>' . rt_btn('Save vehicle', '', 'dark wide'), 'data-rt-vehicle'));
    }

    /** How a rider's time was spent. $st = srv_stats(). $ranges = [[label, address, on, title]]. */
    function rt_stats(array $st, array $ranges, string $swap = ''): string
    {
        $o = '<section class="rt-card rt-st" id="rt-stats" aria-label="Time"><div class="rt-h"><h2>Time</h2><nav class="rt-seg" aria-label="Period">';
        foreach ($ranges as [$l, $u, $on, $t]) $o .= '<a href="' . h($u) . '" ' . $swap . ' title="' . h($t) . '" aria-label="' . h($t) . '"' . ($on ? ' class="on" aria-current="true"' : '') . '>' . h($l) . '</a>';
        $o .= '</nav></div>';
        if (!empty($st['empty'])) return $o . '<div class="rt-none">' . rt_ic('clock') . '<b>No work recorded</b></div></section>';
        $GLOBALS['slPhoneSquares'] = true;
        $col = ['onway_s' => 2, 'loading_s' => 1, 'waiting_s' => 4, 'break_s' => 3];
        $o .= '<div class="rt-kv">' . implode('', array_map(fn($x) => '<div><small>' . $x[0] . '</small><b>' . h((string) $x[1]) . '</b></div>', [['Delivered', sl_num($st['delivered'])], ['Failed', sl_num($st['failed'])], ['Distance', $st['distance']], ['Days worked', $st['workedDays']]])) . '</div>';
        $o .= '<h3>A usual day</h3><div class="pc">' . sl_phoneSquares(['rows' => array_map(fn($c) => [$c['label'], $col[$c['k']] ?? 0, $c['s'], '', $c['avg']], $st['cats']), 'total' => 0, 'say' => $st['avgText'], 'unit' => 'a working day']) . '</div>';
        $o .= '<h3>Working time by ' . h($st['unit']) . '</h3>' . sl_phoneSquareTable(['x' => array_column($st['bars'], 'short'), 'xl' => array_column($st['bars'], 'label'), 'say' => array_column($st['bars'], 'text'), 'title' => 'Working time by ' . $st['unit'], 'suf' => ' h', 'last' => true, 'nc' => true, 'series' => [['Worked', 2, array_column($st['bars'], 'hours')]]]);
        return $o . '</section>';
    }

    /** Route of now and the ones before. $sel = srv_ridersView()['sel']. $map: trusted HTML of the map. */
    function rt_routes(?array $now, array $earlier, string $map = '', string $history = '', bool $links = true): string
    {
        $o = '<section class="rt-card" aria-label="Routes"><div class="rt-h"><h2>Routes</h2>' . ($history !== '' ? '<a class="rt-lk" href="' . h($history) . '">History</a>' : '') . '</div>';
        if ($now) {
            $o .= '<a class="rt-r" href="' . h($now['url']) . '"><span class="rt-ti gold">' . rt_ic('route') . '</span><span class="rt-tx"><b>' . h($now['heading']) . '</b><small>' . h($now['from'] . ' to ' . ($now['to'] ?: 'last stop')) . '</small></span><span class="rt-rt"><b>' . (int) $now['done'] . '/' . (int) $now['stops'] . '</b><small>stops</small></span></a>' . $map
                . '<div class="rt-kv">' . implode('', array_map(fn($x) => '<div><small>' . $x[0] . '</small><b>' . h($x[1]) . '</b></div>', [['Distance', $now['distance']], ['Time left', $now['timeLeft']], ['Weight', $now['weight']], ['Space', $now['volume']]])) . '</div>';
        } elseif ($links || !$earlier) $o .= '<div class="rt-none">' . rt_ic('route') . '<b>' . ($links ? 'No route today' : 'No routes yet') . '</b></div>';
        if ($earlier) {
            $o .= ($links ? '<h3>Earlier</h3>' : '') . '<div class="rt-list">';
            foreach ($earlier as $e) {
                $in = '<span class="rt-ti">' . rt_ic('check') . '</span><span class="rt-tx"><b>' . h($e['date']) . '</b><small>' . h($e['from'] . ' to ' . $e['to'] . ' · ' . $e['distance']) . '</small></span><span class="rt-rt"><b>' . (int) $e['delivered'] . '/' . (int) $e['stops'] . '</b><small>delivered</small></span>';
                $o .= $links ? '<a class="rt-r" href="' . h($e['url']) . '">' . $in . '</a>' : '<div class="rt-r">' . $in . '</div>';
            }
            $o .= '</div>';
        }
        return $o . '</section>';
    }

    /** Riders of one kind of vehicle, with their star. $attrs goes on the links. */
    function rt_group(array $g, string $attrs = '', int $on = 0): string
    {
        $o = '<details class="rt-g" open data-rt-group><summary>' . ($g['star'] ? rt_ic('star', 'ic-sm rt-star') : '') . h($g['label']) . '<small>' . count($g['rows']) . '</small>' . rt_ic('down', 'ic-sm') . '</summary>';
        foreach ($g['rows'] as $r) {
            $v = $r['vehicle'];
            $o .= '<div class="rt-gr' . ($on === (int) $r['id'] ? ' on' : '') . '" data-rt-text="' . h(mb_strtolower($r['name'] . ' ' . $v['name'] . ' ' . $v['plate'])) . '"><a class="rt-r" href="' . h($r['href']) . '"' . ($on === (int) $r['id'] ? ' aria-current="true"' : '') . ' ' . $attrs . '>' . rt_av($r) . '<span class="rt-tx"><b>' . h($r['name']) . '</b><small>' . h(implode(' · ', array_filter([$v['name'], $v['plate']]))) . '</small></span><span class="sl-pill ' . h($r['alert'] ? 'overdue' : $r['stCls']) . '">' . h($r['state']) . '</span></a>'
                . '<button type="button" class="rt-fav" data-rt-fav="' . (int) $r['id'] . '" aria-pressed="' . ($r['fav'] ? 'true' : 'false') . '" aria-label="' . h($r['name']) . ', favourite">' . rt_ic('star') . '</button></div>';
        }
        return $o . '</details>';
    }

    /** One route in order. A stop opens its sheet; the ones still to do are moved by their handle, or with the arrow keys on it. */
    function rt_timeline(array $det): string
    {
        $st = $det['start'];
        $move = $det['editable'] && count(array_filter($det['stops'], fn($s) => $s['movable'])) > 1;
        $o = '<ol class="rt-tl" data-rt-stops data-route="' . (int) $det['id'] . '"><li class="rt-s st' . ($st['left'] ? ' done' : '') . '"><span class="rt-no">' . rt_ic('warehouse', 'ic-sm') . '</span><span class="rt-sb"><span class="rt-tx"><b>' . h($st['label']) . '</b><small>' . ($st['left'] ? 'Left' : 'Leaves') . '</small></span><span class="rt-tm">' . h($st['time']) . '</span></span></li>';
        $cur = false;
        foreach ($det['stops'] as $s) {
            $cls = $s['done'] ? ($s['status'] === 'delivered' ? 'done' : 'bad') : ($s['late'] ? 'late' : (!$cur && $det['status'] === 'onroute' ? 'cur' : ''));
            if ($s['open']) $cur = true;
            $say = ['delivered' => 'Delivered', 'failed' => $s['fail'] ?: 'Not delivered', 'returned' => 'Returned', 'arrived' => 'Rider is here'][$s['status']] ?? ($s['late'] ? 'Late' . ($s['window'] ? ', asked ' . $s['window'] : '') : ($s['window'] ? 'Asked ' . $s['window'] : ''));
            $o .= '<li class="rt-s ' . $cls . '"' . ($s['movable'] ? ' data-rt-move="' . (int) $s['id'] . '"' : '') . ' data-op-stop="' . (int) $s['id'] . '" data-rt-k="' . ($s['done'] ? 'done' : 'open') . ($s['late'] ? ' late' : '') . '"><span class="rt-no">' . ($s['done'] ? rt_ic($s['status'] === 'delivered' ? 'check' : 'x', 'ic-sm') : (int) $s['seq']) . '</span>'
                . '<button type="button" class="rt-sb" data-rt-stop="' . (int) $s['id'] . '" aria-haspopup="dialog"><span class="rt-tx"><b>' . h($s['name']) . ($s['hasNote'] ? rt_ic('note', 'ic-sm') : '') . '</b><small>' . h(implode(' · ', array_filter([$s['area'] ?: $s['address'], rt_n($s['n'], 'piece')]))) . '</small>' . ($say !== '' ? '<em>' . h($say) . '</em>' : '') . '</span><span class="rt-tm">' . h($s['time'] ?: '–') . '</span></button>'
                . ($move && $s['movable'] ? '<button type="button" class="rt-hd" data-rt-hd aria-label="Move ' . h($s['name']) . '. Arrow up is earlier, arrow down is later"><i aria-hidden="true"></i></button>' : '') . '</li>';
        }
        $o .= '</ol>';
        return $det['stops'] ? $o : $o . '<div class="rt-none">' . rt_ic('pin') . '<b>No stops yet</b></div>';
    }

    /** Who was told, and how it went. */
    function rt_sent(array $det): string
    {
        $s = $det['sent'];
        if (!$s) return $det['saved'] ? '<div class="rt-sent"><small>Saved ' . h($det['saved']['at']) . ', not sent yet</small></div>' : '<div class="rt-sent"><small>Not sent yet</small></div>';
        $w = ['queued' => ['Queued', 'pending'], 'sending' => ['Sending', 'pending'], 'sent' => ['Sent', 'delivered'], 'delivered' => ['Received', 'delivered'], 'read' => ['Read', 'delivered'], 'failed' => ['Failed', 'overdue'], 'skipped' => ['Not sent', 'plain'], 'cancelled' => ['Cancelled', 'plain']];
        $o = '<div class="rt-sent"><small>' . ($s['changed'] ? 'Changed since it was sent, ' : 'Sent ') . h($s['at']) . ' by ' . h($s['by']) . '</small><span>';
        foreach ($s['channels'] as $c) {
            [$l, $k] = $w[$c['status'] ?? ''] ?? [ucfirst((string) ($c['status'] ?? '')), 'plain'];
            $i = ['app' => 'bell', 'whatsapp' => 'whatsapp', 'sms' => 'sms'][$c['channel'] ?? ''] ?? 'send';
            $o .= '<em class="sl-pill ' . $k . '" title="' . h($c['note'] ?? '') . '">' . rt_ic($i, 'ic-sm') . h((['app' => 'App'][$c['channel'] ?? ''] ?? ($c['label'] ?? '')) . ': ' . strtolower($l)) . '</em>';
        }
        return $o . '</span></div>';
    }

    /** One delivery that can be ticked, or added with one tap. */
    function rt_delivery(array $u, string $mode, int $route = 0): string
    {
        $t = '<span class="rt-tx"><b>' . h($u['name'] ?: 'Delivery ' . $u['id']) . '</b><small>' . h(implode(' · ', array_filter([$u['area'] ?: $u['address'], rt_n($u['n'], 'piece'), $u['weight'], $u['money'], $u['window'], str_replace('_', ' ', implode(', ', $u['handling']))]))) . '</small>' . ($u['with'] !== '' ? '<em>With ' . h($u['with']) . '</em>' : '') . '</span>';
        $k = ' data-rt-text="' . h(mb_strtolower($u['name'] . ' ' . $u['area'] . ' ' . $u['address'] . ' #' . $u['id'])) . '"';
        if ($mode === 'add') return '<div' . $k . '>' . rt_form('add_stop', ['route_id' => $route, 'request_id' => $u['id']], '<button type="submit" class="rt-r"><span class="rt-ti gold">' . rt_ic('box') . '</span>' . $t . '<em class="rt-go">Add</em></button>', 'data-rt-one') . '</div>';
        return '<label class="rt-r rt-pick"' . $k . ' data-with="' . (int) $u['withId'] . '"><input type="checkbox" name="request_ids[]" value="' . (int) $u['id'] . '" data-n="' . (int) $u['n'] . '" data-kg="' . h((string) $u['kg']) . '" data-l="' . h((string) $u['l']) . '" data-cents="' . (int) $u['cents'] . '">' . $t . '</label>';
    }

    /** Sheets of the day and of a route: create, share out, add a stop, one stop, hand over. */
    function rt_sheets(array $d): void
    {
        $past = !empty($d['isPast']);
        $day = $d['date'];
        $hold = $d['hold'];
        $det = $d['detail'] ?? null;
        $starts = '';
        foreach ($d['starts'] as $s) $starts .= '<option value="' . h($s['id']) . '"' . ($s['id'] === $d['startId'] ? ' selected' : '') . '>' . h($s['label']) . '</option>';
        $starts = rt_fld('Start place', '<select name="start_id">' . $starts . '</select>');
        $find = fn(string $to) => '<label class="rt-find">' . rt_ic('search') . '<input type="search" data-rt-find="' . $to . '" placeholder="Name, area or number" aria-label="Find a delivery" autocomplete="off"></label>';
        $none = '<div class="rt-none">' . rt_ic('check') . '<b>Nothing is waiting</b></div>';
        if (!$past) {
            $who = '';
            foreach ($d['riders'] as $r) if ($r['status'] !== 'suspended') $who .= '<label class="rt-who"><input type="radio" name="rider_id" value="' . (int) $r['id'] . '" required' . (!empty($r['sel']) ? ' checked' : '') . '><span>' . rt_av($r) . '<b>' . h(rt_first($r['name'])) . '</b><small>' . h($r['vehicle']['typeLabel']) . '</small><small class="' . ($r['group'] === 'off' ? 'off' : '') . '">' . ($r['routeId'] ? (int) $r['load']['pct'] . '% full' : h($r['stLabel'])) . '</small></span></label>';
            $list = implode('', array_map(fn($u) => rt_delivery($u, 'pick'), array_merge($hold, $d['holdWith'])));
            sl_phoneSheet('rt-create', 'Create a route', rt_form('create_route', ['date' => $day], '<div class="rt-whos" role="radiogroup" aria-label="Rider">' . $who . '</div>'
                . ($list !== '' ? $find('#rt-dels') . '<div class="rt-row"><label class="rt-ck"><input type="checkbox" data-rt-all><span>All</span></label>' . ($d['holdWith'] ? '<label class="rt-ck"><input type="checkbox" data-rt-with><span>Also from other riders</span></label>' : '') . '</div><div class="rt-list" id="rt-dels">' . $list . '</div>' : $none)
                . '<details class="rt-more"><summary>Start place and limits</summary><div class="rt-two">' . $starts . rt_fld('Most stops', '<input type="number" name="max_stops" min="1" max="60" inputmode="numeric" value="' . (int) $d['maxStops'] . '">') . rt_fld('Most pieces', '<input type="number" name="max_pieces" min="1" max="500" inputmode="numeric" placeholder="Vehicle limit">') . ($d['finance'] ? rt_fld('Most to collect, ' . $d['currency'], '<input type="number" name="max_amount" min="0" step="0.01" inputmode="decimal" placeholder="No limit">') : '') . '</div></details>'
                . '<div class="rt-tally" data-rt-tally aria-live="polite" hidden><span></span><span class="rt-bar"><i></i></span></div>' . rt_btn('Create route', 'route', 'dark wide', 'type="submit" data-rt-go disabled'), 'data-rt-create'));
            sl_phoneSheet('rt-share', 'Share out ' . rt_n(count($hold), 'delivery', 'deliveries'), $hold ? '<form class="rt-fm" data-rt-share>' . '<input type="hidden" name="date" value="' . h($day) . '">' . $starts . '<div data-rt-plan aria-live="polite"></div>' . rt_btn('Make the plan', 'wand', 'dark wide') . '</form>' : '<div class="rt-sh">' . $none . '</div>');
        }
        sl_phoneSheet('rt-stop', 'Stop', '<div class="rt-sh" data-rt-stopbox aria-live="polite"></div>');
        if ($det && $det['editable']) {
            sl_phoneSheet('rt-add', 'Add a stop', '<div class="rt-sh">' . ($hold ? $find('#rt-adds') . '<div class="rt-list" id="rt-adds">' . implode('', array_map(fn($u) => rt_delivery($u, 'add', (int) $det['id']), $hold)) . '</div>' : $none) . '</div>');
            if ($det['canChangeRider'] && $det['others']) {
                $o = '';
                foreach ($det['others'] as $r) $o .= '<label class="rt-r rt-pick rad"><input type="radio" name="rider_id" value="' . (int) $r['id'] . '" required>' . rt_av($r) . '<span class="rt-tx"><b>' . h($r['name']) . '</b><small>' . h($r['vehicle']['typeLabel'] . ' · ' . (int) $r['load']['pct'] . '% full') . '</small></span><span class="sl-pill ' . h($r['stCls']) . '">' . h($r['stLabel']) . '</span></label>';
                sl_phoneSheet('rt-give', 'Give this route to', rt_form('change_rider', ['route_id' => $det['id']], '<div class="rt-list">' . $o . '</div>' . rt_btn('Hand over', '', 'dark wide')));
            }
        }
    }

    /** What the script needs to know. */
    function rt_json(array $d): string
    {
        $det = $d['detail'] ?? null;
        $j = ['ajax' => $d['ajax'], 'date' => $d['date'], 'sub' => $d['sub'] ?? '', 'unit' => srv_unit(), 'finance' => !empty($d['finance']), 'currency' => $d['currency'] ?? '', 'route' => $det['id'] ?? 0, 'editable' => !empty($det['editable']), 'riders' => $d['json']['riders'] ?? [], 'removable' => $det ? array_values(array_map(fn($s) => $s['id'], array_filter($det['stops'], fn($s) => $s['removable'] && $det['editable']))) : []];
        return '<script type="application/json" data-rt-json>' . json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) . '</script>';
    }

    /** Map of the day, or of one route with the others left out. */
    function rt_mapData(array $d): array
    {
        $m = $d['json']['map'];
        $det = $d['detail'] ?? null;
        $routes = array_values(array_filter($m['routes'], fn($r) => !$det || (int) $r['id'] === (int) $det['id']));
        if ($det && !$routes) $routes = [['color' => $det['rider']['color'], 'name' => $det['rider']['name'], 'stops' => []]];
        $riders = [];
        foreach ($routes as $r) if (!empty($r['pos'])) $riders[] = ['id' => $r['driver_id'], 'name' => $r['name'], 'lat' => $r['pos']['lat'], 'lng' => $r['pos']['lng'], 'at' => $r['pos']['at'] ?? ($r['pos']['recorded_at'] ?? null), 'color' => $r['color'], 'status' => $r['status']];
        return ['depot' => $det && !empty($routes[0]['depot']) ? $routes[0]['depot'] : $m['depot'], 'routes' => $routes, 'riders' => $riders, 'pins' => $det ? [] : $m['unassigned'], 'tzOffsetMin' => $d['json']['tz'], 'right' => 44];
    }

    /** Map of a rider's route of today. $now = srv_ridersView()['sel']['now']. */
    function rt_miniMap(array $now, array $r): array
    {
        $m = $now['map'];
        return ['depot' => $m['depot'], 'routes' => [['color' => $m['color'], 'name' => $m['name'], 'stops' => $m['stops'], 'path' => $m['path']]], 'riders' => $m['pos'] ? [['id' => $r['id'], 'name' => $r['name'], 'color' => $m['color']] + $m['pos']] : [], 'right' => 44, 'tzOffsetMin' => (int) (date('Z') / 60)];
    }

    function rt_daySeg(array $d, string $attrs = ''): string
    {
        $other = !$d['isToday'] && $d['date'] !== $d['tomorrow'];
        return '<nav class="rt-seg" aria-label="Day"><a href="' . h($d['urls']['today']) . '"' . ($d['isToday'] ? ' class="on" aria-current="date"' : '') . ' ' . $attrs . '>Today</a><a href="' . h($d['urls']['tomorrow']) . '"' . ($d['date'] === $d['tomorrow'] ? ' class="on" aria-current="date"' : '') . ' ' . $attrs . '>Tomorrow</a><label class="' . ($other ? 'on' : '') . '">' . rt_ic('calendar', 'ic-sm') . '<span>' . ($other ? h(sl_date($d['date'], 'D j M')) : 'Day') . '</span><input type="date" data-rt-date value="' . h($d['date']) . '" min="' . h($d['minDate']) . '" max="' . h($d['maxDate']) . '" aria-label="Another day"></label></nav>';
    }
}
