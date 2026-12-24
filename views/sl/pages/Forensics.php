<?php
/**
 * Forensics (Insights): package trace, integrity checks, days, staff, customers, event explorer and AI summaries.
 * Data: views/sl/data/forensics.php · engine: helpers/forensics.php · styles: assets/swiftlane/pages/Forensics.css
 * Behaviour: dataJs/sl/forensics.js (timeline filters, AI summaries).
 */
require_once __DIR__ . '/partials/square_bars.php';
if (!isset($d)) { $d = []; }
$S = $d['sources'];
$tab = $d['tab'];

if (!function_exists('fxv_ev')) {
    /** One event as a timeline row. */
    function fxv_ev(array $e, array $S, bool $showRef = true): string
    {
        $src = $S[$e['src']] ?? ['label' => $e['src'], 'icon' => 'i-activity'];
        $o = '<li class="fx-ev ' . h($e['tone']) . '" data-src="' . h($e['src']) . '" data-tone="' . h($e['tone']) . '">';
        $o .= '<span class="fx-ic ' . h($e['tone']) . '" title="' . h($src['label']) . '"><i class="ic ic-sm ' . h($e['icon']) . '" aria-hidden="true"></i></span>';
        $o .= '<div class="fx-body"><div class="fx-top"><time class="mono">' . h(substr($e['ts'], 11, 8) ?: $e['ts']) . '</time>';
        $o .= '<b class="fx-t">' . h($e['title']) . '</b>';
        $o .= '<span class="fx-src"><i class="ic ic-sm ' . h($src['icon']) . '" aria-hidden="true"></i>' . h($src['label']) . '</span>';
        $ai = ['scope' => 'row', 'label' => 'event in the ' . $src['label'], 'uid' => (int) $e['uid'], 'row' => json_encode(['at' => $e['ts'], 'what' => $e['title'], 'detail' => $e['detail'], 'who' => $e['who'], 'ip' => $e['ip'], 'ref' => $e['ref']], JSON_UNESCAPED_UNICODE)];
        if (!empty($e['rec']['t']) && !empty($e['rec']['id'])) $ai += ['t' => $e['rec']['t'], 'id' => (int) $e['rec']['id']];
        $o .= fxv_aiBtn($ai, $e['title'], '', 'Explain this event: why did it happen, what came before and after, and is anything wrong with it?', 'icon') . '</div>';
        $meta = [];
        if ($e['who'] !== '') {
            $meta[] = $e['uid'] > 0 && fx_isStaff($e['uid'])
                ? '<a href="' . h(sl_url(['tab' => 'staff', 'uid' => $e['uid'], 't' => null, 'id' => null, 'q' => null], 'forensics.php')) . '"><i class="ic ic-sm i-user" aria-hidden="true"></i>' . h($e['who']) . '</a>'
                : '<span><i class="ic ic-sm i-user" aria-hidden="true"></i>' . h($e['who']) . '</span>';
        }
        if ($e['ip'] !== '') $meta[] = '<span class="mono">' . h($e['ip']) . '</span>';
        if ($showRef && $e['ref'] !== '') {
            $meta[] = !empty($e['rec']['t']) && !empty($e['rec']['id'])
                ? '<a class="fx-ref mono" href="' . h(fx_traceHref($e['rec']['t'], (int) $e['rec']['id'])) . '">' . h($e['ref']) . '</a>'
                : '<span class="fx-ref mono">' . h($e['ref']) . '</span>';
        }
        if ($e['detail'] !== '') $o .= '<div class="fx-d">' . h($e['detail']) . '</div>';
        if ($meta) $o .= '<div class="fx-m">' . implode('', $meta) . '</div>';
        $ch = $e['extra']['changes'] ?? [];
        $more = '';
        if ($ch) {
            $more .= '<table class="fx-diff"><thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead><tbody>';
            foreach ($ch as [$f, $a, $b]) $more .= '<tr><td>' . h($f) . '</td><td class="was">' . h($a) . '</td><td class="now">' . h($b) . '</td></tr>';
            $more .= '</tbody></table>';
        }
        if (!empty($e['extra']['agent'])) $more .= '<div class="mut sm">Device: ' . h($e['extra']['agent']) . '</div>';
        if (!empty($e['extra']['to'])) $more .= '<div class="mut sm">Sent to ' . h($e['extra']['to']) . (!empty($e['extra']['source']) ? ' · ' . h($e['extra']['source']) : '') . '</div>';
        if (!empty($e['extra']['url'])) $more .= '<div class="sm"><a href="' . h($e['extra']['url']) . '" target="_blank" rel="noopener">Open file</a></div>';
        if ($more !== '') $o .= '<details class="fx-more"><summary>' . ($ch ? count($ch) . ' field' . (count($ch) === 1 ? '' : 's') . ' changed' : 'Details') . '</summary>' . $more . '</details>';
        return $o . '</div></li>';
    }

    /** Events grouped by day (newest or oldest first, as given). */
    function fxv_timeline(array $ev, array $S, bool $showRef = true, int $max = 600): string
    {
        if (!$ev) return '<div class="sl-empty"><span class="sl-tile"><i class="ic i-clock" aria-hidden="true"></i></span>Nothing recorded.</div>';
        $o = '';
        $cur = '';
        $n = 0;
        foreach ($ev as $e) {
            if (++$n > $max) {
                $o .= '</ol><p class="mut sm">' . (count($ev) - $max) . ' more events not shown: narrow the dates or use the event explorer.</p>';
                return '<div class="fx-tl">' . $o . '</div>';
            }
            $day = substr($e['ts'], 0, 10);
            if ($day !== $cur) {
                if ($cur !== '') $o .= '</ol>';
                $o .= '<div class="fx-day"><span>' . h(date('l j F Y', strtotime($day) ?: time())) . '</span></div><ol class="fx-list">';
                $cur = $day;
            }
            $o .= fxv_ev($e, $S, $showRef);
        }
        return '<div class="fx-tl">' . $o . '</ol></div>';
    }

    function fxv_chips(array $count, array $S): string
    {
        $o = '<div class="fx-chips" role="group" aria-label="Show sources"><button type="button" class="fx-chip on" data-src="*">All <b>' . array_sum($count) . '</b></button>';
        foreach ($count as $k => $n) {
            $s = $S[$k] ?? ['label' => $k, 'icon' => 'i-activity'];
            $o .= '<button type="button" class="fx-chip" data-src="' . h($k) . '"><i class="ic ic-sm ' . h($s['icon']) . '" aria-hidden="true"></i>' . h($s['label']) . ' <b>' . (int) $n . '</b></button>';
        }
        return $o . '<button type="button" class="fx-chip warn" data-tone="flag"><i class="ic ic-sm i-alert" aria-hidden="true"></i>Only warnings</button></div>';
    }

    function fxv_bars(array $bars, string $label): string
    {
        if (count($bars) <= 31) return '<div class="pc">' . sl_phoneSquareTable(['x' => array_map(fn($b) => count($bars) > 13 ? (string) (int) substr((string) $b['d'], -2) : (string) $b['lab'], $bars), 'xl' => array_column($bars, 'lab'), 'series' => [[$label, 2, array_column($bars, 'n')]], 'title' => $label, 'last' => true, 'nc' => true, 'href' => array_map(fn($b) => sl_url(['tab' => 'days', 'day' => $b['d']], 'forensics.php'), $bars)]) . '</div>';
        $o = '<div class="fx-bars" role="img" aria-label="' . h($label) . '">';
        foreach ($bars as $b) {
            $o .= '<a class="fx-b' . ($b['we'] ? ' we' : '') . '" href="' . h(sl_url(['tab' => 'days', 'day' => $b['d']], 'forensics.php')) . '" title="' . h($b['lab'] . ': ' . $b['n']) . '"><b>' . ($b['n'] ?: '') . '</b><i style="height:' . max(2, $b['h']) . '%"></i><small>' . h($b['lab']) . '</small></a>';
        }
        return $o . '</div>';
    }

    function fxv_heat(array $heat): string
    {
        $max = 1;
        foreach ($heat as $row) $max = max($max, max($row ?: [0]));
        $o = '<div class="fx-heat" role="img" aria-label="Activity by weekday and hour"><span></span>';
        for ($hr = 0; $hr < 24; $hr++) $o .= '<small>' . ($hr % 3 === 0 ? sprintf('%02d', $hr) : '') . '</small>';
        foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $w => $wl) {
            $o .= '<small>' . $wl . '</small>';
            for ($hr = 0; $hr < 24; $hr++) {
                $n = (int) ($heat[$w][$hr] ?? 0);
                $lvl = $n ? min(4, 1 + (int) floor($n / $max * 4)) : 0;
                $o .= '<i class="l' . $lvl . ($hr < 6 || $hr >= 22 ? ' night' : '') . '" title="' . $wl . ' ' . sprintf('%02d:00', $hr) . ': ' . $n . '"></i>';
            }
        }
        return $o . '</div>';
    }

    function fxv_hours(array $hours): string
    {
        $max = max(1, max($hours ?: [0]));
        $o = '<div class="fx-hours" role="img" aria-label="Events by hour">';
        foreach ($hours as $hr => $n) {
            $o .= '<span title="' . sprintf('%02d:00', $hr) . ': ' . (int) $n . '"><i class="' . ($hr < 6 || $hr >= 22 ? 'night' : '') . '" style="height:' . max(2, (int) round($n / $max * 100)) . '%"></i><small>' . ($hr % 2 === 0 ? sprintf('%02d', $hr) : '') . '</small></span>';
        }
        return $o . '</div>';
    }

    function fxv_mix(array $mix, array $S): string
    {
        $tot = max(1, array_sum($mix));
        $o = '<div class="col g6">';
        foreach ($mix as $k => $n) {
            $s = $S[$k] ?? ['label' => $k, 'icon' => 'i-activity'];
            $o .= '<div class="fx-mix"><span><i class="ic ic-sm ' . h($s['icon']) . '" aria-hidden="true"></i>' . h($s['label']) . '</span><i><b style="width:' . round($n / $tot * 100, 1) . '%"></b></i><span class="mono">' . sl_num($n) . '</span></div>';
        }
        return $o . ($mix ? '' : '<div class="mut sm">No events.</div>') . '</div>';
    }

    /** A finding table. */
    function fxv_finding(string $k, array $f, bool $open, string $from, string $to): string
    {
        $n = count($f['rows']);
        $o = '<details class="fx-find ' . h($f['sev']) . '" id="f-' . h($k) . '"' . ($open || ($n && $f['sev'] === 'bad') ? ' open' : '') . '>';
        $o .= '<summary><span class="fx-sev ' . h($f['sev']) . '">' . ['bad' => 'Serious', 'warn' => 'Check', 'info' => 'Note'][$f['sev']] . '</span><b>' . h($f['title']) . '</b><span class="fx-n ' . ($n ? h($f['sev']) : 'zero') . '">' . sl_num($n) . '</span>'
            . ($n ? fxv_aiBtn(['scope' => 'finding', 'key' => $k, 'from' => $from, 'to' => $to], 'Investigate: ' . $f['title'], 'Investigate', 'Investigate ' . ($n === 1 ? 'this case' : 'these ' . $n . ' cases') . '. Which ones look like mistakes, which like a system fault, and which could be misconduct? Who should I talk to first?', 'fx-aib-sum') : '')
            . '</summary>';
        $o .= '<p class="mut sm">' . h($f['why']) . '</p>';
        if (!$n) return $o . '<p class="sm fx-clean"><i class="ic ic-sm i-check" aria-hidden="true"></i>Nothing found in this period.</p></details>';
        $o .= '<div class="sl-tw"><table class="sl-table fx-ft"><thead><tr><th class="fx-aicell"><span class="sr-only">Mr. GEE</span></th>';
        foreach ($f['cols'] as $label) $o .= '<th>' . h($label) . '</th>';
        $o .= '</tr></thead><tbody>';
        $link = $f['link'] ?? null;
        foreach (array_slice($f['rows'], 0, 400) as $row) {
            $cells = '';
            foreach ($f['cols'] as $c => $label) {
                $v = (string) ($row[$c] ?? '');
                if ($link && $c === $link[0] && $v !== '' && !empty($row[$link[2]])) {
                    $cells .= '<td><a class="mono" href="' . h(fx_traceHref((string) $row[$link[1]], (int) $row[$link[2]])) . '">' . h($v) . '</a></td>';
                } else {
                    $cells .= '<td' . (preg_match('/^\d{4}-\d\d-\d\d/', $v) || preg_match('/^[A-Z]{2,5}\d{3,}$/', $v) ? ' class="mono"' : '') . '>' . h($v) . '</td>';
                }
            }
            $ai = ['scope' => 'row', 'label' => $f['title'], 'from' => $from, 'to' => $to, 'row' => json_encode(array_intersect_key($row, $f['cols'] + ['t' => 1, 'id' => 1]), JSON_UNESCAPED_UNICODE)];
            if ($link && !empty($row[$link[2]])) $ai += ['t' => (string) $row[$link[1]], 'id' => (int) $row[$link[2]]];
            $first = (string) (reset($row) ?: '');
            $o .= '<tr><td class="fx-aicell">' . fxv_aiBtn($ai, $f['title'] . ($first !== '' ? ': ' . $first : ''), '', 'Investigate this case: what happened, who did it, and is it a mistake, a system fault or possible misconduct?', 'icon') . '</td>' . $cells . '</tr>';
        }
        $o .= '</tbody></table></div>';
        if ($n > 400) $o .= '<p class="mut sm">First 400 of ' . sl_num($n) . ' shown. Export for all of them.</p>';
        return $o . '</details>';
    }

    /**
     * A button that opens the AI investigation panel. $params go to forensics.php?ai=1; $q is the first question
     * (empty = a summary). $kind: '' (text button), 'icon' (small round button), or extra classes.
     */
    function fxv_aiBtn(array $params, string $title, string $label = 'Ask Mr. GEE', string $q = '', string $kind = ''): string
    {
        $icon = $kind === 'icon';
        return '<button type="button" class="fx-aib' . ($icon ? ' icon' : '') . ($kind !== '' && !$icon ? ' ' . h($kind) : '') . '" data-fx-ai="' . h(json_encode($params, JSON_UNESCAPED_UNICODE)) . '"'
            . ' data-title="' . h($title) . '" data-q="' . h($q) . '"' . ($icon ? ' aria-label="' . h('Ask Mr. GEE: ' . $title) . '" title="Ask Mr. GEE"' : '') . '>'
            . '<i class="ic ic-sm i-ai" aria-hidden="true"></i>' . ($icon ? '' : h($label)) . '</button>';
    }

    /** A card-width launcher: main button, a question box, and quick prompts. */
    function fxv_ai(string $scope, array $params, string $label = 'Summarise with Mr. GEE', string $title = '', array $prompts = []): string
    {
        $p = $params + ['scope' => $scope];
        $title = $title !== '' ? $title : $label;
        $o = '<div class="fx-ai" data-fx-ai="' . h(json_encode($p, JSON_UNESCAPED_UNICODE)) . '" data-title="' . h($title) . '">'
            . '<span class="fx-ai-badge"><i class="ic i-ai" aria-hidden="true"></i></span>'
            . '<div class="fx-ai-main"><form class="fx-ai-ask"><input class="sl-in fx-ai-q" type="text" maxlength="600" placeholder="Ask Mr. GEE to look into anything here…" aria-label="Question for Mr. GEE">'
            . '<button type="submit" class="sl-btn fx-ai-go"><i class="ic ic-sm i-ai" aria-hidden="true"></i>' . h($label) . '</button></form>';
        if ($prompts) {
            $o .= '<div class="fx-ai-prompts">';
            foreach ($prompts as $pq) $o .= '<button type="button" class="fx-prompt" data-q="' . h($pq) . '">' . h($pq) . '</button>';
            $o .= '</div>';
        }
        return $o . '</div></div>';
    }
}
?>
<div class="row g8 mut sm"><a href="<?= h(sl_route('Reports')) ?>">Insights</a><i class="ic ic-sm i-right" aria-hidden="true"></i><span style="color:var(--ink)">Forensics</span></div>
<div class="sl-head fx-head">
  <div><h1 class="sl-title row g8"><i class="ic i-shield" aria-hidden="true"></i>Forensics</h1><p class="sl-lede">Every action on every package, person and screen, pulled from <?= count(array_filter($S, fn($s) => $s['ready'])) ?> logs and tables into one timeline. Read-only.</p></div>
  <form method="get" class="fx-range" action="forensics.php">
    <input type="hidden" name="tab" value="<?= h($tab) ?>">
    <?php foreach (['uid', 'cid', 't', 'id', 'q'] as $keep): if (isset($_GET[$keep]) && $_GET[$keep] !== ''): ?><input type="hidden" name="<?= $keep ?>" value="<?= h((string) $_GET[$keep]) ?>"><?php endif; endforeach; ?>
    <label class="sr-only" for="fx-from">From</label><input id="fx-from" class="sl-in mono" type="date" name="from" value="<?= h($d['from']) ?>" max="<?= date('Y-m-d') ?>">
    <span class="mut">to</span>
    <label class="sr-only" for="fx-to">To</label><input id="fx-to" class="sl-in mono" type="date" name="to" value="<?= h($d['to']) ?>" max="<?= date('Y-m-d') ?>">
    <button class="sl-btn ghost" type="submit"><i class="ic ic-sm i-refresh" aria-hidden="true"></i>Apply</button>
    <span class="fx-sep" aria-hidden="true"></span>
    <select class="sl-sel native fx-preset" aria-label="Quick range"><option value="">Quick range…</option><?php foreach ($d['presets'] as $pl => [$pf, $pt]): ?><option value="<?= h($pf . '|' . $pt) ?>" <?= $pf === $d['from'] && $pt === $d['to'] ? 'selected' : '' ?>><?= h($pl) ?></option><?php endforeach; ?></select>
    <?php if ($d['canExport'] && $tab !== 'ask'): ?><span class="fx-sep" aria-hidden="true"></span><a class="sl-btn ghost" href="<?= h(sl_url(['export' => 'csv'])) ?>"><i class="ic ic-sm i-download" aria-hidden="true"></i>Export</a><?php endif; ?>
    <button type="button" class="sl-btn fx-aib-top" data-fx-ai="<?= h(json_encode(['scope' => 'period', 'from' => $d['from'], 'to' => $d['to']])) ?>" data-title="<?= h('Investigation: ' . $d['from'] . ' to ' . $d['to']) ?>" data-q=""><i class="ic ic-sm i-ai" aria-hidden="true"></i>Ask Mr. GEE</button>
  </form>
