<?php
/** Forensics on phones and tablets: addresses, words, the period sheet and the rows of a check. Needs $d. */
$tab = $d['tab'];
$span = ['from' => $d['from'], 'to' => $d['to']];
$fu = fn(array $p) => h('forensics.php?' . http_build_query(array_filter($p + $span, fn($v) => $v !== '' && $v !== null)));
$fur = fn(array $p) => 'forensics.php?' . http_build_query(array_filter($p + $span, fn($v) => $v !== '' && $v !== null));
$period = $d['from'] === $d['to'] ? sl_date($d['from'], 'D j M') : sl_date($d['from'], 'j M') . ' to ' . sl_date($d['to'], 'j M');
$sevPill = ['bad' => ['Serious', 'overdue'], 'warn' => ['Check', 'onway'], 'info' => ['Note', 'plain']];
$icons = ['ghost' => 'hash', 'refused' => 'x', 'hidden' => 'eye', 'dupes' => 'layers', 'deletes' => 'trash', 'orphanprint' => 'print', 'regress' => 'reply', 'skipcode' => 'key', 'unpaid' => 'receipt', 'afterhours' => 'clock', 'burst' => 'activity'];
$noun = ['overview' => 'Forensics', 'trace' => 'Trace a package', 'integrity' => 'Checks', 'days' => 'Days', 'staff' => 'People', 'customers' => 'Customers', 'explorer' => 'All events', 'ask' => 'Ask a question'];
$finMoney = cdp_financeEnabled();
$back = 'forensics.php';
$sub = $period;
if ($tab === 'overview') $back = pa_isManager() ? 'admin_controls.php' : sl_route('Main');
if ($tab === 'trace' && ($d['q'] !== '' || $d['rec'])) $back = 'forensics.php?tab=trace';
if ($tab === 'staff' && $d['uid']) { $back = $fur(['tab' => 'staff']); }
if ($tab === 'customers' && $d['c']) { $back = $fur(['tab' => 'customers', 'q' => $d['q']]); }
if ($tab === 'integrity' && isset($_GET['f'])) $back = $fur(['tab' => 'integrity']);
if ($tab === 'days' && isset($_GET['day'])) { $back = $fur(['tab' => 'days']); $sub = sl_date($d['day'], 'l j M Y'); }
if ($tab === 'trace') $sub = $d['rec']['trk'] ?? '';
$rows = [];
foreach (['integrity' => 'shield', 'days' => 'calendar', 'customers' => 'user', 'explorer' => 'filter', 'ask' => 'ai'] as $t => $ic) if ($t !== $tab) $rows[] = ['icon' => $ic, 'label' => $noun[$t], 'href' => $fur(['tab' => $t])];
if (in_array($tab, ['integrity', 'days', 'explorer'], true) && $d['canExport']) $rows[] = ['icon' => 'download', 'label' => 'Export this list', 'sub' => 'Spreadsheet', 'href' => $fur(['tab' => $tab, 'export' => 'csv'] + array_intersect_key($_GET, array_flip(['q', 'uid', 'tone', 'kind', 'src', 'day'])))];

$periodSheet = '<div class="v2-shb"><section class="mx-card mx-list">';
$keep = array_intersect_key($_GET, array_flip(['q', 'uid', 'cid', 'f', 'tone', 'kind']));
foreach ($d['presets'] as $l => [$a, $b]) $periodSheet .= sl_lRow('calendar', $l, $a === $b ? sl_date($a, 'D j M') : sl_date($a, 'j M') . ' to ' . sl_date($b, 'j M'), 'forensics.php?' . http_build_query(['tab' => $tab, 'from' => $a, 'to' => $b] + $keep), $a === $d['from'] && $b === $d['to'] ? ['Chosen', 'delivered'] : null);
$periodSheet .= '</section><form action="forensics.php" method="get" class="lx-form"><input type="hidden" name="tab" value="' . h($tab) . '">';
foreach ($keep as $k => $v) if (is_scalar($v)) $periodSheet .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
$periodSheet .= '<div class="lx-2">' . sl_gIn('From', 'from', 'date', $d['from']) . sl_gIn('To', 'to', 'date', $d['to']) . '</div><div class="mx-btns"><button type="submit" class="mx-btn">Show this period</button></div></form></div>';
if ($tab !== 'trace' && $tab !== 'ask') sl_phoneSheet('fx-period', 'Period', $periodSheet);
$periodRow = '<section class="mx-card mx-list"><button type="button" class="mx-row" data-sheet="fx-period" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-calendar" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($period) . '</b><small>' . h(pa_n((int) $d['days'], 'day')) . ' · change the period</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button></section>';

/** One row of a check: the first readable fields, with a link to the record when the check knows it. */
$findRow = function (array $f, array $r, string $ic) {
    $cols = array_keys($f['cols']);
    $v = fn($k) => is_scalar($r[$k] ?? '') ? trim((string) ($r[$k] ?? '')) : '';
    $head = '';
    foreach (['number', 'record', 'what', 'page', 'by'] as $k) if (isset($f['cols'][$k]) && $v($k) !== '') { $head = $k; break; }
    if ($head === '') $head = $cols[0];
    $s = [];
    foreach ($cols as $k) {
        if ($k === $head || $v($k) === '') continue;
        $t = in_array($k, ['at', 'start', 'last'], true) ? sl_date($v($k), 'D j M H:i') : $v($k);
        $s[] = in_array($k, ['at', 'start', 'by', 'to', 'customer', 'what', 'cause', 'why', 'reason', 'user'], true) ? $t : $f['cols'][$k] . ' ' . $t;
    }
    $href = '';
    if (!empty($f['link']) && !empty($r[$f['link'][2]])) $href = fx_traceHref((string) $r[$f['link'][1]], (int) $r[$f['link'][2]]);
    elseif ($v('number') !== '') $href = 'forensics.php?tab=trace&q=' . rawurlencode($v('number'));
    $t = sl_lText($v($head));
    return sl_lRow($ic, $t !== '' ? mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1) : 'Entry', mb_strimwidth(sl_lText(implode(' · ', $s)), 0, 220, '…'), $href, null, null, $head === 'number');
};
