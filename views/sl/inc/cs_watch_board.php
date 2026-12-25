<?php
/** The Live Watch board: $w from cdp_cwBoard() (helpers/cs_watch.php). Printed by views/sl/pages/CsWatch.php and again by ajax/support/desk_ajax.php (watch). */
$ago = function ($m) { return $m < 1 ? 'now' : ($m < 60 ? $m . ' min' : ($m < 1440 ? intdiv($m, 60) . ' h ' . ($m % 60) . ' min' : intdiv($m, 1440) . ' d')); };
$chan = ['web' => ['message', 'Web chat'], 'portal' => ['globe', 'Request'], 'email' => ['mail', 'Email'], 'whatsapp' => ['whatsapp', 'WhatsApp']];
$did = ['answered' => 'ai', 'moved' => 'users', 'assigned' => 'user', 'reminded' => 'bell', 'upset' => 'alert', 'held' => 'clock', 'silent' => 'alert'];
$s = $w['stats'];
?>
<div class="cw-stats">
<?php foreach ([[$s['open'], 'open conversations', ''], [$s['waiting'], 'waiting for an answer', ''], [$s['late'], 'waiting too long', $s['late'] ? 'bad' : ''], [$s['king'], 'answered by ' . cdp_kingName() . ' today', 'king']] as [$n, $l, $c]): ?>
  <div class="cw-stat <?= $c ?>"><b><?= (int) $n ?></b><span><?= cdp_csEsc($l) ?></span></div>
<?php endforeach; ?>
</div>
<div class="cw-cols">
<section class="sl-card cw-list" aria-label="Waiting for an answer">
<?php if (!$w['rows']): ?><div class="cw-none"><i class="ic i-check" aria-hidden="true"></i><span>Everyone has an answer.</span></div><?php endif; ?>
<?php foreach ($w['rows'] as $r): [$ic, $cl] = $chan[$r['channel']] ?? ['message', 'Message']; ?>
  <a class="cw-row l<?= (int) $r['late'] ?>" href="support_ticket.php?id=<?= (int) $r['id'] ?>">
    <span class="cw-ch" role="img" aria-label="<?= $cl ?>" title="<?= $cl ?>"><i class="ic i-<?= $ic ?>" aria-hidden="true"></i></span>
    <span class="cw-b"><span class="cw-1"><span class="cw-n"><?= cdp_csEsc($r['name']) ?></span><?php if ($r['mood'] === 'upset'): ?><span class="cw-up">Upset</span><?php endif; ?></span>
      <span class="cw-said"><?= cdp_csEsc($r['said']) ?></span>
      <span class="cw-w"><span><i class="ic ic-sm i-<?= $r['king'] ? 'ai' : 'user' ?>" aria-hidden="true"></i><?= cdp_csEsc($r['king'] ? cdp_kingName() : ($r['owner'] ?: 'No owner')) ?></span><?php if ($r['act'] !== ''): ?><span><?= cdp_csEsc($r['act']) ?></span><?php endif; ?></span></span>
    <span class="cw-t"><span class="cw-min"><?= $ago($r['min']) ?></span><?php if ($r['next'] !== ''): ?><span class="cw-next"><?= cdp_csEsc($r['next']) ?></span><?php endif; ?></span>
  </a>
<?php endforeach; ?>
</section>
<section class="sl-card cw-feed" aria-label="What <?= cdp_csEsc(cdp_kingName()) ?> did"><h2 class="sl-ct">What <?= cdp_csEsc(cdp_kingName()) ?> did</h2>
<?php if (!$w['feed']): ?><p class="mut sm">Nothing yet.</p><?php endif; ?>
<?php foreach ($w['feed'] as $f): ?><a class="cw-f" href="support_ticket.php?id=<?= (int) $f['id'] ?>"><i class="ic ic-sm i-<?= $did[$f['type']] ?? 'ai' ?>" aria-hidden="true"></i><span><span><?= cdp_csEsc($f['text']) ?></span><small><?= cdp_csEsc(($f['name'] ?: $f['ref']) . ' · ' . $ago($f['min'])) ?></small></span></a><?php endforeach; ?>
</section>
</div>
