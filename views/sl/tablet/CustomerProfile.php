<?php
/** One customer on a tablet, opened from another screen (customer_view.php). The same pane as beside the list. $d = sl_customerProfileData(). */
require_once __DIR__ . '/_freight.php';
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
require_once CDP_ROOT . '/views/sl/data/ops_common.php';
$slPhone['nav'] = 'staff';
$keep = $_GET; $_GET = ['tab' => 'pay']; $c = sl_customerProfileData($user, $core, (int) $d['id']) ?: $d; $_GET = $keep;
?>
<?= sl_ftCss() . sl_tabletTop('Customer', '', '', sl_route('Customers')) ?>
<main class="tc fit"><section class="pn ft-wb" style="flex:1" aria-label="Customer"><?php include __DIR__ . '/_customer.php'; ?></section></main>
