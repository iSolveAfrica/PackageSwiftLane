<?php
/**
 * T-AddCustomer: add a customer, or a recipient with ?type=recipient. The fields, endpoints and the code by e-mail are those of the
 * phone screen (views/sl/phone/_addcust_save.php, _addcust_places.php).
 */
require_once __DIR__ . '/_freight.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/tablet/freight.js';
$isR = $d['type'] === 'recipient';
$places = ['' => 'Choose']; foreach ($d['countries'] as $c) $places[(int) $c->id] = (string) $c->name;
$k = $isR ? '' : '[0]';
$where = '<div class="ft-two">' . sl_ftPick('Country', 'country' . $k, $places, '', 'required data-sl-address-country') . sl_ftField($isR ? 'Post or GPS code' : 'Post or GPS code', 'postal' . $k, '', 'autocomplete="postal-code"') . '</div>'
    . sl_ftField('Address', 'address' . $k, '', 'required data-sl-address autocomplete="street-address" placeholder="House, street, what is near it"')
    . '<div class="ft-two">' . sl_ftPick('Region', 'state' . $k, ['' => 'Choose a country first'], '', 'data-g-state disabled') . sl_ftPick('City', 'city' . $k, ['' => 'Choose a region first'], '', 'data-g-city disabled') . '</div>';
