<?php
/**
 * Small helpers for the developer console phone screens (views/sl/phone/Dev*.php, MessageCosts.php):
 * design sparklines (.mx-sp), bar charts (.mx-bc) and status pills from data the web pages already
 * build. Reads only what the console pages read (request recorder helpers/dev_metrics.php), after the
 * page's own gate has run.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';

/** The last seven of $n values as squares (.mx-sp): share 0-100 and class; nulls count as 0. Empty when too little was measured. */
function sl_phDevSpark(array $vals, int $n = 12): array
{
    require_once CDP_ROOT . '/helpers/sl_phone.php';
    return array_map(fn($x) => ['h' => $x[0], 'c' => $x[1]], sl_sparkCells(array_slice(array_values($vals), -$n)));
}

/** Prints a .mx-sp sparkline (nothing when there is no data). */
function sl_phDevSparkHtml(array $sp): string
{
    if (!$sp) {
        return '';
    }
    $o = '<div class="mx-sp" aria-hidden="true">';
    foreach ($sp as $q) {
        $o .= '<i class="' . h($q['c']) . '" style="--v:' . (int) $q['h'] . '"></i>';
    }
    return $o . '</div>';
}

/**
 * Groups a series into $n bars for a .mx-bc chart: each bar is the sum ($agg 'sum') or the largest value
 * ($agg 'max') of its group, labelled with the group's first label. The last bar is the current one.
 */
function sl_phDevBars(array $vals, array $labels, int $n = 7, string $agg = 'sum'): array
{
    $vals = array_values($vals);
    $labels = array_values($labels);
    $cnt = count($vals);
    if (!$cnt) {
        return [];
    }
    $n = min($n, $cnt);
    $size = (int) ceil($cnt / $n);
    $start = $cnt - $size * $n; // drop the oldest points so every bar covers the same span
    $bars = [];
    for ($b = 0; $b < $n; $b++) {
        $from = $start + $b * $size;
        $vs = [];
        for ($i = max(0, $from); $i < $from + $size && $i < $cnt; $i++) {
            if ($vals[$i] !== null) {
                $vs[] = (float) $vals[$i];
            }
        }
        $v = $vs ? ($agg === 'max' ? max($vs) : array_sum($vs)) : null;
        $bars[] = ['v' => $v, 'l' => (string) ($labels[max(0, $from)] ?? '')];
    }
    $mx = max(array_map(fn($x) => (float) ($x['v'] ?? 0), $bars));
    if ($mx <= 0) {
        return [];
    }
    $last = count($bars) - 1;
    foreach ($bars as $i => &$x) {
        $x['h'] = $x['v'] === null ? 0 : max(3, (int) round($x['v'] / $mx * 100));
        $x['c'] = $i === $last ? 'now' : '';
    }
    unset($x);
    return $bars;
}

/** Prints the .mx-bc bars of a .mx-bars card ($fmt formats a value for the accessible title). */
function sl_phDevBarsHtml(array $bars, callable $fmt): string
{
    require_once CDP_ROOT . '/views/sl/phone/_charts.php';
    return sl_phoneSquareRow('Figures', array_map(fn($b) => $b['v'] === null ? null : (float) $b['v'], $bars), array_column($bars, 'l'), ['say' => array_map(fn($b) => $b['v'] === null ? 'No data' : $fmt($b['v']), $bars)]);
}

/** Console status class (ok | warn | bad | idle | off) -> design pill class. */
function sl_phDevPill(string $cls): string
{
    return ['ok' => 'delivered', 'warn' => 'pending', 'bad' => 'overdue', 'idle' => 'transit'][$cls] ?? 'plain';
}

/** Request series of the recorder for a range (cached per request). */
function sl_phDevSeries(string $range): array
{
    static $memo = [];
    if (!isset($memo[$range])) {
        $memo[$range] = function_exists('cdp_reqmSeries') ? cdp_reqmSeries($range) : ['points' => [], 'samples' => 0];
    }
    return $memo[$range];
}

/** May the signed-in person open this developer section? (links in sheets are left out when not) */
function sl_phDevCan(string $section): bool
{
    global $user;
    return function_exists('sl_dvxAllowed') ? sl_dvxAllowed($user, $section) : (function_exists('sl_secopsDevAllowed') && sl_secopsDevAllowed($user, $section));
}

/** "..." of a developer phone screen: its More sheet (console, logs, alerts, everything, share, the computer page). $extra: rows shown first. */
function sl_phDevMore(string $label = 'Open the full page', string $hash = '', array $extra = []): string
{
    $rows = $extra;
    foreach ([['overview', 'terminal', 'Developer console', 'DevOverview'], ['logs', 'file', 'Logs', 'DevLogs'], ['alerts', 'alert', 'Alerts', 'DevAlerts']] as [$sec, $icon, $t, $board]) {
        if (sl_phDevCan($sec)) $rows[] = ['icon' => $icon, 'label' => $t, 'href' => sl_route($board)];
    }
    return sl_phoneMore(array_merge($rows, sl_phMoreTail($label, $hash)));
}

/** "..." of a settings phone screen (maps, status pictures, app screens, permissions, receipt). */
function sl_phSetMore(string $label = 'Open the full page', string $hash = '', array $extra = []): string
{
    require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
    return sl_phoneMore(array_merge(sl_phoneMayRows($extra), [
        ['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')],
        ['icon' => 'search', 'label' => 'Smart search', 'href' => sl_route('LockerSearch')],
        ['icon' => 'bell', 'label' => 'Notifications', 'href' => sl_route('Notifications')],
    ], sl_phMoreTail($label, $hash)));
}

/** Last rows of both sheets. */
function sl_phMoreTail(string $label, string $hash): array
{
    return [
        ['icon' => 'grid', 'label' => 'Menu', 'href' => 'menu.php'],
        ['icon' => 'link', 'label' => 'Share', 'sub' => 'Link to this page. Sign-in is needed to open it', 'attrs' => 'data-mx-share data-sheet-close'],
        ['icon' => 'monitor', 'label' => $label, 'sub' => 'The computer layout', 'href' => sl_url(['view' => 'web']) . $hash],
    ];
}
