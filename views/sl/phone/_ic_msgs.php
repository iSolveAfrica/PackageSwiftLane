<?php
/** Messages, polls, look-up result and suggested replies of one team chat, for the phone and the tablet; dataJs/sl/phone/ichat.js adds new ones. */
?>
<?php if ($thread['has_more']): ?><button type="button" class="mx-btn sec" data-ic-older>Load earlier messages</button><?php endif; ?>
<section class="mx-chat na-chat" data-ic-messages aria-live="polite">
<div class="mx-chan"><?= $c['kind'] === 'group' ? 'Group · members can see earlier messages' : ($c['kind'] === 'announce' ? 'Announcements · only admins post here' : 'Direct message · only the two of you') ?></div>
<?php if (!$msgs): ?><div class="mx-chan" data-ic-none>No messages yet. Say hello to your team.</div><?php endif; ?>
<?php foreach ($msgs as $m): $mine = (int) $m['sender_id'] === $uid; $t = sl_date($m['created_at'], 'H:i'); ?>
<?php if ($m['kind'] === 'system'): ?>
<div class="na-sys" data-mid="<?= (int) $m['id'] ?>"><i class="ic ic-sm i-check" aria-hidden="true"></i><span><?= h($m['body']) ?></span></div>
<?php elseif ($m['kind'] === 'poll'): $p = $d['polls'][(int) $m['id']] ?? null; ?>
<section class="na-poll" aria-label="Poll" data-mid="<?= (int) $m['id'] ?>" data-poll="<?= (int) $m['id'] ?>">
<?php if ($p): $total = array_sum(array_column($p['options'], 'votes')); ?>
<div class="na-pq"><i class="ic ic-sm i-chart" aria-hidden="true"></i><b><?= h($p['question']) ?></b></div>
<?php foreach ($p['options'] as $i => $o): $pct = $total ? (int) round(100 * $o['votes'] / $total) : 0; $win = $p['closed'] && in_array($i, $p['winners'], true); $on = in_array($i, $p['mine'], true); ?>
<button type="button" class="na-opt<?= $win ? ' na-win' : '' ?>" data-ic-vote="<?= $i ?>" <?= $p['closed'] ? 'disabled' : '' ?> aria-pressed="<?= $on ? 'true' : 'false' ?>" title="<?= h(implode(', ', $o['names']) ?: 'No votes yet') ?>"><i style="width:<?= $pct ?>%"></i><span><?= $win ? '<i class="ic ic-sm i-star" aria-hidden="true"></i>' : ($on ? '<i class="ic ic-sm i-check" aria-hidden="true"></i>' : '') ?><?= h($o['label']) ?></span><small><?= (int) $o['votes'] ?> · <?= $pct ?>%</small></button>
<?php endforeach; ?>
<div class="na-pf"><small><?= $p['closed'] ? 'Closed · ' : '' ?><?= (int) $p['voters'] ?> voted<?= $p['multi'] ? ' · multiple choice' : '' ?> · asked by <?= h($m['author']) ?></small><?php if ($p['closed']): ?><span class="sl-pill delivered">Decided</span><?php elseif ($p['can_close']): ?><button type="button" class="mx-lnk" data-ic-poll-close>Close &amp; decide</button><?php endif; ?></div>
<?php else: ?><div class="na-pq"><i class="ic ic-sm i-chart" aria-hidden="true"></i><b><?= h($m['body']) ?></b></div><?php endif; ?>
</section>
<?php elseif ($mine): ?>
<div class="mx-msg me" data-mid="<?= (int) $m['id'] ?>"><?php if ($m['body'] !== ''): ?><p><?= nl2br(h($m['body'])) ?></p><?php endif; ?><?php if (!empty($m['media_url'])): ?><<?= $m['kind'] === 'video' ? 'video' : 'audio' ?> controls preload="none" src="<?= h($m['media_url']) ?>"></<?= $m['kind'] === 'video' ? 'video' : 'audio' ?>><?php endif; ?><small><?= h($t) ?><?= $m['kind'] === 'voice' ? ' · voice note' : '' ?></small></div>
<?php else: ?>
<div class="na-in" data-mid="<?= (int) $m['id'] ?>"><span class="mx-ava na-avs"<?= $m['avatar'] ? ' style="background-image:url(\'' . h($m['avatar']) . '\');background-size:cover"' : '' ?>><?= $m['avatar'] ? '' : h($ini($m['author'])) ?></span><div class="na-col"><small class="na-from"><?= h($m['author']) ?></small>
<?php if (!empty($m['media_url']) && $m['kind'] === 'video'): ?><div class="na-vid"><video controls preload="metadata" src="<?= h($m['media_url']) ?>" style="width:100%;display:block"></video><div class="na-vmeta"><b><?= h($m['file_name']) ?></b><small><?= h(number_format((int) $m['bytes'] / 1048576, 1)) ?> MB</small></div></div><small class="na-tm"><?= h($t) ?></small>
<?php elseif (!empty($m['media_url'])): ?><div class="na-voice"><audio controls preload="none" src="<?= h($m['media_url']) ?>" style="width:100%"></audio></div><small class="na-tm"><?= h($t) ?> · <?= $m['kind'] === 'voice' ? 'voice note' : h($m['file_name']) ?></small>
<?php else: ?><div class="mx-msg"><p><?= nl2br(h($m['body'])) ?></p><small><?= h($t) ?></small></div><?php endif; ?>
</div></div>
<?php endif; endforeach; ?>
</section>
<section class="mx-card na-look" aria-label="Look-up result" data-ic-look hidden></section>
<section class="na-sug" aria-label="Suggested replies" data-ic-sug hidden></section>
<p class="na-status" role="status" data-ic-status></p>
