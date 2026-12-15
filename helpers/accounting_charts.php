<?php
/**
 * Accounting charts: inline SVG drawn on the server in the design system's chart colours
 * (--ch-1 … --ch-6, assets/swiftlane/color.css). Line and bar charts carry sl_chartAttrs()
 * so dataJs/sl/chart_interactions.js adds the shared hover / keyboard tooltip.
 * Amounts are minor units (pesewas); labels show GH₵.
 */
require_once __DIR__ . '/sl_chart_interactions.php';

/** Short money label for axes: 12.4k, 1.2m. */
function acc_short(int $minor): string
{
    $v = $minor / 100;
    $a = abs($v);
    if ($a >= 1000000) return round($v / 1000000, 1) . 'm';
    if ($a >= 1000) return round($v / 1000, 1) . 'k';
    return (string) round($v);
}

/** Parse 'GH₵ 1,234.50' (or a number) back to minor units. */
function acc_parseMoney($v): int
{
    if (is_int($v)) return $v;
    $s = preg_replace('/[^0-9.\-]/', '', (string) $v);
    return $s === '' || $s === '-' ? 0 : (int) round((float) $s * 100);
}

/** Percent change, null when there is no base. */
function acc_delta(int $now, int $prev): ?float
{
    if ($prev === 0) return null;
    return round(100 * ($now - $prev) / abs($prev), 1);
}

/** A nice axis top for a maximum. */
function acc_niceMax(float $max): float
{
    if ($max <= 0) return 100;
    $p = pow(10, floor(log10($max)));
    foreach ([1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10] as $m) if ($m * $p >= $max) return $m * $p;
    return 10 * $p;
}

function acc_noData(string $text = 'No posted activity in this period yet.'): string
{
    return '<div class="acx-nodata"><i class="ic i-chart" aria-hidden="true"></i><span>' . h($text) . '</span></div>';
}

/**
 * Columns (grouped or stacked) with an optional line on top.
 * $bars: [[name, values[], css colour], …]; $line: [name, values[], colour] or null.
 */
