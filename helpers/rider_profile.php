<?php
/**
 * Rider qualification profile: driver's licence (Ghana DVLA layout), vehicle and emergency contact.
 * One row per rider in cdb_rider_profiles (migrations/2026_11_29_rider_profiles.sql, also created here
 * on first use). Written by ajax/sl/rider_profile_ajax.php; shown on rider_detail.php (licence card and
 * number plate that fill as the form is typed) and on the rider blocks of drivers_list.php.
 * Licence photos are stored in driver_files/ (the folder rider photos already use) via cdp_uploadStore.
 */
if (!defined('CDP_ROOT')) {
    http_response_code(403);
    exit;
}
require_once CDP_ROOT . '/helpers/sl_view.php';

/** Licence classes as printed on the back of the Ghana driver's licence. */
function sl_rpClasses(): array
{
    return [
        'A' => ['Motorcycles with or without sidecar', '1 - up to 250cc · 2 - above 250cc'],
        'B' => ['Cars, cross country, mini buses and pick-up vehicles', 'Up to 5000kg (1-15 passengers)'],
        'C' => ['Buses and medium goods carrying vehicles', 'Not exceeding 10000kg (1-45 passengers)'],
        'D' => ['Buses, coaches and heavy goods vehicles', 'Not exceeding 35000kg (1-65 passengers)'],
        'E' => ['Agricultural, earth-moving and industrial equipment', 'Tractors · graders · bulldozers · loaders · rollers · forklifts · combined harvesters'],
        'F' => ['Buses, coaches and heavy goods carrying vehicles', 'Above 35000kg · rigid · articulators'],
    ];
}

/** Driving restrictions on the back of the licence. */
function sl_rpRestrictions(): array
{
    return ['auto' => 'Automatic vehicles only', 'glasses' => 'Drives with the aid of spectacles'];
}

/** Region printed at the bottom of a Ghana number plate, from its region code (GR 1234-20, 958 GRXY). */
function sl_rpPlateRegion(string $plate): string
{
    $map = ['GR' => 'Greater Accra', 'GT' => 'Greater Accra', 'GN' => 'Greater Accra', 'GE' => 'Greater Accra', 'GW' => 'Greater Accra', 'GC' => 'Greater Accra',
        'GS' => 'Greater Accra', 'GX' => 'Greater Accra', 'GM' => 'Greater Accra', 'GB' => 'Greater Accra', 'GG' => 'Greater Accra',
        'AS' => 'Ashanti', 'AW' => 'Ashanti', 'AE' => 'Ashanti', 'AK' => 'Ashanti', 'AP' => 'Ashanti', 'AR' => 'Ashanti',
        'BA' => 'Bono', 'BT' => 'Bono', 'CR' => 'Central', 'CS' => 'Central', 'CT' => 'Central', 'ER' => 'Eastern', 'EN' => 'Eastern', 'ES' => 'Eastern',
        'NR' => 'Northern', 'NT' => 'Northern', 'UE' => 'Upper East', 'UW' => 'Upper West', 'VR' => 'Volta', 'VT' => 'Volta', 'VE' => 'Volta',
        'WR' => 'Western', 'WS' => 'Western', 'WN' => 'Western North'];
    if (preg_match('/([A-Z]{2})/', strtoupper($plate), $m) && isset($map[$m[1]])) {
        return $map[$m[1]];
    }
    return '';
}

function sl_rpEnsure(): bool
{
    static $ok = null;
    if ($ok !== null) {
        return $ok;
    }
    if (sl_tableExists('cdb_rider_profiles')) {
        return $ok = true;
    }
    try {
        $sql = (string) @file_get_contents(CDP_ROOT . '/migrations/2026_11_29_rider_profiles.sql');
        if (preg_match('/CREATE TABLE IF NOT EXISTS cdb_rider_profiles.*?;/s', $sql, $m)) {
            $db = new Conexion();
            $db->cdp_query(rtrim($m[0], ';'));
            $db->cdp_execute();
        }
        $ok = (bool) sl_scalar("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_rider_profiles'");
    } catch (Throwable $e) {
        $ok = false;
    }
    return $ok;
}

