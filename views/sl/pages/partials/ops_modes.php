<?php
/**
 * Operations overview for both modes (air + sea), shared by the control towers.
 * Expects $ops (sl_opsModesData()): one entry per mode the viewer may see.
 */
$ops = (array) ($ops ?? []);
if (!$ops) return;
?>
<section class="col g10"><div class="row between wrap g8"><h2 class="sl-ct">Operations · air and sea</h2><span class="mut sm">The live pipeline for both modes, side by side</span></div>
<div class="twr-ops">
<?php foreach ($ops as $o): ?>
<section class="sl-card col g12 twr-mode">
<header class="row between g8"><span class="row g8" style="align-items:center"><span class="twr-mi"><i class="ic <?= h($o['icon']) ?>" aria-hidden="true"></i></span><b><?= h($o['label']) ?></b></span><a class="sl-btn ghost sm" href="<?= h($o['tower']) ?>">Control tower</a></header>
<div class="twr-stats"><div><small>Open now</small><b><?= sl_num($o['open']) ?></b></div><div><small>This month</small><b><?= sl_num($o['month']) ?></b></div><div><small>Awaiting payment</small><b<?= $o['attn'] ? ' class="twr-r"' : '' ?>><?= sl_num($o['attn']) ?></b></div><?php if ($o['revenue'] !== ''): ?><div><small>Revenue (month)</small><b><?= h($o['revenue']) ?></b></div><?php endif; ?></div>
<div class="col g8">
<?php foreach ($o['pipe'] as $p): ?><a class="twr-bar" href="<?= h($o['href'] . '?filter=' . $p['f']) ?>"><span><?= h($p['label']) ?></span><span class="twr-tr"><i style="width:<?= max(2, (int) $p['pct']) ?>%"></i></span><b><?= sl_num($p['n']) ?></b></a><?php endforeach; ?>
</div>
<?php if ($o['statuses']): ?><div class="row wrap g6"><?php foreach ($o['statuses'] as $s): ?><span class="sl-pill plain"><?= h($s['label']) ?> · <?= sl_num($s['n']) ?></span><?php endforeach; ?></div><?php endif; ?>
</section>
<?php endforeach; ?>
</div></section>
