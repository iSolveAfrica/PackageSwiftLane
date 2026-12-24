<?php
/**
 * Activity monitor intake (dataJs/sl/hm_tracker.js, every few seconds and when a page closes).
 * Body: JSON, plain or gzip {tok, sid, vis, pv, seq, first?, ev[], rr[], st{}, bye?}. The token ties the beacon to this PHP
 * session (helpers/heatmap.php hm_token). The reply says rec:1 while somebody watches this visit live. See helpers/heatmap.php for what is stored.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/heatmap.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
$out = function (int $code, string $msg = '') { http_response_code($code); echo json_encode(['ok' => $code < 300, 'message' => $msg]); exit; };
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') $out(405);
$raw = file_get_contents('php://input', false, null, 0, 2500001);
if ($raw === false || $raw === '' || strlen($raw) > 2500000) $out(413, 'Too large');
if (strncmp($raw, "\x1f\x8b", 2) === 0) $raw = (string) @gzdecode($raw, 12000000);
$p = json_decode($raw, true);
if (!is_array($p)) $out(400, 'Bad body');
if (!hm_tokenOk((string) ($p['tok'] ?? ''))) $out(403, 'Bad token');
if (session_status() === PHP_SESSION_ACTIVE) session_write_close(); // read-only from here: never hold the session lock while pages load
$hex = fn($v) => preg_match('/^[a-f0-9]{32}$/', (string) $v) ? (string) $v : '';
$sid = $hex($p['sid'] ?? ''); $vis = $hex($p['vis'] ?? ''); $pvid = $hex($p['pv'] ?? '');
if ($sid === '' || $pvid === '') $out(400, 'Bad ids');
if ($vis === '') $vis = $sid;
if (!hm_ensure()) $out(503, 'Storage unavailable');
$cut = fn($v, int $n) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $v)), 0, $n);
$now = hm_now();
$uid = !empty($_SESSION['userid']) ? (int) $_SESSION['userid'] : null;
$role = hm_role();
$name = null;
if ($uid) {
    $u = hm_one('SELECT fname, lname, username, email FROM cdb_users WHERE id = :id', [':id' => $uid]);
    $name = $u ? (trim($u->fname . ' ' . $u->lname) ?: ($u->username ?: $u->email)) : null;
}

// ---------- the tab visit ----------
$s = hm_one('SELECT id, user_id, state FROM cdb_hm_sessions WHERE sid = :s', [':s' => $sid]);
if (!$s) {
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $os = preg_match('/iPhone|iPad|iPod/i', $ua) ? 'iOS' : (preg_match('/Android/i', $ua) ? 'Android' : (preg_match('/Windows/i', $ua) ? 'Windows' : (preg_match('/Mac OS X|Macintosh/i', $ua) ? 'macOS' : (preg_match('/Linux|CrOS/i', $ua) ? 'Linux' : 'Other'))));
    $br = preg_match('/Edg\//', $ua) ? 'Edge' : (preg_match('/OPR\/|Opera/', $ua) ? 'Opera' : (preg_match('/SamsungBrowser/', $ua) ? 'Samsung Internet' : (preg_match('/Chrome\//', $ua) ? 'Chrome' : (preg_match('/Firefox\//', $ua) ? 'Firefox' : (preg_match('/Safari\//', $ua) ? 'Safari' : 'Other')))));
    $vw = (int) ($p['first']['vw'] ?? 0);
    // the device itself (from the browser); each page also keeps its own width (the app frame on a computer is phone-sized)
    $dev = preg_match('/iPad|Tablet/i', $ua) || (preg_match('/Android/i', $ua) && !preg_match('/Mobile/i', $ua)) ? 'tablet' : (preg_match('/Mobi|iPhone|Android/i', $ua) ? 'phone' : 'desktop');
    $ip = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''));
    hm_exec('INSERT IGNORE INTO cdb_hm_sessions (sid, visitor, user_id, user_name, role, device, os, browser, ua, ip, screen, entry_url, referrer, started_at, last_seen_at, state, state_at)
        VALUES (:s, :v, :u, :n, :r, :d, :o, :b, :ua, :ip, :sc, :e, :ref, :t, :t2, :st, :t3)', [
        ':s' => $sid, ':v' => $vis, ':u' => $uid, ':n' => $name, ':r' => $role, ':d' => $dev, ':o' => $os, ':b' => $br, ':ua' => $cut($ua, 255), ':ip' => $cut($ip, 45),
        ':sc' => $cut($p['first']['scr'] ?? '', 20), ':e' => $cut($p['first']['url'] ?? '', 500), ':ref' => $cut($p['first']['ref'] ?? '', 500),
        ':t' => $now, ':t2' => $now, ':st' => 'active', ':t3' => $now]);
    $s = hm_one('SELECT id, user_id, state FROM cdb_hm_sessions WHERE sid = :s', [':s' => $sid]);
    if (!$s) $out(500, 'Could not start');
} elseif ($uid && (int) $s->user_id !== $uid) { // signed in (or switched account) during the visit
    hm_exec('UPDATE cdb_hm_sessions SET user_id = :u, user_name = :n, role = :r WHERE id = :id', [':u' => $uid, ':n' => $name, ':r' => $role, ':id' => (int) $s->id]);
}
$sessionId = (int) $s->id;

// ---------- the page ----------
$pv = hm_one('SELECT id, rec_seq FROM cdb_hm_pageviews WHERE pvid = :p', [':p' => $pvid]);
if (!$pv) {
    $f = (array) ($p['first'] ?? []);
    $url = $cut($f['url'] ?? '', 500);
    $path = $cut(strtok((string) (parse_url($url, PHP_URL_PATH) ?: '/'), '?'), 190);
    $path = preg_replace('#^.*/apps/(customer|rider|staff)/app\.php/#', '/', $path); // the installed app's address = the same page
    $path = '/' . ltrim(basename($path) ?: 'index.php', '/');
    $vw = (int) ($f['vw'] ?? 0);
    hm_exec('INSERT IGNORE INTO cdb_hm_pageviews (session_id, pvid, url, path, title, vw, vh, dw, dh, device, started_at, last_at)
        VALUES (:s, :p, :u, :pa, :ti, :vw, :vh, :dw, :dh, :de, :t, :t2)', [
        ':s' => $sessionId, ':p' => $pvid, ':u' => $url, ':pa' => $path, ':ti' => $cut($f['title'] ?? '', 255),
        ':vw' => $vw, ':vh' => (int) ($f['vh'] ?? 0), ':dw' => (int) ($f['dw'] ?? 0), ':dh' => (int) ($f['dh'] ?? 0),
        ':de' => $vw && $vw < 640 ? 'phone' : ($vw && $vw < 1024 ? 'tablet' : 'desktop'), ':t' => $now, ':t2' => $now]);
    $pv = hm_one('SELECT id, rec_seq FROM cdb_hm_pageviews WHERE pvid = :p', [':p' => $pvid]);
    if (!$pv) $out(500, 'Could not open page');
    hm_exec('UPDATE cdb_hm_sessions SET pages = pages + 1, exit_url = :u WHERE id = :id', [':u' => $url, ':id' => $sessionId]);
}
$pageviewId = (int) $pv->id;