/** Profiles keyed by rider id (all riders, or the given ids). */
function sl_rpProfiles(array $ids = []): array
{
    if (!sl_rpEnsure()) {
        return [];
    }
    $ids = array_values(array_filter(array_map('intval', $ids)));
    $rows = sl_rows('SELECT * FROM cdb_rider_profiles' . ($ids ? ' WHERE user_id IN (' . implode(',', $ids) . ')' : ''));
    $out = [];
    foreach ($rows as $r) {
        $out[(int) $r->user_id] = $r;
    }
    return $out;
}

/** Display URL of a stored file in driver_files/, or '' when it is not on disk. */
function sl_rpFileUrl(?string $stored): string
{
    $p = ltrim(str_replace('\\', '/', (string) $stored), '/');
    if ($p === '' || strpos($p, 'driver_files/') !== 0 || strpos($p, '..') !== false || !is_file(CDP_ROOT . '/' . $p)) {
        return '';
    }
    return function_exists('cdp_asset') ? cdp_asset($p) : $p;
}

/** Profile photo URL of a rider, or '' when only the blank placeholder is stored. */
function sl_rpPhoto($stored): string
{
    if (!function_exists('cdp_avatarUrl')) {
        return '';
    }
    $u = (string) cdp_avatarUrl($stored, '');
    if ($u === 'assets/' || $u === '' || !is_file(CDP_ROOT . '/' . $u)) {
        return '';
    }
    return function_exists('cdp_asset') ? cdp_asset($u) : $u;
}

/**
 * Licence status for a rider: ok | expiring (60 days) | expired | missing, with a label.
 * A rider is "qualified" with a licence number on file that has not expired.
 */
function sl_rpLicenceState($p): array
{
    if (!$p || trim((string) $p->licence_no) === '') {
        return ['missing', 'No licence on file', 'off'];
    }
    if (!$p->expiry_date) {
        return ['ok', 'Licence on file', 'ok'];
    }
    $days = (int) floor((strtotime((string) $p->expiry_date) - strtotime(date('Y-m-d'))) / 86400);
    if ($days < 0) {
        return ['expired', 'Licence expired ' . sl_date($p->expiry_date, 'j M Y'), 'bad'];
    }
    if ($days <= 60) {
        return ['expiring', 'Licence expires in ' . $days . ' day' . ($days === 1 ? '' : 's'), 'warn'];
    }
    return ['ok', 'Licence valid to ' . sl_date($p->expiry_date, 'M Y'), 'ok'];
}

/* ================================================================ render */

/**
 * Ghana number plate (white plate, black border, REPUBLIC OF GHANA, flag, plate number, region,
 * map watermark). $size: '' | 'sm'. data-rp hooks let the rider page fill it while the form is typed.
 */
function sl_rpPlateHtml(string $plate, string $region = '', string $size = ''): string
{
    $plate = strtoupper(trim($plate));
    $region = $region !== '' ? $region : sl_rpPlateRegion($plate);
    return '<div class="gh-plate' . ($size ? ' ' . $size : '') . '" role="img" aria-label="Number plate ' . h($plate ?: 'not recorded') . '">'
        . '<div class="gh-plate-top"><span>REPUBLIC OF GHANA</span><i class="gh-flag" aria-hidden="true"><b>★</b></i></div>'
        . '<div class="gh-plate-no" data-rp="plate">' . h($plate ?: '— — —') . '</div>'
        . '<div class="gh-plate-reg" data-rp="plate_region">' . h(strtoupper($region ?: 'Ghana')) . '</div></div>';
}

/** Value or a placeholder line for an empty licence field. */
function sl_rpVal($v, string $empty = '0000-00-00'): string
{
    $v = trim((string) $v);
    return $v !== '' ? h($v) : '<span class="gh-empty">' . h($empty) . '</span>';
}

