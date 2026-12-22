<?php
/**
 * M-CPrint: labels, tracking link and money papers (my_print.php). ?items=a12 or p5 (one own parcel) shows that parcel;
 * without it, the parcels to pick from, printed together by print_my_labels.php / print_my_receipts.php as on the web
 * page (same form fields, dataJs/sl/my_print.js for select all and the count). A phone's print window also saves a PDF.
 */
require_once __DIR__ . '/_cmore.php';
$slPhone['tab'] = 'Parcels';
$fin = cdp_financeEnabled();
$rows = $d['rows'];
$one = null;
if (count($d['preset']) === 1) foreach ($rows as $r) if (isset($d['preset'][$r['key']])) { $one = $r; break; }
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-j.css')) . '">';
$link = fn($i, $t, $s, $href, $new = true) => '<a class="mx-row" href="' . h($href) . '"' . ($new ? ' target="_blank" rel="noopener"' : '') . '><span class="mx-li"><i class="ic i-' . $i . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($t) . '</b><small>' . h($s) . '</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>';
if ($one):
    $track = sl_route('PublicTracking', ['order_track' => $one['id']]);
    // The link is opened outside the app, so it carries the site's own address.
    $full = rtrim((string) ($core->site_url ?? ''), '/') . '/' . $track;
    $type = $one['src'] === 'air' ? 'air' : 'sea';
    $label = 'print_my_labels.php?items=' . $one['key'];
