<?php
/**
 * The Email builder moved into the Send page (comms_send.php, Communications):
 * a campaign by e-mail; ?email= addresses become a direct send to those
 * addresses. Saved designs (cdb_newsletter_designs) open in the Send page's
 * e-mail canvas through ajax/tools/newsletter_ajax.php.
 */
require_once 'loader.php';
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_phone.php';
if (!isset($_GET['email']) && sl_phoneView('EmailBuilder') !== '') { // on a phone: saved designs and their blocks
    $user = new User();
    $core = new Core();
    sl_gate('manage_newsletter');
    require_once 'helpers/querys.php';
    require_once 'helpers/newsletter.php';
    $set = cdp_getSettingsCourier();
    sl_render('EmailBuilder', ['id' => 'emailbuilder', 'title' => 'Email builder', 'board' => 'EmailBuilder'], ['cfg' => ['ready' => cdp_nlTablesReady(), 'ajax' => 'ajax/tools/newsletter_ajax.php',
        'siteUrl' => rtrim((string) ($set->site_url ?? ''), '/'), 'siteName' => (string) ($core->site_name ?? ''), 'logo' => !empty($core->logo) ? 'assets/' . $core->logo : '']]);
    exit;
}
header('Location: comms_send.php?' . (isset($_GET['email']) ? http_build_query(['mode' => 'several', 'channel' => 'email', 'email' => (string) $_GET['email']]) : 'mode=campaign&channel=email'), true, 302);
exit;
