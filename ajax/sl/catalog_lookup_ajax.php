<?php
/**
 * Search in the parent list of a lookup list (country of a state, state of a city), for the phone screen of catalog.php.
 * Read only. The same permission as the list itself. Answers at most 30 rows: {v: id, l: name, s: country of a state}.
 */
require_once __DIR__ . '/../../loader.php';
require_once __DIR__ . '/../../helpers/ajax_guard.php';
require_once __DIR__ . '/../../helpers/sl_view.php';
require_once __DIR__ . '/../../helpers/sl_catalogs.php';
require_login();
$cat = sl_catalog((is_string($_GET['c'] ?? null) ? $_GET['c'] : ''));
$col = $cat['filter'] ?? '';
if (!$cat || $col === '' || ($cat['fields'][$col][1] ?? '') !== 'lookup') {
    sl_json(['success' => false, 'message' => 'Unknown list'], 404);
}
require_permission($cat['perm']['view']);
[$table, $val, $lab] = $cat['fields'][$col][3];
$q = mb_substr(trim((is_string($_GET['q'] ?? null) ? $_GET['q'] : '')), 0, 60);
$state = $table === 'cdb_states';
$like = strtr($q, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']);
$sql = "SELECT t.`$val` AS v, t.`$lab` AS l" . ($state ? ', c.name AS s' : ", '' AS s") . " FROM `$table` t" . ($state ? ' LEFT JOIN cdb_countries c ON c.id = t.country_id' : '')
    . ($q !== '' ? " WHERE t.`$lab` LIKE :q" . ($state ? ' OR c.name LIKE :q2' : '') : '') . ($q !== '' ? " ORDER BY t.`$lab` LIKE :q3 DESC, t.`$lab`" : " ORDER BY t.`$lab`") . ' LIMIT 31';
$b = $q !== '' ? [':q' => '%' . $like . '%', ':q3' => $like . '%'] + ($state ? [':q2' => $like . '%'] : []) : [];
$rows = array_map(fn($r) => ['v' => (int) $r->v, 'l' => (string) $r->l, 's' => (string) $r->s], sl_rows($sql, $b));
sl_json(['success' => true, 'more' => count($rows) > 30, 'rows' => array_slice($rows, 0, 30)]);
