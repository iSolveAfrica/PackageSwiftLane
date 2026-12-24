<?php
require_once 'loader.php';$user=new User();$core=new Core();
require_once 'helpers/sl_view.php';sl_gate();
require_once 'helpers/customer_workspace.php';
$s=new CustomerWorkspace((new Conexion())->dbh,$user,(int)$_SESSION['userid']);
$client=(int)$user->userlevel===1;
$id=$client?(int)$_SESSION['userid']:(int)($_GET['customer_id']??0);
try{$owner=$s->customer($id);}catch(DomainException $e){header('Location: error403.php?from=customer_workspace');exit;}
$ready=sl_tableExists('cdb_customer_accounts');
$d=['ready'=>$ready,'id'=>$id,'client'=>$client,'canEdit'=>$client||$user->cdp_hasPermission('edit_client'),'contacts'=>[],'locations'=>[],'groups'=>[],'members'=>[],'events'=>[],'requests'=>[],'account'=>null,'invites'=>[],'delegations'=>[],'duplicates'=>[]];
if($ready){
 $d['account']=$s->sql('SELECT * FROM cdb_customer_accounts WHERE customer_id=?',[$id])->fetch(PDO::FETCH_OBJ);
 $d['contacts']=$s->contacts($id);$d['locations']=$s->locations($id);
 $d['events']=$s->sql('SELECT e.*,u.fname,u.lname FROM cdb_customer_workspace_events e LEFT JOIN cdb_users u ON u.id=e.actor_id WHERE e.customer_id=? ORDER BY e.id DESC LIMIT 100',[$id])->fetchAll(PDO::FETCH_OBJ);
 if(sl_tableExists('cdb_delivery_requests'))$d['requests']=$s->sql('SELECT id,address,contact_name FROM cdb_delivery_requests WHERE customer_id=? AND place_id <> \'\' ORDER BY id DESC LIMIT 50',[$id])->fetchAll(PDO::FETCH_OBJ);
 if(!$client){
  $d['name']=trim(implode(' ',(array)$s->sql('SELECT fname,lname FROM cdb_users WHERE id=?',[$id])->fetch(PDO::FETCH_NUM)));
  $d['groups']=$s->sql('SELECT * FROM cdb_customer_groups ORDER BY name')->fetchAll(PDO::FETCH_OBJ);
  $d['members']=$s->sql('SELECT group_id FROM cdb_customer_group_members WHERE customer_id=?',[$id])->fetchAll(PDO::FETCH_COLUMN);
  $agency='';$args=[$id,$owner->email,$id];$scope=cdp_getAgencyContext();if(!empty($scope['is_restricted'])){$agency=' AND agency_id=?';$args[]=(int)$scope['agency_id'];}
  $d['duplicates']=$s->sql('SELECT id,fname,lname,email FROM cdb_users WHERE userlevel=1 AND id<>? AND (LOWER(email)=LOWER(?) OR (phone <> \'\' AND phone=(SELECT phone FROM cdb_users WHERE id=?)))'.$agency.' LIMIT 20',$args)->fetchAll(PDO::FETCH_OBJ);
 }else{
  $d['invites']=$s->sql('SELECT c.*,a.company FROM cdb_customer_contacts c JOIN cdb_customer_accounts a ON a.customer_id=c.customer_id WHERE LOWER(c.email)=LOWER(?) AND c.active=1 AND c.portal_user_id IS NULL AND a.account_type=\'business\'',[$owner->email])->fetchAll(PDO::FETCH_OBJ);
  $d['delegations']=$s->sql('SELECT c.id,c.customer_id,c.resources,a.company FROM cdb_customer_contacts c JOIN cdb_customer_accounts a ON a.customer_id=c.customer_id WHERE c.portal_user_id=? AND c.active=1 AND c.accepted_at IS NOT NULL AND a.account_type=\'business\'',[$s->actor])->fetchAll(PDO::FETCH_OBJ);
 }
}
sl_render('CustomerWorkspace',['id'=>'customerworkspace','title'=>'Customer account details','board'=>'CustomerWorkspace','scripts'=>['dataJs/sl/customer_workspace.js'],'styles'=>['assets/swiftlane/customer-workspace.css']],$d);
