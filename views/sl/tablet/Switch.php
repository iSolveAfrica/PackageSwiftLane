<?php
/**
 * T-Switch: where this account works, and "view the app as" for ranks that may (view_as.php checks the rank again and records it).
 * $d: role, places, here, roles, viewing, real. An account covers all its branches at once, so a branch is shown, not switched to.
 */
require_once __DIR__ . '/_freight.php';
$slPhone['nav'] = 'none'; $slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/personal.js';
$full = trim((string) $user->name); $first = explode(' ', $full)[0];
$cards = [];
foreach ($d['places'] as $i => $p) $cards[] = ['warehouse', preg_replace('/^Swift Lane · /u', '', (string) $p['name']), $p['sub'], $i === 0];
if ($d['here']) $cards[] = [$d['here']['icon'], $d['here']['name'], $d['here']['sub'], true];
if ($d['roles']) sl_phoneSheet('viewas', 'View the app as someone else?', '<div class="v2-shb"><p data-va-text>You will see what this person sees.</p><p class="mx-note" style="margin:0">What you do there is done in their name, and the log records that it was you.</p><div class="mx-btns"><a class="mx-btn" href="switch_workspace.php" data-va-go>Switch</a><button type="button" class="mx-btn sec" data-sheet-close>Stay here</button></div></div>');
sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', array_values(array_filter(sl_ppMore('switch_workspace.php'), fn($r) => !in_array($r['label'], ['Menu'], true))))));
?>
<?= sl_ftCss() . sl_tabletTop('', '', sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"'), sl_ppHome()) ?>
<main class="tc"><div class="ft-sw">
<div class="rowx"><h1><?= $d['viewing'] !== '' ? 'Viewing as ' . h($d['viewing']) : 'Where to, ' . h($first ?: 'there') . '?' ?></h1><span class="rowx push"><span class="av" aria-hidden="true"><?= h(sl_initials($full)) ?></span><span class="tx"><b><?= h($full) ?></b><small><?= h((string) ($user->username ?? '')) ?></small></span></span></div>
<div class="ft-sws"><?php foreach ($cards as [$ic, $n, $sub, $now]): ?><div class="pn pad<?= $now ? ' on' : '' ?>"><span class="ft-si"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="sl-pill <?= $now ? 'onway' : 'plain' ?>"><?= $now ? 'You are here' : 'Included' ?></span><b><?= h($n) ?></b><small><?= h($sub) ?></small></div><?php endforeach; ?></div>
<?php if ($d['roles']): ?><b class="ft-h">View the app as</b><div class="ft-sws sm"><?php foreach ($d['roles'] as $r): ?><button type="button" class="pn pad" data-va="<?= (int) $r['id'] ?>" data-va-who="<?= h($r['who']) ?>" data-va-role="<?= h($r['label']) ?>" aria-haspopup="dialog"><span class="ft-si"><i class="ic i-<?= h($r['icon']) ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($r['label']) ?></b><small><?= h($r['who']) ?></small></span></button><?php endforeach; ?></div><?php endif; ?>
<div class="rowx"><a class="tbtn" href="logout.php"><i class="ic i-logout" aria-hidden="true"></i>Sign out</a><a class="tbtn pri push" style="min-width:260px" href="<?= $d['viewing'] !== '' ? 'view_as.php?stop=1' : h(sl_route('Main')) ?>"><?= $d['viewing'] !== '' ? 'Back to ' . h($d['real'] !== '' ? $d['real'] : 'your own account') : ($d['places'] ? 'Stay in ' . h($cards[0][1]) : 'Stay here') ?></a></div>
</div></main>
