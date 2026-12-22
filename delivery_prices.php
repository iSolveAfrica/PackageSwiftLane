<?php
/** Delivery requests that wait for a price (M-DelivPrice). The phone screen; a computer gets the same list of the delivery requests page. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/sl_device.php';
require_once 'views/sl/data/dispatch_screens.php';
ds_gate(dl_manager($user));
if (!sl_isPhone()) {
    header('Location: ' . ('delivery_dispatch.php?state=price'));
    exit;
}
sl_render('DeliveryPrices', sl_mxPage(['id' => 'deliverydispatch', 'title' => 'Price delivery requests', 'board' => '', 'plain' => true]), ds_pricesData());
