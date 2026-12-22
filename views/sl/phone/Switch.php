<?php
/**
 * M-Switch (switch_workspace.php): the places this account belongs to, and "view the app as" for senior roles through
 * view_as.php, which checks the rank again and records it. $d: role, places, here, roles, viewing, real.
 */
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/personal.js';
$many = count($d['places']) > 1;
$site = $core->site_name ?? 'Swift Lane';
if ($d['roles']) sl_phoneSheet('viewas', 'View the app as someone else?', '<div class="v2-shb"><p data-va-text>You will see what this person sees.</p><p class="mx-note" style="margin:0">What you do there is done in their name, and the log records that it was you.</p><div class="mx-btns"><a class="mx-btn" href="switch_workspace.php" data-va-go>Switch</a><button type="button" class="mx-btn sec" data-sheet-close>Stay here</button></div></div>');
?>
<?= sl_phoneTop('Switch workspace', '', ['back' => sl_ppHome()], sl_phoneMore(sl_ppMore('switch_workspace.php'))) ?>
<main class="mx-body">
<?php if ($d['viewing'] !== ''): ?>
<div class="mx-ban warn"><i class="ic ic-sm i-eye" aria-hidden="true"></i><span>You are viewing the app as <b><?= h($d['viewing']) ?></b>. What you do here is done in their name.</span></div>
<div class="mx-btns"><a class="mx-btn" href="view_as.php?stop=1">Go back to <?= h($d['real'] !== '' ? $d['real'] : 'your own account') ?></a></div>
<?php else: ?>
<div class="mx-ban info"><i class="ic ic-sm i-shield" aria-hidden="true"></i><span>You only see places you have been added to.<?= $many ? ' Your account covers all of them at once, so there is nothing to switch between.' : '' ?></span></div>
<?php endif; ?>
<div class="mx-sec"><h2><?= $d['viewing'] !== '' ? 'Their workspaces' : ($d['places'] && $many ? 'Your workspaces' : 'Your workspace') ?></h2></div>
<section class="mx-card mx-list">
<?php foreach ($d['places'] as $i => $p): ?><div class="mx-row"><span class="mx-li"><i class="ic i-warehouse" aria-hidden="true"></i></span><span class="mx-rm"><b style="white-space:normal"><?= h($p['name']) ?></b><small><?= h($p['sub'] . ($p['home'] ? ' · home branch' : '')) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $i ? 'plain' : 'delivered' ?>"><?= $i ? 'Included' : ($many ? 'Home' : 'Current') ?></span></span></div><?php endforeach; ?>
<?php if ($d['here']): ?><div class="mx-row"><span class="mx-li"><i class="ic i-<?= h($d['here']['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($d['here']['name']) ?></b><small style="white-space:normal"><?= h($d['here']['sub']) ?></small></span><span class="mx-rr"><span class="sl-pill delivered">Current</span></span></div><?php endif; ?>
</section>
<?php if ($d['roles']): ?>
<div class="mx-sec"><h2>View the app as</h2></div>
<section class="mx-card mx-list"><?php foreach ($d['roles'] as $r): ?><button type="button" class="mx-row" data-va="<?= (int) $r['id'] ?>" data-va-who="<?= h($r['who']) ?>" data-va-role="<?= h($r['label']) ?>" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-<?= h($r['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r['label']) ?></b><small><?= h($r['who']) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button><?php endforeach; ?></section>
<?php endif; ?>
<?php if ($d['viewing'] === ''): ?><p class="mx-note"><?= $d['role'] === 'staff' ? 'Missing a branch? Ask your branch manager to add you.' : ($d['role'] === 'rider' ? 'To receive parcels of your own, use a separate customer account.' : 'This account has one workspace. Work accounts are separate and have their own sign-in.') ?></p><?php endif; ?>
</main>
