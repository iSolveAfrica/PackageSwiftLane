<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('CDP_ROOT',dirname(__DIR__,2));
require CDP_ROOT.'/helpers/customer_actions.php';
function check($yes,$message){if(!$yes)throw new RuntimeException($message);}
$queries=[];$scope=[];
function sl_row($sql,$bind){global $queries;$queries[]=[$sql,$bind];return (object)['id'=>$bind[':u'],'agency_id'=>7];}
function sl_rows($sql,$bind){global $queries;$queries[]=[$sql,$bind];return [];}
function sl_tableExists($name){return in_array($name,['cdb_delivery_requests','cdb_pre_alert'],true);}
function cdp_getAgencyContext(){global $scope;return $scope;}
function cdp_financeEnabled(){return false;}
class Viewer{public $logged_in=true;public $userlevel=1;public $perms=[];function cdp_hasPermission($p){return (bool)array_intersect((array)$p,$this->perms);}}
$_SESSION=['userid'=>10];$u=new Viewer();
check(sl_customerActionsAllowed($u,10),'Own account allowed');
check(!sl_customerActionsAllowed($u,11),'Other customer denied');
check(sl_customerActions($u,new stdClass(),11)['allowed']===false && !$queries,'Denied action reads no source records');
$u->logged_in=false;check(!sl_customerActionsAllowed($u,10),'Signed out denied');$u->logged_in=true;
$u->userlevel=3;check(!sl_customerActionsAllowed($u,10),'Staff needs customer permission');
$u->perms=['view_client_list'];$scope=['is_restricted'=>true,'agency_id'=>8];check(!sl_customerActionsAllowed($u,10),'Other agency denied');
$scope['agency_id']=0;check(!sl_customerActionsAllowed($u,10),'Missing restricted agency fails closed');
$scope['agency_id']=7;check(sl_customerActionsAllowed($u,10),'Assigned agency allowed');
$queries=[];sl_customerActions($u,new stdClass(),10);check(count($queries)===1,'No delivery, pre-alert or finance queries without grants');
$u->perms=['view_client_list','dispatch_riders','prealert_list'];$queries=[];sl_customerActions($u,new stdClass(),10);
foreach(array_slice($queries,1) as [$sql,$bind]){check(($bind[':u']??null)===10,'Every source restricted to selected customer');if(str_contains($sql,'cdb_delivery_requests'))check(($bind[':agency']??null)===7,'Delivery agency scope');}
$now=strtotime('2026-11-30 12:00:00');
$delivery=fn($id,$state,$expiry)=>(object)['id'=>$id,'state'=>$state,'expires_at'=>$expiry];
$prealert=fn($id,$state,$invoice)=>(object)['pre_alert_id'=>$id,'tracking'=>'TRACK & <x>','is_package'=>$state,'url_invoice'=>$invoice];
$bills=[['kind'=>'order','oid'=>5,'no'=>'AIR5','settled'=>false,'balance'=>30,'staffHref'=>'courier_view.php?id=5'],['kind'=>'consol','cid'=>9,'no'=>'C9','settled'=>true,'balance'=>0]];
$rows=sl_customerActionRows($bills,[$delivery(1,'quoted','2026-11-30 13:00:00'),$delivery(2,'quoted','2026-11-30 11:00:00'),$delivery(3,'failed',null),$delivery(4,'delivered',null)],[$prealert(1,0,''),$prealert(2,1,''),$prealert(3,0,'invoice.pdf')],false,$now);
check(count($rows)===5,'Only unresolved actionable records');check($rows[0]['key']==='delivery-3','Failed delivery first');
$by=array_column($rows,null,'key');check($by['delivery-2']['href']==='delivery_request.php','Expired quote must request new price');check(str_contains($by['delivery-1']['href'],'id=1'),'Valid quote opens approval');check(str_contains($by['prealert-1']['href'],'%26') && str_contains($by['prealert-1']['href'],'open=1'),'Invoice link encodes tracking and opens correct record');
$staff=sl_customerActionRows($bills,[$delivery(1,'quoted','2026-11-30 13:00:00')],[],true,$now);check($staff[0]['href']==='delivery_dispatch.php?state=all&id=1','Staff gets scoped dispatch detail');check($staff[1]['href']==='courier_view.php?id=5','Staff gets shipment billing detail');
check(sl_customerActionRows([],[],[],false,$now)===[],'Resolved sources produce empty state');
echo "PASS: ownership, agency, source grants, resolved records, priority, quote expiry and customer/staff links\n";
