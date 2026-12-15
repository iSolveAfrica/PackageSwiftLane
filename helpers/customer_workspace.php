<?php
/** Additive customer workspace. All compound writes use one PDO transaction and an account lock. */
function cw_text(array $in,string $key,int $max,bool $required=false): string
{
 $v=$in[$key]??'';
 if(!is_string($v)||strlen($v)>$max)throw new DomainException('Invalid '.$key);
 $v=trim($v);if($required&&$v==='')throw new DomainException('Enter '.$key);return $v;
}
function cw_contact(array $in): array
{
 $r=[];foreach(['first_name'=>100,'last_name'=>100,'email'=>190,'phone'=>30,'position'=>100] as $k=>$max)$r[$k]=cw_text($in,$k,$max,in_array($k,['first_name','last_name','email'],true));
 $r['email']=strtolower($r['email']);if(!filter_var($r['email'],FILTER_VALIDATE_EMAIL))throw new DomainException('Enter a valid email');
 if($r['phone']!==''&&!preg_match('/^\+?[0-9 ()-]{7,30}$/',$r['phone']))throw new DomainException('Enter a valid phone');
 $resources=$in['resources']??[];if(!is_array($resources)||array_diff($resources,['shipments','billing','support']))throw new DomainException('Invalid portal resources');
 $r['resources']=implode(',',array_values(array_unique($resources)));return $r;
}
class CustomerWorkspace
{
 public PDO $db;public $user;public int $actor;
 public function __construct(PDO $db,$user,int $actor){$this->db=$db;$this->db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$this->user=$user;$this->actor=$actor;}
 public function sql(string $sql,array $args=[]): PDOStatement{$q=$this->db->prepare($sql);$q->execute($args);return $q;}
 public function customer(int $id,bool $write=false): object
 {
  if(empty($this->user->logged_in)||$id<1)throw new DomainException('Customer unavailable');
  $u=$this->sql('SELECT id,agency_id,email FROM cdb_users WHERE id=? AND userlevel=1',[$id])->fetch(PDO::FETCH_OBJ);
  if(!$u)throw new DomainException('Customer unavailable');
  if((int)$this->user->userlevel===1){if($id!==$this->actor)throw new DomainException('Customer unavailable');}
  else{
   if(function_exists('sl_userIs')&&sl_userIs('driver'))throw new DomainException('Customer access denied');
   if(!$this->user->cdp_hasPermission($write?'edit_client':['view_client_list','edit_client']))throw new DomainException('Customer access denied');
   $scope=function_exists('cdp_getAgencyContext')?cdp_getAgencyContext():[];
   if(!empty($scope['is_restricted'])&&((int)($scope['agency_id']??0)<1||(int)$u->agency_id!==(int)$scope['agency_id']))throw new DomainException('Customer unavailable');
  }return $u;
 }
 public function event(int $id,string $action,string $source,array $detail=[]): void
 {$this->sql('INSERT INTO cdb_customer_workspace_events(customer_id,actor_id,action,source_key,detail_json,created_at) VALUES(?,?,?,?,?,NOW())',[$id,$this->actor,$action,$source,json_encode($detail,JSON_THROW_ON_ERROR)]);}
 public function transaction(callable $work)
 {
  $this->db->beginTransaction();try{$out=$work();$this->db->commit();return $out;}catch(Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
 }
 public function lock(int $id): void{$this->sql('SELECT id FROM cdb_users WHERE id=? FOR UPDATE',[$id])->fetchColumn();}
 public function version(object $row,array $in): void{if((int)($in['version']??0)!==(int)$row->version)throw new DomainException('This record changed. Refresh and review the latest version.');}
 public function contacts(int $id): array{return $this->sql('SELECT * FROM cdb_customer_contacts WHERE customer_id=? ORDER BY active DESC,id',[$id])->fetchAll(PDO::FETCH_OBJ);}
 public function saveContact(int $id,array $in): int
 {
  $owner=$this->customer($id,true);$r=cw_contact($in);
  $grants=explode(',',$r['resources']);
  if(in_array('billing',$grants,true)&&!$this->user->cdp_hasPermission((int)$this->user->userlevel===1?'view_my_bills':'view_monetary_values'))throw new DomainException('Billing permission is required to grant billing access');
  if(in_array('shipments',$grants,true)&&(int)$this->user->userlevel===1&&(!$this->user->cdp_hasPermission('view_shipment_list')||!$this->user->cdp_hasPermission('view_package_list')))throw new DomainException('Air and sea list permissions are required to grant shipment access');
  if(strtolower($owner->email)===$r['email'])throw new DomainException('The account owner already has access. Use a different contact email.');
  return $this->transaction(function()use($id,$in,$r){$this->lock($id);return $this->contactWrite($id,$in,$r);});
 }
 public function contactWrite(int $id,array $in,array $r): int
 {
  $key=(int)($in['id']??0);
  if($key){$row=$this->sql('SELECT * FROM cdb_customer_contacts WHERE id=? AND customer_id=? FOR UPDATE',[$key,$id])->fetch(PDO::FETCH_OBJ);if(!$row)throw new DomainException('Contact unavailable');$this->version($row,$in);
   // A change to email or grants requires the contact to accept access again.
   $reset=$row->email!==$r['email']||$row->resources!==$r['resources'];
   $this->sql('UPDATE cdb_customer_contacts SET first_name=?,last_name=?,email=?,phone=?,position=?,resources=?,portal_user_id=IF(?,NULL,portal_user_id),accepted_at=IF(?,NULL,accepted_at),version=version+1,updated_at=NOW() WHERE id=?',array_merge(array_values($r),[$reset?1:0,$reset?1:0,$key]));
  }else{
   $this->sql('INSERT INTO cdb_customer_contacts(customer_id,first_name,last_name,email,phone,position,resources,created_at,updated_at) VALUES(?,?,?,?,?,?,?,NOW(),NOW())',array_merge([$id],array_values($r)));$key=(int)$this->db->lastInsertId();
  }
  $this->event($id,'contact.saved','contact:'.$key,['email'=>$r['email'],'resources'=>$r['resources']]);return $key;
 }
 public function toggleContact(int $id,array $in): void
 {
  $this->customer($id,true);$this->transaction(function()use($id,$in){$this->lock($id);$r=$this->sql('SELECT * FROM cdb_customer_contacts WHERE customer_id=? AND id=? FOR UPDATE',[$id,(int)($in['id']??0)])->fetch(PDO::FETCH_OBJ);if(!$r)throw new DomainException('Contact unavailable');$this->version($r,$in);
   $active=$r->active?0:1;$this->sql('UPDATE cdb_customer_contacts SET active=?,portal_user_id=NULL,accepted_at=NULL,version=version+1,updated_at=NOW() WHERE id=?',[$active,$r->id]);$this->event($id,'contact.active','contact:'.$r->id,['active'=>$active]);});
 }
 public function accept(int $contactId): void
 {
  $this->transaction(function()use($contactId){
   $u=$this->sql('SELECT email,active,userlevel FROM cdb_users WHERE id=? FOR UPDATE',[$this->actor])->fetch(PDO::FETCH_OBJ);
   $r=$this->sql('SELECT * FROM cdb_customer_contacts WHERE id=? FOR UPDATE',[$contactId])->fetch(PDO::FETCH_OBJ);
   if(!$this->sql("SELECT customer_id FROM cdb_customer_accounts WHERE customer_id=? AND account_type='business'",[$r->customer_id??0])->fetchColumn())throw new DomainException('Business account access is not enabled');
   if(!$u||!$u->active||(int)$u->userlevel!==1||!$r||!$r->active||strtolower($u->email)!==strtolower($r->email))throw new DomainException('Invitation unavailable');
   $this->sql('UPDATE cdb_customer_contacts SET portal_user_id=?,accepted_at=NOW(),version=version+1,updated_at=NOW() WHERE id=?',[$this->actor,$r->id]);$this->event((int)$r->customer_id,'contact.accepted','contact:'.$r->id,['resources'=>$r->resources]);});
 }
 public function shared(int $contactId): object
 {
  if(empty($this->user->logged_in)||(int)$this->user->userlevel!==1)throw new DomainException('Shared account unavailable');
  $r=$this->sql("SELECT c.*,a.company FROM cdb_customer_contacts c JOIN cdb_customer_accounts a ON a.customer_id=c.customer_id JOIN cdb_users u ON u.id=c.customer_id JOIN cdb_users viewer ON viewer.id=c.portal_user_id WHERE c.id=? AND c.portal_user_id=? AND c.active=1 AND c.accepted_at IS NOT NULL AND LOWER(c.email)=LOWER(viewer.email) AND a.account_type='business' AND u.active=1 AND viewer.active=1",[$contactId,$this->actor])->fetch(PDO::FETCH_OBJ);
  if(!$r)throw new DomainException('Shared account unavailable');return $r;
 }
 public function locations(int $id): array{return $this->sql('SELECT * FROM cdb_customer_locations WHERE customer_id=? AND active=1 ORDER BY is_default DESC,id DESC',[$id])->fetchAll(PDO::FETCH_OBJ);}
 public function saveLocation(int $id,array $in): void
 {
  $this->customer($id,true);$label=cw_text($in,'label',80,true);$purpose=cw_text($in,'purpose',12,true);if(!in_array($purpose,['shipping','billing'],true))throw new DomainException('Invalid address purpose');
  $this->transaction(function()use($id,$in,$label,$purpose){$this->lock($id);$key=(int)($in['id']??0);
   if($key){$r=$this->sql('SELECT * FROM cdb_customer_locations WHERE id=? AND customer_id=? FOR UPDATE',[$key,$id])->fetch(PDO::FETCH_OBJ);if(!$r)throw new DomainException('Address unavailable');$this->version($r,$in);if($r->purpose!==$purpose)throw new DomainException('Address purpose changed. Refresh and retry.');$this->sql('UPDATE cdb_customer_locations SET label=?,version=version+1,updated_at=NOW() WHERE id=?',[$label,$key]);}
   else{
    $r=$this->sql('SELECT * FROM cdb_delivery_requests WHERE id=? AND customer_id=?',[(int)($in['request_id']??0),$id])->fetch(PDO::FETCH_OBJ);
    if(!$r||!$r->place_id)throw new DomainException('Choose one of this customer’s verified delivery destinations');
    $this->sql('INSERT INTO cdb_customer_locations(customer_id,label,purpose,place_id,address,contact_name,contact_phone,instructions,source_request_id,updated_at) VALUES(?,?,?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id),active=1,label=VALUES(label),version=version+1,updated_at=NOW()',[$id,$label,$purpose,$r->place_id,$r->address,$r->contact_name,$r->contact_phone,$r->instructions,$r->id]);$key=(int)$this->db->lastInsertId();
   }
   if(!empty($in['is_default'])){
    $this->sql('UPDATE cdb_customer_locations SET is_default=0,version=version+1 WHERE customer_id=? AND purpose=? AND is_default=1',[$id,$purpose]);
    $this->sql('UPDATE cdb_customer_locations SET is_default=1,version=version+1 WHERE id=?',[$key]);
   }$this->event($id,'location.saved','location:'.$key,['purpose'=>$purpose,'label'=>$label]);});
 }
 public function removeLocation(int $id,array $in): void
 {
  $this->customer($id,true);$this->transaction(function()use($id,$in){$this->lock($id);$r=$this->sql('SELECT * FROM cdb_customer_locations WHERE id=? AND customer_id=? FOR UPDATE',[(int)($in['id']??0),$id])->fetch(PDO::FETCH_OBJ);if(!$r)throw new DomainException('Address unavailable');$this->version($r,$in);$this->sql('UPDATE cdb_customer_locations SET active=0,is_default=0,version=version+1,updated_at=NOW() WHERE id=?',[$r->id]);$this->event($id,'location.archived','location:'.$r->id);});
 }
 public function group(int $id,array $in): void
 {
  if(!in_array($in['mode']??'add',['add','remove'],true))throw new DomainException('Invalid group action');
  $this->customer($id,true);if((int)$this->user->userlevel===1)throw new DomainException('Staff access required');
  $this->transaction(function()use($id,$in){$this->lock($id);$group=(int)($in['group_id']??0);
   if(!$group){$name=cw_text($in,'name',80,true);$this->sql('INSERT INTO cdb_customer_groups(name,created_by,created_at) VALUES(?,?,NOW()) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',[$name,$this->actor]);$group=(int)$this->db->lastInsertId();}
   if(!$this->sql('SELECT id FROM cdb_customer_groups WHERE id=?',[$group])->fetchColumn())throw new DomainException('Group unavailable');
   if(($in['mode']??'add')==='remove')$this->sql('DELETE FROM cdb_customer_group_members WHERE customer_id=? AND group_id=?',[$id,$group]);
   else $this->sql('INSERT IGNORE INTO cdb_customer_group_members(customer_id,group_id,assigned_by,assigned_at) VALUES(?,?,?,NOW())',[$id,$group,$this->actor]);
   $this->event($id,'group.'.(($in['mode']??'add')==='remove'?'removed':'assigned'),'group:'.$group);});
 }
 public function account(int $id,array $in): void
 {
  $this->customer($id,true);$type=cw_text($in,'account_type',12,true);$company=cw_text($in,'company',190);
  if(!in_array($type,['individual','business'],true)||($type==='business'&&$company===''))throw new DomainException('Business accounts need a company name');
  $this->transaction(function()use($id,$in,$type,$company){$this->lock($id);$r=$this->sql('SELECT * FROM cdb_customer_accounts WHERE customer_id=? FOR UPDATE',[$id])->fetch(PDO::FETCH_OBJ);
   if($r)$this->version($r,$in);elseif((int)($in['version']??0)!==0)throw new DomainException('Refresh this account');
   if($r&&$r->account_type!==$type)$this->sql('UPDATE cdb_customer_contacts SET portal_user_id=NULL,accepted_at=NULL,version=version+1 WHERE customer_id=?',[$id]);
   $this->sql('INSERT INTO cdb_customer_accounts(customer_id,account_type,company,updated_at,updated_by) VALUES(?,?,?,NOW(),?) ON DUPLICATE KEY UPDATE account_type=VALUES(account_type),company=VALUES(company),updated_by=VALUES(updated_by),updated_at=NOW(),version=version+1',[$id,$type,$company,$this->actor]);$this->event($id,'account.saved','customer:'.$id,['type'=>$type,'company'=>$company]);});
 }
 public function importPreview(array $rows): void
 {
  if((int)$this->user->userlevel===1||!$this->user->cdp_hasPermission('edit_client'))throw new DomainException('Staff customer edit permission required');
  foreach($rows as $r){$u=$this->customer($r['customer_id'],true);if(strtolower($u->email)===$r['contact']['email'])throw new DomainException('A contact matches the account owner');if($this->sql('SELECT id FROM cdb_customer_contacts WHERE customer_id=? AND email=?',[$r['customer_id'],$r['contact']['email']])->fetchColumn())throw new DomainException('A CSV contact already exists. Edit it instead.');}
 }
 public function importApply(array $rows,string $key): array
 {
  if((int)$this->user->userlevel===1||!$this->user->cdp_hasPermission('edit_client'))throw new DomainException('Staff customer edit permission required');
  return $this->transaction(function()use($rows,$key){$this->lock($this->actor);
   $old=$this->sql('SELECT result_json FROM cdb_customer_import_batches WHERE source_key=? AND actor_id=?',[$key,$this->actor])->fetchColumn();if($old)return json_decode($old,true);
   usort($rows,fn($a,$b)=>$a['customer_id']<=>$b['customer_id']);
   foreach($rows as $r){$owner=$this->customer($r['customer_id'],true);$this->lock($r['customer_id']);if(strtolower($owner->email)===$r['contact']['email'])throw new DomainException('A contact matches the account owner');$record=$r['contact'];$record['resources']='';$this->contactWrite($r['customer_id'],[],$record);}
   $result=['success'=>true,'message'=>count($rows).' contacts imported.'];$this->sql('INSERT INTO cdb_customer_import_batches(source_key,actor_id,result_json,created_at) VALUES(?,?,?,NOW())',[$key,$this->actor,json_encode($result)]);return $result;});
 }

}

/** Strict CSV contact import: preview performs no writes. All rows use existing customer accounts. */
function cw_parseCsv(string $text): array
{
 if(strlen($text)>524288)throw new DomainException('CSV exceeds 512 KB');
 $f=fopen('php://temp','r+');fwrite($f,$text);rewind($f);$header=fgetcsv($f,0,',','"','');
 $expected=['customer_id','first_name','last_name','email','phone','position'];
 if($header!==$expected)throw new DomainException('Use the sample CSV headers in the specified order');
 $rows=[];$seen=[];$line=1;
 while(($cells=fgetcsv($f,0,',','"',''))!==false){$line++;if($cells===[null])continue;if(count($rows)>=200)throw new DomainException('Import up to 200 contacts at a time');if(count($cells)!==count($expected))throw new DomainException('Invalid columns on line '.$line);
  $in=array_combine($expected,$cells);if(!preg_match('/^[1-9][0-9]*$/',$in['customer_id']))throw new DomainException('Invalid customer ID on line '.$line);
  $r=cw_contact($in);$key=$in['customer_id'].':'.$r['email'];if(isset($seen[$key]))throw new DomainException('Duplicate contact in CSV on line '.$line);$seen[$key]=true;
  $rows[]=['customer_id'=>(int)$in['customer_id'],'contact'=>$r];
 }fclose($f);if(!$rows)throw new DomainException('CSV has no contacts');return $rows;
}
