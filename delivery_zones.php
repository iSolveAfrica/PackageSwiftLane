<?php
/** Delivery zones (M-DelivZones). The phone screen; a computer gets the delivery settings. */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
require_once 'helpers/sl_device.php';
require_once 'views/sl/data/dispatch_screens.php';
ds_gate(dl_manager($user) && !dl_agency() && $user->cdp_hasPermission(['manage_freight', 'manage_rider_fees']));
if (!sl_isPhone()) {
    header('Location: ' . ('delivery_settings.php#zones'));
    exit;
}
sl_render('DeliveryZones', sl_mxPage(['id' => 'deliverysettings', 'title' => 'Delivery zones', 'board' => '', 'plain' => true]), ds_zonesData());
