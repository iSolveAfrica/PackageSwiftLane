<?php
/**
 * Activity monitor: who is on the platform (customers, staff, riders and signed-out visitors), every page they
 * open, every click / tap / scroll / form step with readable wording and times, when they arrive, go idle, hide
 * the tab and leave, and a recording of the real page (rrweb DOM recording, replayed with the site's own HTML
 * and CSS: not a screenshot and not an imitation).
 *
 *   Tracker  views/sl/inc/hm_tracker.php + dataJs/sl/hm_tracker.js   (every page)
 *   Intake   ajax/sl/hm_collect.php                                    (sendBeacon / fetch)
 *   Console  monitor.php (views/sl/pages/Monitor.php) + ajax/sl/hm_admin.php + dataJs/sl/hm_monitor.js
 *
 * Privacy: every input value is masked in the recordings (passwords, card numbers, OTP codes, everything typed);
 * elements with class "hm-block" are not recorded at all; recordings are kept HM_RETENTION_DAYS days.
 * Only people with the view_system_logs permission open the console.
 *
 * Weight: actions (clicks, taps, forms) are kept for everyone; the page itself is recorded for a share of the visits
 * (cdb_sl_settings hm_sample_rate, HM_SAMPLE_RATE when unset), and for any visit somebody is watching live.
 */
const HM_RETENTION_DAYS = 180; // six months: a person's activity can be reviewed over any period up to this
const HM_LIVE_SECONDS = 45;      // a tab that sent nothing for this long is no longer "on the site"
const HM_SAMPLE_RATE = 10;       // percent of visits whose pages are recorded, until an administrator picks another share
const HM_WATCH_SECONDS = 30;     // a live visit opened in the console is recorded until this long after the last look
const HM_IDLE_SECONDS = 60;      // no mouse, key, touch or scroll for this long: idle

function hm_db()
{
    return new Conexion();
}

function hm_q(string $sql, array $bind = []): array
{
    $db = hm_db();
    $db->cdp_query($sql);
    foreach ($bind as $k => $v) $db->bind($k, $v);
    $db->cdp_execute();
    $r = $db->cdp_registros();
    return is_array($r) ? $r : [];
}

function hm_one(string $sql, array $bind = [])
{
    $r = hm_q($sql, $bind);
    return $r[0] ?? null;
}

function hm_exec(string $sql, array $bind = []): int
{
    $db = hm_db();
    $db->cdp_query($sql);
    foreach ($bind as $k => $v) $db->bind($k, $v);
    $db->cdp_execute();
    return (int) $db->dbh->lastInsertId();
}

/** The monitor's switches: on (hm_enabled) and rate, the share of visits whose pages are recorded (0-100). */
function hm_settings(): array
{
    $s = ['hm_enabled' => '1', 'hm_sample_rate' => (string) HM_SAMPLE_RATE];
    foreach (hm_q("SELECT setting_key k, setting_value v FROM cdb_sl_settings WHERE setting_key IN ('hm_enabled', 'hm_sample_rate')") as $r) $s[$r->k] = (string) $r->v;
    return ['on' => $s['hm_enabled'] !== '0', 'rate' => is_numeric($s['hm_sample_rate']) ? max(0, min(100, (int) $s['hm_sample_rate'])) : HM_SAMPLE_RATE];
}

/** Is somebody looking at this visit in the console right now? */
function hm_watched(int $sessionId): bool
{
    return (bool) hm_one('SELECT id FROM cdb_hm_sessions WHERE id = :i AND watch_at >= :c', [':i' => $sessionId, ':c' => gmdate('Y-m-d H:i:s', time() - HM_WATCH_SECONDS)]);
}

