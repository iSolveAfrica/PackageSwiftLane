<?php
/**
 * Shipping label preview (design: M-CLabel): a customer's own shipment label, 4 × 6 in or 1 × 2 in, with print, share and
 * download. Printing opens print_label_ship.php (the real label document); this page is the in-app preview around it.
 * ?id=N · &size=46|12 · &copies=1..10 · &type=air|sea
 */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
sl_gate('print_label');
require_once 'helpers/sl_mx.php';
require_once 'views/sl/data/shipping_label.php';
$d = sl_shippingLabelData($user, $core, (int) ($_GET['id'] ?? 0), (string) ($_GET['size'] ?? ''), (int) ($_GET['copies'] ?? 1), (string) ($_GET['type'] ?? 'air'));
if (!empty($d['missing'])) { http_response_code(404); }
sl_render('ShippingLabel', sl_mxPage(['id' => 'air', 'title' => 'Shipping label', 'board' => 'ShippingLabel']), $d);
