<?php
require_once 'loader.php';$user=new User();require_once 'helpers/sl_view.php';sl_gate();
require_once 'helpers/export_guard.php';if(!cdp_canExportData())cdp_exportDeny();
require_once 'helpers/customer_workspace.php';
$s=new CustomerWorkspace((new Conexion())->dbh,$user,(int)$_SESSION['userid']);$id=sl_userIs('client')?$s->actor:(int)($_GET['customer_id']??0);
try{$s->customer($id);}catch(DomainException $e){http_response_code(403);exit;}
if(!sl_tableExists('cdb_customer_contacts')){http_response_code(409);exit;}
header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="account-contacts.csv"');header('Cache-Control: private, no-store');
$out=fopen('php://output','w');fputcsv($out,['customer_id','first_name','last_name','email','phone','position'],',','"','');
foreach($s->contacts($id) as $r){$cells=[$id,$r->first_name,$r->last_name,$r->email,$r->phone,$r->position];$cells=array_map(fn($v)=>preg_match('/^[=+\-@\t\r]/',(string)$v)?"'".$v:$v,$cells);fputcsv($out,$cells,',','"','');}
