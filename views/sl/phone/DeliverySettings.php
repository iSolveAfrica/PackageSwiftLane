<?php
/**
 * Delivery settings on a phone (delivery_settings.php): requests on or off, how a delivery is priced, the rates, the Google
 * keys and which statuses count as ready. Same endpoint and field names as the web page (ajax/sl/delivery_settings_ajax.php,
 * op config); it writes the whole configuration, so every field is sent. Keys are never printed: an empty field keeps the
 * saved one. The zones have their own screen, delivery_zones.php (same permission), with the drawing tools.
 */
include __DIR__ . '/_ds.php';
require __DIR__ . '/_r4.php';
echo sl_phoneTop('Delivery settings', 'Prices, maps and rules', ['back' => r4_back($user)], sl_deskMore(array_merge(ds_links('', $user), [['icon' => 'message', 'label' => 'Message logs', 'sub' => 'What customers were sent', 'href' => sl_route('MessageLogs')], ['icon' => 'monitor', 'label' => 'Open the full page', 'sub' => 'The computer layout', 'href' => sl_url(['view' => 'web'])]])));
if (!$d['ready']): ?>
<main class="mx-body"><?= sl_mxEmpty('truck', 'Deliveries are not set up yet', 'The database needs an upgrade first. Ask your administrator.', 'Back', r4_back($user)) ?></main>
<?php return; endif;
$c = $d['config'];
$admin = sl_userIs('admin') || sl_userIs('superadmin');
$money = fn($k) => number_format($c[$k . '_cents'] / 100, 2, '.', '');
$modes = ['zone' => ['By zone', 'The price of the zone the customer is in.'], 'direct' => ['The office sets it', 'You price each request. The customer approves it first.'], 'kilometre' => ['By distance', 'Base fee plus each road kilometre.'], 'package' => ['By parcel', 'Base fee plus each parcel.']];
$envB = (bool) getenv('CDP_GOOGLE_MAPS_BROWSER_KEY');
$envS = (bool) getenv('CDP_GOOGLE_MAPS_SERVER_KEY');
$rate = 'inputmode="decimal" pattern="\d{1,6}(\.\d{1,2})?" title="An amount such as 12.50" required';
$never = [7, 8, 12, 15, 16, 21]; // the endpoint refuses these: on the way, handed over, failed or cancelled
$names = [];
foreach (sl_rows('SELECT id, mod_style FROM cdb_styles ORDER BY id') as $s) if (!in_array((int) $s->id, $never, true)) $names[(int) $s->id] = str_replace('_', ' ', (string) $s->mod_style);
$ready = array_map('intval', (array) $c['ready_statuses']);
$gone = count(array_diff($ready, array_keys($names)));
$ready = array_values(array_intersect($ready, array_keys($names)));
$branches = [];
foreach (sl_rows('SELECT id, name_branch FROM cdb_branchoffices ORDER BY name_branch LIMIT 200') as $b) $branches[(int) $b->id] = (string) $b->name_branch;
foreach ((array) $c['origins'] as $id => $p) $branches += [(int) $id => 'Branch ' . (int) $id];
$on = count(array_filter($d['zones'], fn($z) => (int) $z->active));
$place = 'pattern="[A-Za-z0-9_\-]{5,255}" title="Letters, numbers, - and _ only" autocapitalize="none" spellcheck="false"';
?>
<form class="r4-form" data-sl-form action="ajax/sl/delivery_settings_ajax.php" method="post" autocomplete="off">
<input type="hidden" name="op" value="config">
<main class="mx-body ndp" id="sl-main" tabindex="-1">
<?php include __DIR__ . '/_discard.php'; ?>
<?= r4_err() ?>
<section class="mx-card mx-tgs"><?= r4_switch('enabled', 'Customers can ask for a delivery', 'Also puts the request link in ready messages. Needs both Google keys and the warehouse place.', !empty($c['enabled'])) ?><?= r4_switch('direct_fallback', 'Price it by hand outside every zone', 'Off: a customer outside every zone is refused.', !empty($c['direct_fallback'])) ?></section>
<?= sl_mxSec('How a delivery is priced') ?>
<?php if (!$admin): ?><p class="mx-note">Only an administrator can change this.</p><?php endif; ?>
<fieldset class="nd-opts" style="border:0;margin:0;padding:0;min-width:0" aria-label="How a delivery is priced"<?= $admin ? '' : ' disabled' ?>><?php foreach ($modes as $k => [$l, $s]): $is = $c['default_mode'] === $k; ?><label class="nd-opt<?= $is ? ' on' : '' ?>"><input type="radio" name="mode" value="<?= $k ?>"<?= $is ? ' checked' : '' ?>><i class="nd-rad" aria-hidden="true"></i><span class="mx-rm"><b><?= h($l) ?></b><small><?= h($s) ?></small></span></label><?php endforeach; ?></fieldset>
<section class="mx-card mx-list"><?= sl_mxRow('pin', 'Delivery zones', $d['zones'] ? $on . ' in use of ' . count($d['zones']) . '. Draw, price and change them' : 'None yet. Add one so customers get a price', ds_ch(), 'delivery_zones.php') ?></section>
<?= sl_mxSec('Rates in ' . $c['currency']) ?>
<section class="mx-card mx-form">
<div class="mx-two"><?= r4_input('base', 'Base fee per trip', $money('base'), $rate) ?><?= r4_input('minimum', 'Lowest fee per trip', $money('minimum'), $rate) ?></div>
<div class="mx-two"><?= r4_input('per_km', 'Each road kilometre', $money('per_km'), $rate) ?><?= r4_input('per_package', 'Each parcel', $money('per_package'), $rate) ?></div>
<p class="mx-note">Price = base fee + the zone, kilometre or parcel fee, never below the lowest fee. A price a customer already approved does not change.</p>
</section>
<?= sl_mxSec('Limits') ?>
<section class="mx-card mx-form">
<div class="mx-two"><?= r4_input('quote_hours', 'A price is held for (hours)', (string) (int) ($c['quote_hours'] ?? 72), 'type="number" inputmode="numeric" min="1" max="720" required') ?><?= r4_input('max_km', 'Farthest delivery (km)', (string) $c['max_km'], 'type="number" inputmode="decimal" min="1" max="5000" step="0.01" required') ?></div>
<?= r4_input('rider_pct', 'Rider share of the fee (%)', (string) $c['rider_pct'], 'type="number" inputmode="decimal" min="0" max="100" step="0.01" required') ?>
<div class="mx-two"><?= r4_input('currency', 'Currency code', (string) $c['currency'], 'maxlength="3" pattern="[A-Za-z]{3}" title="Three letters, such as GHS" autocapitalize="characters" required') ?><?= r4_input('country', 'Country code', (string) $c['country'], 'maxlength="2" pattern="[A-Za-z]{2}" title="Two letters, such as GH" autocapitalize="characters" required') ?></div>
</section>
<?= sl_mxSec('When a parcel is ready') ?>
<section class="mx-card mx-form"><p class="mx-note">A customer can ask for a delivery when the parcel has one of these statuses. Statuses named "Ready for" or "Ready at" always count.</p>
<div class="mx-chips" role="group" aria-label="Ready statuses" data-mx-pick="#r4-ready" data-mx-multi><?php foreach ($names as $id => $n): $is = in_array($id, $ready, true); ?><button type="button" data-value="<?= $id ?>" class="<?= $is ? 'on' : '' ?>" aria-pressed="<?= $is ? 'true' : 'false' ?>"><?= h($n) ?></button><?php endforeach; ?></div>
<input type="hidden" name="ready_statuses" id="r4-ready" value="<?= h(implode(',', $ready)) ?>">
<?php if ($gone): ?><p class="mx-note"><?= $gone === 1 ? 'One saved status no longer exists. It is' : $gone . ' saved statuses no longer exist. They are' ?> left out when you save.</p><?php endif; ?></section>
<?= sl_mxSec('Google Maps', 'Map settings', sl_route('MapsSettings')) ?>
<section class="mx-card mx-form">
<label class="mx-f"><small>Browser key · <?= $envB ? 'set by the server' : ($c['browser_key'] ? 'saved' : 'not set') ?></small><input class="mx-in" type="password" name="browser_key" value="" autocomplete="new-password" placeholder="Leave empty to keep it"><span class="mx-fh">Limit it to this website.</span></label>
<label class="mx-f"><small>Server key · <?= $envS ? 'set by the server' : ($c['server_key'] ? 'saved' : 'not set') ?></small><input class="mx-in" type="password" name="server_key" value="" autocomplete="new-password" placeholder="Leave empty to keep it"><span class="mx-fh">Never sent to customers. Limit it to your server.</span></label>
<?= r4_input('origin_place_id', 'Warehouse place ID', (string) $c['origin_place_id'], $place, 'The Google place every trip starts from. It begins with ChIJ.') ?>
<a class="mx-lnk" style="display:inline-flex;align-items:center" href="https://developers.google.com/maps/documentation/javascript/examples/places-placeid-finder" target="_blank" rel="noopener">Find the place ID on Google Maps</a>
</section>
<?php if ($branches): ?><details class="mx-grp"><summary><span>Another start per branch</span><small><?= count((array) $c['origins']) ?></small><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><section class="mx-card mx-form"><p class="mx-note">Only for a branch that sends its riders from its own place. Empty: the warehouse above.</p><?php foreach ($branches as $id => $n): ?><label class="mx-f"><small><?= h($n) ?></small><input class="mx-in" data-r4-org="<?= (int) $id ?>" value="<?= h((string) (((array) $c['origins'])[$id] ?? '')) ?>" autocomplete="off" placeholder="Google place ID" <?= $place ?>></label><?php endforeach; ?></section></details><?php endif; ?>
<input type="hidden" name="origins" id="r4-origins" value="<?= h(json_encode((object) $c['origins'])) ?>">
</main>
<div class="mx-foot"><div class="r4-foot"><button class="mx-btn" type="submit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save delivery settings</button></div></div>
</form>
