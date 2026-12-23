<?php
/**
 * Charts of a phone or tablet screen, all drawn as squares. sl_phoneChartDeck(sl_phoneCharts($user, [...ids])) prints them;
 * dataJs/sl/phone/charts.js makes them answer to touch. Two forms: a day grid (type "grid", a year of days) and a hundred
 * squares split by share (type "parts"). A chart with 'half' takes half the width of a phone.
 */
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
     * A hundred squares split by share, each part with its own row: $c['rows'] = [[label, colour 0-5, number, address or '']], $c['total'], $c['unit'].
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
            $sq .= str_repeat('<i class="c' . (int) $k . '" data-q="' . $i . '"></i>', $n[$i]);
            $in = '<i class="c' . (int) $k . '"></i><span>' . h($l) . '</span><b>' . h(($c['pre'] ?? '') . sl_num($v)) . '</b><small>' . ($sum > 0 ? round($v / $sum * 100) : 0) . '%</small>';
            $rows .= $u !== '' ? '<a data-qr="' . $i . '" href="' . h($u) . '">' . $in . '</a>' : '<div data-qr="' . $i . '">' . $in . '</div>';
        }
        return '<div class="sqs" data-sq><div class="agn" aria-live="polite"><b data-sq-n>' . h(($c['pre'] ?? '') . sl_num($c['total'])) . '</b><span><strong data-sq-t>' . h($c['unit'] ?? 'open shipments') . '</strong></span></div>' . ($sq !== '' ? '<div class="sq" aria-hidden="true">' . $sq . '</div>' : '') . '<div class="pc-rows">' . $rows . '</div></div>';
    }

    /** Things compared as rows of squares: [[label, number, address or '', colour 1-5, text instead of the number]]. The longest has twenty squares. */
    function sl_phoneSquareRows(array $rows): string
    {
        $top = max(1, ...array_map(fn($r) => (float) $r[1], $rows ?: [[0, 1]]));
        $o = '';
        foreach ($rows as $r) {
            $n = $r[1] > 0 ? max(1, (int) round($r[1] / $top * 20)) : 0;
            $in = '<div><b>' . h($r[0]) . '</b><strong>' . h($r[4] ?? sl_num($r[1])) . '</strong></div><div class="sqr c' . (int) ($r[3] ?? 1) . '" aria-hidden="true">' . str_repeat('<i class="f"></i>', $n) . str_repeat('<i></i>', 20 - $n) . '</div>';
            $o .= ($r[2] ?? '') !== '' ? '<a href="' . h($r[2]) . '">' . $in . '</a>' : '<div>' . $in . '</div>';
        }
        return '<div class="sqrs">' . $o . '</div>';
    }
}
