<?php
/**
 * M-CJourney body, shared by views/sl/phone/ParcelJourney.customer.php and views/sl/pages/ParcelJourney.php.
 * $j = views/sl/data/parcel_journey.php (sl_parcelJourneyAir / sl_parcelJourneySea).
 */
$j = $j ?? $d;
?>
<section class="b1-card"><div class="b1-oh"><div><b class="b1-oid">#<?= h($j['trk']) ?></b><span class="b1-rt"><?= h($j['from']) ?> <i class="ic ic-sm i-arrow" aria-hidden="true"></i> <?= h($j['to']) ?></span></div><span class="b1-st <?= h($j['stCls']) ?>"><?= h($j['st']) ?></span></div>
<div class="b1-grid3"><div><small>Last update</small><b><?= h($j['ago']) ?></b></div><div><small>Predicted</small><b><?= h($j['eta']) ?></b></div><div><small>Travelled</small><b><?= h($j['travelled']) ?></b></div></div>
<div class="b1-risk"><small>Delay risk</small><span><i style="left:<?= (int) $j['riskPos'] ?>%"></i></span><b style="<?= h($j['riskSty']) ?>" title="<?= h($j['riskWhy']) ?>"><?= h($j['risk']) ?></b></div>
<?php if ($j['invoiceHref'] !== '' || $j['labelHref'] !== ''): ?><div class="b1-pair" style="margin-top:12px"><?php if ($j['invoiceHref'] !== ''): ?><a class="b1-amb" href="<?= h($j['invoiceHref']) ?>" target="_blank" rel="noopener" style="min-height:46px;font-size:14px"><i class="ic ic-sm i-receipt" aria-hidden="true"></i> Invoice</a><?php endif; ?><?php if ($j['labelHref'] !== ''): ?><a class="b1-wht" href="<?= h($j['labelHref']) ?>" target="_blank" rel="noopener" style="min-height:46px;font-size:14px"><i class="ic ic-sm i-print" aria-hidden="true"></i> Label</a><?php endif; ?></div><?php endif; ?>
</section>
<div class="b1-shd"><h2>Milestones</h2></div>
<section class="b1-card"><ol class="b1-tl">
<?php foreach ($j['ms'] as $m): ?><li class="<?= h($m['cls']) ?>"><i aria-hidden="true"><i class="ic ic-sm <?= h($m['icon']) ?>" aria-hidden="true"></i></i><div><b><?= h($m['t']) ?></b><small><?= h($m['sub']) ?></small></div><?php if ($m['where'] !== ''): ?><em><?= h($m['where']) ?></em><?php endif; ?></li><?php endforeach; ?>
</ol></section>
<?php if ($j['customs']): ?>
<?= sl_mxSec($j['mode'] === 'sea' ? 'Container and customs' : 'Customs clearance') ?>
<section class="mx-card mx-kv"><?php foreach ($j['customs'] as $kv): ?><div><span><i class="ic ic-sm <?= h($kv[0]) ?>" aria-hidden="true"></i><?= h($kv[1]) ?></span><b><?= h($kv[2]) ?></b></div><?php endforeach; ?></section>
<?php if ($j['cusNote'] !== ''): ?><p class="mx-note"><?= h($j['cusNote']) ?></p><?php endif; ?>
<?php endif; ?>
<?= sl_mxSec('Delivery attempts') ?>
<section class="mx-card mx-list">
<?php if ($j['tries']): foreach ($j['tries'] as $t): ?><a class="mx-row" href="<?= h($j['deliveryHref']) ?>"><span class="mx-li"><i class="ic i-truck" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t['st']) ?></b><small><?= h(trim($t['t'] . ($t['d'] !== '' ? ' · ' . $t['d'] : ''))) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($t['pc']) ?>"><?= h($t['st']) ?></span></span></a><?php endforeach; else: ?>
<a class="mx-row" href="<?= h($j['deliveryHref']) ?>"><span class="mx-li"><i class="ic i-truck" aria-hidden="true"></i></span><span class="mx-rm"><b>No delivery attempts yet</b><small>Book a door delivery or collect at the hub with your code</small></span><span class="mx-rr"><span class="sl-pill plain">None</span></span></a>
<?php endif; ?>
</section>
<section class="b1-card"><b style="font-size:15px">Proof of delivery</b><div class="b1-drv"><span class="b1-dav"><i class="ic i-image" aria-hidden="true"></i></span><div><b><?= h($j['pod']['st'] === 'Delivered' ? 'Delivered' : 'Not delivered yet') ?></b><small><?= h($j['pod']['who']) ?></small></div></div>
<?php if ($j['pod']['photo'] !== ''): ?><div class="b1-thumbs"><a href="<?= h($j['pod']['photo']) ?>" target="_blank" rel="noopener"><i class="ic i-image" aria-hidden="true"></i><small>Photo</small></a></div>
<?php else: ?><div class="b1-thumbs"><div class="add"><i class="ic i-image" aria-hidden="true"></i><small>Photo</small></div><div class="add"><i class="ic i-edit" aria-hidden="true"></i><small>Signature</small></div></div><?php endif; ?>
</section>
<section class="b1-card"><b style="font-size:15px">Pickup code</b>
<?php if ($j['code']['digits'] !== ''): $dg = str_split($j['code']['digits']); ?><div class="b1-code" aria-label="Pickup code <?= h(implode(' ', $dg)) ?>"><?php foreach ($dg as $i => $ch): if ($i === 3): ?><i></i><?php endif; ?><span><?= h($ch) ?></span><?php endforeach; ?></div>
<?php else: ?><div class="b1-code" aria-label="No pickup code yet"><span class="m">•</span><span class="m">•</span><span class="m">•</span><i></i><span class="m">•</span><span class="m">•</span><span class="m">•</span></div><?php endif; ?>
<small class="mx-note"><?= h($j['code']['note']) ?></small></section>
<?= sl_mxSec('Notifications sent') ?>
<section class="mx-card mx-list">
<?php if ($j['notifs']): foreach ($j['notifs'] as $x): ?><div class="mx-row"><span class="mx-li"><i class="ic <?= h($x['icon']) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($x['t']) ?></b><small><?= h($x['at']) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($x['pc']) ?>"><?= h($x['pcLabel']) ?></span></span></div><?php endforeach; else: ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>No messages yet</b><small>We message you at every step, following your notification settings</small></span></div>
<?php endif; ?>
</section>
<div class="b1-shd"><h2>Public tracking link</h2></div>
<section class="b1-card"><div class="b1-cf"><div><small>Public link</small><b><?= h(preg_replace('~^https?://~', '', $j['pubUrl'])) ?></b></div><button type="button" aria-label="Copy public link" data-sl-copy="<?= h($j['pubUrl']) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i></button></div>
<div class="b1-pair"><button type="button" class="b1-wht" style="min-height:48px;font-size:14px" data-sl-copy="<?= h($j['pubUrl']) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy</button><a class="b1-amb" style="min-height:48px;font-size:14px" href="<?= h($j['pubUrl']) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-send" aria-hidden="true"></i>Share</a></div></section>
<div class="b1-shd"><h2>Dispute a status</h2></div>
<?php if ($j['dispute']): ?>
<form class="mx-card mx-form b1-form" method="post" action="<?= h($j['dispute']['action']) ?>" data-sl-form data-sl-reload><input type="hidden" name="op" value="dispute"><input type="hidden" name="id" value="<?= (int) $j['dispute']['id'] ?>">
<label class="mx-f"><small>Reason</small><div class="mx-in sel"><select name="reason" aria-label="Reason"><?php foreach ($j['dispute']['reasons'] as $r): ?><option value="<?= h($r) ?>"><?= h($r) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></div></label>
<label class="mx-f"><small>Note</small><div class="mx-in area"><textarea name="note" maxlength="500" rows="3" placeholder="What happened (optional)"></textarea></div></label>
<div class="mx-btns"><button type="submit" class="mx-btn">Log dispute</button></div></form>
<?php else: ?>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h($j['supportHref']) ?>"><span class="mx-li"><i class="ic i-message" aria-hidden="true"></i></span><span class="mx-rm"><b>Status looks wrong?</b><small>Tell our team about this package; they check it for you</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<?php endif; ?>
