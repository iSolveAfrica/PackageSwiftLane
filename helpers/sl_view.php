<?php
/**
 * View helpers for the Swift Lane design system pages (views/sl/*).
 */
require_once __DIR__ . '/sl_routes.php';
require_once __DIR__ . '/sl_money.php';
require_once __DIR__ . '/sl_chart_interactions.php';
require_once __DIR__ . '/asset.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/sl_stats_fold.php';
require_once __DIR__ . '/carrier_logos.php';
require_once __DIR__ . '/dg_tags.php';

if (!function_exists('h')) {
    function h($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

/** Escaped value lookup with a dotted path into an array/object tree. */
function sl_v($data, string $path, $default = '')
{
    $cur = $data;
    foreach (explode('.', $path) as $seg) {
        if (is_array($cur) && array_key_exists($seg, $cur)) {
            $cur = $cur[$seg];
        } elseif (is_object($cur) && isset($cur->$seg)) {
            $cur = $cur->$seg;
        } else {
            return h($default);
        }
    }
    if (is_bool($cur)) {
        return $cur ? '1' : '';
    }
    if (is_array($cur) || is_object($cur)) {
        return '';
    }
    return h($cur);
}

/** Raw (unescaped) lookup, for pre-built HTML or style strings produced by trusted PHP code. */
function sl_raw($data, string $path, $default = '')
{
    $cur = $data;
    foreach (explode('.', $path) as $seg) {
        if (is_array($cur) && array_key_exists($seg, $cur)) {
            $cur = $cur[$seg];
        } elseif (is_object($cur) && isset($cur->$seg)) {
            $cur = $cur->$seg;
        } else {
            return $default;
        }
    }
    return is_scalar($cur) ? (string) $cur : $default;
}

function sl_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $ini = '';
    foreach ($parts as $p) {
        if ($p !== '') {
            $ini .= mb_strtoupper(mb_substr($p, 0, 1));
        }
        if (mb_strlen($ini) >= 2) {
            break;
        }
    }
    return $ini !== '' ? $ini : '?';
}

/** Money in the installation currency (cdb_settings), whole or with the decimals of the settings, e.g. $1,234. */
function sl_money($amount, ?string $currency = null): string
{
    global $core;
    $symbol = $currency ?? ($core->for_symbol ?? ($core->currency ?? '$'));
    if ($currency === null && function_exists('sl_showGhs') && sl_showGhs()) {
        $amount = sl_displayAmount($amount);
        $symbol = 'GHS';
    }
    return sl_moneyFmt($amount, (string) $symbol, isset($core->for_decimal) ? (int) $core->for_decimal : 2);
}

/** Money with at least two decimals: for prices per unit and quotes, where a 3.55 rate must not show as 4. */
function sl_moneyExact($amount): string
{
    global $core;
    $symbol = (string) ($core->for_symbol ?? ($core->currency ?? '$'));
    if (function_exists('sl_showGhs') && sl_showGhs()) {
        $amount = sl_displayAmount($amount);
        $symbol = 'GHS';
    }
    return sl_moneyFmt($amount, $symbol, max(2, (int) ($core->for_decimal ?? 2)));
}

/** What a customer owes or pays: always two decimals ($25.21). */
function sl_moneyDue($amount): string
{
    return sl_moneyExact($amount);
}

/** The weight unit as a word on the screen: "lbs" of the settings is read as "lb". */
function sl_unitWord(string $unit): string
{
    return strtolower(trim($unit)) === 'lbs' ? 'lb' : $unit;
}

/** Weight in the company unit, e.g. "7.1 lb". $from: 'kg' when the figure is stored in kilograms; it is converted only when the company unit is lb. A number there is the count of decimals. */
function sl_weight($v, $from = ''): string
{
    global $core;
    $dec = is_int($from) ? $from : 1;
    [$v, $from] = [(float) $v, is_int($from) ? '' : (string) $from];
    $unit = strtolower(trim((string) ($core->weight_p ?? ''))) ?: 'lb';
    if (in_array($unit, ['lbs', 'pound', 'pounds'], true)) $unit = 'lb';
    if (strtolower($from) === 'kg' && $unit === 'lb') $v *= 2.20462262;
    elseif (strtolower($from) === 'kg') $unit = 'kg';
    return number_format($v, $dec) . ' ' . $unit;
}

/** Most rows one CSV export writes. The files must hold the whole filtered list, not one page of it. */
const SL_EXPORT_MAX = 20000;

/** Page number and page size of a list: with export=csv everything from the first row, else what the page asked for. */
function sl_listPage(int $page, int $per): array
{
    if (($_GET['export'] ?? '') !== 'csv') return [$page, $per];
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close(); // a long export must not hold up this person's other pages
    set_time_limit(300);
    return [1, SL_EXPORT_MAX];
}

/** Last line of an export that did not fit. */
function sl_exportLeftOut($out, int $count, int $written): void
{
    if ($count > $written) fputcsv($out, ['Not in this file: ' . number_format($count - $written) . ' more rows. Choose a filter or a shorter period, then export again.']);
}

function sl_num($n, int $dec = 0): string
{
    return number_format((float) $n, $dec);
}

function sl_date($value, string $format = 'M j, Y'): string
{
    if (!$value || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
        return '';
    }
    $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);
    return $ts ? date($format, $ts) : '';
}

