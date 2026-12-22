<?php
// Load check: scan the parcels of one consolidation as they are loaded (?id=&t=air|sea; without an id, choose one).
// Phone screen views/sl/phone/LoadCheck.php; scans go to ajax/sl/wh_scan_ajax.php.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
$slT = ($_GET['t'] ?? '') === 'sea' ? 'sea' : 'air';
$slId = is_scalar($_GET['id'] ?? null) ? (int) $_GET['id'] : 0;
sl_gate($slId ? ($slT === 'sea' ? ['view_consolidate_package', 'view_consolidate_package_list'] : ['view_consolidate', 'view_consolidate_list']) : ['view_consolidate', 'view_consolidate_list', 'view_consolidate_package', 'view_consolidate_package_list']);
require_once 'views/sl/data/wh_phone.php';
sl_wpStaffOnly();
sl_wpModule('consolidate_list.php');
$slL = $slId ? sl_wpLoad($slT, $slId) : null;
sl_wpPhoneOnly($slL ? $slL['href'] : sl_route('Consolidations'));
if ($slId && !$slL) http_response_code(404);
sl_render('LoadCheck', ['title' => 'Load check', 'board' => ''], ['id' => $slId, 't' => $slT, 'L' => $slL, 'open' => $slL ? [] : sl_wpLoads('load')]);
