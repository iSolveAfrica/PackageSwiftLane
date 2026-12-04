<?php
/**
 * M-CPreAlertEdit: one pre-alert for editing (prealert_add.php?id=N). Same rules as the list's edit dialog
 * (cdp_preAlertCanEdit: the owner while it is open, or staff with prealert_edit) and the same endpoint
 * (ajax/sl/prealert_ajax.php op=update|close|reopen).
 */
require_once __DIR__ . '/ops_common.php';
require_once CDP_ROOT . '/helpers/prealert.php';

function sl_preAlertEditData($user, int $id): array
{
    $r = cdp_preAlertGet($id);
    if ($r && sl_userIs('client') && (int) $r->customer_id !== (int) $_SESSION['userid']) $r = null;
    if ($r && !sl_userIs('client')) {
        $ctx = function_exists('cdp_getAgencyContext') ? cdp_getAgencyContext() : ['is_restricted' => false];
        if (!empty($ctx['is_restricted']) && (int) sl_scalar('SELECT agency_id FROM cdb_users WHERE id = :id', [':id' => (int) $r->customer_id]) !== (int) $ctx['agency_id']) $r = null;
    }
    if (!$r) return ['row' => null, 'id' => $id];
    [$stL, $stC] = cdp_preAlertStatus($r);
    $state = (int) $r->is_package;
    $late = $state === 0 && $r->estimated_date && strtotime($r->estimated_date) < strtotime('today');
    $linked = $state === 1 ? ['ref' => (string) ($r->package_ref ?? ''), 'href' => !empty($r->package_id) ? (($r->package_module ?? '') === 'air' ? 'courier_view.php?id=' : 'customer_packages_view.php?id=') . (int) $r->package_id : '', 'at' => !empty($r->linked_at) ? sl_date($r->linked_at) : ''] : null;
    $inv = (string) $r->url_invoice;
    $invFile = $inv !== '' && is_file(CDP_ROOT . '/' . $inv) ? CDP_ROOT . '/' . $inv : '';
    return [
        'row' => $r, 'id' => (int) $r->pre_alert_id, 'state' => $state, 'st' => $stL, 'cls' => $stC, 'late' => $late,
        'lateBy' => $late ? (int) floor((strtotime('today') - strtotime($r->estimated_date)) / 86400) : 0,
        'tracking' => (string) $r->tracking, 'provider' => (string) $r->provider_shop, 'courier' => (int) $r->courier_com, 'courierName' => (string) ($r->name_com ?? ''),
        'description' => (string) $r->package_description, 'price' => (float) $r->purchase_price,
        'date' => $r->estimated_date && $r->estimated_date !== '0000-00-00' ? date('Y-m-d', strtotime($r->estimated_date)) : '',
        'sent' => sl_date($r->prealert_date), 'updated' => !empty($r->updated_at) ? sl_ago($r->updated_at) : '',
        'closedAt' => !empty($r->closed_at) ? sl_date($r->closed_at) : '', 'closedWhy' => (string) ($r->closed_reason ?? ''),
        'invoice' => $inv, 'invoiceName' => $inv !== '' ? basename($inv) : '', 'invoiceSize' => $invFile !== '' ? round(filesize($invFile) / 1024) . ' KB' : '',
        'linked' => $linked,
        'canEdit' => cdp_preAlertCanEdit($user, $r),
        'canClose' => $state === 0 && (sl_userIs('client') || $user->cdp_hasPermission('prealert_edit')),
        'canReopen' => $state === 2 && (sl_userIs('client') || $user->cdp_hasPermission('prealert_edit')),
        'couriers' => sl_rows('SELECT id, name_com FROM cdb_courier_com ORDER BY name_com'),
        'closeDays' => function_exists('cdp_automationParam') ? (int) cdp_automationParam('prealert_close_overdue', 'days', 30) : 30,
        'hub' => (string) sl_scalar("SELECT CONCAT(name_off, CASE WHEN city <> '' THEN CONCAT(' · ', city) ELSE '' END) FROM cdb_offices ORDER BY id", [], ''),
    ];
}
