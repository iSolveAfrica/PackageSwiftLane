<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
// Isolated template data only; no bootstrap, credentials or production queries.
define('CDP_ROOT',dirname(__DIR__,2));function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$client=($argv[1]??'')!=='staff';$empty=($argv[2]??'')==='empty';
$d=['ready'=>($argv[2]??'')!=='missing','id'=>10,'client'=>$client,'canEdit'=>true,
 'account'=>(object)['version'=>1,'account_type'=>'business','company'=>'Fixture Company'],
 'contacts'=>$empty?[]:[(object)['id'=>1,'first_name'=>'Ada','last_name'=>'Contact','email'=>'ada@example.test','phone'=>'+233200000000','position'=>'Accounts','resources'=>'billing','active'=>1,'portal_user_id'=>12,'version'=>1]],
 'locations'=>$empty?[]:[(object)['id'=>1,'label'=>'Office <test>','purpose'=>'shipping','is_default'=>1,'address'=>'Test street','contact_name'=>'Ada','contact_phone'=>'+233200000000','instructions'=>'Gate','version'=>1]],
 'requests'=>[(object)['id'=>1,'address'=>'Test street']],
 'groups'=>[(object)['id'=>1,'name'=>'Business'],(object)['id'=>2,'name'=>'Frequent shippers']], 'members'=>[1],
 'events'=>$empty?[]:[(object)['action'=>'contact.saved','created_at'=>'2026-11-30 10:00:00','actor_id'=>10,'source_key'=>'contact:1','detail_json'=>'{"email":"ada@example.test"}']],
 'duplicates'=>[],'invites'=>[],'delegations'=>[]];
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/assets/swiftlane/swiftlane.css"><link rel="stylesheet" href="/assets/swiftlane/customer-workspace.css"><style>body{margin:0}.fixture{padding:20px;max-width:1100px;margin:auto}</style></head><body><main class="sl-app fixture"><?php include CDP_ROOT.'/views/sl/pages/CustomerWorkspace.php'; ?></main><script src="/dataJs/sl/customer_workspace.js"></script></body></html>
