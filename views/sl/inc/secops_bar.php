<?php
/**
 * Dev & Sec module bar: shown by the shell on every page of the module (helpers/secops.php sl_secopsBoards).
 * Brand, live status strip (each figure opens the page behind it), grouped menus and a Ctrl+K jump box.
 * Expects $user and $slPage (shell scope).
 */
require_once CDP_ROOT . '/helpers/secops.php';
$soBoard = (string) ($slPage['board'] ?? '');
if ($soBoard === 'MessageCosts') $soBoard = 'DevBilling';
$soMenu = sl_secopsMenu($user ?? null);
if (!$soMenu) return;
$soPulse = sl_secopsPulse($user ?? null);
$soActiveGroup = '';
foreach ($soMenu as [$gl, $items]) foreach ($items as $it) if ($it[2] === $soBoard) $soActiveGroup = $gl;
$soJump = [];
foreach ($soMenu as [$gl, $items]) foreach ($items as $it) $soJump[] = ['g' => $gl, 'l' => $it[1], 'h' => sl_route($it[2]), 'i' => $it[3], 'd' => $it[5]];
$soCanLogs = sl_secopsDevAllowed($user ?? null, 'logs');
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/secops.css')) ?>">
<script defer src="<?= h(cdp_asset('dataJs/sl/secops.js')) ?>"></script>
<nav class="so-bar" aria-label="Dev and Sec" data-so data-so-logs="<?= $soCanLogs ? h(sl_route('DevLogs')) : '' ?>">
  <div class="so-top">
    <a class="so-brand" href="<?= h(sl_route('DevOverview')) ?>"><span class="so-logo" aria-hidden="true"><i class="ic ic-sm i-shield"></i></span><span class="col"><b>Dev &amp; Sec</b><small><?= h($soActiveGroup ?: 'Platform operations') ?></small></span></a>
    <span class="so-live"><i aria-hidden="true"></i>Live · updated <?= h(date('H:i')) ?></span>
    <button class="so-jump" type="button" data-so-jump aria-haspopup="dialog"><i class="ic ic-sm i-search" aria-hidden="true"></i><span>Jump to…</span><kbd>Ctrl K</kbd></button>
  </div>
  <?php if ($soPulse): ?><ul class="so-pulse" aria-label="Live status">
    <?php foreach ($soPulse as $p): $tw = ['ok' => 'Healthy', 'warn' => 'Check', 'bad' => 'Act now', 'info' => 'Now'][$p['tone']] ?? ''; ?><li><a class="so-tile t-<?= h($p['tone']) ?>" href="<?= h($p['href']) ?>" title="<?= h($p['l']) ?>: <?= h($p['v']) ?> · <?= h($tw) ?>"><span class="so-t-l"><i aria-hidden="true"></i><?= h($p['l']) ?></span><b><?= h($p['v']) ?></b><?php if (($p['k'] ?? '') === 'score' && preg_match('~^(\d+)/(\d+)$~', (string) $p['v'], $m) && (int) $m[2]): ?><span class="so-t-bar" aria-hidden="true"><span style="width:<?= round((int) $m[1] / (int) $m[2] * 100) ?>%"></span></span><?php else: ?><small><?= h($tw) ?></small><?php endif; ?></a></li><?php endforeach; ?>
  </ul><?php endif; ?>
  <ul class="so-menu" role="menubar">
    <?php foreach ($soMenu as $gi => [$gl, $items]): $first = $items[0]; $on = $gl === $soActiveGroup; ?>
      <li class="so-g<?= $on ? ' on' : '' ?>" role="none">
        <button type="button" class="so-g-b" role="menuitem" aria-haspopup="true" aria-expanded="false" data-so-g><?= h($gl) ?><i class="ic ic-sm i-down" aria-hidden="true"></i></button>
        <div class="so-drop" role="menu">
          <?php foreach ($items as [$k, $l, $b, $ic, , $hint]): ?>
            <a role="menuitem" href="<?= h(sl_route($b)) ?>"<?= $b === $soBoard ? ' class="on" aria-current="page"' : '' ?>><span class="so-d-ic"><i class="ic ic-sm <?= h($ic) ?>" aria-hidden="true"></i></span><span class="col"><b><?= h($l) ?></b><small><?= h($hint) ?></small></span></a>
          <?php endforeach; ?>
        </div>
      </li>
      <?php if ($on): foreach ($items as [$k, $l, $b, $ic]): ?>
        <li class="so-tab" role="none"><a role="menuitem" href="<?= h(sl_route($b)) ?>"<?= $b === $soBoard ? ' class="on" aria-current="page"' : '' ?>><i class="ic ic-sm <?= h($ic) ?>" aria-hidden="true"></i><?= h($l) ?></a></li>
      <?php endforeach; endif; ?>
    <?php endforeach; ?>
  </ul>
  <script type="application/json" data-so-items><?= json_encode($soJump, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>
</nav>
