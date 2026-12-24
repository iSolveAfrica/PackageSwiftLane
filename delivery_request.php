<?php
require_once 'loader.php';$user=new User();$core=new Core();require_once 'helpers/sl_view.php';sl_gate();
require_once 'helpers/delivery_service.php';
if(!sl_userIs('client')){header('Location: error403.php?from=delivery_request');exit;}
header('Cache-Control: private, no-store');
require_once 'views/sl/data/delivery.php';
$deliveryData=dl_customerData((int)$_SESSION['userid']);
$deliveryData['savedLocations']=[];$deliveryData['repeatLocation']=null;
if(sl_tableExists('cdb_customer_locations')) $deliveryData['savedLocations']=sl_rows("SELECT * FROM cdb_customer_locations WHERE customer_id=:u AND active=1 AND purpose='shipping' ORDER BY is_default DESC,id DESC",[':u'=>(int)$_SESSION['userid']]);
$locationId=(int)($_GET['location']??0);
foreach($deliveryData['savedLocations'] as $location)if($locationId===(int)$location->id)$deliveryData['repeatLocation']=$location;
if(!$locationId && !$deliveryData['repeatLocation'])foreach($deliveryData['savedLocations'] as $location)if($location->is_default){$deliveryData['repeatLocation']=$location;break;}
$repeatId=(int)($_GET['repeat']??0);
if($repeatId&&sl_tableExists('cdb_delivery_requests'))$deliveryData['repeatLocation']=sl_row('SELECT * FROM cdb_delivery_requests WHERE id=:id AND customer_id=:u', [':id'=>$repeatId,':u'=>(int)$_SESSION['userid']]);
sl_render('DeliveryRequest' ,['id'=>'deliveries','title'=>'Request delivery','board'=>'Delivery','scripts'=>['dataJs/sl/delivery.js']],$deliveryData);