</div>
<?php $fxTabInfo = ['overview' => ['Score, trends, alerts', 'c1'], 'trace' => ['One package, every step', 'c2'], 'integrity' => ['Problems found', 'c3'], 'days' => ['Day by day', 'c4'],
    'staff' => ['Who did what', 'c5'], 'customers' => ['One customer, all parcels', 'c6'], 'explorer' => ['Filter every event', 'c7'], 'ask' => ['Free questions', 'c8']]; ?>
<nav class="fx-tabs" aria-label="Forensics sections"><?php foreach ($d['tabs'] as $k => [$lab, $ic]): if ($k === 'ask') [$lab, $ic] = ['Ask Mr. GEE', 'i-ai']; $ti = $fxTabInfo[$k] ?? ['', 'c1']; ?><a class="fx-tab <?= h($ti[1]) ?> <?= $k === $tab ? 'on' : '' ?>" id="fx-tab-<?= h($k) ?>" href="<?= h('forensics.php?' . http_build_query(['tab' => $k, 'from' => $d['from'], 'to' => $d['to']])) ?>" <?= $k === $tab ? 'aria-current="page"' : '' ?>><span class="fx-tab-ic"><i class="ic ic-sm <?= h($ic) ?>" aria-hidden="true"></i></span><span class="fx-tab-tx"><b><?= h($lab) ?></b><small><?= h($ti[0]) ?></small></span></a><?php endforeach; ?></nav>
<p class="mut sm fx-period"><i class="ic ic-sm i-calendar" aria-hidden="true"></i><?= h(date('D j M Y', strtotime($d['from']))) ?> to <?= h(date('D j M Y', strtotime($d['to']))) ?> · <?= (int) $d['days'] ?> day<?= $d['days'] === 1 ? '' : 's' ?></p>

