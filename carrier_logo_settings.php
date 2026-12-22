<?php
// *************************************************************************
// * Swiftlane - Carrier logos                                             *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// Settings → Carrier logos: the logo each shipping company (cdb_courier_com) shows in the carrier picker
// and wherever a carrier is listed. Upload a company's own picture and fit it to the 2:1 logo tile.
// Engine: helpers/carrier_logos.php · view: views/sl/pages/CarrierLogos.php · saves: ajax/sl/carrier_logo_ajax.php
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/csrf.php';
require_once 'helpers/carrier_logos.php';
sl_gate('view_courier_companies');

$ready = cdp_carrierUploadColumn();
$rows = sl_rows('SELECT * FROM cdb_courier_com ORDER BY name_com');
$carriers = [];
foreach ($rows as $r) {
    $id = (int) $r->id;
    $name = trim((string) $r->name_com);
    $key = cdp_carrierLogoKey($id, $name);
    $edit = $ready ? (json_decode((string) ($r->logo_edit ?? ''), true) ?: []) : [];
    $src = basename((string) ($edit['src'] ?? ''));
    $hasSrc = $src !== '' && is_file(cdp_carrierUploadDir() . '/' . $src);
    if (strpos($key, 'upload:') === 0) {
        $source = ['upload', 'Your upload'];
    } elseif ($key !== '') {
        $source = ['pack', 'Standard logo'];
    } elseif (($r->logo ?? '') === 'none') {
        $source = ['none', 'Logo turned off'];
    } else {
        $source = ['none', 'No logo yet'];
    }
    $carriers[] = [
        'id' => $id, 'name' => $name !== '' ? $name : ('#' . $id), 'key' => $key,
        'url' => $key !== '' ? cdp_carrierLogoUrl($key) : '', 'source' => $source,
        'upload' => strpos($key, 'upload:') === 0 || (trim((string) ($r->logo_file ?? '')) !== ''),
        'off' => ($r->logo ?? '') === 'none',
        'edit' => $hasSrc ? $edit + ['srcUrl' => cdp_asset(cdp_carrierUploadRel($src))] : null,
    ];
}

$d = [
    'carriers' => $carriers,
    'ready' => $ready,
    'canEdit' => $ready && $user->cdp_hasPermission('edit_courier_company'),
    'catalog' => 'catalog.php?c=courier_company',
    'counts' => [
        'upload' => count(array_filter($carriers, fn($c) => $c['source'][0] === 'upload')),
        'pack' => count(array_filter($carriers, fn($c) => $c['source'][0] === 'pack')),
        'none' => count(array_filter($carriers, fn($c) => $c['source'][0] === 'none')),
    ],
];
// Phone: ?fit=ID opens the full-screen editor of one carrier (views/sl/phone/CarrierLogos.php); computers use the box on this page.
$fit = (int) ($_GET['fit'] ?? 0);
$d['fit'] = null;
if ($fit && $d['canEdit']) {
    foreach ($carriers as $c) if ($c['id'] === $fit) $d['fit'] = $c;
    if ($d['fit']) { // the latest shipment this carrier brought, only for someone who may open shipments
        $d['fit']['parcel'] = $user->cdp_hasPermission('view_shipment_list')
            ? sl_row("SELECT order_prefix, order_no FROM cdb_add_order WHERE order_courier = :c AND COALESCE(is_deleted, 0) = 0 ORDER BY order_id DESC LIMIT 1", [':c' => $fit]) : null;
    }
}
sl_render('CarrierLogos', ['id' => 'carrierlogos', 'title' => 'Carrier logos', 'board' => 'CarrierLogos', 'scripts' => ['dataJs/sl/carrier_logos.js']], $d);