?>
<?= sl_phoneTop('Print or share', $one['id'], ['back' => $one['href']], sl_custMore('Track parcel ' . $one['id'], [['icon' => 'layers', 'label' => 'Print more than one', 'href' => sl_route('MyPrint')]])) ?>
<main class="mx-body">
<div class="mx-sec"><h2>Label and link</h2></div>
<section class="mx-card mx-list">
<?= $link('print', 'Shipping label', '4 × 6 in · for the box', $label . '&size=46') . $link('tag', 'Small label', '1 × 2 in · barcode only', $label . '&size=12') ?>
<a class="mx-row" href="<?= h($track) ?>"><span class="mx-li"><i class="ic i-link" aria-hidden="true"></i></span><span class="mx-rm"><b>Tracking link</b><small>Anyone with it can follow this parcel</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</section>
<?php if ($fin): ?>
<div class="mx-sec"><h2>Money papers</h2></div>
<section class="mx-card mx-list"><?php
if ($type === 'air') echo $link('receipt', $one['paid'] ? 'Receipt' : 'Bill', ($one['c'] !== '—' ? $one['c'] . ' · ' : '') . ($one['paid'] ? 'paid' : 'not paid yet'), sl_route('MyBills', ['receipt' => 'order:' . $one['oid']]), false);
echo $link('file', $one['paid'] ? 'Receipt to print' : 'Invoice to print', 'Print it, or save it as a PDF', 'print_my_receipts.php?items=' . $one['key']);
?></section>
<?php endif; ?>
<div class="mx-sec"><h2>Before you print</h2></div>
<section class="mx-card mx-tgs"><div class="mx-tg"><span class="mx-rm"><b>Hide my phone number</b><small>Leaves it off the big label</small></span><button type="button" class="mx-sw" role="switch" aria-checked="false" aria-label="Hide my phone number" data-jr-hide></button></div></section>
<div class="mx-btns"><button type="button" class="mx-btn" data-mx-share="<?= h($full) ?>" data-title="Track <?= h($one['id']) ?>" data-text="Track parcel <?= h($one['id']) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Share the tracking link</button><button type="button" class="mx-btn sec" data-sl-copy="<?= h($full) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy the link</button></div>
<p class="mx-note">A label opens in a new page with a Print button. To keep a PDF, choose "Save as PDF" in your phone's print window.</p>
</main>
<script>document.addEventListener('click',function(e){var b=e.target.closest('[data-jr-hide]');if(!b)return;var on=b.getAttribute('aria-checked')!=='true';b.setAttribute('aria-checked',String(on));b.classList.toggle('on',on);document.querySelectorAll('a[href*="print_my_labels.php"]').forEach(function(a){var u=a.getAttribute('href').replace('&nophone=1','');a.setAttribute('href',on?u+'&nophone=1':u)})});</script>
<?php return; endif;
$n = count($rows);
$chip = fn($k, $v, $l) => '<a href="' . h(sl_url([$k => $v, 'items' => null])) . '" class="' . ($d[$k] === $v ? 'on" aria-current="page' : '') . '">' . h($l) . '</a>';
$keep = fn($not) => implode('', array_map(fn($k) => $k === $not ? '' : '<input type="hidden" form="jr-q" name="' . $k . '" value="' . h($d[$k]) . '">', ['filter', 'mode', 'pay']));
$slPhone['scripts'][] = 'dataJs/sl/my_print.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/more_rows.js';
?>
<?= sl_phoneTop('Print or share', $n . ' ' . ($n === 1 ? 'parcel' : 'parcels'), ['back' => sl_route('MyParcels')], sl_custMore('', [['icon' => 'box', 'label' => 'My parcels', 'href' => sl_route('MyParcels')]])) ?>
<form id="jr-q" method="get" action="my_print.php" role="search" hidden></form>
<form style="display:contents" method="get" action="print_my_labels.php" target="_blank" data-mp data-max="<?= (int) $d['max'] ?>">
<main class="mx-body">
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" form="jr-q" name="q" value="<?= h($d['q']) ?>" aria-label="Tracking number or shop" placeholder="Tracking number or shop" autocomplete="off" enterkeyhint="search"></label><?= $keep('') ?></div>
<nav class="b1-chips" aria-label="Filter"><?= $chip('filter', 'all', 'All') . $chip('filter', 'active', 'On the way') . $chip('filter', 'ready', 'Ready') . $chip('filter', 'delivered', 'Delivered') . ($fin ? $chip('pay', $d['pay'] === 'due' ? 'all' : 'due', $d['pay'] === 'due' ? 'Not paid, on' : 'Not paid') : '') ?></nav>
<?php if (!$rows): ?>
<?= sl_phoneState('print', $d['q'] !== '' || $d['filter'] !== 'all' || $d['pay'] !== 'all' ? 'No parcels match' : 'Nothing to print yet', $d['q'] !== '' || $d['filter'] !== 'all' || $d['pay'] !== 'all' ? 'Try another number or show all your parcels.' : 'Labels and receipts show here when your parcels arrive.', [['Show all', sl_route('MyPrint')], ['My parcels', sl_route('MyParcels'), true]]) ?>
</main></form>
<?php return; endif; ?>
<section class="mx-card"><label class="v2-chk" style="align-items:center"><input type="checkbox" data-mp-all style="width:24px;height:24px;accent-color:var(--orange);flex:none"><span><b>Select all <?= $n ?></b><small>Up to <?= (int) $d['max'] ?> at a time</small></span></label></section>
<section class="mx-card mx-list" data-more="30" data-more-word="parcels">
<?php foreach ($rows as $r): ?>
<div class="j-row-cb mp-row" data-paid="<?= $r['paid'] ? 1 : 0 ?>" data-st="<?= h($r['st']) ?>" data-day="<?= h($r['day']) ?>"><label><input type="checkbox" name="items[]" value="<?= h($r['key']) ?>"<?= isset($d['preset'][$r['key']]) ? ' checked' : '' ?> aria-label="Select <?= h($r['id']) ?>"></label><a class="mx-row" href="<?= h(sl_route('MyPrint', ['items' => $r['key']])) ?>"><span class="mx-rm"><b class="mono"><?= h($r['id']) ?></b><small><?= h(implode(' · ', array_filter([$r['mode'], $r['w'] !== '—' ? $r['w'] : '', preg_replace('/, ' . date('Y') . '$/', '', (string) $r['date'])]))) ?></small></span><span class="mx-rr"><span class="sl-pill <?= h($r['cls']) ?>"><?= h($r['st']) ?></span></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></div>
<?php endforeach; ?>
</section>
</main>
<div class="mx-foot"><div class="mx-btns j-foot"><label class="mx-f"><small><b data-mp-count>0</b> selected</small><select class="mx-in mx-inp" name="size" aria-label="Label size"><option value="46"<?= $d['size'] === '46' ? ' selected' : '' ?>>4×6 in</option><option value="12"<?= $d['size'] === '12' ? ' selected' : '' ?>>1×2 in</option></select></label><button type="submit" class="mx-btn" data-mp-go formaction="print_my_labels.php" disabled>Print labels</button><?php if ($fin): ?><button type="submit" class="mx-btn sec" data-mp-go formaction="print_my_receipts.php" disabled>Print receipts</button><?php endif; ?></div></div>
</form>