// ---------- what they did ----------
$clicks = 0;
$types = ['view', 'click', 'tap', 'rage', 'dead', 'input', 'change', 'submit', 'scroll', 'idle', 'active', 'hidden', 'visible', 'leave', 'copy', 'error', 'resize', 'nav', 'select'];
foreach (array_slice((array) ($p['ev'] ?? []), 0, 300) as $e) {
    if (!is_array($e) || !in_array($e['type'] ?? '', $types, true)) continue;
    $t = (int) ($e['t'] ?? 0);
    if ($t < 1500000000000 || $t > (time() + 600) * 1000) $t = (int) round(microtime(true) * 1000);
    if (in_array($e['type'], ['click', 'tap', 'rage', 'dead'], true)) $clicks++;
    $num = fn($k) => isset($e[$k]) && is_numeric($e[$k]) ? (int) $e[$k] : null;
    hm_exec('INSERT INTO cdb_hm_events (session_id, pageview_id, at, t_ms, type, label, target, x, y, px, py, vw, dh)
        VALUES (:s, :p, :at, :tm, :ty, :l, :tg, :x, :y, :px, :py, :vw, :dh)', [
        ':s' => $sessionId, ':p' => $pageviewId, ':at' => hm_now($t), ':tm' => max(0, (int) ($e['ms'] ?? 0)), ':ty' => $e['type'],
        ':l' => $cut($e['label'] ?? '', 255), ':tg' => $cut($e['target'] ?? '', 255),
        ':x' => $num('x'), ':y' => $num('y'), ':px' => $num('px'), ':py' => $num('py'), ':vw' => $num('vw'), ':dh' => $num('dh')]);
}

