<?php
/**
 * Small charts of a computer page as squares: sl_squareBars($bars, colour 1-5, label).
 * sl_chartSquares($series, $labels, $title) takes what sl_chartAttrs() takes and draws it as squares.
 * $bars comes from sl_sparkBars(): [['s' => height, 't' => 'Mon 3 Dec: 5'], …]. A tap on a square reads that day (dataJs/sl/phone/charts.js).
 */
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
if (!function_exists('sl_squareBars')) {
    function sl_squareBars(array $bars, int $colour = 1, string $label = 'Last 14 days'): string
    {
        $v = $x = $xl = [];
        foreach ($bars as $b) {
            [$name, $n] = array_pad(explode(': ', (string) $b['t'], 2), 2, '0');
            $xl[] = $name;
            $x[] = !preg_match('/^[A-Z][a-z]+ \d{4}$/', $name) && preg_match('/\d+\+?/', $name, $m) ? $m[0] : mb_substr($name, 0, 3);
            $v[] = (float) str_replace(',', '', $n);
        }
        return $v ? sl_phoneSquareRow($label, $v, $x, ['c' => $colour, 'xl' => $xl, 'nc' => true]) : '';
    }
}
if (!function_exists('sl_rangeWord')) {
    /** '7d' is read as '7 days', '1y' as '1 year'; any other word stays. */
    function sl_rangeWord(string $l): string
    {
        return preg_match('/^(\d+) ?([hdmy])$/', $l, $m) ? $m[1] . ' ' . ['h' => 'hour', 'd' => 'day', 'm' => 'month', 'y' => 'year'][$m[2]] . ($m[1] === '1' ? '' : 's') : $l;
    }
}
if (!function_exists('sl_chartSquares')) {
    /** $series: [['name' => 'Air', 'values' => [...], 'unit' => ' days'], …]. One row each; a tap on a column reads it. */
    function sl_chartSquares(array $series, array $labels, string $title): string
    {
        $labels = array_values(array_map('strval', $labels));
        $rows = []; $free = [2, 1, 3, 4, 5]; $tops = [];
        foreach (array_values($series) as $i => $s) {
            $name = (string) ($s['name'] ?? $title);
            $c = preg_match('/error|fail|critical/i', $name) ? 5 : (preg_match('/deliver|handed|done|resolved/i', $name) ? 3 : (preg_match('/warn/i', $name) ? 1 : $free[$i % 5]));
            $rows[] = [$name, $c, array_map(fn($v) => (float) preg_replace('/[^0-9.\-]/', '', (string) $v), array_values($s['values'] ?? []))];
            $tops[] = max([0, ...end($rows)[2]]);
        }
        $n = count($labels);
        $now = array_search(date('M Y'), $labels, true); // a year that is not over is read at this month, not at an empty December
        $labels = array_map(fn($l) => preg_match('/^\d{4}-\d\d-\d\d$/', $l) ? date('j M', strtotime($l)) : $l, $labels);
        // more than 13 periods: the squares wrap and hold only the day or the hour
        $x = $n > 13 ? array_map(fn($l) => preg_match('/(\d{1,2})/', $l, $m) ? ltrim($m[1], '0') ?: '0' : mb_substr($l, 0, 3), $labels) : array_map(fn($l) => preg_replace(['/^([A-Z][a-z]{2}) \d{4}$/', '/^(\d{1,2}) [A-Z][a-z]{2}$/'], '$1', $l), $labels);
        $tops = array_filter($tops);
        return '<div class="pc">' . sl_phoneSquareTable(['x' => $x, 'xl' => $labels, 'series' => $rows, 'title' => $title, 'last' => true, 'at' => $now === false ? null : $now, 'nc' => true, 'suf' => count(array_unique(array_map(fn($s) => (string) ($s['unit'] ?? ''), $series))) === 1 ? (string) ($series[0]['unit'] ?? '') : '',
            'own' => count($tops) > 1 && max($tops) > 15 * min($tops)]) . '</div>';
    }
}
