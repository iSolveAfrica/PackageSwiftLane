<?php
/**
 * Cost Management — budget planning with versions, approvals and alerts.
 *
 * Workflow: draft → approval requested (pending) → approved baseline → spend tracked against the
 * ledger → adjustment (a new version that needs approval; approved versions are never edited, and a
 * superseded version keeps a snapshot of the actual spend so its variance is never rewritten) → closed.
 *
 * Money is stored in minor units (pesewas for GHS), like the accounting module.
 * Actuals = posted expense-account debits minus credits in the budget period (cdb_acc_lines/journals).
 * Commitments = unpaid balance of approved/posted bills (cdb_acc_documents kind 'bill').
 *
 * Part 1 holds pure functions (no database, no globals) so tests/cost_management_test.php can run them
 * on the command line. Part 2 is the database service used by cost_management.php.
 */

// =====================================================================================================
// Part 1 — pure functions
// =====================================================================================================

function cm_e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** "1,234.56" / "1000" / 12.5 → minor units; null when not a valid non-negative amount with ≤ 2 decimals. */
function cm_toMinor($v): ?int
{
    if (is_int($v)) return $v >= 0 ? $v * 100 : null;
    if (is_float($v)) $v = number_format($v, 2, '.', '');
    $s = str_replace([',', ' ', "\u{00A0}"], '', trim((string) $v));
    if ($s === '' || !preg_match('/^\d{1,13}(\.\d{0,2})?$/', $s)) return null;
    $parts = explode('.', $s);
    return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
}

/** Minor units → plain decimal string for inputs and CSV ("1234.50"). */
function cm_decimal(int $minor): string
{
    return number_format($minor / 100, 2, '.', '');
}

function cm_symbol(string $ccy): string
{
    $map = ['GHS' => 'GH₵', 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'NGN' => '₦', 'CNY' => '¥'];
    return $map[strtoupper($ccy)] ?? strtoupper($ccy);
}

/** Minor units → "GH₵ 1,234.56". */
function cm_fmt(int $minor, string $ccy = 'GHS', int $dec = 2): string
{
    $neg = $minor < 0 ? '-' : '';
    return $neg . cm_symbol($ccy) . ' ' . number_format(abs($minor) / 100, $dec);
}

/** Short axis label for a minor amount: 1.2k, 3.4M. */
function cm_compact(int $minor): string
{
    $v = abs($minor) / 100;
    $s = $minor < 0 ? '-' : '';
    if ($v >= 1e9) return $s . rtrim(rtrim(number_format($v / 1e9, 1), '0'), '.') . 'B';
    if ($v >= 1e6) return $s . rtrim(rtrim(number_format($v / 1e6, 1), '0'), '.') . 'M';
    if ($v >= 1e3) return $s . rtrim(rtrim(number_format($v / 1e3, 1), '0'), '.') . 'k';
    return $s . number_format($v, 0);
}

/** Percentage of the budget used, two decimals. A zero budget with spend reads as 100 %. */
function cm_usagePct(int $actual, int $budget): float
{
    if ($budget <= 0) return $actual > 0 ? 100.0 : 0.0;
    return round($actual / $budget * 100, 2);
}

/** Budget vs actual for one figure set. Remaining also subtracts commitments not yet in the ledger. */
function cm_variance(int $budget, int $actual, int $pendingCommit = 0): array
{
    return [
        'budget' => $budget, 'actual' => $actual, 'variance' => $budget - $actual,
        'remaining' => $budget - $actual - max(0, $pendingCommit),
        'pct' => cm_usagePct($actual, $budget), 'over' => $actual > $budget,
    ];
}

/**
 * Variance reported for a version. A superseded version (a newer one was approved) reports against the
 * actual spend frozen when it was superseded, so revising a budget never rewrites history.
 */
function cm_versionVariance(array $version, int $liveActual): array
{
    $frozen = isset($version['actual_snapshot']) && $version['actual_snapshot'] !== null;
    $v = cm_variance((int) $version['total'], $frozen ? (int) $version['actual_snapshot'] : $liveActual);
    $v['frozen'] = $frozen;
    return $v;
}

/** Active alert levels at or below the usage, lowest first. */
function cm_levelsCrossed(float $pct, array $levels): array
{
    $out = array_values(array_filter($levels, fn($l) => (int) ($l['active'] ?? 1) === 1 && $pct >= (float) $l['percent']));
    usort($out, fn($a, $b) => (float) $a['percent'] <=> (float) $b['percent']);
    return $out;
}

function cm_highestLevel(float $pct, array $levels): ?array
{
    $c = cm_levelsCrossed($pct, $levels);
    return $c ? end($c) : null;
}

/** Crossed levels that have not been sent yet for this budget version. */
function cm_levelsToFire(float $pct, array $levels, array $sentLevelIds): array
{
    $sent = array_map('intval', $sentLevelIds);
    return array_values(array_filter(cm_levelsCrossed($pct, $levels), fn($l) => !in_array((int) $l['id'], $sent, true)));
}

/** Budget number from the settings format. Formats: number | year | NNNNNN-YY | NNNNNN/MM/YYYY. */
function cm_formatNumber(string $prefix, int $n, string $format, string $date = ''): string
{
    $ts = $date !== '' ? strtotime($date) : time();
    $ts = $ts ?: time();
    switch ($format) {
        case 'year': return $prefix . date('Y', $ts) . '-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        case 'NNNNNN-YY': return $prefix . str_pad((string) $n, 6, '0', STR_PAD_LEFT) . '-' . date('y', $ts);
        case 'NNNNNN/MM/YYYY': return $prefix . str_pad((string) $n, 6, '0', STR_PAD_LEFT) . '/' . date('m/Y', $ts);
        default: return $prefix . $n;
    }
}

function cm_numberFormats(): array
{
    return ['number' => 'Number (BUD-12)', 'year' => 'Year (BUD-2026-0012)', 'NNNNNN-YY' => 'NNNNNN-YY (BUD-000012-26)', 'NNNNNN/MM/YYYY' => 'NNNNNN/MM/YYYY (BUD-000012/12/2026)'];
}

/** Split a total evenly into n parts that add up exactly (the first parts take the leftover pesewas). */
function cm_allocateEvenly(int $total, int $n): array
{
    if ($n <= 0) return [];
    $base = intdiv($total, $n);
    $rest = $total - $base * $n;
    $out = [];
    for ($i = 0; $i < $n; $i++) $out[] = $base + ($i < $rest ? 1 : 0);
    return $out;
}

function cm_validDate($s): bool
{
    if (!is_string($s) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) return false;
    [$y, $m, $d] = array_map('intval', explode('-', $s));
    return checkdate($m, $d, $y);
}

/**
 * Validate a budget form. $in: name, type_id, role_id, start_date, end_date, currency, total, description,
 * lines: [[category_id, account_id, amount, note], ...]. $ctx: types, categories, accounts, roles (id => name).
 * Returns ['ok' => bool, 'errors' => [field => message], 'data' => normalized values in minor units].
 */
function cm_validateBudget(array $in, array $ctx): array
{
    $e = [];
    $name = trim((string) ($in['name'] ?? ''));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 160) $e['name'] = 'Give the budget a name (2–160 characters).';
    $code = strtoupper(trim((string) ($in['code'] ?? '')));
    if ($code !== '' && !preg_match('/^[A-Z0-9][A-Z0-9\/\-_.]{1,39}$/', $code)) $e['code'] = 'The code may use letters, digits, / - _ and . (2–40 characters).';
    $type = (int) ($in['type_id'] ?? 0);
    if (!isset(($ctx['types'] ?? [])[$type])) $e['type_id'] = 'Choose a budget type.';
    $role = (int) ($in['role_id'] ?? 0);
    if ($role && !isset(($ctx['roles'] ?? [])[$role])) $e['role_id'] = 'Choose a department from the list.';
    $start = (string) ($in['start_date'] ?? '');
    $end = (string) ($in['end_date'] ?? '');
    if (!cm_validDate($start)) $e['start_date'] = 'Enter a valid start date.';
    if (!cm_validDate($end)) $e['end_date'] = 'Enter a valid end date.';
    elseif (cm_validDate($start) && $end < $start) $e['end_date'] = 'The end date must be on or after the start date.';
    $ccy = strtoupper(trim((string) ($in['currency'] ?? '')));
    if (!preg_match('/^[A-Z]{3}$/', $ccy)) $e['currency'] = 'Use a 3-letter currency code, e.g. GHS.';
    $total = cm_toMinor($in['total'] ?? '');
    if ($total === null || $total <= 0) $e['total'] = 'Enter a budget total greater than zero.';

    $lines = [];
    $seen = [];
    foreach ((array) ($in['lines'] ?? []) as $i => $l) {
        $cat = (int) ($l['category_id'] ?? 0);
        $raw = trim((string) ($l['amount'] ?? ''));
        if (!$cat && $raw === '') continue;
        $n = $i + 1;
        if (!isset(($ctx['categories'] ?? [])[$cat])) { $e['lines'] = "Line $n: choose a category."; continue; }
        $acc = (int) ($l['account_id'] ?? 0);
        if ($acc && !isset(($ctx['accounts'] ?? [])[$acc])) { $e['lines'] = "Line $n: the ledger account must be an expense account."; continue; }
        $amt = cm_toMinor($raw === '' ? '0' : $raw);
        if ($amt === null) { $e['lines'] = "Line $n: enter a valid amount (no negatives, at most 2 decimals)."; continue; }
        $key = $cat . ':' . $acc;
        if (isset($seen[$key])) { $e['lines'] = "Line $n repeats a category and account already used above."; continue; }
        $seen[$key] = true;
        $lines[] = ['category_id' => $cat, 'account_id' => $acc ?: null, 'amount' => $amt, 'note' => mb_substr(trim((string) ($l['note'] ?? '')), 0, 255)];
    }
    if (!isset($e['lines'])) {
        if (!$lines) $e['lines'] = 'Allocate the budget to at least one category.';
        elseif ($total !== null && $total > 0) {
            $sum = array_sum(array_column($lines, 'amount'));
            if ($sum !== $total) $e['lines'] = 'The allocation is unbalanced: lines add up to ' . cm_fmt($sum, $ccy ?: 'GHS') . ' but the budget total is ' . cm_fmt($total, $ccy ?: 'GHS') . '.';
        }
    }
    return ['ok' => !$e, 'errors' => $e, 'data' => [
        'name' => $name, 'code' => $code, 'type_id' => $type, 'role_id' => $role ?: null, 'start_date' => $start, 'end_date' => $end,
        'currency' => $ccy, 'total' => (int) $total, 'description' => mb_substr(trim((string) ($in['description'] ?? '')), 0, 5000), 'lines' => $lines,
    ]];
}

