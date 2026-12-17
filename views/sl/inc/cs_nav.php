<?php
/**
 * Customer service sidebar: every support page (Capture, Solve, Route, Automate, Measure, Mr. GEE, Channels) as a side
 * menu instead of a tab row, so the ticket list and tools get the full width. The main menu is folded on these pages
 * (views/sl/inc/shell_frame.php); "Main menu" brings it back. A page can add its own side panel through $csExtra
 * (the inbox's Views / Teams / Tags, the reports list). The page closes the frame with </div></div> at its end.
 */
$csIcons = ['Capture' => 'inbox', 'Solve' => 'message', 'Route' => 'filter', 'Automate' => 'bolt', 'Measure' => 'chart', 'Channels' => 'layers'];
$csHint = ['Capture' => 'Inbox and new tickets', 'Solve' => 'My tickets', 'Route' => 'Ticket rules', 'Automate' => 'Playbook and replies', 'Measure' => 'Reports', 'Channels' => 'Channels and teams'];
?>
<div class="cs-frame">
<aside class="cs-nav" aria-label="Customer service menu">
  <div class="cs-nav-top">
    <button type="button" class="cs-back" data-cs-main aria-controls="sl-navigation"><i class="ic ic-sm i-left" aria-hidden="true"></i><span>Main menu</span></button>
    <div class="cs-nav-h"><span class="cs-nav-ic"><i class="ic ic-sm i-ai" aria-hidden="true"></i></span><div><b>Customer service</b><small>Tickets, chats and <?= h(function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE') ?></small></div></div>
  </div>
  <nav class="cs-nav-sec" aria-label="Customer service sections">
    <?php foreach ($d['tabs'] ?? [] as $t): $ic = $csIcons[$t['label']] ?? 'ai'; ?>
    <a class="<?= $t['on'] ? 'on' : '' ?>" href="<?= h($t['href']) ?>"<?= $t['on'] ? ' aria-current="page"' : '' ?>><i class="ic ic-sm i-<?= h($ic) ?>" aria-hidden="true"></i><span><?= h($t['label']) ?><small><?= h($csHint[$t['label']] ?? 'AI assistant settings') ?></small></span></a>
    <?php endforeach; ?>
  </nav>
  <?php if (!empty($csExtra)): ?><div class="cs-nav-extra"><?= $csExtra ?></div><?php endif; ?>
</aside>
<div class="cs-body">
<script>
(function () {
  var b = document.querySelector('[data-cs-main]'), tg = document.getElementById('navtg');
  if (!b || !tg) return;
  var mob = matchMedia('(max-width: 900px)');
  function label() { var open = mob.matches ? tg.checked : !tg.checked; b.querySelector('span').textContent = open ? 'Hide main menu' : 'Main menu'; b.setAttribute('aria-expanded', String(open)); }
  b.addEventListener('click', function () { tg.checked = !tg.checked; tg.dispatchEvent(new Event('change')); label(); });
  tg.addEventListener('change', label); label();
})();
</script>
