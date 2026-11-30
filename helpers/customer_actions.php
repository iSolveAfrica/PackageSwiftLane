<?php
/** Read-only next actions. Uses the existing records and destinations; never changes their workflow. */
require_once __DIR__ . '/customer_bill_records.php';

function sl_customerActionsAllowed($user, int $customerId): bool
{
    if (empty($user->logged_in) || $customerId <= 0) return false;
    if ((int)$user->userlevel === 1) return $customerId === (int)($_SESSION['userid'] ?? 0);
    if (!$user->cdp_hasPermission(['view_client_list','edit_client'])) return false;
    $customer = sl_row('SELECT id, agency_id FROM cdb_users WHERE id = :u AND userlevel = 1', [':u'=>$customerId]);
    if (!$customer) return false;
    $scope = function_exists('cdp_getAgencyContext') ? cdp_getAgencyContext() : [];
    return empty($scope['is_restricted']) || ((int)($scope['agency_id'] ?? 0) > 0 && (int)$scope['agency_id'] === (int)$customer->agency_id);
}

/** Pure presentation rules, also exercised independently of database availability. */
function sl_customerActionRows(array $bills, array $deliveries, array $prealerts, bool $staff, int $now): array
{
    $rows = [];
    foreach ($deliveries as $r) {
        $expired = $r->state === 'quoted' && (!$r->expires_at || strtotime($r->expires_at) <= $now);
        if (!in_array($r->state, ['quoted','failed'], true)) continue;
        $rows[] = ['key'=>'delivery-'.$r->id,'icon'=>'truck','title'=>$r->state === 'failed' ? 'Delivery needs attention' : ($expired ? 'Delivery quote expired' : 'Delivery price needs approval'),
            'detail'=>'Delivery #'.(int)$r->id.' · '.($r->state === 'failed' ? 'Review the delivery update before arranging another attempt.' : ($expired ? 'Request a fresh price before dispatch.' : 'Review the price before requesting dispatch.')),
            'href'=>$staff ? 'delivery_dispatch.php?state=all&id='.(int)$r->id : 'delivery_request.php'.($expired ? '' : '?id='.(int)$r->id),
            'label'=>$staff ? 'Open dispatch' : ($expired ? 'Get a new quote' : 'Review delivery'), 'priority'=>$r->state === 'failed' ? 0 : 1];
    }
    foreach ($bills as $b) {
        if (!empty($b['settled']) || (float)$b['balance'] <= 0.005) continue;
        $rows[] = ['key'=>'bill-'.$b['kind'].'-'.($b['oid']??$b['cid']), 'icon'=>'receipt', 'title'=>'Unpaid bill · '.$b['no'],
            'detail'=>'Review the outstanding bill and available payment options.', 'href'=>$staff ? $b['staffHref'] : 'my_bills.php?filter=owing',
            'label'=>'Review bill','priority'=>2];
    }
    foreach ($prealerts as $r) {
        if ((int)$r->is_package !== 0 || trim((string)$r->url_invoice) !== '') continue;
        $rows[]=['key'=>'prealert-'.$r->pre_alert_id,'icon'=>'file','title'=>'Purchase invoice not attached',
            'detail'=>(string)$r->tracking.' · Add the purchase invoice to complete this pre-alert’s information.',
            'href'=>'prealert_list.php?filter=open&q='.rawurlencode((string)$r->tracking).'&open='.(int)$r->pre_alert_id,
            'label'=>$staff?'Review pre-alert':'Add invoice','priority'=>3];
    }
    usort($rows,fn($a,$b)=>$a['priority']<=>$b['priority'] ?: strcmp($a['key'],$b['key']));
    return $rows;
}

function sl_customerActions($user, $core, int $customerId): array
{
    if (!sl_customerActionsAllowed($user,$customerId)) return ['allowed'=>false,'items'=>[],'unavailable'=>[]];
    $staff=(int)$user->userlevel !== 1;
    $bills=[]; $deliveries=[]; $prealerts=[]; $unavailable=[];
    $canMoney=cdp_financeEnabled() && ($staff ? $user->cdp_hasPermission('view_monetary_values') : $user->cdp_hasPermission('view_my_bills'));
    if ($canMoney) {
        try {
            $bills=sl_customerBillRecords($customerId,$core);
            if ($staff) {
                $scope = function_exists('cdp_getAgencyContext') ? cdp_getAgencyContext() : [];
                if (!empty($scope['is_restricted'])) $bills = array_values(array_filter($bills, fn($b) => (int)($b['agency'] ?? 0) === (int)$scope['agency_id']));
                $bills=array_values(array_filter($bills,fn($b)=>$b['kind']==='order'
                    ? $user->cdp_hasPermission('view_shipment_details')
                    : $user->cdp_hasPermission(['view_consolidate','view_consolidate_list'])));
                foreach ($bills as &$b) $b['staffHref']=$b['kind']==='order'?'courier_view.php?id='.(int)$b['oid']:'consolidate_view.php?id='.(int)$b['cid'];
                unset($b);
            }
        } catch(Throwable $e) { $unavailable[]='Billing'; error_log('Customer actions billing read failed'); }
    }
    $canDelivery=!$staff || $user->cdp_hasPermission(['manage_freight','dispatch_riders','assign_drivers','manage_rider_fees']);
    if ($canDelivery && sl_tableExists('cdb_delivery_requests')) {
        try {
            $bind=[':u'=>$customerId]; $agency='';
            $scope=$staff && function_exists('cdp_getAgencyContext')?cdp_getAgencyContext():[];
            if (!empty($scope['is_restricted'])) { $agency=' AND agency_id = :agency'; $bind[':agency']=(int)($scope['agency_id']??-1); }
            $deliveries=sl_rows("SELECT id,state,expires_at FROM cdb_delivery_requests WHERE customer_id = :u AND state IN ('quoted','failed')".$agency.' ORDER BY id DESC LIMIT 20',$bind);
        } catch(Throwable $e) { $unavailable[]='Deliveries'; error_log('Customer actions delivery read failed'); }
    }
    if ($user->cdp_hasPermission('prealert_list') && sl_tableExists('cdb_pre_alert')) {
        try {
            $prealerts=sl_rows("SELECT pre_alert_id,tracking,is_package,url_invoice FROM cdb_pre_alert WHERE customer_id = :u AND is_package = 0 AND (url_invoice IS NULL OR TRIM(url_invoice) = '') ORDER BY pre_alert_id DESC LIMIT 20",[':u'=>$customerId]);
        } catch(Throwable $e) { $unavailable[]='Pre-alerts'; error_log('Customer actions pre-alert read failed'); }
    }
    return ['allowed'=>true,'items'=>sl_customerActionRows($bills,$deliveries,$prealerts,$staff,time()),'unavailable'=>$unavailable];
}
