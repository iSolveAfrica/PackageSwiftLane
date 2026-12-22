<?php
/**
 * M-Promos and M-PromoNew: promotions on a staff phone (promos.php, ?new=1 or ?edit=ID opens the form).
 * $d as on the web page (views/sl/pages/Promos.php). Saves to ajax/sl/promos_ajax.php (op save | toggle | delete).
 * Switching a promotion off before it ends keeps it as a draft under "Next".
 */
require_once __DIR__ . '/_na_more.php';
$slPhone['tab'] = 'Menu';
$slPhone['scripts'][] = 'dataJs/sl/phone/n.js';
$e = $d['edit'];
$sym = $d['sym'];
$unit = rtrim(strtolower((string) (($core->weight_p ?? '') ?: 'lb')), 's') ?: 'lb';   // as cdp_promoShowcase()
$money = fn($v) => sl_moneyExact($v);
$num = fn($v) => $v === '' ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
require_once CDP_ROOT . '/helpers/comms.php';
$canTell = cdp_commIsStaff($user);
$tell = fn($r) => sl_route('CommsSend') . '?' . http_build_query(['mode' => 'campaign', 'goal' => ($r->headline !== '' ? $r->headline : $r->title) . ': ' . $r->offer . ($r->scope !== 'Every service and route' ? ' on ' . $r->scope : '') . ', until ' . date('j F', strtotime((string) $r->ends_at)) . ($r->code !== '' ? '. Code ' . $r->code : '')]);
echo '<link rel="stylesheet" href="' . h(cdp_asset('assets/swiftlane/pwa/phone-n.css')) . '">';

if ($e && $d['canEdit']):
    $isNew = !(int) $e->id;
    $val = fn($x) => substr(str_replace(' ', 'T', (string) $x), 0, 16);
    $opts = function (array $rows, int $on, string $all, callable $label): string {
        $o = '<option value="0">' . h($all) . '</option>';
        foreach ($rows as $c) $o .= '<option value="' . (int) $c->id . '"' . ($on === (int) $c->id ? ' selected' : '') . '>' . h($label($c)) . '</option>';
        return $o;
    };
    $country = fn($c) => $c->name;