function sl_ago($value): string
{
    $ts = is_numeric($value) ? (int) $value : strtotime((string) $value);
    if (!$ts) {
        return '';
    }
    $d = time() - $ts;
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) return floor($d / 3600) . ' h ago';
    if ($d < 86400 * 14) return floor($d / 86400) . ' d ago';
    return date('M j', $ts);
}

/** Status pill class for a cdb_styles status id: grey waits with us, blue moves, green is ready or done, gold waits for the customer, red is a problem. */
function sl_statusClass($statusId): string
{
    $map = [
        1 => 'sorting', 2 => 'sorting', 3 => 'transit', 4 => 'sorting', 5 => 'transit', 6 => 'delivered', 7 => 'transit',
        8 => 'delivered', 10 => 'delivered', 11 => 'pending', 12 => 'overdue', 13 => 'sorting', 14 => 'sorting',
        15 => 'delivered', 16 => 'overdue', 17 => 'pending', 18 => 'pending', 19 => 'pending', 21 => 'overdue',
        23 => 'pending', 25 => 'overdue', 28 => 'overdue', 29 => 'overdue', 32 => 'delivered',
    ];
    return $map[(int) $statusId] ?? 'plain';
}

function sl_pill($label, $cls = 'plain', $style = ''): string
{
    if (in_array(trim((string) $label), ['', '—', '-'], true)) [$label, $cls] = ['No status yet', 'plain'];
    $st = $style ? ' style="' . h($style) . '"' : '';
    return '<span class="sl-pill ' . h($cls) . '"' . $st . '>' . h($label) . '</span>';
}

/**
 * The one main action of a parcel page, from its status: ['label', 'icon', 'href' (a page) or 'attrs' (opens a sheet), 'red'], or null when nothing is left to do.
 * With an 'href', 'attrs' may hold data-tb-pane, so the tablet opens it beside the list. $d: sl_shipmentDetailData() ('air') or sl_packageDetailData() ('sea').
 * $can: what this person may do: 'verify', 'pay', 'hand', 'track' => bool.
 */
function sl_parcelNext(array $d, string $module, array $can): ?array
{
    $sea = $module === 'sea';
    $id = (int) $d['id'];
    $own = (int) ($sea ? $d['raw'] : $d['statusId']);
    $shown = (int) ($d['shownId'] ?? $own);
    if (($sea ? !empty($d['done']) : !empty($d['ch']['done'])) || array_intersect([$own, $shown], [8, 12, 15, 21])) return null;
    $go = fn(string $label, string $icon, string $href, string $attrs = '', bool $red = false) => ['label' => $label, 'icon' => $icon, 'href' => $href, 'attrs' => $attrs, 'red' => $red];
    $sheet = fn(string $label, string $icon, string $name) => ['label' => $label, 'icon' => $icon, 'attrs' => 'data-sheet="' . $name . '" aria-haspopup="dialog"', 'red' => false];
    $finance = function_exists('cdp_financeEnabled') && cdp_financeEnabled();
    if ($finance && !empty($can['verify'])) return $sea ? $sheet('Confirm payment', 'check', 'paid') : $go('Confirm payment', 'check', 'payments_verify.php');
    $ready = in_array($shown, [6, 32], true);
    $due = (float) ($d['charge'] ?? 0);
    if ($ready && $finance && !empty($can['pay']) && ($d['payCls'] ?? '') === 'overdue' && $due > 0) { // 'overdue' is the class of an unpaid bill
        $part = !$sea && sl_tableExists('cdb_charges_order') && (float) sl_scalar('SELECT COALESCE(SUM(total), 0) FROM cdb_charges_order WHERE order_id = :o', [':o' => $id]) > 0;
        return $go('Take payment' . ($part ? '' : ' ' . sl_moneyDue($due)), 'card', sl_route('RecordPayment', ['type' => $sea ? 'package' : 'shipment', 'id_order' => $id]));
    }
    if ($ready && !empty($can['hand'])) return $go('Hand out', 'key', sl_route('HandOut', ['customer' => (int) ($d[$sea ? 'owner' : 'sender']['id'] ?? 0)]), '', true);
    $load = $d[$sea ? 'con' : 'consol'] ?? null;
    if ($load && !empty($d['inherits'])) return $go('Open load ' . $load['code'], 'layers', sl_route('ConsolidationDetail', ['id' => (int) $load['id']] + ($sea ? ['type' => 'sea'] : [])), 'data-tb-pane');
    if (empty($can['track'])) return null;
    $steps = array_values((array) ($d['steps'] ?? []));
    $at = (int) ($d[$sea ? 'stage' : 'step'] ?? 1);
    $blank = in_array(trim((string) ($d[$sea ? 'st' : 'status'] ?? '')), ['', '—', '-'], true);
    if ($shown === 7) $step = $sea ? '' : 'Delivered'; // out with a rider
    else $step = $blank ? ($steps[0] ?? '') : ($ready ? '' : ($steps[$at] ?? '')); // $at counts from 1, so this is the step after it
    $label = $step !== '' ? 'Update: ' . $step : 'Update status';
    return $sea ? $sheet($label, 'route', 'status') : $go($label, 'route', sl_route('ShipmentTracking', ['id' => $id]), 'data-tb-pane');
}