/** Rows (id, parent_id, name) → ordered tree with depth and full path. Unknown parents become roots. */
function cm_categoryTree(array $rows): array
{
    $byParent = [];
    $ids = array_flip(array_map(fn($r) => (int) $r['id'], $rows));
    foreach ($rows as $r) {
        $p = (int) ($r['parent_id'] ?? 0);
        $byParent[isset($ids[$p]) && $p !== (int) $r['id'] ? $p : 0][] = $r;
    }
    foreach ($byParent as &$list) usort($list, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    unset($list);
    $out = [];
    $walk = function (int $pid, int $depth, string $path) use (&$walk, &$out, $byParent) {
        if ($depth > 8) return;
        foreach ($byParent[$pid] ?? [] as $r) {
            $full = $path === '' ? $r['name'] : $path . ' › ' . $r['name'];
            $out[] = $r + ['depth' => $depth, 'path' => $full];
            $walk((int) $r['id'], $depth + 1, $full);
        }
    };
    $walk(0, 0, '');
    return $out;
}

/** True when giving $id the parent $newParent would create a loop. $parentOf: id => parent_id. */
function cm_wouldCycle(array $parentOf, int $id, ?int $newParent): bool
{
    $p = $newParent;
    $guard = 0;
    while ($p) {
        if ($p === $id) return true;
        $p = isset($parentOf[$p]) ? (int) $parentOf[$p] : 0;
        if (++$guard > 100) return true;
    }
    return false;
}

/**
 * Actual spend per budget line. Spend on an account is shared by the lines mapped to that account in
 * proportion to their budget. Lines without an account get actual = null.
 */
function cm_lineActuals(array $lines, array $actualByAccount): array
{
    $groups = [];
    foreach ($lines as $i => $l) if (!empty($l['account_id'])) $groups[(int) $l['account_id']][] = $i;
    foreach ($lines as $i => $l) $lines[$i]['actual'] = null;
    $mapped = 0;
    foreach ($groups as $acc => $idx) {
        $act = (int) ($actualByAccount[$acc] ?? 0);
        $mapped += $act;
        $bud = array_sum(array_map(fn($i) => (int) $lines[$i]['amount'], $idx));
        $left = $act;
        foreach ($idx as $k => $i) {
            $share = $k === count($idx) - 1 ? $left : ($bud > 0 ? intdiv($act * (int) $lines[$i]['amount'], $bud) : intdiv($act, count($idx)));
            $lines[$i]['actual'] = $share;
            $left -= $share;
        }
    }
    return ['lines' => $lines, 'mapped_actual' => $mapped, 'has_mapped' => (bool) $groups];
}

/** Steps sorted by order; $decisions: step_id => 'approved'|'rejected' for the current round. */
function cm_nextStep(array $steps, array $decisions): array
{
    usort($steps, fn($a, $b) => [(int) $a['step_order'], (int) $a['id']] <=> [(int) $b['step_order'], (int) $b['id']]);
    foreach ($steps as $s) {
        $d = $decisions[(int) $s['id']] ?? '';
        if ($d === 'rejected') return ['state' => 'rejected', 'step' => $s];
        if ($d !== 'approved') return ['state' => 'pending', 'step' => $s];
    }
    return ['state' => 'approved', 'step' => null];
}

/** Whether a user may decide a step: named user, else role, else any budget manager. Admins always may. */
function cm_canApproveStep(array $step, int $uid, int $roleId, bool $isAdmin): bool
{
    if ($isAdmin) return true;
    if (!empty($step['approver_user_id'])) return (int) $step['approver_user_id'] === $uid;
    if (!empty($step['approver_role_id'])) return (int) $step['approver_role_id'] === $roleId;
    return true;
}

function cm_convert(int $minor, float $rate): int
{
    return (int) round($minor * $rate);
}

/** CSV cell safe from spreadsheet formula injection. */
function cm_csvCell($v)
{
    if (is_int($v) || is_float($v)) return $v;
    $s = (string) $v;
    if ($s !== '' && !is_numeric($s) && strpbrk($s[0], "=+-@\t\r") !== false) return "'" . $s;
    return $s;
}

function cm_validateLevel(array $in): array
{
    $e = [];
    $name = trim((string) ($in['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 80) $e[] = 'Give the alert level a name.';
    $p = $in['percent'] ?? '';
    if (!is_numeric($p) || (float) $p <= 0 || (float) $p > 500) $e[] = 'The percentage must be between 0 and 500.';
    return $e;
}

function cm_validateRate(array $in): array
{
    $e = [];
    $f = strtoupper(trim((string) ($in['from_ccy'] ?? '')));
    $t = strtoupper(trim((string) ($in['to_ccy'] ?? '')));
    if (!preg_match('/^[A-Z]{3}$/', $f) || !preg_match('/^[A-Z]{3}$/', $t)) $e[] = 'Use 3-letter currency codes.';
    elseif ($f === $t) $e[] = 'Choose two different currencies.';
    $r = $in['rate'] ?? '';
    if (!is_numeric($r) || (float) $r <= 0 || (float) $r > 1e9) $e[] = 'The rate must be a positive number.';
    return $e;
}

/** Months 'Y-m' covered by a period (max 60). */
function cm_periodMonths(string $start, string $end): array
{
    $out = [];
    $t = strtotime(substr($start, 0, 7) . '-01');
    $stop = strtotime(substr($end, 0, 7) . '-01');
    while ($t && $t <= $stop && count($out) < 60) { $out[] = date('Y-m', $t); $t = strtotime('+1 month', $t); }
    return $out;
}

// ---- SVG charts (inline, server-side) ---------------------------------------------------------------

function cm_palette(): array
{
    return ['budget' => '#c7c2ff', 'actual' => '#6b5bff', 'over' => '#e5484d', 'commit' => '#f5a524', 'left' => '#e8e8ef', 'ok' => '#16a34a',
        'series' => ['#6b5bff', '#0ea5e9', '#16a34a', '#f5a524', '#e5484d', '#a855f7', '#14b8a6', '#64748b']];
}

/** Nice axis maximum (1, 2, 2.5, 5 × 10^n) above $v. */
function cm_niceMax(int $v): int
{
    if ($v <= 0) return 100;
    $exp = (int) floor(log10($v));
    $base = 10 ** $exp;
    foreach ([1, 2, 2.5, 5, 10] as $m) if ($m * $base >= $v) return (int) ceil($m * $base);
    return $v;
}

/** Rounded-top bar path. */
function cm_barPath(float $x, float $y, float $w, float $h, float $r): string
{
    if ($h <= 0) return '';
    $r = min($r, $w / 2, $h);
    return sprintf('M%.1f,%.1fv%.1fa%.1f,%.1f 0 0 1 %.1f,%.1fh%.1fa%.1f,%.1f 0 0 1 %.1f,%.1fv%.1fz',
        $x, $y + $h, -($h - $r), $r, $r, $r, -$r, $w - 2 * $r, $r, $r, $r, $r, $h - $r);
}

/**
 * Grouped vertical bars. $groups: [['label' => .., 'values' => [minor, ...]]], $series: [['name','color']].
 * A value above the first series (the budget) is drawn in the "over" colour when $opt['flagOver'].
 */
function cm_svgBars(array $groups, array $series, array $opt = []): string
{
    $ccy = $opt['ccy'] ?? 'GHS';
    if (!$groups) return '<div class="cm-chart-empty">No data for this chart yet.</div>';
    $W = 680; $H = 280; $L = 56; $R = 12; $T = 14; $B = 54;
    $pw = $W - $L - $R; $ph = $H - $T - $B;
    $max = 0;
    foreach ($groups as $g) foreach ($g['values'] as $v) $max = max($max, (int) $v);
    $max = cm_niceMax($max);
    $n = count($groups); $s = max(1, count($series));
    $gw = $pw / $n; $bw = min(28, ($gw * 0.72) / $s); $gap = 4;
    $pal = cm_palette();
    $o = '<svg class="cm-svg" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . cm_e($opt['title'] ?? 'Bar chart') . '" preserveAspectRatio="xMidYMid meet">';
    for ($i = 0; $i <= 4; $i++) {
        $y = $T + $ph - $ph * $i / 4;
        $o .= '<line class="cm-grid" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . round($y, 1) . '" y2="' . round($y, 1) . '"/>';
        $o .= '<text class="cm-axis" x="' . ($L - 8) . '" y="' . round($y + 4, 1) . '" text-anchor="end">' . cm_e(cm_compact((int) ($max * $i / 4))) . '</text>';
    }
    foreach ($groups as $gi => $g) {
        $gx = $L + $gi * $gw + ($gw - ($bw * $s + $gap * ($s - 1))) / 2;
        $budget = (int) ($g['values'][0] ?? 0);
        foreach ($g['values'] as $si => $v) {
            $v = (int) $v;
            $h = $max > 0 ? $ph * $v / $max : 0;
            $x = $gx + $si * ($bw + $gap);
            $color = $series[$si]['color'] ?? $pal['series'][$si % 8];
            if (!empty($opt['flagOver']) && $si > 0 && $v > $budget) $color = $pal['over'];
            $tip = $g['label'] . ' · ' . ($series[$si]['name'] ?? '') . ': ' . cm_fmt($v, $ccy) . ($si > 0 && $budget > 0 ? ' (' . number_format(cm_usagePct($v, $budget), 1) . '% of budget)' : '');
            $path = cm_barPath($x, $T + $ph - $h, $bw, max($h, $v > 0 ? 2 : 0), 6);
            $o .= $path === '' ? '' : '<path class="cm-bar" d="' . $path . '" fill="' . cm_e($color) . '"><title>' . cm_e($tip) . '</title></path>';
        }
        $label = mb_strlen($g['label']) > 14 ? mb_substr($g['label'], 0, 13) . '…' : $g['label'];
        $o .= '<text class="cm-xlab" x="' . round($L + $gi * $gw + $gw / 2, 1) . '" y="' . ($H - $B + 18) . '" text-anchor="middle"><title>' . cm_e($g['label']) . '</title>' . cm_e($label) . '</text>';
    }
    $o .= '<line class="cm-base" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . ($T + $ph) . '" y2="' . ($T + $ph) . '"/>';
    $lx = $L;
    foreach ($series as $si => $se) {
        $o .= '<rect x="' . $lx . '" y="' . ($H - 16) . '" width="10" height="10" rx="3" fill="' . cm_e($se['color'] ?? $pal['series'][$si % 8]) . '"/><text class="cm-leg" x="' . ($lx + 15) . '" y="' . ($H - 7) . '">' . cm_e($se['name']) . '</text>';
        $lx += 26 + 7.5 * mb_strlen($se['name']);
    }
    if (!empty($opt['flagOver'])) $o .= '<rect x="' . $lx . '" y="' . ($H - 16) . '" width="10" height="10" rx="3" fill="' . $pal['over'] . '"/><text class="cm-leg" x="' . ($lx + 15) . '" y="' . ($H - 7) . '">Over budget</text>';
    return $o . '</svg>';
}

/** Donut. $slices: [['label','value' (minor),'color']]. */
function cm_svgDonut(array $slices, string $center, string $sub = '', string $ccy = 'GHS'): string
{
    $total = array_sum(array_map(fn($s) => max(0, (int) $s['value']), $slices));
    $r = 15.9155; $c = 2 * M_PI * $r;
    $o = '<svg class="cm-svg cm-donut" viewBox="0 0 42 42" role="img" aria-label="' . cm_e($center . ' ' . $sub) . '">';
    $o .= '<circle cx="21" cy="21" r="' . $r . '" fill="none" stroke="var(--field,#f1f1f5)" stroke-width="5.2"/>';
    $off = 0.0;
    foreach ($slices as $s) {
        $v = max(0, (int) $s['value']);
        if ($total <= 0 || $v <= 0) continue;
        $len = $c * $v / $total;
        $o .= '<circle class="cm-slice" cx="21" cy="21" r="' . $r . '" fill="none" stroke="' . cm_e($s['color']) . '" stroke-width="5.2" stroke-dasharray="'
            . round(max(0, $len - 0.35), 3) . ' ' . round($c - max(0, $len - 0.35), 3) . '" stroke-dashoffset="' . round(-$off + $c / 4, 3) . '"><title>'
            . cm_e($s['label'] . ': ' . cm_fmt($v, $ccy) . ' (' . number_format($v / $total * 100, 1) . '%)') . '</title></circle>';
        $off += $len;
    }
    $o .= '<text class="cm-dc" x="21" y="21.2" text-anchor="middle">' . cm_e($center) . '</text>';
    if ($sub !== '') $o .= '<text class="cm-ds" x="21" y="26" text-anchor="middle">' . cm_e($sub) . '</text>';
    return $o . '</svg>';
}

/** Line chart of cumulative series. $labels: x labels; $series: [['name','color','values' => [minor...], 'dash' => bool]]. */
function cm_svgLine(array $labels, array $series, array $opt = []): string
{
    $ccy = $opt['ccy'] ?? 'GHS';
    if (!$labels) return '<div class="cm-chart-empty">No months in this period.</div>';
    $W = 680; $H = 240; $L = 56; $R = 14; $T = 14; $B = 46;
    $pw = $W - $L - $R; $ph = $H - $T - $B;
    $max = 0;
    foreach ($series as $s) foreach ($s['values'] as $v) $max = max($max, (int) $v);
    $max = cm_niceMax($max);
    $n = count($labels);
    $x = fn($i) => $L + ($n > 1 ? $pw * $i / ($n - 1) : $pw / 2);
    $y = fn($v) => $T + $ph - ($max > 0 ? $ph * $v / $max : 0);
    $o = '<svg class="cm-svg" viewBox="0 0 ' . $W . ' ' . $H . '" role="img" aria-label="' . cm_e($opt['title'] ?? 'Line chart') . '">';
    for ($i = 0; $i <= 4; $i++) {
        $yy = $T + $ph - $ph * $i / 4;
        $o .= '<line class="cm-grid" x1="' . $L . '" x2="' . ($W - $R) . '" y1="' . round($yy, 1) . '" y2="' . round($yy, 1) . '"/><text class="cm-axis" x="' . ($L - 8) . '" y="' . round($yy + 4, 1) . '" text-anchor="end">' . cm_e(cm_compact((int) ($max * $i / 4))) . '</text>';
    }
    $step = max(1, (int) ceil($n / 12));
    foreach ($labels as $i => $lab) if ($i % $step === 0 || $i === $n - 1) $o .= '<text class="cm-xlab" x="' . round($x($i), 1) . '" y="' . ($H - $B + 18) . '" text-anchor="middle">' . cm_e($lab) . '</text>';
    foreach ($series as $s) {
        $pts = [];
        foreach ($s['values'] as $i => $v) if ($v !== null) $pts[] = round($x($i), 1) . ',' . round($y((int) $v), 1);
        if (!$pts) continue;
        if (!empty($s['area'])) $o .= '<polygon class="cm-area" fill="' . cm_e($s['color']) . '" points="' . round($x(0), 1) . ',' . ($T + $ph) . ' ' . implode(' ', $pts) . ' ' . explode(',', end($pts))[0] . ',' . ($T + $ph) . '"/>';
        $o .= '<polyline class="cm-line" fill="none" stroke="' . cm_e($s['color']) . '" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"' . (!empty($s['dash']) ? ' stroke-dasharray="6 5"' : '') . ' points="' . implode(' ', $pts) . '"/>';
        foreach ($s['values'] as $i => $v) if ($v !== null) $o .= '<circle class="cm-pt" cx="' . round($x($i), 1) . '" cy="' . round($y((int) $v), 1) . '" r="3.4" fill="' . cm_e($s['color']) . '"><title>' . cm_e($labels[$i] . ' · ' . $s['name'] . ': ' . cm_fmt((int) $v, $ccy)) . '</title></circle>';
    }
    $lx = $L;
    foreach ($series as $s) {
        $o .= '<rect x="' . $lx . '" y="' . ($H - 14) . '" width="10" height="10" rx="3" fill="' . cm_e($s['color']) . '"/><text class="cm-leg" x="' . ($lx + 15) . '" y="' . ($H - 5) . '">' . cm_e($s['name']) . '</text>';
        $lx += 26 + 7.5 * mb_strlen($s['name']);
    }
    return $o . '</svg>';
}

function cm_statusPill(string $status): array
{
    return ['draft' => ['Draft', 'plain'], 'pending' => ['Awaiting approval', 'onway'], 'approved' => ['Approved', 'delivered'],
        'closed' => ['Closed', 'sorting'], 'rejected' => ['Rejected', 'pending']][$status] ?? [ucfirst($status), 'plain'];
}

// =====================================================================================================
// Part 2 — database service
// =====================================================================================================

function cm_db(): PDO
{
    static $db = null;
    if ($db) return $db;
    $db = (new Conexion())->dbh;
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    try {
        $db->query('SELECT 1 FROM cm_audit LIMIT 1');
    } catch (Throwable $e) {
        $db->exec(file_get_contents(CDP_ROOT . '/migrations/2026_12_02_cost_management.sql'));
    }
    return $db;
}

function cm_q(string $sql, array $a = []): PDOStatement
{
    $q = cm_db()->prepare($sql);
    $q->execute($a);
    return $q;
}

function cm_all(string $sql, array $a = []): array
{
    return cm_q($sql, $a)->fetchAll(PDO::FETCH_ASSOC);
}

function cm_one(string $sql, array $a = []): ?array
{
    $r = cm_q($sql, $a)->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}

/** Run $fn inside one transaction (nested calls join the outer one). */
function cm_tx(callable $fn)
{
    $db = cm_db();
    if ($db->inTransaction()) return $fn($db);
    $db->beginTransaction();
    try {
        $r = $fn($db);
        $db->commit();
        return $r;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

function cm_audit(int $actor, string $action, string $entity, int $id, string $reason = '', array $detail = []): void
{
    cm_q('INSERT INTO cm_audit(actor,action,entity,entity_id,reason,detail,created_at) VALUES(?,?,?,?,?,?,NOW())',
        [$actor, $action, $entity, $id, mb_substr($reason, 0, 500), $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE) : null]);
}

function cm_canView($user): bool
{
    return cm_canManage($user) || $user->cdp_hasPermission('accounting_view');
}

function cm_canManage($user): bool
{
    return sl_userIs('admin') || $user->cdp_hasPermission('accounting_budget');
}

function cm_uid(): int { return (int) ($_SESSION['userid'] ?? 0); }
function cm_roleId(): int { return (int) ($_SESSION['userlevel'] ?? 0); }

function cm_settings(): array
{
    return cm_one('SELECT * FROM cm_settings WHERE id=1') ?: ['prefix' => 'BUD-', 'next_number' => 1, 'number_format' => 'number', 'base_currency' => 'GHS',
        'integrate_expenses' => 1, 'integrate_payroll' => 1, 'integrate_purchase' => 1];
}

function cm_types(bool $activeOnly = false): array
{
    $out = [];
    foreach (cm_all('SELECT * FROM cm_type' . ($activeOnly ? ' WHERE active=1' : '') . ' ORDER BY name') as $r) $out[(int) $r['id']] = $r;
    return $out;
}

function cm_categories(bool $activeOnly = false): array
{
    $rows = cm_all('SELECT * FROM cm_category' . ($activeOnly ? ' WHERE active=1' : '') . ' ORDER BY name');
    $out = [];
    foreach (cm_categoryTree($rows) as $r) $out[(int) $r['id']] = $r;
    return $out;
}

function cm_ledgerReady(): bool
{
    static $ok = null;
    if ($ok === null) {
        try { cm_db()->query('SELECT 1 FROM cdb_acc_lines LIMIT 1'); cm_db()->query('SELECT 1 FROM cdb_acc_documents LIMIT 1'); $ok = true; } catch (Throwable $e) { $ok = false; }
    }
    return $ok;
}

/** Active expense accounts of the ledger: id => row. */
function cm_expenseAccounts(): array
{
    if (!cm_ledgerReady()) return [];
    $out = [];
    foreach (cm_all("SELECT id,code,name,detail_type FROM cdb_acc_accounts WHERE type='expense' AND active=1 ORDER BY code") as $r) $out[(int) $r['id']] = $r;
    return $out;
}

function cm_departments(): array
{
    $out = [];
    try {
        foreach (cm_all('SELECT role_id,role_name FROM cdb_user_roles WHERE COALESCE(rol_active,1)=1 AND role_id NOT IN(1,3) ORDER BY role_name') as $r) $out[(int) $r['role_id']] = $r['role_name'];
    } catch (Throwable $e) {}
    return $out;
}

/** Staff who can be approvers or alert recipients. */
function cm_staff(): array
{
    $out = [];
    try {
        foreach (cm_all("SELECT id,fname,lname,email,userlevel FROM cdb_users WHERE active=1 AND userlevel NOT IN(1,3) ORDER BY fname,lname LIMIT 1000") as $r)
            $out[(int) $r['id']] = ['id' => (int) $r['id'], 'name' => trim($r['fname'] . ' ' . $r['lname']) ?: ('User #' . $r['id']), 'email' => (string) $r['email'], 'role' => (int) $r['userlevel']];
    } catch (Throwable $e) {}
    return $out;
}

function cm_userName(?int $id): string
{
    static $cache = [];
    if (!$id) return '';
    if (!isset($cache[$id])) {
        $r = cm_one('SELECT fname,lname FROM cdb_users WHERE id=?', [$id]);
        $cache[$id] = $r ? trim($r['fname'] . ' ' . $r['lname']) : 'User #' . $id;
    }
    return $cache[$id];
}

function cm_currencies(): array
{
    $s = cm_settings();
    $set = [$s['base_currency'] => true];
    foreach (cm_all('SELECT from_ccy,to_ccy FROM cm_rate') as $r) { $set[$r['from_ccy']] = true; $set[$r['to_ccy']] = true; }
    return array_keys($set);
}

/** Rate to convert $from into $to (direct, else inverse). null when unknown. */
function cm_rate(string $from, string $to): ?float
{
    static $cache = [];
    if ($from === $to) return 1.0;
    $k = "$from>$to";
    if (!array_key_exists($k, $cache)) {
        $r = cm_one('SELECT rate FROM cm_rate WHERE from_ccy=? AND to_ccy=?', [$from, $to]);
        if ($r && (float) $r['rate'] > 0) $cache[$k] = (float) $r['rate'];
        else {
            $r = cm_one('SELECT rate FROM cm_rate WHERE from_ccy=? AND to_ccy=?', [$to, $from]);
            $cache[$k] = $r && (float) $r['rate'] > 0 ? 1 / (float) $r['rate'] : null;
        }
    }
    return $cache[$k];
}

/** SQL classifying the source of a journal line (needs aliases j and dd). */
function cm_sourceSql(): string
{
    return "CASE WHEN j.source_key LIKE 'document:%' OR j.source_key LIKE 'document-void:%' THEN COALESCE(dd.kind,'ledger')
        WHEN j.source_key LIKE 'expense-import:%' THEN 'expense' WHEN j.source_key LIKE 'payroll%' THEN 'payroll' ELSE 'ledger' END";
}

function cm_sourceJoin(): string
{
    return "LEFT JOIN cdb_acc_documents dd ON (dd.journal_id=j.id OR j.source_key=CONCAT('document-void:',dd.id))";
}

/** Sources switched off in Settings › Data Integration. */
function cm_excludedSources(): array
{
    $s = cm_settings();
    $x = [];
    if (!(int) $s['integrate_expenses']) $x[] = 'expense';
    if (!(int) $s['integrate_purchase']) $x[] = 'bill';
    if (!(int) $s['integrate_payroll']) $x[] = 'payroll';
    return $x;
}

/** Posted expense actuals (debit − credit, base currency minor units) by account for a period. */
function cm_actualsByAccount(string $start, string $end): array
{
    static $cache = [];
    if (!cm_ledgerReady()) return [];
    $k = "$start|$end";
    if (isset($cache[$k])) return $cache[$k];
    $ex = cm_excludedSources();
    $src = cm_sourceSql();
    $sql = "SELECT l.account_id, SUM(l.debit-l.credit) amt FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id
        JOIN cdb_acc_accounts a ON a.id=l.account_id AND a.type='expense' " . cm_sourceJoin() . "
        WHERE j.status='posted' AND j.entry_date BETWEEN ? AND ?" . ($ex ? " AND ($src) NOT IN ('" . implode("','", $ex) . "')" : '') . ' GROUP BY l.account_id';
    $out = [];
    foreach (cm_all($sql, [$start, $end]) as $r) $out[(int) $r['account_id']] = (int) $r['amt'];
    return $cache[$k] = $out;
}

/**
 * Unpaid bill balances by expense account. 'open' = all approved/posted unpaid bills (shown as commitments);
 * 'pending' = the part whose expense is not in the ledger yet (no journal), used for "remaining".
 */
function cm_commitmentsByAccount(string $start, string $end): array
{
    static $cache = [];
    $k = "$start|$end";
    if (isset($cache[$k])) return $cache[$k];
    $out = ['open' => [], 'pending' => []];
    if (!cm_ledgerReady() || in_array('bill', cm_excludedSources(), true)) return $cache[$k] = $out;
    foreach (cm_all("SELECT expense_account, SUM(amount-paid) open_amt, SUM(CASE WHEN journal_id IS NULL THEN amount-paid ELSE 0 END) pend
        FROM cdb_acc_documents WHERE kind='bill' AND status IN('approved','posted') AND amount>paid AND document_date BETWEEN ? AND ? GROUP BY expense_account", [$start, $end]) as $r) {
        $out['open'][(int) $r['expense_account']] = (int) $r['open_amt'];
        $out['pending'][(int) $r['expense_account']] = (int) $r['pend'];
    }
    return $cache[$k] = $out;
}

function cm_budget(int $id): ?array
{
    return cm_one('SELECT b.*, t.name type_name FROM cm_budget b LEFT JOIN cm_type t ON t.id=b.type_id WHERE b.id=?', [$id]);
}

function cm_version(int $budgetId, int $no): ?array
{
    return cm_one('SELECT * FROM cm_budget_version WHERE budget_id=? AND version_no=?', [$budgetId, $no]);
}

function cm_versionLines(int $versionId): array
{
    return cm_all('SELECT l.*, c.name category_name, a.code account_code, a.name account_name FROM cm_budget_line l
        LEFT JOIN cm_category c ON c.id=l.category_id LEFT JOIN cdb_acc_accounts a ON a.id=l.account_id WHERE l.version_id=? ORDER BY l.id', [$versionId]);
}

/** The version figures are reported against: the approved baseline, else the working version. */
function cm_baseline(array $b): ?array
{
    return cm_version((int) $b['id'], (int) ($b['approved_version'] ?: $b['current_version']));
}

/**
 * Budget vs actual figures for a budget and one of its versions, in the budget currency.
 * Lines mapped to ledger accounts are measured on those accounts; a budget without any mapped line
 * is a company-wide budget measured on all expense accounts.
 */
function cm_figures(array $b, ?array $version = null): array
{
    $version = $version ?? cm_baseline($b);
    $lines = $version ? cm_versionLines((int) $version['id']) : [];
    $acts = cm_actualsByAccount($b['start_date'], $b['end_date']);
    $com = cm_commitmentsByAccount($b['start_date'], $b['end_date']);
    $base = cm_settings()['base_currency'];
    $rate = cm_rate($base, $b['currency']);
    $missing = $rate === null;
    $rate = $rate ?? 1.0;
    $la = cm_lineActuals($lines, $acts);
    if ($la['has_mapped']) {
        $accs = array_unique(array_filter(array_map(fn($l) => (int) $l['account_id'], $lines)));
        $actual = $la['mapped_actual'];
        $open = array_sum(array_intersect_key($com['open'], array_flip($accs)));
        $pend = array_sum(array_intersect_key($com['pending'], array_flip($accs)));
    } else {
        $actual = array_sum($acts);
        $open = array_sum($com['open']);
        $pend = array_sum($com['pending']);
    }
    foreach ($la['lines'] as &$l) if ($l['actual'] !== null) $l['actual'] = cm_convert((int) $l['actual'], $rate);
    unset($l);
    $total = $version ? (int) $version['total'] : (int) $b['total'];
    $v = cm_variance($total, cm_convert($actual, $rate), cm_convert($pend, $rate));
    return $v + ['commitments' => cm_convert($open, $rate), 'pending_commit' => cm_convert($pend, $rate), 'lines' => $la['lines'], 'scope' => $la['has_mapped'] ? 'mapped' : 'company',
        'rate_missing' => $missing, 'version' => $version, 'ccy' => $b['currency']];
}

/**
 * Monthly series for a budget version: straight-line budget and cumulative actual (null for future months),
 * in the budget currency.
 */
function cm_monthly(array $b, array $fig): array
{
    $months = cm_periodMonths($b['start_date'], $b['end_date']);
    $n = max(1, count($months));
    $perMonth = [];
    if (cm_ledgerReady()) {
        $accs = array_values(array_unique(array_filter(array_map(fn($l) => (int) $l['account_id'], $fig['lines']))));
        $ex = cm_excludedSources();
        $src = cm_sourceSql();
        $sql = "SELECT DATE_FORMAT(j.entry_date,'%Y-%m') ym, SUM(l.debit-l.credit) amt FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id
            JOIN cdb_acc_accounts a ON a.id=l.account_id AND a.type='expense' " . cm_sourceJoin() . " WHERE j.status='posted' AND j.entry_date BETWEEN ? AND ?"
            . ($accs ? ' AND l.account_id IN (' . implode(',', $accs) . ')' : '') . ($ex ? " AND ($src) NOT IN ('" . implode("','", $ex) . "')" : '') . ' GROUP BY ym';
        foreach (cm_all($sql, [$b['start_date'], $b['end_date']]) as $r) $perMonth[$r['ym']] = (int) $r['amt'];
    }
    $rate = cm_rate(cm_settings()['base_currency'], $b['currency']) ?? 1.0;
    $budget = [];
    $actual = [];
    $cum = 0;
    $now = date('Y-m');
    foreach ($months as $i => $m) {
        $budget[] = intdiv((int) $fig['budget'] * ($i + 1), $n);
        $cum += cm_convert($perMonth[$m] ?? 0, $rate);
        $actual[] = $m <= $now ? $cum : null;
    }
    return ['labels' => array_map(fn($m) => date('M y', strtotime($m . '-01')), $months), 'budget' => $budget, 'actual' => $actual];
}

/** Budgets with figures. Filters: type, status, role, q, from, to (period overlap). */
function cm_budgets(array $f = []): array
{
    $w = ['1=1'];
    $a = [];
    if (!empty($f['type'])) { $w[] = 'b.type_id=?'; $a[] = (int) $f['type']; }
    if (!empty($f['status'])) { $w[] = 'b.status=?'; $a[] = (string) $f['status']; }
    if (!empty($f['role'])) { $w[] = 'b.role_id=?'; $a[] = (int) $f['role']; }
    if (!empty($f['q'])) { $w[] = '(b.name LIKE ? OR b.number LIKE ?)'; $a[] = '%' . $f['q'] . '%'; $a[] = '%' . $f['q'] . '%'; }
    if (!empty($f['from'])) { $w[] = 'b.end_date>=?'; $a[] = $f['from']; }
    if (!empty($f['to'])) { $w[] = 'b.start_date<=?'; $a[] = $f['to']; }
    if (!empty($f['id'])) { $w[] = 'b.id=?'; $a[] = (int) $f['id']; }
    $rows = cm_all('SELECT b.*, t.name type_name, r.role_name dept_name FROM cm_budget b LEFT JOIN cm_type t ON t.id=b.type_id
        LEFT JOIN cdb_user_roles r ON r.role_id=b.role_id WHERE ' . implode(' AND ', $w) . ' ORDER BY b.start_date DESC, b.id DESC LIMIT 1000', $a);
    foreach ($rows as &$r) $r['fig'] = cm_figures($r);
    return $rows;
}

/** Convert an amount in a budget currency into the base currency for totals across budgets. */
function cm_toBase(int $minor, string $ccy): int
{
    $base = cm_settings()['base_currency'];
    $r = cm_rate($ccy, $base);
    return cm_convert($minor, $r ?? 1.0);
}

// ---- numbering & writes ------------------------------------------------------------------------------

function cm_nextNumber(string $date): string
{
    $s = cm_one('SELECT * FROM cm_settings WHERE id=1 FOR UPDATE');
    $n = max(1, (int) $s['next_number']);
    for ($i = 0; $i < 1000; $i++, $n++) {
        $num = cm_formatNumber((string) $s['prefix'], $n, (string) $s['number_format'], $date);
        if (!cm_one('SELECT id FROM cm_budget WHERE number=?', [$num])) break;
    }
    cm_q('UPDATE cm_settings SET next_number=? WHERE id=1', [$n + 1]);
    return $num;
}

function cm_formContext(): array
{
    return ['types' => cm_types(true), 'categories' => cm_categories(true), 'accounts' => cm_expenseAccounts(), 'roles' => cm_departments()];
}

/** Turn the posted form arrays into lines for cm_validateBudget. */
function cm_postLines(array $p): array
{
    $out = [];
    foreach ((array) ($p['line_category'] ?? []) as $i => $c) {
        $out[] = ['category_id' => $c, 'account_id' => $p['line_account'][$i] ?? 0, 'amount' => $p['line_amount'][$i] ?? '', 'note' => $p['line_note'][$i] ?? ''];
    }
    return $out;
}

/** Create a budget (version 1, draft) or update the working version of one. Returns the budget id. */
function cm_saveBudget(array $post, int $uid, ?int $id = null): int
{
    $in = $post;
    $in['lines'] = cm_postLines($post);
    $v = cm_validateBudget($in, cm_formContext());
    if (!$v['ok']) throw new CmValidation($v['errors']);
    $d = $v['data'];
    return cm_tx(function () use ($d, $uid, $id) {
        if ($id === null) {
            if ($d['code'] !== '' && cm_one('SELECT id FROM cm_budget WHERE number=?', [$d['code']])) throw new CmValidation(['code' => 'That budget code is already used.']);
            $num = $d['code'] !== '' ? $d['code'] : cm_nextNumber($d['start_date']);
            cm_q('INSERT INTO cm_budget(number,name,type_id,role_id,start_date,end_date,currency,total,description,status,current_version,created_by,created_at)
                VALUES(?,?,?,?,?,?,?,?,?,\'draft\',1,?,NOW())', [$num, $d['name'], $d['type_id'], $d['role_id'], $d['start_date'], $d['end_date'], $d['currency'], $d['total'], $d['description'], $uid]);
            $id = (int) cm_db()->lastInsertId();
            cm_q('INSERT INTO cm_budget_version(budget_id,version_no,total,reason,status,created_by,created_at) VALUES(?,1,?,?,\'draft\',?,NOW())', [$id, $d['total'], 'Original budget', $uid]);
            $vid = (int) cm_db()->lastInsertId();
            cm_audit($uid, 'created', 'budget', $id, '', ['number' => $num, 'total' => $d['total']]);
        } else {
            $b = cm_one('SELECT * FROM cm_budget WHERE id=? FOR UPDATE', [$id]);
            if (!$b) throw new DomainException('Budget not found.');
            $ver = cm_one('SELECT * FROM cm_budget_version WHERE budget_id=? AND version_no=? FOR UPDATE', [$id, (int) $b['current_version']]);
            if ($b['status'] === 'closed' || !$ver || !in_array($ver['status'], ['draft', 'rejected'], true))
                throw new DomainException('This version is ' . ($ver['status'] ?? $b['status']) . ' and can no longer be edited. Request an adjustment to change an approved budget.');
            if ($d['code'] !== '' && $d['code'] !== $b['number']) {
                if ($b['approved_version']) throw new CmValidation(['code' => 'The code of an approved budget cannot change.']);
                if (cm_one('SELECT id FROM cm_budget WHERE number=? AND id<>?', [$d['code'], $id])) throw new CmValidation(['code' => 'That budget code is already used.']);
                cm_q('UPDATE cm_budget SET number=? WHERE id=?', [$d['code'], $id]);
            }
            if ($b['approved_version']) {
                // Period, currency, type and department are fixed once a baseline exists, so earlier variance stays comparable.
                cm_q('UPDATE cm_budget SET name=?,description=?,updated_at=NOW() WHERE id=?', [$d['name'], $d['description'], $id]);
            } else {
                cm_q('UPDATE cm_budget SET name=?,type_id=?,role_id=?,start_date=?,end_date=?,currency=?,total=?,description=?,updated_at=NOW() WHERE id=?',
                    [$d['name'], $d['type_id'], $d['role_id'], $d['start_date'], $d['end_date'], $d['currency'], $d['total'], $d['description'], $id]);
            }
            $vid = (int) $ver['id'];
            cm_q('UPDATE cm_budget_version SET total=? WHERE id=?', [$d['total'], $vid]);
            cm_q('DELETE FROM cm_budget_line WHERE version_id=?', [$vid]);
            cm_audit($uid, 'edited', 'budget', $id, '', ['version' => (int) $ver['version_no'], 'total' => $d['total']]);
        }
        $ins = cm_db()->prepare('INSERT INTO cm_budget_line(version_id,category_id,account_id,amount,note) VALUES(?,?,?,?,?)');
        foreach ($d['lines'] as $l) $ins->execute([$vid, $l['category_id'], $l['account_id'], $l['amount'], $l['note']]);
        return $id;
    });
}

function cm_activeSteps(): array
{
    $s = cm_all('SELECT * FROM cm_approval_step WHERE active=1 ORDER BY step_order,id');
    return $s ?: [['id' => 0, 'step_order' => 1, 'name' => 'Budget manager', 'approver_user_id' => null, 'approver_role_id' => null]];
}

function cm_submit(int $id, int $uid): void
{
    cm_tx(function () use ($id, $uid) {
        $b = cm_one('SELECT * FROM cm_budget WHERE id=? FOR UPDATE', [$id]);
        $v = $b ? cm_one('SELECT * FROM cm_budget_version WHERE budget_id=? AND version_no=? FOR UPDATE', [$id, (int) $b['current_version']]) : null;
        if (!$v || !in_array($v['status'], ['draft', 'rejected'], true) || $b['status'] === 'closed') throw new DomainException('Only a draft or rejected version can be sent for approval.');
        if (!(int) cm_one('SELECT COUNT(*) n FROM cm_budget_line WHERE version_id=?', [(int) $v['id']])['n']) throw new DomainException('Allocate the budget before sending it for approval.');
        cm_q("UPDATE cm_budget_version SET status='pending', round=round+1, submitted_at=NOW() WHERE id=?", [(int) $v['id']]);
        if (!$b['approved_version']) cm_q("UPDATE cm_budget SET status='pending', updated_at=NOW() WHERE id=?", [$id]);
        cm_audit($uid, 'submitted', 'budget', $id, (string) $v['reason'], ['version' => (int) $v['version_no']]);
    });
}

/** Approval state of a version in its current round. */
function cm_approvalState(array $version): array
{
    $steps = cm_activeSteps();
    $dec = [];
    foreach (cm_all('SELECT * FROM cm_approval WHERE version_id=? AND round=?', [(int) $version['id'], (int) $version['round']]) as $a) $dec[(int) $a['step_id']] = $a['decision'];
    return ['steps' => $steps, 'decisions' => $dec, 'next' => cm_nextStep($steps, $dec)];
}

function cm_decide(int $id, int $uid, int $roleId, bool $isAdmin, string $decision, string $note, bool $canManage = true): void
{
    if (!in_array($decision, ['approved', 'rejected'], true)) throw new DomainException('Unknown decision.');
    if ($decision === 'rejected' && mb_strlen(trim($note)) < 3) throw new CmValidation(['note' => 'Say why the budget is rejected.']);
    $b0 = cm_budget($id);
    // Snapshot of the actual spend of the baseline about to be superseded, measured before the write.
    $prevSnap = ($b0 && $b0['approved_version']) ? cm_figures($b0, cm_version($id, (int) $b0['approved_version']))['actual'] : null;
    cm_tx(function () use ($id, $uid, $roleId, $isAdmin, $decision, $note, $prevSnap, $canManage) {
        $b = cm_one('SELECT * FROM cm_budget WHERE id=? FOR UPDATE', [$id]);
        $v = $b ? cm_one('SELECT * FROM cm_budget_version WHERE budget_id=? AND version_no=? FOR UPDATE', [$id, (int) $b['current_version']]) : null;
        if (!$v || $v['status'] !== 'pending') throw new DomainException('This budget is not waiting for approval.');
        $st = cm_approvalState($v);
        if ($st['next']['state'] !== 'pending') throw new DomainException('There is no approval step waiting.');
        $step = $st['next']['step'];
        $open = empty($step['approver_user_id']) && empty($step['approver_role_id']);
        if (!cm_canApproveStep($step, $uid, $roleId, $isAdmin) || ($open && !$canManage)) throw new DomainException('You are not the approver for the step "' . $step['name'] . '".');
        if (!$isAdmin && (int) $v['created_by'] === $uid) throw new DomainException('You cannot approve a budget version you prepared. Ask another approver.');
        cm_q('INSERT INTO cm_approval(budget_id,version_id,round,step_id,step_order,step_name,decision,decided_by,decided_at,note) VALUES(?,?,?,?,?,?,?,?,NOW(),?)',
            [$id, (int) $v['id'], (int) $v['round'], (int) $step['id'], (int) $step['step_order'], $step['name'], $decision, $uid, mb_substr(trim($note), 0, 500)]);
        cm_audit($uid, $decision === 'approved' ? 'step_approved' : 'rejected', 'budget', $id, $note, ['version' => (int) $v['version_no'], 'step' => $step['name']]);
        if ($decision === 'rejected') {
            cm_q("UPDATE cm_budget_version SET status='rejected' WHERE id=?", [(int) $v['id']]);
            cm_q('UPDATE cm_budget SET status=?, updated_at=NOW() WHERE id=?', [$b['approved_version'] ? 'approved' : 'draft', $id]);
            return;
        }
        $decs = $st['decisions'];
        $decs[(int) $step['id']] = 'approved';
        if (cm_nextStep($st['steps'], $decs)['state'] !== 'approved') return;
        if ($b['approved_version']) {
            cm_q('UPDATE cm_budget_version SET superseded_at=NOW(), actual_snapshot=? WHERE budget_id=? AND version_no=? AND superseded_at IS NULL',
                [(int) $prevSnap, $id, (int) $b['approved_version']]);
        }
        cm_q("UPDATE cm_budget_version SET status='approved', approved_by=?, approved_at=NOW() WHERE id=?", [$uid, (int) $v['id']]);
        cm_q("UPDATE cm_budget SET status='approved', approved_version=?, total=?, updated_at=NOW() WHERE id=?", [(int) $v['version_no'], (int) $v['total'], $id]);
        cm_audit($uid, 'approved', 'budget', $id, $note, ['version' => (int) $v['version_no'], 'total' => (int) $v['total']]);
    });
    $b = cm_budget($id);
    if ($b && $b['status'] === 'approved') cm_checkAlerts($b);
}

/** Start an adjustment: a new draft version copied from the approved one. */
function cm_adjust(int $id, int $uid, string $reason): void
{
    $reason = trim($reason);
    if (mb_strlen($reason) < 5) throw new CmValidation(['reason' => 'Give a reason for the adjustment (at least 5 characters).']);
    cm_tx(function () use ($id, $uid, $reason) {
        $b = cm_one('SELECT * FROM cm_budget WHERE id=? FOR UPDATE', [$id]);
        if (!$b || $b['status'] !== 'approved' || (int) $b['current_version'] !== (int) $b['approved_version'])
            throw new DomainException('Only an approved budget without a pending revision can be adjusted.');
        $old = cm_version($id, (int) $b['current_version']);
        $no = (int) $b['current_version'] + 1;
        cm_q("INSERT INTO cm_budget_version(budget_id,version_no,total,reason,status,created_by,created_at) VALUES(?,?,?,?,'draft',?,NOW())", [$id, $no, (int) $old['total'], mb_substr($reason, 0, 500), $uid]);
        $vid = (int) cm_db()->lastInsertId();
        cm_q('INSERT INTO cm_budget_line(version_id,category_id,account_id,amount,note) SELECT ?,category_id,account_id,amount,note FROM cm_budget_line WHERE version_id=?', [$vid, (int) $old['id']]);
        cm_q('UPDATE cm_budget SET current_version=?, updated_at=NOW() WHERE id=?', [$no, $id]);
        cm_audit($uid, 'adjustment_started', 'budget', $id, $reason, ['version' => $no]);
    });
}

/** Drop the working draft of an adjustment (or delete a never-approved budget). */
function cm_discard(int $id, int $uid, string $reason = ''): string
{
    return cm_tx(function () use ($id, $uid, $reason) {
        $b = cm_one('SELECT * FROM cm_budget WHERE id=? FOR UPDATE', [$id]);
        $v = $b ? cm_one('SELECT * FROM cm_budget_version WHERE budget_id=? AND version_no=? FOR UPDATE', [$id, (int) $b['current_version']]) : null;
        if (!$v || !in_array($v['status'], ['draft', 'rejected'], true)) throw new DomainException('Only a draft or rejected version can be discarded.');
        if (!$b['approved_version']) {
            cm_q('DELETE FROM cm_budget WHERE id=?', [$id]);
            cm_audit($uid, 'deleted', 'budget', $id, $reason, ['number' => $b['number']]);
            return 'deleted';
        }
        cm_q('DELETE FROM cm_budget_version WHERE id=?', [(int) $v['id']]);
        cm_q('UPDATE cm_budget SET current_version=approved_version, updated_at=NOW() WHERE id=?', [$id]);
        cm_audit($uid, 'adjustment_discarded', 'budget', $id, $reason, ['version' => (int) $v['version_no']]);
        return 'discarded';
    });
}

function cm_close(int $id, int $uid, string $reason): void
{
    cm_tx(function () use ($id, $uid, $reason) {
        $b = cm_one('SELECT * FROM cm_budget WHERE id=? FOR UPDATE', [$id]);
        if (!$b || $b['status'] !== 'approved') throw new DomainException('Only an approved budget can be closed.');
        if ((int) $b['current_version'] !== (int) $b['approved_version']) throw new DomainException('Finish or discard the pending adjustment before closing.');
        cm_q("UPDATE cm_budget SET status='closed', closed_at=NOW(), updated_at=NOW() WHERE id=?", [$id]);
        cm_audit($uid, 'closed', 'budget', $id, $reason);
    });
}

// ---- alerts ---------------------------------------------------------------------------------------------

function cm_levels(): array
{
    return cm_all('SELECT * FROM cm_alert_level ORDER BY percent');
}

/** Record and notify every alert level an approved budget has newly crossed (each fires once per version). */
function cm_checkAlerts(array $b, ?array $fig = null): int
{
    if ($b['status'] !== 'approved' || !$b['approved_version']) return 0;
    $fig = $fig ?? cm_figures($b, cm_version((int) $b['id'], (int) $b['approved_version']));
    $levels = cm_levels();
    $sent = array_column(cm_all('SELECT level_id FROM cm_alert_sent WHERE budget_id=? AND version_no=?', [(int) $b['id'], (int) $b['approved_version']]), 'level_id');
    $fired = 0;
    foreach (cm_levelsToFire($fig['pct'], $levels, $sent) as $lvl) {
        $q = cm_q('INSERT IGNORE INTO cm_alert_sent(budget_id,level_id,version_no,usage_pct,sent_at) VALUES(?,?,?,?,NOW())', [(int) $b['id'], (int) $lvl['id'], (int) $b['approved_version'], $fig['pct']]);
        if ($q->rowCount() !== 1) continue;
        $fired++;
        $n = cm_notify($b, $lvl, $fig);
        cm_q('UPDATE cm_alert_sent SET notified=? WHERE budget_id=? AND level_id=? AND version_no=?', [$n, (int) $b['id'], (int) $lvl['id'], (int) $b['approved_version']]);
        cm_audit(cm_uid(), 'alert', 'budget', (int) $b['id'], $lvl['name'], ['percent' => (float) $lvl['percent'], 'usage' => $fig['pct'], 'notified' => $n]);
    }
    return $fired;
}

function cm_notify(array $b, array $lvl, array $fig): int
{
    $ids = array_filter(array_map('intval', (array) json_decode((string) ($lvl['recipients'] ?? '[]'), true)));
    if (!$ids) return 0;
    $n = 0;
    try {
        if (!function_exists('cdp_commQueueRaw') && is_file(CDP_ROOT . '/helpers/comms.php')) require_once CDP_ROOT . '/helpers/comms.php';
        if (!function_exists('cdp_commQueueRaw')) return 0;
        $subject = 'Budget alert: ' . $b['name'] . ' has used ' . number_format($fig['pct'], 1) . '%';
        $body = 'Budget ' . $b['number'] . ' — ' . $b['name'] . " crossed the \"" . $lvl['name'] . '" level (' . rtrim(rtrim((string) $lvl['percent'], '0'), '.') . "%).\n"
            . 'Budget: ' . cm_fmt($fig['budget'], $b['currency']) . "\nActual: " . cm_fmt($fig['actual'], $b['currency'])
            . "\nCommitments: " . cm_fmt($fig['commitments'], $b['currency']) . "\nRemaining: " . cm_fmt($fig['remaining'], $b['currency'])
            . "\n\nOpen: cost_management.php?view=plan&id=" . (int) $b['id'];
        foreach (cm_all('SELECT email FROM cdb_users WHERE id IN (' . implode(',', $ids) . ') AND active=1') as $u) {
            if (!filter_var($u['email'], FILTER_VALIDATE_EMAIL)) continue;
            try {
                $r = cdp_commQueueRaw($u['email'], 'email', [], ['event' => 'budget_alert', 'body' => $body, 'subject' => $subject]);
                if ((int) ($r['queued'] ?? 0) > 0) $n++;
            } catch (Throwable $e) { error_log('Budget alert e-mail failed: ' . $e->getMessage()); }
        }
    } catch (Throwable $e) {
        error_log('Budget alert notify failed: ' . $e->getMessage());
    }
    return $n;
}

// ---- dashboard & reports --------------------------------------------------------------------------------

/** Dashboard data across approved (open) budgets, totals in the base currency. */
function cm_dashboard(array $f = []): array
{
    $base = cm_settings()['base_currency'];
    $rows = cm_budgets(['status' => 'approved', 'type' => $f['type'] ?? null, 'role' => $f['role'] ?? null]);
    $k = ['budget' => 0, 'actual' => 0, 'commitments' => 0, 'pending' => 0];
    $cats = [];
    $over = [];
    $unmapped = 0;
    foreach ($rows as $r) {
        $fig = $r['fig'];
        try { cm_checkAlerts($r, $fig); } catch (Throwable $e) { error_log('Budget alert check failed: ' . $e->getMessage()); }
        $toB = fn($m) => cm_toBase((int) $m, $r['currency']);
        $k['budget'] += $toB($fig['budget']);
        $k['actual'] += $toB($fig['actual']);
        $k['commitments'] += $toB($fig['commitments']);
        $k['pending'] += $toB($fig['pending_commit']);
        $lineAct = 0;
        foreach ($fig['lines'] as $l) {
            $name = $l['category_name'] ?: 'Uncategorised';
            $cats[$name] = $cats[$name] ?? ['label' => $name, 'budget' => 0, 'actual' => 0];
            $cats[$name]['budget'] += $toB((int) $l['amount']);
            $cats[$name]['actual'] += $toB((int) ($l['actual'] ?? 0));
            $lineAct += (int) ($l['actual'] ?? 0);
            if ($l['actual'] !== null && (int) $l['actual'] > (int) $l['amount']) $over[] = ['budget' => $r, 'scope' => $name, 'budgeted' => (int) $l['amount'], 'actual' => (int) $l['actual'], 'ccy' => $r['currency']];
        }
        if ($fig['scope'] === 'company') $unmapped += $toB($fig['actual']);
        if ($fig['over']) array_unshift($over, ['budget' => $r, 'scope' => 'Whole budget', 'budgeted' => $fig['budget'], 'actual' => $fig['actual'], 'ccy' => $r['currency']]);
    }
    if ($unmapped > 0) $cats['Company-wide spend'] = ['label' => 'Company-wide spend', 'budget' => 0, 'actual' => $unmapped];
    uasort($cats, fn($a, $b) => max($b['budget'], $b['actual']) <=> max($a['budget'], $a['actual']));
    $k += cm_variance($k['budget'], $k['actual'], $k['pending']);
    return ['kpi' => $k, 'cats' => array_values(array_slice($cats, 0, 10)), 'over' => $over, 'budgets' => $rows, 'ccy' => $base,
        'pendingApprovals' => (int) cm_one("SELECT COUNT(*) n FROM cm_budget_version WHERE status='pending'")['n'],
        'alerts' => cm_all('SELECT s.*, l.name level_name, l.percent, b.name budget_name, b.number FROM cm_alert_sent s JOIN cm_alert_level l ON l.id=s.level_id JOIN cm_budget b ON b.id=s.budget_id ORDER BY s.sent_at DESC LIMIT 6')];
}

/** Compact facts for the AI (no personal data). */
function cm_aiSummary(array $dash): array
{
    $ccy = $dash['ccy'];
    $out = ['currency' => $ccy, 'totals' => array_map(fn($v) => is_int($v) ? $v / 100 : $v, array_intersect_key($dash['kpi'], array_flip(['budget', 'actual', 'commitments', 'remaining', 'pct']))), 'budgets' => [], 'categories' => [], 'over_budget' => []];
    foreach (array_slice($dash['budgets'], 0, 25) as $b) $out['budgets'][] = ['number' => $b['number'], 'name' => $b['name'], 'type' => $b['type_name'], 'department' => $b['dept_name'], 'start' => $b['start_date'], 'end' => $b['end_date'],
        'currency' => $b['currency'], 'budget' => $b['fig']['budget'] / 100, 'actual' => $b['fig']['actual'] / 100, 'commitments' => $b['fig']['commitments'] / 100, 'used_pct' => $b['fig']['pct'], 'version' => (int) $b['approved_version']];
    foreach ($dash['cats'] as $c) $out['categories'][] = ['category' => $c['label'], 'budget' => $c['budget'] / 100, 'actual' => $c['actual'] / 100];
    foreach (array_slice($dash['over'], 0, 15) as $o) $out['over_budget'][] = ['budget' => $o['budget']['name'], 'scope' => $o['scope'], 'budgeted' => $o['budgeted'] / 100, 'actual' => $o['actual'] / 100, 'currency' => $o['ccy']];
    return $out;
}

function cm_reportList(): array
{
    return ['bva' => 'Budget vs Actual', 'department' => 'Department budget', 'adjustments' => 'Budget adjustment log', 'over' => 'Over budget', 'transactions' => 'Actual transactions'];
}

/**
 * A report as ['cols' => [key => [label, type]], 'rows' => [...], 'totals' => [...]|null].
 * Types: text, date, money (minor units; row 'ccy'), pct, int.
 */
function cm_report(string $name, array $f): array
{
    $base = cm_settings()['base_currency'];
    switch ($name) {
        case 'department':
            $g = [];
            foreach (cm_budgets($f) as $b) {
                $k = $b['dept_name'] ?: 'No department';
                $g[$k] = $g[$k] ?? ['dept' => $k, 'count' => 0, 'budget' => 0, 'actual' => 0, 'commitments' => 0, 'ccy' => $base];
                $g[$k]['count']++;
                foreach (['budget', 'actual', 'commitments'] as $x) $g[$k][$x] += cm_toBase($b['fig'][$x], $b['currency']);
            }
            $rows = [];
            foreach ($g as $r) $rows[] = $r + ['variance' => $r['budget'] - $r['actual'], 'pct' => cm_usagePct($r['actual'], $r['budget'])];
            $t = ['dept' => 'Total', 'count' => array_sum(array_column($rows, 'count')), 'ccy' => $base];
            foreach (['budget', 'actual', 'commitments', 'variance'] as $x) $t[$x] = array_sum(array_column($rows, $x));
            $t['pct'] = cm_usagePct($t['actual'], $t['budget']);
            return ['cols' => ['dept' => ['Department', 'text'], 'count' => ['Budgets', 'int'], 'budget' => ['Budget', 'money'], 'actual' => ['Actual', 'money'], 'commitments' => ['Commitments', 'money'], 'variance' => ['Variance', 'money'], 'pct' => ['Used', 'pct']],
                'rows' => $rows, 'totals' => $rows ? $t : null, 'note' => 'Amounts converted to ' . $base . '.'];

        case 'adjustments':
            $w = ['1=1']; $a = [];
            if (!empty($f['id'])) { $w[] = 'v.budget_id=?'; $a[] = (int) $f['id']; }
            if (!empty($f['from'])) { $w[] = 'v.created_at>=?'; $a[] = $f['from'] . ' 00:00:00'; }
            if (!empty($f['to'])) { $w[] = 'v.created_at<=?'; $a[] = $f['to'] . ' 23:59:59'; }
            $rows = [];
            foreach (cm_all('SELECT v.*, b.number, b.name, b.currency, p.total prev_total FROM cm_budget_version v JOIN cm_budget b ON b.id=v.budget_id
                LEFT JOIN cm_budget_version p ON p.budget_id=v.budget_id AND p.version_no=v.version_no-1 WHERE ' . implode(' AND ', $w) . ' ORDER BY v.created_at DESC, v.id DESC LIMIT 2000', $a) as $v) {
                $rows[] = ['number' => $v['number'], 'name' => $v['name'], 'version' => 'v' . $v['version_no'], 'reason' => $v['reason'], 'by' => cm_userName((int) $v['created_by']), 'created' => $v['created_at'],
                    'prev' => $v['prev_total'] === null ? null : (int) $v['prev_total'], 'total' => (int) $v['total'], 'change' => $v['prev_total'] === null ? null : (int) $v['total'] - (int) $v['prev_total'],
                    'status' => cm_statusPill($v['status'])[0], 'approved' => $v['approved_at'] ? $v['approved_at'] . ' · ' . cm_userName((int) $v['approved_by']) : '', 'ccy' => $v['currency']];
            }
            return ['cols' => ['number' => ['Budget #', 'text'], 'name' => ['Budget', 'text'], 'version' => ['Version', 'text'], 'reason' => ['Reason', 'text'], 'by' => ['Prepared by', 'text'], 'created' => ['Created', 'date'],
                'prev' => ['Previous total', 'money'], 'total' => ['New total', 'money'], 'change' => ['Change', 'money'], 'status' => ['Status', 'text'], 'approved' => ['Approved', 'text']], 'rows' => $rows, 'totals' => null];

        case 'over':
            $rows = [];
            foreach (cm_budgets($f) as $b) {
                $fig = $b['fig'];
                if ($fig['over']) $rows[] = ['number' => $b['number'], 'name' => $b['name'], 'scope' => 'Whole budget', 'budget' => $fig['budget'], 'actual' => $fig['actual'], 'over' => $fig['actual'] - $fig['budget'], 'pct' => $fig['pct'], 'ccy' => $b['currency']];
                foreach ($fig['lines'] as $l) if ($l['actual'] !== null && (int) $l['actual'] > (int) $l['amount'])
                    $rows[] = ['number' => $b['number'], 'name' => $b['name'], 'scope' => $l['category_name'] . ($l['account_code'] ? ' · ' . $l['account_code'] : ''), 'budget' => (int) $l['amount'], 'actual' => (int) $l['actual'], 'over' => (int) $l['actual'] - (int) $l['amount'], 'pct' => cm_usagePct((int) $l['actual'], (int) $l['amount']), 'ccy' => $b['currency']];
            }
            return ['cols' => ['number' => ['Budget #', 'text'], 'name' => ['Budget', 'text'], 'scope' => ['Scope', 'text'], 'budget' => ['Budget', 'money'], 'actual' => ['Actual', 'money'], 'over' => ['Over by', 'money'], 'pct' => ['Used', 'pct']], 'rows' => $rows, 'totals' => null];

        case 'transactions':
            $rows = [];
            if (!cm_ledgerReady()) return ['cols' => [], 'rows' => [], 'totals' => null, 'note' => 'The accounting ledger is not installed yet.'];
            $from = ($f['from'] ?? '') ?: date('Y-01-01');
            $to = ($f['to'] ?? '') ?: date('Y-12-31');
            $accs = [];
            if (!empty($f['id']) && ($b = cm_budget((int) $f['id']))) {
                $from = max($from, $b['start_date']);
                $to = min($to, $b['end_date']);
                $v = cm_baseline($b);
                $accs = $v ? array_values(array_unique(array_filter(array_map(fn($l) => (int) $l['account_id'], cm_versionLines((int) $v['id']))))) : [];
            }
            if (!empty($f['account'])) $accs = [(int) $f['account']];
            $ex = cm_excludedSources();
            $src = cm_sourceSql();
            $sql = "SELECT j.id jid, j.entry_date, j.description, j.source_key, a.code, a.name acc, l.debit, l.credit, l.memo, ($src) src
                FROM cdb_acc_lines l JOIN cdb_acc_journals j ON j.id=l.journal_id JOIN cdb_acc_accounts a ON a.id=l.account_id AND a.type='expense' " . cm_sourceJoin() . "
                WHERE j.status='posted' AND j.entry_date BETWEEN ? AND ?" . ($accs ? ' AND l.account_id IN (' . implode(',', array_map('intval', $accs)) . ')' : '')
                . ($ex ? " AND ($src) NOT IN ('" . implode("','", $ex) . "')" : '') . ' ORDER BY j.entry_date DESC, j.id DESC LIMIT 2000';
            $labels = ['expense' => 'Expense', 'bill' => 'Purchase bill', 'payroll' => 'Payroll', 'ledger' => 'Journal'];
            foreach (cm_all($sql, [$from, $to]) as $r) $rows[] = ['date' => $r['entry_date'], 'journal' => 'JE-' . $r['jid'], 'description' => $r['memo'] !== '' ? $r['description'] . ' — ' . $r['memo'] : $r['description'],
                'account' => $r['code'] . ' ' . $r['acc'], 'source' => $labels[$r['src']] ?? ucfirst((string) $r['src']), 'debit' => (int) $r['debit'], 'credit' => (int) $r['credit'], 'net' => (int) $r['debit'] - (int) $r['credit'], 'ccy' => $base];
            $t = ['date' => 'Total', 'ccy' => $base, 'debit' => array_sum(array_column($rows, 'debit')), 'credit' => array_sum(array_column($rows, 'credit')), 'net' => array_sum(array_column($rows, 'net'))];
            return ['cols' => ['date' => ['Date', 'date'], 'journal' => ['Journal', 'text'], 'description' => ['Description', 'text'], 'account' => ['Account', 'text'], 'source' => ['Source', 'text'],
                'debit' => ['Debit', 'money'], 'credit' => ['Credit', 'money'], 'net' => ['Net cost', 'money']], 'rows' => $rows, 'totals' => $rows ? $t : null,
                'note' => 'Posted expense-account lines from ' . $from . ' to ' . $to . ($accs ? ' on the budget\'s mapped accounts' : ' on all expense accounts') . ', in ' . $base . '.'];

        default: // bva
            $rows = [];
            foreach (cm_budgets($f) as $b) {
                $fig = $b['fig'];
                $rows[] = ['number' => $b['number'], 'name' => $b['name'], 'type' => $b['type_name'], 'dept' => $b['dept_name'], 'period' => $b['start_date'] . ' → ' . $b['end_date'], 'status' => cm_statusPill($b['status'])[0],
                    'budget' => $fig['budget'], 'actual' => $fig['actual'], 'commitments' => $fig['commitments'], 'variance' => $fig['variance'], 'pct' => $fig['pct'], 'ccy' => $b['currency'],
                    '_base' => ['budget' => cm_toBase($fig['budget'], $b['currency']), 'actual' => cm_toBase($fig['actual'], $b['currency']), 'commitments' => cm_toBase($fig['commitments'], $b['currency'])]];
            }
            $t = null;
            if ($rows) {
                $t = ['number' => 'Total', 'ccy' => $base];
                foreach (['budget', 'actual', 'commitments'] as $x) $t[$x] = array_sum(array_map(fn($r) => $r['_base'][$x], $rows));
                $t['variance'] = $t['budget'] - $t['actual'];
                $t['pct'] = cm_usagePct($t['actual'], $t['budget']);
            }
            return ['cols' => ['number' => ['Budget #', 'text'], 'name' => ['Budget', 'text'], 'type' => ['Type', 'text'], 'dept' => ['Department', 'text'], 'period' => ['Period', 'text'], 'status' => ['Status', 'text'],
                'budget' => ['Budget', 'money'], 'actual' => ['Actual', 'money'], 'commitments' => ['Commitments', 'money'], 'variance' => ['Variance', 'money'], 'pct' => ['Used', 'pct']],
                'rows' => $rows, 'totals' => $t, 'note' => 'Each budget is measured against its approved baseline version. Totals converted to ' . $base . '.'];
    }
}

function cm_csv(string $filename, array $rep): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '', $filename) . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, array_map(fn($c) => $c[0], $rep['cols']));
    $emit = function ($r) use ($out, $rep) {
        $line = [];
        foreach ($rep['cols'] as $k => $c) {
            $v = $r[$k] ?? '';
            if ($c[1] === 'money' && $v !== '' && $v !== null) $v = cm_decimal((int) $v);
            $line[] = cm_csvCell($v ?? '');
        }
        fputcsv($out, $line);
    };
    foreach ($rep['rows'] as $r) $emit($r);
    if (!empty($rep['totals'])) $emit($rep['totals']);
    fclose($out);
    exit;
}

// ---- settings writes -------------------------------------------------------------------------------------

function cm_settingsSave(string $group, array $p, int $uid): string
{
    $op = (string) ($p['op'] ?? 'save');
    $id = (int) ($p['id'] ?? 0);
    switch ($group) {
        case 'general':
            $prefix = trim((string) ($p['prefix'] ?? ''));
            $next = (int) ($p['next_number'] ?? 0);
            $fmt = (string) ($p['number_format'] ?? 'number');
            $base = strtoupper(trim((string) ($p['base_currency'] ?? 'GHS')));
            $e = [];
            if (!preg_match('/^[A-Za-z0-9\/\-_.]{0,20}$/', $prefix)) $e['prefix'] = 'The prefix may use up to 20 letters, digits, / - _ or .';
            if ($next < 1 || $next > 99999999) $e['next_number'] = 'The next number must be at least 1.';
            if (!isset(cm_numberFormats()[$fmt])) $e['number_format'] = 'Choose a number format.';
            if (!preg_match('/^[A-Z]{3}$/', $base)) $e['base_currency'] = 'Use a 3-letter currency code.';
            if ($e) throw new CmValidation($e);
            cm_q('UPDATE cm_settings SET prefix=?,next_number=?,number_format=?,base_currency=?,updated_by=?,updated_at=NOW() WHERE id=1', [$prefix, $next, $fmt, $base, $uid]);
            cm_audit($uid, 'settings', 'settings', 1, '', ['group' => 'general', 'prefix' => $prefix, 'next' => $next, 'format' => $fmt]);
            return 'Numbering saved.';

        case 'integration':
            $f = fn($k) => empty($p[$k]) ? 0 : 1;
            cm_q('UPDATE cm_settings SET integrate_expenses=?,integrate_payroll=?,integrate_purchase=?,updated_by=?,updated_at=NOW() WHERE id=1', [$f('integrate_expenses'), $f('integrate_payroll'), $f('integrate_purchase'), $uid]);
            cm_audit($uid, 'settings', 'settings', 1, '', ['group' => 'integration', 'expenses' => $f('integrate_expenses'), 'payroll' => $f('integrate_payroll'), 'purchase' => $f('integrate_purchase')]);
            return 'Data integration saved.';

        case 'types':
            if ($op === 'delete') {
                $used = (int) cm_one('SELECT COUNT(*) n FROM cm_budget WHERE type_id=?', [$id])['n'];
                $used ? cm_q('UPDATE cm_type SET active=0 WHERE id=?', [$id]) : cm_q('DELETE FROM cm_type WHERE id=?', [$id]);
                cm_audit($uid, $used ? 'deactivated' : 'deleted', 'type', $id);
                return $used ? 'Type is used by budgets, so it was switched off instead.' : 'Type deleted.';
            }
            $name = trim((string) ($p['name'] ?? ''));
            if ($name === '' || mb_strlen($name) > 120) throw new CmValidation(['name' => 'Give the type a name.']);
            if (cm_one('SELECT id FROM cm_type WHERE name=? AND id<>?', [$name, $id])) throw new CmValidation(['name' => 'A type with that name exists.']);
            $desc = mb_substr(trim((string) ($p['description'] ?? '')), 0, 255);
            $id ? cm_q('UPDATE cm_type SET name=?,description=?,active=? WHERE id=?', [$name, $desc, empty($p['active']) ? 0 : 1, $id])
                : cm_q('INSERT INTO cm_type(name,description,created_at) VALUES(?,?,NOW())', [$name, $desc]);
            cm_audit($uid, $id ? 'edited' : 'created', 'type', $id ?: (int) cm_db()->lastInsertId(), '', ['name' => $name]);
            return 'Budget type saved.';

        case 'categories':
            if ($op === 'delete') {
                $used = (int) cm_one('SELECT COUNT(*) n FROM cm_budget_line WHERE category_id=?', [$id])['n'] + (int) cm_one('SELECT COUNT(*) n FROM cm_category WHERE parent_id=?', [$id])['n'];
                $used ? cm_q('UPDATE cm_category SET active=0 WHERE id=?', [$id]) : cm_q('DELETE FROM cm_category WHERE id=?', [$id]);
                cm_audit($uid, $used ? 'deactivated' : 'deleted', 'category', $id);
                return $used ? 'Category is in use, so it was switched off instead.' : 'Category deleted.';
            }
            $name = trim((string) ($p['name'] ?? ''));
            $parent = (int) ($p['parent_id'] ?? 0) ?: null;
            $acc = (int) ($p['account_id'] ?? 0) ?: null;
            $e = [];
            if ($name === '' || mb_strlen($name) > 120) $e['name'] = 'Give the category a name.';
            $parentOf = [];
            foreach (cm_all('SELECT id,parent_id FROM cm_category') as $r) $parentOf[(int) $r['id']] = (int) $r['parent_id'];
            if ($parent && !isset($parentOf[$parent])) $e['parent_id'] = 'Choose a parent from the list.';
            elseif ($id && cm_wouldCycle($parentOf, $id, $parent)) $e['parent_id'] = 'A category cannot sit under itself or one of its children.';
            if ($acc && !isset(cm_expenseAccounts()[$acc])) $e['account_id'] = 'The default account must be an expense account.';
            if ($e) throw new CmValidation($e);
            $code = mb_substr(strtoupper(trim((string) ($p['code'] ?? ''))), 0, 30);
            $id ? cm_q('UPDATE cm_category SET name=?,code=?,parent_id=?,account_id=?,active=? WHERE id=?', [$name, $code, $parent, $acc, empty($p['active']) ? 0 : 1, $id])
                : cm_q('INSERT INTO cm_category(name,code,parent_id,account_id,created_at) VALUES(?,?,?,?,NOW())', [$name, $code, $parent, $acc]);
            cm_audit($uid, $id ? 'edited' : 'created', 'category', $id ?: (int) cm_db()->lastInsertId(), '', ['name' => $name, 'parent' => $parent]);
            return 'Category saved.';

        case 'approval':
            if ($op === 'delete') {
                cm_q('DELETE FROM cm_approval_step WHERE id=?', [$id]);
                cm_audit($uid, 'deleted', 'approval_step', $id);
                return 'Approval step removed.';
            }
            $name = trim((string) ($p['name'] ?? ''));
            $order = (int) ($p['step_order'] ?? 1);
            $who = (string) ($p['approver'] ?? '');
            $usr = str_starts_with($who, 'u:') ? (int) substr($who, 2) : null;
            $role = str_starts_with($who, 'r:') ? (int) substr($who, 2) : null;
            $e = [];
            if ($name === '' || mb_strlen($name) > 120) $e['name'] = 'Name the step, e.g. "Finance review".';
            if ($order < 1 || $order > 99) $e['step_order'] = 'Order must be 1–99.';
            if ($usr && !isset(cm_staff()[$usr])) $e['approver'] = 'Choose an approver from the list.';
            if ($role && !isset(cm_departments()[$role]) && !in_array($role, [2, 9], true)) $e['approver'] = 'Choose an approver from the list.';
            if ($e) throw new CmValidation($e);
            $id ? cm_q('UPDATE cm_approval_step SET name=?,step_order=?,approver_user_id=?,approver_role_id=?,active=? WHERE id=?', [$name, $order, $usr, $role, empty($p['active']) ? 0 : 1, $id])
                : cm_q('INSERT INTO cm_approval_step(name,step_order,approver_user_id,approver_role_id,created_at) VALUES(?,?,?,?,NOW())', [$name, $order, $usr, $role]);
            cm_audit($uid, $id ? 'edited' : 'created', 'approval_step', $id ?: (int) cm_db()->lastInsertId(), '', ['name' => $name, 'order' => $order, 'user' => $usr, 'role' => $role]);
            return 'Approval step saved. Budgets already waiting follow the new steps from their next decision.';

        case 'rates':
            return cm_tx(function () use ($op, $p, $id, $uid) {
                if ($op === 'delete') {
                    $r = cm_one('SELECT * FROM cm_rate WHERE id=? FOR UPDATE', [$id]);
                    if ($r) {
                        cm_q('DELETE FROM cm_rate WHERE id=?', [$id]);
                        cm_q('INSERT INTO cm_rate_log(from_ccy,to_ccy,old_rate,new_rate,changed_by,changed_at) VALUES(?,?,?,NULL,?,NOW())', [$r['from_ccy'], $r['to_ccy'], $r['rate'], $uid]);
                    }
                    return 'Rate removed.';
                }
                $e = cm_validateRate($p);
                if ($e) throw new CmValidation(['rate' => implode(' ', $e)]);
                $f = strtoupper(trim($p['from_ccy'])); $t = strtoupper(trim($p['to_ccy'])); $rate = (float) $p['rate'];
                $old = cm_one('SELECT * FROM cm_rate WHERE from_ccy=? AND to_ccy=? FOR UPDATE', [$f, $t]);
                cm_q('INSERT INTO cm_rate(from_ccy,to_ccy,rate,updated_by,updated_at) VALUES(?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE rate=VALUES(rate),updated_by=VALUES(updated_by),updated_at=NOW()', [$f, $t, $rate, $uid]);
                cm_q('INSERT INTO cm_rate_log(from_ccy,to_ccy,old_rate,new_rate,changed_by,changed_at) VALUES(?,?,?,?,?,NOW())', [$f, $t, $old['rate'] ?? null, $rate, $uid]);
                return "Rate $f → $t saved.";
            });

        case 'alerts':
            if ($op === 'delete') {
                cm_q('UPDATE cm_alert_level SET active=0 WHERE id=?', [$id]);
                cm_audit($uid, 'deactivated', 'alert_level', $id);
                return 'Alert level switched off (kept for the alert history).';
            }
            $e = cm_validateLevel($p);
            if ($e) throw new CmValidation(['percent' => implode(' ', $e)]);
            $staff = cm_staff();
            $rec = array_values(array_filter(array_map('intval', (array) ($p['recipients'] ?? [])), fn($u) => isset($staff[$u])));
            $vals = [trim($p['name']), round((float) $p['percent'], 2), json_encode($rec)];
            $id ? cm_q('UPDATE cm_alert_level SET name=?,percent=?,recipients=?,active=? WHERE id=?', array_merge($vals, [empty($p['active']) ? 0 : 1, $id]))
                : cm_q('INSERT INTO cm_alert_level(name,percent,recipients,created_at) VALUES(?,?,?,NOW())', $vals);
            cm_audit($uid, $id ? 'edited' : 'created', 'alert_level', $id ?: (int) cm_db()->lastInsertId(), '', ['percent' => $vals[1], 'recipients' => $rec]);
            return 'Alert level saved.';
    }
    throw new DomainException('Unknown settings group.');
}

function cm_settingsGroups(): array
{
    return ['general' => 'General', 'integration' => 'Data Integration', 'types' => 'Budget Type', 'categories' => 'Budget Category',
        'approval' => 'Approval Settings', 'rates' => 'Currency Rates', 'alerts' => 'Budget Alert Levels'];
}

/** Validation failure carrying field => message pairs. */
class CmValidation extends DomainException
{
    public array $errors;

    public function __construct(array $errors)
    {
        $this->errors = $errors;
        parent::__construct(implode(' ', $errors));
    }
}
