<?php
require_once __DIR__.'/../../loader.php';
require_once CDP_ROOT.'/helpers/ajax_guard.php';
require_once CDP_ROOT.'/helpers/sl_view.php';
require_once CDP_ROOT.'/helpers/customer_workspace.php';
require_login();
if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST')sl_json(['success'=>false],405);
if(defined('CDP_APP_MODE_DEMO')&&CDP_APP_MODE_DEMO)sl_json(['success'=>false,'message'=>'Demo mode: changes disabled'],403);
header('Cache-Control: no-store');
$s=new CustomerWorkspace((new Conexion())->dbh,$user,(int)$_SESSION['userid']);
$op=is_string($_POST['op']??null)?$_POST['op']:'';$id=(int)($_POST['customer_id']??0);
try{
 if(!sl_tableExists('cdb_customer_accounts'))throw new DomainException('The customer workspace database upgrade is required');
 if(in_array($op,['import_preview','import_apply'],true)){
  if((int)$user->userlevel===1||!$user->cdp_hasPermission(['edit_client']))throw new DomainException('Customer edit permission required');
  if($op==='import_preview'){
   $file=$_FILES['csv']??[];if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name'])||($file['size']??0)>524288)throw new DomainException('Choose a CSV under 512 KB');
   $text=file_get_contents($file['tmp_name']);$rows=cw_parseCsv($text);
   $s->importPreview($rows);
   $key=hash('sha256',$s->actor.'|'.$text);$_SESSION['cw_import']=['key'=>$key,'rows'=>$rows,'expires'=>time()+1800];
   $summary=array_map(fn($r)=>['customer_id'=>$r['customer_id'],'name'=>$r['contact']['first_name'].' '.$r['contact']['last_name'],'email'=>$r['contact']['email']],$rows);
   sl_json(['success'=>true,'message'=>count($rows).' contacts validated; no portal permissions will be granted by import.','preview'=>$summary,'source_key'=>$key]);
  }
  $preview=$_SESSION['cw_import']??null;$key=cw_text($_POST,'source_key',64,true);
  if(!$preview||$preview['expires']<time()||!hash_equals($preview['key'],$key))throw new DomainException('Preview expired. Upload and preview again.');
  if(cw_text($_POST,'confirmation',10,true)!=='IMPORT')throw new DomainException('Type IMPORT to apply this preview');
  $result=$s->importApply($preview['rows'],$key);
  sl_json($result);
 }
 switch($op){
 case 'account':$s->account($id,$_POST);break;
 case 'contact_save':$s->saveContact($id,$_POST);break;
 case 'contact_toggle':$s->toggleContact($id,$_POST);break;
 case 'accept':$s->accept((int)($_POST['id']??0));break;
 case 'location_save':$s->saveLocation($id,$_POST);break;
 case 'location_remove':$s->removeLocation($id,$_POST);break;
 case 'group':$s->group($id,$_POST);break;
 default:throw new DomainException('Unknown action');
 }
 sl_json(['success'=>true,'message'=>'Saved.','reload'=>true]);
}catch(DomainException $e){sl_json(['success'=>false,'message'=>$e->getMessage()],422);}
catch(PDOException $e){error_log('Customer workspace write failed: '.$e->getCode());sl_json(['success'=>false,'message'=>$e->getCode()==='23000'?'This record already exists. Refresh and edit it.':'Could not save. Refresh and retry.'],409);}