/** Percentage (0-100) safe for width styles. */
function sl_pct($part, $whole): int
{
    $whole = (float) $whole;
    if ($whole <= 0) {
        return 0;
    }
    return (int) max(0, min(100, round((float) $part / $whole * 100)));
}

/** Current page URL without query, used for pagination links. */
function sl_self(): string
{
    return basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
}

/** Build a URL with merged query parameters. */
function sl_url(array $params = [], ?string $base = null): string
{
    $base = $base ?? sl_self();
    $q = array_merge($_GET, $params);
    foreach ($q as $k => $v) {
        if ($v === null || $v === '') {
            unset($q[$k]);
        }
    }
    return $base . ($q ? '?' . http_build_query($q) : '');
}

/** Pager markup in the design's .sl-pager style. */
function sl_pager(int $page, int $perPage, int $total, string $noun = 'rows', string $param = 'page'): string
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $from = $total ? ($page - 1) * $perPage + 1 : 0;
    $to = min($total, $page * $perPage);
    $out = '<div class="sl-pager" role="navigation" aria-label="Pagination"><span>Showing ' . $from . '–' . $to . ' of ' . sl_num($total) . ' ' . h($noun) . '</span><div class="sl-pg">';
    $start = max(1, min($page - 2, $pages - 4));
    $end = min($pages, $start + 4);
    if ($page > 1) {
        $out .= '<a href="' . h(sl_url([$param => $page - 1])) . '" aria-label="Previous page">‹</a>';
    }
    for ($i = $start; $i <= $end; $i++) {
        $out .= '<a class="' . ($i === $page ? 'on' : '') . '" aria-label="Page ' . $i . '"' . ($i === $page ? ' aria-current="page"' : '') . ' href="' . h(sl_url([$param => $i])) . '">' . $i . '</a>';
    }
    if ($page < $pages) {
        $out .= '<a href="' . h(sl_url([$param => $page + 1])) . '" aria-label="Next page">›</a>';
    }
    return $out . '</div></div>';
}

/**
 * Send a Dev & Sec page that was opened on its own to the Shield, on its view. Controllers call it right after their
 * gate, so that the page's figures are not worked out only to be thrown away. Not inside the Shield (frame or
 * embed=shield), not with noshield, not on tablets.
 */
function sl_shieldRedirect(string $board): void
{
    global $user;
    require_once CDP_ROOT . '/helpers/secops.php';
    require_once CDP_ROOT . '/helpers/sl_device.php';
    if ($board === '' || $board === 'AiCenter' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || !empty($_GET['noshield']) || ($_GET['embed'] ?? '') === 'shield'
        || ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '') === 'iframe' || sl_isTablet() || !in_array($board, sl_shieldBoards(), true)
        || !is_object($user) || !sl_shieldOpenable($user) || ($view = sl_shieldViewOf($board)) === '') return;
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $src = basename((string) parse_url($uri, PHP_URL_PATH)) . ((string) parse_url($uri, PHP_URL_QUERY) !== '' ? '?' . parse_url($uri, PHP_URL_QUERY) : '');
    header('Location: dev_console.php' . (str_contains($src, '?') ? '?src=' . rawurlencode($src) : '') . '#' . $view);
    exit;
}

/**
 * Render a design page inside the application shell.
 * $page: id (nav key), title, board (artboard name for CSS), actions (html), lede, primary (['href','label']),
 *        theme ('dk' for the dark pages), wide (bool), plain (bool: no shell, e.g. auth pages).
 */
