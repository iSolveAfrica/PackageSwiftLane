<?php
require_once 'loader.php';$user=new User();$core=new Core();require_once 'helpers/sl_view.php';require_once 'helpers/rbac.php';require_once 'helpers/internal_chat.php';sl_gate();
if(!ic_canUse($user)){header('Location: error403.php');exit;}
header('Cache-Control: private, no-store');$ready=false;
try{$db=(new Conexion())->dbh;$s=new InternalChat($db,(int)$_SESSION['userid'],ic_roleIds());$s->employee($s->uid);
 if(!sl_tableExists('cdb_internal_chat_events'))$db->exec(file_get_contents(CDP_ROOT.'/migrations/2026_11_30_internal_chat.sql'));
 $ready=true;
}catch(Throwable $e){error_log('Internal chat initialization failed: '.$e->getMessage());}
sl_render('InternalChat',['id'=>'internalchat','title'=>'Internal Chat','board'=>'InternalChat','scripts'=>['dataJs/sl/internal_chat.js']],['ready'=>$ready,'uid'=>(int)$_SESSION['userid']]);
