<?php
/** Phone frame, top: <head> of every page plus the phone app stylesheet, then the design's .mx frame. */
require_once CDP_ROOT . '/helpers/sl_phone.php';
require_once CDP_ROOT . '/helpers/sl_mobile.php';
require_once CDP_ROOT . '/helpers/sl_mx.php';   // card, row, KPI and switch helpers every template may use
require_once CDP_ROOT . '/helpers/sl_nav.php';
unset($GLOBALS['slPhoneSheets'], $GLOBALS['slPhoneMore'], $GLOBALS['slPhoneSquares']);
require_once __DIR__ . '/_charts.php'; // charts as squares
require_once __DIR__ . '/_sp.php'; // small squares in tiles
$slPhone = ($slPage['phone'] ?? []) + ['nav' => '', 'tab' => '', 'cls' => '', 'scripts' => []];
$slPhoneBoard = (string) ($slPage['board'] ?? ''); // kept for the AI pop-up (suggested questions per screen)
if (empty($slPhoneGeneric)) $slPage['board'] = ''; // the web page's own stylesheet is for the web layout (kept for _web.php)
?>
<!DOCTYPE html>
<html lang="<?= h($config_lang ?? 'en') ?>" dir="<?= h($direction_layout ?? 'ltr') ?>" class="mx-html">
<head>
<?php include CDP_ROOT . '/views/sl/inc/head.php'; ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-v2.css')) ?>"><?php /* the phone design; last, so nothing above changes it */ ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-v2-app.css')) ?>">
<?php if ($slTab = sl_isTablet()): /* the tablet frame, and the tablet parts for screens made for it */ ?><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet-frame.css')) ?>">
<?php if (!empty($_SESSION['userid'])): /* the privacy lock covers the whole tablet */ ?><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet/lock.css')) ?>"><?php endif; ?>
<?php if (!empty($GLOBALS['slTabletScreen'])): ?><link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/tablet.css')) ?>">
<?php endif; endif; ?>
</head>
<body class="mx-page" data-mobile-role="<?= h(sl_bodyRole()) ?>" data-phone-view="<?= h($slPhoneView) ?>">
<?php if (!empty($_SESSION['userid']) && is_file(CDP_ROOT . '/dataJs/sl/phone/privacy_lock.js')): /* covers the app while another app is open; off until switched on in sessions.php */ ?><script src="<?= h(cdp_asset('dataJs/sl/phone/privacy_lock.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($_SESSION['sl_flash'])): $slFlash = $_SESSION['sl_flash']; unset($_SESSION['sl_flash']); ?>
<div class="sl-banner <?= h($slFlash['type'] ?? 'ok') ?> sl-flash-float" role="status"><?= h($slFlash['text'] ?? '') ?></div>
<?php endif; ?>
<?php ob_start(); ?>
