<?php
/**
 * Accounting charts, drawn as squares with the helpers of views/sl/phone/_charts.php (a tap reads one period or share).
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

function acc_noData(string $text = 'No posted activity in this period yet.'): string
{
    return '<div class="acx-nodata"><i class="ic i-chart" aria-hidden="true"></i><span>' . h($text) . '</span></div>';
}

/** The chart helpers of the app (squares). */
function acc_squares(): void
{
    require_once __DIR__ . '/sl_device.php';
    require_once __DIR__ . '/../views/sl/phone/_charts.php';
}

/**
 * Money by month or week as squares, a row for each name; a tap reads one period. $bars: [[name, values[] in minor units, css colour], …];
 * $line: one more row. $stacked and $h are kept for older callers.
 */
function acc_svgCombo(array $labels, array $bars, ?array $line = null, string $title = '', bool $stacked = false, int $h = 260): string
{
    if ($line) $bars[] = $line;
    $n = count($labels);
    if (!$n || !array_filter(array_merge(...array_map(fn($b) => array_map('intval', array_values($b[1])), $bars ?: [['', []]])))) return acc_noData();
    acc_squares();
    $series = array_map(fn($b) => [$b[0], sl_phoneRowTone($b[2]), array_map(fn($i) => (int) (array_values($b[1])[$i] ?? 0) / 100, range(0, $n - 1))], $bars);
    return sl_phoneSquareBox(sl_phoneSquareTable(['x' => array_map('strval', array_values($labels)), 'series' => $series, 'title' => $title, 'pre' => 'GH₵', 'last' => true, 'nc' => true]));
}

/** Money in, money out and what is left, as rows of squares. */
function acc_svgFlow(array $labels, array $in, array $out, string $title = 'Cash flow', int $h = 240): string
{
    $net = array_map(fn($a, $b) => (int) $a - (int) $b, $in, $out);
    return acc_svgCombo($labels, [['Money in', $in, 'var(--ch-1)'], ['Money out', $out, 'var(--ch-5)'], ['Net cash', $net, 'var(--ch-2)']], null, $title);
}

/** A hundred squares split by share, with amounts. $items: [[label, minor, colour?], …]; $count => true when they are numbers, not money. */
function acc_svgDonut(array $items, string $centreLabel = 'Total', string $title = '', bool $count = false): string
{
    $fmt = fn(int $v) => $count ? number_format($v) : acc_money($v);
    $items = array_values(array_filter($items, fn($i) => (int) $i[1] > 0));
    $total = array_sum(array_map(fn($i) => (int) $i[1], $items));
    if (!$total) return acc_noData('Nothing to show for this period yet.');
    acc_squares();
    $pal = [2, 3, 1, 4, 5, 0];
    $rows = array_map(fn($it, $k) => [$it[0], isset($it[2]) ? sl_phoneTone($it[2]) : $pal[min($k, 5)], (int) $it[1], $it[3] ?? '', $fmt((int) $it[1])], $items, array_keys($items));
    return sl_phoneSquareBox(sl_phoneSquares(['rows' => $rows, 'say' => $fmt($total), 'unit' => $centreLabel, 'total' => $total]));
}

/** Things compared as rows of squares, with amounts. $items: [[label, minor, href?], …] */
function acc_hbars(array $items, string $colour = 'var(--ch-2)', int $limit = 8): string
{
    $items = array_slice(array_values(array_filter($items, fn($i) => (int) $i[1] !== 0)), 0, $limit);
    if (!$items) return acc_noData('Nothing to show yet.');
    acc_squares();
    return sl_phoneSquareBox(sl_phoneSquareRows(array_map(fn($it) => [$it[0], abs((int) $it[1]), $it[2] ?? '', sl_phoneRowTone($colour), acc_money((int) $it[1])], $items)));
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

/** A percentage (e.g. profit margin) as twenty squares. */
function acc_gauge(?float $pct, string $label, string $sub = ''): string
{
    $v = $pct === null ? 0 : max(-100, min(100, $pct));
    $rows = [[$label, max(0, $v), '', $v < 10 ? 1 : 3, $pct === null ? 'No figure yet' : number_format($pct, 1) . '%']];
    acc_squares();
    return '<div class="acx-gauge">' . sl_phoneSquareBox(sl_phoneSquareRows($rows, 100)) . ($sub !== '' ? '<p class="acx-gauge-s">' . h($sub) . '</p>' : '') . '</div>';
}

/** The last seven figures as small squares; '' when there is too little to draw. */
function acc_spark(array $values, string $colour = 'var(--ch-2)'): string
{
    require_once __DIR__ . '/sl_phone.php';
    acc_squares();
    $o = '';
    foreach (sl_sparkCells($values) as [$v, $c]) $o .= '<i class="' . $c . '" style="--v:' . $v . '"></i>';
    return $o === '' ? '' : sl_phoneChartCssOnce() . '<span class="pc-sq" aria-hidden="true">' . $o . '</span>';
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
