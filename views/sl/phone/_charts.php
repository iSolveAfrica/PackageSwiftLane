<?php
/**
 * Charts of a phone or tablet screen, all drawn as squares. sl_phoneChartDeck(sl_phoneCharts($user, [...ids])) prints them;
 * dataJs/sl/phone/charts.js makes them answer to touch. Two forms: a day grid (type "grid", a year of days) and a hundred
 * squares split by share (type "parts"). A chart with 'half' takes half the width of a phone.
 */
require_once CDP_ROOT . '/helpers/sl_device.php';
if (!function_exists('sl_phoneChartDeck')) {
    function sl_phoneChartDeck(array $charts, string $title = 'How it is going'): string
    {
        if (!$charts) return '';
        $o = sl_phoneChartCss() . '<section class="pc"><div class="mx-sec"><h2>' . h($title) . '</h2></div><div class="pc-grid">';
        foreach ($charts as $c) $o .= sl_phoneChartCard($c);
        return $o . '</div></section>';
    }

    /** One chart in its card. */
    function sl_phoneChartCard(array $c): string
    {
        $big = $c['type'] === 'grid' && !empty($c['big']);
        return '<article class="mx-card pc-card' . (!empty($c['half']) ? ' half' : '') . ($big ? ' big' : '') . '">' . sl_phoneChartHead($c) . ($c['type'] === 'parts' ? sl_phoneSquares($c) : sl_phoneDayGrid($c, $big, !$big)) . '</article>';
    }

    function sl_phoneChartCss(): string
    {
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-charts.css')) . '">';
    }

    /** The stylesheet once on a page, for helpers that print a single chart. */
    function sl_phoneChartCssOnce(): string
    {
        static $css = false;
        [$out, $css] = [$css ? '' : sl_phoneChartCss(), true];
        return $out;
    }

    /** Charts of squares anywhere, computer pages included: colours, stylesheet and script come with them, the last two once. */
    function sl_phoneSquareBox(string $html): string
    {
        static $js = false;
        $GLOBALS['slPhoneSquares'] = true; // views/sl/phone/_end.php loads the script there
        $script = $js || sl_isPhone() ? '' : '<script src="' . h(cdp_asset('dataJs/sl/phone/charts.js')) . '" defer></script>';
        $js = true;
        return sl_phoneChartCssOnce() . '<div class="pc">' . $html . '</div>' . $script;
    }

    /** Number of the chart colour (0-5) for a colour of the computer pages, e.g. 'var(--ch-5)'. */
    function sl_phoneTone(string $css): int
    {
        return preg_match('/--ch-([1-6])/', $css, $m) ? [1 => 3, 2 => 2, 3 => 1, 4 => 4, 5 => 5, 6 => 0][(int) $m[1]] : 0;
    }

    /** The same for a row of figures: gold in place of red, which is kept for problems. */
    function sl_phoneRowTone(string $css): int
    {
        return [5 => 1][$t = sl_phoneTone($css)] ?? $t;
    }

    /** Attributes of one square: a chart colour 0-5, or a colour in CSS when the page prints its own names beside it. */
    function sl_phoneSquareColour($k): string
    {
        return is_string($k) ? ' style="--c:' . h($k) . '"' : ' class="c' . (int) $k . '"';
    }

    /**
     * A year of days as squares, weeks across: $c['series'] = [[name, colour 1-5, daily figures]], all of one length, the last one today
     * and the first a Monday (sl_phoneDayGridDays()). $facts adds today, a usual day and the best day (phones);
     * $small leaves out the row of buttons. 'pre' goes before a figure, 'avg' reads a usual day instead of a total, 'good' => 'down' turns the colours of up and down, 'all' => false when the series do not add up.
     */
    function sl_phoneDayGrid(array $c, bool $facts = false, bool $small = false): string
    {
        $s = array_values(array_filter($c['series'], fn($x) => $x[2]));
        if (!$s) return '';
        $col = [1 => 'y', 2 => 'b', 3 => 'g', 4 => 'v', 5 => 'r'];
        $all = ($c['all'] ?? true) && count($s) > 1;
        $data = ['end' => date('Y-m-d'), 'all' => $all, 'pre' => $c['pre'] ?? '', 'avg' => !empty($c['avg']), 'good' => $c['good'] ?? 'up', 's' => array_map(fn($x) => ['n' => $x[0], 'c' => $col[$x[1]] ?? 'g', 'v' => $x[2]], $s)];
        $f = '';
        if (count($s) > 1) {
            $f = '<div class="agf" role="group" aria-label="Which ones">' . ($all ? '<button type="button" class="k-g on" data-f="-1" aria-pressed="true"><i></i>All<b></b></button>' : '');
            foreach ($data['s'] as $i => $x) $f .= '<button type="button" class="k-' . $x['c'] . '" data-f="' . $i . '" aria-pressed="false"><i></i>' . h($x['n']) . '<b></b></button>';
            $f .= '</div>';
        }
        $o = '<div class="ag" data-ag="' . h(json_encode($data, JSON_UNESCAPED_UNICODE)) . '"><div class="agh"><div class="agn" aria-live="polite"><b data-ag-n>&nbsp;</b><span><strong data-ag-t></strong><small data-ag-x></small></span></div>' . $f . '</div>';
        if ($facts) $o .= '<div class="ag3"><button type="button" data-now><small>Today so far</small><b data-ag-td></b></button><div><small>Usual day</small><b data-ag-av></b></div><button type="button" data-hi><small data-ag-bl>Best day</small><b data-ag-bs></b></button></div>';
        $o .= '<div class="agg"><div class="agm" data-ag-m></div><div class="agw">';
        foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $i => $d) $o .= '<button type="button" data-r="' . $i . '" aria-label="Every ' . $d . '">' . substr($d, 0, 3) . '</button>';
        $o .= '</div><div class="agd" data-ag-d tabindex="0" role="group" aria-label="' . h($c['title']) . ', a square a day. Arrow keys move through the days"></div></div>';
        if (!$small) $o .= '<div class="agb" data-ag-b><span class="lg" aria-hidden="true">Quiet<i style="background:var(--a1)"></i><i style="background:var(--a2)"></i><i style="background:var(--a3)"></i><i style="background:var(--a4)"></i>Busy</span><button type="button" class="bz" data-hi>Busiest day</button><button type="button" class="ar" data-pv aria-label="Earlier"><i class="ic ic-sm i-left" aria-hidden="true"></i></button><button type="button" class="ar" data-nx aria-label="Later"><i class="ic ic-sm i-right" aria-hidden="true"></i></button></div>';
        return $o . '</div>';
    }

    function sl_phoneChartHead(array $c): string
    {
        $in = '<span class="mx-kb"><i class="ic ic-sm i-' . h($c['icon']) . '" aria-hidden="true"></i></span><b>' . h($c['title']) . '</b>' . (!empty($c['pill']) ? '<span class="sl-pill ' . h($c['pill'][1]) . '">' . h($c['pill'][0]) . '</span>' : '') . (($c['href'] ?? '') !== '' ? '<i class="ic ic-sm i-right pc-go" aria-hidden="true"></i>' : '');
        return ($c['href'] ?? '') !== '' ? '<a class="pc-h" href="' . h($c['href']) . '">' . $in . '</a>' : '<div class="pc-h">' . $in . '</div>';
    }

    /**
     * A hundred squares split by share, each part with its own row: $c['rows'] = [[label, colour 0-5, number, address or '', words instead of the number]], $c['total'] (or $c['say'], words), $c['unit'].
     * 'bare' => true leaves out the rows, for a page that prints its own; a colour may then be CSS.
     */
    function sl_phoneSquares(array $c): string
    {
        $sum = array_sum(array_map(fn($r) => max(0, (float) $r[2]), $c['rows']));
        $n = $rest = [];
        foreach ($c['rows'] as $i => $r) { // largest remainder, so the squares always add up to a hundred; a part that is there always shows
            $x = $sum > 0 ? max(0, (float) $r[2]) / $sum * 100 : 0;
            $n[$i] = $x > 0 ? max(1, (int) floor($x)) : 0;
            $rest[$i] = $x > 1 ? $x - floor($x) : -1;
        }
        arsort($rest);
        for ($d = 100 - array_sum($n), $k = array_keys($rest); $sum > 0 && $d > 0; $d--) { $n[$k[0]]++; array_push($k, array_shift($k)); }
        while ($sum > 0 && array_sum($n) > 100) $n[array_search(max($n), $n)]--;
        $sq = $rows = '';
        foreach ($c['rows'] as $i => [$l, $k, $v, $u]) {
            $sq .= str_repeat('<i' . sl_phoneSquareColour($k) . ' data-q="' . $i . '"></i>', $n[$i]);
            $in = '<i' . sl_phoneSquareColour($k) . '></i><span>' . h($l) . '</span><b>' . h($c['rows'][$i][4] ?? (($c['pre'] ?? '') . sl_num($v))) . '</b><small>' . ($sum > 0 ? round($v / $sum * 100) : 0) . '%</small>';
            $rows .= $u !== '' ? '<a data-qr="' . $i . '" href="' . h($u) . '">' . $in . '</a>' : '<div data-qr="' . $i . '">' . $in . '</div>';
        }
        return '<div class="sqs" data-sq><div class="agn" aria-live="polite"><b data-sq-n>' . h($c['say'] ?? (($c['pre'] ?? '') . sl_num($c['total']))) . '</b><span><strong data-sq-t>' . h($c['unit'] ?? 'open shipments') . '</strong></span></div>' . ($sq !== '' ? '<div class="sq' . (!empty($c['bare']) ? ' s10' : '') . '" aria-hidden="true">' . $sq . '</div>' : '') . '<div class="pc-rows"' . (!empty($c['bare']) ? ' hidden' : '') . '>' . $rows . '</div></div>';
    }

    /** Things compared as rows of squares: [[label, number, address or '', colour 1-5, text instead of the number]]. The longest has twenty squares; with $top, that figure has. */
    function sl_phoneSquareRows(array $rows, float $top = 0): string
    {
        if ($top <= 0) $top = max(0.01, ...array_map(fn($r) => (float) $r[1], $rows ?: [[0, 1]]));
        $o = '';
        foreach ($rows as $r) {
            $n = $r[1] > 0 ? min(20, max(1, (int) round($r[1] / $top * 20))) : 0;
            $in = '<div><b>' . h($r[0]) . '</b><strong>' . h($r[4] ?? sl_num($r[1])) . '</strong></div><div class="sqr c' . (int) ($r[3] ?? 1) . '" aria-hidden="true">' . str_repeat('<i class="f"></i>', $n) . str_repeat('<i></i>', 20 - $n) . '</div>';
            $o .= ($r[2] ?? '') !== '' ? '<a href="' . h($r[2]) . '">' . $in . '</a>' : '<div>' . $in . '</div>';
        }
        return '<div class="sqrs">' . $o . '</div>';
    }

    /** Shade of a figure among the others, 0 to 4. */
    function sl_phoneShade(float $v, float $lo, float $hi): int
    {
        if ($v <= 0) return 0;
        $g = $hi > $lo ? ($v - $lo) / ($hi - $lo) : 1;
        return $g > .76 ? 4 : ($g > .5 ? 3 : ($g > .25 ? 2 : 1));
    }

    /**
     * Squares for figures by month, week, hour or a few days: a row for each series, a column for each period; a tap reads one column.
     * $c: 'x' => [names of the periods], 'series' => [[name, colour 1-5, figures]], 'pre' => 'GH₵', 'title' => for screen readers, 'note' => 'This year',
     * 'own' => true to shade each row by itself (figures of different kinds), 'avg' => true for figures that must not be added up,
     * 'xl' => long names for the reading, 'suf' => ' ms', 'last' => true reads the latest period until one is tapped, a null figure is 'no data', 'hide' => true shows shades only, 'tone' => ['k-r', …] a colour for each period, 'nc' => true when one column does not follow from the one before,
     * 'cell' => words inside the squares of one series, 'tips' => the whole reading of each period, 'href' => address a tap on a period opens, 'now' => the period with the ring, read until one is tapped,
     * 'month' => '2026-12' draws every series as a calendar page instead; its figures are then the days of that month so far.
     */
    function sl_phoneSquareTable(array $c): string
    {
        $GLOBALS['slPhoneSquares'] = true; // _end.php loads the script
        $link = sl_phoneChartCssOnce();
        $n = count($c['x'] ?? []);
        $series = array_values(array_filter($c['series'], fn($s) => $s[2]));
        if (!$series) return '';
        $month = $c['month'] ?? '';
        if ($month !== '') $n = max(array_map(fn($s) => count($s[2]), $series));
        $ramp = [1 => 'y', 2 => 'b', 3 => 'g', 4 => 'v', 5 => 'r'];
        $range = function (array $v) { $v = array_map(fn($z) => abs((float) $z), $v); $p = array_values(array_filter($v, fn($x) => $x > 0)); sort($p); if (!$p) return [0, 1]; $q = $p[(int) floor((count($p) - 1) * .92)]; $m = end($p); return [$p[0] * .9, ($m > 4 * $q ? $q : $m) * .98]; }; // one very large figure does not turn the others pale
        $all = $range(array_merge(...array_map(fn($s) => array_values($s[2]), $series)));
        $short = function (float $v): string { $a = abs($v); if ($v < 0) $v = $a; return $a >= 1e6 ? rtrim(rtrim(number_format($v / 1e6, 1), '0'), '.') . 'M' : ($a >= 1e4 ? round($v / 1e3) . 'k' : ($a >= 1e3 ? rtrim(rtrim(number_format($v / 1e3, 1), '0'), '.') . 'k' : (string) round($v, $a < 10 ? 1 : 0))); };
        $x = $month !== '' ? array_map(fn($d) => date('j F', strtotime($month . '-' . sprintf('%02d', $d))), range(1, $n)) : array_values($c['x']);
        $hide = !empty($c['hide']);
        $data = $hide ? ['x' => $x, 'hide' => true, 's' => []] : ['x' => array_values($c['xl'] ?? $x), 'pre' => $c['pre'] ?? '', 'suf' => $c['suf'] ?? '', 'last' => !empty($c['last']), 'nc' => !empty($c['nc']), 'now' => $c['at'] ?? $c['now'] ?? null, 'tips' => isset($c['tips']) ? array_values($c['tips']) : null, 'href' => isset($c['href']) ? array_values($c['href']) : null, 'say' => isset($c['say']) ? array_values($c['say']) : null, 'avg' => !empty($c['avg']), 'note' => $c['note'] ?? '', 's' => array_map(fn($s) => array_map('floatval', array_values($s[2])), $series)];
        $small = !sl_isTablet() && $n > 8 && $n < 14 && count($series) === 1; // a phone is too narrow for one row
        $wrap = $month === '' && ($n > 13 || $small); // many periods: rows of squares with the name of the period inside
        $cols = $small ? ($n % 5 === 0 ? 5 : 6) : ($n % 12 === 0 ? 12 : ($n % 7 === 0 ? 7 : 10));
        $key = $body = '';
        if (!$hide) foreach ($series as $i => $s) $key .= '<span class="k-' . ($ramp[$s[1]] ?? 'g') . '">' . (count($series) > 1 ? '<i></i>' . h($s[0]) . ' ' : '') . '<b data-mt-v="' . $i . '"></b></span>';
        foreach ($series as $s) {
            [$lo, $hi] = !empty($c['own']) ? $range($s[2]) : $all;
            $k = 'k-' . ($ramp[$s[1]] ?? 'g');
            $v = array_values($s[2]);
            if ($month !== '') {
                $first = strtotime($month . '-01');
                $body .= '<div class="cal ' . $k . '"><b>' . h($s[0]) . '</b><div class="cald">' . implode('', array_map(fn($d) => '<u>' . $d . '</u>', ['M', 'T', 'W', 'T', 'F', 'S', 'S'])) . str_repeat('<i></i>', (int) date('N', $first) - 1);
                for ($d = 0, $m = (int) date('t', $first); $d < $m; $d++) $body .= isset($v[$d]) ? '<i class="a' . sl_phoneShade((float) $v[$d], $lo, $hi) . '" data-i="' . $d . '" style="--i:' . $d . '">' . ($d + 1) . '</i>' : '<i class="fu">' . ($d + 1) . '</i>';
                $body .= '</div></div>';
            } else {
                if (count($series) > 1) $body .= $wrap ? '<div class="cal"><b>' . h($s[0]) . '</b><div class="mtg wr" style="--n:' . $n . ';--w:' . $cols . '">' : '<b class="mtl">' . h($s[0]) . '</b>';
                for ($i = 0; $i < $n; $i++) {
                    if ($i >= count($v)) { $body .= '<i class="fu">' . ($wrap ? '<em>' . h((string) $x[$i]) . '</em>' : '') . '</i>'; continue; } // not here yet
                    $z = (float) ($v[$i] ?? 0);
                    $body .= '<i class="' . ($z < 0 ? 'k-r' : ($c['tone'][$i] ?? $k)) . ' a' . sl_phoneShade(abs($z), $lo, $hi) . (($c['now'] ?? null) === $i ? ' td' : '') . '" data-i="' . $i . '" style="--i:' . $i . '">' . ($hide ? '' : '<em>' . h(isset($c['cell'][$i]) ? (string) $c['cell'][$i] : ($wrap ? (string) $x[$i] : (array_key_exists($i, $v) && $v[$i] === null ? '–' : ($z < 0 ? '−' : '') . $short($z)))) . '</em>') . '</i>';
                }
                if ($wrap && count($series) > 1) $body .= '</div></div>';
            }
        }
        $act = 'data-mt-g tabindex="0" role="group" aria-label="' . h(($c['title'] ?? 'Figures') . '. Arrow keys move along') . '"';
        if ($month !== '' || ($wrap && count($series) > 1)) $body = '<div class="cals" ' . $act . '>' . $body . '</div>';
        else {
            $step = max(1, (int) ceil((max(array_map('mb_strlen', array_map('strval', $x)) ?: [1]) * 6.4 + 4) / ((count($series) > 1 ? 240 : 310) / $n))); // a name needs room on a phone
            if (count($series) > 1) $body .= '<b></b>';
            if (!$wrap) foreach ($x as $i => $l) $body .= '<u>' . (($n - 1 - $i) % $step === 0 ? h($l) : '') . '</u>';
            $body = '<div class="mtg ' . ($n <= 8 ? 'q8' : ($n <= 13 && !$small ? 'q12' : ($wrap ? 'wr' : 'q30'))) . ($small ? ' big' : '') . ($n < 4 ? ' few' : '') . (count($series) > 1 ? '' : ' one') . '" style="--n:' . $n . ';--w:' . $cols . ';--ch:' . (count($series) > 3 ? 40 : (count($series) > 1 ? 52 : 60)) . 'px" ' . $act . '>' . $body . '</div>';
        }
        return $link . '<div class="mt" data-mt="' . h(json_encode($data, JSON_UNESCAPED_UNICODE)) . '"><div class="mth" aria-live="polite">' . $key . '<small data-mt-d></small></div>' . $body . '</div>';
    }

    /**
     * A week of money, Monday to Sunday: the amount in the square, its day below, a ring on today, a dashed square for a day to come. '' in a week without money.
     * $days: seven rows ['day' => 'Thu', 'date' => 'Thu 24 Dec', 'txt' => '$5', 'sum' => 5.0, 'n' => trips, 'cls' => 'now' | 'fut' | 'sel', 'href' => address (optional)], as ro_week()['days'].
     */
    function sl_phoneWeekSquares(array $days, string $title = 'Earned by day'): string
    {
        $days = array_map(fn($r) => $r + ['day' => $r['l'] ?? substr((string) ($r['date'] ?? ''), 0, 3), 'date' => $r['day'] ?? $r['l'] ?? '', 'txt' => $r['v'] ?? ''], array_values($days)); // the week of the earnings page says l and v
        $num = fn($t) => (float) preg_replace('/[^0-9.]/', '', (string) $t);
        $is = fn($r, $c) => in_array($c, explode(' ', (string) ($r['cls'] ?? '')), true);
        $v = $cell = $tips = [];
        $now = null;
        foreach ($days as $i => $r) {
            if ($is($r, 'fut')) break;
            $v[] = (float) ($r['sum'] ?? $num($r['txt'] ?? ''));
            $cell[] = mb_strlen((string) ($r['txt'] ?? '')) <= 5 ? (string) $r['txt'] : (end($v) >= 1000 ? round(end($v) / 1000, 1) . 'k' : (string) round(end($v)));
            $trips = (int) ($r['n'] ?? 0);
            $tips[] = $r['date'] . ' · ' . ($trips || end($v) > 0 ? $r['txt'] . ' · ' . $trips . ($trips === 1 ? ' trip' : ' trips') : 'no trips');
            if ($is($r, 'now')) $now = $i;
        }
        foreach ($days as $i => $r) if ($is($r, 'sel')) $at = $i;
        if (array_sum($v) <= 0) return '';
        return sl_phoneSquareBox(sl_phoneSquareTable(['x' => array_column($days, 'day'), 'xl' => array_column($days, 'date'), 'series' => [[$title, 1, $v]], 'title' => $title, 'cell' => $cell, 'tips' => $tips, 'now' => $now, 'at' => $at ?? null, 'nc' => true, 'note' => '',
            'href' => array_filter(array_column($days, 'href')) ? array_column($days, 'href') : null]));
    }

    /** One row of squares: figures and the names of their periods. $o as in sl_phoneSquareTable(), 'c' => colour 1-5. */
    function sl_phoneSquareRow(string $title, array $values, array $labels, array $o = []): string
    {
        return sl_phoneSquareTable($o + ['x' => array_values($labels), 'series' => [[$title, $o['c'] ?? 1, array_values($values)]], 'title' => $title, 'last' => true]);
    }
}
