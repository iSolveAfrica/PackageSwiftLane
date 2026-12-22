<?php
/**
 * API keys on a phone (api_access.php): the signed-in person's own keys. Same $d and endpoint as the web page
 * (ajax/sl/api_tokens_ajax.php, op create and revoke). A new key is shown once, in the sheet right after it is made; the
 * page only ever knows the masked form.
 */
require __DIR__ . '/_r4.php';
$ajax = 'ajax/sl/api_tokens_ajax.php';
$base = $d['base'];
$full = $d['keyCount'] >= $d['max'];
$tone = ['ok' => 'delivered', 'warn' => 'onway', 'bad' => 'overdue'];
$code = [
    'curl' => ['cURL', "# Track a parcel\ncurl $base/tracking/YOUR-NUMBER \\\n  -H \"Authorization: Bearer \$SWIFTLANE_KEY\"\n\n# Tell us a parcel is coming\ncurl -X POST $base/pre-alerts \\\n  -H \"Authorization: Bearer \$SWIFTLANE_KEY\" \\\n  -d '{\"carrier\":\"ups\",\"tracking\":\"CARRIER-NUMBER\"}'"],
    'js' => ['JavaScript', "const res = await fetch(\"$base/shipments?status=in_transit\", {\n  headers: { Authorization: `Bearer \${key}` }\n});\nconst { data, meta } = await res.json();"],
    'php' => ['PHP', "\$ch = curl_init(\"$base/packages\");\ncurl_setopt(\$ch, CURLOPT_RETURNTRANSFER, true);\ncurl_setopt(\$ch, CURLOPT_HTTPHEADER, [\"Authorization: Bearer \$key\"]);\n\$packages = json_decode(curl_exec(\$ch), true);"],
];
$lang = isset($code[$d['lang']]) ? $d['lang'] : 'curl';
$eps = [['POST', '/auth/login', 'Sign in and get a token. With one-time codes on, the first answer is 401 otp_required with otp_challenge_id: call again with it and otp_code', 'public'], ['GET', '/auth/me', 'Your profile and permissions', 'me'], ['GET', '/tracking/{number}', 'Track any parcel', 'tracking:read'], ['GET', '/shipments', 'Your shipments, with filters', 'shipments:read'], ['POST', '/pre-alerts', 'Tell us a parcel is coming', 'prealerts:write'], ['GET', '/packages', 'Your registered packages', 'packages:read'], ['POST', '/pickups', 'Book a pickup', 'pickups:write'], ['GET', '/payments', 'Bills and receipts', 'payments:read'], ['PATCH', '/notifications/settings', 'Choose e-mail, SMS or WhatsApp', 'me']];
$more = [['icon' => 'book', 'label' => 'API reference', 'sub' => 'OpenAPI file for developers', 'href' => 'api/v1/docs/openapi.yaml', 'attrs' => 'download']];
if ($user->cdp_hasPermission(['view_api_logs', 'manage_api_settings'])) $more[] = ['icon' => 'activity', 'label' => 'API monitoring', 'sub' => 'Every key and call', 'href' => sl_route('ApiMonitor')];
?>
<?= sl_phoneTop('API keys', '', ['back' => r4_back($user)], sl_phSetMore('Open the full page', '', $more)) ?>
<main class="mx-body ndp">
<section class="mx-k c2"><?= sl_mxKpi('key', 'Active keys', $d['keyCount'] . ' of ' . $d['max'], $full ? 'the most you can have' : 'yours only') ?><?= sl_mxKpi('activity', 'This month', sl_num($d['month']) . ((int) $d['month'] === 1 ? ' call' : ' calls'), 'busiest minute today: ' . sl_num($d['peak'])) ?></section>
<div class="mx-btns"><button type="button" class="mx-btn" data-sheet="key-new" aria-haspopup="dialog"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Make a key</button></div>
<?= sl_mxSec('Your keys') ?>
<?php if ($d['keys']): ?><section class="mx-card mx-list ph-wrap r4-wrap"><?php foreach ($d['keys'] as $k): ?>
<button type="button" class="mx-row" aria-haspopup="dialog" data-r4-acts-from="ak-<?= (int) $k['id'] ?>" data-r4-info="<?= h(json_encode(['title' => $k['name'], 'rows' => [['State', $k['state']], ['Key', $k['mask']], ['Last used', $k['used']], ['Expires', $k['expires']], ['Calls since it was made', preg_replace('/ calls$/', '', $k['calls'])]]], JSON_UNESCAPED_UNICODE)) ?>"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($k['name']) ?></b><small>Last used <?= h($k['used']) ?> · ends <?= h($k['expires']) ?></small></span><span class="mx-rr"><?= sl_pill($k['state'], $tone[$k['cls']] ?? '') ?></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<template id="ak-<?= (int) $k['id'] ?>"><?php if ($k['active']): ?><button type="button" class="mx-btn bad" data-r4-title="Revoke <?= h($k['name']) ?>?" data-r4-ask="Every shop or app that uses this key stops working at once. A revoked key cannot be used again." data-r4-yes="Revoke key" data-r4-post="<?= $ajax ?>" data-p-op="revoke" data-p-id="<?= (int) $k['id'] ?>">Revoke key</button><?php endif; ?></template>
<?php endforeach; ?></section>
<?php else: ?><section class="mx-card"><?= sl_mxEmpty('key', 'No keys yet', 'Make one to connect your shop or app.') ?></section><?php endif; ?>
<?= sl_mxSec('Quick start') ?>
<div class="mx-seg" role="tablist" aria-label="Language" data-v2-tabs><?php foreach ($code as $k => [$l]): ?><button type="button" role="tab" id="r4-t-<?= $k ?>" aria-controls="r4-c-<?= $k ?>" aria-selected="<?= $k === $lang ? 'true' : 'false' ?>" class="<?= $k === $lang ? 'on' : '' ?>"><?= h($l) ?></button><?php endforeach; ?></div>
<?php foreach ($code as $k => [$l, $t]): ?><div role="tabpanel" id="r4-c-<?= $k ?>" aria-labelledby="r4-t-<?= $k ?>" class="v2-rest"<?= $k === $lang ? '' : ' hidden' ?>><pre class="r4-code"><?= h($t) ?></pre><button type="button" class="mx-btn sec" data-sl-copy="<?= h($t) ?>"><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy the example</button></div><?php endforeach; ?>
<p class="mx-note">Answers are JSON: data, meta for the pages, and error when something is wrong.</p>
<?= sl_mxSec('What a key can do') ?>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Search what a key can do" placeholder="Search, for example pickups" data-v2-filter="#r4-eps" data-v2-none="#r4-noep"></label></div>
<section class="mx-card mx-list ph-wrap r4-wrap" id="r4-eps"><?php foreach ($eps as [$m, $p, $t, $s]): ?><div class="mx-row" data-v2-item="<?= h($s) ?>"><span class="r4-m <?= strtolower($m) ?>"><?= $m ?></span><span class="mx-rm r4-full"><b><?= h($t) ?></b><small class="mono"><?= h($p . ' · ' . $s) ?></small></span></div><?php endforeach; ?></section>
<p class="mx-note" id="r4-noep" hidden>Nothing matches that search.</p>
</main>
<?php
sl_phoneSheet('key-new', 'Make a key', '<form id="r4-newkey" class="v2-shb ndp" action="' . $ajax . '" method="post" autocomplete="off"><input type="hidden" name="op" value="create">' . r4_err()
    . '<label class="mx-f"><small>What is it for?</small><input class="mx-in" name="name" maxlength="100" placeholder="For example: online shop" required></label><label class="mx-f"><small>It works for</small><select class="mx-in" name="days"><option value="30">30 days</option><option value="90" selected>90 days</option><option value="365">1 year</option></select></label>'
    . '<p class="mx-note">The key acts as you, with your permissions.' . ($full ? ' You already have ' . (int) $d['max'] . ' keys: making another one ends the oldest.' : '') . '</p><div class="mx-btns"><button type="submit" class="mx-btn">Make the key</button></div></form>');
sl_phoneSheet('key-made', 'Your new key', '<div class="v2-shb"><div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Copy it now. It is shown only this once.</span></div><p class="r4-key" data-r4-raw tabindex="0" aria-label="The new key"></p><p class="mx-note">Works until <b data-r4-exp></b>.</p><div class="mx-btns"><button type="button" class="mx-btn" data-r4-copy><i class="ic ic-sm i-copy" aria-hidden="true"></i>Copy the key</button><button type="button" class="mx-btn sec" data-sheet-close>I have saved it</button></div></div>');
sl_phoneSheet('info', 'Key', '<div class="v2-shb"><section class="mx-kv" style="padding:0" data-r4-kv></section><div class="mx-btns" data-r4-acts></div></div>');
r4_askSheet();