<?php /* ================================================================ OVERVIEW */ if ($tab === 'overview'): ?>
<div class="fx-kpis">
  <a class="fx-health <?= $d['health'] >= 80 ? 'ok' : ($d['health'] >= 50 ? 'warn' : 'bad') ?>" href="<?= h(sl_url(['tab' => 'integrity'])) ?>">
    <?php $C = 2 * M_PI * 30; ?><svg viewBox="0 0 72 72" role="img" aria-label="Integrity score <?= (int) $d['health'] ?> out of 100"><circle cx="36" cy="36" r="30"/><circle class="v" cx="36" cy="36" r="30" stroke-dasharray="<?= round($C, 1) ?>" stroke-dashoffset="<?= round($C * (1 - $d['health'] / 100), 1) ?>"/><text x="36" y="41" text-anchor="middle"><?= (int) $d['health'] ?></text></svg>
    <div><small>Integrity score</small><b><?= (int) $d['sev']['bad'] ?> serious · <?= (int) $d['sev']['warn'] ?> to check</b><em><?= (int) $d['sev']['info'] ?> notes · open the checks</em></div>
  </a>
  <?php foreach ($d['kpis'] as [$lab, $n, $ic, $sub, $tone]): ?><div class="fx-kpi <?= h($tone) ?>"><span class="fx-ic"><i class="ic ic-sm <?= h($ic) ?>" aria-hidden="true"></i></span><div><small><?= h($lab) ?></small><b><?= sl_num($n) ?></b><em><?= h($sub) ?></em></div></div><?php endforeach; ?>
</div>
<section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">Mr. GEE briefing</h2><div class="mut sm">A written account of the period: what happened, red flags with evidence, what to check next</div></div></div><?= fxv_ai('period', ['from' => $d['from'], 'to' => $d['to']], 'Brief me', 'Mr. GEE briefing: ' . $d['from'] . ' to ' . $d['to'], ['What is the most serious problem this period?', 'Which staff member needs a closer look, and why?', 'Which packages could be lost or mislabelled?']) ?></section>
<div class="fx-grid2">
  <section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">Events per day</h2><div class="mut sm"><?= sl_num($d['total']) ?> events · click a day to open it</div></div></div><?= fxv_bars($d['bars'], 'Events per day') ?></section>
  <section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">When work happens</h2><div class="mut sm">Weekday by hour · night hours are outlined</div></div></div><?= fxv_heat($d['heat']) ?></section>
