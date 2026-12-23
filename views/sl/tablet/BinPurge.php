<?php
/** T-BinPurge: one entry deleted for good, with a reason and the word DELETE. POST recycle_bin.php op=purge checks the rank, the reason and the word again. $d['entry'] or null. */
require_once __DIR__ . '/_mg.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/recycle_bin.js';
$r = $d['entry'];
$name = $r ? trim($r['type'] . ' ' . $r['label']) : '';
$n = $r ? (int) $r['n'] - 1 : 0;
?>
<?= mg_css() ?>
<?= sl_tabletTop('Delete for good', '', '', 'recycle_bin.php') ?>
<main class="tc">
<?php if (!$r): ?><section class="pn"><?= mg_none('trash', 'This is not in the bin any more', 'It was restored or deleted for good.', '<a class="tbtn" href="recycle_bin.php">Back to the bin</a>') ?></section>
<?php else: ?><section class="pn mg-one"><form data-rb-purge-form="<?= h($r['batch_id']) ?>" class="fld" novalidate><div class="mg-h" style="padding:0"><span class="gi red"><i class="ic i-trash" aria-hidden="true"></i></span><div><h2>Delete <?= h($name) ?> for good?</h2><small><?= $n > 0 ? h($n . ' linked ' . ($n === 1 ? 'record goes' : 'records go') . ' with it. ') : '' ?>It cannot come back.</small></div></div>
<label>Reason<textarea name="reason" rows="3" maxlength="500" required aria-required="true" placeholder="Why it must go for good"></textarea></label><label>Type DELETE<input name="confirm" required aria-required="true" autocomplete="off" autocapitalize="characters" spellcheck="false"></label>
<div class="note bad" role="alert" data-rb-err hidden><i class="ic i-alert" aria-hidden="true"></i><span></span></div><div class="mg-btns"><a class="tbtn" href="recycle_bin.php">Keep it in the bin</a><button type="submit" class="tbtn bad">Delete for good</button></div></form>
<div data-rb-gone hidden><div class="note ok mx-ban" role="status" tabindex="-1"><i class="ic i-check" aria-hidden="true"></i><span>Deleted. The log keeps who, when and why.</span></div><a class="tbtn wide" href="recycle_bin.php">Back to the bin</a></div></section><?php endif; ?></main>
