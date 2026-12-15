<?php
/** Run with php tests/developer/evidence_test.php; no database or production credentials. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__.'/../../helpers/dev_evidence.php';
function check($yes,$message){if(!$yes)throw new RuntimeException($message);}
$base=['kind'=>'test','record_key'=>'repo/auth/run-1','title'=>'Authentication test','owner'=>'QA','status'=>'verified','severity'=>'medium',
'evidence_url'=>'https://example.com/ci/1','notes'=>'Measured run, reviewed by QA','observed_at'=>date('Y-m-d H:i:s'),'review_on'=>'','passes'=>'20','failures'=>'2','duration_s'=>'1.25'];
$r=sl_engValidate($base);check(json_decode($r['measurements'],true)['duration_s']===1.25,'Preserve measured duration');
$rejections=[['evidence_url'=>'javascript:alert(1)'],['evidence_url'=>'https://secret:token@example.com'],['record_key'=>'x<script>'],['passes'=>'1.2'],['failures'=>'-1'],['duration_s'=>'NaN'],['observed_at'=>'2026-02-30 12:00:00'],['kind'=>['test']],['status'=>'certified'],['passes'=>''],['owner'=>''],['kind'=>'control','record_key'=>'A.8.99','review_on'=>'2026-12-30'],['kind'=>'control','record_key'=>'A.8.8','review_on'=>''],['observed_at'=>date('Y-m-d H:i:s',time()+86400)]];
foreach($rejections as $change){try{sl_engValidate(array_replace($base,$change));throw new RuntimeException('Accepted invalid input: '.json_encode($change));}catch(InvalidArgumentException $e){}}
$controls=sl_engControls();check(count($controls)===93,'All 93 controls');check(isset($controls['A.5.37'],$controls['A.6.8'],$controls['A.7.14'],$controls['A.8.34']),'All control categories complete');
$control=sl_engValidate(array_replace($base,['kind'=>'control','record_key'=>'A.8.8','review_on'=>'2026-12-30','status'=>'not_applicable']));check($control['status']==='not_applicable','Explicit applicability supported');
$empty=sl_engStats([]);check($empty['bugs']===null && $empty['lines']===null && $empty['lead']===[],'Missing evidence is unknown, not a manufactured zero');
$make=fn($kind,$status,$m,$days=0)=>(object)['kind'=>$kind,'status'=>$status,'severity'=>'high','observed_at'=>date('Y-m-d H:i:s',time()-$days*86400),'measurements'=>json_encode($m)];
$stats=sl_engStats([
 $make('deployment','verified',['category'=>'production','lead_seconds'=>120]),
 $make('deployment','failed',['category'=>'production','lead_seconds'=>null,'recovery_seconds'=>600]),
 $make('deployment','verified',['category'=>'staging','lead_seconds'=>999]),
 $make('deployment','verified',['category'=>'production','lead_seconds'=>999],31),
 $make('healing','verified',['category'=>'auto','count'=>3]),$make('healing','open',['category'=>'auto','count'=>100]),
 $make('refactor','verified',['category'=>'legacy','lines'=>250]),$make('finding','open',[],60),$make('finding','verified',[]),
]);
check($stats['deploys']===2 && $stats['failed']===1,'Production-only DORA window');
check($stats['lead']===[120] && $stats['recovery']===[600],'Exclude missing durations and staging');
check($stats['bugs']===3 && $stats['lines']===250,'Only verified changes count');
check($stats['severity']['high']===1,'Unresolved risks survive activity window');
echo "PASS: evidence validation, 93 controls, unknown states, DORA scope and measured outcomes\n";