</div>
<div class="fx-grid3">
  <section class="sl-card col g10"><h2 class="sl-ct">Integrity checks</h2>
    <div class="col g4"><?php foreach ($d['findings'] as $f): ?><div class="fx-flrow"><a class="fx-fl" href="<?= h(sl_url(['tab' => 'integrity', 'f' => $f['key']]) . '#f-' . $f['key']) ?>"><span class="fx-sev <?= h($f['sev']) ?>"></span><span class="grow"><?= h($f['title']) ?></span><b class="fx-n <?= $f['n'] ? h($f['sev']) : 'zero' ?>"><?= sl_num($f['n']) ?></b></a><?= $f['n'] ? fxv_aiBtn(['scope' => 'finding', 'key' => $f['key'], 'from' => $d['from'], 'to' => $d['to']], 'Investigate: ' . $f['title'], '', 'Investigate these cases. Which look like mistakes, which like a system fault, and which could be misconduct?', 'icon') : '<span class="fx-aib-gap"></span>' ?></div><?php endforeach; ?></div></section>
  <section class="sl-card col g10"><h2 class="sl-ct">Where the events come from</h2><?= fxv_mix($d['srcMix'], $S) ?></section>
  <section class="sl-card col g10"><h2 class="sl-ct">Most active staff</h2>
    <div class="col g4"><?php foreach ($d['staff'] as $p): ?><a class="fx-person" href="<?= h(sl_url(['tab' => 'staff', 'uid' => $p['uid']])) ?>"><span class="sl-av sm"><?= h(sl_initials($p['name'])) ?></span><span class="grow"><b class="fw5"><?= h($p['name']) ?></b><small class="mut"><?= (int) $p['create'] ?> created · <?= (int) $p['update'] ?> edits · <?= (int) $p['delete'] ?> deletes<?= $p['late'] ? ' · <span class="warn-t">' . (int) $p['late'] . ' at night</span>' : '' ?></small></span><span class="mono"><?= sl_num($p['n']) ?></span></a><?php endforeach; ?><?php if (!$d['staff']): ?><div class="mut sm">No staff activity.</div><?php endif; ?></div></section>
</div>
<div class="fx-grid2">
  <section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">Alerts</h2><div class="mut sm">Newest warnings and failures in the period</div></div><a class="sl-btn ghost sm" href="<?= h(sl_url(['tab' => 'explorer', 'tone' => 'bad'])) ?>">All</a></div><?= fxv_timeline($d['alerts'], $S) ?></section>
  <section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">Latest activity</h2><div class="mut sm">Across every source</div></div><a class="sl-btn ghost sm" href="<?= h(sl_url(['tab' => 'explorer'])) ?>">Explorer</a></div><?= fxv_timeline($d['recent'], $S) ?></section>
</div>

<?php /* ================================================================ TRACE */ elseif ($tab === 'trace'): ?>
<form method="get" action="forensics.php" class="sl-card fx-search">
  <input type="hidden" name="tab" value="trace"><input type="hidden" name="from" value="<?= h($d['from']) ?>"><input type="hidden" name="to" value="<?= h($d['to']) ?>">
  <i class="ic i-search" aria-hidden="true"></i>
  <input class="sl-in" type="search" name="q" value="<?= h($d['q']) ?>" placeholder="Package number (e.g. SAS079872), carrier tracking, AWB, locker, customer name or phone" aria-label="Find a package" autofocus>
  <button class="sl-btn" type="submit">Trace</button>