/** Creates the four tables when they are missing. */
function hm_ensure(): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        if (count(hm_q("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('cdb_hm_sessions', 'cdb_hm_pageviews', 'cdb_hm_events', 'cdb_hm_recordings')")) === 4) return $ok = true;
        $t = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        foreach ([
            // one browser tab visit: from the first page to the last heartbeat
            "CREATE TABLE IF NOT EXISTS cdb_hm_sessions (
                id INT NOT NULL AUTO_INCREMENT, sid CHAR(32) NOT NULL, visitor CHAR(32) NOT NULL,
                user_id INT NULL, user_name VARCHAR(190) NULL, role VARCHAR(12) NOT NULL DEFAULT 'visitor',
                device VARCHAR(12) NULL, os VARCHAR(40) NULL, browser VARCHAR(40) NULL, ua VARCHAR(255) NULL, ip VARCHAR(45) NULL,
                screen VARCHAR(20) NULL, entry_url VARCHAR(500) NULL, exit_url VARCHAR(500) NULL, referrer VARCHAR(500) NULL,
                started_at DATETIME NOT NULL, last_seen_at DATETIME NOT NULL, ended_at DATETIME NULL, end_reason VARCHAR(20) NULL,
                state VARCHAR(10) NOT NULL DEFAULT 'active', state_at DATETIME NULL, watch_at DATETIME NULL, cur_pv INT NULL, cur_title VARCHAR(255) NULL,
                pages INT NOT NULL DEFAULT 0, clicks INT NOT NULL DEFAULT 0, active_ms BIGINT NOT NULL DEFAULT 0, idle_ms BIGINT NOT NULL DEFAULT 0, hidden_ms BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (id), UNIQUE KEY uq_sid (sid), KEY idx_seen (last_seen_at), KEY idx_user (user_id, started_at), KEY idx_role (role, started_at))$t",
            // one page opened in that tab
            "CREATE TABLE IF NOT EXISTS cdb_hm_pageviews (
                id INT NOT NULL AUTO_INCREMENT, session_id INT NOT NULL, pvid CHAR(32) NOT NULL,
                url VARCHAR(500) NOT NULL, path VARCHAR(190) NOT NULL, title VARCHAR(255) NULL,
                vw SMALLINT NULL, vh SMALLINT NULL, dw INT NULL, dh INT NULL, device VARCHAR(12) NULL,
                started_at DATETIME NOT NULL, last_at DATETIME NOT NULL, ended_at DATETIME NULL,
                active_ms BIGINT NOT NULL DEFAULT 0, idle_ms BIGINT NOT NULL DEFAULT 0, hidden_ms BIGINT NOT NULL DEFAULT 0,
                scroll_pct TINYINT NOT NULL DEFAULT 0, clicks INT NOT NULL DEFAULT 0, rec_seq INT NOT NULL DEFAULT 0, rec_bytes BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (id), UNIQUE KEY uq_pv (pvid), KEY idx_session (session_id, id), KEY idx_path (path, device, started_at))$t",
            // what they did, in words: clicks, taps, scrolls, form steps, idle, away, back, leave
            "CREATE TABLE IF NOT EXISTS cdb_hm_events (
                id BIGINT NOT NULL AUTO_INCREMENT, session_id INT NOT NULL, pageview_id INT NOT NULL,
                at DATETIME(3) NOT NULL, t_ms INT NOT NULL DEFAULT 0, type VARCHAR(16) NOT NULL,
                label VARCHAR(255) NULL, target VARCHAR(255) NULL, x INT NULL, y INT NULL, px SMALLINT NULL, py SMALLINT NULL, vw SMALLINT NULL, dh INT NULL,
                PRIMARY KEY (id), KEY idx_pv (pageview_id, id), KEY idx_session (session_id, id), KEY idx_type (type, at))$t",
            // the page recording, in the order it was sent (rrweb JSON, gzip-compressed then base64)
            "CREATE TABLE IF NOT EXISTS cdb_hm_recordings (
                id BIGINT NOT NULL AUTO_INCREMENT, pageview_id INT NOT NULL, seq INT NOT NULL, has_full TINYINT(1) NOT NULL DEFAULT 0,
                events_n INT NOT NULL DEFAULT 0, data LONGTEXT NOT NULL, created_at DATETIME NOT NULL,
                PRIMARY KEY (id), UNIQUE KEY uq_chunk (pageview_id, seq))$t",
        ] as $sql) {
            hm_exec($sql);
        }
        $ok = true;
    } catch (Throwable $e) {
        $ok = false;
    }
    return $ok;
}

/** Role of the signed-in person for grouping: customer | staff | rider | visitor (signed out). */
function hm_role(): string
{
    if (empty($_SESSION['userid'])) return 'visitor';
    if (!function_exists('sl_userIs')) require_once CDP_ROOT . '/helpers/sl_view.php';
    if (sl_userIs('client')) return 'customer';
    if (sl_userIs('driver')) return 'rider';
    return 'staff';
}

