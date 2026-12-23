<?php
/**
 * Interactive charts of a phone screen. sl_phoneChartDeck(sl_phoneCharts($user, [...ids])) prints one 7 / 14 / 30 day
 * switch and the charts under it; dataJs/sl/phone/charts.js draws them. Touch or drag a chart to read one day.
 */
if (!function_exists('sl_phoneChartDeck')) {
    function sl_phoneChartDeck(array $charts, string $title = 'How it is going'): string
    {
        if (!$charts) return '';
        $o = '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-charts.css')) . '"><section class="pc" data-pc data-end="' . date('Y-m-d') . '"><div class="mx-sec"><h2>' . h($title) . '</h2></div><div class="mx-seg pc-seg" role="group" aria-label="Period">';
        foreach ([7, 14, 30] as $n) $o .= '<button type="button" data-pc-days="' . $n . '" aria-pressed="' . ($n === 14 ? 'true' : 'false') . '"' . ($n === 14 ? ' class="on"' : '') . '>' . $n . ' days</button>';
        $o .= '</div><div class="pc-grid">';
        foreach ($charts as $c) $o .= $c['type'] === 'parts' ? sl_phoneChartParts($c) : sl_phoneChartCard($c);
        return $o . '</div></section>';
    }

    function sl_phoneChartHead(array $c): string
    {
        $in = '<span class="mx-kb"><i class="ic ic-sm i-' . h($c['icon']) . '" aria-hidden="true"></i></span><b>' . h($c['title']) . '</b>' . (!empty($c['pill']) ? '<span class="sl-pill ' . h($c['pill'][1]) . '">' . h($c['pill'][0]) . '</span>' : '') . (($c['href'] ?? '') !== '' ? '<i class="ic ic-sm i-right pc-go" aria-hidden="true"></i>' : '');
        return ($c['href'] ?? '') !== '' ? '<a class="pc-h" href="' . h($c['href']) . '">' . $in . '</a>' : '<div class="pc-h">' . $in . '</div>';
    }

    function sl_phoneChartCard(array $c): string
    {
        $data = ['type' => $c['type'], 'pre' => $c['pre'] ?? '', 'avg' => !empty($c['avg']), 'good' => $c['good'] ?? 'up', 's' => array_map(fn($s) => ['n' => $s[0], 'c' => $s[1], 'v' => $s[2]], $c['series'])];
        $key = '';
        if (count($c['series']) > 1) foreach ($c['series'] as $i => $s) $key .= '<span><i class="c' . (int) $s[1] . '"></i>' . h($s[0]) . ' <b data-pc-k="' . $i . '"></b></span>';
        $curve = $c['type'] === 'curve'; // the main chart: smooth lines, taller, with today, a usual day and the best day under it
        $key = $key !== '' ? '<div class="pc-k">' . $key . '</div>' : '';
        return '<article class="mx-card pc-card' . (!empty($c['half']) ? ' half' : '') . '" data-pc-chart="' . h(json_encode($data, JSON_UNESCAPED_UNICODE)) . '" data-title="' . h($c['title']) . '">' . sl_phoneChartHead($c)
            . '<div class="pc-v"><strong data-pc-n>&nbsp;</strong><small data-pc-t></small></div>' . ($curve ? $key : '') . '<div class="pc-plot' . ($curve ? ' tall' : '') . '" data-pc-plot tabindex="0" role="group"></div><div class="pc-x" aria-hidden="true"><span data-pc-a></span><span>Today</span></div>'
            . ($curve ? '<div class="pc-3"><div><small>Today so far</small><b data-pc-td></b></div><div><small>Usual day</small><b data-pc-av></b></div><div><small data-pc-bl>Best day</small><b data-pc-bs></b></div></div>' : $key) . '</article>';
    }

    /** One bar split into the stages the open shipments are in, each with its own row. */
    function sl_phoneChartParts(array $c): string
    {
        $sum = max(1, (int) $c['total']);
        $bar = $rows = '';
        foreach ($c['rows'] as [$l, $k, $n, $u]) {
            if ($n) $bar .= '<i class="c' . (int) $k . '" style="flex-grow:' . (int) $n . '"></i>';
            $in = '<i class="c' . (int) $k . '"></i><span>' . h($l) . '</span><b>' . h(sl_num($n)) . '</b><small>' . round($n / $sum * 100) . '%</small>';
            $rows .= $u !== '' ? '<a href="' . h($u) . '">' . $in . '</a>' : '<div>' . $in . '</div>';
        }
        return '<article class="mx-card pc-card">' . sl_phoneChartHead($c) . '<div class="pc-v"><strong>' . h(sl_num($c['total'])) . '</strong><small>open shipments</small></div>' . ($bar !== '' ? '<div class="pc-parts" aria-hidden="true">' . $bar . '</div>' : '') . '<div class="pc-rows">' . $rows . '</div></article>';
    }
}
