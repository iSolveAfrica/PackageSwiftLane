<?php
/** One traced parcel on a tablet: its steps on lanes over time, the chosen step, what was found and the facts. $d: rec, events, find, clock, aliases as sl_forensics_trace() gives them. */
if (!function_exists('mg_trace')) {
    function mg_trace(array $d, bool $full, string $ask): string
    {
        $r = $d['rec'];
        $ev = array_values(array_filter($d['events'], fn($e) => cdp_financeEnabled() || $e['src'] !== 'payment'));
        usort($ev, fn($a, $b) => strcmp((string) $a['ts'], (string) $b['ts']));
        $lanes = ['warehouse' => ['warehouse', 'Warehouse'], 'edit' => ['edit', 'Changes'], 'user' => ['user', 'Customer'], 'dollar' => ['dollar', 'Money'], 'message' => ['message', 'Messages']];
        $of = fn(array $e) => ['handover' => 'warehouse', 'status' => 'warehouse', 'code' => 'warehouse', 'delivery' => 'warehouse', 'payment' => 'dollar', 'message' => 'message', 'notify' => 'message', 'prealert' => 'user', 'dispute' => 'user', 'support' => 'user', 'profile' => 'user'][$e['src']] ?? 'edit';
        // the same step again right after is one stop
        $st = [];
        foreach ($ev as $e) { $p = count($st) - 1; if ($p >= 0 && $of($st[$p]) === $of($e) && $st[$p]['title'] === $e['title']) { $st[$p]['x'] = ($st[$p]['x'] ?? 1) + 1; continue; } $st[] = $e; }
        $many = count($st) > 12;
        if ($many) { // keep the first, everything marked, and the newest
            $keep = [0 => 1];
            foreach ($st as $i => $e) if (in_array($e['tone'], ['bad'], true) && count($keep) < 6) $keep[$i] = 1;
            for ($i = count($st) - 1; $i > 0 && count($keep) < 12; $i--) $keep[$i] = 1;
            ksort($keep); $st = array_values(array_intersect_key($st, $keep));
        }
        if (!cdp_financeEnabled()) unset($lanes['dollar']);
        $keys = array_keys($lanes); $n = count($st); $pick = $n - 1;
        foreach ($st as $i => $e) if ($e['tone'] === 'bad') $pick = $i;
        $bad = array_values(array_filter($d['find'], fn($f) => $f['sev'] === 'bad')); $warn = array_values(array_filter($d['find'], fn($f) => $f['sev'] === 'warn'));
        $lead = $bad[0]['text'] ?? $warn[0]['text'] ?? '';
        $pts = $dots = $cards = '';
        foreach ($st as $i => $e) {
            $x = $n > 1 ? ($i + .5) / $n * 100 : 50; $y = array_search($of($e), $keys, true);
            $pts .= round($x * 10) . ',' . ($y * 44 + 22) . ' ';
            $t = sl_lText($e['title'] ?? 'Event'); $t = mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1);
            $dots .= '<button type="button" class="' . ($e['tone'] === 'bad' ? 'bad' : ($e['tone'] === 'warn' ? 'warn' : '')) . ($i === $pick ? ' on' : '') . '" style="left:' . round($x, 2) . '%;top:' . ($y * 44 + 22) . 'px" data-mg-step="' . $i . '" aria-pressed="' . ($i === $pick ? 'true' : 'false') . '" aria-label="' . h($t . ', ' . sl_date($e['ts'], 'D j M H:i')) . '"><i class="ic ' . h($e['icon'] ?? 'i-clock') . '" aria-hidden="true"></i></button><span style="left:' . round($x, 2) . '%">' . h(sl_date($e['ts'], 'j M')) . '<br>' . h(sl_date($e['ts'], 'H:i')) . '</span>';
            $detail = preg_match('/^Page \S+\.php$/', (string) ($e['detail'] ?? '')) ? '' : sl_lText($e['detail'] ?? '');
            $kv = [['Who', sl_lText($e['who'] ?? '') ?: 'The system'], ['When', sl_date($e['ts'], 'D j M, H:i')], ['How often', isset($e['x']) ? $e['x'] . ' times' : '']];
            foreach (array_slice((array) ($e['extra']['changes'] ?? []), 0, 6) as $c) if (is_array($c)) { $c = array_values($c); $kv[] = [ucfirst(sl_lText((string) ($c[0] ?? 'Change'))), sl_lText(((string) ($c[1] ?? '') ?: 'empty') . ' to ' . ((string) ($c[2] ?? '') ?: 'empty'))]; }
            $cards .= '<div data-mg-card="' . $i . '"' . ($i === $pick ? '' : ' hidden') . '><div class="mg-h" style="padding:0 0 12px"><span class="gi ' . ($e['tone'] === 'bad' ? 'red' : ($e['tone'] === 'warn' ? '' : 'plain')) . '"><i class="ic ' . h($e['icon'] ?? 'i-clock') . '" aria-hidden="true"></i></span><h2>' . h($t) . '</h2></div>' . mg_kv($kv) . ($detail !== '' ? '<p class="mg-dim">' . h(mb_strimwidth($detail, 0, 260, '…')) . '</p>' : '') . '</div>';
        }
        $lab = ''; foreach ($lanes as [$ic, $l]) $lab .= '<span><i class="ic i-' . $ic . '" aria-hidden="true"></i>' . $l . '</span>';
        $h = count($lanes) * 44;
        $msg = array_filter($ev, fn($e) => $e['src'] === 'message'); $mb = count(array_filter($msg, fn($e) => ($e['tone'] ?? '') === 'bad'));
        $facts = [['Type', $r['type']], ['Status', $r['status'] ?: 'None'], ['Customer', $r['customer'] ?: 'None'], ['Entered by', sl_lText($r['createdBy'] ?: 'Not recorded')], ['Branch', $r['agency'] ?? ''], ['Weight', !empty($r['weight']) ? rtrim(rtrim(sl_num($r['weight'], 2), '0'), '.') . ' ' . ($GLOBALS['core']->weight_p ?? 'lb') : ''], ['In load', $r['cons']['trk'] ?? ''], ['Rider', $r['driver'] ?? '']];
        foreach (array_slice((array) $r['carrier'], 0, 3) as $c) if (is_scalar($c) && $c !== '') $facts[] = ['Postal tracking', (string) $c];
        $facts[] = ['Messages', $msg ? sl_num(count($msg)) . ($mb ? ', ' . $mb . ' failed' : ', none failed') : 'None'];
        if (($d['clock']['handed'] ?? '') !== '') $facts[] = ['Handed out', sl_date($d['clock']['handed'], 'j M H:i')];
        foreach (array_slice($d['aliases'] ?? [], 0, 3) as $a) $facts[] = ['Lost number', $a['number']];
        $rest = array_filter($d['find'], fn($f) => $f['text'] !== $lead);
        $o = '<article class="pn clip"><div class="mg-h">' . mg_up() . '<div style="flex:1;min-width:0"><h2 class="mono">' . h($r['trk']) . '</h2><small>' . h($lead !== '' ? sl_lText($lead) : 'Everything adds up') . '</small></div><span class="sl-pill ' . ($bad ? 'overdue">Serious' : ($warn ? 'pending">Check' : 'delivered">Clean')) . '</span></div>';
        if ($n) $o .= '<div class="mg-lane"><div class="lab">' . $lab . '</div><div class="fld0" style="height:' . ($h + 44) . 'px"><svg viewBox="0 0 1000 ' . $h . '" preserveAspectRatio="none" style="height:' . $h . 'px" aria-hidden="true"><polyline points="' . trim($pts) . '" fill="none" stroke="currentColor" stroke-width="1.5" stroke-dasharray="5 4" vector-effect="non-scaling-stroke"/></svg>' . $dots . '</div></div>';
        $o .= '</article><div class="mg-tr2"><article class="pn"><div class="mg-body">' . ($cards ?: mg_none('clock', 'No events')) . '</div>' . ($n > 1 ? '<div class="mg-act"><button type="button" class="tbtn" data-mg-go="-1" aria-label="Step before"><i class="ic i-left" aria-hidden="true"></i></button><button type="button" class="tbtn" data-mg-go="1" aria-label="Next step"><i class="ic i-right" aria-hidden="true"></i></button>' . (($r['href'] ?? '') !== '' ? '<a class="tbtn" style="flex:1" href="' . h($r['href']) . '">Open the parcel</a>' : '') . '</div>' : '') . '</article>'
            . '<article class="pn"><div class="mg-body"><div class="mg-c" style="grid-template-columns:repeat(2,minmax(0,1fr))">' . implode('', array_map(fn($f) => $f[1] !== '' ? '<div class="mg-f"><small>' . h($f[0]) . '</small><b>' . h((string) $f[1]) . '</b></div>' : '', $facts)) . '</div>'
            . ($rest ? '<h3 class="mg-t">Also found</h3><div class="mg-flat">' . implode('', array_map(fn($f) => mg_row('alert', sl_lText($f['text']), '', ['wrap' => true, 'tone' => $f['sev'] === 'bad' ? 'red' : ($f['sev'] === 'warn' ? '' : 'plain')]), $rest)) . '</div>' : '') . ($full ? $ask : '') . '</div></article></div>';
        $exp = $full && cdp_canExportData() ? '<a class="tbtn" href="' . h('forensics.php?tab=trace&t=' . $r['t'] . '&id=' . (int) $r['id'] . '&export=csv') . '" download><i class="ic i-download" aria-hidden="true"></i>Export this trace</a>' : '';
        return $o . '<article class="pn clip"><div class="ph in"><h2>' . h(pa_n(count($ev), 'event')) . '</h2>' . $exp . '</div><div class="mg-ev" style="padding:0 20px 18px">' . sl_lEvents($d['events'], 80) . '</div></article>';
    }
}