</form>
<?php if ($d['ghosts']): ?><div class="fx-alert bad"><i class="ic i-alert" aria-hidden="true"></i><div><b>This number was handed out but no record was ever saved under it.</b><?php foreach ($d['ghosts'] as $g): ?><div class="sm">Reserved <?= h($g['at']) ?> (<?= h(str_replace('_', ' ', $g['scope'])) ?> <?= h($g['value']) ?>). The parcel was most likely saved under a different number a few minutes later: open <a href="<?= h(sl_url(['tab' => 'integrity', 'f' => 'ghost', 'from' => substr($g['at'], 0, 10), 'to' => substr($g['at'], 0, 10)]) . '#f-ghost') ?>">Numbers handed out but never saved</a> for that day to see the probable match.</div><?php endforeach; ?></div></div><?php endif; ?>
<?php if ($d['q'] !== '' && !$d['rec'] && $d['results']): ?>
<section class="sl-card col g10"><h2 class="sl-ct"><?= count($d['results']) ?> match<?= count($d['results']) === 1 ? '' : 'es' ?> for “<?= h($d['q']) ?>”</h2>
<div class="sl-tw"><table class="sl-table"><thead><tr><th>Number</th><th>Type</th><th>Saved</th><th>Customer</th><th>Status</th><th>Matched on</th></tr></thead><tbody>
<?php foreach ($d['results'] as $r): ?><tr><td><a class="mono fw5" href="<?= h(sl_url(['t' => $r['t'], 'id' => $r['id']])) ?>"><?= h($r['trk']) ?></a></td><td><span class="sl-badge <?= $r['t'] === 'sea' || $r['t'] === 'conp' ? 'sea' : 'air' ?>"><?= h(fx_types()[$r['t']]['label']) ?></span></td><td class="mono"><?= h($r['date']) ?></td><td><?= h($r['customer']) ?></td><td><?= h($r['status']) ?></td><td class="mut"><?= h($r['why']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php elseif ($d['q'] !== '' && !$d['rec'] && !$d['ghosts']): ?><div class="sl-card"><div class="sl-empty"><span class="sl-tile"><i class="ic i-search" aria-hidden="true"></i></span>Nothing matches “<?= h($d['q']) ?>”: no record, carrier tracking, AWB or customer, and the number registry never issued it.</div></div><?php endif; ?>
<?php if (!$d['rec'] && $d['q'] === ''): ?><div class="sl-card"><div class="sl-empty"><span class="sl-tile"><i class="ic i-route" aria-hidden="true"></i></span>Type a number above to see the full life of a package: when its number was reserved, who saved it, every status, edit, print, message, code, payment and hand-out, in order.</div></div><?php endif; ?>

<?php if ($r = $d['rec']): $c = $d['clock']; ?>
<section class="sl-card fx-rec">
  <div class="fx-rec-h">
    <span class="fx-big <?= $r['t'] === 'sea' || $r['t'] === 'conp' ? 'sea' : 'air' ?>"><i class="ic <?= h($r['icon']) ?>" aria-hidden="true"></i></span>
    <div class="grow"><div class="row g8 wrap"><h2 class="fx-trk mono"><?= h($r['trk']) ?></h2><span class="sl-badge <?= h(fx_statusTone($r['status']) === 'bad' ? 'bad' : (fx_statusTone($r['status']) === 'ok' ? 'ok' : (fx_statusTone($r['status']) === 'warn' ? 'warn' : 'air'))) ?>"><?= h($r['status']) ?></span><span class="mut"><?= h($r['type']) ?></span></div>
      <div class="mut sm">Saved <?= h($r['created']) ?> by <b class="fw5"><?= h($r['createdBy'] ?: 'unknown') ?></b><?= $r['createdByRole'] ? ' (' . h($r['createdByRole']) . ')' : '' ?> for <?php if ($r['customerId']): ?><a href="<?= h(sl_url(['tab' => 'customers', 'cid' => $r['customerId'], 't' => null, 'id' => null, 'q' => null])) ?>"><?= h($r['customer']) ?></a><?php else: ?>no customer<?php endif; ?></div></div>
    <div class="row g6 wrap"><?php if ($r['href']): ?><a class="sl-btn ghost" href="<?= h($r['href']) ?>"><i class="ic ic-sm i-eye" aria-hidden="true"></i>Open record</a><?php endif; ?><button type="button" class="sl-btn ghost" onclick="window.print()"><i class="ic ic-sm i-print" aria-hidden="true"></i>Print trace</button></div>
  </div>
  <div class="fx-clock">
    <div><small>Number reserved</small><b class="mono"><?= h($r['regAt'] ?: '-') ?></b></div>
    <div><small>Saved</small><b class="mono"><?= h($r['created']) ?></b></div>
    <div><small>Age</small><b><?= h($c['age']) ?></b></div>
    <div><small>Left the warehouse</small><b class="mono"><?= h($c['handed'] ?: 'not yet') ?></b><?php if ($c['toHand']): ?><em><?= h($c['toHand']) ?> after saving</em><?php endif; ?></div>
    <div><small>Last event</small><b><?= h($c['lastAgo']) ?> ago</b></div>
    <div><small>Events</small><b><?= sl_num($c['events']) ?></b><em><?= count($c['staff']) ?> staff</em></div>
  </div>
  <dl class="fx-facts">
    <?php foreach ([['Mode', $r['mode']], ['Office', $r['office']], ['Agency', $r['agency']], ['Weight', $r['weight'] ? sl_weight($r['weight']) : ''], ['Total', $r['total'] ? sl_num($r['total'], 2) : ''], ['Rider', $r['driver']], ['ETA', $r['eta']], ['Carrier tracking', implode(', ', $r['carrier'])], ['Received by', $r['pod']['who']], ['Proof of delivery', $r['pod']['at']]] as [$k, $v]): if ((string) $v === '') continue; ?><div><dt><?= h($k) ?></dt><dd><?= h((string) $v) ?></dd></div><?php endforeach; ?>
    <?php if ($r['cons']): ?><div><dt>Consolidation</dt><dd><a class="mono" href="<?= h(fx_traceHref($r['cons']['t'], $r['cons']['id'])) ?>"><?= h($r['cons']['trk']) ?></a> · <?= h($r['cons']['status']) ?><?= $r['cons']['awb'] ? ' · AWB ' . h($r['cons']['awb']) : '' ?></dd></div><?php endif; ?>
  </dl>
  <?php if ($r['notes'] !== ''): ?><p class="sm mut">Notes: <?= h($r['notes']) ?></p><?php endif; ?>
  <?php if ($r['members']): ?><div class="fx-members"><span class="sm fw5"><?= count($r['members']) ?> packages inside:</span><?php foreach ($r['members'] as $m): ?><a class="sl-pill mono" href="<?= h(fx_traceHref($m['t'], $m['id'])) ?>"><?= h($m['trk']) ?></a><?php endforeach; ?></div><?php endif; ?>
</section>
<?php if ($d['aliases']): ?><div class="fx-alert warn"><i class="ic i-tag" aria-hidden="true"></i><div><b>The box may carry a different number.</b> These numbers were handed out but never saved, and this record is the most likely place the parcel went:
<?php foreach ($d['aliases'] as $a): ?><div class="sm"><span class="mono fw5"><?= h($a['number']) ?></span> reserved <?= h($a['at']) ?><?= $a['by'] ? ' by ' . h($a['by']) : '' ?> · confidence <?= h($a['conf']) ?> · <?= h($a['cause']) ?></div><?php endforeach; ?></div></div><?php endif; ?>
<div class="fx-grid2 fx-trace">
  <div class="col g16" style="min-width:0">
    <section class="sl-card col g10"><h2 class="sl-ct row g6"><i class="ic ic-sm i-book" aria-hidden="true"></i>The story</h2><ul class="fx-story"><?php foreach ($d['story'] as $s): ?><li><?= h($s) ?></li><?php endforeach; ?></ul><?= fxv_ai('record', ['t' => $r['t'], 'id' => $r['id']], 'Investigate', 'Package ' . $r['trk'], ['Why can\'t staff find this package?', 'Which number could be on the box?', 'Was anything done to it that should not have been?', 'Who is responsible for each step?']) ?></section>
    <section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct row g6"><i class="ic ic-sm i-route" aria-hidden="true"></i>Timeline</h2><div class="mut sm">Oldest first · every source · open a row for the field changes</div></div></div>
      <?= fxv_chips($d['srcCount'], $S) ?>
      <?= fxv_timeline($d['events'], $S, false, 2000) ?>
    </section>
  </div>
  <aside class="col g16" style="min-width:0">
    <section class="sl-card col g8"><h2 class="sl-ct">Findings</h2>
      <?php foreach ($d['find'] as $f): ?><div class="fx-fi <?= h($f['sev']) ?>"><i class="ic ic-sm <?= $f['sev'] === 'bad' ? 'i-alert' : ($f['sev'] === 'warn' ? 'i-flag' : 'i-info') ?>" aria-hidden="true"></i><span class="grow"><?= h($f['text']) ?></span><?= fxv_aiBtn(['scope' => 'record', 't' => $r['t'], 'id' => $r['id']], 'Finding on ' . $r['trk'], '', 'Investigate this finding on ' . $r['trk'] . ': "' . $f['text'] . '". What caused it, who was involved, and what should I do?', 'icon') ?></div><?php endforeach; ?>
      <?php if (!$d['find']): ?><div class="fx-fi ok"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>No integrity problems found for this record.</span></div><?php endif; ?></section>
    <section class="sl-card col g8"><h2 class="sl-ct">People who touched it</h2>
      <?php foreach ($c['staff'] as $uid => $nm): ?><a class="fx-person" href="<?= h(sl_url(['tab' => 'staff', 'uid' => $uid, 't' => null, 'id' => null, 'q' => null])) ?>"><span class="sl-av sm"><?= h(sl_initials($nm)) ?></span><span class="grow fw5"><?= h($nm) ?></span><span class="mono sm"><?= count(array_filter($d['events'], fn($e) => $e['uid'] === $uid)) ?></span></a><?php endforeach; ?>
      <?php if (!$c['staff']): ?><div class="mut sm">No staff recorded.</div><?php endif; ?></section>
    <section class="sl-card col g8"><h2 class="sl-ct">Events by day</h2>
      <?php foreach ($d['byDay'] as $day => $list): ?><div class="fx-mix"><span class="mono"><?= h($day) ?></span><i><b style="width:<?= min(100, count($list) * 8) ?>%"></b></i><span class="mono"><?= count($list) ?></span></div><?php endforeach; ?></section>
  </aside>
</div>
<?php endif; ?>

<?php /* ================================================================ INTEGRITY */ elseif ($tab === 'integrity'): $sc = $d['score']; ?>
<div class="fx-kpis">
  <div class="fx-health <?= $sc['health'] >= 80 ? 'ok' : ($sc['health'] >= 50 ? 'warn' : 'bad') ?>"><?php $C = 2 * M_PI * 30; ?><svg viewBox="0 0 72 72" role="img" aria-label="Integrity score <?= (int) $sc['health'] ?>"><circle cx="36" cy="36" r="30"/><circle class="v" cx="36" cy="36" r="30" stroke-dasharray="<?= round($C, 1) ?>" stroke-dashoffset="<?= round($C * (1 - $sc['health'] / 100), 1) ?>"/><text x="36" y="41" text-anchor="middle"><?= (int) $sc['health'] ?></text></svg><div><small>Integrity score</small><b>out of 100</b><em>serious findings weigh most</em></div></div>
  <div class="fx-kpi bad"><span class="fx-ic"><i class="ic ic-sm i-alert" aria-hidden="true"></i></span><div><small>Serious</small><b><?= sl_num($sc['counts']['bad']) ?></b><em>data lost, hidden or changed after the fact</em></div></div>
  <div class="fx-kpi warn"><span class="fx-ic"><i class="ic ic-sm i-flag" aria-hidden="true"></i></span><div><small>To check</small><b><?= sl_num($sc['counts']['warn']) ?></b><em>allowed, but worth a look</em></div></div>
  <div class="fx-kpi"><span class="fx-ic"><i class="ic ic-sm i-info" aria-hidden="true"></i></span><div><small>Notes</small><b><?= sl_num($sc['counts']['info']) ?></b><em>context</em></div></div>
</div>
<section class="sl-card col g10"><h2 class="sl-ct">Ask Mr. GEE about these findings</h2><?= fxv_ai('period', ['from' => $d['from'], 'to' => $d['to']], 'Investigate', 'Integrity checks: ' . $d['from'] . ' to ' . $d['to'], ['Rank these problems by risk and tell me what to fix first', 'Are several problems caused by the same person or screen?', 'Which problems point to a system fault rather than staff?']) ?></section>
<div class="col g10"><?php foreach ($d['find'] as $k => $f) echo fxv_finding($k, $f, $d['open'] === $k, $d['from'], $d['to']); ?></div>

<?php /* ================================================================ DAYS */ elseif ($tab === 'days'): ?>
<section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">Calendar</h2><div class="mut sm">Darker means busier · the number is records entered · red dot means warnings</div></div></div>
  <div class="fx-cal"><?php $pad = (int) date('N', strtotime($d['from'])) - 1; foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $w): ?><small class="mut"><?= $w ?></small><?php endforeach; for ($i = 0; $i < $pad; $i++): ?><span></span><?php endfor; ?>
  <?php foreach ($d['cal'] as $x): ?><a class="fx-cd l<?= (int) $x['lvl'] ?> <?= $x['d'] === $d['day'] ? 'on' : '' ?>" href="<?= h(sl_url(['day' => $x['d']])) ?>" title="<?= h($x['day'] . ': ' . $x['n'] . ' events, ' . $x['rec'] . ' records entered') ?>"><small><?= h($x['day']) ?></small><b><?= (int) $x['rec'] ?></b><em><?= sl_num($x['n']) ?> ev</em><?php if ($x['bad']): ?><i class="fx-dotw" title="<?= (int) $x['bad'] ?> warnings"></i><?php endif; ?></a><?php endforeach; ?></div></section>
