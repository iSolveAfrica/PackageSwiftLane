<?php
/** M-LinkGone (link_gone.php): what a dead link means and where to go. $d: w, role, icon, tone, head, text, acts. */
if ($d['role'] === 'public') { $slPhone['nav'] = 'none'; $slPhone['cls'] = 'mx-bare'; }
?>
<?= sl_phoneTop('Link no longer works', '', ['back' => $d['role'] === 'public' ? 'login.php' : sl_route('Main')], $d['role'] === 'public' ? '' : sl_phoneMore([['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')], ['icon' => 'menu', 'label' => 'Everything', 'href' => sl_ppHome()]])) ?>
<main class="mx-body"><?= sl_phoneState($d['icon'], $d['head'], $d['text'], $d['acts'], $d['tone']) ?></main>
