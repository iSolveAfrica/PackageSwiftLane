<?php
/**
 * M-BinPurge (recycle_bin.php?purge=ID): one entry deleted for good, with a reason and the word DELETE typed out.
 * POST recycle_bin.php op=purge checks the rank, the reason and the word again. $d['entry']: row of rb_listBatches() or null.
 */
$slPhone['tab'] = 'Controls';
$slPhone['scripts'][] = 'dataJs/sl/phone/recycle_bin.js';
$r = $d['entry'];
$name = $r ? trim($r['type'] . ' ' . $r['label']) : '';
$n = $r ? (int) $r['n'] - 1 : 0;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-q.css')) ?>">
<?= sl_phoneTop('Delete for good', '', ['back' => 'recycle_bin.php'], sl_phoneMore([['icon' => 'trash', 'label' => 'Recycle bin', 'href' => 'recycle_bin.php'], ['icon' => 'home', 'label' => 'Home', 'href' => sl_route('Main')]])) ?>
<main class="mx-body">
<?php if (!$r): ?>
<?= sl_phoneState('trash', 'This is not in the bin any more', 'It was restored or deleted for good already.', [['Back to the bin', 'recycle_bin.php']]) ?>
<?php else: ?>
<form data-rb-purge-form="<?= h($r['batch_id']) ?>" class="v2-rest" novalidate>
<section class="v2-st"><span class="v2-ico bad"><i class="ic i-trash" aria-hidden="true"></i></span><h2 style="overflow-wrap:anywhere">Delete <?= h($name) ?> for good?</h2><p>This removes the <?= h(lcfirst($r['type'])) ?><?= $n > 0 ? ' and ' . $n . ' linked ' . ($n === 1 ? 'record' : 'records') : '' ?>. It can’t be undone.</p></section>
<section class="mx-card mx-form"><label class="mx-f"><small>Reason</small><textarea class="mx-in area" name="reason" rows="3" maxlength="500" required aria-required="true" placeholder="Why it must go for good"></textarea></label>
<label class="mx-f"><small>Type DELETE to confirm</small><input class="mx-in mono" name="confirm" required aria-required="true" autocomplete="off" autocapitalize="characters" spellcheck="false"></label></section>
<div class="mx-ban bad" role="alert" data-rb-err hidden><i class="ic ic-sm i-alert" aria-hidden="true"></i><span></span></div>
<div class="mx-btns"><button type="submit" class="mx-btn bad">Delete for good</button><a class="mx-btn sec" href="recycle_bin.php">Keep it in the bin</a></div>
</form>
<div class="v2-rest" data-rb-gone hidden><div class="mx-ban ok" role="status" tabindex="-1"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Deleted. A line in the log keeps the number, who, when and why.</span></div><div class="mx-btns"><a class="mx-btn" href="recycle_bin.php">Back to the bin</a></div></div>
<p class="mx-note">Only a super admin or an administrator can do this.</p>
<?php endif; ?>
</main>
