<?php
require_once 'loader.php';$user=new User();require_once 'helpers/sl_view.php';require_once 'helpers/rbac.php';require_once 'helpers/internal_chat.php';sl_gate();
if(!ic_canUse($user)){http_response_code(403);exit;}
if(!in_array($_SERVER['REQUEST_METHOD']??'GET',['GET','HEAD'],true)){http_response_code(405);exit;}
header('Cache-Control: private, no-store');
try{$s=new InternalChat((new Conexion())->dbh,(int)$_SESSION['userid'],ic_roleIds());$r=$s->media((int)($_GET['id']??0));
 if(!preg_match('/^[a-f0-9]{48}$/',$r->file_key))throw new DomainException('Media unavailable');
 $path=ic_storageDir().'/'.$r->file_key;if(!is_file($path))throw new DomainException('Media unavailable');$size=(int)filesize($path);
 try{[$start,$end,$partial]=ic_range($_SERVER['HTTP_RANGE']??null,$size);}catch(DomainException $e){header('Content-Range: bytes */'.$size);http_response_code(416);exit;}
 if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
 header('Content-Type: '.$r->mime);header('X-Content-Type-Options: nosniff');header("Content-Security-Policy: default-src 'none'; sandbox");header('Accept-Ranges: bytes');header('Content-Length: '.($end-$start+1));
 header("Content-Disposition: inline; filename*=UTF-8''".rawurlencode($r->file_name));
 if($partial){http_response_code(206);header("Content-Range: bytes $start-$end/$size");}
 if(($_SERVER['REQUEST_METHOD']??'GET')==='HEAD')exit;
 while(ob_get_level())ob_end_clean();$f=fopen($path,'rb');fseek($f,$start);$left=$end-$start+1;
 while($left>0&&!feof($f)&&!connection_aborted()){$chunk=fread($f,min(65536,$left));if($chunk===false||$chunk==='')break;echo $chunk;$left-=strlen($chunk);flush();}fclose($f);
}catch(DomainException $e){http_response_code(404);}catch(Throwable $e){error_log('Internal chat media failed');http_response_code(503);}
