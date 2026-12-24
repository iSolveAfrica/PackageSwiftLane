<?php
/**
 * Activity monitor console data (monitor.php, dataJs/sl/hm_monitor.js). GET only, view_system_logs.
 *   action=overview                     figures for the header
 *   action=live                         everyone on the platform now (last 45 s)
 *   action=sessions  role q day user pg past visits
 *   action=session   id                 one visit: pages and every action with times
 *   action=rec       pv after           the page recording (rrweb events) from chunk "after" on
 *   action=pages     role device days|from,to user   pages with views and clicks (heatmap picker)
 *   action=heat      path device role days|from,to user   click points, most clicked, scroll reach, base recording
 *   action=person    user days|from,to  one person over a period: totals, day by day, pages, actions, devices
 * A period is days (1-180) or from / to (Y-m-d, site time); user limits everything to one person.
 * Times are UTC ("Z"); the browser shows them in local time.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/heatmap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$user = new User();
$reply = function (array $b, int $code = 200) { http_response_code($code); echo json_encode($b, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; };
if (!$user->cdp_loginCheck()) $reply(['ok' => false, 'error' => 'Sign in again.'], 401);
if (!$user->cdp_hasPermission('view_system_logs')) $reply(['ok' => false, 'error' => 'You do not have access to the activity monitor.'], 403);
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
if (!hm_ensure()) $reply(['ok' => false, 'error' => 'The monitor tables could not be created. The database user needs the CREATE privilege once.']);
$a = (string) ($_GET['action'] ?? 'overview');
$z = fn($t) => $t ? str_replace(' ', 'T', (string) $t) . 'Z' : null;
$liveCut = gmdate('Y-m-d H:i:s', time() - HM_LIVE_SECONDS);
$roles = ['customer', 'staff', 'rider', 'visitor'];
$sessionRow = function ($s) use ($z, $liveCut) {
    $live = $s->ended_at === null && (string) $s->last_seen_at >= $liveCut;
    return [
        'id' => (int) $s->id, 'name' => (string) ($s->user_name ?: ($s->role === 'visitor' ? 'Visitor (not signed in)' : 'User #' . (int) $s->user_id)), 'user_id' => (int) $s->user_id,
        'role' => (string) $s->role, 'device' => (string) $s->device, 'os' => (string) $s->os, 'browser' => (string) $s->browser, 'ip' => (string) $s->ip, 'screen' => (string) $s->screen,
        'started' => $z($s->started_at), 'last_seen' => $z($s->last_seen_at), 'ended' => $live ? null : $z($s->ended_at ?: $s->last_seen_at),
        'end_reason' => $live ? '' : (string) ($s->end_reason ?: 'left'), 'live' => $live, 'state' => $live ? (string) $s->state : 'gone', 'state_at' => $z($s->state_at),
        'page' => (string) ($s->cur_title ?? ''), 'path' => (string) ($s->cur_path ?? ''), 'pages' => (int) $s->pages, 'clicks' => (int) $s->clicks,
        'active_ms' => (int) $s->active_ms, 'idle_ms' => (int) $s->idle_ms, 'hidden_ms' => (int) $s->hidden_ms, 'entry' => (string) $s->entry_url, 'referrer' => (string) $s->referrer,
        'last_action' => (string) ($s->last_action ?? ''), 'last_action_at' => $z($s->last_action_at ?? null),
    ];
};
$sel = "SELECT s.*, p.path AS cur_path,
        (SELECT e.label FROM cdb_hm_events e WHERE e.session_id = s.id AND e.type NOT IN ('scroll','resize') ORDER BY e.id DESC LIMIT 1) AS last_action,
        (SELECT e.at FROM cdb_hm_events e WHERE e.session_id = s.id AND e.type NOT IN ('scroll','resize') ORDER BY e.id DESC LIMIT 1) AS last_action_at
    FROM cdb_hm_sessions s LEFT JOIN cdb_hm_pageviews p ON p.id = s.cur_pv";

switch ($a) {
    case 'overview':
        $day = gmdate('Y-m-d 00:00:00', time() - 0);
        $live = hm_q("SELECT role, state, COUNT(*) n FROM cdb_hm_sessions WHERE ended_at IS NULL AND last_seen_at >= :c GROUP BY role, state", [':c' => $liveCut]);
        $now = ['all' => 0, 'active' => 0, 'idle' => 0, 'hidden' => 0] + array_fill_keys($roles, 0);
        foreach ($live as $r) { $now['all'] += $r->n; $now[$r->role] = ($now[$r->role] ?? 0) + $r->n; $now[$r->state] = ($now[$r->state] ?? 0) + $r->n; }
        $t = hm_one("SELECT COUNT(*) n, COUNT(DISTINCT visitor) v, COALESCE(SUM(clicks),0) c, COALESCE(AVG(active_ms),0) a, COALESCE(SUM(pages),0) p FROM cdb_hm_sessions WHERE started_at >= :d", [':d' => $day]);
        $byRole = [];
        foreach (hm_q("SELECT role, COUNT(*) n FROM cdb_hm_sessions WHERE started_at >= :d GROUP BY role", [':d' => $day]) as $r) $byRole[$r->role] = (int) $r->n;
        $hours = array_fill(0, 24, 0);
        foreach (hm_q("SELECT HOUR(started_at) h, COUNT(*) n FROM cdb_hm_sessions WHERE started_at >= :d GROUP BY HOUR(started_at)", [':d' => gmdate('Y-m-d H:i:s', time() - 86400)]) as $r) $hours[(int) $r->h] = (int) $r->n;
        $reply(['ok' => true, 'now' => $now, 'today' => ['sessions' => (int) $t->n, 'people' => (int) $t->v, 'clicks' => (int) $t->c, 'pages' => (int) $t->p, 'avg_active' => hm_dur($t->a), 'by_role' => $byRole], 'hours_utc' => $hours, 'retention_days' => HM_RETENTION_DAYS]);

    case 'live':
        $rows = hm_q("$sel WHERE s.ended_at IS NULL AND s.last_seen_at >= :c ORDER BY FIELD(s.role,'staff','customer','rider','visitor'), s.started_at LIMIT 300", [':c' => $liveCut]);
        $reply(['ok' => true, 'rows' => array_map($sessionRow, $rows), 'server' => $z(gmdate('Y-m-d H:i:s'))]);

    case 'sessions':
        $w = '1=1'; $b = [];
        $role = (string) ($_GET['role'] ?? '');
        if (in_array($role, $roles, true)) { $w .= ' AND s.role = :r'; $b[':r'] = $role; }
        if (($u = (int) ($_GET['user'] ?? 0)) > 0) { $w .= ' AND s.user_id = :u'; $b[':u'] = $u; }
        if (($q = trim((string) ($_GET['q'] ?? ''))) !== '') { $w .= ' AND (s.user_name LIKE :q OR s.ip LIKE :q OR s.entry_url LIKE :q OR s.exit_url LIKE :q)'; $b[':q'] = '%' . $q . '%'; }
        if (!empty($_GET['from']) || !empty($_GET['days'])) { [$pf, $pt] = hm_period($_GET); $w .= ' AND s.started_at >= :pf AND s.started_at <= :pt'; $b[':pf'] = $pf; $b[':pt'] = $pt; }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['day'] ?? ''))) { $w .= ' AND s.started_at >= :d1 AND s.started_at < :d2'; $b[':d1'] = $_GET['day'] . ' 00:00:00'; $b[':d2'] = gmdate('Y-m-d', strtotime($_GET['day'] . ' +1 day')) . ' 00:00:00'; }
        $pg = max(1, (int) ($_GET['pg'] ?? 1)); $per = 40;
        $n = (int) (hm_one("SELECT COUNT(*) n FROM cdb_hm_sessions s WHERE $w", $b)->n ?? 0);
        $rows = hm_q("$sel WHERE $w ORDER BY s.last_seen_at DESC LIMIT " . (($pg - 1) * $per) . ", $per", $b);
        $reply(['ok' => true, 'rows' => array_map($sessionRow, $rows), 'total' => $n, 'pg' => $pg, 'per' => $per]);

    case 'session':
        $s = hm_one("$sel WHERE s.id = :id", [':id' => (int) ($_GET['id'] ?? 0)]);
        if (!$s) $reply(['ok' => false, 'error' => 'That visit is not on record (visits are kept ' . HM_RETENTION_DAYS . ' days).'], 404);
        // a visit still going on is recorded while it is watched, also outside the recorded share (hm_collect.php tells the tab)
        if ($s->ended_at === null && (string) $s->last_seen_at >= $liveCut) hm_exec('UPDATE cdb_hm_sessions SET watch_at = :t WHERE id = :i', [':t' => hm_now(), ':i' => (int) $s->id]);
        $pvs = array_map(fn($p) => ['id' => (int) $p->id, 'url' => (string) $p->url, 'path' => (string) $p->path, 'title' => (string) $p->title, 'vw' => (int) $p->vw, 'vh' => (int) $p->vh, 'dh' => (int) $p->dh, 'device' => (string) $p->device,
            'started' => $z($p->started_at), 'last' => $z($p->last_at), 'ended' => $z($p->ended_at), 'active_ms' => (int) $p->active_ms, 'idle_ms' => (int) $p->idle_ms, 'hidden_ms' => (int) $p->hidden_ms,
            'scroll' => (int) $p->scroll_pct, 'clicks' => (int) $p->clicks, 'rec' => (int) $p->rec_seq, 'rec_kb' => (int) round($p->rec_bytes / 1024)],
            hm_q('SELECT * FROM cdb_hm_pageviews WHERE session_id = :s ORDER BY id', [':s' => (int) $s->id]));
        $ev = array_map(fn($e) => ['id' => (int) $e->id, 'pv' => (int) $e->pageview_id, 'at' => str_replace(' ', 'T', (string) $e->at) . 'Z', 'ms' => (int) $e->t_ms, 'type' => (string) $e->type, 'label' => (string) $e->label, 'target' => (string) $e->target, 'x' => $e->x === null ? null : (int) $e->x, 'y' => $e->y === null ? null : (int) $e->y],
            hm_q('SELECT * FROM cdb_hm_events WHERE session_id = :s ORDER BY at, id LIMIT 5000', [':s' => (int) $s->id]));
        $other = (int) $s->user_id ? (int) (hm_one('SELECT COUNT(*) n FROM cdb_hm_sessions WHERE user_id = :u', [':u' => (int) $s->user_id])->n ?? 0) : (int) (hm_one('SELECT COUNT(*) n FROM cdb_hm_sessions WHERE visitor = :v', [':v' => (string) $s->visitor])->n ?? 0);
        $reply(['ok' => true, 'session' => $sessionRow($s) + ['ua' => (string) $s->ua, 'visits' => $other], 'pages' => $pvs, 'events' => $ev]);

    case 'rec':
        $pv = (int) ($_GET['pv'] ?? 0); $after = (int) ($_GET['after'] ?? 0);
        $out = []; $max = $after;
        foreach (hm_q('SELECT seq, data FROM cdb_hm_recordings WHERE pageview_id = :p AND seq > :a ORDER BY seq LIMIT 400', [':p' => $pv, ':a' => $after]) as $c) {
            $j = json_decode((string) @gzdecode(base64_decode((string) $c->data)), true);
            if (is_array($j)) foreach ($j as $e) $out[] = $e;
            $max = max($max, (int) $c->seq);
        }
        $p = hm_one('SELECT p.last_at, p.ended_at, s.last_seen_at, s.ended_at AS s_end, s.cur_pv FROM cdb_hm_pageviews p INNER JOIN cdb_hm_sessions s ON s.id = p.session_id WHERE p.id = :p', [':p' => $pv]);
        $live = $p && $p->s_end === null && (string) $p->last_seen_at >= $liveCut && (int) $p->cur_pv === $pv;
        $reply(['ok' => true, 'events' => $out, 'seq' => $max, 'live' => $live, 'next_pv' => $p && !$live && (int) $p->cur_pv !== $pv ? (int) $p->cur_pv : 0]);

    case 'pages':
        [$pf, $pt] = hm_period($_GET);
        $w = 'p.started_at >= :d AND p.started_at <= :d2'; $b = [':d' => $pf, ':d2' => $pt];
        if (($u = (int) ($_GET['user'] ?? 0)) > 0) { $w .= ' AND s.user_id = :uid'; $b[':uid'] = $u; }
        $role = (string) ($_GET['role'] ?? '');
        if (in_array($role, $roles, true)) { $w .= ' AND s.role = :r'; $b[':r'] = $role; }
        if (in_array($_GET['device'] ?? '', ['desktop', 'tablet', 'phone'], true)) { $w .= ' AND p.device = :dv'; $b[':dv'] = $_GET['device']; }
        $rows = hm_q("SELECT p.path, MAX(p.title) title, COUNT(*) views, COUNT(DISTINCT p.session_id) visits, COALESCE(SUM(p.clicks),0) clicks, COALESCE(AVG(p.active_ms),0) act, COALESCE(AVG(p.scroll_pct),0) sc
            FROM cdb_hm_pageviews p INNER JOIN cdb_hm_sessions s ON s.id = p.session_id WHERE $w GROUP BY p.path ORDER BY views DESC LIMIT 200", $b);
        $reply(['ok' => true, 'rows' => array_map(fn($r) => ['path' => (string) $r->path, 'title' => (string) $r->title, 'views' => (int) $r->views, 'visits' => (int) $r->visits, 'clicks' => (int) $r->clicks, 'avg_active' => hm_dur($r->act), 'scroll' => (int) round($r->sc)], $rows)]);

    case 'heat':
        [$pf, $pt] = hm_period($_GET);
        $path = mb_substr((string) ($_GET['path'] ?? ''), 0, 190);
        $device = in_array($_GET['device'] ?? '', ['desktop', 'tablet', 'phone'], true) ? $_GET['device'] : 'desktop';
        $w = 'p.path = :pa AND p.device = :dv AND p.started_at >= :d AND p.started_at <= :d2'; $b = [':pa' => $path, ':dv' => $device, ':d' => $pf, ':d2' => $pt];
        if (($u = (int) ($_GET['user'] ?? 0)) > 0) { $w .= ' AND s.user_id = :uid'; $b[':uid'] = $u; }
        $role = (string) ($_GET['role'] ?? '');
        if (in_array($role, $roles, true)) { $w .= ' AND s.role = :r'; $b[':r'] = $role; }
        // the page to draw on: the latest visit of this page and screen size with a full recording
        $base = hm_one("SELECT p.id, p.vw, p.dh, p.started_at, p.title FROM cdb_hm_pageviews p INNER JOIN cdb_hm_sessions s ON s.id = p.session_id
            WHERE $w AND EXISTS (SELECT 1 FROM cdb_hm_recordings r WHERE r.pageview_id = p.id AND r.has_full = 1) ORDER BY p.id DESC LIMIT 1", $b);
        $pts = [];
        foreach (hm_q("SELECT e.x, e.y, e.vw, e.type FROM cdb_hm_events e INNER JOIN cdb_hm_pageviews p ON p.id = e.pageview_id INNER JOIN cdb_hm_sessions s ON s.id = p.session_id
                WHERE $w AND e.type IN ('click','tap','rage','dead') AND e.x IS NOT NULL ORDER BY e.id DESC LIMIT 20000", $b) as $e) {
            $pts[] = [(int) $e->x, (int) $e->y, (int) $e->vw, $e->type === 'rage' ? 2 : ($e->type === 'dead' ? 1 : 0)];
        }
        $top = array_map(fn($r) => ['label' => (string) $r->label, 'n' => (int) $r->n, 'people' => (int) $r->people], hm_q("SELECT e.label, COUNT(*) n, COUNT(DISTINCT e.session_id) people FROM cdb_hm_events e INNER JOIN cdb_hm_pageviews p ON p.id = e.pageview_id INNER JOIN cdb_hm_sessions s ON s.id = p.session_id
            WHERE $w AND e.type IN ('click','tap','rage','dead') GROUP BY e.label ORDER BY n DESC LIMIT 25", $b));
        $sc = hm_one("SELECT COUNT(*) n, SUM(p.scroll_pct >= 25) s25, SUM(p.scroll_pct >= 50) s50, SUM(p.scroll_pct >= 75) s75, SUM(p.scroll_pct >= 100) s100, COALESCE(AVG(p.active_ms),0) act
            FROM cdb_hm_pageviews p INNER JOIN cdb_hm_sessions s ON s.id = p.session_id WHERE $w", $b);
        $n = max(1, (int) $sc->n);
        $reply(['ok' => true, 'base' => $base ? ['pv' => (int) $base->id, 'vw' => (int) $base->vw, 'dh' => (int) $base->dh, 'at' => $z($base->started_at), 'title' => (string) $base->title] : null,
            'points' => $pts, 'top' => $top, 'views' => (int) $sc->n, 'avg_active' => hm_dur($sc->act),
            'scroll' => ['25' => round(100 * $sc->s25 / $n), '50' => round(100 * $sc->s50 / $n), '75' => round(100 * $sc->s75 / $n), '100' => round(100 * $sc->s100 / $n)]]);

    case 'person':
        $u = (int) ($_GET['user'] ?? 0);
        if ($u <= 0) $reply(['ok' => false, 'error' => 'No person chosen.'], 400);
        [$pf, $pt, $label] = hm_period($_GET);
        $b = [':u' => $u, ':f' => $pf, ':t' => $pt];
        $w = 's.user_id = :u AND s.started_at >= :f AND s.started_at <= :t';
        $tot = hm_one("SELECT COUNT(*) visits, COALESCE(SUM(s.pages),0) pages, COALESCE(SUM(s.clicks),0) clicks, COALESCE(SUM(s.active_ms),0) act, COALESCE(SUM(s.idle_ms),0) idl,
            COALESCE(SUM(s.hidden_ms),0) hid, MIN(s.started_at) first, MAX(s.last_seen_at) last, COUNT(DISTINCT DATE(s.started_at)) days_on FROM cdb_hm_sessions s WHERE $w", $b);
        $liveNow = hm_one("SELECT s.id, s.state, s.cur_title FROM cdb_hm_sessions s WHERE s.user_id = :u AND s.ended_at IS NULL AND s.last_seen_at >= :c ORDER BY s.id DESC LIMIT 1", [':u' => $u, ':c' => $liveCut]);
        // day by day in the site's time
        $off = (new DateTime('now', new DateTimeZone(date_default_timezone_get())))->getOffset();
        $sign = $off < 0 ? '-' : '+'; $tzs = sprintf('%s%02d:%02d', $sign, intdiv(abs($off), 3600), intdiv(abs($off) % 3600, 60));
        $days = [];
        foreach (hm_q("SELECT DATE(CONVERT_TZ(s.started_at, '+00:00', :tz)) d, COUNT(*) visits, SUM(s.active_ms) act, SUM(s.idle_ms + s.hidden_ms) away, SUM(s.clicks) clicks, SUM(s.pages) pages,
                MIN(s.started_at) first, MAX(COALESCE(s.ended_at, s.last_seen_at)) last FROM cdb_hm_sessions s WHERE $w GROUP BY d ORDER BY d", $b + [':tz' => $tzs]) as $r) {
            $days[] = ['day' => (string) $r->d, 'visits' => (int) $r->visits, 'active_min' => round($r->act / 60000, 1), 'away_min' => round($r->away / 60000, 1), 'clicks' => (int) $r->clicks, 'pages' => (int) $r->pages, 'first' => $z($r->first), 'last' => $z($r->last)];
        }
        $hours = array_fill(0, 24, 0);
        foreach (hm_q("SELECT HOUR(CONVERT_TZ(e.at, '+00:00', :tz)) h, COUNT(*) n FROM cdb_hm_events e INNER JOIN cdb_hm_sessions s ON s.id = e.session_id WHERE $w AND e.type IN ('click','tap','rage','dead','input','submit','change') GROUP BY h", $b + [':tz' => $tzs]) as $r) $hours[(int) $r->h] = (int) $r->n;
        $pages = array_map(fn($r) => ['path' => (string) $r->path, 'title' => (string) $r->title, 'device' => (string) $r->device, 'views' => (int) $r->views, 'clicks' => (int) $r->clicks, 'active' => hm_dur($r->act), 'scroll' => (int) round($r->sc)],
            hm_q("SELECT p.path, MAX(p.title) title, p.device, COUNT(*) views, COALESCE(SUM(p.clicks),0) clicks, COALESCE(SUM(p.active_ms),0) act, AVG(p.scroll_pct) sc FROM cdb_hm_pageviews p INNER JOIN cdb_hm_sessions s ON s.id = p.session_id
                WHERE $w GROUP BY p.path, p.device ORDER BY views DESC LIMIT 40", $b));
        $actions = array_map(fn($r) => ['label' => (string) $r->label, 'type' => (string) $r->type, 'n' => (int) $r->n, 'last' => $z($r->last)],
            hm_q("SELECT e.label, MAX(e.type) type, COUNT(*) n, MAX(e.at) last FROM cdb_hm_events e INNER JOIN cdb_hm_sessions s ON s.id = e.session_id
                WHERE $w AND e.type IN ('click','tap','rage','dead','submit','change') GROUP BY e.label ORDER BY n DESC LIMIT 25", $b));
        $flags = hm_one("SELECT SUM(e.type = 'rage') rage, SUM(e.type = 'dead') dead, SUM(e.type = 'error') errs FROM cdb_hm_events e INNER JOIN cdb_hm_sessions s ON s.id = e.session_id WHERE $w", $b);
        $devices = array_map(fn($r) => ['device' => (string) $r->device, 'os' => (string) $r->os, 'browser' => (string) $r->browser, 'visits' => (int) $r->n, 'last' => $z($r->last), 'ip' => (string) $r->ip],
            hm_q("SELECT s.device, s.os, s.browser, MAX(s.ip) ip, COUNT(*) n, MAX(s.last_seen_at) last FROM cdb_hm_sessions s WHERE $w GROUP BY s.device, s.os, s.browser ORDER BY n DESC LIMIT 8", $b));
        $name = hm_one('SELECT user_name, role FROM cdb_hm_sessions WHERE user_id = :u ORDER BY id DESC LIMIT 1', [':u' => $u]);
        $reply(['ok' => true, 'period' => $label, 'from' => $z($pf), 'to' => $z($pt), 'name' => $name->user_name ?? '', 'role' => $name->role ?? '',
            'live' => $liveNow ? ['id' => (int) $liveNow->id, 'state' => (string) $liveNow->state, 'page' => (string) $liveNow->cur_title] : null,
            'totals' => ['visits' => (int) $tot->visits, 'days_on' => (int) $tot->days_on, 'pages' => (int) $tot->pages, 'clicks' => (int) $tot->clicks, 'active' => hm_dur($tot->act), 'idle' => hm_dur($tot->idl), 'away' => hm_dur($tot->hid),
                'active_ms' => (int) $tot->act, 'idle_ms' => (int) $tot->idl, 'hidden_ms' => (int) $tot->hid, 'first' => $z($tot->first), 'last' => $z($tot->last),
                'rage' => (int) ($flags->rage ?? 0), 'dead' => (int) ($flags->dead ?? 0), 'errors' => (int) ($flags->errs ?? 0)],
            'days' => $days, 'hours' => $hours, 'pages' => $pages, 'actions' => $actions, 'devices' => $devices]);
}
$reply(['ok' => false, 'error' => 'Unknown action'], 400);
