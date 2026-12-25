<?php
/** <head> for every Swift Lane design page. Expects $slPage (title, board, styles, theme). */
$slTitle = ($slPage['title'] ?? 'Swift Lane') . ' | ' . ($core->site_name ?? 'Swift Lane');
$slBoardCss = $slPage['board'] ? 'assets/swiftlane/pages/' . $slPage['board'] . '.css' : '';
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-param" content="<?= h(cdp_csrf_param()) ?>">
<meta name="csrf-token" content="<?= h(cdp_csrf_token()) ?>">
<meta name="sl-user" content="<?= (int) ($_SESSION['userid'] ?? 0) ?>">
<meta name="color-scheme" content="light dark">
<script>window.SL_KING = <?= json_encode(function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE', JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
<?php require_once CDP_ROOT . '/helpers/sl_maps.php'; ?>
<script>window.SL_MAPS = <?= json_encode(sl_mapsPublic(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?>;</script>
<script defer src="<?= h(cdp_asset('assets/swiftlane/slmaps.js')) ?>"></script>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/slmaps.css')) ?>">
<title><?= h($slTitle) ?></title>
<?php
require_once CDP_ROOT . '/helpers/sl_seo.php';
$slBase = sl_publicBase(defined('CDP_APP_URL') ? CDP_APP_URL : '');
$slPublic = ($slPage['robots'] ?? '') === 'index, follow'
    && in_array($slPage['canonical'] ?? '', sl_publicPages($core), true);
?>
<meta name="robots" content="<?= $slPublic ? 'index, follow' : 'noindex, nofollow' ?>">
<?php if ($slPublic): ?>
<meta name="description" content="<?= h($slPage['description'] ?? '') ?>">
<?php if ($slBase !== ''): $slCanonical = $slBase . '/' . $slPage['canonical']; ?>
<link rel="canonical" href="<?= h($slCanonical) ?>">
<link rel="sitemap" type="application/xml" href="<?= h($slBase . '/sitemap.php') ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= h($slTitle) ?>">
<meta property="og:description" content="<?= h($slPage['description'] ?? '') ?>">
<meta property="og:url" content="<?= h($slCanonical) ?>">
<meta property="og:image" content="<?= h($slBase . '/assets/swiftlane/brand/swift-mark.png') ?>">
<?php endif; endif; ?>
<link rel="icon" type="image/png" href="<?= h(cdp_asset('assets/swiftlane/brand/favicon-64.png')) ?>"><link rel="apple-touch-icon" href="<?= h(cdp_asset('assets/swiftlane/brand/swift-mark.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/swiftlane.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/app.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/color.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/protected.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/zone.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/ai-page.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/chart-cards.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/stats-fold.css')) ?>">
<?php if (!empty($_SESSION['userid'])): /* square charts (views/sl/phone/_charts.php) on the computer too */ ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-charts.css')) ?>">
<script defer src="<?= h(cdp_asset('dataJs/sl/phone/charts.js')) ?>"></script>
<?php endif; ?>
<?php if ($slBoardCss && is_file(CDP_ROOT . '/' . $slBoardCss)): ?>
<link rel="stylesheet" href="<?= h(cdp_asset($slBoardCss)) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/chart-interactions.css')) ?>">
<script defer src="<?= h(cdp_asset('dataJs/sl/chart_interactions.js')) ?>"></script>
<?php foreach ((array) ($slPage['styles'] ?? []) as $slCss): ?>
<link rel="stylesheet" href="<?= h(cdp_asset($slCss)) ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/experience.css')) ?>">
<?php require_once CDP_ROOT . '/helpers/export_guard.php'; if (!cdp_canExportData()): /* exports are admin-only: hide every export control (the server refuses them too) */ ?>
<style>a[href*="export=csv"],a[href*="export=xls"],a[href*="export=xlsx"],a[href*="_excel.php"],a[href*="format=csv"],a[href*="format=xls"],a[href*="format=xlsx"],a[href*="action=export"],a[href*="op=export"],a[href*="_export_ajax.php"],[data-rv-export],[data-export],button[onclick*="exportExcel"],button[onclick*="_excel"]{display:none!important}</style>
<?php endif; ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/surface-colors.css')) ?>">
<script defer src="<?= h(cdp_asset('assets/swiftlane/experience.js')) ?>"></script>
<script>
(function(){try{var t=localStorage.getItem('sl.theme');if(t==='dark'||(t==='auto'&&matchMedia('(prefers-color-scheme: dark)').matches)){document.documentElement.classList.add('sl-dark');}}catch(e){}})();
</script>

<?php require_once __DIR__ . '/../../../helpers/pwa.php'; sl_pwa_head(); ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/auth-mobile.css')) ?>">
<?php if (function_exists('sl_userIs') && sl_userIs('client')): require_once CDP_ROOT . '/helpers/sl_appframe.php'; ?>
<meta name="sl-appframe" content="<?= sl_appFrameable() && ($_COOKIE['sl_appview'] ?? '') !== 'off' && empty($slPage['legacy']) ? '1' : '0' ?>">
<script defer src="<?= h(cdp_asset('dataJs/sl/appframe.js')) ?>"></script>
<?php endif; ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/shortcuts.css')) ?>">
<?php if (!empty($GLOBALS['slEmbed'])): /* Swift Lane Shield: a Dev & Sec page shown inside the Shield wears its design (assets/swiftlane/shield-skin.css) */ ?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/devconsole/shield-fonts.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/shield-skin.css')) ?>">
<script>
/* Follow the Shield's light / dark switch (dark unless the Shield is set to light), live, and give the cards the
   Shield's spotlight under the pointer. */
(function () {
  var d = document.documentElement;
  function mode() {
    var t = '';
    try { if (window.parent !== window) t = window.parent.document.documentElement.getAttribute('data-rf-theme') || ''; } catch (e) {}
    if (!t) { try { t = localStorage.getItem('sl-dc-theme') || ''; } catch (e) {} }
    return t === 'light' ? 'light' : 'dark';
  }
  function apply() {
    var dark = mode() === 'dark', app = document.getElementById('sl-app');
    d.classList.add('sl-shield');
    d.classList.toggle('sh-light', !dark);
    d.classList.toggle('sl-dark', dark);
    if (app) { app.setAttribute('data-force-dark', ''); app.classList.toggle('dk', dark); }
  }
  apply();
  document.addEventListener('DOMContentLoaded', apply);
  addEventListener('load', apply);
  addEventListener('storage', function (e) { if (e.key === 'sl-dc-theme' || e.key === 'sl.theme') apply(); });
  try { new MutationObserver(apply).observe(window.parent.document.documentElement, { attributes: true, attributeFilter: ['data-rf-theme'] }); } catch (e) {}
  document.addEventListener('pointermove', function (e) {
    var c = e.target.closest && e.target.closest('.sl-card,.dvx-card'); if (!c) return;
    var r = c.getBoundingClientRect();
    c.style.setProperty('--mx', (e.clientX - r.left) + 'px'); c.style.setProperty('--my', (e.clientY - r.top) + 'px');
  }, { passive: true });
})();
</script>
<?php endif; ?>