function sl_render(string $view, array $page, array $d = []): void
{
    global $user, $core, $lang, $permissions, $userData, $config_lang, $direction_layout;
    $page += ['id' => '', 'title' => $core->site_name ?? 'Swift Lane', 'board' => '', 'actions' => '', 'theme' => '', 'plain' => false, 'scripts' => [], 'styles' => []];
    if (strpos($page['theme'], 'dvx') !== false) {
        $page['scripts'][] = 'dataJs/sl/dev_workspace.js';
    }
    $slPage = $page;
    // Swift Lane Shield: a Dev & Sec page shown inside the Shield renders without the app menu and top bar;
    // opened on its own by someone who may open the Shield, it is sent to the Shield on its view.
    require_once CDP_ROOT . '/helpers/secops.php';
    $GLOBALS['slEmbed'] = false;
    if ($page['board'] !== '' && !$page['plain'] && !(function_exists('sl_isTablet') && sl_isTablet()) && in_array($page['board'], sl_shieldBoards(), true)) {
        $slDest = (string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? '');
        if (($_GET['embed'] ?? '') === 'shield' || $slDest === 'iframe') {
            $GLOBALS['slEmbed'] = true;
            $page['wide'] = true;
            $slPage = $page;
        } else {
            sl_shieldRedirect($page['board']); // for pages that did not ask before they gathered their data
        }
    }
    // Developer and Finance pages: password confirmation, audit, no caching (helpers/protected_area.php)
    require_once CDP_ROOT . '/helpers/protected_area.php';
    if (($slProtArea = sl_protectedAreaOf((string) $page['board'])) !== '') sl_protectedGuard($slProtArea, (string) $page['title']);
    $viewFile = CDP_ROOT . '/views/sl/pages/' . $view . '.php';
    // Phones and tablets get the app screen of this page when there is one (helpers/sl_phone.php, helpers/sl_tablet.php);
    // computers always get the web page.
    require_once CDP_ROOT . '/helpers/sl_phone.php';
    $slPhoneFile = empty($page['webOnly']) ? sl_phoneView($view) : ''; // webOnly: a page the app screen has no version of (share.php)
    // No phone screen of its own: on a phone, signed in, the web page's content still opens in the phone app
    // frame (views/sl/phone/_web.php: app bar, tab bar, AI), so every page has the app feel.
    $slPhoneGeneric = false;
    if ($slPhoneFile === '' && !$page['plain'] && !empty($_SESSION['userid']) && function_exists('sl_isPhone') && sl_isPhone() && is_file($viewFile)) {
        $slPhoneFile = CDP_ROOT . '/views/sl/phone/_web.php';
        $slPhoneGeneric = true;
    }
    if ($slPhoneFile !== '') {
        $slPhoneView = $view;
        include CDP_ROOT . '/views/sl/phone/_start.php';
        include $slPhoneFile;
        include CDP_ROOT . '/views/sl/phone/_end.php';
        return;
    }
    if ($page['plain']) {
        include CDP_ROOT . '/views/sl/inc/plain_start.php';
        include $viewFile;
        include CDP_ROOT . '/views/sl/inc/plain_end.php';
        return;
    }
    // Customer service pages put their own menu (views/sl/inc/cs_nav.php) into the main sidebar, which is printed
    // before the page: render the page first, then the shell around it, so the page gets the full width.
    if (in_array((string) $page['board'], sl_csSideBoards(), true)) {
        $GLOBALS['slCsSide'] = true;
        ob_start();
        include $viewFile;
        $slPageHtml = ob_get_clean();
        include CDP_ROOT . '/views/sl/inc/shell_start.php';
        echo $slPageHtml;
        include CDP_ROOT . '/views/sl/inc/shell_end.php';
        return;
    }
    include CDP_ROOT . '/views/sl/inc/shell_start.php';
    include $viewFile;
    include CDP_ROOT . '/views/sl/inc/shell_end.php';
}

/** Boards whose customer service menu lives in the main sidebar. */
function sl_csSideBoards(): array
{
    return ['CsInbox', 'CsTicket', 'CsRules', 'CsPlaybook', 'CsReports', 'CsAI', 'CsChannels', 'CsCustomer'];
}

/** One row from a query helper; returns [] on failure. */
function sl_rows(string $sql, array $binds = []): array
{
    $db = new Conexion();
    $db->cdp_query($sql);
    foreach ($binds as $k => $v) {
        $db->bind($k, $v);
    }
    $db->cdp_execute();
    $rows = $db->cdp_registros();
    return is_array($rows) ? $rows : [];
}

