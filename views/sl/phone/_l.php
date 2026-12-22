<?php
/** Shared pieces of the management phone screens (hubs, approvals, reports, data centre, forensics). Classes are the design's. */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_g.php';

if (!function_exists('sl_lTop')) {

    /** Own stylesheet + app bar. $rows: rows of the "..." sheet before the usual ones. */
    function sl_lTop(string $title, string $sub, string $back, array $rows = []): string
    {
        return '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-l.css')) . '">' . sl_gTop($title, $sub, $back, $rows);
    }

    /** Row: icon tile, title, small text, then a pill [word, class] or an arrow. $href '' = not a link. $search: extra words for the filter. */
    function sl_lRow(string $icon, string $title, string $sub = '', string $href = '', ?array $pill = null, ?string $search = null, bool $mono = false): string
    {
        $tag = $href !== '' ? 'a' : 'div';
        return '<' . $tag . ' class="mx-row"' . ($href !== '' ? ' href="' . h($href) . '"' : '') . ($search !== null ? ' data-v2-item="' . h($search) . '"' : '') . '><span class="mx-li"><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><span class="mx-rm"><b' . ($mono ? ' class="mono"' : '') . '>' . h($title) . '</b>'
            . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span>' . ($pill ? '<span class="mx-rr"><span class="sl-pill ' . h($pill[1]) . '">' . h($pill[0]) . '</span></span>' : ($href !== '' ? '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>' : '')) . '</' . $tag . '>';
    }

    /** Tiles that open pages: [[href, icon, label]]. */
    function sl_lTiles(array $tiles): string
    {
        if (!$tiles) return '';
        $o = sl_gSec('Go to') . '<section class="mx-act c4">';
        foreach ($tiles as [$href, $icon, $label]) $o .= '<a href="' . h($href) . '"><span><i class="ic i-' . h($icon) . '" aria-hidden="true"></i></span><small>' . h($label) . '</small></a>';
        return $o . '</section>';
    }

    /** Meters: [[label, share 0-100, text]]. */
    function sl_lMeters(array $rows): string
    {
        $o = '<section class="mx-card mx-mts">';
        foreach ($rows as [$l, $w, $t]) $o .= '<div class="mx-mt"><div><span>' . h($l) . '</span><b>' . h($t) . '</b></div><span class="mx-trk"><i style="width:' . max(0, min(100, round((float) $w, 1))) . '%"></i></span></div>';
        return $o . '</section>';
    }

    /**
     * Line chart (.v2-ch): $a the main line, $b the dashed one ([] = none), $x labels under it, $slots points across
     * the full width (a period that is not over yet ends earlier).
     */
    function sl_lChart(string $title, string $sub, array $a, array $b, array $x, string $la, string $lb = '', int $slots = 0): string
    {
        $n = max(2, $slots, count($a), count($b));
        $max = max(1, max($a ?: [0]), max($b ?: [0]));
        $pt = function (array $v) use ($n, $max) {
            $o = [];
            foreach (array_values($v) as $i => $y) $o[] = [round(6 + 318 * $i / ($n - 1), 1), round(106 - 87.5 * $y / $max, 1)];
            return $o;
        };
        $path = fn(array $p) => 'M' . implode(' L', array_map(fn($q) => $q[0] . ' ' . $q[1], $p));
        $pa = $pt($a); $pb = $pt($b);
        $end = $pa ? $pa[count($pa) - 1] : null;
        $o = '<section class="mx-card v2-ch"><div class="v2-chh"><b>' . h($title) . '</b><small>' . h($sub) . '</small></div><svg class="v2-line" viewBox="0 0 330 116" preserveAspectRatio="none" role="img" aria-label="' . h($title . '. ' . $sub . '. Highest ' . sl_num($max)) . '">';
        foreach ([20, 60, 106] as $g) $o .= '<line class="g" x1="0" x2="330" y1="' . $g . '" y2="' . $g . '"></line>';
        if (count($pa) > 1) $o .= '<path class="a" d="' . $path($pa) . ' L' . $end[0] . ' 106 L6 106 Z"></path>';
        if (count($pb) > 1) $o .= '<path class="l2" d="' . $path($pb) . '"></path>';
        if (count($pa) > 1) $o .= '<path class="l" d="' . $path($pa) . '"></path>';
        if ($end) $o .= '<circle class="p" cx="' . $end[0] . '" cy="' . $end[1] . '" r="5"></circle>';
        $o .= '</svg><div class="v2-xl">' . implode('', array_map(fn($t) => '<span>' . h($t) . '</span>', $x)) . '</div><div class="v2-lg"><span><i></i>' . h($la) . '</span>' . ($lb !== '' ? '<span><i class="b"></i>' . h($lb) . '</span>' : '') . '</div></section>';
        return $o;
    }

    /** Tabs that are links: [[label, href, on]]. */
    function sl_lSeg(string $label, array $tabs): string
    {
        $o = '<nav class="mx-seg" aria-label="' . h($label) . '">';
        foreach ($tabs as [$t, $href, $on]) $o .= '<a href="' . h($href) . '"' . ($on ? ' class="on" aria-current="page"' : '') . '>' . h($t) . '</a>';
        return $o . '</nav>';
    }

    /** Text of a log line for the screen: no tags, and no amounts while Finance is off. */
    function sl_lText($t): string
    {
        $t = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $t)));
        $t = preg_replace(['/\bUser #(\d+)\b/', '/\s*·\s*\S+\.php\b/u', '/\s*→\s*/u', '/\s*\(ok\)$/', '/[\s·]+$/u'], ['Account $1', '', ': ', '', ''], $t);
        $t = (string) preg_replace('/(?<=\d )kg\b/', (string) ($GLOBALS['core']->weight_p ?? 'lb'), $t); // the log writes the site's weight with a fixed unit
        return cdp_financeEnabled() ? $t : (string) preg_replace('/(?:[$€£₵]|GH₵|GHS|USD)\s?[\d.,]*\d/u', 'an amount', (string) preg_replace('/\btotal [\d.,]*\d/u', 'total hidden', $t));
    }

    /** Events of helpers/forensics.php as a timeline. $max newest are shown; under a heading per day. $links: titles open the record's trace. */
    function sl_lEvents(array $ev, int $max = 60, bool $links = false): string
    {
        if (!cdp_financeEnabled()) $ev = array_values(array_filter($ev, fn($e) => $e['src'] !== 'payment'));
        usort($ev, fn($a, $b) => strcmp((string) $b['ts'], (string) $a['ts']));
        // The same thing done again by the same person right after is one line with a count
        $all = count($ev); $one = [];
        foreach ($ev as $e) {
            $p = count($one) - 1;
            if ($p >= 0 && $one[$p]['title'] === $e['title'] && ($one[$p]['who'] ?? '') === ($e['who'] ?? '') && substr((string) $one[$p]['ts'], 0, 10) === substr((string) $e['ts'], 0, 10) && empty($e['extra']['changes'])) { $one[$p]['x'] = ($one[$p]['x'] ?? 1) + 1; $one[$p]['first'] = $e['ts']; continue; }
            $one[] = $e;
        }
        $ev = $one;
        $o = ''; $day = null;
        foreach (array_slice($ev, 0, $max) as $e) {
            $d = substr((string) $e['ts'], 0, 10);
            if ($d !== $day) { $o .= ($day !== null ? '</ol>' : '') . '<h3 class="lx-day">' . h($d === date('Y-m-d') ? 'Today' : sl_date($d, 'D j M Y')) . '</h3><ol class="mx-tl">'; $day = $d; }
            $detail = preg_match('/^Page \S+\.php$/', (string) ($e['detail'] ?? '')) ? '' : sl_lText($e['detail'] ?? '');
            $line = array_filter([(isset($e['x']) ? sl_date($e['first'], 'H:i') . ' to ' : '') . sl_date($e['ts'], 'H:i'), isset($e['x']) ? $e['x'] . ' times' : '', sl_lText($e['who'] ?? ''), $detail], fn($x) => $x !== '');
            foreach ((array) ($e['extra']['changes'] ?? []) as $c) if (is_array($c)) { $c = array_values($c); $line[] = sl_lText(($c[0] ?? '') . ': ' . ($c[1] ?? '') . ' to ' . ($c[2] ?? '')); }
            $t = h(mb_strtoupper(mb_substr($x = sl_lText($e['title'] ?? 'Event'), 0, 1)) . mb_substr($x, 1));
            if ($links && !empty($e['rec']['id'])) $t = '<a class="lx-a" href="' . h(fx_traceHref((string) $e['rec']['t'], (int) $e['rec']['id'])) . '">' . $t . '</a>';
            $cls = ['bad' => 'bad', 'warn' => 'warn'][$e['tone'] ?? ''] ?? 'done';
            $o .= '<li class="' . $cls . '"><span class="mx-td"><i class="ic ic-sm ' . h($e['icon'] ?? 'i-clock') . '" aria-hidden="true"></i></span><div><b>' . $t . '</b><small>' . h(mb_strimwidth(implode(' · ', $line), 0, 320, '…')) . '</small></div></li>';
        }
        if ($o === '') return '<section class="mx-card">' . sl_mxEmpty('clock', 'No events', 'Nothing was recorded here.') . '</section>';
        return '<section class="mx-card">' . $o . '</ol></section>' . (count($ev) > $max ? '<p class="mx-note">Only the newest are shown, of ' . sl_num($all) . ' events.</p>' : '');
    }

    /** Search box that opens a page: GET form. */
    function sl_lSearch(string $action, string $label, string $q, array $hidden = [], string $name = 'q'): string
    {
        $o = '<form class="mx-srch" action="' . h($action) . '" method="get" role="search">';
        foreach ($hidden as $k => $v) $o .= '<input type="hidden" name="' . h($k) . '" value="' . h($v) . '">';
        return $o . '<label><i class="ic i-search" aria-hidden="true"></i><input type="search" name="' . h($name) . '" value="' . h($q) . '" aria-label="' . h($label) . '" placeholder="' . h($label) . '" autocomplete="off" enterkeyhint="search"></label></form>';
    }

    /** Button that asks for the written summary of one scope, and the place it is written to. */
    function sl_lAi(string $title, string $text, array $params): string
    {
        return '<section class="mx-card v2-next"><div class="v2-nh"><span class="mx-li"><i class="ic i-ai" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($title) . '</b><small>' . h($text) . '</small></span></div>'
            . '<div class="lx-ans" id="lx-ai" aria-live="polite" hidden></div><button type="button" class="mx-btn sec" data-lx-ai="' . h(json_encode($params)) . '">Write the summary</button></section>';
    }

    /** One traced record: verdict, events, facts and export. $d: rec, events, find, clock, aliases (as forensics.php?tab=trace gives them). */
    function sl_lTrace(array $d, bool $ai): string
    {
        $r = $d['rec']; $ev = $d['events'];
        $bad = array_values(array_filter($d['find'], fn($f) => $f['sev'] === 'bad'));
        $warn = array_values(array_filter($d['find'], fn($f) => $f['sev'] === 'warn'));
        $lead = $bad[0]['text'] ?? $warn[0]['text'] ?? '';
        $n = count($d['find']);
        $o = '<div class="mx-ban ' . ($bad ? 'bad' : ($warn ? 'warn' : 'ok')) . '"><i class="ic ic-sm i-' . ($lead !== '' ? 'alert' : 'check') . '" aria-hidden="true"></i><span>' . h($lead !== '' ? sl_lText($lead) . ($n === 1 ? ' Everything else adds up.' : '') : 'Everything adds up. No missing step was found.') . '</span></div>';
        $rest = array_filter($d['find'], fn($f) => $f['text'] !== $lead);
        if ($rest) $o .= '<section class="mx-card mx-list">' . implode('', array_map(fn($f) => sl_lRow('alert', sl_lText($f['text']), '', '', [['bad' => 'Serious', 'warn' => 'Check'][$f['sev']] ?? 'Note', ['bad' => 'overdue', 'warn' => 'onway'][$f['sev']] ?? 'plain']), $rest)) . '</section>';
        if ($ai) $o .= sl_lAi('Mr. GEE’s summary', 'What happened to this parcel, in plain words.', ['scope' => 'record', 't' => $r['t'], 'id' => (int) $r['id']]);
        $msg = array_filter($ev, fn($e) => $e['src'] === 'message');
        $msgBad = count(array_filter($msg, fn($e) => ($e['tone'] ?? '') === 'bad'));
        $o .= sl_gSec(pa_n(count($ev), 'event'), $d['clock']['age'] !== '' ? $d['clock']['age'] . ' old' : '') . sl_lEvents($ev, 80);
        $kv = sl_gKv('box', 'Type', h($r['type'])) . sl_gKv('flag', 'Status', h($r['status'] ?: 'None')) . sl_gKv('user', 'Customer', h($r['customer'] ?: 'None')) . sl_gKv('edit', 'Entered by', h(sl_lText($r['createdBy'] ?: 'Not recorded')))
            . (($r['agency'] ?? '') !== '' ? sl_gKv('warehouse', 'Branch', h($r['agency'])) : '') . (!empty($r['weight']) ? sl_gKv('box', 'Weight', h(rtrim(rtrim(sl_num($r['weight'], 2), '0'), '.') . ' ' . ($GLOBALS['core']->weight_p ?? 'lb'))) : '')
            . (($r['cons']['trk'] ?? '') !== '' ? sl_gKv('layers', 'In load', h($r['cons']['trk'])) : '') . (($r['driver'] ?? '') !== '' ? sl_gKv('truck', 'Rider', h($r['driver'])) : '');
        foreach (array_slice((array) $r['carrier'], 0, 3) as $c) if (is_scalar($c) && $c !== '') $kv .= sl_gKv('track', 'Store tracking', h($c));
        $kv .= sl_gKv('message', 'Messages sent', $msg ? h(sl_num(count($msg)) . ($msgBad ? ', ' . $msgBad . ' failed' : ', none failed')) : 'None');
        if (($d['clock']['handed'] ?? '') !== '') $kv .= sl_gKv('key', 'Handed out', h(sl_date($d['clock']['handed'], 'j M H:i')));
        foreach (array_slice($d['aliases'] ?? [], 0, 3) as $a) $kv .= sl_gKv('hash', 'Lost number', h($a['number']));
        $o .= sl_gSec('Details') . '<section class="mx-card mx-kv">' . $kv . '</section>';
        $o .= '<div class="mx-btns">' . (($r['href'] ?? '') !== '' ? '<a class="mx-btn sec" href="' . h($r['href']) . '"><i class="ic ic-sm i-box" aria-hidden="true"></i>Open the record</a>' : '')
            . ($ai && cdp_canExportData() ? '<a class="mx-btn sec" href="' . h('forensics.php?tab=trace&t=' . $r['t'] . '&id=' . (int) $r['id'] . '&export=csv') . '" download><i class="ic ic-sm i-download" aria-hidden="true"></i>Export this trace</a>' : '') . '</div>';
        return $o;
    }

    /** Records that match a search: list of traces to open. */
    function sl_lFound(array $rows, callable $href): string
    {
        $o = '<section class="mx-card mx-list">';
        foreach (array_slice($rows, 0, 40) as $r) $o .= sl_lRow(['air' => 'plane', 'pickup' => 'scooter', 'sea' => 'ship'][$r['t']] ?? 'layers', $r['trk'], implode(' · ', array_filter([$r['customer'], sl_date($r['date'], 'j M Y'), $r['status']])), $href($r), null, null, true);
        return $o . '</section>' . (count($rows) > 40 ? '<p class="mx-note">The first 40 of ' . sl_num(count($rows)) . '. Add more of the number.</p>' : '');
    }
}
