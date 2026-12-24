<?php
require_once __DIR__.'/../../loader.php';require_once CDP_ROOT.'/helpers/ajax_guard.php';require_once CDP_ROOT.'/helpers/sl_view.php';require_once CDP_ROOT.'/helpers/rbac.php';require_once CDP_ROOT.'/helpers/internal_chat.php';require_once CDP_ROOT.'/helpers/internal_chat_plus.php';require_login();
$core=new Core();header('Cache-Control: no-store');
if(!ic_canUse($user))sl_json(['success'=>false,'message'=>'Employee access required'],403);
if(!sl_tableExists('cdb_internal_chat_events'))sl_json(['success'=>false,'message'=>'Open Internal Chat to install its database tables'],409);
$method=$_SERVER['REQUEST_METHOD']??'GET';$op=is_string(($_POST+$_GET)['op']??null)?($_POST+$_GET)['op']:'';
$read=in_array($op,['list','directory','messages','polls','prefs','lookup'],true);
if(($read&&$method!=='GET')||(!$read&&$method!=='POST'))sl_json(['success'=>false,'message'=>'Invalid method'],405);
if(!$read&&defined('CDP_APP_MODE_DEMO')&&CDP_APP_MODE_DEMO)sl_json(['success'=>false,'message'=>'Demo mode: chat changes disabled'],403);
$uid=(int)$_SESSION['userid'];if($read||$op==='read')$GLOBALS['cdp_activity_logged']=true;
if(function_exists('cdp_reqmSkip'))cdp_reqmSkip();
// CSRF has already been checked for POST. Polling must not lock other tabs.
if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
$s=new InternalChat((new Conexion())->dbh,$uid,ic_roleIds());$stored=null;
try{
 $s->employee($uid);$in=$read?$_GET:$_POST;
 ic_plusInstall($s->db);foreach(['chat_id','after','before','target','last_id','message_id'] as $field)if(isset($in[$field])&&(!is_scalar($in[$field])||!preg_match('/^\d{1,18}$/',(string)$in[$field])))throw new DomainException('Invalid reference');
 $id=(int)($in['chat_id']??0);
 switch($op){
 case 'list':ic_announceChat($s);$out=['chats'=>$s->list(),'can_announce'=>ic_canAnnounce()];break;
 case 'polls':$out=['polls'=>ic_polls($s,$id)];break;
 case 'poll_create':$opts=$_POST['options']??[];if(!is_array($opts))throw new DomainException('Add poll options');$mid=ic_pollCreate($s,$id,(string)($_POST['question']??''),$opts,!empty($_POST['multi']));ic_notify($s->db,$id,$uid,'📊 Poll: '.(string)$_POST['question']."\n- ".implode("\n- ",array_filter(array_map('strval',$opts))));$out=['message_id'=>$mid];break;
 case 'poll_vote':$c=$_POST['choices']??[];ic_pollVote($s,(int)($in['message_id']??0),is_array($c)?$c:[$c]);$out=[];break;
 case 'poll_close':ic_pollClose($s,(int)($in['message_id']??0));$out=[];break;
 case 'lookup':$out=['info'=>ic_lookup($s,$user,(string)($_GET['q']??''))];break;
 case 'prefs':$out=['prefs'=>ic_prefs($s,$uid)];break;
 case 'prefs_save':$out=['prefs'=>ic_prefsSave($s,$uid,$_POST)];break;
 case 'directory':$out=['employees'=>$s->directory()];break;
 case 'messages':$out=$s->messages($id,(int)($in['after']??0),(int)($in['before']??0));break;
 case 'create':$members=$_POST['members']??[];if(!is_array($members))throw new DomainException('Select employees');$out=['chat_id'=>$s->create(ic_text($_POST['kind']??'',8,true),ic_text($_POST['title']??'',120),$members)];break;
 case 'ai':
  $s->requireMember($id);$mode=ic_text($_POST['mode']??'',10,true);if(!in_array($mode,['refine','suggest'],true))throw new DomainException('Unknown action');
  require_once CDP_ROOT.'/helpers/ai_assistant.php';require_once CDP_ROOT.'/helpers/ai_assistant_llm.php';
  if(!function_exists('cdp_aiConfigured')||!cdp_aiConfigured())throw new DomainException('Mr. GEE is not set up. A super admin can add a key in Mr. GEE settings');
  $hist=$s->messages($id);$rows=$hist['messages']??[];usort($rows,fn($a,$b)=>(int)$a['id']<=>(int)$b['id']);$rows=array_slice($rows,-20);
  $me=$s->sql('SELECT fname FROM cdb_users WHERE id=?',[$uid])->fetchColumn();
  $log=implode("\n",array_map(fn($m)=>((int)$m['sender_id']===$uid?'Me':($m['author']??'System')).': '.mb_substr((string)($m['body']??($m['file_name']?'[media]':'')),0,600),$rows));
  $draft=ic_text($_POST['draft']??'',4000);
  $facts='';foreach(ic_refs(implode("\n",array_map(fn($m)=>(string)($m['body']??''),array_slice($rows,-6)))."\n".$draft) as $ref){try{$f=ic_lookup($s,$user,$ref);
   foreach($f['customers'] as $c)$facts.="\n- $ref: customer {$c['name']}, locker {$c['locker']}, phone {$c['phone']}, {$c['air']} air shipments, {$c['sea']} sea packages, unpaid ".number_format($c['owed'],2).'; latest: '.implode('; ',array_map(fn($p)=>$p['trk'].' '.$p['status'].' '.$p['date'],array_slice($c['recent'],0,3)));
   if(!$f['customers'])foreach($f['parcels'] as $p)$facts.="\n- $ref: {$p['kind']} {$p['trk']}, status {$p['status']}, {$p['kg']} kg, dated {$p['date']}";}catch(Throwable $e){}}
  if($facts!=='')$log.="\n\nFacts from the system about references mentioned (use them in replies when useful):".$facts;
  if($mode==='refine'){if($draft==='')throw new DomainException('Write a message first, then refine it');
   $r=cdp_aiComplete('You polish internal workplace chat messages for a courier and logistics company in Ghana. Keep the meaning, language and roughly the length. Make it clear, friendly and professional. Fix spelling and grammar. Reply with only the rewritten message, no quotes or notes.',"Recent conversation:\n$log\n\nMy draft:\n$draft",null,null,null,600);
   if(!$r['ok'])throw new DomainException('Mr. GEE: '.$r['error']);$out=['text'=>trim($r['text'],"\" \n")];
  }else{
   $r=cdp_aiComplete('You suggest replies in an internal workplace chat for a courier and logistics company in Ghana. You write as "Me". Give exactly 3 short, natural reply options that fit the latest messages, each different in tone (e.g. confirm, ask, follow up). Return them as a JSON array of strings and nothing else.',"Conversation (oldest first):\n$log".($draft!==''?"\n\nI have started typing: $draft":''),null,null,null,500);
   if(!$r['ok'])throw new DomainException('Mr. GEE: '.$r['error']);
   $t=$r['text'];if(preg_match('/\[.*\]/s',$t,$m))$t=$m[0];$arr=json_decode($t,true);
   if(!is_array($arr))$arr=array_values(array_filter(array_map(fn($l)=>trim(preg_replace('/^\s*(\d+[.)]|[-*])\s*/','',$l),"\" "),explode("\n",$r['text']))));
   $out=['suggestions'=>array_slice(array_values(array_filter(array_map('strval',$arr))),0,3)];
  }
  break;
 case 'read':$s->read($id,(int)($_POST['last_id']??0));$out=[];break;
 case 'manage':$s->manage($id,ic_text($_POST['action']??'',20,true),(int)($_POST['target']??0),ic_text($_POST['title']??'',120));$out=[];break;
 case 'send':
  $cr=$s->requireMember($id);if($cr->kind==='announce'&&!ic_canAnnounce())throw new DomainException('Only admins can post in Company announcements');$file=null;$upload=$_FILES['media']??null;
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
  ic_notify($s->db,$id,$uid,trim((string)($_POST['body']??''))!==''?(string)$_POST['body']:'Sent a '.($file['kind']??'media').' message');$out=['message_id'=>(int)$sent['id']];break;
 default:throw new DomainException('Unknown action');
 }
 sl_json(['success'=>true]+$out);
}catch(DomainException $e){if($stored)@unlink($stored);sl_json(['success'=>false,'message'=>$e->getMessage()],422);}
catch(Throwable $e){if($stored)@unlink($stored);error_log('Internal chat: '.$e->getMessage());sl_json(['success'=>false,'message'=>'Chat is temporarily unavailable. Please retry.'],503);}
