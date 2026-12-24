<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************

/**
 * Work sign-in and idle logout (HR & Payroll › Settings › Work sign-in & security).
 *
 *  - OFFICE GEOFENCE: after logging in, a staff member must "sign in for
 *    work" from within the radius (default 50 m) of an office they are
 *    assigned to (HR branch, or any branch they have access to in Staff &
 *    Branches). The browser's location is compared with the office
 *    coordinates on the server; until it passes, every page sends them to
 *    hr_signin.php and every AJAX call is refused.
 *  - IDLE LOGOUT: no keyboard / mouse / touch activity for N minutes (default
 *    10) ends the session. The page script (dataJs/hr_idle.js) warns first
 *    and logs out on time; the server enforces it as well, so closing the
 *    laptop lid or a background tab cannot keep a session open.
 *  - ATTENDANCE: each sign-in opens a work session (cdb_hr_attendance) and
 *    logout / idle logout closes it; the hours can flow into timesheets.
 *
 * NEVER AFFECTED: administrators and super administrators (role rank 3+,
 * which includes custom roles flagged admin), customers and — unless the
 * setting says otherwise — drivers / riders and partner agencies.
 *
 * Cost per request: one session read when the person is exempt; the
 * settings are cached in the session for a minute.
 */

if (!function_exists('hr_geoDistance')) {

    /** Great-circle distance in metres (haversine). Pure. */
    function hr_geoDistance($lat1, $lng1, $lat2, $lng2)
    {
        $r = 6371008.8;
        $p1 = deg2rad((float) $lat1);
        $p2 = deg2rad((float) $lat2);
        $dp = $p2 - $p1;
        $dl = deg2rad((float) $lng2 - (float) $lng1);
        $a = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($a)));
    }

    /**
     * Decide a sign-in. Pure (unit tested).
     * $offices: [['branch_id', 'name', 'lat', 'lng', 'radius_m'|null], ...]
     * $cfg: radius_m, max_accuracy_m, unassigned ('allow'|'block')
     * Returns ['ok', 'reason', 'branch_id', 'distance_m', 'office'].
     * A reading counts as inside when the office is within radius + the
     * reported accuracy (capped at the radius), so a good indoor GPS fix
     * at the edge of the building is not refused; readings worse than
     * max_accuracy_m are refused outright ("turn on precise location").
     */
    function hr_geoDecide(array $offices, $lat, $lng, $accuracy, array $cfg)
    {
        if (!$offices) {
            return ['ok' => ($cfg['unassigned'] ?? 'allow') === 'allow', 'reason' => 'no_office', 'branch_id' => null, 'distance_m' => null, 'office' => null];
        }
        if ($lat === null || $lng === null || $lat === '' || $lng === '' || !is_numeric($lat) || !is_numeric($lng) || abs($lat) > 90 || abs($lng) > 180) {
            return ['ok' => false, 'reason' => 'no_location', 'branch_id' => null, 'distance_m' => null, 'office' => null];
        }
        $acc = max(0, (int) round((float) $accuracy));
        if ((int) ($cfg['max_accuracy_m'] ?? 100) > 0 && $acc > (int) $cfg['max_accuracy_m']) {
            return ['ok' => false, 'reason' => 'low_accuracy', 'branch_id' => null, 'distance_m' => null, 'office' => null, 'accuracy_m' => $acc];
        }
        $best = null;
        foreach ($offices as $o) {
            $d = hr_geoDistance($lat, $lng, $o['lat'], $o['lng']);
            $radius = (int) ($o['radius_m'] ?: ($cfg['radius_m'] ?? 50));
            $slack = min($acc, $radius);
            $inside = $d <= $radius + $slack;
            if ($best === null || ($inside && !$best['inside']) || ($inside === $best['inside'] && $d < $best['d'])) {
                $best = ['inside' => $inside, 'd' => $d, 'o' => $o, 'radius' => $radius];
            }
        }
        return ['ok' => $best['inside'], 'reason' => $best['inside'] ? 'inside' : 'outside', 'branch_id' => (int) $best['o']['branch_id'],
            'distance_m' => (int) round($best['d']), 'office' => $best['o']['name'] ?? '', 'radius_m' => $best['radius']];
    }

    /** Who the rules apply to. Pure. rank: 4 superadmin, 3 admin, 2 staff, 1 driver/agency, 0 customer. */
    function hr_accessApplies($rank, $isAgency, array $cfg)
    {
        if ($rank >= 3 || $rank <= 0) {
            return false;   // administrators and super administrators are never affected; customers are not staff
        }
        if ($rank === 1) {
            return !$isAgency && !empty($cfg['drivers']);
        }
        return true;
    }

    /** Request paths that stay reachable while signed in but not yet signed in for work. */
    function hr_accessOpenPath($path)
    {
        return (bool) preg_match('~^(login|logout|auth-otp|hr_signin|error40[34]|manifest|offline|service-worker|sw)\b|^ajax/hrm/signin_ajax\.php|^assets/|^dataJs/|^api/|^webhooks/|^cron/|^iclock\.php~', $path);
    }
}

