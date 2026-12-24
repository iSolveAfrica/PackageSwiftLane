<?php
require_once __DIR__ . '/../../loader.php';
require_once CDP_ROOT . '/helpers/ajax_guard.php';
require_once CDP_ROOT . '/helpers/sl_view.php';
require_once CDP_ROOT . '/helpers/devops.php';
require_once CDP_ROOT . '/helpers/dev_evidence.php';
require_once CDP_ROOT . '/helpers/activity_log.php';
require_login(); // Includes CSRF validation for POST.
require_permission('view_developer');
require_protected('developer');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') sl_json(['success'=>false],405);
if (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO) sl_json(['success'=>false,'message'=>'Demo mode: changes are disabled'],403);
$section = ($_POST['kind'] ?? '') === 'control' ? 'security' : 'engineering';
cdp_devRequireSection($section, true);
$core = new Core();
try { $r=sl_engValidate($_POST); }
catch (InvalidArgumentException $e) { sl_json(['success'=>false,'message'=>$e->getMessage()],422); }
if (!cdp_devTableExists('cdb_dev_evidence')) sl_json(['success'=>false,'message'=>'Install the developer evidence migration first.'],503);
$bind=[];
foreach ($r as $k=>$v) $bind[':'.$k]=$k==='review_on' && !$v ? null : $v;
$bind[':actor_id']=(int)$_SESSION['userid'];
$bind[':recorded_at']=date('Y-m-d H:i:s');
$columns=implode(',',array_map(fn($x)=>substr($x,1),array_keys($bind)));
$ok=cdp_devX('INSERT INTO cdb_dev_evidence ('.$columns.') VALUES ('.implode(',',array_keys($bind)).')',$bind);
if (!$ok) sl_json(['success'=>false,'message'=>'Evidence could not be saved.'],503);
$GLOBALS['cdp_activity_logged']=true;
cdp_activityLog(['module'=>'developer','action'=>'developer.evidence.append','action_label'=>'Record evidence','verb'=>'create','outcome'=>'success',
    'entity_type'=>'dev_evidence','entity_label'=>$r['record_key'],'summary'=>'Evidence revision: '.$r['kind'].' / '.$r['record_key'].' / '.$r['status']]);
sl_json(['success'=>true,'message'=>'Evidence revision saved. Previous revisions are retained.']);
