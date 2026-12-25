<?php
/**
 * Customer service sidebar: every support page (Capture, Solve, Route, Automate, Measure, Mr. GEE, Channels) as a side
 * menu instead of a tab row, so the ticket list and tools get the full width. The main menu is folded on these pages
 * (views/sl/inc/shell_frame.php); "Main menu" brings it back.
 * When the page is rendered before the shell (sl_render, sl_csSideBoards) the menu goes into the main sidebar
 * instead, as its own section view with "All menus" to go back (views/sl/inc/nav_groups.php), and the page
 * gets the full width. A page can add its own side panel through $csExtra
 * (the inbox's Views / Teams / Tags, the reports list). The page closes the frame with </div></div> at its end.
 */
$csIcons = ['Capture' => 'inbox', 'Watch' => 'eye', 'Solve' => 'message', 'Route' => 'filter', 'Automate' => 'bolt', 'Measure' => 'chart', 'Channels' => 'layers'];
$csHint = ['Capture' => 'Inbox and new tickets', 'Watch' => 'Who waits for an answer', 'Solve' => 'My tickets', 'Route' => 'Ticket rules', 'Automate' => 'Playbook and replies', 'Measure' => 'Reports', 'Channels' => 'Channels and teams'];
?>
<?php
$csSecs = '';
foreach ($d['tabs'] ?? [] as $csTab) {
    $ic = $csIcons[$csTab['label']] ?? 'ai';
    $csSecs .= '<a class="' . ($csTab['on'] ? 'on' : '') . '" href="' . h($csTab['href']) . '"' . ($csTab['on'] ? ' aria-current="page"' : '') . '><i class="ic ic-sm i-' . h($ic) . '" aria-hidden="true"></i><span>' . h($csTab['label']) . '<small>' . h($csHint[$csTab['label']] ?? 'Mr. GEE settings') . '</small></span></a>';
}
$csSecs = '<nav class="cs-nav-sec" aria-label="Customer service sections">' . $csSecs . '</nav>' . (!empty($csExtra) ? '<div class="cs-nav-extra">' . $csExtra . '</div>' : '');
if (!empty($GLOBALS['slCsSide'])):
    $GLOBALS['slSideTakeover'] = ['id' => 'cs', 'label' => 'Customer service', 'hint' => 'Tickets, chats and ' . (function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE'), 'html' => $csSecs];
?>
<div class="cs-frame cs-flat">
<div class="cs-body">
<?php return; endif; ?>
<div class="cs-frame">
<aside class="cs-nav" aria-label="Customer service menu">
  <div class="cs-nav-top">
    <button type="button" class="cs-back" data-cs-main aria-controls="sl-navigation"><i class="ic ic-sm i-left" aria-hidden="true"></i><span>Main menu</span></button>
    <div class="cs-nav-h"><span class="cs-nav-ic"><i class="ic ic-sm i-ai" aria-hidden="true"></i></span><div><b>Customer service</b><small>Tickets, chats and <?= h(function_exists('cdp_kingName') ? cdp_kingName() : 'Mr. GEE') ?></small></div></div>
  </div>
  <?= $csSecs ?>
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