if (!function_exists('hr_accessConfig')) {

    function hr_accessConfig($fresh = false)
    {
        $c = $_SESSION['hr_access_cfg'] ?? null;
        if (!$fresh && is_array($c) && ($c['_t'] ?? 0) > time() - 60) {
            return $c;
        }
        require_once __DIR__ . '/ops_db.php';
        $s = cdp_opsTableExists('cdb_ops_settings') ? cdp_opsSettings('hrm', true) : [];
        $g = function ($k, $d) use ($s) { return array_key_exists($k, $s) ? $s[$k] : $d; };
        $c = ['_t' => time(), 'geo' => $g('geo_login', '1') === '1', 'idle' => $g('idle_logout', '1') === '1', 'idle_minutes' => max(1, (int) $g('idle_minutes', '10')),
            'warn_seconds' => max(0, (int) $g('idle_warning_seconds', '60')), 'radius_m' => max(5, (int) $g('geo_radius_m', '50')), 'max_accuracy_m' => (int) $g('geo_max_accuracy_m', '100'),
            'scope' => $g('geo_scope', 'any_assigned'), 'unassigned' => $g('geo_unassigned', 'allow'), 'drivers' => $g('geo_drivers', '0') === '1',
            'to_timesheets' => $g('attendance_to_timesheets', '1') === '1', 'auto_approve' => $g('auto_approve_shift_hours', '1') === '1',
            'ready' => cdp_opsTableExists('cdb_hr_attendance') && cdp_opsTableExists('cdb_hr_branch_geo')];
        if (function_exists('sl_moduleEnabled') && !sl_moduleEnabled('hrm')) {
            $c['geo'] = $c['idle'] = false;   // module switched off: no sign-in or idle rules either
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['hr_access_cfg'] = $c;
        }
        return $c;
    }

    /** Rank of the signed-in person, cached per session. */
    function hr_accessRank()
    {
        $uid = (int) ($_SESSION['userid'] ?? 0);
        $lvl = (int) ($_SESSION['userlevel'] ?? 0);
        $k = $uid . ':' . $lvl;
        if (($_SESSION['hr_rank_k'] ?? '') !== $k) {
            require_once __DIR__ . '/rbac.php';
            $_SESSION['hr_rank_k'] = $k;
            $_SESSION['hr_rank'] = cdp_roleRankById($lvl);
            $_SESSION['hr_agency'] = function_exists('cdp_roleHasFlag') ? (int) (bool) cdp_roleHasFlag($lvl, 'is_agency') : (int) ($lvl === 6);
        }
        return [(int) $_SESSION['hr_rank'], (bool) ($_SESSION['hr_agency'] ?? 0)];
    }

    /** Offices (with coordinates) this person may sign in at. */
    function hr_accessOffices($userId, array $cfg)
    {
        require_once __DIR__ . '/ops_db.php';
        $ids = [];
        $home = (int) cdp_opsVal("SELECT branch_id FROM cdb_hr_employees WHERE user_id = :u", [':u' => (int) $userId]);
        if (!$home && cdp_opsTableExists('cdb_staff_profiles')) {
            $home = (int) cdp_opsVal("SELECT home_branch_id FROM cdb_staff_profiles WHERE user_id = :u", [':u' => (int) $userId]);
        }
        if ($home) {
            $ids[] = $home;
        }
        if ($cfg['scope'] !== 'home' || !$home) {
            foreach (cdp_opsQ("SELECT branch_id FROM cdb_staff_branch_access WHERE user_id = :u", [':u' => (int) $userId]) as $r) {
                $ids[] = (int) $r->branch_id;
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (!$ids) {
            return [];
        }
        return array_map(function ($r) { return ['branch_id' => (int) $r->branch_id, 'name' => $r->name, 'lat' => (float) $r->lat, 'lng' => (float) $r->lng, 'radius_m' => $r->radius_m === null ? null : (int) $r->radius_m]; },
            cdp_opsQ("SELECT g.branch_id, g.lat, g.lng, g.radius_m, b.name FROM cdb_hr_branch_geo g JOIN cdb_staff_branches b ON b.id = g.branch_id WHERE g.branch_id IN (" . implode(',', $ids) . ") AND b.active = 1"));
    }

    function hr_accessIsAjax($path)
    {
        return strpos($path, 'ajax/') === 0 || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
            || strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;
    }

    /** Page being asked for, relative to the site root. In the installed apps that is the part after app.php (the only thing apps/router.php will run). */
    function hr_accessPath()
    {
        $path = ltrim(str_replace('\\', '/', substr((string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''), strlen((string) realpath(CDP_ROOT)))), '/');
        if (preg_match('~^apps/(?:customer|rider|staff)/app\.php$~', $path)) {
            $in = ltrim((string) ($_SERVER['PATH_INFO'] ?? ''), '/');
            if ($in !== '' && preg_match('#^[a-zA-Z0-9_.\-/]+$#', $in) && strpos($in, '..') === false && strpos($in, '//') === false) {
                return $in;
            }
        }
        return $path;
    }

    /** Called from loader.php on every web request. */
    function hr_accessGuard()
    {
        if (PHP_SAPI === 'cli' || session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['userid'])) {
            return;
        }
        try {
            [$rank, $agency] = hr_accessRank();
            $cfg = hr_accessConfig();
            if (!$cfg['ready'] || (!$cfg['geo'] && !$cfg['idle']) || !hr_accessApplies($rank, $agency, $cfg)) {
                return;
            }
            $path = hr_accessPath();
            $isAjax = hr_accessIsAjax($path);
            $now = time();

            // ---- idle logout --------------------------------------------------
            if ($cfg['idle']) {
                $last = (int) ($_SESSION['hr_last_active'] ?? $now);
                if ($now - $last > $cfg['idle_minutes'] * 60 + 15) {
                    hr_accessEnd('idle', $last);
                    hr_accessDeny($isAjax, 'You were signed out after ' . $cfg['idle_minutes'] . ' minutes without activity.', 'login.php?idle=1' . hr_accessReturn($isAjax), 401);
                }
                // user-initiated requests count as activity; background polling (GET XHR) does not
                $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
                if (!$isAjax || $method === 'POST') {
                    $_SESSION['hr_last_active'] = $now;
                    if (!empty($_SESSION['hr_attendance_id']) && ($_SESSION['hr_seen_db'] ?? 0) < $now - 60) {
                        $_SESSION['hr_seen_db'] = $now;
                        cdp_opsX("UPDATE cdb_hr_attendance SET last_seen_at = NOW() WHERE id = :id AND sign_out_at IS NULL", [':id' => (int) $_SESSION['hr_attendance_id']]);
                    }
                } elseif (!isset($_SESSION['hr_last_active'])) {
                    $_SESSION['hr_last_active'] = $now;
                }
            }

            // ---- office sign-in -------------------------------------------------
            if ($cfg['geo'] && empty($_SESSION['hr_geo_ok']) && !hr_accessOpenPath($path)) {
                // nobody to check against and unassigned staff are allowed: pass silently, once per session
                if ($cfg['unassigned'] === 'allow' && !hr_accessOffices((int) $_SESSION['userid'], $cfg)) {
                    $_SESSION['hr_geo_ok'] = 'unassigned';
                    hr_accessOpen(['status' => 'exempt', 'note' => 'No office location assigned']);
                    return;
                }
                if (!$isAjax) {
                    $_SESSION['hr_signin_next'] = (string) ($_SERVER['REQUEST_URI'] ?? '');
                }
                hr_accessDeny($isAjax, 'Sign in for work at your office first.', 'hr_signin.php', 403);
            }
        } catch (Throwable $e) {
            error_log('HR_ACCESS ' . $e->getMessage());   // never lock everybody out because of an error here
        }
    }

    function hr_accessDeny($isAjax, $msg, $to, $code)
    {
        // pages served from sub-folders (apps/…) need the way back to the app root
        // The installed apps answer as apps/<role>/app.php/<page>: stay inside the app, on its own copy of the page.
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        if (preg_match('~^(.*/apps/(?:customer|rider|staff)/app\.php)(?:/|$)~', $script, $m)) {
            $to = $m[1] . '/' . $to;
        } else {
            $path = ltrim(str_replace('\\', '/', substr((string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''), strlen((string) realpath(CDP_ROOT)))), '/');
            $to = str_repeat('../', substr_count($path, '/')) . $to;
        }
        if ($isAjax) {
            http_response_code($code);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(['ok' => false, 'success' => false, 'error' => $msg, 'message' => $msg, 'redirect' => $to] + ($code === 401 ? ['signin' => true] : []));
        } else {
            header('Location: ' . $to);
        }
        exit;
    }

    /** Opens a work session (attendance row). */
    function hr_accessOpen(array $o)
    {
        require_once __DIR__ . '/ops_db.php';
        $uid = (int) $_SESSION['userid'];
        hr_accessCloseOpen($uid, 'next_login');
        $r = cdp_opsX("INSERT INTO cdb_hr_attendance (user_id, branch_id, work_date, status, sign_in_at, last_seen_at, lat, lng, accuracy_m, distance_m, ip, user_agent, note, created_at)
                       VALUES (:u, :b, CURDATE(), :s, NOW(), NOW(), :lat, :lng, :acc, :d, :ip, :ua, :note, NOW())", [
            ':u' => $uid, ':b' => $o['branch_id'] ?? null, ':s' => $o['status'] ?? 'ok', ':lat' => $o['lat'] ?? null, ':lng' => $o['lng'] ?? null, ':acc' => $o['accuracy_m'] ?? null,
            ':d' => $o['distance_m'] ?? null, ':ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45), ':ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 190), ':note' => $o['note'] ?? null]);
        if (($o['status'] ?? 'ok') !== 'denied' && $r['ok']) {
            $_SESSION['hr_attendance_id'] = $r['id'];
        }
        return $r['id'];
    }

    /** Closes a person's sessions left open (browser closed, session expired) at their last activity. */
    function hr_accessCloseOpen($uid, $reason)
    {
        foreach (cdp_opsQ("SELECT id FROM cdb_hr_attendance WHERE user_id = :u AND sign_out_at IS NULL AND status IN ('ok','exempt')", [':u' => (int) $uid]) as $r) {
            hr_accessClose((int) $r->id, $reason, null);
        }
    }

    /** Closes one session; minutes from sign-in to sign-out (or last activity); optional timesheet. */
    function hr_accessClose($id, $reason, $at = null)
    {
        require_once __DIR__ . '/ops_db.php';
        $a = cdp_opsOne("SELECT * FROM cdb_hr_attendance WHERE id = :id AND sign_out_at IS NULL", [':id' => (int) $id]);
        if (!$a) {
            return;
        }
        $end = $at ? date('Y-m-d H:i:s', (int) $at) : ($reason === 'logout' ? date('Y-m-d H:i:s') : ($a->last_seen_at ?: $a->sign_in_at));
        $mins = max(0, (int) floor((strtotime($end) - strtotime($a->sign_in_at)) / 60));
        cdp_opsX("UPDATE cdb_hr_attendance SET sign_out_at = :e, sign_out_reason = :r, minutes = :m WHERE id = :id AND sign_out_at IS NULL", [':e' => $end, ':r' => $reason, ':m' => $mins, ':id' => $a->id]);
        $cfg = hr_accessConfig();
        if ($cfg['to_timesheets'] && $a->status === 'ok' && $mins >= 5 && cdp_opsTableExists('cdb_hr_timesheets')) {
            $hrs = intdiv($mins * 100 + 30, 60);
            $limit = (int) round((float) cdp_opsSetting('hrm', 'overtime_after_hours', '8') * 100);
            $already = (int) cdp_opsVal("SELECT COALESCE(SUM(hours + overtime_hours),0) FROM cdb_hr_timesheets WHERE user_id = :u AND work_date = :d AND source = 'attendance'", [':u' => $a->user_id, ':d' => $a->work_date]);
            $reg = max(0, min($hrs, $limit - $already));
            $st = $cfg['auto_approve'] ? 'approved' : 'pending';
            $t = cdp_opsX("INSERT INTO cdb_hr_timesheets (user_id, branch_id, work_date, hours, overtime_hours, source, status, note, approved_at, created_at)
                           VALUES (:u, :b, :d, :h, :o, 'attendance', :s, :n, :ap, NOW())", [':u' => $a->user_id, ':b' => $a->branch_id, ':d' => $a->work_date, ':h' => $reg, ':o' => $hrs - $reg,
                ':s' => $st, ':n' => 'Office sign-in ' . substr($a->sign_in_at, 11, 5) . '–' . substr($end, 11, 5), ':ap' => $st === 'approved' ? date('Y-m-d H:i:s') : null]);
            if ($t['ok']) {
                cdp_opsX("UPDATE cdb_hr_attendance SET timesheet_id = :t WHERE id = :id", [':t' => $t['id'], ':id' => $a->id]);
            }
        }
    }

    /** On a phone: the page to come back to after signing in again. login.php checks the address before it uses it. */
    function hr_accessReturn($isAjax)
    {
        require_once __DIR__ . '/sl_device.php';
        if ($isAjax || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || !sl_isPhone()) return '';
        return '&next=' . rawurlencode((string) ($_SERVER['REQUEST_URI'] ?? ''));
    }

    /** Ends the current session (idle / logout) and records the sign-out. */
    function hr_accessEnd($reason, $at = null)
    {
        try {
            $uid = (int) ($_SESSION['userid'] ?? 0);
            if (!empty($_SESSION['hr_attendance_id'])) {
                hr_accessClose((int) $_SESSION['hr_attendance_id'], $reason, $at);
            }
            if ($reason === 'idle' && $uid) {
                require_once __DIR__ . '/activity_log.php';
                if (function_exists('cdp_activityLog')) {
                    cdp_activityLog(['module' => 'auth', 'verb' => 'logout', 'entity_type' => 'user', 'entity_id' => $uid, 'summary' => 'Signed out after inactivity']);
                }
            }
        } catch (Throwable $e) {
            error_log('HR_ACCESS_END ' . $e->getMessage());
        }
        if ($reason === 'idle') {
            if (function_exists('us_end')) us_end('idle');
            $_SESSION = [];
            if (ini_get('session.use_cookies') && !headers_sent()) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            @session_destroy();
        }
    }

    /** Settings the page script needs (idle timer), or null when the person is exempt. */
    function hr_accessClientConfig()
    {
        if (empty($_SESSION['userid'])) {
            return null;
        }
        [$rank, $agency] = hr_accessRank();
        $cfg = hr_accessConfig();
        if (!$cfg['ready'] || !$cfg['idle'] || !hr_accessApplies($rank, $agency, $cfg)) {
            return null;
        }
        return ['minutes' => $cfg['idle_minutes'], 'warn' => $cfg['warn_seconds'], 'ping' => 'ajax/hrm/signin_ajax.php?action=ping', 'logout' => 'ajax/hrm/signin_ajax.php?action=idle'];
    }
}
