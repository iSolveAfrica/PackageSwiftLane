<?php
/**
 * Rider qualification: save the driver's licence, number plate, vehicle and emergency contact shown on
 * rider_detail.php. POST + CSRF (require_login). Allowed for people who may edit riders (drivers_edit or
 * edit_user) and manage this rider's role (cdp_canManageUser), like the rest of the rider forms.
 * Writes cdb_users (name, phone, plate, vehicle type) and cdb_rider_profiles (helpers/rider_profile.php);
 * licence photos go to driver_files/ through cdp_uploadStore (images only, 8 MB). Logged to cdb_activity_log.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/uploads.php';
require_once __DIR__ . '/../../helpers/rider_profile.php';
require_once __DIR__ . '/../../views/sl/data/riders.php';
require_login();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    sl_json(['success' => false, 'message' => 'POST required'], 405);
}
if (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO === true) {
    sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
}
$user = new User();
$id = (int) ($_POST['id'] ?? 0);
$riders = sl_rdRiders();
if (!isset($riders[$id])) {
    sl_json(['success' => false, 'message' => 'Rider not found'], 404);
}
$r = $riders[$id];
if (!$user->cdp_hasPermission(['drivers_edit', 'edit_user']) || !cdp_canManageUser($user, (int) $r->userlevel)) {
    sl_json(['success' => false, 'message' => 'You cannot edit this rider'], 403);
}
if (!sl_rpEnsure()) {
    sl_json(['success' => false, 'message' => 'Run migrations/2026_11_29_rider_profiles.sql first'], 500);
}

$errors = [];
$txt = function (string $k, int $max, bool $upper = false) use (&$errors): string {
    $v = is_string($_POST[$k] ?? null) ? trim(preg_replace('/\s+/u', ' ', (string) $_POST[$k])) : '';
    if (strpbrk($v, '<>') !== false) {
        $errors[$k] = 'Plain text only';
    }
    if (mb_strlen($v) > $max) {
        $errors[$k] = 'At most ' . $max . ' characters';
    }
    return $upper ? mb_strtoupper($v) : $v;
};
$date = function (string $k) use (&$errors): ?string {
    $v = is_string($_POST[$k] ?? null) ? trim((string) $_POST[$k]) : '';
    if ($v === '') {
        return null;
    }
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v || (int) $d->format('Y') < 1900 || (int) $d->format('Y') > 2100) {
        $errors[$k] = 'Use a valid date';
        return null;
    }
    return $v;
};
$list = function (string $k, array $allowed): string {
    $v = is_array($_POST[$k] ?? null) ? array_map('strval', $_POST[$k]) : [];
    return implode(',', array_values(array_intersect(array_keys($allowed), $v)));
};

$fname = $txt('fname', 60);
$lname = $txt('lname', 60);
$phone = $txt('phone', 30);
$plate = $txt('enrollment', 20, true);
$vtype = $txt('vehicle_type', 20);
if ($fname === '') {
    $errors['fname'] = 'Required';
}
if ($phone !== '' && !preg_match('/^[0-9+() \-]{7,30}$/', $phone)) {
    $errors['phone'] = 'Digits, spaces and + only';
}
if ($plate !== '' && !preg_match('/^[A-Z0-9 \-]{3,20}$/', $plate)) {
    $errors['enrollment'] = 'Letters, digits, spaces and - only';
}
$p = [
    'licence_no' => $txt('licence_no', 40, true), 'licence_ref' => $txt('licence_ref', 40, true), 'licence_classes' => $list('licence_classes', sl_rpClasses()),
    'date_of_birth' => $date('date_of_birth'), 'issue_date' => $date('issue_date'), 'expiry_date' => $date('expiry_date'),
    'first_renewal' => $date('first_renewal'), 'second_renewal' => $date('second_renewal'), 'nationality' => $txt('nationality', 40) ?: 'Ghanaian',
    'restrictions' => $list('restrictions', sl_rpRestrictions()), 'vehicle_make' => $txt('vehicle_make', 60), 'vehicle_colour' => $txt('vehicle_colour', 30),
    'emergency_name' => $txt('emergency_name', 120), 'emergency_phone' => $txt('emergency_phone', 40),
];
if ($p['licence_no'] !== '' && !preg_match('/^[A-Z0-9\-\/ ]{4,40}$/', $p['licence_no'])) {
    $errors['licence_no'] = 'Letters, digits and - only';
}
if ($p['issue_date'] && $p['expiry_date'] && $p['expiry_date'] <= $p['issue_date']) {
    $errors['expiry_date'] = 'Must be after the date of issue';
}
if ($p['date_of_birth'] && $p['date_of_birth'] > date('Y-m-d', strtotime('-16 years'))) {
    $errors['date_of_birth'] = 'A rider must be at least 16';
}
if ($p['licence_no'] !== '' && (int) sl_scalar('SELECT COUNT(*) FROM cdb_rider_profiles WHERE licence_no = :n AND user_id <> :u', [':n' => $p['licence_no'], ':u' => $id])) {
    $errors['licence_no'] = 'Another rider already has this licence number';
}
if ($errors) {
    sl_json(['success' => false, 'message' => 'Please check the form', 'errors' => $errors], 422);
}

// licence photos (optional)
$old = sl_rpProfiles([$id])[$id] ?? null;
foreach (['licence_front', 'licence_back'] as $f) {
    $p[$f] = $old->$f ?? null;
    if (!empty($_FILES[$f]) && (int) ($_FILES[$f]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = cdp_uploadStore($_FILES[$f], CDP_ROOT . '/driver_files', 'licence_' . $id, 'images', 8 * 1048576);
        if (!$up['ok']) {
            sl_json(['success' => false, 'message' => $up['error'], 'errors' => [$f => $up['error']]], 422);
        }
        $p[$f] = 'driver_files/' . $up['name'];
    }
}

$db = new Conexion();
$set = 'fname = :f, lname = :l, phone = :ph, enrollment = :pl' . (sl_columnExists('cdb_users', 'vehicle_type') ? ', vehicle_type = :vt' : '');
$db->cdp_query("UPDATE cdb_users SET $set WHERE id = :id");
$db->bind(':f', $fname); $db->bind(':l', $lname); $db->bind(':ph', $phone); $db->bind(':pl', $plate);
if (sl_columnExists('cdb_users', 'vehicle_type')) {
    $db->bind(':vt', $vtype);
}
$db->bind(':id', $id);
$db->cdp_execute();

$cols = array_keys($p);
$db->cdp_query('INSERT INTO cdb_rider_profiles (user_id, ' . implode(', ', $cols) . ', updated_by, updated_at) VALUES (:user_id, :' . implode(', :', $cols) . ', :by, NOW())
    ON DUPLICATE KEY UPDATE ' . implode(', ', array_map(fn($c) => "$c = VALUES($c)", $cols)) . ', updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)');
$db->bind(':user_id', $id);
foreach ($p as $k => $v) {
    $db->bind(':' . $k, $v);
}
$db->bind(':by', (int) $_SESSION['userid']);
$db->cdp_execute();

$GLOBALS['cdp_activity_logged'] = true;
$name = trim($fname . ' ' . $lname);
$changed = [];
foreach (['licence_no', 'licence_classes', 'expiry_date'] as $k) {
    if ((string) ($old->$k ?? '') !== (string) ($p[$k] ?? '')) {
        $changed[] = str_replace('_', ' ', $k) . ' ' . ($p[$k] ?: '—');
    }
}
if (strtoupper((string) $r->enrollment) !== $plate) {
    $changed[] = 'plate ' . ($plate ?: '—');
}
cdp_activityLog(['module' => 'drivers', 'verb' => 'update', 'action' => 'rider.licence', 'action_label' => 'Rider licence & vehicle', 'outcome' => 'ok', 'entity_type' => 'user', 'entity_id' => $id,
    'entity_label' => $name, 'summary' => 'updated licence & vehicle of ' . $name . ($changed ? ': ' . implode(', ', $changed) : '')]);
sl_json(['success' => true, 'message' => 'Licence and vehicle saved', 'reload' => true]);