// ---------- the recording of the real page ----------
$rr = $p['rr'] ?? null;
$seq = (int) ($p['seq'] ?? 0);
if (is_array($rr) && $rr) {
    $json = json_encode($rr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $full = 0; foreach ($rr as $ev) if ((int) ($ev['type'] ?? 0) === 2) { $full = 1; break; }
    $blob = base64_encode(gzencode($json, 6));
    hm_exec('INSERT IGNORE INTO cdb_hm_recordings (pageview_id, seq, has_full, events_n, data, created_at) VALUES (:p, :q, :f, :n, :d, :t)',
        [':p' => $pageviewId, ':q' => $seq, ':f' => $full, ':n' => count($rr), ':d' => $blob, ':t' => $now]);
    hm_exec('UPDATE cdb_hm_pageviews SET rec_seq = GREATEST(rec_seq, :q), rec_bytes = rec_bytes + :b WHERE id = :id', [':q' => $seq, ':b' => strlen($blob), ':id' => $pageviewId]);
}

// ---------- times and state ----------
$st = (array) ($p['st'] ?? []);
$state = in_array($st['state'] ?? '', ['active', 'idle', 'hidden'], true) ? $st['state'] : 'active';
$bye = !empty($p['bye']);
hm_exec('UPDATE cdb_hm_pageviews SET last_at = :t, active_ms = GREATEST(active_ms, :a), idle_ms = GREATEST(idle_ms, :i), hidden_ms = GREATEST(hidden_ms, :h),
        scroll_pct = GREATEST(scroll_pct, :sc), dh = GREATEST(COALESCE(dh, 0), :dh), clicks = clicks + :c' . ($bye ? ', ended_at = :t2' : '') . ' WHERE id = :id',
    [':t' => $now, ':a' => max(0, (int) ($st['active_ms'] ?? 0)), ':i' => max(0, (int) ($st['idle_ms'] ?? 0)), ':h' => max(0, (int) ($st['hidden_ms'] ?? 0)),
        ':sc' => min(100, max(0, (int) ($st['scroll'] ?? 0))), ':dh' => max(0, (int) ($st['dh'] ?? 0)), ':c' => $clicks, ':id' => $pageviewId] + ($bye ? [':t2' => $now] : []));
$tot = hm_one('SELECT COALESCE(SUM(active_ms),0) a, COALESCE(SUM(idle_ms),0) i, COALESCE(SUM(hidden_ms),0) h FROM cdb_hm_pageviews WHERE session_id = :s', [':s' => $sessionId]);
hm_exec('UPDATE cdb_hm_sessions SET last_seen_at = :t, ended_at = NULL, end_reason = :er, state_at = IF(state <> :st2 OR state_at IS NULL, :t2, state_at), state = :st,
        cur_pv = :pv, cur_title = :ti, clicks = clicks + :c, active_ms = :a, idle_ms = :i, hidden_ms = :h WHERE id = :id', [
    ':t' => $now, ':er' => $bye ? 'left' : null, ':st' => $bye ? 'gone' : $state, ':st2' => $bye ? 'gone' : $state, ':t2' => $now, ':pv' => $pageviewId,
    ':ti' => $cut($st['title'] ?? ($p['first']['title'] ?? ''), 255) ?: null, ':c' => $clicks,
    ':a' => (int) $tot->a, ':i' => (int) $tot->i, ':h' => (int) $tot->h, ':id' => $sessionId]);
if ($bye) hm_exec("UPDATE cdb_hm_sessions SET ended_at = :t WHERE id = :id", [':t' => $now, ':id' => $sessionId]);
if (mt_rand(1, 200) === 1) { hm_closeStale(); hm_cleanup(); }
echo json_encode(['ok' => true, 'rec' => !$bye && hm_watched($sessionId) ? 1 : 0]);
