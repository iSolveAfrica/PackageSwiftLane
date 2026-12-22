<?php
/**
 * M-CWorkspace "Account details" (customer_workspace.php for a customer, view CustomerWorkspace).
 * $d from the controller: ready, account, invites, delegations, contacts, locations, requests, events.
 * Writes go to ajax/sl/customer_workspace_ajax.php with the web page's field names (data-sl-form / data-sl-action).
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_cmore.php';
$slPhone['nav'] = 'customer';
$slPhone['tab'] = 'Menu';
$ep = 'ajax/sl/customer_workspace_ajax.php';
$cid = (int) $d['id'];
$acct = $d['account'];
$type = (string) ($acct->account_type ?? 'individual');
$self = sl_route('CustomerWorkspace');
$resLabel = ['shipments' => 'Shipments', 'billing' => 'Billing', 'support' => 'Support'];
$resText = function (string $csv) use ($resLabel): string { $r = array_filter(explode(',', $csv)); return $r ? implode(', ', array_map(fn($x) => $resLabel[$x] ?? ucfirst($x), $r)) : 'No portal resources'; };
$evIcon = function (string $a): string { $s = strtolower($a); return str_contains($s, 'accept') ? 'check' : (str_contains($s, 'contact') ? 'user' : (str_contains($s, 'location') || str_contains($s, 'address') ? 'pin' : (str_contains($s, 'account') ? 'shield' : 'activity'))); };
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-cust-parcels.css')) ?>">
<?= sl_phoneTop('Account details', '', ['back' => sl_route('MyAccount')], sl_custMore('Account details')) ?>
<main class="mx-body">
<p class="mx-note">Contacts, saved destinations and account history.</p>
<?php if (empty($d['ready'])): ?>
<div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Account extensions are not available until the database upgrade is applied. Ask support if this persists.</span></div>
<?php else: ?>
<?php foreach ((array) $d['invites'] as $r): ?>
<div class="mx-ban info"><i class="ic ic-sm i-users" aria-hidden="true"></i><span>Invitation from <?= h($r->company) ?>: view their <?= h(strtolower($resText((string) $r->resources))) ?> with your own sign-in.</span></div>
<div class="mx-btns"><button type="button" class="mx-btn sec" data-sl-action="<?= h($ep) ?>" data-p-op="accept" data-p-id="<?= (int) $r->id ?>" data-sl-reload>Accept access</button></div>
<?php endforeach; ?>
<?php if (!empty($d['delegations'])): ?>
<?= sl_mxSec('Accounts shared with me') ?>
<section class="mx-card mx-list"><?php foreach ((array) $d['delegations'] as $r): ?><a class="mx-row" href="customer_shared.php?contact=<?= (int) $r->id ?>"><span class="mx-li"><i class="ic i-users" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r->company) ?></b><small><?= h($resText((string) $r->resources)) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><?php endforeach; ?></section>
<?php endif; ?>
<?= sl_mxSec('Account type') ?>
<form class="mx-card mx-form b1-form" method="post" action="<?= h($ep) ?>" data-sl-form data-sl-reload><input type="hidden" name="op" value="account"><input type="hidden" name="customer_id" value="<?= $cid ?>"><input type="hidden" name="version" value="<?= (int) ($acct->version ?? 0) ?>">
<label class="mx-f"><small>Type</small><div class="mx-fseg" role="radiogroup" aria-label="Account type"><label class="<?= $type !== 'business' ? 'on' : '' ?>"><input type="radio" name="account_type" value="individual"<?= $type !== 'business' ? ' checked' : '' ?> hidden>Individual</label><label class="<?= $type === 'business' ? 'on' : '' ?>"><input type="radio" name="account_type" value="business"<?= $type === 'business' ? ' checked' : '' ?> hidden>Business</label></div></label>
<label class="mx-f"><small>Company</small><div class="mx-in"><input name="company" maxlength="190" value="<?= h($acct->company ?? '') ?>" placeholder="optional"></div></label>
<div class="mx-btns"><button type="submit" class="mx-btn sec">Save account</button></div></form>
<div class="mx-sec"><h2>Account contacts</h2><?php if (function_exists('cdp_canExportData') && cdp_canExportData()): ?><a href="customer_contacts_export.php?customer_id=<?= $cid ?>">Export contacts</a><?php endif; ?></div>
<?php if (!empty($d['contacts'])): ?>
<section class="mx-card mx-list">
<?php foreach ((array) $d['contacts'] as $r): $st = !$r->active ? ['plain', 'Inactive'] : ($r->portal_user_id ? ['delivered', 'Active'] : ['pending', 'Invited']); ?>
<button type="button" class="mx-row" data-sheet="ct-<?= (int) $r->id ?>" aria-haspopup="dialog"><span class="mx-ava"><?= h(sl_initials(trim($r->first_name . ' ' . $r->last_name) ?: '?')) ?></span><span class="mx-rm"><b><?= h(trim($r->first_name . ' ' . $r->last_name)) ?></b><small><?= h(trim(($r->position ? $r->position . ' · ' : '') . $resText((string) $r->resources))) ?></small><small class="mono"><?= h(implode(' · ', array_filter([$r->email, $r->phone]))) ?></small></span><span class="mx-rr"><span class="sl-pill <?= $st[0] ?>"><?= $st[1] ?></span></span></button>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('users', 'No contacts yet', 'Add someone who collects parcels or sees your bills; they sign in with their own account.') ?>
<?php endif; ?>
<p class="mx-note">Contacts use their own customer login. Access starts only when the matching email accepts it; changing the email or permissions asks again.</p>
<?php foreach ((array) $d['contacts'] as $r): ?>
<?php ob_start(); ?><form class="v2-shb b1-form" method="post" action="<?= h($ep) ?>" data-sl-form data-sl-reload><input type="hidden" name="op" value="contact_save"><input type="hidden" name="customer_id" value="<?= $cid ?>"><input type="hidden" name="id" value="<?= (int) $r->id ?>"><input type="hidden" name="version" value="<?= (int) $r->version ?>">
<div class="mx-two"><label class="mx-f"><small>First name</small><div class="mx-in"><input name="first_name" required maxlength="100" value="<?= h($r->first_name) ?>"></div></label><label class="mx-f"><small>Last name</small><div class="mx-in"><input name="last_name" required maxlength="100" value="<?= h($r->last_name) ?>"></div></label></div>
<label class="mx-f"><small>Email</small><div class="mx-in"><input type="email" name="email" required maxlength="190" value="<?= h($r->email) ?>"></div></label>
<div class="mx-two"><label class="mx-f"><small>Phone</small><div class="mx-in"><input name="phone" maxlength="30" value="<?= h($r->phone) ?>"></div></label><label class="mx-f"><small>Position</small><div class="mx-in"><input name="position" maxlength="100" value="<?= h($r->position) ?>"></div></label></div>
<div class="mx-tgs"><?php foreach ($resLabel as $k => $l): $on = in_array($k, explode(',', (string) $r->resources), true); ?><label class="mx-tg"><span class="mx-rm"><b><?= h($l) ?></b></span><input type="checkbox" name="resources[]" value="<?= h($k) ?>"<?= $on ? ' checked' : '' ?> class="b1-chk"></label><?php endforeach; ?></div>
<div class="mx-btns"><button type="submit" class="mx-btn">Save contact</button><button type="button" class="mx-btn sec<?= $r->active ? ' bad' : '' ?>" data-sl-action="<?= h($ep) ?>" data-p-op="contact_toggle" data-p-customer_id="<?= $cid ?>" data-p-id="<?= (int) $r->id ?>" data-p-version="<?= (int) $r->version ?>" data-sl-confirm="<?= $r->active ? 'Revoke this contact’s access?' : 'Reactivate this contact? They must accept access again.' ?>" data-sl-reload><?= $r->active ? 'Deactivate / revoke access' : 'Reactivate' ?></button></div></form><?php sl_phoneSheet('ct-' . (int) $r->id, trim($r->first_name . ' ' . $r->last_name), (string) ob_get_clean()); ?>
<?php endforeach; ?>
<?= sl_mxSec('Add contact') ?>
<form class="b1-form" method="post" action="<?= h($ep) ?>" data-sl-form data-sl-reload><input type="hidden" name="op" value="contact_save"><input type="hidden" name="customer_id" value="<?= $cid ?>"><input type="hidden" name="id" value="0"><input type="hidden" name="version" value="0">
<section class="mx-card mx-form">
<div class="mx-two"><label class="mx-f"><small>First name</small><div class="mx-in"><input name="first_name" required maxlength="100" autocomplete="off"></div></label><label class="mx-f"><small>Last name</small><div class="mx-in"><input name="last_name" required maxlength="100" autocomplete="off"></div></label></div>
<label class="mx-f"><small>Email</small><div class="mx-in"><input type="email" name="email" required maxlength="190" autocomplete="off"></div></label>
<div class="mx-two"><label class="mx-f"><small>Phone</small><div class="mx-in"><input name="phone" maxlength="30" placeholder="+233 " autocomplete="off"></div></label><label class="mx-f"><small>Position</small><div class="mx-in"><input name="position" maxlength="100" placeholder="Collects parcels" autocomplete="off"></div></label></div>
</section>
<?= sl_mxSec('Enabled portal resources') ?>
<section class="mx-card mx-tgs">
<?php foreach ([['shipments', 'Shipments', 'Track and collect parcels'], ['billing', 'Billing', 'See bills and receipts'], ['support', 'Support', 'See support cases']] as [$k, $l, $sub]): ?>
<label class="mx-tg"><span class="mx-rm"><b><?= h($l) ?></b><small><?= h($sub) ?></small></span><input type="checkbox" name="resources[]" value="<?= h($k) ?>" class="b1-chk" aria-label="<?= h($l) ?>"></label>
<?php endforeach; ?>
</section>
<div class="mx-btns"><button type="submit" class="mx-btn"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Save contact</button></div></form>
<div class="mx-sec"><h2>Saved destinations</h2><a href="<?= h(sl_route('DeliveryRequest')) ?>">New delivery</a></div>
<?php if (!empty($d['locations'])): ?>
<section class="mx-card mx-list">
<?php foreach ((array) $d['locations'] as $r): ?>
<?php $ship = $r->purpose === 'shipping'; ?><<?= $ship ? 'a' : 'div' ?> class="mx-row"<?= $ship ? ' href="delivery_request.php?location=' . (int) $r->id . '"' : '' ?>><span class="mx-li"><i class="ic <?= $r->purpose === 'billing' ? 'i-receipt' : 'i-pin' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($r->label . ' · ' . $r->purpose . ($r->is_default ? ' · Default' : '')) ?></b><small><?= h($r->address) ?></small><?php if (trim((string) ($r->contact_name . $r->contact_phone . $r->instructions)) !== ''): ?><small class="mono"><?= h(implode(' · ', array_filter([$r->contact_name, $r->contact_phone, $r->instructions]))) ?></small><?php endif; ?></span><?php if ($ship): ?><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i><?php endif; ?></<?= $ship ? 'a' : 'div' ?>>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('pin', 'No saved destinations yet', 'Save one from a verified delivery quote below; pricing is checked again each time you use it.') ?>
<?php endif; ?>
<?php if (!empty($d['requests'])): ?>
<form class="mx-card mx-form b1-form" method="post" action="<?= h($ep) ?>" data-sl-form data-sl-reload><input type="hidden" name="op" value="location_save"><input type="hidden" name="customer_id" value="<?= $cid ?>">
<label class="mx-f"><small>Verified destination</small><div class="mx-in sel"><select name="request_id" required><option value="">Choose a previous quote or delivery</option><?php foreach ((array) $d['requests'] as $r): ?><option value="<?= (int) $r->id ?>">#<?= (int) $r->id ?> · <?= h($r->address) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></div></label>
<div class="mx-two"><label class="mx-f"><small>Label</small><div class="mx-in"><input name="label" maxlength="80" required placeholder="Home / office"></div></label><label class="mx-f"><small>Purpose</small><div class="mx-in sel"><select name="purpose"><option value="shipping">Shipping</option><option value="billing">Billing</option></select><i class="ic ic-sm i-down" aria-hidden="true"></i></div></label></div>
<label class="mx-tg"><span class="mx-rm"><b>Make default for this purpose</b></span><input type="checkbox" name="is_default" value="1" class="b1-chk"></label>
<div class="mx-btns"><button type="submit" class="mx-btn sec">Save destination</button></div></form>
<?php endif; ?>
<?= sl_mxSec('Account & access history') ?>
<?php if (!empty($d['events'])): ?>
<section class="mx-card mx-list">
<?php foreach (array_slice((array) $d['events'], 0, 20) as $r): $who = trim((string) (($r->fname ?? '') . ' ' . ($r->lname ?? ''))); ?>
<div class="mx-row"><span class="mx-li"><i class="ic i-<?= h($evIcon((string) $r->action)) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h(ucfirst(str_replace(['_', '.'], ' ', (string) $r->action))) ?></b><small><?= h(sl_date($r->created_at, 'j M Y, H:i')) ?><?= (int) $r->actor_id === (int) $_SESSION['userid'] ? ' · by you' : ($who !== '' ? ' · by ' . h($who) : '') ?></small></span><span class="mx-rr"><small><?= h(sl_ago($r->created_at)) ?></small></span></div>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('activity', 'No changes recorded yet') ?>
<?php endif; ?>
<?php endif; ?>
<section class="mx-card mx-list">
<a class="mx-row" href="<?= h(sl_route('CustomerNotifications')) ?>"><span class="mx-li"><i class="ic i-bell" aria-hidden="true"></i></span><span class="mx-rm"><b>Manage communication preferences</b></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-row" href="<?= h(sl_route('FileSharing')) ?>"><span class="mx-li"><i class="ic i-folder" aria-hidden="true"></i></span><span class="mx-rm"><b>Shared files</b><small>Files the team shared with you</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
<a class="mx-row" href="<?= h(sl_route('NoticeBoard')) ?>"><span class="mx-li"><i class="ic i-note" aria-hidden="true"></i></span><span class="mx-rm"><b>Notice board</b></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a>
</section>
</main>
