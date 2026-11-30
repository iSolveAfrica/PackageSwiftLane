<?php
require_once __DIR__.'/../../loader.php';require_once CDP_ROOT.'/helpers/ajax_guard.php';require_once CDP_ROOT.'/helpers/sl_view.php';require_once CDP_ROOT.'/helpers/rbac.php';require_once CDP_ROOT.'/helpers/internal_chat.php';require_login();
$core=new Core();header('Cache-Control: no-store');
if(!ic_canUse($user))sl_json(['success'=>false,'message'=>'Employee access required'],403);
if(!sl_tableExists('cdb_internal_chat_events'))sl_json(['success'=>false,'message'=>'Open Internal Chat to install its database tables'],409);
$method=$_SERVER['REQUEST_METHOD']??'GET';$op=is_string(($_POST+$_GET)['op']??null)?($_POST+$_GET)['op']:'';
$read=in_array($op,['list','directory','messages'],true);
if(($read&&$method!=='GET')||(!$read&&$method!=='POST'))sl_json(['success'=>false,'message'=>'Invalid method'],405);
if(!$read&&defined('CDP_APP_MODE_DEMO')&&CDP_APP_MODE_DEMO)sl_json(['success'=>false,'message'=>'Demo mode: chat changes disabled'],403);
$uid=(int)$_SESSION['userid'];if($read||$op==='read')$GLOBALS['cdp_activity_logged']=true;
if(function_exists('cdp_reqmSkip'))cdp_reqmSkip();
// CSRF has already been checked for POST. Polling must not lock other tabs.
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
$s=new InternalChat((new Conexion())->dbh,$uid,ic_roleIds());$stored=null;
try{
 $s->employee($uid);$in=$read?$_GET:$_POST;
 foreach(['chat_id','after','before','target','last_id'] as $field)if(isset($in[$field])&&(!is_scalar($in[$field])||!preg_match('/^\d{1,18}$/',(string)$in[$field])))throw new DomainException('Invalid reference');
 $id=(int)($in['chat_id']??0);
 switch($op){
 case 'list':$out=['chats'=>$s->list()];break;
 case 'directory':$out=['employees'=>$s->directory()];break;
 case 'messages':$out=$s->messages($id,(int)($in['after']??0),(int)($in['before']??0));break;
 case 'create':$members=$_POST['members']??[];if(!is_array($members))throw new DomainException('Select employees');$out=['chat_id'=>$s->create(ic_text($_POST['kind']??'',8,true),ic_text($_POST['title']??'',120),$members)];break;
 case 'read':$s->read($id,(int)($_POST['last_id']??0));$out=[];break;
 case 'manage':$s->manage($id,ic_text($_POST['action']??'',20,true),(int)($_POST['target']??0),ic_text($_POST['title']??'',120));$out=[];break;
 case 'send':
  $s->requireMember($id);$file=null;$upload=$_FILES['media']??null;
  if($upload&&($upload['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
   if(($upload['error']??1)!==UPLOAD_ERR_OK||!is_uploaded_file($upload['tmp_name']))throw new DomainException('Upload failed. Check the server upload limit and try again');
   $bytes=(int)filesize($upload['tmp_name']);$mime=(new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);$type=ic_mediaType((string)$mime,ic_text($_POST['media_kind']??'',12),$bytes);
   $key=bin2hex(random_bytes(24));$stored=ic_storageDir().'/'.$key;
   if(!move_uploaded_file($upload['tmp_name'],$stored))throw new RuntimeException('Cannot save private media');chmod($stored,0600);
   $name=basename(str_replace('\\','/',(string)$upload['name']));$name=preg_replace('/[\x00-\x1F\x7F]/','',$name);$name=$name?:'Media attachment';$name=preg_match('//u',$name)?preg_replace('/^(.{0,180}).*$/us','$1',$name):'Media attachment';
   $file=$type+['key'=>$key,'name'=>$name];
  }
  $sent=$s->send($id,ic_text($_POST['client_key']??'',64,true),ic_text($_POST['body']??'',8000),$file);
  if($stored&&($sent['file_key']??null)!==($file['key']??null)){@unlink($stored);}$stored=null;
  $out=['message_id'=>(int)$sent['id']];break;
 default:throw new DomainException('Unknown action');
 }
 sl_json(['success'=>true]+$out);
}catch(DomainException $e){if($stored)@unlink($stored);sl_json(['success'=>false,'message'=>$e->getMessage()],422);}
catch(Throwable $e){if($stored)@unlink($stored);error_log('Internal chat: '.$e->getMessage());sl_json(['success'=>false,'message'=>'Chat is temporarily unavailable. Please retry.'],503);}
