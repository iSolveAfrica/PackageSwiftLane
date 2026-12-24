<?php
/**
 * Promotions shown to customers (helpers/promos.php). Three pieces, each prints nothing when no promo runs:
 *   sl_promoRibbon()      the strip at the top of customer pages: all of them on a computer, price and booking pages on a phone or tablet
 *   sl_promoHero($opts)   the big card on the customer dashboard and the rate calculator; one row on the phone home
 *   sl_promoAssets()      the stylesheet and the countdown script, once per page (the two above call it)
 */
require_once CDP_ROOT . '/helpers/promos.php';

if (!function_exists('sl_promoShow')) {

    /** The running promo for the page, or null. Never breaks a page: any error means "no promo". */
    function sl_promoShow(): ?array
    {
        static $s = false;
        if ($s !== false) return $s;
        global $core;
        try {
            $s = cdp_promoShowcase($core ?? null);
        } catch (Throwable $e) {
            $s = null;
        }
        return $s;
    }

    function sl_promoAssets(): void
    {
        static $done = false;
        if ($done) return;
        $done = true;
        $css = function_exists('cdp_asset') ? cdp_asset('assets/swiftlane/promo.css') : 'assets/swiftlane/promo.css';
        echo '<link rel="stylesheet" href="' . htmlspecialchars($css, ENT_QUOTES) . '">';
        // One countdown for every [data-pr-ends] on the page; a close button hides that promotion for good (it is kept by its number).
        echo "<script>(function(){function pad(n){return n<10?'0'+n:''+n}function tick(){var now=Date.now();document.querySelectorAll('[data-pr-ends]').forEach(function(el){var ms=+el.getAttribute('data-pr-ends')-now;if(ms<=0){el.closest('[data-pr-box]')&&(el.closest('[data-pr-box]').hidden=true);return}var d=Math.floor(ms/864e5),h=Math.floor(ms%864e5/36e5),m=Math.floor(ms%36e5/6e4),s=Math.floor(ms%6e4/1e3);if(el.hasAttribute('data-pr-grid')){var b=el.querySelectorAll('b');if(b.length===4){b[0].textContent=d;b[1].textContent=pad(h);b[2].textContent=pad(m);b[3].textContent=pad(s)}}else{el.textContent='Ends in '+(d?d+'d ':'')+pad(h)+'h '+pad(m)+'m'+(d?'':' '+pad(s)+'s')}})}function go(){tick();setInterval(tick,1000);document.querySelectorAll('[data-pr-x]').forEach(function(b){var k='sl-promo-x-'+b.getAttribute('data-pr-x');try{if(localStorage.getItem(k)){b.closest('[data-pr-box]').hidden=true}}catch(e){}b.addEventListener('click',function(){b.closest('[data-pr-box]').hidden=true;try{localStorage.setItem(k,'1')}catch(e){}})})}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',go);else go()})();</script>";
    }

    function sl_promoVars(array $p): string
    {
        return '--pr-a:' . $p['from'] . ';--pr-b:' . $p['to'] . ';--pr-ink:' . $p['ink'];
    }

    function sl_promoRibbon(): void
    {
        $p = sl_promoShow();
        if (!$p) return;
        sl_promoAssets();
        $quote = function_exists('sl_route') ? sl_route('QuoteCalculator') : 'cotizar.php';
        ?>
<div class="pr-ribbon" role="region" aria-label="Promotion" data-pr-box style="<?= h(sl_promoVars($p)) ?>">
  <span class="pr-tag"><span aria-hidden="true">&#127881;</span>Promo</span>
  <span class="pr-offer"><?= h($p['offer']) ?></span>
  <span class="grow"><b><?= h($p['headline']) ?></b><?= $p['scope'] !== 'Every service and route' ? ' · ' . h($p['scope']) : '' ?><?= $p['more'] > 0 ? ' · +' . (int) $p['more'] . ' more offer' . ($p['more'] > 1 ? 's' : '') : '' ?></span>
  <span class="pr-clock" data-pr-ends="<?= (int) $p['endsTs'] ?>">Ends <?= h($p['endsLabel']) ?></span>
  <a class="pr-go" href="<?= h($quote) ?>">See the new prices</a>
  <button type="button" class="pr-x" data-pr-x="<?= (int) $p['id'] ?>" aria-label="Hide this promotion">&times;</button>
</div>
        <?php
    }

    /** $o: ship => url of "Ship now" (optional), quote => bool (show "Get a quote", default true), compact => true for one row (phone home). */
    function sl_promoHero(array $o = []): void
    {
        $p = sl_promoShow();
        if (!$p) return;
        sl_promoAssets();
        $quote = function_exists('sl_route') ? sl_route('QuoteCalculator') : 'cotizar.php';
        $ex = $p['example'];
        if (!empty($o['compact'])) { ?>
<section class="pr-row" aria-labelledby="pr-h-<?= (int) $p['id'] ?>" data-pr-box style="<?= h(sl_promoVars($p)) ?>"><a href="<?= h($quote) ?>"><span class="pr-rt"><span><b class="pr-off"><?= h($p['offer']) ?></b><small>Ends <?= h(sl_date($p['ends'], 'j M')) ?></small></span><b id="pr-h-<?= (int) $p['id'] ?>"><?= h($p['headline']) ?></b></span><span class="pr-see">See my price</span></a><button type="button" class="pr-x" data-pr-x="<?= (int) $p['id'] ?>" aria-label="Hide this promotion">&times;</button></section>
        <?php return; }
        $m = fn($v) => sl_moneyExact($v);
        ?>
<section class="pr-hero" aria-labelledby="pr-h-<?= (int) $p['id'] ?>" data-pr-box style="<?= h(sl_promoVars($p)) ?>">
  <div>
    <span class="pr-tag"><span aria-hidden="true">&#127881;</span>Limited-time promo</span>
    <h2 id="pr-h-<?= (int) $p['id'] ?>"><?= h($p['headline']) ?></h2>
    <div class="pr-big"><?= h($p['offer']) ?></div>
    <?php if ($ex): ?><div class="pr-was"><span>Usual price <s><?= h($m($ex['was'])) ?></s></span><span>Promo price <b><?= h($m($ex['now'])) ?></b> per <?= h($p['unit']) ?></span></div><?php endif; ?>
    <?php if ($p['details'] !== ''): ?><p style="margin-top:10px"><?= nl2br(h($p['details'])) ?></p><?php endif; ?>
    <div class="pr-meta"><span class="pr-chip"><?= h($p['scope']) ?></span><?php if ($p['code'] !== ''): ?><span class="pr-chip">Code <span class="pr-code"><?= h($p['code']) ?></span></span><?php endif; ?><?php if ($p['more'] > 0): ?><span class="pr-chip">+<?= (int) $p['more'] ?> more offer<?= $p['more'] > 1 ? 's' : '' ?></span><?php endif; ?></div>
  </div>
  <div class="pr-side">
    <div class="pr-count" data-pr-ends="<?= (int) $p['endsTs'] ?>" data-pr-grid role="timer" aria-label="Time left"><span><b>–</b>days</span><span><b>–</b>hours</span><span><b>–</b>min</span><span><b>–</b>sec</span></div>
    <div class="pr-ends">Ends <?= h($p['endsLabel']) ?></div>
    <div class="pr-cta">
      <?php if (($o['quote'] ?? true)): ?><a class="pr-main" href="<?= h($quote) ?>">See my new price</a><?php endif; ?>
      <?php if (!empty($o['ship'])): ?><a class="pr-alt" href="<?= h($o['ship']) ?>">Ship now</a><?php endif; ?>
    </div>
  </div>
</section>
        <?php
    }
}
