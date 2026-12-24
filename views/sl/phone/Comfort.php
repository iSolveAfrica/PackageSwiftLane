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
</main>