function sl_row(string $sql, array $binds = [])
{
    $rows = sl_rows($sql . (stripos($sql, ' limit ') === false ? ' LIMIT 1' : ''), $binds);
    return $rows[0] ?? null;
}

function sl_scalar(string $sql, array $binds = [], $default = 0)
{
    $r = sl_row($sql, $binds);
    if (!$r) {
        return $default;
    }
    $vars = get_object_vars($r);
    return reset($vars);
}

/** True if a table exists (optional modules created by migrations). */
function sl_tableExists(string $table): bool
{
    static $cache = null;
    if ($cache === null) { // one read of every table name instead of one question per table (a menu asks about 20)
        $cache = [];
        foreach (sl_rows('SELECT TABLE_NAME AS t FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()') as $r) $cache[(string) $r->t] = true;
    }
    if (!isset($cache[$table])) { // not in the list: ask once, in case it was made during this request
        $cache[$table] = (int) sl_scalar('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t', [':t' => $table]) > 0;
    }
    return $cache[$table];
}

/**
 * Compact payment state for busy lists: a coloured round icon instead of a text pill.
 * Green tick = paid, yellow clock = pending or payment to verify, red cross = unpaid.
 * $label / $cls come from sl_shipPayPill() / sl_payPill(); the label stays as tooltip and screen-reader text.
 */
function sl_payIcon(string $label, string $cls, string $amount = ''): string
{
    $l = strtolower($label);
    if ($cls === 'paid') { $tone = 'g'; $icon = 'i-check'; }
    elseif ($cls === 'onway' || $l === 'pending' || str_contains($l, 'verify') || str_contains($l, 'partial')) { $tone = 'y'; $icon = 'i-clock'; }
    else { $tone = 'r'; $icon = 'i-x'; }
    $text = 'Payment: ' . $label . ($amount !== '' ? ' · ' . $amount : '');
    return '<span class="sl-payi" title="' . h($text) . '"><span class="sl-payd pd-' . $tone . '" role="img" aria-label="' . h($text) . '"><i class="ic ' . $icon . '" aria-hidden="true"></i></span>'
        . ($amount !== '' ? '<span class="mono">' . h($amount) . '</span>' : '') . '</span>';
}

/**
 * The courier's own (postal) tracking number of a courier shipment or pickup (cdb_add_order), as the main
 * system stores it: the newest number in cdb_package_tracking_number, else the legacy cdb_add_order.tracking_num,
 * else the purchase tracking number. Not the SAS / Swift Lane number. '' when none is recorded.
 */
function sl_shipmentCarrierNo(int $orderId, string $fallback = ''): string
{
    if ($orderId <= 0) return trim($fallback);
    if (sl_tableExists('cdb_package_tracking_number')) {
        $n = trim((string) sl_scalar("SELECT tracking_number FROM cdb_package_tracking_number WHERE order_id = :id AND tracking_number IS NOT NULL AND TRIM(tracking_number) NOT IN ('', '0') ORDER BY id DESC LIMIT 1", [':id' => $orderId], ''));
        if ($n !== '' && $n !== '0') return $n;
    }
    if (sl_columnExists('cdb_add_order', 'tracking_num')) {
        $n = trim((string) sl_scalar('SELECT tracking_num FROM cdb_add_order WHERE order_id = :id', [':id' => $orderId], ''));
        if ($n !== '' && $n !== '0') return $n;
    }
    $f = trim($fallback);
    return $f === '0' ? '' : $f;
}

/**
 * Every postal (original) tracking number of courier shipments (cdb_add_order), from all the places it is kept:
 * cdb_package_tracking_number, the legacy tracking_num and tracking_purchase. [order id => [numbers, newest first]], no repeats.
 */
function sl_postalNos(array $orderIds): array
{
    $in = implode(',', array_values(array_unique(array_filter(array_map('intval', $orderIds)))));
    if ($in === '') return [];
    $out = [];
    $add = function ($rows) use (&$out) {
        foreach ($rows as $r) { $n = trim((string) $r->n); if ($n !== '' && $n !== '0') $out[(int) $r->order_id][strtoupper($n)] = $n; }
    };
    if (sl_tableExists('cdb_package_tracking_number')) $add(sl_rows("SELECT order_id, tracking_number AS n FROM cdb_package_tracking_number WHERE order_id IN ($in) ORDER BY id DESC"));
    foreach (['tracking_num', 'tracking_purchase'] as $c) if (sl_columnExists('cdb_add_order', $c)) $add(sl_rows("SELECT order_id, $c AS n FROM cdb_add_order WHERE order_id IN ($in)"));
    return array_map('array_values', $out);
}