<h2 class="fx-dayh"><?= h(date('l j F Y', strtotime($d['day']))) ?></h2>
<div class="fx-kpis">
  <div class="fx-kpi"><span class="fx-ic"><i class="ic ic-sm i-activity" aria-hidden="true"></i></span><div><small>Events</small><b><?= sl_num(count($d['dayEvents'])) ?></b></div></div>
  <div class="fx-kpi"><span class="fx-ic"><i class="ic ic-sm i-box" aria-hidden="true"></i></span><div><small>Records entered</small><b><?= sl_num(count($d['dayRecords'])) ?></b></div></div>
  <div class="fx-kpi"><span class="fx-ic"><i class="ic ic-sm i-users" aria-hidden="true"></i></span><div><small>Staff active</small><b><?= count($d['dayStaff']) ?></b></div></div>
  <?php $fc = array_sum(array_map(fn($f) => count($f['rows']), array_filter($d['dayFind'], fn($f) => $f['sev'] !== 'info'))); ?><div class="fx-kpi <?= $fc ? 'warn' : '' ?>"><span class="fx-ic"><i class="ic ic-sm i-shield" aria-hidden="true"></i></span><div><small>Findings</small><b><?= sl_num($fc) ?></b></div></div>
</div>
<section class="sl-card col g10"><?= fxv_ai('day', ['day' => $d['day']], 'Investigate', 'The day ' . $d['day'], ['What went wrong on this day?', 'Who entered packages and were any lost?', 'Was anything done outside working hours?']) ?></section>
<div class="fx-grid2">
  <section class="sl-card col g10"><h2 class="sl-ct">By hour</h2><?= fxv_hours($d['dayHours']) ?></section>
  <section class="sl-card col g10"><h2 class="sl-ct">Who did what</h2>
    <div class="sl-tw"><table class="sl-table"><thead><tr><th>Staff</th><th>First</th><th>Last</th><th>Created</th><th>Edits</th><th>Status</th><th>Deletes</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($d['dayStaff'] as $p): ?><tr><td><a href="<?= h(sl_url(['tab' => 'staff', 'uid' => $p['uid'], 'from' => $d['day'], 'to' => $d['day']])) ?>"><?= h($p['name']) ?></a></td><td class="mono"><?= h(substr($p['first'], 11, 5)) ?></td><td class="mono"><?= h(substr($p['last'], 11, 5)) ?></td><td><?= (int) $p['create'] ?></td><td><?= (int) $p['update'] ?></td><td><?= (int) $p['status'] ?></td><td class="<?= $p['delete'] ? 'bad-t' : '' ?>"><?= (int) $p['delete'] ?></td><td class="mono fw5"><?= (int) $p['n'] ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php if (!$d['dayStaff']): ?><div class="mut sm">Nobody recorded anything.</div><?php endif; ?></section>
