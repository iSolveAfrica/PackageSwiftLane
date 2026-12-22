<?php /** M-Accessibility (comfort.php), every role. The controls are the shared ones of dataJs/sl/phone/v2.js; kept on this phone only. */
$slPhone['tab'] = 'Menu'; ?>
<?= sl_phoneTop('Reading and comfort', '', ['back' => 'appearance.php'], sl_phoneMore(sl_ppMore('comfort.php'))) ?>
<main class="mx-body">
<section class="mx-card v2-body" aria-label="Example of the text size"><b>This is how text looks</b><br>A parcel is ready for collection. Lists, buttons and prices follow the size you choose.</section>
<div class="mx-sec"><h2 id="cf-ts">Text size</h2></div>
<div class="v2-lab" style="grid-template-columns:repeat(auto-fit,minmax(calc(48px*var(--ts,1)),1fr))" role="radiogroup" aria-labelledby="cf-ts">
<button type="button" role="radio" aria-checked="true" aria-label="Standard text size" data-v2-pref="ts" data-val="100">Aa</button>
<?php foreach (['130', '160', '200'] as $p): ?><button type="button" role="radio" aria-checked="false" data-v2-pref="ts" data-val="<?= $p ?>"><?= $p ?>%</button><?php endforeach; ?>
</div>
<div class="mx-sec"><h2>Comfort</h2></div>
<section class="mx-card mx-list">
<button type="button" class="mx-row" role="switch" aria-checked="true" data-v2-pref="mo" data-val="toggle"><span class="mx-li"><i class="ic i-activity" aria-hidden="true"></i></span><span class="mx-rm"><b>Movement</b><small>Slides, pulses and live effects</small></span><span class="mx-sw" aria-hidden="true"></span></button>
<button type="button" class="mx-row" role="switch" aria-checked="false" data-v2-pref="gl" data-val="toggle"><span class="mx-li"><i class="ic i-sun" aria-hidden="true"></i></span><span class="mx-rm"><b>Outdoor contrast</b><small>Stronger text and lines in sunlight</small></span><span class="mx-sw" aria-hidden="true"></span></button>
<a class="mx-row" href="appearance.php"><span class="mx-li"><i class="ic i-moon" aria-hidden="true"></i></span><span class="mx-rm"><b>Light or dark</b><small>Dark mode: <span data-v2-theme-label>Off</span></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</section>
<div class="mx-sec"><h2>Always on</h2></div>
<section class="mx-card">
<?php foreach ([['Every colour has a word', 'Status never relies on colour alone'], ['Screen readers', 'Buttons and icons have names, and messages are read out'], ['Big enough to tap', 'Buttons are at least 44 points high'], ['Your phone’s own settings', 'Reduced motion on the phone is respected here']] as [$t, $s]): ?>
<div class="v2-chk"><span class="v2-dm add"><i class="ic ic-sm i-check" aria-hidden="true"></i></span><span><b><?= h($t) ?></b><small><?= h($s) ?></small></span></div>
<?php endforeach; ?>
</section>
<p class="mx-note">These choices are kept on this phone and apply to every screen.</p>
</main>
