<?php
// Settings › Status pictures: the illustration shown on load plans for each shipment status, air and sea.
require_once 'loader.php'; $user = new User(); $core = new Core();
require_once 'helpers/sl_view.php'; require_once 'helpers/sl_mx.php';
// ?id=N&t=air|sea: the pictures of one consolidation, with that load's parcels (phone screen ConsolidationPictures).
if (isset($_GET['id'])) {
    $slT = ($_GET['t'] ?? '') === 'sea' ? 'sea' : 'air';
    $slId = is_scalar($_GET['id']) ? (int) $_GET['id'] : 0;
    sl_gate($slT === 'sea' ? ['view_consolidate_package', 'view_consolidate_package_list'] : ['view_consolidate', 'view_consolidate_list']);
    require_once 'views/sl/data/wh_phone.php';
    sl_wpStaffOnly();
    sl_wpModule('consolidate_list.php');
    $slL = sl_wpLoad($slT, $slId);
    sl_wpPhoneOnly($slL ? $slL['href'] : sl_route('Consolidations'));
    if (!$slL) http_response_code(404);
    require_once 'helpers/cargo_art.php';
    sl_render('ConsolidationPictures', ['id' => 'statuspics', 'title' => 'Status pictures', 'board' => ''], ['L' => $slL, 'art' => sl_cargoArtOf($slT === 'sea'), 'rows' => sl_cargoArtRows(), 'canSet' => $user->cdp_hasPermission('view_tools')]);
    exit;
}
sl_gate('view_tools');
require_once 'views/sl/data/ops_common.php';
require_once 'helpers/cargo_art.php';
sl_render('StatusPictures', ['id' => 'statuspics', 'title' => 'Status pictures', 'board' => ''], ['rows' => sl_cargoArtRows(), 'art' => sl_cargoArt()]);
