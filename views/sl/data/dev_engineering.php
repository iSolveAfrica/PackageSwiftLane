<?php
require_once CDP_ROOT . '/views/sl/data/dev_observe.php';
require_once CDP_ROOT . '/helpers/dev_evidence.php';
function sl_engData($user, $core): array
{
    $records = array_values(array_filter(sl_engRecords(),fn($r)=>$r->kind!=='control'));
    $tabs=['dashboard'=>'Engineering health','dora'=>'DORA metrics','tests'=>'Tests','healing'=>'Healing activity','risk'=>'Risk map','memory'=>'Memory cortex','automation'=>'Automation engines','tools'=>'Connected tools'];
    $tab=is_string($_GET['tab']??null) && isset($tabs[$_GET['tab']]) ? $_GET['tab'] : 'dashboard';
    $pulls=[]; $botPrs=null;
    if (sl_dvxAllowed($user,'github') && cdp_devTableExists('cdb_dev_gh_pulls')) $pulls=cdp_devQ('SELECT number,title,state,author,url,synced_at FROM cdb_dev_gh_pulls ORDER BY updated_at DESC LIMIT 12');
    if ($pulls) {
        $botPrs=(int)(cdp_devOne("SELECT COUNT(*) n FROM cdb_dev_gh_pulls WHERE author LIKE '%[bot]' AND created_at >= :since", [':since'=>date('Y-m-d H:i:s',time()-30*86400)])->n??0);
    }
    return ['botPrs'=>$botPrs,'ready'=>cdp_devTableExists('cdb_dev_evidence'),'records'=>$records,'stats'=>sl_engStats($records),'tabs'=>$tabs,'tab'=>$tab,'pulls'=>$pulls,'security'=>false,'history'=>sl_engHistory(false)];
}
function sl_engSecurityData($user, $core): array
{
    $records=sl_engRecords('control'); $by=[];
    foreach ($records as $r) $by[$r->record_key]=$r;
    $counts=['verified'=>0,'open'=>0,'in_progress'=>0,'failed'=>0,'not_applicable'=>0,'not_assessed'=>0,'expired'=>0];
    foreach (sl_engControls() as $key=>$title) {
        $r=$by[$key]??null; $status=$r ? $r->status : 'not_assessed';
        if ($r && $r->review_on && $r->review_on<date('Y-m-d')) $status='expired';
        $counts[$status]++;
    }
    return ['ready'=>cdp_devTableExists('cdb_dev_evidence'),'records'=>$records,'by'=>$by,'controls'=>sl_engControls(),'counts'=>$counts,'security'=>true,'history'=>sl_engHistory(true),
        'https'=>sl_devHttps(),'headers'=>sl_devHeaders(),'backup'=>sl_devBackup()];
}
function sl_engTracesData($user, $core): array
{
    $q=is_string($_GET['q']??null)?substr(trim($_GET['q']),0,120):'';
    $errors=($_GET['errors']??'')==='1';
    $rows=[];
    if (cdp_devTableExists('cdb_dev_requests')) {
        $bind=[':since'=>date('Y-m-d H:i:s',time()-86400)];
        $where='ts >= :since';
        if ($q!=='') { $where.=' AND route LIKE :q'; $bind[':q']='%'.$q.'%'; }
        if ($errors) $where.=' AND status >= 400';
        $rows=cdp_devQ('SELECT id,ts,route,method,status,ms,mem_kb,kind,fatal FROM cdb_dev_requests WHERE '.$where.' ORDER BY id DESC LIMIT 100',$bind);
    }
    return ['rows'=>$rows,'q'=>$q,'errors'=>$errors];
}