function acc_svgCombo(array $labels, array $bars, ?array $line = null, string $title = '', bool $stacked = false, int $h = 260): string
{
    $n = count($labels);
    $all = [];
    foreach ($bars as $b) foreach ($b[1] as $v) $all[] = (int) $v;
    if ($line) foreach ($line[1] as $v) $all[] = (int) $v;
    if (!$n || !array_filter($all)) return acc_noData();
    if ($stacked) {
        $tops = [];
        for ($i = 0; $i < $n; $i++) { $t = 0; foreach ($bars as $b) $t += max(0, (int) ($b[1][$i] ?? 0)); $tops[] = $t; }
        $all = array_merge($all, $tops);
    }
    $W = 640; $L = 54; $R = 10; $T = 14; $B = 30; $ih = $h - $T - $B; $iw = $W - $L - $R;
    $max = acc_niceMax(max(1, max($all))); $min = min(0, min($all));
    if ($min < 0) $min = -acc_niceMax(abs($min));
    $y = fn($v) => $T + $ih - ($v - $min) / ($max - $min) * $ih;
    $o = '';
    for ($k = 0; $k <= 4; $k++) {
        $val = $min + ($max - $min) * $k / 4; $yy = round($y($val), 1);
        $o .= '<line class="acx-grid' . ((int) $val === 0 ? ' zero' : '') . '" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $yy . '" y2="' . $yy . '"/>';
        $o .= '<text class="acx-ax" x="' . ($L - 8) . '" y="' . ($yy + 4) . '" text-anchor="end">' . h(acc_short((int) $val)) . '</text>';
    }
    $step = $iw / $n; $groups = $stacked ? 1 : max(1, count($bars));
    $bw = max(3, min(26, $step * 0.68 / $groups));
    $every = max(1, (int) ceil($n / 12));
    for ($i = 0; $i < $n; $i++) {
        $cx = $L + $step * ($i + .5);
        $acc = 0;
        foreach ($bars as $j => $b) {
            $v = (int) ($b[1][$i] ?? 0);
            if ($stacked) { $y0 = $y($acc + max(0, $v)); $y1 = $y($acc); $acc += max(0, $v); $x = $cx - $bw / 2; }
            else { $y0 = $y(max(0, $v)); $y1 = $y(min(0, $v)); $x = $cx - $groups * $bw / 2 + $j * $bw; }
            $hh = max(0.8, $y1 - $y0);
            $o .= '<rect class="acx-bar" x="' . round($x + .6, 1) . '" y="' . round($y0, 1) . '" width="' . round($bw - 1.2, 1) . '" height="' . round($hh, 1) . '" rx="' . min(4, $bw / 3) . '" fill="' . h($b[2]) . '"/>';
        }
        if ($i % $every === 0 || $i === $n - 1) $o .= '<text class="acx-ax" x="' . round($cx, 1) . '" y="' . ($h - 10) . '" text-anchor="middle">' . h((string) $labels[$i]) . '</text>';
    }
    if ($line) {
        $pts = [];
        for ($i = 0; $i < $n; $i++) $pts[] = round($L + $step * ($i + .5), 1) . ',' . round($y((int) ($line[1][$i] ?? 0)), 1);
        $o .= '<polyline class="acx-line" points="' . implode(' ', $pts) . '" stroke="' . h($line[2]) . '"/>';
        foreach ($pts as $p) { [$px, $py] = explode(',', $p); $o .= '<circle class="acx-dot" cx="' . $px . '" cy="' . $py . '" r="3.2" stroke="' . h($line[2]) . '"/>'; }
    }
    $series = array_map(fn($b) => ['name' => $b[0], 'values' => array_map(fn($v) => round((int) $v / 100, 2), $b[1]), 'unit' => 'GH₵'], $bars);
    if ($line) $series[] = ['name' => $line[0], 'values' => array_map(fn($v) => round((int) $v / 100, 2), $line[1]), 'unit' => 'GH₵'];
    $attrs = sl_chartAttrs($series, array_values(array_map('strval', $labels)), $title, $L + $step / 2, $W - $R - $step / 2);
    return '<svg class="acx-svg" viewBox="0 0 ' . $W . ' ' . $h . '" role="img" aria-label="' . h($title) . '" ' . $attrs . '>' . $o . '</svg>' . acc_legend(array_merge(array_map(fn($b) => [$b[0], $b[2], 'box'], $bars), $line ? [[$line[0], $line[2], 'line']] : []));
}