?>
<?= sl_phoneTop($isNew ? 'New promotion' : 'Change promotion', $isNew ? '' : (string) $e->title, ['back' => 'promos.php'], na_more()) ?>
<main class="mx-body">
<form action="ajax/sl/promos_ajax.php" method="post" id="n-promo" data-std="<?= h((string) $d['standard']) ?>" data-sym="<?= h($sym) ?>" data-unit="<?= h($unit) ?>" data-now="<?= date('Y-m-d\TH:i') ?>" data-tell="<?= h(sl_route('CommsSend')) ?>" class="n-form">
<input type="hidden" name="op" value="save"><input type="hidden" name="id" value="<?= (int) $e->id ?>"><input type="hidden" name="_csrf_token" value="<?= h(cdp_csrf_token()) ?>">
<input type="hidden" name="kind" id="n-kind" value="<?= h($e->kind) ?>"><input type="hidden" name="theme" id="n-theme" value="<?= h($e->theme) ?>"><input type="hidden" name="active" value="1"><input type="hidden" id="n-tell" value="0">
<section class="v2-promo n-pv" aria-label="Preview" aria-live="polite"><small>What customers see</small><b data-pv-head></b><span class="pr" data-pv-price hidden><b></b><s></s></span><small data-pv-offer></small></section>
<section class="mx-card mx-form">
<label class="mx-f"><small>Headline customers see</small><input class="mx-in" name="headline" maxlength="190" value="<?= h($e->headline) ?>"></label>
<label class="mx-f"><small>Name for staff</small><input class="mx-in" name="title" maxlength="120" required value="<?= h($e->title) ?>"></label>
<div class="mx-f"><small id="n-kl">Discount</small><div class="mx-fseg" role="group" aria-labelledby="n-kl" data-mx-pick="#n-kind"><?php foreach (['percent' => '% off', 'amount' => 'Off each ' . $unit, 'price' => 'New price'] as $k => $l): ?><button type="button" data-value="<?= $k ?>" aria-pressed="<?= $e->kind === $k ? 'true' : 'false' ?>"<?= $e->kind === $k ? ' class="on"' : '' ?>><?= h($l) ?></button><?php endforeach; ?></div></div>
<label class="mx-f"><small data-pv-vlab>How much</small><input class="mx-in" name="value" type="number" inputmode="decimal" step="0.01" min="0.01" required value="<?= h($num($e->value)) ?>"></label>
<label class="mx-f"><small>Service</small><select class="mx-in mx-inp" name="category"><?= $opts((array) $d['cats'], (int) $e->category_id, 'Every service', fn($c) => trim(html_entity_decode((string) $c->name_item, ENT_QUOTES))) ?></select></label>
<div class="mx-two">
<label class="mx-f"><small>From</small><select class="mx-in mx-inp" name="origin"><?= $opts((array) $d['countries'], (int) $e->origin_id, 'Any country', $country) ?></select></label>
<label class="mx-f"><small>To</small><select class="mx-in mx-inp" name="destiny"><?= $opts((array) $d['countries'], (int) $e->destiny_id, 'Any country', $country) ?></select></label>
</div>
<label class="mx-f"><small>Starts</small><input class="mx-in" type="datetime-local" name="starts" required value="<?= h($val($e->starts_at)) ?>"></label>
<label class="mx-f"><small>Ends</small><input class="mx-in" type="datetime-local" name="ends" required value="<?= h($val($e->ends_at)) ?>"></label>
<label class="mx-f"><small>Code (optional, shown to customers)</small><input class="mx-in mono" name="code" maxlength="40" value="<?= h($e->code) ?>" autocapitalize="characters" autocomplete="off"></label>
<label class="mx-f"><small>More details (optional)</small><textarea class="mx-in" name="details" rows="2" maxlength="1000"><?= h($e->details) ?></textarea></label>
<div class="mx-f"><small id="n-cl">Colour</small><div class="mx-fseg n-cols" role="group" aria-labelledby="n-cl" data-mx-pick="#n-theme"><?php foreach ($d['themes'] as $k => $t): ?><button type="button" data-value="<?= h($k) ?>" data-a="<?= h($t[1]) ?>" data-b="<?= h($t[2]) ?>" data-ink="<?= h($t[3]) ?>" aria-pressed="<?= $e->theme === $k ? 'true' : 'false' ?>"<?= $e->theme === $k ? ' class="on"' : '' ?>><i style="background:linear-gradient(120deg,<?= h($t[1]) ?>,<?= h($t[2]) ?>)" aria-hidden="true"></i><?= h(preg_replace('/\s*\(.*$/', '', $t[0])) ?></button><?php endforeach; ?></div></div>
</section>
<?php if ($canTell): ?><section class="mx-card mx-tgs"><div class="mx-tg"><span class="mx-rm"><b>Tell customers</b><small>Opens the message next. Nothing is sent until you check it</small></span><button type="button" class="mx-sw" role="switch" aria-checked="false" aria-label="Tell customers" data-input="#n-tell"></button></div></section><?php endif; ?>
<p class="mx-note">New shipments start from the promotion price while it runs.<?php if ($d['standard'] > 0): ?> The preview uses the standard price, <?= h($money($d['standard'])) ?> per <?= h($unit) ?>. Route prices are cut the same way.<?php endif; ?></p>
<div class="mx-btns"><button type="submit" class="mx-btn" data-act="1"><?= $isNew ? 'Check and start' : 'Save and switch on' ?></button><button type="submit" class="mx-btn sec" data-act="0">Save draft</button></div>
</form>
<?php if (!$isNew): ?><div class="mx-btns"><button type="button" class="mx-btn bad" data-n-post="ajax/sl/promos_ajax.php" data-p-op="delete" data-p-id="<?= (int) $e->id ?>" data-n-ask="Delete this promotion? It is removed for good and customers stop seeing it." data-n-yes="Delete promotion"><i class="ic ic-sm i-trash" aria-hidden="true"></i>Delete promotion</button></div><?php endif; ?>
</main>
<?php
    sl_phoneSheet('promogo', $isNew ? 'Start this promotion?' : 'Save and switch it on?', '<div class="v2-shb"><section class="mx-card mx-kv" data-go-kv></section><p class="mx-note" data-go-note></p><div class="mx-btns"><button type="button" class="mx-btn" data-go-yes>' . ($isNew ? 'Start promotion' : 'Save promotion') . '</button><button type="button" class="mx-btn sec" data-sheet-close>Keep editing</button></div></div>');
    return;
endif;