</div>
<section class="sl-card col g10"><h2 class="sl-ct">Records entered (<?= count($d['dayRecords']) ?>)</h2>
<?php if ($d['dayRecords']): ?><div class="sl-tw"><table class="sl-table"><thead><tr><th>Time</th><th>Number</th><th>What</th><th>Entered by</th></tr></thead><tbody>
<?php foreach (array_reverse($d['dayRecords']) as $e): ?><tr><td class="mono"><?= h(substr($e['ts'], 11, 8)) ?></td><td><?php if (!empty($e['rec']['t'])): ?><a class="mono fw5" href="<?= h(fx_traceHref($e['rec']['t'], (int) $e['rec']['id'])) ?>"><?= h($e['ref']) ?></a><?php else: ?><span class="mono"><?= h($e['ref']) ?></span><?php endif; ?></td><td><?= h($e['title']) ?><div class="mut sm"><?= h($e['detail']) ?></div></td><td><?= h($e['who']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php else: ?><div class="mut sm">No records entered.</div><?php endif; ?></section>
<?php $dayHas = array_filter($d['dayFind'], fn($f) => $f['rows']); if ($dayHas): ?><section class="col g10"><h2 class="sl-ct">Findings on this day</h2><?php foreach ($dayHas as $k => $f) echo fxv_finding($k, $f, false, $d['day'], $d['day']); ?></section><?php endif; ?>
<section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">Everything that happened</h2><div class="mut sm">Newest first</div></div></div>
  <?= fxv_chips($d['daySrc'], $S) ?><?= fxv_timeline($d['dayEvents'], $S, true, 1500) ?></section>

<?php /* ================================================================ STAFF */ elseif ($tab === 'staff'): ?>
<form method="get" action="forensics.php" class="row g8 wrap"><input type="hidden" name="tab" value="staff"><input type="hidden" name="from" value="<?= h($d['from']) ?>"><input type="hidden" name="to" value="<?= h($d['to']) ?>">
  <select class="sl-sel native" name="uid" onchange="this.form.submit()" aria-label="Staff member" style="min-width:260px"><option value="">All staff</option><?php foreach ($d['people'] as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $p['id'] === $d['uid'] ? 'selected' : '' ?>><?= h($p['name'] . ' · ' . $p['role'] . ($p['active'] ? '' : ' (inactive)')) ?></option><?php endforeach; ?></select></form>
<?php if ($d['uid'] && !empty($d['p'])): $p = $d['p']; $me = $p['me']; ?>
<section class="sl-card fx-rec"><div class="fx-rec-h"><span class="sl-av fx-avl"><?= h(sl_initials($p['name'])) ?></span><div class="grow"><h2 class="fx-trk"><?= h($p['name']) ?></h2><div class="mut sm"><?= h($p['role']) ?> · <?= h($p['username']) ?><?= $p['email'] ? ' · ' . h($p['email']) : '' ?><?= $p['phone'] ? ' · ' . h($p['phone']) : '' ?><?= $p['active'] ? '' : ' · <span class="bad-t">inactive</span>' ?></div></div>
  <a class="sl-btn ghost" href="<?= h(sl_url(['tab' => 'explorer', 'uid' => $p['uid']])) ?>"><i class="ic ic-sm i-filter" aria-hidden="true"></i>In explorer</a></div>
  <div class="fx-clock"><?php foreach ([['Actions', $me['n']], ['Records saved', $p['created']], ['Edits', $me['update']], ['Status changes', $me['status']], ['Deletes', $me['delete']], ['Prints', $me['print']], ['Hand-outs', $me['handover']], ['Exports', $me['export']], ['At night', $me['late']], ['IP addresses', count($p['ips'])]] as [$k, $v]): ?><div><small><?= h($k) ?></small><b><?= sl_num($v) ?></b></div><?php endforeach; ?></div>
</section>
<section class="sl-card col g10"><?= fxv_ai('staff', ['uid' => $p['uid'], 'from' => $d['from'], 'to' => $d['to']], 'Investigate', $p['name'] . ', ' . $d['from'] . ' to ' . $d['to'], ['Is anything unusual about how ' . $p['name'] . ' works?', 'Which of their packages have problems?', 'Did they change or delete anything after the fact?']) ?></section>
<div class="fx-grid2">
  <section class="sl-card col g10"><h2 class="sl-ct">Actions per day</h2><?= fxv_bars($d['bars'], 'Actions per day') ?></section>
  <section class="sl-card col g10"><h2 class="sl-ct">Working hours</h2><?= fxv_heat($p['tally']['heat']) ?></section>
</div>
<div class="fx-grid2">
  <section class="sl-card col g10"><h2 class="sl-ct">Working days</h2><div class="sl-tw"><table class="sl-table"><thead><tr><th>Day</th><th>First action</th><th>Last action</th><th>Created</th><th>Edits</th><th>Deletes</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($p['days'] as $day => $x): ?><tr><td><a href="<?= h(sl_url(['tab' => 'days', 'day' => $day, 'uid' => null])) ?>"><?= h(date('D j M', strtotime($day))) ?></a></td><td class="mono"><?= h(substr($x['first'], 11, 5)) ?></td><td class="mono"><?= h(substr($x['last'], 11, 5)) ?></td><td><?= (int) $x['create'] ?></td><td><?= (int) $x['update'] ?></td><td class="<?= $x['delete'] ? 'bad-t' : '' ?>"><?= (int) $x['delete'] ?></td><td class="mono fw5"><?= (int) $x['n'] ?></td></tr><?php endforeach; ?>
  </tbody></table></div></section>
  <section class="sl-card col g10"><h2 class="sl-ct">Where they worked from</h2>
    <?php foreach ($p['ips'] as $ip): ?><div class="fx-mix"><span class="mono"><?= h($ip['ip']) ?></span><i><b style="width:<?= min(100, round($ip['n'] / max(1, $me['n']) * 100)) ?>%"></b></i><span class="mono"><?= (int) $ip['n'] ?></span></div><?php endforeach; ?>
    <?php if (!$p['ips']): ?><div class="mut sm">No IP addresses logged.</div><?php endif; ?>
    <h3 class="fx-h3">Devices</h3><?php foreach ($p['agents'] as $a): ?><div class="sm"><span class="mono"><?= (int) $a['n'] ?>×</span> <?= h($a['ua']) ?></div><?php endforeach; ?>
    <?php if ($p['logins']): ?><h3 class="fx-h3">Sign-ins</h3><?php foreach (array_slice($p['logins'], 0, 20) as $l): ?><div class="sm row g6"><span class="mono"><?= h($l['at']) ?></span><span class="sl-badge <?= $l['outcome'] === 'success' ? 'ok' : 'bad' ?>"><?= h($l['outcome']) ?></span><span class="mono mut"><?= h($l['ip']) ?></span></div><?php endforeach; endif; ?></section>
</div>
<section class="sl-card col g10"><h2 class="sl-ct">Everything they did</h2><?= fxv_chips($p['tally']['src'], $S) ?><?= fxv_timeline($p['events'], $S, true, 1500) ?></section>
<?php else: ?>
<section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct">Staff activity in the period</h2><div class="mut sm">Click a name for their full profile and timeline</div></div></div>
<div class="sl-tw"><table class="sl-table"><thead><tr><th>Staff</th><th>Total</th><th>Created</th><th>Edits</th><th>Status</th><th>Prints</th><th>Hand-outs</th><th>Payments</th><th>Deletes</th><th>Exports</th><th>At night</th><th>First</th><th>Last</th><th><span class="sr-only">Mr. GEE</span></th></tr></thead><tbody>
<?php foreach ($d['board'] as $p): ?><tr><td><a class="fw5" href="<?= h(sl_url(['uid' => $p['uid']])) ?>"><?= h($p['name']) ?></a></td><td class="mono fw5"><?= sl_num($p['n']) ?></td><td><?= (int) $p['create'] ?></td><td><?= (int) $p['update'] ?></td><td><?= (int) $p['status'] ?></td><td><?= (int) $p['print'] ?></td><td><?= (int) $p['handover'] ?></td><td><?= (int) $p['payment'] ?></td><td class="<?= $p['delete'] ? 'bad-t' : '' ?>"><?= (int) $p['delete'] ?></td><td class="<?= $p['export'] ? 'warn-t' : '' ?>"><?= (int) $p['export'] ?></td><td class="<?= $p['late'] ? 'warn-t' : '' ?>"><?= (int) $p['late'] ?></td><td class="mono sm"><?= h(substr($p['first'], 0, 16)) ?></td><td class="mono sm"><?= h(substr($p['last'], 0, 16)) ?></td><td class="fx-aicell"><?= fxv_aiBtn(['scope' => 'staff', 'uid' => $p['uid'], 'from' => $d['from'], 'to' => $d['to']], $p['name'], '', 'Investigate ' . $p['name'] . '\'s work in this period. Is anything unusual?', 'icon') ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php if (!$d['board']): ?><div class="mut sm">No staff activity in this period.</div><?php endif; ?></section>
<?php if ($d['idle']): ?><section class="sl-card col g8"><h2 class="sl-ct">Active accounts with nothing recorded (<?= count($d['idle']) ?>)</h2><div class="row g6 wrap"><?php foreach ($d['idle'] as $p): ?><a class="sl-pill" href="<?= h(sl_url(['uid' => $p['id']])) ?>"><?= h($p['name']) ?> <span class="mut"><?= h($p['role']) ?></span></a><?php endforeach; ?></div></section><?php endif; ?>
<?php endif; ?>

<?php /* ================================================================ CUSTOMERS */ elseif ($tab === 'customers'): ?>
<form method="get" action="forensics.php" class="sl-card fx-search"><input type="hidden" name="tab" value="customers"><input type="hidden" name="from" value="<?= h($d['from']) ?>"><input type="hidden" name="to" value="<?= h($d['to']) ?>"><i class="ic i-search" aria-hidden="true"></i><input class="sl-in" type="search" name="q" value="<?= h($d['q']) ?>" placeholder="Customer name, locker, phone or email" aria-label="Find a customer"><button class="sl-btn" type="submit">Find</button></form>
<?php if ($d['list'] && !$d['c']): ?><section class="sl-card"><div class="sl-tw"><table class="sl-table"><thead><tr><th>Customer</th><th>Locker</th><th>Phone</th><th>Email</th><th>Since</th></tr></thead><tbody><?php foreach ($d['list'] as $x): ?><tr><td><a class="fw5" href="<?= h(sl_url(['cid' => $x['id']])) ?>"><?= h($x['name']) ?></a></td><td class="mono"><?= h($x['locker']) ?></td><td class="mono"><?= h($x['phone']) ?></td><td><?= h($x['email']) ?></td><td class="mono sm"><?= h($x['since']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php elseif ($d['q'] !== '' && !$d['list'] && !$d['c']): ?><div class="sl-card"><div class="sl-empty"><span class="sl-tile"><i class="ic i-user" aria-hidden="true"></i></span>No customer matches “<?= h($d['q']) ?>”.</div></div>
<?php elseif (!$d['c']): ?><div class="sl-card"><div class="sl-empty"><span class="sl-tile"><i class="ic i-user" aria-hidden="true"></i></span>Find a customer to see every package, payment and message about them, and every staff action on their parcels.</div></div><?php endif; ?>
<?php if ($c = $d['c']): ?>
<section class="sl-card fx-rec"><div class="fx-rec-h"><span class="sl-av fx-avl"><?= h(sl_initials($c['name'])) ?></span><div class="grow"><h2 class="fx-trk"><?= h($c['name']) ?></h2><div class="mut sm mono"><?= h($c['locker']) ?> · <?= h($c['phone']) ?> · <?= h($c['email']) ?></div></div></div>
  <div class="fx-clock"><div><small>Records</small><b><?= count($c['records']) ?></b></div><div><small>Billed</small><b><?= sl_num($c['billed'], 2) ?></b></div><div><small>Paid (GHS)</small><b><?= sl_num($c['paid'], 2) ?></b></div><div><small>Events in period</small><b><?= sl_num(count($c['events'])) ?></b></div><div><small>Handled by</small><b><?= count($c['handled']) ?> staff</b></div></div></section>
<section class="sl-card col g10"><?= fxv_ai('customer', ['cid' => $c['id'], 'from' => $d['from'], 'to' => $d['to']], 'Investigate', 'Customer ' . $c['name'], ['Are any of this customer\'s parcels missing or stuck?', 'Do payments match what was billed?', 'Has anyone handled their parcels unusually?']) ?></section>
<div class="fx-grid2">
  <section class="sl-card col g10"><h2 class="sl-ct">Their packages</h2><div class="sl-tw fx-scroll"><table class="sl-table"><thead><tr><th>Number</th><th>Type</th><th>Saved</th><th>Status</th><th>Entered by</th></tr></thead><tbody>
    <?php foreach ($c['records'] as $x): ?><tr><td><a class="mono fw5" href="<?= h(fx_traceHref($x['t'], $x['id'])) ?>"><?= h($x['trk']) ?></a></td><td><?= h($x['type']) ?></td><td class="mono sm"><?= h($x['at']) ?></td><td><?= h($x['status']) ?></td><td><?= h($x['by']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
  <section class="sl-card col g10"><h2 class="sl-ct">Staff who entered their packages</h2><?php $mx = max(1, max($c['handled'] ?: [0])); foreach ($c['handled'] as $nm => $n): ?><div class="fx-mix"><span><?= h($nm) ?></span><i><b style="width:<?= round($n / $mx * 100) ?>%"></b></i><span class="mono"><?= (int) $n ?></span></div><?php endforeach; ?></section>
</div>
<section class="sl-card col g10"><h2 class="sl-ct">Timeline in the period</h2><?= fxv_chips($c['tally']['src'], $S) ?><?= fxv_timeline($c['events'], $S, true, 1500) ?></section>
<?php endif; ?>

<?php /* ================================================================ EXPLORER */ elseif ($tab === 'explorer'): $f = $d['f']; ?>
<form method="get" action="forensics.php" class="sl-card fx-filt">
  <input type="hidden" name="tab" value="explorer"><input type="hidden" name="from" value="<?= h($d['from']) ?>"><input type="hidden" name="to" value="<?= h($d['to']) ?>">
  <div class="row g8 wrap">
    <input class="sl-in" type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Text anywhere: number, name, summary, IP" aria-label="Search events" style="flex:1 1 260px">
    <select class="sl-sel native" name="uid" aria-label="Staff"><option value="">Anyone</option><?php foreach ($d['people'] as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $p['id'] === $f['uid'] ? 'selected' : '' ?>><?= h($p['name']) ?></option><?php endforeach; ?></select>
    <select class="sl-sel native" name="tone" aria-label="Severity"><option value="">Any severity</option><?php foreach (['bad' => 'Failures and deletions', 'warn' => 'Warnings', 'ok' => 'Good', 'info' => 'Info', 'plain' => 'Plain'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['tone'] === $k ? 'selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
    <select class="sl-sel native" name="kind" aria-label="Kind"><option value="">Any kind</option><?php foreach ($d['kinds'] as $k => $n): if ($k === '') continue; ?><option value="<?= h($k) ?>" <?= $f['kind'] === $k ? 'selected' : '' ?>><?= h($k) ?> (<?= (int) $n ?>)</option><?php endforeach; ?></select>
    <button class="sl-btn" type="submit"><i class="ic ic-sm i-filter" aria-hidden="true"></i>Filter</button><a class="sl-btn ghost" href="<?= h('forensics.php?' . http_build_query(['tab' => 'explorer', 'from' => $d['from'], 'to' => $d['to']])) ?>">Reset</a>
  </div>
  <fieldset class="fx-srcs"><legend class="sm mut">Sources (none ticked = all)</legend><?php foreach ($S as $k => $s): ?><label class="<?= $s['ready'] ? '' : 'off' ?>"><input type="checkbox" name="src[]" value="<?= h($k) ?>" <?= in_array($k, $f['src'], true) ? 'checked' : '' ?> <?= $s['ready'] ? '' : 'disabled' ?>><i class="ic ic-sm <?= h($s['icon']) ?>" aria-hidden="true"></i><?= h($s['label']) ?><?php if (isset($d['srcMix'][$k])): ?> <b class="mono"><?= sl_num($d['srcMix'][$k]) ?></b><?php endif; ?></label><?php endforeach; ?></fieldset>
</form>
<section class="sl-card col g10"><div class="sl-ch" style="margin:0"><div><h2 class="sl-ct"><?= sl_num($d['count']) ?> events</h2><div class="mut sm">Newest first</div></div></div>
<?php if ($d['rows']): ?><div class="sl-tw"><table class="sl-table fx-xt"><thead><tr><th>When</th><th></th><th>What</th><th>Who</th><th>Reference</th><th>IP</th><th><span class="sr-only">Mr. GEE</span></th></tr></thead><tbody>
<?php foreach ($d['rows'] as $e): $s = $S[$e['src']] ?? ['label' => $e['src'], 'icon' => 'i-activity']; ?><tr class="<?= h($e['tone']) ?>"><td class="mono sm nowrap"><?= h($e['ts']) ?></td><td><span class="fx-ic sm <?= h($e['tone']) ?>" title="<?= h($s['label']) ?>"><i class="ic ic-sm <?= h($e['icon']) ?>" aria-hidden="true"></i></span></td><td><b class="fw5"><?= h($e['title']) ?></b><div class="mut sm"><?= h($s['label']) ?><?= $e['detail'] !== '' ? ' · ' . h($e['detail']) : '' ?></div></td><td><?php if ($e['uid'] && fx_isStaff($e['uid'])): ?><a href="<?= h(sl_url(['tab' => 'staff', 'uid' => $e['uid'], 'page' => null])) ?>"><?= h($e['who']) ?></a><?php else: ?><?= h($e['who']) ?><?php endif; ?></td><td><?php if (!empty($e['rec']['t'])): ?><a class="mono" href="<?= h(fx_traceHref($e['rec']['t'], (int) $e['rec']['id'])) ?>"><?= h($e['ref']) ?></a><?php else: ?><span class="mono"><?= h($e['ref']) ?></span><?php endif; ?></td><td class="mono sm"><?= h($e['ip']) ?></td><td class="fx-aicell"><?php $ai = ['scope' => 'row', 'label' => 'event in the ' . $s['label'], 'uid' => (int) $e['uid'], 'row' => json_encode(['at' => $e['ts'], 'what' => $e['title'], 'detail' => $e['detail'], 'who' => $e['who'], 'ip' => $e['ip'], 'ref' => $e['ref']], JSON_UNESCAPED_UNICODE)]; if (!empty($e['rec']['t'])) $ai += ['t' => $e['rec']['t'], 'id' => (int) $e['rec']['id']]; echo fxv_aiBtn($ai, $e['title'], '', 'Explain this event: why did it happen, what came before and after, and is anything wrong with it?', 'icon'); ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= sl_pager($d['page'], $d['per'], $d['count'], 'events') ?>
<?php else: ?><div class="sl-empty"><span class="sl-tile"><i class="ic i-filter" aria-hidden="true"></i></span>No events match.</div><?php endif; ?></section>

<?php /* ================================================================ ASK */ elseif ($tab === 'ask'): ?>
<section class="sl-card col g12 fx-ask">
  <div class="row g10"><span class="fx-big air"><i class="ic i-ai" aria-hidden="true"></i></span><div><h2 class="sl-ct">Ask about <?= h(date('j M', strtotime($d['from']))) ?> to <?= h(date('j M Y', strtotime($d['to']))) ?></h2><div class="mut sm"><?= $d['aiReady'] ? 'Mr. GEE reads the events, staff totals and every integrity finding for the period, and answers only from them.' : 'Mr. GEE is not set up yet (Mr. GEE centre), so answers are computed summaries. Connect one for written analysis.' ?></div></div></div>
  <?= fxv_ai('period', ['from' => $d['from'], 'to' => $d['to']], 'Ask', 'Investigation: ' . $d['from'] . ' to ' . $d['to'], $d['examples']) ?>
  <p class="mut sm">For one package, staff member, customer or day, use the Mr. GEE button on its own tab: it reads that full timeline.</p>
</section>
<?php endif; ?>
<p class="mut sm fx-src-note">Sources read: <?php foreach ($S as $s): ?><span class="<?= $s['ready'] ? '' : 'off' ?>" title="<?= h($s['table']) ?>"><?= h($s['label']) ?></span><?php endforeach; ?></p>
