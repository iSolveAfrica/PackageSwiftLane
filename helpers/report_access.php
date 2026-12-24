<?php
/**
 * Who may download or print the legacy report exports (report_*_excel.php, report_*_print.php,
 * top_users_*). These pages used to check only that someone was logged in, so any customer could
 * download company-wide shipments, payments and customer balances. Now: a staff, agency or admin
 * account (never a customer or rider) holding the report permission. A logged-in user without it
 * gets 403 instead of the login redirect, so there is no redirect loop.
 */
require_once __DIR__ . '/rbac.php';
require_once __DIR__ . '/finance_switch.php';

/** May this user see amounts in the reports? Same rule as the reports hub. */
function cdp_reportShowMoney($user): bool
{
    return cdp_financeEnabled() && cdp_canViewMoney($user, 'finance');
}

/** The reports that hold nothing but amounts: payments received, customer balances, accounts summary. */
function cdp_reportIsMoneyOnly(string $page): bool
{
    return (bool) preg_match('/^report_(payments_received|customers_balance|summary)_/', $page);
}

/**
 * The ?range= value of the report pages: two dates joined by " - " (the pickers send 2026/1/31 - 2026/2/28),
 * or '' for "no date filter". Anything else counts as no filter, so it can never reach the page or a query.
 */
function cdp_reportRange($range): string
{
    $range = is_string($range) ? trim($range) : '';
    $date = '\d{4}[\/-]\d{1,2}[\/-]\d{1,2}';
    return preg_match("/^$date - $date\z/", $range) ? $range : '';
}

/** The dates of a report as its header prints them. */
function cdp_reportRangeLabel(string $range): string
{
    return $range === '' ? 'All dates' : str_replace('-', '/', str_replace(' - ', ' to ', $range));
}

/** Stop a user without the money right on a report that holds nothing but amounts. */
function cdp_reportMoneyGuard($user): void
{
    if (!cdp_reportShowMoney($user)) {
        http_response_code(403);
        exit('You do not have access to this report.');
    }
}

function cdp_reportExportAllowed($user, string $page): bool
{
    if (!$user || empty($user->logged_in)) return false;
    $user->cdp_getUserPermissions();
    $rank = cdp_roleRankById((int) $user->userlevel);
    if ($rank < 1 || (function_exists('cdp_roleHasFlag') && cdp_roleHasFlag((int) $user->userlevel, 'is_driver')) || (int) $user->userlevel === 3) {
        return false;
    }
    if (str_starts_with($page, 'top_users_air')) $need = ['top_users_air_print', 'view_top_users_air', 'view_general_reports'];
    elseif (str_starts_with($page, 'top_users_sea')) $need = ['top_users_sea_print', 'view_top_users_sea', 'view_general_reports'];
    else $need = ['view_general_reports'];
    return $user->cdp_hasPermission($need);
}

/** Stop a logged-in user who may not export reports. */
function cdp_reportExportGuard($user, string $page): void
{
    if ($user->cdp_loginCheck() == true && (!cdp_reportExportAllowed($user, $page) || (cdp_reportIsMoneyOnly($page) && !cdp_reportShowMoney($user)))) {
        http_response_code(403);
        exit('You do not have access to this report.');
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close(); // reports only read: a long one must not hold up this person's other pages
    }
}
