<?php
/**
 * M-CSurvey "How did we do?" (survey.php?t=<signed token>, public): the survey form's questions
 * (helpers/comms_surveys.php cdp_surveyFormFor) in the design's rating grid, quick chips and comment box.
 * Answers post back to survey.php as a[key] (cdp_surveySubmit); three states: form, thank you, link expired.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['nav'] = 'none';
$slPhone['cls'] = 'mx-bare';
$state = (string) ($d['state'] ?? 'expired');
$form = (array) ($d['form'] ?? []);
$qs = (array) ($form['questions'] ?? []);
$values = (array) ($d['values'] ?? []);
$errors = (array) ($d['errors'] ?? []);
$ref = (string) ($d['ref'] ?? '');
$site = (string) ($d['site'] ?? 'Swift Lane');
$ratingWords = [1 => 'Very poor', 2 => 'Poor', 3 => 'Okay', 4 => 'Good', 5 => 'Excellent'];
$nQ = count($qs);
?>
<main class="mx-body">
<header class="b4-brand"><a class="b4-logo" href="<?= h(sl_route('Login')) ?>"><?= sl_brandLogo('color', 30) ?></a><span class="b4-lock"><i class="ic ic-sm i-lock" aria-hidden="true"></i>Survey link</span></header>
<?php if ($state === 'form'): ?>
<div class="b4-st"><div class="b4-head"><div class="b4-pills"><?php if (($d['statusLabel'] ?? '') !== ''): ?><span class="b4-pill ok"><?= h($d['statusLabel']) ?></span><?php endif; ?><span class="b4-pill"><?= $nQ <= 2 ? '1 minute' : ($nQ <= 5 ? '2 minutes' : $nQ . ' questions') ?></span></div>
<h1 class="b4-h1"><?= h(($form['name'] ?? '') !== '' ? $form['name'] : 'How did we do?') ?></h1>
<p class="b4-lede"><?= h(($d['intro'] ?? '') !== '' ? $d['intro'] : 'Rate your experience') ?><?php if ($ref !== ''): ?> · <b class="mono"><?= h($ref) ?></b><?php endif; ?><?= ($d['when'] ?? '') !== '' ? ' · ' . h($d['when']) : '' ?></p>
</div>
<?php if (($d['error'] ?? '') !== ''): ?><div class="mx-ban bad" role="alert"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($d['error']) ?></span></div><?php endif; ?>
<form method="post" action="survey.php" id="sv-form" novalidate style="display:contents">
<input type="hidden" name="t" value="<?= h($d['token'] ?? '') ?>">
<?php foreach ($qs as $i => $q): $k = (string) $q['key']; $nm = 'a[' . $k . ']'; $v = $values[$k] ?? ($q['type'] === 'multi' ? [] : ''); $err = (string) ($errors[$k] ?? ''); ?>
<section class="b4-card" data-q="<?= h($q['type']) ?>">
<?php if ($q['type'] === 'rating'): ?>
<div class="b4-ch"><b><?= h($q['label']) ?></b><span class="b4-pill sm" data-rl><?= h($v !== '' && isset($ratingWords[(int) $v]) ? $ratingWords[(int) $v] : ($q['required'] ? 'Tap a number' : 'Optional')) ?></span></div>
<input type="hidden" name="<?= h($nm) ?>" value="<?= h((string) $v) ?>" data-val>
<div class="b4-rate" role="radiogroup" aria-label="<?= h($q['label']) ?> 1 to 5"><?php for ($n = 1; $n <= 5; $n++): $on = (string) $v === (string) $n; ?><button type="button" class="<?= $on ? 'on' : '' ?>" role="radio" aria-checked="<?= $on ? 'true' : 'false' ?>" aria-label="<?= $n ?>, <?= h($ratingWords[$n]) ?>" data-pick="<?= $n ?>" data-word="<?= h($ratingWords[$n]) ?>"><b><?= $n ?></b><i class="ic ic-sm i-star" aria-hidden="true"></i></button><?php endfor; ?></div>
<div class="b4-rl"><small>Very poor</small><small>Excellent</small></div>
<?php elseif ($q['type'] === 'nps'): ?>
<div class="b4-ch"><b><?= h($q['label']) ?></b><small><?= $q['required'] ? '0 to 10' : 'Optional' ?></small></div>
<input type="hidden" name="<?= h($nm) ?>" value="<?= h((string) $v) ?>" data-val>
<div class="b4-quick" role="radiogroup" aria-label="<?= h($q['label']) ?> 0 to 10"><?php for ($n = 0; $n <= 10; $n++): $on = (string) $v === (string) $n; ?><button type="button" class="<?= $on ? 'on' : '' ?>" role="radio" aria-checked="<?= $on ? 'true' : 'false' ?>" data-pick="<?= $n ?>"><?= $n ?></button><?php endfor; ?></div>
<div class="b4-rl"><small>Not likely</small><small>Very likely</small></div>
<?php elseif ($q['type'] === 'choice'): ?>
<div class="b4-ch"><b><?= h($q['label']) ?></b><small><?= $q['required'] ? 'Pick one' : 'Optional' ?></small></div>
<input type="hidden" name="<?= h($nm) ?>" value="<?= h((string) $v) ?>" data-val>
<div class="b4-quick" role="radiogroup" aria-label="<?= h($q['label']) ?>"><?php foreach ((array) $q['options'] as $o): $on = (string) $v === (string) $o; ?><button type="button" class="<?= $on ? 'on' : '' ?>" role="radio" aria-checked="<?= $on ? 'true' : 'false' ?>" data-pick="<?= h($o) ?>"><?= h($o) ?></button><?php endforeach; ?></div>
<?php elseif ($q['type'] === 'multi'): ?>
<div class="b4-ch"><b><?= h($q['label']) ?></b><small><?= $q['required'] ? 'Pick any' : 'Optional' ?></small></div>
<div class="b4-quick"><?php foreach ((array) $q['options'] as $o): $on = in_array((string) $o, array_map('strval', (array) $v), true); ?><label class="<?= $on ? 'on' : '' ?>" style="display:inline-flex;align-items:center;gap:6px;min-height:44px;padding:0 14px;border-radius:999px;border:1px solid var(--line);background:<?= $on ? 'var(--ink)' : 'var(--card)' ?>;color:<?= $on ? 'var(--inverse)' : 'inherit' ?>;font-size:14px"><input type="checkbox" name="<?= h($nm) ?>[]" value="<?= h($o) ?>"<?= $on ? ' checked' : '' ?> style="margin:0"><?= h($o) ?></label><?php endforeach; ?></div>
<?php else: ?>
<div class="b4-ch"><b><?= h($q['label']) ?></b><small><?= $q['required'] ? 'Required' : 'Optional' ?></small></div>
<textarea class="mx-in mx-inp b4-ta" name="<?= h($nm) ?>" maxlength="2000" aria-label="<?= h($q['label']) ?>" placeholder="Tell us what went well or what we can fix" data-ta><?= h((string) $v) ?></textarea><small class="b4-cnt"><span data-cnt><?= sl_num(mb_strlen((string) $v)) ?></span> / 2,000</small>
<?php endif; ?>
<?php if ($err !== ''): ?><small class="mx-vh bad" role="alert"><?= h($err) ?></small><?php endif; ?>
</section>
<?php endforeach; ?>
<div class="mx-btns"><button class="mx-btn b4-b go" type="submit"><i class="ic ic-sm i-send" aria-hidden="true"></i>Send feedback</button></div>
</form>
<?php if (!empty($d['whatsapp'])): ?><div class="b4-wa"><i class="ic ic-sm i-whatsapp" aria-hidden="true"></i><span>You can also reply <b>1–5</b> on WhatsApp to the message we sent you.</span></div><?php endif; ?>
</div>
<script>
document.getElementById('sv-form').addEventListener('click', function (e) {
  var b = e.target.closest('[data-pick]'); if (!b) return;
  var card = b.closest('[data-q]'), inp = card.querySelector('[data-val]'), lab = card.querySelector('[data-rl]');
  inp.value = b.getAttribute('data-pick');
  card.querySelectorAll('[data-pick]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-checked', on ? 'true' : 'false'); });
  if (lab) lab.textContent = b.getAttribute('data-word') || inp.value;
});
document.querySelectorAll('[data-ta]').forEach(function (t) { var c = t.parentNode.querySelector('[data-cnt]'); t.addEventListener('input', function () { c.textContent = t.value.length.toLocaleString(); }); });
</script>
<?php elseif ($state === 'done'): ?>
<div class="b4-st"><section class="b4-end ok"><span class="b4-endi"><i class="ic i-check" aria-hidden="true"></i></span><b>Thank you<?= ($d['first'] ?? '') !== '' ? ', ' . h($d['first']) : '' ?></b><p><?= h(($d['thanks'] ?? '') !== '' ? $d['thanks'] : 'Your feedback reached the ' . $site . ' team. We read every comment.') ?></p></section>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('PublicTracking')) ?>">Track another parcel</a><a class="mx-btn sec" href="<?= h(sl_route('Login')) ?>">Go to <?= h($site) ?></a></div></div>
<?php else: ?>
<div class="b4-st"><section class="b4-end warn"><span class="b4-endi"><i class="ic i-clock" aria-hidden="true"></i></span><b>This survey link has expired</b><p>This link is not valid any more. Sign in to rate a delivery from your parcel page. Thank you all the same!</p></section>
<div class="mx-btns"><a class="mx-btn" href="<?= h(sl_route('Login')) ?>">Sign in</a><a class="mx-btn sec" href="<?= h(sl_route('PublicTracking')) ?>">Track a parcel</a></div></div>
<?php endif; ?>
</main>
