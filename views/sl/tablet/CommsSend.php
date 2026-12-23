<?php
/**
 * T-Send (comms_send.php): who gets it, the words, and how it looks to them. dataJs/sl/phone/na_send.js runs this form as on the phone
 * (reach, preview_person, search, send, test, campaign_submit on ajax/comms/send_ajax.php); care.js turns the groups into rows.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
include __DIR__ . '/_care.php';
$slPhone['scripts'][] = 'dataJs/sl/phone/na_send.js';
$camp = !empty($d['canCampaign']);
$chL = ['whatsapp' => ['whatsapp', 'WhatsApp'], 'sms' => ['sms', 'SMS'], 'email' => ['mail', 'Email']];
$ch = isset($chL[$d['channel'] ?? '']) ? $d['channel'] : 'whatsapp';
$group = $camp && $d['mode'] === 'campaign' ? (($d['audience']['base'] ?? '') === 'consolidation' ? 'c:' . $d['audience']['consolidation'] : (string) ($d['audience']['base'] ?? 'all')) : '';
$start = [];
if ($camp) foreach (array_slice($d['campaigns'] ?? [], 0, 15) as $c) {
    $g = cdp_cmpGet((int) $c['id']);
    $txt = [];
    foreach (['whatsapp', 'sms'] as $k) if (trim((string) ($g['bodies'][$k]['body'] ?? '')) !== '') $txt[$k] = (string) $g['bodies'][$k]['body'];
    if ($txt) $start[] = ['id' => (int) $c['id'], 'name' => (string) $c['name'], 'bodies' => $txt];
}
$tags = array_map(fn($t) => trim((string) $t, '{}'), array_slice(array_keys((array) ($d['tags'] ?? [])), 0, 12));
$size = function (array $a): ?int {
    try { [$w, $b] = cdp_cmpAudienceSql(cdp_cmpAudience($a + ['customers' => 1])); return (int) cdp_opsVal("SELECT COUNT(*) FROM cdb_users u WHERE $w", $b); } catch (Throwable $e) { return null; }
};
$groups = [];
if ($camp && $d['ready']) {
    foreach ($d['presets'] as $p) $groups[] = [$p['k'], $p['label'], '', $size(['base' => $p['k']])];
    $sea = sl_moduleEnabled('sea');
    foreach (array_slice(array_filter((array) $d['consolidations'], fn($c) => $sea || strpos((string) $c['k'], 'sea:') !== 0), 0, 12) as $c) $groups[] = ['c:' . $c['k'], 'Parcels in ' . preg_replace('/ · (air|sea)$/', '', $c['label']), (strpos($c['k'], 'sea:') === 0 ? 'Sea' : 'Air') . ($c['date'] ? ', ' . sl_date($c['date'], 'j M') : ''), $size(['base' => 'consolidation', 'consolidation' => $c['k']])];
}
$more = [];
foreach ([['inbox', 'Outbox', (string) $d['outboxUrl']], ['bell', 'App message', sl_route('Broadcast')], ['mail', 'Email designs', sl_route('EmailBuilder')], ['clock', 'Message history', sl_route('CommsCustomers')]] as [$i, $l, $u]) if ($u = ca_open($u)) $more[] = ['icon' => $i, 'label' => $l, 'href' => $u];
$more[] = ['icon' => 'ext', 'label' => 'Open the full page', 'sub' => 'The computer version', 'href' => sl_url(['view' => 'web'])];
sl_phoneSheet('more', 'More', implode('', array_map('sl_phoneSheetRow', $more)));
$co = (string) ($core->site_name ?? '');
$money = !empty($d['rates']['available']) && cdp_financeEnabled();
?>
<?= sl_tabletTop('Send a message', '', sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . ($camp && ($u = ca_open(sl_route('Campaigns'))) ? '<a class="tbtn" href="' . h($u) . '"><i class="ic i-users" aria-hidden="true"></i>Campaigns<em class="ca-em">' . count($d['campaigns'] ?? []) . '</em></a>' : '')) ?>
<main class="tc fit"><?php if (empty($d['ready'])): ?><section class="pn"><?= ca_none('alert', 'Messages are not set up here yet') ?></section></main><?php return; endif; ?>
<form id="na-send" class="ca-snd" action="ajax/comms/send_ajax.php" method="post" autocomplete="off" data-channel="<?= h($ch) ?>" data-approve="<?= !empty($d['selfApprove']) ? '' : '1' ?>">
<section class="pn tl ca-who" aria-label="Who gets it"><div class="ph in"><h2>Who gets it</h2><span class="ca-to push" data-ns-reach>Nobody yet</span></div>
<select data-ns-to hidden aria-hidden="true"><option value="">People I pick</option><?php foreach ($groups as [$k, $l]): ?><option value="<?= h($k) ?>"<?= $k === $group ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
<div class="rows" style="padding-top:0"><button type="button" class="lr<?= $group === '' ? ' on' : '' ?>" data-ca-to="" aria-pressed="<?= $group === '' ? 'true' : 'false' ?>"><span class="gi"><i class="ic i-user" aria-hidden="true"></i></span><span class="tx"><b>People I pick</b><small>Find or type them</small></span></button>
<div data-ns-people class="ca-pk"><div class="chips ca-wr" data-ns-chips></div><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" data-ns-q placeholder="Name, phone or locker" aria-label="Find a customer"></label><div class="ca-sug" data-ns-sug></div><label class="fld">Or type numbers and emails<input name="list" value="<?= h($d['list'] ?? '') ?>" placeholder="With a comma between them"></label></div>
<?php foreach ($groups as [$k, $l, $s, $n]): ?><button type="button" class="lr<?= $k === $group ? ' on' : '' ?>" data-ca-to="<?= h($k) ?>" aria-pressed="<?= $k === $group ? 'true' : 'false' ?>"><span class="tx"><b><?= h($l) ?></b><?php if ($s): ?><small><?= h($s) ?></small><?php endif; ?></span><span class="rt"><b><?= $n === null ? '' : sl_num($n) ?></b></span></button><?php endforeach; ?></div></section>
<section class="pn scr ca-wrt" aria-label="Message"><div class="ph in"><h2>Message</h2></div><div class="ca-sd ca-grow">
<div class="chips" role="group" aria-label="Send by"><?php foreach ($chL as $k => [$i, $l]): ?><button type="button" data-ns-ch="<?= $k ?>" aria-pressed="<?= $k === $ch ? 'true' : 'false' ?>"<?= $k === $ch ? ' class="on"' : '' ?>><i class="ic ic-sm i-<?= $i ?>" aria-hidden="true"></i><?= $l ?></button><?php endforeach; ?></div>
<div class="note bad" data-ns-health hidden><i class="ic i-alert" aria-hidden="true"></i><span></span></div>
<?php if ($camp): ?><label class="fld" data-ns-name hidden>Name of this campaign<input name="name" maxlength="160" placeholder="Only your team sees it"></label><?php endif; ?>
<?php if ($start): ?><label class="fld">Start from<select data-ns-start><option value="">My own words</option><?php foreach ($start as $i => $x): ?><option value="<?= $i ?>"><?= h($x['name']) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<label class="fld" data-ns-subject hidden>Subject<input name="subject" maxlength="190"></label>
<label class="fld ca-txt">Text<textarea name="message" maxlength="4000" data-na-body placeholder="Write the message"></textarea></label>
<?php if ($tags): ?><div class="chips ca-wr" role="group" aria-label="Filled in for each customer"><?php foreach ($tags as $t): ?><button type="button" data-ca-ins="{<?= h($t) ?>}"><i class="ic ic-sm i-plus" aria-hidden="true"></i><?= h(['pay_url' => 'Payment link', 'prefs_url' => 'Choices link', 'company_phone' => 'Our phone'][$t] ?? ucfirst(str_replace('_', ' ', $t))) ?></button><?php endforeach; ?></div><?php endif; ?></div></section>
<div class="col ca-out"><section class="pn ca-ph" aria-label="Preview"><div class="ca-dev"><div class="ca-dh"><span class="av"><?= h(sl_initials($co)) ?></span><b><?= h($co) ?></b></div><div class="ca-db"><p data-ns-pv>Your message shows here.</p><small data-ns-for>Preview</small></div></div></section>
<section class="pn pad ca-sum" aria-label="Send"><?php if ($money): ?><div class="rowx"><span class="ca-to">Cost</span><b class="push" data-ns-cost><?= h($d['rates']['currency']) ?> 0.00</b></div><?php endif; ?><div class="rowx"><span class="ca-to">Goes out</span><b class="push" data-ns-when>Now</b><button type="button" class="mx-ib" data-sheet="ns-when" aria-haspopup="dialog" aria-label="Pick a time"><i class="ic i-calendar" aria-hidden="true"></i></button></div><p class="ca-to" data-ns-skip hidden></p>
<button class="tbtn wide" type="button" data-ns-test>Send a test to me</button><button class="tbtn red wide" type="submit" data-ns-go>Send</button></section></div></form></main>
<?php sl_phoneSheet('ns-when', 'When to send it', '<div class="v2-shb"><label class="fld">Date and time<input type="datetime-local" id="ns-at" min="' . h(date('Y-m-d\TH:i')) . '"></label><button type="button" class="tbtn pri wide" id="ns-later">Use this time</button><button type="button" class="tbtn wide" id="ns-now">Send it now instead</button></div>'); ?>
<script type="application/json" id="na-send-data"><?= json_encode(['pre' => $d['pre'], 'health' => array_map(fn($x) => ['ok' => (bool) $x['ok'], 'state' => (string) $x['state']], (array) $d['health']), 'rates' => $d['rates'], 'why' => $d['reasons'], 'start' => $start, 'outbox' => $d['outboxUrl'], 'campaign' => sl_route('Campaigns'), 'max' => (int) $d['directMax']], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