$seg = $d['canRecip'] || $isR ? '<div class="ft-seg"><a class="' . ($isR ? '' : 'on') . '"' . ($isR ? '' : ' aria-current="true"') . ' href="' . h(sl_url(['type' => null])) . '">Customer</a><a class="' . ($isR ? 'on' : '') . '"' . ($isR ? ' aria-current="true"' : '') . ' href="' . h(sl_url(['type' => 'recipient'])) . '">Recipient</a></div>' : '';
$site = trim((string) ($core->site_name ?? '')) ?: 'Swift Lane';
$fid = $isR ? 'ac-recip' : 'ac-form';
?>
<?= sl_ftCss() . sl_tabletTop($isR ? 'Add recipient' : 'Add customer', '', '<button type="reset" class="tbtn" form="' . $fid . '">Clear</button><button type="submit" class="tbtn red" form="' . $fid . '"' . ($isR ? '' : ' id="ac-save"') . '><i class="ic i-check" aria-hidden="true"></i>' . ($isR ? 'Add recipient' : 'Add customer') . '</button>', sl_route($isR ? 'Recipients' : 'Customers')) ?>
<main class="tc fit"><div class="ft-add">
<section class="pn scr" aria-label="Details"><?php if (!$isR): ?><form id="ac-form" class="ft-form ft-pad" autocomplete="off" novalidate data-ft-card><?php include CDP_ROOT . '/views/sl/phone/_discard.php'; ?><input type="hidden" name="total_address" value="1"><?= $seg ?>
<div class="ft-two"><?= sl_ftField('First name', 'fname', '', 'required autocomplete="given-name"') . sl_ftField('Last name', 'lname', '', 'required autocomplete="family-name"') . sl_ftField('Phone and WhatsApp', 'phone', '', 'required inputmode="tel" autocomplete="tel" placeholder="+233 "', 'tel') . sl_ftField('Email', 'email', '', 'required inputmode="email" autocomplete="email"', 'email') . sl_ftField('Username', 'username', '', 'required minlength="4" pattern="[A-Za-z0-9]+" autocapitalize="none" autocomplete="off" title="At least 4 letters or digits"') ?>
<div class="ft-pw"><?= sl_ftField('Password', 'password', '', 'id="ac-pw" required minlength="8" autocomplete="new-password"') ?><button type="button" class="mx-ib" id="ac-gen" aria-label="Make a password"><i class="ic i-refresh" aria-hidden="true"></i></button></div></div>
<?= $where ?>
<div class="ft-two"><?= sl_ftPick('ID', 'document_type', ['' => 'None', 'PSP' => 'Passport', 'ECW' => 'National ID card', 'DNI' => 'Other ID']) . sl_ftField('ID number', 'document_number', '', 'autocomplete="off"') . sl_ftPick('Gender', 'gender', ['' => 'Not said', 'Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other']) ?></div>
<label class="fld"><span>Note for staff</span><textarea name="notes" rows="3"></textarea></label>
<div class="ft-tgs" style="padding:0"><div class="mx-tg"><span class="mx-rm"><b>Offers and news by email</b></span><button type="button" class="mx-sw" role="switch" aria-checked="false" aria-label="Offers and news by email" data-input="#ac-news"></button><input type="hidden" name="newsletter" id="ac-news" value="0"></div></div></form>
<?php else: ?><form id="ac-recip" class="ft-form ft-pad" data-sl-form action="ajax/sl/recipient_ajax.php" method="post" data-ft-card><?php include CDP_ROOT . '/views/sl/phone/_discard.php'; ?><input type="hidden" name="op" value="save"><?= $seg ?>
<?php $own = [(int) $_SESSION['userid'] => 'Me']; foreach ($d['customers'] as $c) $own[(int) $c->id] = trim($c->fname . ' ' . $c->lname) . ($c->locker ? ' · ' . $c->locker : ''); echo sl_ftPick('Belongs to', 'sender_id', $own, (string) ($d['owner'] ?: '')); ?>
<div class="ft-two"><?= sl_ftField('First name', 'fname', '', 'required') . sl_ftField('Last name', 'lname') . sl_ftField('Phone', 'phone', '', 'required inputmode="tel"', 'tel') . sl_ftField('Email', 'email', '', 'inputmode="email" placeholder="Optional"', 'email') ?></div><?= $where ?></form><?php endif; ?></section>
<div class="ft-side"><section class="hero ft-id-card" aria-label="Card"><div class="rowx"><span class="ft-lg"><i class="ic i-plane" aria-hidden="true"></i></span><b><?= h($site) ?></b><small class="push"><?= $isR ? 'Recipient' : 'Customer' ?></small></div>
<?php if (!$isR): ?><div><small>Locker</small><h2><?= h($d['lockerHint'] === 'Next free number, on save' ? 'Given on save' : $d['lockerHint']) ?></h2></div><?php endif; ?>
<div style="margin-top:auto"><b class="ft-nm" data-ft-name data-empty="<?= $isR ? 'New recipient' : 'New customer' ?>"><?= $isR ? 'New recipient' : 'New customer' ?></b><small data-ft-line data-empty="<?= h($isR ? '' : $d['agency']) ?>"><?= h($isR ? '' : $d['agency']) ?></small></div></section>
<?php if (!$isR): ?><section class="pn pad" id="ac-otp" hidden aria-label="Email code"><div class="ph"><h2>Email code</h2></div><span class="ft-mu">Sent to <b id="ac-otp-mail" style="color:var(--ink)"></b></span><label class="fld"><span>Code</span><input id="ac-otp-code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="6 digits"></label><small class="ft-mu" id="ac-otp-msg" aria-live="polite"></small><button class="tbtn pri wide" type="button" id="ac-otp-ok">Check the code</button><div class="rowx"><button class="tbtn wide" type="button" id="ac-otp-resend">Send again</button><button class="tbtn bad wide" type="button" id="ac-otp-cancel">Discard</button></div></section>
<section class="pn pad"><div class="kv c1"><div><small>Branch</small><b><?= h($d['agency']) ?></b></div><div><small>Email check</small><b><?= $d['otp'] ? 'A code goes to the customer after saving' : 'Switched off' ?></b></div></div></section><?php endif; ?></div>
</div></main>
<?php if (!$isR) include CDP_ROOT . '/views/sl/phone/_addcust_save.php'; ?>
<?php include CDP_ROOT . '/views/sl/phone/_addcust_places.php'; ?>
