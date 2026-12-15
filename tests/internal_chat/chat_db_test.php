<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../../helpers/internal_chat.php';
$dsn=getenv('IC_TEST_DSN');if(!$dsn){echo "SKIP: set IC_TEST_DSN to disposable ic_test* database\n";exit;}
$db=new PDO($dsn,getenv('IC_TEST_USER')?:'root',getenv('IC_TEST_PASSWORD')?:'');$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
if(!str_starts_with((string)$db->query('SELECT DATABASE()')->fetchColumn(),'ic_test'))throw new RuntimeException('Use disposable ic_test* database');
function check($v,$m){if(!$v)throw new RuntimeException($m);}
function deny(callable $f){try{$f();}catch(DomainException $e){return;}throw new RuntimeException('Expected denial');}
foreach(['cdb_internal_chat_events','cdb_internal_chat_messages','cdb_internal_chat_members','cdb_internal_chats','cdb_users'] as $t)$db->exec('DROP TABLE IF EXISTS '.$t);
$db->exec('CREATE TABLE cdb_users(id INT PRIMARY KEY,fname VARCHAR(100),lname VARCHAR(100),active TINYINT,userlevel INT) ENGINE=InnoDB');
$db->exec("INSERT INTO cdb_users VALUES(10,'Ada','Owner',1,4),(11,'Bob','Staff',1,4),(12,'Claire','Staff',1,4),(13,'Customer','Person',1,1),(14,'Inactive','Staff',0,4)");
$sql=file_get_contents(__DIR__.'/../../migrations/2026_11_30_internal_chat.sql');$db->exec($sql);$db->exec($sql);
$a=new InternalChat($db,10,[4]);$b=new InternalChat($db,11,[4]);$c=new InternalChat($db,12,[4]);$customer=new InternalChat($db,13,[4]);
check(count($a->directory())===3,'Only active employees in directory');deny(fn()=>$customer->directory());deny(fn()=>$a->create('direct','',[14]));deny(fn()=>$a->create('direct','',[13]));
$direct=$a->create('direct','',[11]);check($direct===$b->create('direct','',[10]),'Direct conversation deduplicated');check(count($c->list())===0,'Outsider sees no conversation');deny(fn()=>$c->messages($direct));
$key=str_repeat('a',32);$mid=$a->send($direct,$key,'Hello <script>alert(1)</script>');$retry=$a->send($direct,$key,'Hello again');check($mid['id']===$retry['id'],'Retry has same message ID');check(count($b->messages($direct)['messages'])===1,'Retry does not duplicate');
check((int)$b->list()[0]['unread']===1,'Recipient unread count');$b->read($direct,$mid['id']);check((int)$b->list()[0]['unread']===0,'Read marker clears unread');
$media=$a->send($direct,str_repeat('b',32),'Audio',['kind'=>'voice','key'=>str_repeat('f',48),'name'=>'note.webm','mime'=>'audio/webm','bytes'=>100]);check($b->media($media['id'])->file_name==='note.webm','Member can resolve playback');deny(fn()=>$c->media($media['id']));
$group=$a->create('group','Operations',[11,12]);deny(fn()=>$b->manage($group,'rename',0,'No'));$a->manage($group,'remove',12);deny(fn()=>$c->messages($group));deny(fn()=>$c->send($group,str_repeat('c',32),'No access'));$a->manage($group,'add',12);check(count($c->messages($group)['members'])===3,'Owner can add employee');
$a->manage($group,'archive');deny(fn()=>$b->send($group,str_repeat('d',32),'Archived'));$a->manage($group,'reopen');$a->manage($group,'rename',0,'Renamed team');check($a->messages($group)['chat']['title']==='Renamed team','Group renamed');
deny(fn()=>$a->manage($group,'leave'));$a->manage($group,'transfer',11);$a->manage($group,'leave');deny(fn()=>$a->messages($group));check(count($b->messages($group)['members'])===2,'Owner transfer then leave');
$db->exec('UPDATE cdb_users SET active=0 WHERE id=11');deny(fn()=>$b->messages($direct));$db->exec('UPDATE cdb_users SET active=1 WHERE id=11');
$last=0;for($i=0;$i<65;$i++){$q=$db->prepare("INSERT INTO cdb_internal_chat_messages(chat_id,sender_id,body,created_at) VALUES(?,10,?,NOW())");$q->execute([$direct,'Message '.$i]);$last=(int)$db->lastInsertId();}
$latest=$b->messages($direct);check(count($latest['messages'])===60&&$latest['has_more'],'Latest page bounded');$old=$b->messages($direct,0,(int)$latest['messages'][0]['id']);check(count($old['messages'])===7,'Older pagination');check(count($b->messages($direct,$last)['messages'])===0,'Incremental cursor excludes old messages');
check((int)$db->query('SELECT COUNT(*) FROM cdb_internal_chat_events')->fetchColumn()>4,'Membership changes audited');
foreach(['text/html','application/x-php','image/svg+xml'] as $mime)deny(fn()=>ic_mediaType($mime,'audio',10));
deny(fn()=>ic_mediaType('video/mp4','video',51*1024*1024));check(ic_mediaType('video/webm','voice',100)['kind']==='voice','Recorder WebM container supported');
check(ic_range('bytes=10-19',100)===[10,19,true],'Media byte range');check(ic_range('bytes=-20',100)===[80,99,true],'Suffix range');deny(fn()=>ic_range('bytes=100-',100));deny(fn()=>ic_range('bytes=0-4,8-9',100));
echo "PASS: employee eligibility, direct dedupe, message retries, unread/read, group ownership/revocation, private media, pagination, MIME/size and range validation\n";
