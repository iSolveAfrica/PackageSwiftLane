<?php
/** A report of the books as a table: $rows as acc_report() gives them. Amount columns stand to the right. */
if (!function_exists('sl_tmTable')) {
    function sl_tmTable(array $rows, int $max = 400): string
    {
        if (!$rows) return '<div class="none" style="flex:1"><i class="ic i-chart" aria-hidden="true"></i><b>Nothing posted in this period</b></div>';
        $heads = [];
        foreach ($rows as $r) $heads = array_values(array_unique(array_merge($heads, array_keys($r))));
        $num = [];
        foreach ($heads as $x) { $v = array_filter(array_map(fn($r) => (string) ($r[$x] ?? ''), array_slice($rows, 0, 60)), 'strlen'); $num[$x] = $x !== 'Code' && strtolower((string) $x) !== 'code' && $v && !array_filter($v, fn($y) => !preg_match('/^(GH₵ ?)?-?[\d,]+(\.\d+)?%?$/u', $y)); }
        $o = '<div class="tm-tw"><table class="tbl"><thead><tr>';
        foreach ($heads as $x) $o .= '<th' . ($num[$x] ? ' class="n"' : '') . '>' . h(ucfirst(str_replace('_', ' ', (string) $x))) . '</th>';
        $o .= '</tr></thead><tbody>';
        foreach (array_slice($rows, 0, $max) as $r) {
            $o .= '<tr' . (preg_match('/^(total|net|gross)/i', trim((string) (array_values(array_filter($r, fn($y) => trim((string) $y) !== ''))[0] ?? ''))) ? ' class="sum"' : '') . '>';
            foreach ($heads as $x) { $y = (string) ($r[$x] ?? ''); if (preg_match('/^\d{4}-\d{2}-\d{2}/', $y)) $y = sl_date($y, 'j M Y'); $y = preg_replace('/^GH₵ -/u', '−GH₵', $y); $y = str_replace('GH₵ ', 'GH₵', $y); if (preg_match('/^[a-z][a-z ]+$/', $y)) $y = ucfirst($y); $o .= '<td' . ($num[$x] ? ' class="n"' : '') . '>' . h($y) . '</td>'; }
            $o .= '</tr>';
        }
        return $o . '</tbody></table></div>' . (count($rows) > $max ? '<p class="tm-m" style="padding:12px 20px">The first ' . $max . ' of ' . sl_num(count($rows)) . ' lines</p>' : '');
    }
}
