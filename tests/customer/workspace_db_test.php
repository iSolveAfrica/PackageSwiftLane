<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../../helpers/customer_workspace.php';
$dsn=getenv('CW_TEST_DSN');if(!$dsn){echo "SKIP: set CW_TEST_DSN to a disposable cw_test database\n";exit;}
$db=new PDO($dsn,getenv('CW_TEST_USER')?:'root',getenv('CW_TEST_PASSWORD')?:'');
if(!str_starts_with((string)$db->query('SELECT DATABASE()')->fetchColumn(),'cw_test'))throw new RuntimeException('Use a disposable database named cw_test*');
$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
function check($v,$msg){if(!$v)throw new RuntimeException($msg);}
function denied(callable $f){try{$f();}catch(DomainException $e){return;}throw new RuntimeException('Expected access or validation denial');}
$agency=['is_restricted'=>false];function cdp_getAgencyContext(){global $agency;return $agency;}
class WorkspaceViewer{public $logged_in=true;public $userlevel=1;public $perms=['view_my_bills','view_shipment_list','view_package_list'];public function cdp_hasPermission($p){return (bool)array_intersect((array)$p,$this->perms);}}
foreach(['cdb_customer_import_batches','cdb_customer_workspace_events','cdb_customer_group_members','cdb_customer_groups','cdb_customer_locations','cdb_customer_contacts','cdb_customer_accounts','cdb_delivery_requests','cdb_users'] as $table)$db->exec('DROP TABLE IF EXISTS '.$table);
$db->exec('CREATE TABLE cdb_users(id INT PRIMARY KEY,userlevel INT,agency_id INT,email VARCHAR(190),active TINYINT) ENGINE=InnoDB');
$db->exec("INSERT INTO cdb_users VALUES(10,1,7,'owner@example.test',1),(11,1,8,'other@example.test',1),(12,1,7,'contact@example.test',1),(99,3,7,'staff@example.test',1)");
$db->exec('CREATE TABLE cdb_delivery_requests(id INT PRIMARY KEY,customer_id INT,place_id VARCHAR(255),address VARCHAR(1000),contact_name VARCHAR(150),contact_phone VARCHAR(30),instructions VARCHAR(500)) ENGINE=InnoDB');
$db->exec("INSERT INTO cdb_delivery_requests VALUES(1,10,'place-one','Office street','Owner','+233200000000','Gate'),(2,11,'place-other','Other street','Other','+233200000001','')");
$sql=file_get_contents(__DIR__.'/../../migrations/2026_11_30_customer_workspace.sql');$db->exec($sql);$db->exec($sql);
$u=new WorkspaceViewer();$s=new CustomerWorkspace($db,$u,10);denied(fn()=>$s->customer(11));
$s->account(10,['account_type'=>'business','company'=>'Example Co','version'=>0]);
$in=['first_name'=>'Ada','last_name'=>'Contact','email'=>'contact@example.test','phone'=>'+233200000000','position'=>'Accounts','resources'=>['billing']];
$id=$s->saveContact(10,$in);check(count($s->contacts(10))===1,'Contact persisted');
try{$s->saveContact(10,$in);throw new RuntimeException('Duplicate accepted');}catch(PDOException $e){}
$acceptor=new CustomerWorkspace($db,new WorkspaceViewer(),12);$acceptor->accept($id);check((int)$db->query('SELECT portal_user_id FROM cdb_customer_contacts')->fetchColumn()===12,'Matching email accepted');
check($acceptor->shared($id)->resources==='billing','Accepted grant resolves enabled resources');denied(fn()=>$s->shared($id));
$version=$s->contacts(10)[0]->version;
$changed=$in;$changed['resources']=['support'];$s->saveContact(10,$changed+['id'=>$id,'version'=>$version]);denied(fn()=>$acceptor->shared($id));$acceptor->accept($id);check($acceptor->shared($id)->resources==='support','Grant change requires acceptance again');
$wrong=new CustomerWorkspace($db,new WorkspaceViewer(),11);denied(fn()=>$wrong->accept($id));
$r=$s->contacts(10)[0];$s->saveContact(10,$in+['id'=>$id,'version'=>$r->version]);
// A stale update fails without overwriting contact data.
denied(fn()=>$s->saveContact(10,$in+['id'=>$id,'version'=>$r->version]));
$r=$s->contacts(10)[0];$s->toggleContact(10,['id'=>$id,'version'=>$r->version]);check(!$s->contacts(10)[0]->active,'Contact disabled');denied(fn()=>$acceptor->shared($id));denied(fn()=>$acceptor->accept($id));
$s->saveLocation(10,['request_id'=>1,'label'=>'Office','purpose'=>'shipping','is_default'=>1]);check($s->locations(10)[0]->address==='Office street','Saved server destination snapshot');
denied(fn()=>$s->saveLocation(10,['request_id'=>2,'label'=>'Bad','purpose'=>'shipping']));
$db->exec("INSERT INTO cdb_delivery_requests VALUES(3,10,'place-two','Home street','Owner','+233200000000','Door')");
$s->saveLocation(10,['request_id'=>3,'label'=>'Home','purpose'=>'shipping','is_default'=>1]);
check((int)$db->query("SELECT COUNT(*) FROM cdb_customer_locations WHERE customer_id=10 AND purpose='shipping' AND is_default=1")->fetchColumn()===1,'Exactly one default shipping location');
// Archive both destinations, then restore one below.
$other=$s->locations(10)[1];$s->removeLocation(10,['id'=>$other->id,'version'=>$other->version]);
$r=$s->locations(10)[0];$s->removeLocation(10,['id'=>$r->id,'version'=>$r->version]);check(!$s->locations(10),'Archived location excluded');
$s->saveLocation(10,['request_id'=>1,'label'=>'Office again','purpose'=>'shipping','is_default'=>1]);check(count($s->locations(10))===1,'Restore saved address without duplicate');
$staff=new WorkspaceViewer();$staff->userlevel=3;$staff->perms=['edit_client','view_client_list','view_monetary_values'];$m=new CustomerWorkspace($db,$staff,99);
$agency=['is_restricted'=>true,'agency_id'=>7];denied(fn()=>$m->customer(11));
$m->group(10,['name'=>'Group A']);$m->group(10,['name'=>'Group B']);
$groups=$db->query('SELECT id FROM cdb_customer_groups ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
check((int)$db->query('SELECT COUNT(*) FROM cdb_customer_group_members WHERE customer_id=10')->fetchColumn()===2,'Two group assignments');
$m->group(10,['group_id'=>$groups[0],'mode'=>'remove']);
foreach($groups as $i=>$g){$q=$db->prepare('SELECT u.id FROM cdb_users u WHERE EXISTS(SELECT 1 FROM cdb_customer_group_members gm WHERE gm.customer_id=u.id AND gm.group_id=?)');$q->execute([$g]);check(count($q->fetchAll())===($i===0?0:1),'Filtered group list reflects removal');}
$csv="customer_id,first_name,last_name,email,phone,position\n10,Jane,Smith,new@example.test,+233200000001,Buyer\n";$rows=cw_parseCsv($csv);$m->importPreview($rows);
check((int)$db->query('SELECT COUNT(*) FROM cdb_customer_contacts')->fetchColumn()===1,'Preview has no writes');
$key=hash('sha256',$csv);$m->importApply($rows,$key);$m->importApply($rows,$key);check((int)$db->query('SELECT COUNT(*) FROM cdb_customer_contacts')->fetchColumn()===2,'Retry imports exactly once');
$bad=$rows;$bad[]=['customer_id'=>11,'contact'=>cw_contact(['first_name'=>'Other','last_name'=>'Person','email'=>'fail@example.test'])];
try{$m->importApply($bad,hash('sha256','rollback'));}catch(Throwable $e){}check((int)$db->query('SELECT COUNT(*) FROM cdb_customer_contacts')->fetchColumn()===2,'Failed compound import rolls back');
check((int)$db->query('SELECT COUNT(*) FROM cdb_customer_workspace_events')->fetchColumn()>8,'History persisted');
$u->perms=[];denied(fn()=>$s->saveContact(10,$in));
foreach(["bad,headers\n1,2\n",$csv."10,Jane,Smith,new@example.test,,Buyer\n"] as $invalid)denied(fn()=>cw_parseCsv($invalid));
echo "PASS: migration replay, contact identity/permissions/revocation, optimistic edits, saved locations, agency scope, two-group scenario, import preview/retry/rollback and audit history\n";