/** Two smooth areas (in and out) and the net line. */
function acc_svgFlow(array $labels, array $in, array $out, string $title = 'Cash flow', int $h = 240): string
{
    $n = count($labels);
    if ($n < 2 || !array_filter(array_merge($in, $out))) return acc_noData();
    $W = 640; $L = 54; $R = 10; $T = 14; $B = 30; $ih = $h - $T - $B; $iw = $W - $L - $R;
    $max = acc_niceMax(max(1, max(array_merge($in, $out))));
    $pad = 16;
    $x = fn($i) => $L + $pad + ($iw - 2 * $pad) * $i / ($n - 1);
    $y = fn($v) => $T + $ih - max(0, $v) / $max * $ih;
    $o = '<defs><linearGradient id="acxIn" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="var(--ch-1)" stop-opacity=".35"/><stop offset="1" stop-color="var(--ch-1)" stop-opacity="0"/></linearGradient><linearGradient id="acxOut" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="var(--ch-5)" stop-opacity=".28"/><stop offset="1" stop-color="var(--ch-5)" stop-opacity="0"/></linearGradient></defs>';
    for ($k = 0; $k <= 4; $k++) { $yy = round($y($max * $k / 4), 1); $o .= '<line class="acx-grid" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . $yy . '" y2="' . $yy . '"/><text class="acx-ax" x="' . ($L - 8) . '" y="' . ($yy + 4) . '" text-anchor="end">' . h(acc_short((int) ($max * $k / 4))) . '</text>'; }
    $path = function (array $vals) use ($n, $x, $y) { $d = ''; for ($i = 0; $i < $n; $i++) $d .= ($i ? ' L' : 'M') . round($x($i), 1) . ',' . round($y((int) $vals[$i]), 1); return $d; };
    $base = round($y(0), 1);
    foreach ([[$in, 'acxIn', 'var(--ch-1)'], [$out, 'acxOut', 'var(--ch-5)']] as [$vals, $grad, $col]) {
        $d = $path($vals);
        $o .= '<path d="' . $d . ' L' . round($x($n - 1), 1) . ',' . $base . ' L' . round($x(0), 1) . ',' . $base . ' Z" fill="url(#' . $grad . ')"/><path d="' . $d . '" fill="none" stroke="' . $col . '" stroke-width="2.2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>';
    }
    $every = max(1, (int) ceil($n / 12));
    for ($i = 0; $i < $n; $i++) if ($i % $every === 0 || $i === $n - 1) $o .= '<text class="acx-ax" x="' . round($x($i), 1) . '" y="' . ($h - 10) . '" text-anchor="middle">' . h((string) $labels[$i]) . '</text>';
    $net = array_map(fn($a, $b) => (int) $a - (int) $b, $in, $out);
    $attrs = sl_chartAttrs([
        ['name' => 'Money in', 'values' => array_map(fn($v) => round($v / 100, 2), $in), 'unit' => 'GH₵'],
        ['name' => 'Money out', 'values' => array_map(fn($v) => round($v / 100, 2), $out), 'unit' => 'GH₵'],
        ['name' => 'Net cash', 'values' => array_map(fn($v) => round($v / 100, 2), $net), 'unit' => 'GH₵'],
    ], array_values(array_map('strval', $labels)), $title, $L + $pad, $W - $R - $pad);
    return '<svg class="acx-svg" viewBox="0 0 ' . $W . ' ' . $h . '" role="img" aria-label="' . h($title) . '" ' . $attrs . '>' . $o . '</svg>' . acc_legend([['Money in', 'var(--ch-1)', 'box'], ['Money out', 'var(--ch-5)', 'box']]);
}

/** Donut with centre figure and a legend with amounts and shares. $items: [[label, minor, colour?], …] */
function acc_svgDonut(array $items, string $centreLabel = 'Total', string $title = '', bool $count = false): string
{
    $fmt = fn(int $v) => $count ? number_format($v) : acc_money($v);
    $short = fn(int $v) => $count ? number_format($v) : acc_short($v);
    $items = array_values(array_filter($items, fn($i) => (int) $i[1] > 0));
    $total = array_sum(array_map(fn($i) => (int) $i[1], $items));
    if (!$total) return acc_noData('Nothing to show for this period yet.');
    $pal = ['var(--ch-2)', 'var(--ch-1)', 'var(--ch-3)', 'var(--ch-4)', 'var(--ch-5)', 'var(--ch-6)', 'var(--muted)'];
    $r = 46; $C = 2 * M_PI * $r; $off = 0; $seg = '';
    foreach ($items as $k => $it) {
        $len = $C * (int) $it[1] / $total; $col = $it[2] ?? $pal[$k % count($pal)];
        $seg .= '<circle r="' . $r . '" cx="60" cy="60" fill="none" stroke="' . h($col) . '" stroke-width="16" stroke-dasharray="' . round(max(.01, $len - (count($items) > 1 ? 1.4 : 0)), 2) . ' ' . round($C, 2) . '" stroke-dashoffset="' . round(-$off, 2) . '"><title>' . h($it[0] . ': ' . $fmt((int) $it[1]) . ' (' . round(100 * (int) $it[1] / $total, 1) . '%)') . '</title></circle>';
        $off += $len;
    }
    $leg = '<ul class="acx-dleg">';
    foreach ($items as $k => $it) {
        $col = $it[2] ?? $pal[$k % count($pal)];
        $leg .= '<li><i style="background:' . h($col) . '"></i><span>' . h($it[0]) . '</span><b>' . h($fmt((int) $it[1])) . '</b><em>' . round(100 * (int) $it[1] / $total) . '%</em></li>';
    }
    $leg .= '</ul>';
    return '<div class="acx-donut"><div class="acx-ring"><svg viewBox="0 0 120 120" role="img" aria-label="' . h($title) . '"><circle r="' . $r . '" cx="60" cy="60" fill="none" stroke="var(--line)" stroke-width="16"/><g transform="rotate(-90 60 60)">' . $seg . '</g></svg><div class="acx-ring-c"><b>' . h($short($total)) . '</b><small>' . h($centreLabel) . '</small></div></div>' . $leg . '</div>';
}

/** Horizontal bars with amounts. $items: [[label, minor, href?], …] */
function acc_hbars(array $items, string $colour = 'var(--ch-2)', int $limit = 8): string
{
    $items = array_slice(array_values(array_filter($items, fn($i) => (int) $i[1] !== 0)), 0, $limit);
    if (!$items) return acc_noData('Nothing to show yet.');
    $max = max(array_map(fn($i) => abs((int) $i[1]), $items));
    $o = '<div class="acx-hbars">';
    foreach ($items as $it) {
        $pct = $max ? max(2, round(100 * abs((int) $it[1]) / $max, 1)) : 0;
        $label = '<span class="acx-hb-l" title="' . h($it[0]) . '">' . h($it[0]) . '</span>';
        $row = $label . '<span class="acx-hb-t"><i style="width:' . $pct . '%;background:' . h($colour) . '"></i></span><b>' . h(acc_money((int) $it[1])) . '</b>';
        $o .= !empty($it[2]) ? '<a class="acx-hb" href="' . h($it[2]) . '">' . $row . '</a>' : '<div class="acx-hb">' . $row . '</div>';
    }
    return $o . '</div>';
}

/** Ageing buckets as a single stacked strip plus bucket tiles. $buckets: [label => minor] */
function acc_ageing(array $buckets, string $href = ''): string
{
    $total = array_sum($buckets);
    if ($total <= 0) return acc_noData('Nothing outstanding.');
    $cols = ['Current' => 'var(--ch-1)', '1–30' => 'var(--ch-2)', '31–60' => 'var(--ch-3)', '61–90' => 'var(--ch-5)', '90+' => 'var(--ch-6)'];
    $strip = '<div class="acx-strip" role="img" aria-label="Ageing split">';
    $tiles = '<div class="acx-buckets">';
    foreach ($buckets as $k => $v) {
        $pct = round(100 * $v / $total, 1);
        if ($v > 0) $strip .= '<i style="width:' . $pct . '%;background:' . ($cols[$k] ?? 'var(--ch-4)') . '" title="' . h($k . ': ' . acc_money($v) . ' (' . $pct . '%)') . '"></i>';
        $tiles .= '<div title="' . h($k === 'Current' ? 'Not yet due' : $k . ' days past due') . '"><span><i style="background:' . ($cols[$k] ?? 'var(--ch-4)') . '"></i>' . h($k === 'Current' ? 'Current' : $k . 'd') . '</span><b>' . h(acc_short($v)) . '</b><small>' . $pct . '%</small></div>';
    }
    return $strip . '</div>' . $tiles . '</div>';
}

/** Half-circle gauge for a percentage (e.g. profit margin). */
function acc_gauge(?float $pct, string $label, string $sub = ''): string
{
    $v = $pct === null ? 0 : max(-100, min(100, $pct));
    $frac = max(0, min(1, ($v + 0) / 100));
    $len = round(M_PI * 50 * $frac, 2);
    $col = $v < 0 ? 'var(--ch-6)' : ($v < 10 ? 'var(--ch-3)' : 'var(--ch-1)');
    return '<div class="acx-gauge"><svg viewBox="0 0 120 70" role="img" aria-label="' . h($label . ' ' . ($pct === null ? 'not available' : $pct . '%')) . '"><path d="M10,62 A50,50 0 0 1 110,62" fill="none" stroke="var(--line)" stroke-width="11" stroke-linecap="round"/><path d="M10,62 A50,50 0 0 1 110,62" fill="none" stroke="' . $col . '" stroke-width="11" stroke-linecap="round" stroke-dasharray="' . $len . ' 400"/></svg><div class="acx-gauge-v"><b>' . ($pct === null ? '—' : h(number_format($pct, 1)) . '%') . '</b><small>' . h($label) . '</small></div>' . ($sub !== '' ? '<p class="acx-gauge-s">' . h($sub) . '</p>' : '') . '</div>';
}

/** Mini sparkline (values in any unit). */
function acc_spark(array $values, string $colour = 'var(--ch-2)'): string
{
    $values = array_map('intval', $values);
    $n = count($values);
    if ($n < 2 || !array_filter($values)) return '';
    $max = max($values); $min = min(0, min($values)); $rng = ($max - $min) ?: 1;
    $pts = [];
    foreach ($values as $i => $v) $pts[] = round(2 + 116 * $i / ($n - 1), 1) . ',' . round(3 + 30 * (1 - ($v - $min) / $rng), 1);
    $area = 'M' . implode(' L', $pts) . ' L118,34 L2,34 Z';
    return '<svg class="acx-spark" viewBox="0 0 120 36" preserveAspectRatio="none" aria-hidden="true"><path d="' . $area . '" fill="' . h($colour) . '" opacity=".13"/><polyline points="' . implode(' ', $pts) . '" fill="none" stroke="' . h($colour) . '" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round"/></svg>';
}

/** Legend row. $items: [[name, colour, 'box'|'line'], …] */
function acc_legend(array $items): string
{
    if (count($items) < 2) return '';
    $o = '<div class="acx-legend">';
    foreach ($items as $it) $o .= '<span><i class="' . ($it[2] === 'line' ? 'ln' : '') . '" style="background:' . h($it[1]) . '"></i>' . h($it[0]) . '</span>';
    return $o . '</div>';
}

/** KPI tile with icon, figure, delta and sparkline. */
function acc_kpi(string $icon, string $tone, string $label, string $value, string $sub, ?float $delta = null, bool $goodUp = true, array $spark = [], string $href = ''): string
{
    $d = '';
    if ($delta !== null) {
        $good = $goodUp ? $delta >= 0 : $delta <= 0;
        $d = '<span class="acx-delta ' . ($good ? 'up' : 'down') . '">' . ($delta >= 0 ? '▲' : '▼') . ' ' . h(number_format(abs($delta), 1)) . '%</span>';
    }
    $in = '<span class="acx-k-top"><span class="acx-k-ic t-' . h($tone) . '"><i class="ic ic-sm i-' . h($icon) . '" aria-hidden="true"></i></span><span class="acx-k-l">' . h($label) . '</span>' . ($href ? '<i class="ic ic-sm i-right acx-k-go" aria-hidden="true"></i>' : '') . '</span>'
        . '<b class="acx-k-v">' . h($value) . '</b><span class="acx-k-s">' . $d . '<span>' . h($sub) . '</span></span>' . acc_spark($spark, 'var(--ch-' . (['green' => 1, 'blue' => 2, 'amber' => 3, 'violet' => 4, 'orange' => 5, 'pink' => 6][$tone] ?? 2) . ')');
    return $href ? '<a class="acx-k" href="' . h($href) . '">' . $in . '</a>' : '<div class="acx-k">' . $in . '</div>';
}

/** Ageing buckets totalled from an ar_/ap_ summary report. */
function acc_ageingTotals(array $rows): array
{
    $b = ['Current' => 0, '1–30' => 0, '31–60' => 0, '61–90' => 0, '90+' => 0];
    foreach ($rows as $r) {
        if (($r['Party'] ?? '') === 'Total') continue;
        foreach ($b as $k => $_) $b[$k] += acc_parseMoney($r[$k] ?? 0);
    }
    return $b;
}