/** Front of the driver's licence, laid out like the Ghana DVLA card. */
function sl_rpLicenceFront(array $r): string
{
    $photo = $r['photo'] ?? '';
    $d = fn($k) => !empty($r[$k]) ? date('Y-m-d', strtotime((string) $r[$k])) : '';
    return '<div class="gh-lic front"><div class="gh-lic-pat" aria-hidden="true"></div>'
        . '<div class="gh-lic-head"><b class="gh-gh">GH</b><div><div class="gh-rep">REPUBLIC OF GHANA</div><div class="gh-band">DRIVER LICENCE</div></div></div>'
        . '<div class="gh-lic-body"><div class="gh-lic-photo">' . ($photo ? '<img src="' . h($photo) . '" alt="">' : '<span>' . h($r['ini'] ?? '') . '</span>')
        . '<div class="gh-sig" data-rp="signature">' . h($r['name'] ?? '') . '</div></div>'
        . '<dl class="gh-f"><dt>Name</dt><dd data-rp="name">' . sl_rpVal(strtoupper((string) ($r['name'] ?? '')), 'FULL NAME') . '</dd>'
        . '<dt>Date of Birth</dt><dd data-rp="date_of_birth">' . sl_rpVal($d('date_of_birth')) . '</dd>'
        . '<dt>Class of Licence</dt><dd data-rp="licence_classes" class="gh-big">' . sl_rpVal(str_replace(',', ' ', (string) ($r['licence_classes'] ?? '')), '—') . '</dd>'
        . '<dt>Date of Issue</dt><dd data-rp="issue_date">' . sl_rpVal($d('issue_date')) . '</dd>'
        . '<dt>Expiry Date</dt><dd data-rp="expiry_date">' . sl_rpVal($d('expiry_date')) . '</dd></dl>'
        . '<dl class="gh-f r"><dt>Licence #</dt><dd data-rp="licence_no" class="mono">' . sl_rpVal($r['licence_no'] ?? '', 'AAA-00000000-00000') . '</dd>'
        . '<dt>Nationality</dt><dd data-rp="nationality">' . sl_rpVal($r['nationality'] ?? '', 'Ghanaian') . '</dd>'
        . '<dt>Ref #</dt><dd data-rp="licence_ref" class="mono">' . sl_rpVal($r['licence_ref'] ?? '', '00000000A0') . '</dd>'
        . '<dt>Phone</dt><dd data-rp="phone">' . sl_rpVal($r['phone'] ?? '', '+233 00 000 0000') . '</dd></dl></div></div>';
}

/** Back of the driver's licence: class table, renewals, restrictions. Held classes are highlighted. */
function sl_rpLicenceBack(array $r): string
{
    $held = array_filter(array_map('trim', explode(',', strtoupper((string) ($r['licence_classes'] ?? '')))));
    $restr = array_filter(explode(',', (string) ($r['restrictions'] ?? '')));
    $d = fn($k) => !empty($r[$k]) ? date('Y-m-d', strtotime((string) $r[$k])) : '';
    $rows = '';
    foreach (sl_rpClasses() as $k => [$desc, $cat]) {
        $rows .= '<tr data-rp-class="' . $k . '" class="' . (in_array($k, $held, true) ? 'on' : '') . '"><td class="c">' . $k . '</td><td>' . h($desc) . '</td><td>' . h($cat) . '</td></tr>';
    }
    return '<div class="gh-lic back"><div class="gh-lic-pat" aria-hidden="true"></div>'
        . '<table class="gh-cls"><thead><tr><th>Class</th><th>Description</th><th>Categories (kgs) / cc</th></tr></thead><tbody>' . $rows . '</tbody></table>'
        . '<div class="gh-ren"><div><small>First renewal</small><b data-rp="first_renewal">' . sl_rpVal($d('first_renewal')) . '</b></div>'
        . '<div class="gh-restr"><small>Driving restrictions</small><span data-rp-restr="auto" class="' . (in_array('auto', $restr, true) ? 'on' : '') . '">A · Automatic only</span><span data-rp-restr="glasses" class="' . (in_array('glasses', $restr, true) ? 'on' : '') . '">◯◯ Spectacles</span></div>'
        . '<div><small>Second renewal</small><b data-rp="second_renewal">' . sl_rpVal($d('second_renewal')) . '</b></div></div>'
        . '<div class="gh-prop">THIS LICENCE IS THE PROPERTY OF THE GOVERNMENT OF THE REPUBLIC OF GHANA</div></div>';
}
