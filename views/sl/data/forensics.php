<?php
/**
 * Data for Insights › Forensics (forensics.php, views/sl/pages/Forensics.php).
 * Engine: helpers/forensics.php. Every tab reads only; nothing here writes.
 */
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/forensics.php';

function sl_forensicsTabs(): array
{
    return [
        'overview'  => ['Overview', 'i-gauge'],
        'trace'     => ['Package trace', 'i-route'],
        'integrity' => ['Integrity checks', 'i-shield'],
        'days'      => ['Days', 'i-calendar'],
        'staff'     => ['Staff', 'i-users'],
        'customers' => ['Customers', 'i-user'],
        'explorer'  => ['Event explorer', 'i-filter'],
        'ask'       => ['Ask AI', 'i-spark'],
    ];
}

/** Range, tab and the shared bits every tab needs. */
function sl_forensicsBase(): array
{
    $tabs = sl_forensicsTabs();
    $tab = (string) ($_GET['tab'] ?? 'overview');
    if (!isset($tabs[$tab])) $tab = 'overview';
    $from = fx_date($_GET['from'] ?? '', date('Y-m-d', strtotime('monday last week')));
    $to = fx_date($_GET['to'] ?? '', date('Y-m-d'));
    if ($from > $to) [$from, $to] = [$to, $from];
    // Keep a period readable: at most 366 days.
    if ((strtotime($to) - strtotime($from)) / 86400 > 366) $from = date('Y-m-d', strtotime($to . ' -366 days'));
    $days = (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;
    return ['tab' => $tab, 'tabs' => $tabs, 'from' => $from, 'to' => $to, 'days' => $days, 'sources' => fx_sources(),
        'presets' => [
            'Today' => [date('Y-m-d'), date('Y-m-d')],
            'Yesterday' => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
            'This week' => [date('Y-m-d', strtotime('monday this week')), date('Y-m-d')],
            'Last week to today' => [date('Y-m-d', strtotime('monday last week')), date('Y-m-d')],
            'Last 30 days' => [date('Y-m-d', strtotime('-29 days')), date('Y-m-d')],
            'This month' => [date('Y-m-01'), date('Y-m-d')],
        ],
        'canExport' => function_exists('cdp_canExportData') ? cdp_canExportData() : true];
}

function sl_forensicsData($user, $core): array
{
    $d = sl_forensicsBase();
    $fn = 'sl_forensics_' . $d['tab'];
    return $fn($d);
}

/** Bars for a day series, scaled 0-100. */
function sl_fxBars(array $byDay, string $from, string $to): array
{
    $out = [];
    $max = max(1, max($byDay ?: [0]));
    for ($t = strtotime($from); $t <= strtotime($to); $t += 86400) {
        $k = date('Y-m-d', $t);
        $n = (int) ($byDay[$k] ?? 0);
        $out[] = ['d' => $k, 'lab' => date('D j', $t), 'n' => $n, 'h' => (int) round($n / $max * 100), 'we' => (int) date('N', $t) >= 6];
    }
    return $out;
}

// ---------------------------------------------------------------------------
// Overview
// ---------------------------------------------------------------------------
function sl_forensics_overview(array $d): array
{
    $ev = fx_events(['from' => $d['from'], 'to' => $d['to'], 'limit' => 6000]);
    $t = fx_tally($ev);
    $find = fx_findings($d['from'], $d['to']);
    $score = fx_findingScore($find);
    $recCount = ['air' => 0, 'pickup' => 0, 'sea' => 0];
    foreach ($ev as $e) {
        if ($e['src'] === 'record' && isset($recCount[$e['rec']['t'] ?? ''])) $recCount[$e['rec']['t']]++;
    }
    $k = $t['kind'];
    $d['kpis'] = [
        ['Records entered', array_sum($recCount), 'i-box', $recCount['air'] . ' air · ' . $recCount['sea'] . ' sea · ' . $recCount['pickup'] . ' pickups', ''],
        ['Status changes', $t['src']['status'] ?? 0, 'i-route', 'across all parcels', ''],
        ['Edits', $k['update'] ?? 0, 'i-edit', 'changes to existing records', ''],
        ['Deletions', ($k['delete'] ?? 0), 'i-trash', 'removed or cancelled', ($k['delete'] ?? 0) ? 'warn' : ''],
        ['Hand-outs', $t['src']['handover'] ?? 0, 'i-warehouse', 'parcels released', ''],
        ['Payments', $t['src']['payment'] ?? 0, 'i-dollar', 'money events', ''],
        ['Messages', $t['src']['message'] ?? 0, 'i-message', 'WhatsApp, SMS, e-mail', ''],
        ['Failed sign-ins', $t['src']['login'] ?? 0, 'i-lock', 'wrong password attempts', ($t['src']['login'] ?? 0) > 20 ? 'bad' : ''],
    ];
    $d['total'] = count($ev);
    $d['bars'] = sl_fxBars($t['day'], $d['from'], $d['to']);
    $d['heat'] = $t['heat'];
    $d['heatMax'] = 1;
    foreach ($t['heat'] as $row) $d['heatMax'] = max($d['heatMax'], max($row ?: [0]));
    $d['srcMix'] = $t['src'];
    $d['staff'] = array_slice(array_values($t['staff']), 0, 12);
    $d['health'] = $score['health'];
    $d['sev'] = $score['counts'];
    $d['findings'] = array_map(fn($k, $f) => ['key' => $k, 'sev' => $f['sev'], 'title' => $f['title'], 'n' => count($f['rows'])], array_keys($find), $find);
    usort($d['findings'], fn($a, $b) => [['bad' => 0, 'warn' => 1, 'info' => 2][$a['sev']], -$a['n']] <=> [['bad' => 0, 'warn' => 1, 'info' => 2][$b['sev']], -$b['n']]);
    $d['alerts'] = array_slice(array_values(array_filter($ev, fn($e) => in_array($e['tone'], ['bad', 'warn'], true))), 0, 25);
    $d['recent'] = array_slice($ev, 0, 25);
    return $d;
}

// ---------------------------------------------------------------------------
// Package trace
// ---------------------------------------------------------------------------
function sl_forensics_trace(array $d): array
{
    $d['q'] = trim((string) ($_GET['q'] ?? ''));
    $d['results'] = $d['q'] !== '' ? fx_find($d['q']) : [];
    $d['ghosts'] = $d['q'] !== '' ? fx_ghostFor($d['q']) : [];
    $t = (string) ($_GET['t'] ?? '');
    $id = (int) ($_GET['id'] ?? 0);
    if ($t === '' && $id === 0 && count($d['results']) === 1) {
        $t = $d['results'][0]['t'];
        $id = $d['results'][0]['id'];
    }
    $d['rec'] = $t !== '' && $id > 0 ? fx_record($t, $id) : null;
    if ($d['rec']) {
        $ev = fx_recordEvents($d['rec']);
        $d['events'] = $ev;
        $d['find'] = fx_recordFindings($d['rec'], $ev);
        $d['clock'] = fx_recordClock($d['rec'], $ev);
        $d['story'] = fx_recordNarrative($d['rec'], $ev, $d['find'], $d['clock']);
        $d['byDay'] = [];
        foreach ($ev as $e) $d['byDay'][substr($e['ts'], 0, 10)][] = $e;
        $d['srcCount'] = [];
        foreach ($ev as $e) $d['srcCount'][$e['src']] = ($d['srcCount'][$e['src']] ?? 0) + 1;
        // Ghost numbers paired with this record (the box may carry one of them).
        $d['aliases'] = [];
        if (fx_has('cdb_unique_ids') && $d['rec']['regAt'] !== '') {
            $g = fx_findings(substr($d['rec']['regAt'], 0, 10), substr($d['rec']['created'], 0, 10))['ghost']['rows'] ?? [];
            foreach ($g as $row) {
                if ($row['nowId'] === $d['rec']['id'] && $row['nowT'] === ($d['rec']['t'] === 'sea' ? 'sea' : 'air')) $d['aliases'][] = $row;
            }
        }
    }
    return $d;
}

// ---------------------------------------------------------------------------
// Integrity
// ---------------------------------------------------------------------------
function sl_forensics_integrity(array $d): array
{
    $d['find'] = fx_findings($d['from'], $d['to']);
    $d['score'] = fx_findingScore($d['find']);
    $d['open'] = (string) ($_GET['f'] ?? '');
    return $d;
}

// ---------------------------------------------------------------------------
// Days
// ---------------------------------------------------------------------------
function sl_forensics_days(array $d): array
{
    $ev = fx_events(['from' => $d['from'], 'to' => $d['to'], 'limit' => 8000]);
    $t = fx_tally($ev);
    $d['cal'] = [];
    $recByDay = [];
    $badByDay = [];
    foreach ($ev as $e) {
        $k = substr($e['ts'], 0, 10);
        if ($e['src'] === 'record') $recByDay[$k] = ($recByDay[$k] ?? 0) + 1;
        if (in_array($e['tone'], ['bad', 'warn'], true)) $badByDay[$k] = ($badByDay[$k] ?? 0) + 1;
    }
    $max = max(1, max($t['day'] ?: [0]));
    for ($ts = strtotime($d['from']); $ts <= strtotime($d['to']); $ts += 86400) {
        $k = date('Y-m-d', $ts);
        $n = (int) ($t['day'][$k] ?? 0);
        $d['cal'][] = ['d' => $k, 'dow' => date('D', $ts), 'day' => date('j M', $ts), 'n' => $n, 'rec' => $recByDay[$k] ?? 0, 'bad' => $badByDay[$k] ?? 0, 'lvl' => $n ? min(3, 1 + (int) floor($n / $max * 3)) : 0];
    }
    $day = fx_date($_GET['day'] ?? '', '');
    if ($day === '' || $day < $d['from'] || $day > $d['to']) {
        $day = $d['to'];
    }
    $d['day'] = $day;
    $dev = array_values(array_filter($ev, fn($e) => substr($e['ts'], 0, 10) === $day));
    $dt = fx_tally($dev);
    $d['dayEvents'] = $dev;
    $d['dayHours'] = $dt['hour'];
    $d['dayStaff'] = array_values($dt['staff']);
    $d['daySrc'] = $dt['src'];
    $d['dayRecords'] = array_values(array_filter($dev, fn($e) => $e['src'] === 'record'));
    $d['dayFind'] = fx_findings($day, $day);
    return $d;
}

// ---------------------------------------------------------------------------
// Staff
// ---------------------------------------------------------------------------
function sl_forensics_staff(array $d): array
{
    $uid = (int) ($_GET['uid'] ?? 0);
    $d['uid'] = $uid;
    $d['people'] = fx_staffList();
    if ($uid > 0) {
        $d['p'] = fx_staffProfile($uid, $d['from'], $d['to']);
        $d['bars'] = sl_fxBars($d['p']['tally']['day'], $d['from'], $d['to']);
        return $d;
    }
    $ev = fx_events(['from' => $d['from'], 'to' => $d['to'], 'limit' => 8000]);
    $t = fx_tally($ev);
    $d['board'] = array_values($t['staff']);
    $active = array_column($d['board'], 'uid');
    $d['idle'] = array_values(array_filter($d['people'], fn($p) => $p['active'] && !in_array($p['id'], $active, true)));
    return $d;
}

// ---------------------------------------------------------------------------
// Customers
// ---------------------------------------------------------------------------
function sl_forensics_customers(array $d): array
{
    $d['q'] = trim((string) ($_GET['q'] ?? ''));
    $d['cid'] = (int) ($_GET['cid'] ?? 0);
    $d['list'] = $d['q'] !== '' ? fx_findCustomers($d['q']) : [];
    if (!$d['cid'] && count($d['list']) === 1) $d['cid'] = $d['list'][0]['id'];
    $d['c'] = $d['cid'] ? fx_customerProfile($d['cid'], $d['from'], $d['to']) : null;
    return $d;
}

// ---------------------------------------------------------------------------
// Explorer
// ---------------------------------------------------------------------------
function sl_forensicsExplorerFilters(array $d): array
{
    $src = array_values(array_intersect(array_keys($d['sources']), (array) ($_GET['src'] ?? [])));
    $tone = (string) ($_GET['tone'] ?? '');
    $kind = (string) ($_GET['kind'] ?? '');
    return ['from' => $d['from'], 'to' => $d['to'], 'uid' => (int) ($_GET['uid'] ?? 0), 'src' => $src, 'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 120),
        'tone' => in_array($tone, ['ok', 'warn', 'bad', 'info', 'plain'], true) ? $tone : '', 'kind' => preg_replace('/[^a-z]/', '', $kind)];
}

function sl_forensicsExplorerEvents(array $f): array
{
    $ev = fx_events($f + ['limit' => 10000]);
    if ($f['tone'] !== '') $ev = array_values(array_filter($ev, fn($e) => $e['tone'] === $f['tone']));
    if ($f['kind'] !== '') $ev = array_values(array_filter($ev, fn($e) => $e['kind'] === $f['kind']));
    return $ev;
}

function sl_forensics_explorer(array $d): array
{
    $f = sl_forensicsExplorerFilters($d);
    $ev = sl_forensicsExplorerEvents($f);
    $d['f'] = $f;
    $d['people'] = fx_staffList();
    $d['count'] = count($ev);
    $d['page'] = max(1, (int) ($_GET['page'] ?? 1));
    $d['per'] = 100;
    $d['rows'] = array_slice($ev, ($d['page'] - 1) * $d['per'], $d['per']);
    $t = fx_tally($ev);
    $d['kinds'] = $t['kind'];
    $d['srcMix'] = $t['src'];
    return $d;
}

// ---------------------------------------------------------------------------
// Ask AI
// ---------------------------------------------------------------------------
function sl_forensics_ask(array $d): array
{
    @include_once CDP_ROOT . '/helpers/ai_assistant.php';
    $d['aiReady'] = function_exists('cdp_aiConfigured') && cdp_aiConfigured();
    $d['examples'] = [
        'Which packages entered this period have numbers that do not match what was saved, and who entered them?',
        'Who deleted or cancelled anything, and was any of it handed out first?',
        'Summarise each staff member\'s work and anything unusual about it.',
        'Which parcels were handed out without a pickup code or unpaid?',
        'Was there any activity outside working hours, and what was changed?',
    ];
    return $d;
}

// ---------------------------------------------------------------------------
// AI endpoint (POST forensics.php?ai=1)
// ---------------------------------------------------------------------------
function sl_forensicsAi(array $in): array
{
    $scope = (string) ($in['scope'] ?? 'period');
    $from = fx_date($in['from'] ?? '', date('Y-m-d', strtotime('monday last week')));
    $to = fx_date($in['to'] ?? '', date('Y-m-d'));
    $q = mb_substr(trim((string) ($in['q'] ?? '')), 0, 600);
    // Earlier turns of this investigation (sent back by the drawer), newest last.
    $hist = [];
    foreach (array_slice((array) json_decode((string) ($in['history'] ?? '[]'), true), -6) as $t) {
        if (is_array($t) && isset($t['q'], $t['a'])) $hist[] = ['q' => (string) $t['q'], 'a' => (string) $t['a']];
    }
    switch ($scope) {
        case 'finding':
            return sl_forensicsAiFinding((string) ($in['key'] ?? ''), $from, $to, $q, $hist);
        case 'row':
            return sl_forensicsAiRow($in, $from, $to, $q, $hist);
        case 'record':
            $rec = fx_record((string) ($in['t'] ?? ''), (int) ($in['id'] ?? 0));
            if (!$rec) return ['ok' => false, 'error' => 'Record not found.'];
            $ev = fx_recordEvents($rec);
            $find = fx_recordFindings($rec, $ev);
            $clock = fx_recordClock($rec, $ev);
            $story = fx_recordNarrative($rec, $ev, $find, $clock);
            $r = $rec;
            unset($r['row']);
            return fx_ai('One record: ' . $rec['trk'], $q, ['record' => $r, 'findings' => $find, 'clock' => $clock, 'events' => fx_aiEvents($ev, 300)], $story, $hist);
        case 'staff':
            $p = fx_staffProfile((int) ($in['uid'] ?? 0), $from, $to);
            $fb = [$p['name'] . ' (' . $p['role'] . ') made ' . count($p['events']) . ' recorded actions between ' . $from . ' and ' . $to . '.',
                'Created ' . $p['created'] . ' records, ' . $p['me']['update'] . ' edits, ' . $p['me']['delete'] . ' deletions, ' . $p['me']['status'] . ' status changes, ' . $p['me']['handover'] . ' hand-outs, ' . $p['me']['export'] . ' exports.',
                $p['me']['late'] . ' actions were outside 06:00-22:00. Worked from ' . count($p['ips']) . ' IP address(es).'];
            return fx_ai('Staff member ' . $p['name'] . ', ' . $from . ' to ' . $to, $q, ['person' => array_diff_key($p, ['events' => 1, 'tally' => 1]), 'byDay' => $p['days'], 'events' => fx_aiEvents($p['events'], 260)], $fb, $hist);
        case 'customer':
            $c = fx_customerProfile((int) ($in['cid'] ?? 0), $from, $to);
            $fb = [$c['name'] . ' (' . $c['locker'] . ') has ' . count($c['records']) . ' records, billed ' . number_format($c['billed'], 2) . ', paid GHS ' . number_format($c['paid'], 2) . '.', count($c['events']) . ' events in the period.'];
            return fx_ai('Customer ' . $c['name'], $q, ['customer' => array_diff_key($c, ['events' => 1, 'tally' => 1]), 'events' => fx_aiEvents($c['events'], 220)], $fb, $hist);
        case 'day':
            $day = fx_date($in['day'] ?? '', $to);
            $ev = fx_events(['from' => $day, 'to' => $day, 'limit' => 5000]);
            $t = fx_tally($ev);
            $find = fx_findings($day, $day);
            $fb = [count($ev) . ' events on ' . $day . ' by ' . count($t['staff']) . ' staff.', 'Findings: ' . implode(', ', array_map(fn($f) => $f['title'] . ' ' . count($f['rows']), array_filter($find, fn($f) => $f['rows'])))];
            return fx_ai('The day ' . $day, $q, ['hours' => $t['hour'], 'sources' => $t['src'], 'staff' => array_values($t['staff']), 'findings' => sl_fxFindSlim($find), 'events' => fx_aiEvents($ev, 300)], $fb, $hist);
        default:
            $ev = fx_events(['from' => $from, 'to' => $to, 'limit' => 6000]);
            $t = fx_tally($ev);
            $find = fx_findings($from, $to);
            $sc = fx_findingScore($find);
            $fb = [count($ev) . ' events between ' . $from . ' and ' . $to . ', ' . count($t['staff']) . ' staff active. Integrity score ' . $sc['health'] . '/100.',
                'Findings: ' . implode('; ', array_map(fn($f) => $f['title'] . ': ' . count($f['rows']), array_filter($find, fn($f) => $f['rows'])))];
            return fx_ai('Period ' . $from . ' to ' . $to, $q, ['byDay' => $t['day'], 'sources' => $t['src'], 'kinds' => $t['kind'], 'staff' => array_values($t['staff']), 'findings' => sl_fxFindSlim($find), 'alerts' => fx_aiEvents(array_values(array_filter($ev, fn($e) => in_array($e['tone'], ['bad', 'warn'], true))), 200)], $fb, $hist);
    }
}


/** Evidence for one record, trimmed for the AI. */
function sl_fxRecordEvidence(string $t, int $id, int $max = 80): ?array
{
    $rec = fx_record($t, $id);
    if (!$rec) return null;
    $ev = fx_recordEvents($rec);
    $r = $rec;
    unset($r['row']);
    return ['record' => $r, 'findings' => fx_recordFindings($rec, $ev), 'events' => fx_aiEvents($ev, $max)];
}

/** The record a finding row is about: [type, id], or ['', 0]. */
function sl_fxRowRecord(array $f, array $row): array
{
    if (!empty($f['link']) && !empty($row[$f['link'][2]])) return [(string) $row[$f['link'][1]], (int) $row[$f['link'][2]]];
    foreach (['number', 'record', 'now'] as $k) {
        $no = trim((string) ($row[$k] ?? ''));
        if (!preg_match('/^[A-Z]{1,6}\d{3,}$/', $no)) continue;
        foreach (fx_find($no, 5) as $m) if (strcasecmp($m['trk'], $no) === 0) return [$m['t'], $m['id']];
    }
    return ['', 0];
}

/** Investigate one integrity check: every row, plus the full timeline of the records it names (up to 6). */
function sl_forensicsAiFinding(string $key, string $from, string $to, string $q, array $hist): array
{
    $all = fx_findings($from, $to);
    if (!isset($all[$key])) return ['ok' => false, 'error' => 'Unknown check.'];
    $f = $all[$key];
    $facts = ['check' => $f['title'], 'severity' => $f['sev'], 'meaning' => $f['why'], 'period' => $from . ' to ' . $to, 'count' => count($f['rows']), 'rows' => array_slice($f['rows'], 0, 80)];
    // The full timeline of the records the check names (up to 6): by link, or else by the package number in the row.
    $seen = [];
    foreach ($f['rows'] as $row) {
        [$rt, $rid] = sl_fxRowRecord($f, $row);
        if (!$rid || isset($seen[$rt . ':' . $rid])) continue;
        $seen[$rt . ':' . $rid] = 1;
        if ($e = sl_fxRecordEvidence($rt, $rid, 60)) $facts['records'][] = $e;
        if (count($seen) >= 6) break;
    }
    // Who appears most in this check.
    $by = [];
    foreach ($f['rows'] as $row) {
        $who = $row['by'] ?? $row['user'] ?? '';
        if ($who !== '') $by[$who] = ($by[$who] ?? 0) + 1;
    }
    arsort($by);
    $facts['people'] = $by;
    $fb = [$f['title'] . ': ' . count($f['rows']) . ' between ' . $from . ' and ' . $to . '.', $f['why']];
    if ($by) $fb[] = 'Most often: ' . implode(', ', array_map(fn($k, $v) => $k . ' (' . $v . ')', array_keys(array_slice($by, 0, 5, true)), array_slice($by, 0, 5, true))) . '.';
    foreach (array_slice($f['rows'], 0, 8) as $row) $fb[] = implode(' · ', array_filter(array_map('strval', array_intersect_key($row, $f['cols']))));
    return fx_ai('Integrity check "' . $f['title'] . '", ' . $from . ' to ' . $to, $q, $facts, $fb, $hist);
}

/**
 * Investigate one row (a problem row from a check, or one event). The row itself comes from the page the auditor is
 * looking at; the server adds the record's full timeline and what the same person did in the hour around it.
 */
function sl_forensicsAiRow(array $in, string $from, string $to, string $q, array $hist): array
{
    $row = json_decode((string) ($in['row'] ?? '{}'), true);
    if (!is_array($row)) $row = [];
    $row = array_map(fn($v) => is_scalar($v) ? mb_substr((string) $v, 0, 400) : '', array_slice($row, 0, 30, true));
    $facts = ['what' => (string) ($in['label'] ?? 'Problem row'), 'row' => $row];
    $t = (string) ($in['t'] ?? '');
    $id = (int) ($in['id'] ?? 0);
    if ($id <= 0) [$t, $id] = sl_fxRowRecord([], $row + ['record' => (string) ($row['ref'] ?? '')]); // resolve by the number in the row
    if ($t !== '' && $id > 0 && ($e = sl_fxRecordEvidence($t, $id, 120))) $facts['record'] = $e;
    // The same person in the hour around the moment.
    $at = '';
    foreach (['at', 'ts', 'when', 'first'] as $k) {
        if (!empty($row[$k]) && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d/', $row[$k])) { $at = $row[$k]; break; }
    }
    $uid = (int) ($in['uid'] ?? 0);
    if (!$uid) {
        $name = (string) ($row['by'] ?? $row['who'] ?? '');
        foreach (fx_staffList() as $p) if ($name !== '' && strcasecmp($p['name'], $name) === 0) $uid = $p['id'];
    }
    if ($at !== '') {
        $day = substr($at, 0, 10);
        $ts = strtotime($at);
        $ev = fx_events(['from' => $day, 'to' => $day, 'uid' => $uid ?: 0, 'limit' => 2000]);
        $near = array_values(array_filter($ev, fn($e) => abs(strtotime($e['ts']) - $ts) <= 3600));
        $facts[$uid ? 'samePersonWithinAnHour' : 'everythingWithinAnHour'] = fx_aiEvents($near, 120);
    }
    $fb = [($in['label'] ?? 'Row') . ': ' . implode(' · ', array_filter($row))];
    if (!empty($facts['record'])) {
        $rec = fx_record($t, $id);
        $rev = fx_recordEvents($rec);
        $fb = array_merge($fb, fx_recordNarrative($rec, $rev, $facts['record']['findings'], fx_recordClock($rec, $rev)));
    }
    if (isset($near)) $fb[] = count($near) . ' event' . (count($near) === 1 ? '' : 's') . ' ' . ($uid ? 'by the same person ' : '') . 'within an hour of ' . $at . ', this one included.';
    return fx_ai('One ' . ($in['label'] ?? 'row'), $q, $facts, $fb, $hist);
}

function sl_fxFindSlim(array $find): array
{
    $o = [];
    foreach ($find as $k => $f) {
        if (!$f['rows']) continue;
        $o[$k] = ['title' => $f['title'], 'severity' => $f['sev'], 'count' => count($f['rows']), 'rows' => array_slice($f['rows'], 0, 25)];
    }
    return $o;
}

// ---------------------------------------------------------------------------
// CSV export of the current tab
// ---------------------------------------------------------------------------
function sl_forensicsCsv(array $d): void
{
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $cell = fn($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v;
    $evRows = function (array $ev) use ($out, $cell) {
        fputcsv($out, ['When', 'Source', 'Kind', 'Severity', 'What', 'Detail', 'Who', 'User ID', 'IP', 'Reference']);
        foreach ($ev as $e) fputcsv($out, array_map($cell, [$e['ts'], $e['src'], $e['kind'], $e['tone'], $e['title'], $e['detail'], $e['who'], $e['uid'], $e['ip'], $e['ref']]));
    };
    fputcsv($out, ['Forensics', $d['tab'], $d['from'] . ' to ' . $d['to'], 'generated ' . date('Y-m-d H:i:s')]);
    if ($d['tab'] === 'trace' && !empty($d['rec'])) {
        $r = $d['rec'];
        fputcsv($out, ['Record', $r['trk'], $r['type'], 'saved ' . $r['created'], 'by ' . $r['createdBy'], 'for ' . $r['customer'], 'status ' . $r['status']]);
        foreach ($d['find'] as $f) fputcsv($out, ['Finding', $f['sev'], $f['text']]);
        fputcsv($out, []);
        $evRows($d['events']);
    } elseif ($d['tab'] === 'integrity') {
        foreach ($d['find'] as $f) {
            fputcsv($out, []);
            fputcsv($out, ['### ' . $f['title'] . ' (' . count($f['rows']) . ')', $f['sev']]);
            fputcsv($out, array_values($f['cols']));
            foreach ($f['rows'] as $row) fputcsv($out, array_map(fn($k) => $cell($row[$k] ?? ''), array_keys($f['cols'])));
        }
    } elseif ($d['tab'] === 'staff' && !empty($d['p'])) {
        $evRows($d['p']['events']);
    } elseif ($d['tab'] === 'customers' && !empty($d['c'])) {
        fputcsv($out, ['Number', 'Type', 'Saved', 'Status', 'Total', 'Weight', 'Entered by']);
        foreach ($d['c']['records'] as $r) fputcsv($out, array_map($cell, [$r['trk'], $r['type'], $r['at'], $r['status'], $r['total'], $r['w'], $r['by']]));
        fputcsv($out, []);
        $evRows($d['c']['events']);
    } elseif ($d['tab'] === 'days') {
        $evRows($d['dayEvents']);
    } else {
        $evRows(sl_forensicsExplorerEvents(sl_forensicsExplorerFilters($d)));
    }
    fclose($out);
}
