<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('CDP_ROOT',dirname(__DIR__,2));
require CDP_ROOT.'/helpers/customer_actions.php';
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function cdp_asset($s){return '/'.$s;}
$state=$argv[1]??'populated';$staff=($argv[2]??'')==='staff';
$bills=[];for($i=1;$i<=5;$i++)$bills[]=['kind'=>'order','oid'=>$i,'no'=>'AIR-'.$i.' <test>','settled'=>false,'balance'=>20,'staffHref'=>'courier_view.php?id='.$i];
$items=sl_customerActionRows($bills,[(object)['id'=>20,'state'=>'failed','expires_at'=>null]],[(object)['pre_alert_id'=>1,'tracking'=>'STORE <script>alert(1)</script>','is_package'=>0,'url_invoice'=>'']],$staff,time());
$d=['nextActions'=>['allowed'=>$state!=='denied','items'=>$state==='populated'?$items:[],'unavailable'=>$state==='error'?['Billing']:[]]];
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/assets/swiftlane/swiftlane.css"><?php if(($argv[3]??'')==='mobile'):?><link rel="stylesheet" href="/assets/swiftlane/pwa/mx.css"><?php endif;?><style>body{margin:0}.fixture{padding:16px;max-width:1100px;margin:auto}</style></head><body><main class="sl-app fixture <?= ($argv[3]??'')==='mobile'?'mx':'' ?>"><?php include CDP_ROOT.'/views/sl/pages/partials/customer_next_actions.php';?></main></body></html>
