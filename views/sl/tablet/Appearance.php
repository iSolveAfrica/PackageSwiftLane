<?php
/** T-Prefs: how the app looks and reads for this person, on this tablet (appearance.php and comfort.php), every role. */
require_once __DIR__ . '/_mg.php';
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
$slPhone['tab'] = 'Menu';
$mine = sl_userIs('client') || sl_userIs('driver')
    ? array_map(fn($r) => [$r['label'], '', $r['icon'], $r['href']], array_filter(sl_ppMore('appearance.php'), fn($r) => !in_array($r['href'], ['comfort.php', sl_ppHome(), sl_route('Main')], true)))
    : array_filter(sl_phoneProfileTools(), fn($r) => !in_array($r[3], ['comfort.php', 'appearance.php'], true));
?>
<?= mg_css() ?>
<?= sl_tabletTop('My preferences', 'Only for you, on this tablet', '', sl_userIs('client') || sl_userIs('driver') ? sl_ppHome() : sl_route('Workspace') . '?tab=settings') ?>
<main class="tc"><div class="g"><?php include __DIR__ . '/_prefs.php'; ?>
<article class="pn clip s12"><div class="ph in"><h2>Also yours</h2></div><div class="mg-rows mg-two"><?php foreach ($mine as [$l, $s, $i, $u]) echo mg_row($i, $l, $s, ['href' => $u, 'attrs' => 'data-tb-pane', 'tone' => 'plain']); ?></div></article>
</div></main>
