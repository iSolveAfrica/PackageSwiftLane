<?php
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
if (!sl_userIs('client')) {
    header('Location: error403.php?from=my_parcels');
    exit;
}
require_once 'views/sl/data/portal.php';
require_once 'helpers/sl_phone.php';

$owner = (int) $_SESSION['userid'];
$filter = $_GET['filter'] ?? 'active';
if (!in_array($filter, ['active', 'ready', 'delivered', 'all'], true)) $filter = 'active';
$q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$per = 12;
$screen = sl_phoneView('MyParcels');
$counts = $screen !== '' ? sl_portalCounts($owner, $q) : [];
$count = $counts[$filter] ?? sl_portalCount($owner, $q, $filter);
$page = max(1, min((int) ceil($count / $per), (int) ($_GET['page'] ?? 1)));
$d = compact('filter', 'q', 'per', 'page', 'count', 'counts');

// The phone template loads ranked cards. Only the desktop has mode summaries.
if ($count && !str_ends_with($screen, '/phone/MyParcels.php')) {
    $d['rows'] = sl_portalShipments($owner, $per, ($page - 1) * $per, $q, $filter);
} else {
    $d['rows'] = [];
}
$d['modes'] = [];
if ($screen === '') {
    if ($user->cdp_hasPermission('view_shipment_list')) $d['modes'][] = sl_clientModeInsights($owner, 'air');
    if ($user->cdp_hasPermission('view_package_list')) $d['modes'][] = sl_clientModeInsights($owner, 'sea');
}
sl_render('MyParcels', ['id' => 'parcels', 'title' => 'My parcels', 'board' => 'MyParcels'], $d);