/** The postal tracking number of a parcel as a clear box near the top of its page. $addHref: where staff add it when it is missing. */
function sl_postalRow(string $nos, string $addHref = ''): string
{
    $none = in_array(trim($nos), ['', '—', '0'], true);
    if ($none && $addHref === '') return '';
    $copy = $none ? '' : '<button type="button" data-sl-copy="' . h(trim($nos)) . '" aria-label="Copy the postal number" style="display:grid;place-items:center;flex:none;width:44px;height:44px;margin:-6px -6px -6px 0;border:0;border-radius:12px;background:none;color:inherit;cursor:pointer"><i class="ic i-copy" aria-hidden="true"></i></button>';
    return '<div class="sl-postal" style="display:flex;align-items:center;gap:12px;padding:12px 14px;border:1px solid var(--line);border-radius:14px;background:var(--card);color:var(--ink);min-width:0">'
        . '<i class="ic i-track" style="flex:none" aria-hidden="true"></i><span style="flex:1;min-width:0;display:block"><small style="display:block;color:var(--muted);font-size:13.5px">Postal tracking</small>'
        . '<b class="' . ($none ? '' : 'mono') . '" style="display:block;font-size:16.5px;font-weight:600;overflow-wrap:anywhere;user-select:all">' . h($none ? 'Not added yet' : $nos) . '</b></span>'
        . ($none ? '<a href="' . h($addHref) . '" style="display:inline-flex;align-items:center;min-height:44px;padding:0 6px;color:inherit;font-weight:600;text-decoration:underline">Add</a>' : $copy) . '</div>';
}

/** SQL (for alias $a of cdb_add_order): the shipment's postal tracking number, NULL when none. Same order as sl_postalNos(). */
function sl_postalSql(string $a): string
{
    $u = fn(string $c) => "NULLIF(NULLIF(TRIM(CONVERT($c USING utf8mb4) COLLATE utf8mb4_general_ci), ''), '0')";
    $x = [];
    if (sl_tableExists('cdb_package_tracking_number')) $x[] = '(SELECT ' . $u('ptn.tracking_number') . " FROM cdb_package_tracking_number ptn WHERE ptn.order_id = $a.order_id AND TRIM(ptn.tracking_number) NOT IN ('', '0') ORDER BY ptn.id DESC LIMIT 1)";
    foreach (['tracking_num', 'tracking_purchase'] as $c) if (sl_columnExists('cdb_add_order', $c)) $x[] = $u("$a.$c");
    return $x ? 'COALESCE(' . implode(', ', $x) . ', NULL)' : 'NULL';
}

/** SQL (for alias $a of cdb_add_order) true when the shipment has a postal tracking number LIKE the bound :$ph. */
function sl_shipmentCarrierLikeSql(string $a, string $ph): string
{
    $or = [];
    if (sl_tableExists('cdb_package_tracking_number')) $or[] = "EXISTS (SELECT 1 FROM cdb_package_tracking_number ptn WHERE ptn.order_id = $a.order_id AND ptn.tracking_number LIKE :$ph)";
    if (sl_columnExists('cdb_add_order', 'tracking_num')) $or[] = "$a.tracking_num LIKE :$ph";
    return $or ? '(' . implode(' OR ', $or) . ')' : '0';
}

function sl_columnExists(string $table, string $column): bool
{
    static $cache = [];
    $k = $table . '.' . $column;
    if (!isset($cache[$k])) {
        $cache[$k] = (int) sl_scalar('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c', [':t' => $table, ':c' => $column]) > 0;
    }
    return $cache[$k];
}

/** Said when a part of the app has no tables or keys yet. */
function sl_notSetUp(): string
{
    return 'This part is not set up yet. Ask an administrator.';
}

