<?php
/**
 * Live Watch: every conversation that waits for an answer, on any channel, and what Mr. GEE does about it.
 * Data: views/sl/data/support.php sl_csWatchData, helpers/cs_watch.php. The board refreshes itself
 * (dataJs/sl/cs_watch.js, ajax/support/desk_ajax.php watch); settings: ajax/support/admin_ajax.php watch_save.
 */
if (!isset($d)) { $d = []; }
$w = $d['w'] ?? null;
?>
<?php include CDP_ROOT . '/views/sl/inc/cs_nav.php'; ?>
<div class="sl-head"><div><h1 class="sl-title">Live Watch</h1><p class="sl-lede"><?= h($d['king']) ?> follows every conversation and steps in when nobody answers.</p></div><?php if ($w && $d['isAdmin']): ?><button type="button" class="sl-btn ghost" data-sl-open="cw-set"><i class="ic ic-sm i-sliders" aria-hidden="true"></i>Settings</button><?php endif; ?></div>
<?php if (!$w): ?><section class="sl-card"><p class="mut">The support desk is not ready yet.</p></section>
<?php else: $set = $w['set']; ?>
<?php if (!$w['on']): ?><div class="sl-banner warn">The watch is off: conversations are shown, but nobody is reminded and <?= h($d['king']) ?> does not step in.</div>
<?php elseif (!$d['aiReady']): ?><div class="sl-banner warn"><?= h($d['king']) ?> is not set up, so it can remind people but not answer. <a href="<?= h(sl_route('AiCenter')) ?>">Set it up</a></div>
<?php elseif (!$d['copilot']): ?><div class="sl-banner warn"><?= h($d['king']) ?> is off for support, so it does not read the mood or topic of messages. <a href="<?= h(sl_route('CsAI')) ?>">Turn it on</a></div><?php endif; ?>
<div id="cw-board" class="cw-board"><?php include CDP_ROOT . '/views/sl/inc/cs_watch_board.php'; ?></div>
<?php if ($d['isAdmin']): ?>
<div class="sl-dialog" id="cw-set" hidden><form class="sl-modal cw-form" data-cs-form="watch_save" data-cs-url="ajax/support/admin_ajax.php" data-cs-reload role="dialog" aria-label="Live Watch settings">
<h2 class="sl-ct">When a customer waits</h2>
<?php foreach ([['remind', 'bell', 'Remind the owner, or find one', $set['remind']], ['step_min', 'ai', $d['king'] . ' answers', $set['step_min']], ['move', 'users', 'Give it to someone else, tell the leads', $set['move']]] as [$k, $ic, $l, $v]): ?>
<label class="cw-s"><i class="ic ic-sm i-<?= $ic ?>" aria-hidden="true"></i><span><?= h($l) ?></span><span class="cw-in"><input class="sl-in" type="number" name="<?= $k ?>" min="1" max="2880" value="<?= (int) $v ?>" required aria-label="<?= h($l) ?>, minutes"> min</span></label>
<?php endforeach; ?>
<p class="mut sm">An upset customer gets half these times. <?= h($d['king']) ?> sends an answer only when it is sure; otherwise it tells the customer a colleague will reply.</p>
<?php foreach ([['on', 'Watch every conversation', $set['on']], ['step', $d['king'] . ' may answer when nobody does', $set['step']], ['tickets', 'Every chat gets a ticket', $set['tickets']]] as [$k, $l, $v]): ?>
<label class="cw-c"><input type="checkbox" name="<?= $k ?>" value="1"<?= $v ? ' checked' : '' ?>><span><?= h($l) ?></span></label>
<?php endforeach; ?>
<div class="row g8"><button type="submit" class="sl-btn">Save</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div></form></div>
<?php endif; ?>
<?php endif; ?>
</div></div>
