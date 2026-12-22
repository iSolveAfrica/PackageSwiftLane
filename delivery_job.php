<?php
require_once 'loader.php';$user=new User();$core=new Core();require_once 'helpers/sl_view.php';sl_gate();require_once 'helpers/delivery_service.php';
if(!sl_userIs('driver')){header('Location: error403.php');exit;}
header('Cache-Control: private, no-store');require_once 'views/sl/data/delivery.php';
$d=dl_jobData((int)$_SESSION['userid']);
// Today's planned route (helpers/route_planner.php): keep the stop in step after deliver/fail and show parcel details.
$d['rpParcels']=[];$d['rpStop']=null;
if(!empty($d['request'])&&sl_tableExists('cdb_rp_stops')&&is_file(CDP_ROOT.'/helpers/route_planner.php')){
    try{
        require_once CDP_ROOT.'/helpers/route_planner.php';
        $req=$d['request'];
        if(in_array($req->state,['delivered','failed','cancelled'],true)&&function_exists('rp_syncStopFromRequest'))rp_syncStopFromRequest((int)$req->id);
        if(function_exists('rp_parcelDetails'))foreach(array_map('intval',json_decode($req->parcel_json,true)?:[]) as $oid)$d['rpParcels'][]=rp_parcelDetails((string)$req->module,$oid);
        $d['rpStop']=sl_row("SELECT s.id, s.route_id, r.status AS route_status, s.seq, s.status, s.eta, s.window_start, s.window_end FROM cdb_rp_stops s JOIN cdb_rp_routes r ON r.id = s.route_id WHERE s.request_id = :q AND r.driver_id = :u AND s.status <> 'removed' ORDER BY s.id DESC",[':q'=>(int)$req->id,':u'=>(int)$_SESSION['userid']]);
    }catch(Throwable $e){error_log('delivery job route: '.$e->getMessage());}
}
// Phone: the rest of the run ("Coming up"), from the planned route when there is one, else the rider's open stops.
$d['run']=[];$d['runTotal']=0;
if(!empty($d['request'])&&function_exists('sl_isPhone')&&sl_isPhone()){
    require_once 'views/sl/data/riders.php';require_once 'views/sl/data/rider_ops.php';
    $rv=$d['rpStop']?(sl_driverAppData($user,$core)['rv']??null):null;$rid=(int)$d['request']->id;
    if($rv){$d['runTotal']=count($rv['stops']);foreach($rv['open_stops'] as $st)if($st['request_id']!==$rid)$d['run'][]=['name'=>$st['name'],'sub'=>($st['area']?:$st['address']),'at'=>$st['eta'],'no'=>'stop '.$st['seq'],'href'=>$st['job_url']];}
    else foreach(ro_data($user,$core)['open']??[] as $st)if($st['key']!=='d'.$rid)$d['run'][]=['name'=>$st['name'],'sub'=>$st['addr']?:$st['ref'],'at'=>'','no'=>$st['st'],'href'=>$st['href']];
}
sl_render('DeliveryJob',['id'=>'drvapp','title'=>'Delivery job','board'=>'Delivery','styles'=>['assets/swiftlane/route-map.css'],'scripts'=>['assets/swiftlane/pwa/handover.js','dataJs/sl/rider_position.js']],$d);
