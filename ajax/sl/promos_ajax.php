<?php
/**
 * Promotions (promos.php): add, change, switch on or off, or delete a promo in cdb_promos (helpers/promos.php).
 *   op=save    id (0 = new), title, headline, details, kind (percent|amount|price), value, category, origin, destiny,
 *              starts (YYYY-MM-DDTHH:MM), ends, theme, code, active (1|0)
 *   op=toggle  id, active (1|0)
 *   op=delete  id
 * Who: staff allowed to change prices (manage_taxes_and_fees), as for route prices.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/activity_log.php';
require_once __DIR__ . '/../../helpers/promos.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sl_json(['success' => false, 'message' => 'POST required'], 405);
if (CDP_APP_MODE_DEMO === true) sl_json(['success' => false, 'message' => 'Demo mode: changes are disabled'], 403);
if (sl_userIs('client') || sl_userIs('driver') || !$user->cdp_hasPermission('manage_taxes_and_fees')) {
    sl_json(['success' => false, 'message' => 'You do not have permission to change prices'], 403);
}
if (!cdp_promoEnsure()) sl_json(['success' => false, 'message' => 'The promotions table could not be created. Check the database user can create tables.'], 500);

$log = function (string $verb, string $summary, int $id) {
    if (function_exists('cdp_activityLog')) {
        cdp_activityLog(['module' => 'settings', 'action' => 'promo.' . $verb, 'label' => 'Promotion', 'verb' => in_array($verb, ['create', 'delete'], true) ? $verb : 'update',
            'outcome' => 'success', 'summary' => $summary, 'entity_type' => 'promo', 'entity_id' => $id]);
    }
};
$op = (string) ($_POST['op'] ?? '');
$id = (int) ($_POST['id'] ?? 0);
$row = $id > 0 ? cdp_opsOne('SELECT * FROM cdb_promos WHERE id = :id', [':id' => $id]) : null;
if ($id > 0 && !$row) sl_json(['success' => false, 'message' => 'That promotion no longer exists'], 404);

if ($op === 'delete' || $op === 'toggle') {
    if (!$row) sl_json(['success' => false, 'message' => 'Choose a promotion'], 422);
    if ($op === 'delete') {
        cdp_opsX('DELETE FROM cdb_promos WHERE id = :id', [':id' => $id]);
        $log('delete', 'Deleted promotion "' . $row->title . '"', $id);
        sl_json(['success' => true, 'message' => 'Promotion deleted', 'redirect' => 'promos.php']);
    }
    $on = (int) ($_POST['active'] ?? 0) === 1 ? 1 : 0;
    cdp_opsX('UPDATE cdb_promos SET active = :a, updated_at = :u WHERE id = :id', [':a' => $on, ':u' => cdp_opsNow(), ':id' => $id]);
    $log('update', ($on ? 'Switched on' : 'Switched off') . ' promotion "' . $row->title . '"', $id);
    sl_json(['success' => true, 'message' => $on ? 'Promotion switched on' : 'Promotion switched off', 'redirect' => 'promos.php']);
}
if ($op !== 'save') sl_json(['success' => false, 'message' => 'Unknown action'], 400);

$txt = fn(string $k, int $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($_POST[$k] ?? ''))), 0, $max);
$title = $txt('title', 120);
$headline = $txt('headline', 190);
$details = mb_substr(trim((string) ($_POST['details'] ?? '')), 0, 1000);
$kind = in_array($_POST['kind'] ?? '', ['percent', 'amount', 'price'], true) ? $_POST['kind'] : '';
$value = is_numeric($_POST['value'] ?? null) ? round((float) $_POST['value'], 2) : null;
$when = function (string $k) {
    $v = str_replace('T', ' ', trim((string) ($_POST[$k] ?? '')));
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $v)) $v .= ':00';
    return preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $v) && strtotime($v) ? $v : null;
};
$starts = $when('starts');
$ends = $when('ends');
$theme = isset(cdp_promoThemes()[$_POST['theme'] ?? '']) ? $_POST['theme'] : 'sunset';
$code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($_POST['code'] ?? '')));
$code = substr($code, 0, 40);
$ids = ['category' => (int) ($_POST['category'] ?? 0), 'origin' => (int) ($_POST['origin'] ?? 0), 'destiny' => (int) ($_POST['destiny'] ?? 0)];
$active = (int) ($_POST['active'] ?? 1) === 1 ? 1 : 0;

$errors = [];
if ($title === '') $errors[] = 'Give the promotion a name.';
if ($kind === '') $errors[] = 'Choose how the price changes.';
if ($value === null || $value <= 0) $errors[] = 'Enter the discount (more than 0).';
elseif ($kind === 'percent' && $value >= 100) $errors[] = 'A percentage must be under 100.';
if (!$starts || !$ends) $errors[] = 'Set when the promotion starts and ends.';
elseif (strtotime($ends) <= strtotime($starts)) $errors[] = 'The end must be after the start.';
if ($ids['origin'] && $ids['destiny'] && $ids['origin'] === $ids['destiny']) $errors[] = 'Origin and destination are the same country.';
foreach (['category' => 'cdb_category', 'origin' => 'cdb_countries', 'destiny' => 'cdb_countries'] as $k => $t) {
    if ($ids[$k] && !cdp_opsOne("SELECT id FROM $t WHERE id = :id", [':id' => $ids[$k]])) $errors[] = 'Choose the ' . ($k === 'category' ? 'service' : ($k === 'origin' ? 'origin country' : 'destination country')) . ' from the list.';
}
if ($errors) sl_json(['success' => false, 'message' => implode(' ', $errors)], 422);

$b = [':t' => $title, ':h' => $headline, ':d' => $details, ':k' => $kind, ':v' => $value, ':c' => $ids['category'], ':o' => $ids['origin'], ':ds' => $ids['destiny'],
    ':s' => $starts, ':e' => $ends, ':th' => $theme, ':cd' => $code, ':a' => $active, ':u' => cdp_opsNow()];
if ($row) {
    cdp_opsX('UPDATE cdb_promos SET title = :t, headline = :h, details = :d, kind = :k, value = :v, category_id = :c, origin_id = :o, destiny_id = :ds,
              starts_at = :s, ends_at = :e, theme = :th, code = :cd, active = :a, updated_at = :u WHERE id = :id', $b + [':id' => $id]);
    $log('update', 'Changed promotion "' . $title . '"', $id);
    sl_json(['success' => true, 'message' => 'Promotion saved', 'redirect' => 'promos.php']);
}
cdp_opsX('INSERT INTO cdb_promos (title, headline, details, kind, value, category_id, origin_id, destiny_id, starts_at, ends_at, theme, code, active, created_by, created_at, updated_at)
          VALUES (:t, :h, :d, :k, :v, :c, :o, :ds, :s, :e, :th, :cd, :a, :by, :u, :u2)', $b + [':by' => (int) ($_SESSION['userid'] ?? 0), ':u2' => cdp_opsNow()]);
$new = (int) (cdp_opsOne('SELECT MAX(id) AS id FROM cdb_promos WHERE title = :t', [':t' => $title])->id ?? 0);
$log('create', 'Created promotion "' . $title . '"', $new);
sl_json(['success' => true, 'message' => 'Promotion created', 'redirect' => 'promos.php']);