/** The token the tracker sends back (sendBeacon cannot set headers): ties the beacon to this PHP session. */
function hm_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) return '';
    if (empty($_SESSION['hm_key'])) $_SESSION['hm_key'] = bin2hex(random_bytes(16));
    return hash_hmac('sha256', session_id(), $_SESSION['hm_key']);
}

function hm_tokenOk(string $tok): bool
{
    return $tok !== '' && !empty($_SESSION['hm_key']) && hash_equals(hash_hmac('sha256', session_id(), $_SESSION['hm_key']), $tok);
}

function hm_now(int $ms = 0): string
{
    return $ms > 0 ? gmdate('Y-m-d H:i:s', intdiv($ms, 1000)) . '.' . str_pad((string) ($ms % 1000), 3, '0', STR_PAD_LEFT) : gmdate('Y-m-d H:i:s');
}

/** Old visits out (runs now and then from the intake). */
function hm_cleanup(): void
{
    $cut = gmdate('Y-m-d H:i:s', time() - HM_RETENTION_DAYS * 86400);
    $old = hm_q('SELECT id FROM cdb_hm_sessions WHERE last_seen_at < :c ORDER BY id LIMIT 300', [':c' => $cut]);
    if (!$old) return;
    $ids = implode(',', array_map(fn($r) => (int) $r->id, $old));
    hm_exec("DELETE r FROM cdb_hm_recordings r INNER JOIN cdb_hm_pageviews p ON p.id = r.pageview_id WHERE p.session_id IN ($ids)");
    hm_exec("DELETE FROM cdb_hm_events WHERE session_id IN ($ids)");
    hm_exec("DELETE FROM cdb_hm_pageviews WHERE session_id IN ($ids)");
    hm_exec("DELETE FROM cdb_hm_sessions WHERE id IN ($ids)");
}

/** Sessions that stopped sending are closed (left / closed the tab / lost connection). */
function hm_closeStale(): void
{
    hm_exec("UPDATE cdb_hm_sessions SET ended_at = last_seen_at, end_reason = COALESCE(end_reason, 'timeout'), state = 'gone'
        WHERE ended_at IS NULL AND last_seen_at < :c", [':c' => gmdate('Y-m-d H:i:s', time() - 30 * 60)]);
}

/**
 * The period asked for (GET from / to as Y-m-d in the site's time, or days): [startUtc, endUtc, label].
 * At most HM_RETENTION_DAYS back.
 */
function hm_period(array $g): array
{
    $tz = new DateTimeZone(date_default_timezone_get());
    $ok = fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v);
    if ($ok($g['from'] ?? null)) {
        $f = new DateTime($g['from'] . ' 00:00:00', $tz);
        $t = new DateTime(($ok($g['to'] ?? null) ? $g['to'] : date('Y-m-d')) . ' 23:59:59', $tz);
        if ($t < $f) [$f, $t] = [$t, $f];
        $label = $f->format('M j, Y') . ' – ' . $t->format('M j, Y');
    } else {
        $days = max(1, min(HM_RETENTION_DAYS, (int) ($g['days'] ?? 7)));
        $f = new DateTime('today', $tz); if ($days > 1) $f->modify('-' . ($days - 1) . ' days');
        $t = new DateTime('now', $tz);
        $label = $days === 1 ? 'Today' : 'Last ' . $days . ' days';
    }
    $min = new DateTime('-' . HM_RETENTION_DAYS . ' days', $tz);
    if ($f < $min) $f = $min;
    $f->setTimezone(new DateTimeZone('UTC')); $t->setTimezone(new DateTimeZone('UTC'));
    return [$f->format('Y-m-d H:i:s'), $t->format('Y-m-d H:i:s'), $label];
}

/** Human time span: 3 s, 4 min 10 s, 1 h 5 min. */
function hm_dur($ms): string
{
    $s = (int) round(((float) $ms) / 1000);
    if ($s < 60) return $s . ' s';
    if ($s < 3600) return intdiv($s, 60) . ' min' . ($s % 60 ? ' ' . ($s % 60) . ' s' : '');
    return intdiv($s, 3600) . ' h ' . intdiv($s % 3600, 60) . ' min';
}