$now = time();
$g = ['on' => [], 'nx' => [], 'en' => []];
foreach ($d['rows'] as $r) $g[$r->state === 'running' ? 'on' : (strtotime((string) $r->ends_at) <= $now ? 'en' : 'nx')][] = $r;
$when = fn($x) => date('j M, H:i', strtotime((string) $x));
$open = $g['on'] || !$g['nx'] ? 'on' : 'nx';
$tabs = ['on' => 'Running', 'nx' => 'Next', 'en' => 'Ended'];
$offer = fn($r) => preg_replace_callback('/' . preg_quote($sym, '/') . '([\d,]+\.\d\d)/', fn($m) => $money((float) str_replace(',', '', $m[1])), cdp_promoOffer($r, $unit, $sym)); // the site's own number format
?>
<?= sl_phoneTop('Promotions', count($g['on']) . ' running', ['back' => 'menu.php'], ($d['canEdit'] ? sl_phoneIcon('plus', 'New promotion', 'promos.php?new=1') : '') . na_more([['icon' => 'dollar', 'label' => 'Rate calculator', 'href' => sl_route('QuoteCalculator')]])) ?>
<main class="mx-body">
<div class="mx-seg" role="tablist" aria-label="Promotions" data-v2-tabs><?php foreach ($tabs as $k => $l): ?><button type="button" role="tab" id="n-t-<?= $k ?>" aria-controls="n-p-<?= $k ?>" aria-selected="<?= $k === $open ? 'true' : 'false' ?>"<?= $k === $open ? ' class="on"' : '' ?>><?= $l . ' ' . count($g[$k]) ?></button><?php endforeach; ?></div>
<?php foreach (['on', 'nx'] as $k): ?>
<div class="v2-rest n-stack" role="tabpanel" id="n-p-<?= $k ?>" aria-labelledby="n-t-<?= $k ?>"<?= $k === $open ? '' : ' hidden' ?>>
<?php if (!$g[$k]): ?><?= sl_phoneState('tag', $k === 'on' ? 'Nothing is running' : 'Nothing is planned', $k === 'on' ? 'A promotion cuts the price for a set time. Customers see it on their home page and in the calculator.' : 'Promotions with a later start, and drafts, wait here.') ?><?php endif; ?>
<?php foreach ($g[$k] as $r): $t = $d['themes'][$r->theme] ?? $d['themes']['sunset']; $off = $r->state === 'off'; ?>
<article class="n-stack">
<section class="v2-promo n-pv" style="--pa:<?= h($t[1]) ?>;--pb:<?= h($t[2]) ?>;--pi:<?= h($t[3]) ?>"><small><?= h($r->scope . ' · ' . ($k === 'on' ? 'ends ' . $when($r->ends_at) : ($off ? 'draft' : 'starts ' . $when($r->starts_at)))) ?></small><b><?= h($r->headline !== '' ? $r->headline : $r->title) ?></b>
<span class="pr"><b><?= h($offer($r)) ?></b></span><?php if ($r->example && $r->example[1] < $r->example[0]): ?><small>Standard price <s><?= h($money($r->example[0])) ?></s> now <?= h($money($r->example[1])) ?> per <?= h($unit) ?></small><?php endif; ?></section>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-check" aria-hidden="true"></i>State</span><b><?= $k === 'on' ? sl_pill('Running', 'delivered') : ($off ? sl_pill('Draft', 'plain') : sl_pill('Planned', 'transit')) ?></b></div><div><span><i class="ic ic-sm i-calendar" aria-hidden="true"></i>Dates</span><b><?= h($when($r->starts_at) . ' to ' . $when($r->ends_at)) ?></b></div><?php if ($r->code !== ''): ?><div><span><i class="ic ic-sm i-tag" aria-hidden="true"></i>Code</span><b class="mono"><?= h($r->code) ?></b></div><?php endif; ?></section>
<?php if ($d['canEdit']): ?><div class="mx-btns"><a class="mx-btn sec" href="promos.php?edit=<?= (int) $r->id ?>"><i class="ic ic-sm i-edit" aria-hidden="true"></i>Edit</a>
<?php if ($canTell && !$off): ?><a class="mx-btn sec" href="<?= h($tell($r)) ?>"><i class="ic ic-sm i-send" aria-hidden="true"></i>Tell customers</a><?php endif; ?>
<?php if ($off): ?><button type="button" class="mx-btn" data-n-post="ajax/sl/promos_ajax.php" data-p-op="toggle" data-p-id="<?= (int) $r->id ?>" data-p-active="1" data-n-soft data-n-ask="Switch this promotion on? Customers see it from <?= h($when(max($now, strtotime((string) $r->starts_at)) === $now ? date('Y-m-d H:i:s') : $r->starts_at)) ?>." data-n-yes="Switch it on">Switch on</button>
<?php else: ?><button type="button" class="mx-btn bad" data-n-post="ajax/sl/promos_ajax.php" data-p-op="toggle" data-p-id="<?= (int) $r->id ?>" data-p-active="0" data-n-ask="<?= $k === 'on' ? 'End this promotion now? Customers stop seeing it and prices go back to normal at once.' : 'Hold this promotion back? It will not start until you switch it on again.' ?>" data-n-yes="<?= $k === 'on' ? 'End it now' : 'Hold it back' ?>"><?= $k === 'on' ? 'End it now' : 'Hold it back' ?></button><?php endif; ?></div><?php endif; ?>
</article>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
<div class="v2-rest n-stack" role="tabpanel" id="n-p-en" aria-labelledby="n-t-en" hidden>
<?php if (!$g['en']): ?><?= sl_phoneState('tag', 'Nothing has ended yet', 'Promotions move here after their last day.') ?><?php else: ?>
<section class="mx-card mx-list"><?php foreach ($g['en'] as $r): ?><?= sl_mxRow('tag', $r->headline !== '' ? $r->headline : $r->title, $offer($r) . ' · ' . date('j M', strtotime((string) $r->starts_at)) . ' to ' . date('j M Y', strtotime((string) $r->ends_at)), '<i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>', $d['canEdit'] ? 'promos.php?edit=' . (int) $r->id : '') ?><?php endforeach; ?></section><?php endif; ?>
</div>
<?php if ($d['canEdit']): ?><div class="mx-btns"><a class="mx-btn" href="promos.php?new=1"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New promotion</a></div><?php endif; ?>
</main>
