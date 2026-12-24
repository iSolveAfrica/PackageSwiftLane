<?php
/** Employee messaging, independent from customer support and external messaging. */
require_once __DIR__.'/rbac.php';
function ic_roleIds(): array
{
 $ids=[];
 foreach(cdp_roleFlagsMap() as $id=>$row)if((int)$id!==1&&!cdp_roleIsClient($id)&&!cdp_roleHasFlag($id,'is_agency')&&cdp_roleRankById($id)>=1)$ids[]=(int)$id;
 return $ids;
}
/** Public URL of a stored profile photo, '' when there is none. */
function ic_avatar($stored): string
{$v=trim((string)$stored);if($v===''||stripos($v,'blank')!==false)return '';
 if(function_exists('cdp_avatarUrl'))return (string)cdp_avatarUrl($v);return 'assets/'.ltrim($v,'/');}
function ic_canUse($user): bool
{return !empty($user->logged_in)&&in_array((int)$user->userlevel,ic_roleIds(),true);}
function ic_text($v,int $limit,bool $required=false): string
{
 if(!is_string($v)||strlen($v)>$limit)throw new DomainException('Text is too long or invalid');
 $v=trim($v);if($required&&$v==='')throw new DomainException('Enter a message or name');return $v;
}
/** Only validated media types; file content is identified by finfo, never the supplied extension. */
function ic_mediaType(string $mime,string $requested,int $bytes): array
{
 $audio=['audio/mpeg','audio/mp3','audio/ogg','application/ogg','audio/wav','audio/x-wav','audio/mp4','audio/x-m4a','audio/webm','audio/aac'];
 $video=['video/mp4','video/webm','video/quicktime'];
 $kind=in_array($mime,$audio,true)?'audio':(in_array($mime,$video,true)?'video':'');
 if($requested==='voice'&&in_array($mime,['audio/webm','video/webm','audio/ogg','application/ogg','audio/mp4','video/mp4'],true))$kind='voice';
 if(!$kind)throw new DomainException('Choose an MP3, Ogg, WAV, M4A, WebM, MP4 or MOV media file');
 $max=$kind==='video'?50*1024*1024:15*1024*1024;
 if($bytes<1||$bytes>$max)throw new DomainException($kind==='video'?'Video limit is 50 MB':'Audio limit is 15 MB');
 return ['kind'=>$kind,'mime'=>$mime==='application/ogg'?'audio/ogg':$mime,'bytes'=>$bytes];
}
function ic_storageDir(): string
{
 $configured=defined('CDP_INTERNAL_CHAT_DIR')?(string)CDP_INTERNAL_CHAT_DIR:dirname(CDP_ROOT).'/private_internal_chat';
 if(!is_dir($configured)&&!@mkdir($configured,0700,true))throw new RuntimeException('Private chat storage is unavailable');
 $path=realpath($configured);$root=realpath(CDP_ROOT);
 if(!$path||!$root||$path===$root||str_starts_with($path,$root.DIRECTORY_SEPARATOR))throw new RuntimeException('Chat storage must be outside the website directory');
 return $path;
}
/** Single HTTP byte range for browser media playback. */
function ic_range(?string $header,int $size): array
{
 if(!$header)return [0,$size-1,false];
 if(!preg_match('/^bytes=(\d*)-(\d*)$/',$header,$m)||($m[1]===''&&$m[2]===''))throw new DomainException('Invalid range');
 if($m[1]===''){$length=(int)$m[2];if($length<1)throw new DomainException('Invalid range');$start=max(0,$size-$length);$end=$size-1;}
 else{$start=(int)$m[1];$end=$m[2]===''?$size-1:min($size-1,(int)$m[2]);}
 if($start<0||$start>=$size||$end<$start)throw new DomainException('Invalid range');return [$start,$end,true];
}
class InternalChat
{
 public PDO $db;public int $uid;private array $roles;
 public function __construct(PDO $db,int $uid,array $roles){$this->db=$db;$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$this->uid=$uid;$this->roles=array_map('intval',$roles);}
 public function sql(string $sql,array $args=[]): PDOStatement{$q=$this->db->prepare($sql);$q->execute($args);return $q;}
 public function transaction(callable $fn){$this->db->beginTransaction();try{$r=$fn();$this->db->commit();return $r;}catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}}
 public function employee(int $uid): object
 {
  $r=$this->sql('SELECT id,fname,lname,userlevel,active FROM cdb_users WHERE id=?',[$uid])->fetch(PDO::FETCH_OBJ);
  if(!$r||!$r->active||!in_array((int)$r->userlevel,$this->roles,true))throw new DomainException('Employee access is unavailable');return $r;
 }
 public function directory(): array
 {$this->employee($this->uid);$rows=$this->sql('SELECT u.id,u.fname,u.lname,u.avatar,IF(r.is_driver=1,"Rider",r.role_name) role FROM cdb_users u LEFT JOIN cdb_user_roles r ON r.role_id=u.userlevel WHERE u.active=1 AND u.userlevel IN ('.implode(',',$this->roles?:[0]).') ORDER BY u.fname,u.lname,u.id LIMIT 1000')->fetchAll(PDO::FETCH_ASSOC);foreach($rows as &$r){$r['avatar']=ic_avatar($r['avatar']);$k=function_exists('sl_roleBadgeKey')?sl_roleBadgeKey((string)$r['role']):'';$r['badge']=$k!==''?'assets/swiftlane/badges/'.$k.'.webp':'';}return $rows;}
 public function requireMember(int $id,bool $lock=false): object
 {
  $this->employee($this->uid);
  $r=$this->sql('SELECT c.* FROM cdb_internal_chats c JOIN cdb_internal_chat_members m ON m.chat_id=c.id WHERE c.id=? AND m.user_id=?'.($lock?' FOR UPDATE':''),[$id,$this->uid])->fetch(PDO::FETCH_OBJ);
  if(!$r)throw new DomainException('Conversation is unavailable');return $r;
 }
 public function system(int $id,string $action,string $body): void
 {
  $this->sql("INSERT INTO cdb_internal_chat_messages(chat_id,sender_id,kind,body,created_at) VALUES(?,NULL,'system',?,NOW())",[$id,$body]);
  $this->sql('INSERT INTO cdb_internal_chat_events(chat_id,actor_id,action,detail,created_at) VALUES(?,?,?,?,NOW())',[$id,$this->uid,$action,$body]);
  $this->sql('UPDATE cdb_internal_chats SET updated_at=NOW() WHERE id=?',[$id]);
 }
 public function create(string $kind,string $title,array $members): int
 {
  $this->employee($this->uid);if(!in_array($kind,['direct','group'],true))throw new DomainException('Choose direct or group chat');
  foreach($members as $v)if(!is_scalar($v)||!preg_match('/^[1-9][0-9]*$/',(string)$v))throw new DomainException('Invalid employee selection');
  $members=array_values(array_unique(array_merge([$this->uid],array_map('intval',$members))));
  if(count($members)<2||count($members)>100||($kind==='direct'&&count($members)!==2))throw new DomainException('Select one employee for direct chat, or up to 99 for a group');
  $title=$kind==='group'?ic_text($title,120,true):'';sort($members);
  return $this->transaction(function()use($kind,$title,$members){foreach($members as $uid)$this->employee($uid);
   $key=$kind==='direct'?implode(':',$members):null;
   $this->sql('INSERT INTO cdb_internal_chats(kind,direct_key,title,owner_id,created_at,updated_at) VALUES(?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',[$kind,$key,$title,$this->uid]);$id=(int)$this->db->lastInsertId();
   foreach($members as $uid)$this->sql('INSERT IGNORE INTO cdb_internal_chat_members(chat_id,user_id,joined_at) VALUES(?,?,NOW())',[$id,$uid]);
   return $id;});
 }
 public function list(): array
 {
  $this->employee($this->uid);
  $rows=$this->sql("SELECT c.id,c.kind,c.title,c.owner_id,c.archived,c.updated_at,(SELECT MAX(id) FROM cdb_internal_chat_messages WHERE chat_id=c.id) latest_id,(SELECT CASE WHEN l.body<>'' THEN l.body WHEN l.file_name IS NOT NULL THEN 'Media attachment' ELSE '' END FROM cdb_internal_chat_messages l WHERE l.chat_id=c.id ORDER BY l.id DESC LIMIT 1) preview,(SELECT COUNT(*) FROM cdb_internal_chat_messages msg WHERE msg.chat_id=c.id AND msg.id>m.last_read_id AND (msg.sender_id IS NULL OR msg.sender_id<>?)) unread FROM cdb_internal_chats c JOIN cdb_internal_chat_members m ON m.chat_id=c.id WHERE m.user_id=? ORDER BY c.updated_at DESC,c.id DESC LIMIT 200",[$this->uid,$this->uid])->fetchAll(PDO::FETCH_ASSOC);
  foreach($rows as &$r){if($r['kind']==='direct'){$other=$this->sql('SELECT u.fname,u.lname,u.avatar FROM cdb_internal_chat_members m JOIN cdb_users u ON u.id=m.user_id WHERE m.chat_id=? AND m.user_id<>? LIMIT 1',[$r['id'],$this->uid])->fetch(PDO::FETCH_OBJ);$r['title']=$other?trim($other->fname.' '.$other->lname):'Direct conversation';$r['avatar']=$other?ic_avatar($other->avatar??''):'';}}
  return $rows;
 }
 public function messages(int $id,int $after=0,int $before=0): array
 {
  $r=$this->requireMember($id);$args=[$id];$where='chat_id=?';
  if($after>0){$where.=' AND msg.id>?';$args[]=$after;}elseif($before>0){$where.=' AND msg.id<?';$args[]=$before;}
  $rows=$this->sql('SELECT msg.id,msg.sender_id,msg.kind,msg.body,msg.file_name,msg.mime,msg.bytes,msg.created_at,u.fname,u.lname,u.avatar FROM cdb_internal_chat_messages msg LEFT JOIN cdb_users u ON u.id=msg.sender_id WHERE '.$where.' ORDER BY msg.id '.($after>0?'ASC':'DESC').' LIMIT 60',$args)->fetchAll(PDO::FETCH_ASSOC);
  if(!$after)$rows=array_reverse($rows);
  foreach($rows as &$m){$m['author']=trim(($m['fname']??'').' '.($m['lname']??''))?:'System';$m['avatar']=ic_avatar($m['avatar']??'');unset($m['fname'],$m['lname']);if($m['file_name'])$m['media_url']='internal_chat_media.php?id='.(int)$m['id'];}
  $members=$this->sql('SELECT m.user_id,m.last_read_id,u.fname,u.lname,u.active,u.avatar FROM cdb_internal_chat_members m JOIN cdb_users u ON u.id=m.user_id WHERE m.chat_id=? ORDER BY u.fname,u.lname',[$id])->fetchAll(PDO::FETCH_ASSOC);
  return ['chat'=>['id'=>$id,'kind'=>$r->kind,'title'=>$r->title,'owner_id'=>(int)$r->owner_id,'archived'=>(bool)$r->archived],'members'=>$members,'messages'=>$rows,'has_more'=>count($rows)===60];
 }
 public function send(int $id,string $key,string $body,?array $file=null): array
 {
  $body=ic_text($body,8000);if(!preg_match('/^[A-Za-z0-9_-]{16,64}$/',$key))throw new DomainException('Invalid message reference');
  if($body===''&&!$file)throw new DomainException('Write a message or attach media');
  return $this->transaction(function()use($id,$key,$body,$file){$r=$this->requireMember($id,true);if($r->archived)throw new DomainException('This group is archived');
   $old=$this->sql('SELECT id,file_key FROM cdb_internal_chat_messages WHERE chat_id=? AND sender_id=? AND client_key=?',[$id,$this->uid,$key])->fetch(PDO::FETCH_ASSOC);if($old)return $old;
   if((int)$this->sql('SELECT COUNT(*) FROM cdb_internal_chat_messages WHERE sender_id=? AND created_at>DATE_SUB(NOW(),INTERVAL 1 MINUTE)',[$this->uid])->fetchColumn()>=40)throw new DomainException('Please wait a moment before sending more messages');
   $this->sql('INSERT INTO cdb_internal_chat_messages(chat_id,sender_id,client_key,kind,body,file_key,file_name,mime,bytes,created_at) VALUES(?,?,?,?,?,?,?,?,?,NOW())',[$id,$this->uid,$key,$file['kind']??'text',$body,$file['key']??null,$file['name']??null,$file['mime']??null,$file['bytes']??null]);$mid=(int)$this->db->lastInsertId();
   $this->sql('UPDATE cdb_internal_chats SET updated_at=NOW() WHERE id=?',[$id]);$this->sql('UPDATE cdb_internal_chat_members SET last_read_id=GREATEST(last_read_id,?) WHERE chat_id=? AND user_id=?',[$mid,$id,$this->uid]);return ['id'=>$mid,'file_key'=>$file['key']??null];});
 }
 public function read(int $id,int $last): void
 {
  $this->requireMember($id);$max=(int)$this->sql('SELECT COALESCE(MAX(id),0) FROM cdb_internal_chat_messages WHERE chat_id=?',[$id])->fetchColumn();
  $this->sql('UPDATE cdb_internal_chat_members SET last_read_id=GREATEST(last_read_id,?) WHERE chat_id=? AND user_id=?',[min(max(0,$last),$max),$id,$this->uid]);
 }
 public function manage(int $id,string $op,int $target=0,string $title=''): void
 {
  $this->transaction(function()use($id,$op,$target,$title){$r=$this->requireMember($id,true);if($r->kind!=='group')throw new DomainException('Direct chat membership is fixed');
   if($op==='leave'){if((int)$r->owner_id===$this->uid)throw new DomainException('Transfer group ownership before leaving');$target=$this->uid;$op='remove';}
   elseif((int)$r->owner_id!==$this->uid)throw new DomainException('Only the group owner can change this group');
   if($op==='add'){$who=$this->employee($target);if((int)$this->sql('SELECT COUNT(*) FROM cdb_internal_chat_members WHERE chat_id=?',[$id])->fetchColumn()>=100)throw new DomainException('Group limit is 100 employees');$this->sql('INSERT IGNORE INTO cdb_internal_chat_members(chat_id,user_id,joined_at) VALUES(?,?,NOW())',[$id,$target]);$text='Added '.trim($who->fname.' '.$who->lname);}
   elseif($op==='remove'){if($target===(int)$r->owner_id)throw new DomainException('Transfer group ownership first');$this->sql('DELETE FROM cdb_internal_chat_members WHERE chat_id=? AND user_id=?',[$id,$target]);$text='Removed employee #'.$target;}
   elseif($op==='transfer'){if(!$this->sql('SELECT user_id FROM cdb_internal_chat_members WHERE chat_id=? AND user_id=?',[$id,$target])->fetchColumn())throw new DomainException('Choose an existing member');$this->employee($target);$this->sql('UPDATE cdb_internal_chats SET owner_id=? WHERE id=?',[$target,$id]);$text='Group ownership transferred to employee #'.$target;}
   elseif($op==='rename'){$title=ic_text($title,120,true);$this->sql('UPDATE cdb_internal_chats SET title=? WHERE id=?',[$title,$id]);$text='Group renamed to '.$title;}
   elseif(in_array($op,['archive','reopen'],true)){$this->sql('UPDATE cdb_internal_chats SET archived=? WHERE id=?',[$op==='archive'?1:0,$id]);$text=$op==='archive'?'Group archived':'Group reopened';}
   else throw new DomainException('Unknown group action');$this->system($id,$op,$text);});
 }
 public function media(int $messageId): object
 {
  $r=$this->sql('SELECT * FROM cdb_internal_chat_messages WHERE id=? AND file_key IS NOT NULL',[$messageId])->fetch(PDO::FETCH_OBJ);if(!$r)throw new DomainException('Media unavailable');$this->requireMember((int)$r->chat_id);return $r;
 }
}