/** A refusal in plain words: programmer and permission texts become one short sentence that says what to do. */
function sl_plainRefusal(string $text): string
{
    static $say = null;
    if ($say === null) {
        $say = [];
        foreach ([
            'This page is out of date. Reload it and try again.' => ['post required', 'get only', 'unknown operation', 'unknown action', 'unknown request', 'invalid request'],
            'Your role cannot do this. Ask an administrator.' => ['not allowed', 'no permission for this action'],
            'Only dispatch can do this.' => ['dispatch access required'],
            'Only riders can do this.' => ['rider access required'],
            'You are signed out. Sign in again.' => ['session required', 'sign in again'],
            'Some boxes need a change.' => ['check the form', 'please check the form'],
        ] as $new => $old) foreach ($old as $o) $say[$o] = $new;
    }
    $new = $say[strtolower(rtrim(trim($text), '.!'))] ?? null;
    if ($new !== null) return $new;
    // Developer pages keep the exact text: there it says which update to run or which file is accepted.
    $dev = strpos(basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')), 'dev_') === 0;
    return !$dev && preg_match('/migrat|database upgrade|\.sql\b|cdb_|tables? (is|are) missing/i', $text) ? sl_notSetUp() : $text;
}

/** JSON response for the sl AJAX endpoints. */
function sl_json($data, int $status = 200): void
{
    if (is_array($data) && array_key_exists('success', $data) && !$data['success']) {
        foreach (['message', 'error'] as $k) {
            if (!isset($data[$k]) || !is_string($data[$k]) || ($plain = sl_plainRefusal($data[$k])) === $data[$k]) continue;
            if (!isset($data['detail']) && !empty($_SESSION['userid']) && sl_userIs('superadmin')) $data['detail'] = $data[$k];
            $data[$k] = $plain;
        }
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Common page gate for sl controllers: login + permission(s). */
function sl_gate($permission = null): void
{
    global $user, $permissions, $userData;
    if (!$user->cdp_loginCheck()) {
        $next = urlencode($_SERVER['REQUEST_URI'] ?? '');
        header('Location: login.php' . ($next ? '?next=' . $next : ''));
        exit;
    }
    require_once __DIR__ . '/sl_mobile.php';
    sl_appRoute();
    // Staff tools show company-wide data with no per-customer filter: they never open for customer or rider
    // accounts, whatever permissions an old role carries (the vendor's Customers role grants e.g.
    // view_dashboard_ship, assign_drivers and view_pickup_list). Customers add recipients with ?type=recipient.
    $slStaffOnly = ['control_panels.php', 'rider_dispatch.php', 'delivery_dispatch.php', 'last_mile.php', 'label_studio.php',
        'recipients_admin_list.php', 'customers_list.php', 'users_list.php', 'drivers_list.php', 'exec_dashboard.php', 'master_view.php',
        'staff_hub.php', 'staff_activity.php', 'staff_productivity.php', 'route_planner.php', 'smart_routing.php', 'rider_tracking.php',
        'rider_sla.php', 'dispatch_queues.php', 'delivery_offers.php', 'delivery_prices.php', 'delivery_zones.php', 'my_queue.php', 'scan.php', 'print_jobs.php',
        'warehouse_print.php', 'load_check.php', 'unload.php', 'custody.php', 'exception.php', 'handover_ready.php', 'admin_operations.php', 'admin_people.php',
        'admin_controls.php', 'approvals.php', 'master_report.php', 'number_audit.php'];
    $slSelf = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    if ((in_array($slSelf, $slStaffOnly, true) || ($slSelf === 'customers_add.php' && ($_GET['type'] ?? '') !== 'recipient'))
        && (sl_userIs('client') || sl_userIs('driver'))) {
        header('Location: error403.php');
        exit;
    }
    // The customer role carries some staff permissions (deliver_shipment): these forms show other people's parcels.
    if (sl_userIs('client') && in_array($slSelf, ['courier_deliver_shipment.php', 'customer_package_deliver.php', 'consolidate_deliver_shipment.php', 'consolidate_package_deliver_shipment.php'], true)) {
        header('Location: error403.php');
        exit;
    }
    $permissions = $user->cdp_getUserPermissions();
    $userData = $user->cdp_getUserData();
    if (is_file(CDP_ROOT . '/helpers/sl_auth.php')) {
        require_once CDP_ROOT . '/helpers/sl_auth.php';
        if (function_exists('sl_passwordRotationGuard')) {
            sl_passwordRotationGuard();
        }
    }
    if ($permission !== null && !$user->cdp_hasPermission($permission)) {
        header('Location: error403.php');
        exit;
    }
    // Module Controller + developer console lock / sections (helpers/sl_modules.php sl_moduleGuardRequest).
    if (is_file(CDP_ROOT . '/helpers/sl_modules.php')) {
        require_once CDP_ROOT . '/helpers/sl_modules.php';
        sl_moduleGuardRequest('gate');
    }
}

/** Current user's effective role flags. */
function sl_userIs(string $flag): bool
{
    require_once CDP_ROOT . '/helpers/rbac.php';
    $lvl = (int) ($_SESSION['userlevel'] ?? 0);
    if ($flag === 'client') return cdp_roleHasFlag($lvl, 'is_client') || $lvl === 1;
    if ($flag === 'driver') return cdp_roleHasFlag($lvl, 'is_driver') || $lvl === 3;
    if ($flag === 'superadmin') return cdp_roleHasFlag($lvl, 'is_superadmin') || $lvl === 9;
    if ($flag === 'admin') return cdp_roleHasFlag($lvl, 'is_admin') || in_array($lvl, [2, 9], true);
    if ($flag === 'staff') return !sl_userIs('client') && !sl_userIs('driver');
    return false;
}

/** Raw lookup returning the value itself (arrays allowed) for loops and conditions. */
function sl_get($data, string $path, $default = null)
{
    $cur = $data;
    foreach (explode('.', $path) as $seg) {
        if (is_array($cur) && array_key_exists($seg, $cur)) {
            $cur = $cur[$seg];
        } elseif (is_object($cur) && isset($cur->$seg)) {
            $cur = $cur->$seg;
        } else {
            return $default;
        }
    }
    return $cur;
}

/**
 * The Swift Lane logo (assets/swiftlane/brand). $variant: color (light backgrounds), white (dark
 * backgrounds), black (labels and thermal printers) or mark (the arrow S alone, for small spots).
 */
function sl_brandLogo(string $variant = 'color', int $height = 34, string $class = ''): string
{
    global $core;
    $file = ['color' => 'swift-logo.png', 'white' => 'swift-logo-white.png', 'black' => 'swift-logo-black.png', 'mark' => 'swift-mark.png'][$variant] ?? 'swift-logo.png';
    // screens show it small: a quarter of the bytes. Receipts and labels (larger, or black) keep the PNG for print.
    if ($height <= 48 && ($file === 'swift-logo.png' || $file === 'swift-logo-white.png')) $file = substr($file, 0, -4) . '-web.webp';
    $src = 'assets/swiftlane/brand/' . $file;
    $src = function_exists('cdp_asset') ? cdp_asset($src) : $src;
    $ratio = $variant === 'mark' ? 1 : 720 / 400;
    return '<img class="sl-brand-logo ' . h($class) . '" src="' . h($src) . '" alt="' . h($core->site_name ?? 'Swift Lane Logistics') . '" height="' . $height . '" width="' . (int) round($height * $ratio) . '" decoding="async">';
}

/** Badge image of a role (assets/swiftlane/badges/<key>.webp), '' when the role has none. */
function sl_roleBadgeKey(string $role): string
{
    $l = strtolower(trim($role));
    if ($l === '') return '';
    $map = [
        'super' => 'super-admin', 'customer serv' => 'customer-service', 'customer care' => 'customer-service', 'client serv' => 'customer-service',
        'admin' => 'admin', 'director' => 'director', 'supervis' => 'supervisor', 'manag' => 'manager',
        'accountant' => 'accountant', 'accounts' => 'accountant', 'cashier' => 'cashier', 'financ' => 'finance',
        'support' => 'support', 'warehouse' => 'warehouse', 'operation' => 'operations', 'agent' => 'agent', 'agency' => 'agent',
        'driver' => 'driver', 'rider' => 'rider', 'courier' => 'courier', 'develop' => 'developer',
        'customer' => 'customer', 'client' => 'customer',
    ];
    foreach ($map as $k => $f) {
        if (strpos($l, $k) !== false) return is_file(CDP_ROOT . '/assets/swiftlane/badges/' . $f . '.webp') ? $f : '';
    }
    return '';
}

/**
 * A role's badge. Roles with a SwiftLane badge image show the image at $height px
 * (alt / title = the role); any other role gets a coloured pill so every role has a badge.
 */
function sl_roleBadge(string $role, string $extra = '', int $height = 0): string
{
    $role = trim($role);
    if ($role === '') return '';
    $key = sl_roleBadgeKey($role);
    if ($key !== '') {
        $src = function_exists('cdp_asset') ? cdp_asset('assets/swiftlane/badges/' . $key . '.webp') : 'assets/swiftlane/badges/' . $key . '.webp';
        $h = $height > 0 ? $height : 48;
        return '<img class="sl-role-img' . ($extra !== '' ? ' ' . h($extra) : '') . '" src="' . h($src) . '" alt="' . h($role) . ' badge" title="' . h($role) . '" height="' . $h . '" width="' . (int) round($h * 294 / 250) . '" loading="lazy" decoding="async">';
    }
    return sl_rolePill($role, $extra);
}

/**
 * Coloured pill for a role without a badge image.
 */
function sl_rolePill(string $role, string $extra = ''): string
{
    $role = trim($role);
    if ($role === '') return '';
    $l = strtolower($role);
    $pal = ['violet', 'blue', 'green', 'teal', 'amber', 'orange', 'pink', 'sky', 'rose', 'lime'];
    $tone = $pal[crc32($l) % count($pal)];
    return '<span class="sl-role-badge rb-' . $tone . ($extra !== '' ? ' ' . h($extra) : '') . '"><span class="rb-m" aria-hidden="true">●</span>' . h($role) . '</span>';
}

// sl_statsFoldOpen() / sl_statsFoldClose(): helpers/sl_stats_fold.php
