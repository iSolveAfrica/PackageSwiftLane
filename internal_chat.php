<?php
require_once 'loader.php';$user=new User();$core=new Core();require_once 'helpers/sl_view.php';require_once 'helpers/rbac.php';require_once 'helpers/internal_chat.php';sl_gate();
if(!ic_canUse($user)){header('Location: error403.php');exit;}
header('Cache-Control: private, no-store');$ready=false;
try{$db=(new Conexion())->dbh;$s=new InternalChat($db,(int)$_SESSION['userid'],ic_roleIds());$s->employee($s->uid);
 if(!sl_tableExists('cdb_internal_chat_events'))$db->exec(file_get_contents(CDP_ROOT.'/migrations/2026_11_30_internal_chat.sql'));
 $ready=true;
}catch(Throwable $e){error_log('Internal chat initialization failed: '.$e->getMessage());}
$d=['ready'=>$ready,'uid'=>(int)$_SESSION['userid']];
// Phone (views/sl/phone/InternalChat.php): the list, the people and the open thread are drawn by PHP from the same
// service the AJAX endpoint uses; the composer, polls and live updates then go through ajax/internal_chat/chat_ajax.php.
require_once 'helpers/sl_phone.php';
if($ready&&sl_phoneView('InternalChat')!==''){require_once 'helpers/internal_chat_plus.php';
 try{ic_plusInstall($db);ic_announceChat($s);$d['chats']=$s->list();$d['can_announce']=ic_canAnnounce();$d['prefs']=ic_prefs($s,$s->uid);
  $d['people']=array_values(array_filter($s->directory(),fn($u)=>(int)$u['id']!==$s->uid));
  $cid=(int)($_GET['chat']??0);
  if($cid>0){$d['thread']=$s->messages($cid);$d['polls']=[];foreach(ic_polls($s,$cid) as $p)$d['polls'][$p['id']]=$p;$s->read($cid,(int)max([0]+array_column($d['thread']['messages'],'id')));}
 }catch(Throwable $e){$d['phoneError']=$e->getMessage();}
}
sl_render('InternalChat',['id'=>'internalchat','title'=>'Internal Chat','board'=>'InternalChat','scripts'=>['dataJs/sl/internal_chat.js']],$d);
