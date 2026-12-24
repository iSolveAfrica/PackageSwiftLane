<?php
/**
 * M-CCloseAcct "Close account" (close_account.php): data download (not available yet, said plainly), what has to
 * be finished first (unpaid bills, parcels on their way), reason, CLOSE confirmation, what happens next, and the
 * request itself, which becomes a support ticket. Nothing is deleted from this screen.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Menu';
$blocking = (int) ($d['blocking'] ?? 0);
$open = $d['open'] ?? null;
$sent = $d['sent'] ?? null;
$locker = trim((string) ($d['locker'] ?? ''));
$points = $d['points'];
$canAsk = !empty($d['ready']) && !$open && !$sent;
?>
<?= sl_phoneTop('Close account', 'Close account and my data', ['back' => sl_route('MyAccount')], '<a class="mx-ib" href="support.php" aria-label="Help"><i class="ic i-help" aria-hidden="true"></i></a>') ?>
<main class="mx-body">
<?php if (($d['error'] ?? '') !== ''): ?><div class="mx-ban bad" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($d['error']) ?></span></div><?php endif; ?>
<section class="b4-card"><div class="b4-two"><span class="mx-li"><i class="ic i-download" aria-hidden="true"></i></span><span class="mx-rm"><b>Download my data</b><small>Parcels, payments and messages as a ZIP</small></span></div>
<?php if (!empty($d['dataExport'])): ?><button class="mx-btn b4-b sec" type="button"><i class="ic ic-sm i-archive" aria-hidden="true"></i>Prepare my ZIP</button>
<?php else: ?><p class="mx-note">Not available in the app yet. Ask us and we send your data by email to <?= h($d['email'] ?: 'your address') ?>.</p><a class="mx-btn b4-b sec" href="support.php?view=new"><i class="ic ic-sm i-headset" aria-hidden="true"></i>Ask for my data</a><?php endif; ?>
</section>
<?php if ($blocking > 0): ?>
<section class="b4-block"><div class="b4-bh"><i class="ic ic-sm i-alert" aria-hidden="true"></i><b>Finish these first</b><span class="b4-pill bad sm"><?= $blocking ?> open</span></div>
<?php foreach ($d['bills'] as $i => $b): ?><a class="mx-row" href="<?= h($b['href']) ?>"><span class="mx-li"><i class="ic i-receipt" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $i === 0 ? sl_num((int) $d['billsN']) . ' unpaid bill' . ((int) $d['billsN'] === 1 ? '' : 's') : 'Unpaid bill' ?></b><small class="mono"><?= h($b['ref'] . ($b['what'] !== '' ? ' · ' . mb_strimwidth($b['what'], 0, 28, '…') : '')) ?></small></span><span class="mx-rr"><b><?= h($b['amt']) ?></b><small>Pay now</small></span></a><?php endforeach; ?>
<?php foreach ($d['transit'] as $i => $t): ?><a class="mx-row" href="<?= h($t['href']) ?>"><span class="mx-li"><i class="ic i-plane" aria-hidden="true"></i></span><span class="mx-rm"><b><?= $i === 0 ? sl_num((int) $d['transitN']) . ' parcel' . ((int) $d['transitN'] === 1 ? '' : 's') . ' on the way' : 'Parcel on the way' ?></b><small class="mono"><?= h($t['ref'] . ($t['st'] !== '' ? ' · ' . str_replace('_', ' ', strtolower($t['st'])) : '')) ?></small></span><span class="mx-rr"><small>Track</small></span></a><?php endforeach; ?>
</section>
<?php endif; ?>
<?php if ($sent): ?>
<div class="mx-ban ok" role="status"><i class="ic ic-sm i-check" aria-hidden="true"></i><span>Request received · ref <b><?= h($sent['ref']) ?></b>. We close the account once every bill is paid and every parcel is collected, and email you within 3 working days. <a href="<?= h('support.php?t=' . (int) $sent['id']) ?>">Follow it</a>.</span></div>
<?php elseif ($open): ?>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>We already have your request <b><?= h($open['ref']) ?></b> from <?= h($open['at']) ?> · <?= h(strtolower($open['status'])) ?>. <a href="<?= h('support.php?t=' . (int) $open['id']) ?>">Open it</a>.</span></div>
<?php elseif (empty($d['ready'])): ?>
<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Requests are not available right now. Please ask us in the chat.</span></div>
<?php else: ?>
<form method="post" action="close_account.php" id="ca-form" style="display:contents"><?= $d['csrf'] ?>
<section class="mx-card mx-form"><label class="mx-f"><small>Why are you leaving?</small><select class="mx-in mx-inp" name="reason" aria-label="Reason"><option value="">Choose a reason</option><?php foreach ($d['reasons'] as $k => $v): ?><option value="<?= h($k) ?>"><?= h($v) ?></option><?php endforeach; ?></select></label>
<label class="mx-f"><small>Anything to add?</small><textarea class="mx-in mx-inp" name="note" rows="2" maxlength="1000" placeholder="Optional"></textarea></label>
<label class="mx-f"><small>Type <b class="mono">CLOSE</b> to confirm</small><input class="mx-in mx-inp mono" name="confirm" id="ca-confirm" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-label="Type CLOSE to confirm" placeholder="CLOSE"><small class="mx-vh" id="ca-msg">Type the word in capitals</small></label></section>
</form>
<?php endif; ?>
<section class="b4-card"><b class="b4-ct">What happens next</b><ul class="b4-what">
<li><i class="ic ic-sm i-lock" aria-hidden="true"></i><span>Sign-in stops on every device once the team closes the account.</span></li>
<li><i class="ic ic-sm i-key" aria-hidden="true"></i><span><?= $locker !== '' ? 'Locker <b class="mono">' . h($locker) . '</b> and all pickup codes stop working.' : 'Your locker and all pickup codes stop working.' ?></span></li>
<?php if ($points !== null): ?><li><i class="ic ic-sm i-star" aria-hidden="true"></i><span><?= (int) $points > 0 ? 'Your ' . sl_num((int) $points) . ' reward points are lost.' : 'You have no reward points to lose.' ?></span></li><?php endif; ?>
<li><i class="ic ic-sm i-archive" aria-hidden="true"></i><span>Shipping and payment records are kept as long as customs and tax law require.</span></li>
</ul></section>
<div class="mx-btns"><?php if ($canAsk): ?><button class="mx-btn b4-b b4-danger" type="submit" form="ca-form" id="ca-go" disabled><i class="ic ic-sm i-trash" aria-hidden="true"></i>Request account closure</button><?php endif; ?><a class="mx-btn sec" href="<?= h(sl_route('MyAccount')) ?>">Keep my account</a></div>
</main>
<?php if ($canAsk): ?>
<script>
(function () {
  var c = document.getElementById('ca-confirm'), go = document.getElementById('ca-go'), m = document.getElementById('ca-msg');
  c.addEventListener('input', function () {
    var ok = c.value.trim().toUpperCase() === 'CLOSE';
    go.disabled = !ok; m.textContent = ok ? 'Confirmed' : (c.value ? 'Type CLOSE exactly' : 'Type the word in capitals'); m.className = 'mx-vh' + (ok ? ' ok' : (c.value ? ' bad' : ''));
  });
  document.getElementById('ca-form').addEventListener('submit', function (e) { 
    if (this.getAttribute('data-sure')) return;
    e.preventDefault(); if (go.disabled) return;
    var f = this; SL.ask('Close your account?', 'Send the request', function () { f.setAttribute('data-sure', '1'); f.requestSubmit ? f.requestSubmit() : f.submit(); });
  });
})();
</script>
<?php endif; ?>
