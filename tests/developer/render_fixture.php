<?php
// Isolated view fixture; never loads production configuration or writes to the database.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('CDP_ROOT',dirname(__DIR__,2));
require CDP_ROOT.'/helpers/dev_evidence.php';
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function cdp_devCanUse($u){return true;}
function sl_devMs($v){return round($v).' ms';}
function sl_devBytes($v){return round($v/1024).' KB';}
function sl_route($v,$params=[]){return 'dev_logs.php?'.http_build_query($params);}
$user=new stdClass();
$tab=$argv[1]??'dashboard';
$records=[];
foreach ([['test','verified','auth/login/run-12','Authentication suite',['passes'=>36,'failures'=>2,'duration_s'=>1.3]],['finding','open','security/dependency-1','Dependency vulnerability',[]],['healing','verified','fix/session-expiry','Session expiry regression fixed',['count'=>1,'category'=>'auto']],['refactor','verified','refactor/auth','Authentication module',['lines'=>240,'category'=>'modularized']]] as [$kind,$status,$key,$title,$m]){
$records[]=(object)['id'=>1,'kind'=>$kind,'status'=>$status,'record_key'=>$key,'title'=>$title,'severity'=>'high','owner'=>'Platform team','measurements'=>json_encode($m),'evidence_url'=>'https://example.com/evidence','notes'=>'TEST FIXTURE ONLY. Measured result in this isolated rendering test.','observed_at'=>date('Y-m-d H:i:s'),'recorded_at'=>date('Y-m-d H:i:s'),'review_on'=>date('Y-m-d',time()+86400),'actor_id'=>1];
}
$d=['ready'=>true,'security'=>false,'records'=>$records,'stats'=>sl_engStats($records),'tabs'=>['dashboard'=>'Engineering health','dora'=>'DORA metrics','tests'=>'Tests','healing'=>'Healing activity','risk'=>'Risk map','memory'=>'Memory cortex','automation'=>'Automation engines','tools'=>'Connected tools'],'tab'=>$tab,'pulls'=>[]];
$view='DevEngineering';
if($tab==='security'){
$view='DevSecurity';$d=['ready'=>true,'security'=>true,'by'=>[],'records'=>[],'controls'=>sl_engControls(),'counts'=>['verified'=>0,'not_assessed'=>93,'open'=>0,'in_progress'=>0,'failed'=>0,'expired'=>0,'not_applicable'=>0],'https'=>['request'=>false],'headers'=>[],'backup'=>['count'=>0,'latest_at'=>0]];
}
if($tab==='traces'){$view='DevTraces';$d=['q'=>'','errors'=>false,'rows'=>[(object)['id'=>1,'method'=>'GET','route'=>'dev_overview.php','status'=>200,'ms'=>124,'mem_kb'=>2048,'ts'=>date('Y-m-d H:i:s')]]];}
if (($argv[2]??'')==='empty') { $d['ready']=false; $d['rows']=[]; }
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="/assets/swiftlane/swiftlane.css"><link rel="stylesheet" href="/assets/swiftlane/dev_theme.css"><link rel="stylesheet" href="/assets/swiftlane/pages/DevOverview.css"><style>body{margin:0}.fixture{display:grid;grid-template-columns:220px minmax(0,1fr);min-height:100vh}.fixture aside{padding:24px;border-right:1px solid #1e2b40}.fixture aside a{display:block;margin:18px 0;color:#93a1b6;text-decoration:none}.fixture main{padding:24px;min-width:0}@media(max-width:700px){.fixture{grid-template-columns:1fr}.fixture aside{display:none}}</style></head><body><div class="sl-app dk dvx fixture"><aside><b>SWIFT LANE</b><p>Isolated test fixture</p><a href="/dashboard.html">Developer Console</a><a href="/dashboard.html">Engineering Health</a><a href="/security.html">ISO 27001 Security</a><a>Services</a><a>Logs</a><a>Metrics</a><a href="/traces.html">Traces</a><a>Infrastructure</a><a>Deployments</a><a>Alerts</a></aside><main class="sl-main"><?php include CDP_ROOT.'/views/sl/pages/'.$view.'.php'; ?></main></div><script src="/dataJs/sl/dev_evidence.js"></script></body></html>
