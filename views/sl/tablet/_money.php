<?php
/** Shared by the finance screens of the tablet: stylesheet, cash and bank accounts, payments by day. */
require_once CDP_ROOT . '/views/sl/phone/_charts.php';
require_once CDP_ROOT . '/views/sl/data/phone_home.php';
require_once CDP_ROOT . '/views/sl/data/phone_charts.php';
if (!function_exists('sl_tmCss')) {
    function sl_tmCss(): string
    {
        return sl_phoneChartCss() . '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/tablet/money.css')) . '">';
    }

    /** An amount of the budgets, written like every other amount. */
    function sl_tmCm(int $minor, string $ccy = 'GHS', int $dec = 2): string
    {
        return str_replace('GH₵ ', 'GH₵', cm_fmt($minor, $ccy, $dec));
    }

    /**
     * The running costs of one month, each currency on its own so nothing is lost without an exchange rate.
     * @param array $rows rows of sl_costSettingsData()
     * @return array{0: string[], 1: array<string, string[]>} totals, and totals by category
     */
    function sl_tmMonth(array $rows): array
    {
        $all = []; $cat = [];
        foreach ($rows as $r) { $v = sl_costMonthly($r['amt'], (string) $r['freq'], $r['from']); $all[$r['cur']] = ($all[$r['cur']] ?? 0) + $v; $cat[$r['cat']][$r['cur']] = ($cat[$r['cat']][$r['cur']] ?? 0) + $v; }
        $w = function (array $a): array { ksort($a); $o = []; foreach ($a as $c => $v) $o[] = ($c === 'USD' ? '$' : 'GH₵') . number_format($v); return $o; };
        return [$w($all), array_map($w, $cat)];
    }

    /** The sign money is written with in this company's settings, for figures printed by a script. */
    function sl_tmSign(): string
    {
        global $core;
        return (string) ($core->for_symbol ?? '');
    }

    /** Cash and bank accounts of the books with their balances, and bank lines not matched yet; [] for people who may not see the books. Amounts are pesewas. */
    function sl_tmBanks($user): array
    {
        require_once CDP_ROOT . '/helpers/accounting.php';
        require_once CDP_ROOT . '/helpers/accounting_reports.php';
        require_once CDP_ROOT . '/views/sl/data/phone_accounting.php';
        if (!acc_allowed($user, 'accounting_view')) return [];
        $pdo = (new Conexion())->dbh;
        if (!acc_ready($pdo)) return [];
        try {
            $s = new SwiftAccounting($pdo, (int) $user->uid);
            return sl_phoneAccOverview($s, acc_dashboard($s, date('Y-m-01'), date('Y-m-d')), date('Y-m-01'), date('Y-m-d'));
        } catch (Throwable $e) {
            return [];
        }
    }

    /** A weight or a price per weight with the unit written "lb". */
    function sl_tmLb(string $s): string
    {
        return (string) preg_replace('/\blbs\b/i', 'lb', $s);
    }

    /** Period buttons: [value => label]; the period is part of the address. */
    function sl_tmPeriods(array $opts, string $param, string $now): string
    {
        $o = '<nav class="chips tm-per" aria-label="Period">';
        foreach ($opts as $k => $l) $o .= '<a' . ((string) $k === $now ? ' class="on" aria-current="true"' : '') . ' href="' . h(sl_url([$param => $k, 'page' => null, 'sel' => null])) . '">' . h($l) . '</a>';
        return $o . '</nav>';
    }

    /** A row of a panel: icon, two lines, something on the right. */
    function sl_tmRow(string $icon, string $title, string $sub, string $right, string $href = '', string $tone = '', string $attrs = ''): string
    {
        $in = '<span class="gi ' . h($tone) . '"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="tx"><b>' . h($title) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span>' . ($right !== '' ? '<span class="rt">' . $right . '</span>' : '');
        return $href !== '' ? '<a class="lr" href="' . h($href) . '" ' . $attrs . '>' . $in . '</a>' : '<div class="lr still">' . $in . '</div>';
    }
}
