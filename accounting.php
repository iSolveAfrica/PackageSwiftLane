<?php
require_once __DIR__.'/loader.php';
$user=new User();
$core=new Core();
require_once __DIR__.'/helpers/sl_view.php';
require_once __DIR__.'/helpers/finance_switch.php';
require_once __DIR__.'/helpers/accounting.php';
require_once __DIR__.'/helpers/accounting_reports.php';
require_once __DIR__.'/helpers/accounting_actions.php';
require_once __DIR__.'/helpers/csrf.php';
sl_gate();
cdp_financeGuardPage();
$pdo=(new Conexion())->dbh;
$pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
if (!acc_ready($pdo)) {
    if (defined('CDP_APP_MODE_DEMO') && CDP_APP_MODE_DEMO) {
        http_response_code(503);exit('Accounting must be initialized before enabling demo mode.');
    }
    if (!in_array((int)$user->userlevel,[2,9],true) || cdp_getAgencyContext()['is_restricted']) {
        http_response_code(503);
        exit('Accounting setup is awaiting an administrator.');
    }
    acc_install($pdo);
    $user->permissions=[];
    $user->cdp_getUserPermissions();
}
if (!acc_allowed($user)) {
    header('Location: error403.php');exit;
}
acc_plusInstall($pdo);
$s=new SwiftAccounting($pdo,(int)$user->uid);
$pages=acc_pages();
$view=isset($accView)?$accView:acc_text($_GET,'view',30,'dashboard');
if (!isset($pages[$view])) {http_response_code(404);exit('Accounting page not found.');}
require_once __DIR__.'/helpers/accounting_sync.php';
$syncErrors=acc_processQueue($pdo);
$error=$syncErrors?implode(' ', $syncErrors):'';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        if (!cdp_csrf_validate_request()) throw new DomainException('Your form expired. Reload and try again.');
        $action=acc_text($_POST,'action',30);
        if (!acc_allowed($user,acc_actionPermission($action))) {
            http_response_code(403);throw new DomainException('Your role cannot perform this accounting action.');
        }
        if (in_array($action,['bank_map','bank_void','rule_auto'],true) && !acc_allowed($user,'accounting_bank')) throw new DomainException('Banking permission is required.');
        $_SESSION['accounting_notice']=acc_dispatch($s,$action,$_POST);
        header('Location: '.($accBack ?? 'accounting.php?view='.rawurlencode($view)),true,303);exit;   // $accBack: set by expenses_bills.php
    } catch (DomainException | InvalidArgumentException $e) {
        $error=$e->getMessage();
    } catch (Throwable $e) {
        error_log('Accounting action: '.$e->getMessage());
        $error='The operation could not be saved. Check for duplicate references or invalid records and try again.';
    }
}
try {
    $from=sl_accountingDate(acc_text($_GET,'from',10,date('Y-01-01')));
    $to=sl_accountingDate(acc_text($_GET,'to',10,date('Y-m-d')));
    if ($from>$to || (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days>3660) throw new DomainException('Choose a reporting range of at most ten years.');
    $report=acc_text($_GET,'report',40,'profit_loss');
    $account=acc_id($_GET,'account');
    if ($report==='profit_ytd') $from=acc_fiscalStart($s,$to);
    $reportRows=$view==='reports'?acc_report($s,$report,$from,$to,$account):[];
} catch (DomainException | InvalidArgumentException $e) {
    http_response_code(422);$error=$e->getMessage();$from=date('Y-01-01');$to=date('Y-m-d');$report='profit_loss';$reportRows=[];$account=0;
}
if (isset($_GET['export']) && $view==='reports' && $error==='') {
    require_once 'helpers/protected_area.php';
    sl_protectedGuard('finance','Accounting');   // the file asks for the password like the page
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="accounting-'.$report.'.csv"');
    $out=fopen('php://output','w');
    $headers=[];foreach ($reportRows as $r) $headers=array_values(array_unique(array_merge($headers,array_keys($r))));
    fputcsv($out,$headers,',','"','');
    foreach ($reportRows as $r) {
        $values=[];foreach ($headers as $h) {
            $v=(string)($r[$h]??'');$values[]=preg_match('/^[=+\-@\t\r]/',$v)?"'".$v:$v;
        }
        fputcsv($out,$values,',','"','');
    }
    exit;
}
$d=['service'=>$s,'view'=>$view,'pages'=>$pages,'from'=>$from,'to'=>$to,'error'=>$error,'notice'=>$_SESSION['accounting_notice']??'',
    'accounts'=>$s->query('SELECT * FROM cdb_acc_accounts ORDER BY code')->fetchAll(PDO::FETCH_ASSOC),
    'report'=>$report,'report_rows'=>$reportRows,'account'=>$account,
    'pending_sync'=>(int)$s->query('SELECT COUNT(*) FROM cdb_acc_sync_queue')->fetchColumn(),
    'dashboard'=>acc_dashboard($s,$from,$to),'request_key'=>bin2hex(random_bytes(16)),
    'can'=>[]];
unset($_SESSION['accounting_notice']);
foreach (['prepare','post','bank','settings'] as $permission) $d['can'][$permission]=acc_allowed($user,'accounting_'.$permission);
header('Cache-Control: private, no-store');
sl_render($accRender ?? 'Accounting', ['id'=>'accounting','title'=>$pages[$view].' · Accounting','board'=>'Accounting',
    'accounting_view'=>$view,'wide'=>true,'navCollapsed'=>true,'styles'=>['assets/swiftlane/accounting.css'],'scripts'=>['dataJs/sl/accounting.js']],$d);
