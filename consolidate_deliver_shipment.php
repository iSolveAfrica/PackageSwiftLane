<?php
// Hand over (deliver / picked up) - Swift Lane UI: views/sl/pages/Handover.php.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('deliver_consolidate');
// Same scope as consolidate_edit.php: a consolidation of another branch reads as missing.
require_once 'views/sl/data/ops_common.php';
$slCon = sl_row('SELECT consolidate_id, agency, sender_id, driver_id FROM cdb_consolidate WHERE consolidate_id = :id', [':id' => (int) ($_GET['id'] ?? 0)]);
if ($slCon && !sl_opsInScope($slCon)) { header('Location: ' . sl_route('Consolidations', ['mode' => 'air'])); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // The old view's POST handler, moved verbatim (views/sl/handlers/consolidate_deliver.php); replies JSON.
    require_once 'helpers/sl_legacy_post.php';
    $db = new Conexion;
    sl_legacyPostBegin();
    include 'views/sl/handlers/consolidate_deliver.php';
    sl_legacyPostEnd($errors ?? [], ['message' => 'Hand-over saved']);
}
require_once 'views/sl/data/ops_forms.php';
$d = sl_handoverData($user, $core, 'consol', (int) ($_GET['id'] ?? 0));
sl_render('Handover', ['id' => 'consol_air', 'title' => 'Hand over ' . $d['sum']['track'], 'board' => 'HandOut', 'styles' => ['assets/swiftlane/pages/ops.css'], 'scripts' => ['dataJs/sl/ops_forms.js']], $d);
