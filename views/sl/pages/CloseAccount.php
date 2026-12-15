<?php
/** Web: close account (close_account.php). The request becomes a support ticket; nothing is deleted here. */
?>
<div class="col g16" style="max-width:720px">
<?php if (!empty($d['error'])): ?><div class="sl-banner bad" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($d['error']) ?></span></div><?php endif; ?>
<?php if (!empty($d['sent'])): ?><div class="sl-banner ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Request received · ref <?= h($d['sent']['ref']) ?>. We close the account once every bill is paid and every parcel is collected, and e-mail you within 3 working days.</span></div><?php endif; ?>
<?php if (!empty($d['open']) && empty($d['sent'])): ?><div class="sl-banner info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>We already have your request <b><?= h($d['open']['ref']) ?></b> from <?= h($d['open']['at']) ?> · <?= h($d['open']['status']) ?>. <a href="<?= h('support.php?t=' . (int) $d['open']['id']) ?>">Open it</a>.</span></div><?php endif; ?>
<section class="sl-card col g12" style="padding:20px"><h2 class="sl-ct">Download my data</h2><p class="mut">Parcels, payments and messages as a ZIP. <?= empty($d['dataExport']) ? 'Not available yet: ask us in the chat and we send it by e-mail.' : '' ?></p><a class="sl-btn ghost sm" href="support.php?view=new" style="align-self:flex-start"><i class="ic ic-sm i-message" aria-hidden="true"></i>Ask for my data</a></section>
<?php if ((int) $d['blocking'] > 0): ?>
<section class="sl-card col g8" style="padding:20px"><h2 class="sl-ct">Finish these first</h2>
<?php foreach ($d['bills'] as $b): ?><a class="row between g8" href="<?= h($b['href']) ?>"><span><?= h($b['ref']) ?> · <?= h($b['what'] ?: 'Unpaid bill') ?></span><b><?= h($b['amt']) ?></b></a><?php endforeach; ?>
<?php foreach ($d['transit'] as $t): ?><a class="row between g8" href="<?= h($t['href']) ?>"><span><?= h($t['ref']) ?></span><span class="mut"><?= h($t['st']) ?></span></a><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if (empty($d['open']) && empty($d['sent'])): ?>
<form method="post" action="close_account.php" class="sl-card col g12" style="padding:20px"><?= $d['csrf'] ?>
<label class="sl-f col g4"><small>Why are you leaving?</small><select class="sl-in" name="reason"><option value="">Choose a reason</option><?php foreach ($d['reasons'] as $k => $v): ?><option value="<?= h($k) ?>"><?= h($v) ?></option><?php endforeach; ?></select></label>
<label class="sl-f col g4"><small>Anything to add? (optional)</small><textarea class="sl-in" name="note" rows="2" maxlength="1000"></textarea></label>
<label class="sl-f col g4"><small>Type <b>CLOSE</b> to confirm</small><input class="sl-in" name="confirm" autocomplete="off" autocapitalize="characters" placeholder="CLOSE" required pattern="\s*[Cc][Ll][Oo][Ss][Ee]\s*"></label>
<div class="row g8"><button class="sl-btn danger" type="submit"><i class="ic ic-sm i-trash" aria-hidden="true"></i>Request account closure</button><a class="sl-btn ghost" href="<?= h(sl_route('MyAccount')) ?>">Keep my account</a></div>
</form>
<?php endif; ?>
</div>
