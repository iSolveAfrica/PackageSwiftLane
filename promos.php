<?php
// Promotions (views/sl/pages/Promos.php): time-limited price cuts customers see on every page (helpers/promos.php).
require_once 'loader.php'; $user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/promos.php';
$canEdit = !sl_userIs('client') && !sl_userIs('driver') && $user->cdp_hasPermission('manage_taxes_and_fees');
$canView = $canEdit || (!sl_userIs('client') && !sl_userIs('driver') && $user->cdp_hasPermission(['view_tools', 'manage_freight']));
if (!$canView) { header('Location: error403.php'); exit; }
$want = $_GET['edit'] ?? (isset($_GET['new']) ? 'new' : '');
$edit = null;
if ($canEdit && $want !== '') {
    cdp_promoEnsure();
    $edit = $want === 'new' ? null : cdp_opsOne('SELECT * FROM cdb_promos WHERE id = :id', [':id' => (int) $want]);
    if (!$edit) {
        $edit = (object) ['id' => 0, 'title' => '', 'headline' => '', 'details' => '', 'kind' => 'percent', 'value' => '', 'category_id' => 0, 'origin_id' => 0, 'destiny_id' => 0,
            'starts_at' => date('Y-m-d H:i:00'), 'ends_at' => date('Y-m-d 23:59:00', strtotime('+7 days')), 'theme' => 'sunset', 'code' => '', 'active' => 1];
    }
}
$rows = cdp_promoAll();
$sym = (string) (($core->for_symbol ?? '') ?: '$');
foreach ($rows as $r) {
    $r->offer = cdp_promoOffer($r, 'lb', $sym);
    $r->scope = cdp_promoScope($r);
    $std = (float) ($core->value_weight ?? 0);
    $r->example = $std > 0 ? [$std, cdp_promoPrice($r, $std)] : null;
}
sl_render('Promos', ['id' => 'promos', 'title' => 'Promotions', 'board' => 'Promos', 'styles' => ['assets/swiftlane/promo.css']], [
    'rows' => $rows, 'edit' => $edit, 'canEdit' => $canEdit, 'sym' => $sym,
    'themes' => cdp_promoThemes(),
    'countries' => sl_rows('SELECT id, name, is_active FROM cdb_countries ORDER BY is_active DESC, name'),
    'cats' => sl_rows('SELECT id, name_item FROM cdb_category ORDER BY id'),
    'standard' => (float) ($core->value_weight ?? 0),
]);
