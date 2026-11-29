<?php
/**
 * The shared operations-console shell (Security Center, Developer Console).
 * Ported from the Raptors build: a dark console frame with grouped sidebar
 * navigation, a hash router, "Jump to a section" search and a light/dark
 * switch. Everything inside <main> is drawn by dataJs/ops_console.js from
 * the JSON the page's endpoint returns. The caller sets $cs:
 *
 *   $cs = [
 *     'title' => 'Security Center', 'sub' => 'Security & reliability',
 *     'icon' => 'ph-shield-check', 'endpoint' => 'ajax/console/security_ajax.php',
 *     'nav' => [['Group', [['key', 'Label', 'ph-icon'], …]], …],  // a 4th item, 'page.php', links out
 *     'links' => [['reports.php', 'Reports', 'ph-chart-bar'], …], // icon optional
 *     'can_act' => bool,
 *     'back' => 'index.php', 'back_label' => 'Back to the admin',
 *   ];
 */
if (!function_exists('cdp_csrf_token')) { require_once CDP_ROOT . '/helpers/csrf.php'; }
if (!function_exists('cdp_asset')) { require_once CDP_ROOT . '/helpers/asset.php'; }
$e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$csMe = trim((string) ($_SESSION['name'] ?? '')) ?: (string) ($_SESSION['username'] ?? '');
$csFirst = $cs['nav'][0][1][0][0] ?? 'overview';
$csSite = (string) ($core->site_name ?? 'Swift Lane');
?>
<!DOCTYPE html>
<html lang="en" data-dc-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#161826">
<title><?= $e($cs['title']) ?> | <?= $e($csSite) ?></title>
<link rel="icon" type="image/png" href="<?= $e(cdp_asset('assets/swiftlane/brand/favicon-64.png')) ?>">
<script>
  try { var t = localStorage.getItem('dc-theme'); if (t === 'light' || t === 'dark') document.documentElement.setAttribute('data-dc-theme', t); } catch (e) {}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Sora:wght@500;600&display=swap">
<link rel="stylesheet" href="<?= cdp_asset('assets/vendor/phosphor/phosphor.css') ?>">
<link rel="stylesheet" href="<?= cdp_asset('assets/css/dev_console.css') ?>">
<link rel="stylesheet" href="<?= cdp_asset('assets/css/ops_console.css') ?>">
</head>
<body>
<div class="dc-app" id="dcApp">
  <header class="dc-top">
    <button class="dc-icon-btn dc-menu-btn" id="dcMenuBtn" aria-label="Menu"><i class="ph ph-list"></i></button>
    <a class="dc-brand" href="<?= $e(basename($_SERVER['SCRIPT_NAME'] ?? 'index.php')) ?>">
      <span class="dc-brand-mark"><i class="ph-fill <?= $e($cs['icon']) ?>"></i></span>
      <span class="dc-brand-name"><?= $e($csSite) ?></span>
      <span class="dc-brand-sub"><?= $e($cs['title']) ?></span>
    </a>
    <div class="dc-top-search">
      <i class="ph ph-magnifying-glass"></i>
      <input type="search" id="dcSearch" placeholder="Jump to a section…" autocomplete="off">
      <kbd>/</kbd>
      <div class="dc-search-results" id="dcSearchResults" hidden></div>
    </div>
    <div class="dc-top-right">
      <button class="dc-icon-btn" id="dcTheme" aria-label="Switch theme"><i class="ph ph-sun"></i></button>
      <?php if (!empty($cs['links'])) {
          $csLinks = [];
          foreach ((array) $cs['links'] as $l) {
              $l = array_values((array) $l);
              if (!empty($l[0])) { $csLinks[] = [(string) $l[0], (string) ($l[1] ?? $l[0]), (string) ($l[2] ?? 'ph-arrow-square-out')]; }
          } ?>
      <nav class="dc-surfaces oc-links" aria-label="Related pages">
        <?php foreach ($csLinks as [$href, $label, $icon]) { ?>
          <a href="<?= $e($href) ?>"><i class="ph <?= $e($icon) ?>"></i><?= $e($label) ?></a>
        <?php } ?>
      </nav>
      <div class="oc-links-menu">
        <button class="dc-icon-btn" id="ocLinksBtn" aria-label="Related pages" aria-haspopup="true" aria-expanded="false" title="Related pages"><i class="ph ph-squares-four"></i></button>
        <div class="oc-links-pop" id="ocLinksPop" hidden>
          <?php foreach ($csLinks as [$href, $label, $icon]) { ?>
            <a href="<?= $e($href) ?>"><i class="ph <?= $e($icon) ?>"></i><?= $e($label) ?></a>
          <?php } ?>
        </div>
      </div>
      <?php } ?>
      <span class="dc-me"><span class="dc-avatar"><i class="ph <?= $e($cs['icon']) ?>"></i></span><span><?= $e($csMe) ?><small><?= $e($cs['sub']) ?></small></span></span>
    </div>
  </header>

  <aside class="dc-side" id="dcSide">
    <nav class="dc-nav" id="dcNav">
      <?php foreach ($cs['nav'] as [$group, $items]) { ?>
        <div class="dc-nav-group"><?= $e($group) ?></div>
        <?php foreach ($items as $it) { $it = array_values((array) $it); [$key, $label, $icon] = $it; $href = (string) ($it[3] ?? ''); ?>
          <?php if ($href !== '') { ?>
          <a href="<?= $e($href) ?>" class="dc-nav-out" data-label="<?= $e($label) ?>" title="Opens <?= $e($label) ?>">
            <i class="ph <?= $e($icon) ?>"></i><span><?= $e($label) ?></span><i class="ph ph-arrow-up-right dc-nav-out-ic" aria-hidden="true"></i>
          </a>
          <?php } else { ?>
          <a href="#<?= $e($key) ?>" data-section="<?= $e($key) ?>" data-label="<?= $e($label) ?>">
            <i class="ph <?= $e($icon) ?>"></i><span><?= $e($label) ?></span><em data-badge="<?= $e($key) ?>"></em>
          </a>
          <?php } ?>
        <?php } ?>
      <?php } ?>
    </nav>
    <a class="dc-side-back" href="<?= $e($cs['back'] ?? 'index.php') ?>" title="<?= $e($cs['back_label'] ?? 'Back to the admin') ?>">
      <span class="dc-side-back-ic"><i class="ph ph-arrow-left"></i></span>
      <span class="dc-side-back-txt"><b><?= $e($cs['back_label'] ?? 'Back to the admin') ?></b><small>Dashboard and tools</small></span>
    </a>
  </aside>

  <main class="dc-main" id="dcMain" tabindex="-1">
    <div class="dc-loading"><span class="dc-spinner"></span> Loading…</div>
  </main>
</div>

<div class="dc-toast" id="dcToast" role="status" aria-live="polite" hidden></div>
<div class="oc-modal" id="ocModal" hidden><div class="oc-modal-card" role="dialog" aria-modal="true"><div id="ocModalBody"></div></div></div>

<script>
  window.OC = {
    endpoint: <?= json_encode($cs['endpoint']) ?>,
    csrf: <?= json_encode(cdp_csrf_token()) ?>,
    first: <?= json_encode($csFirst) ?>,
    customise: false,
    title: <?= json_encode($cs['title']) ?>,
    site: <?= json_encode($csSite) ?>,
    canAct: <?= !empty($cs['can_act']) ? 'true' : 'false' ?>
  };
</script>
<script src="<?= cdp_asset('dataJs/ops_console.js') ?>"></script>
</body>
</html>
