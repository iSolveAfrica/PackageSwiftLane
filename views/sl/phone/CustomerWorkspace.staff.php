<?php
/**
 * Staff open a customer's account details on a phone (customer_workspace.php?customer_id=, view CustomerWorkspace): account type,
 * contacts, saved destinations, groups, possible duplicates, contact import with preview, history. Same $d as the web page and the
 * same endpoint and field names (ajax/sl/customer_workspace_ajax.php). A contact and a destination are edited in one shared sheet
 * each, filled from the row that was tapped (dataJs/sl/phone/r5_workspace.js). The customer's own screen is CustomerWorkspace.customer.php.
 */
require_once CDP_ROOT . '/helpers/sl_phone_tools.php';
require_once __DIR__ . '/_r3.php';
$slPhone['nav'] = 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/r3.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/r5_workspace.js';
$ep = 'ajax/sl/customer_workspace_ajax.php';
$cid = (int) $d['id'];
$edit = !empty($d['canEdit']);
$name = html_entity_decode((string) ($d['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?: 'Customer #' . $cid;
$profile = sl_route('CustomerProfile', ['id' => $cid]);
$acct = $d['account'] ?: null;
$biz = ($acct->account_type ?? '') === 'business';
$export = function_exists('cdp_canExportData') && cdp_canExportData();
$exportUrl = 'customer_contacts_export.php?customer_id=' . $cid;
$ops = fn(string $op): string => '<input type="hidden" name="op" value="' . h($op) . '"><input type="hidden" name="customer_id" value="' . $cid . '">';
$resLabel = ['shipments' => 'Shipments', 'billing' => 'Billing', 'support' => 'Support'];
$resText = function (string $csv) use ($resLabel): string { $r = array_filter(explode(',', $csv)); return $r ? implode(', ', array_map(fn($x) => $resLabel[$x] ?? ucfirst($x), $r)) : 'No portal access'; };
$json = fn(array $a): string => h((string) json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
$join = fn(array $a): string => implode(' · ', array_filter(array_map(fn($x) => trim((string) $x), $a), 'strlen'));
$contacts = (array) $d['contacts'];
$places = (array) $d['locations'];
$live = count(array_filter($contacts, fn($c) => (int) $c->active));
$inGroups = array_map('intval', (array) $d['members']);
$rows = [
    ['icon' => 'user', 'label' => 'Customer profile', 'href' => $profile],
    $edit ? ['icon' => 'edit', 'label' => 'Edit customer', 'href' => 'customers_edit.php?user=' . $cid] : null,
    $edit && $d['ready'] ? ['icon' => 'upload', 'label' => 'Import contacts', 'attrs' => 'data-sheet="cw-import"'] : null,
    $export && $d['ready'] ? ['icon' => 'download', 'label' => 'Export contacts', 'href' => $exportUrl, 'attrs' => 'download data-sheet-close'] : null,
];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-r5-workspace.css')) ?>">
<?= sl_gTop('Account details', $name, $profile, $rows) ?>
<main class="mx-body" id="cw-page">
<?php if (empty($d['ready'])): ?>
<?= sl_phoneState('alert', 'Not available yet', 'Account extensions are not available until the customer workspace database upgrade is applied.', [['Back to the customer', $profile]], 'wait') ?>
</main>
<?php return; endif; ?>
<section class="mx-k c2">
<?= sl_gKpi('users', 'Contacts', sl_num(count($contacts)), ['note' => $contacts ? $live . ' active' : 'none yet', 'href' => '#cw-contacts']) ?>
<?= sl_gKpi('pin', 'Destinations', sl_num(count($places)), ['note' => $places ? 'saved' : 'none yet', 'href' => '#cw-places']) ?>
<?= sl_gKpi('tag', 'Groups', sl_num(count($inGroups)), ['note' => $inGroups ? 'assigned' : 'none assigned', 'href' => '#cw-groups']) ?>
<?= sl_gKpi('copy', 'Same details', sl_num(count((array) $d['duplicates'])), ['note' => $d['duplicates'] ? 'to review' : 'no match', 'tone' => $d['duplicates'] ? 'warn' : '', 'href' => '#cw-dups']) ?>
</section>

<?= sl_gSec('Account type') ?>
<?php if ($edit): include __DIR__ . '/_discard.php'; ?>
<form class="mx-card mx-form" id="cw-account" method="post" action="<?= h($ep) ?>" data-sl-form data-sl-reload novalidate><?= $ops('account') ?><input type="hidden" name="version" value="<?= (int) ($acct->version ?? 0) ?>">
<div class="mx-f"><small id="cw-tl">Type</small><div class="mx-fseg cw-seg" role="radiogroup" aria-labelledby="cw-tl"><label><input type="radio" name="account_type" value="individual" aria-label="Individual"<?= $biz ? '' : ' checked' ?>><span>Individual</span></label><label><input type="radio" name="account_type" value="business" aria-label="Business"<?= $biz ? ' checked' : '' ?>><span>Business</span></label></div></div>
<?= r3_in('Company', 'company', $acct->company ?? '', 'text', 'maxlength="190" autocomplete="off"', 'A business account needs a company name.') ?>
<?php if ($acct && array_filter($contacts, fn($c) => $c->portal_user_id)): ?><p class="mx-note cw-n">Changing the type asks every contact to accept access again.</p><?php endif; ?>
<div class="mx-btns"><button type="submit" class="mx-btn">Save account</button></div></form>
<?php else: ?>
<section class="mx-card"><div class="mx-kv"><?= sl_gKv('shield', 'Type', $biz ? 'Business' : 'Individual') ?><?= sl_gKv('users', 'Company', h(($acct->company ?? '') ?: 'Not set')) ?></div></section>
<?php endif; ?>

<div class="mx-sec" id="cw-contacts"><h2>Account contacts</h2><?php if ($export): ?><a href="<?= h($exportUrl) ?>" download>Export contacts</a><?php endif; ?></div>
<?php if ($contacts): ?>
<?php if (count($contacts) > 8): ?><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-r3-q="#cw-clist" placeholder="Name, e-mail or phone" aria-label="Search the contacts" autocomplete="off"></label></div><?php endif; ?>
<section class="mx-card mx-list r3-wrap" id="cw-clist" data-r3-list data-step="25">
<?php foreach ($contacts as $c): $cn = trim($c->first_name . ' ' . $c->last_name);
    $st = !(int) $c->active ? ['plain', 'Inactive'] : ($c->portal_user_id ? ['delivered', 'Accepted'] : ['transit', 'Waiting']); $tag = $edit ? 'button' : 'div'; ?>
<<?= $tag ?> class="mx-row cw-row" data-r3-item="<?= h($join([$cn, $c->email, $c->phone, $c->position, $st[1]])) ?>"<?php if ($edit): ?> type="button" data-sheet="cw-contact" aria-haspopup="dialog" data-cw-contact="<?= $json(['id' => (int) $c->id, 'version' => (int) $c->version, 'first_name' => $c->first_name, 'last_name' => $c->last_name, 'email' => $c->email, 'phone' => $c->phone, 'position' => $c->position, 'resources' => array_values(array_filter(explode(',', (string) $c->resources))), 'active' => (int) $c->active, 'accepted' => (bool) $c->portal_user_id]) ?>"<?php endif; ?>><span class="mx-ava" aria-hidden="true"><?= h(sl_initials($cn ?: '?')) ?></span><span class="mx-rm"><b><?= h($cn) ?></b><small><?= h($join([$c->position, $resText((string) $c->resources)])) ?></small><small><?= h($c->email) ?></small><?php if ((string) $c->phone !== ''): ?><small><?= h($c->phone) ?></small><?php endif; ?></span><span class="mx-rr"><?= sl_pill($st[1], $st[0]) ?></span></<?= $tag ?>>
<?php endforeach; ?>
<p class="mx-note r3-none" data-r3-none hidden>No contact matches that.</p>
<button type="button" class="r3-more" data-r3-more hidden>Show more</button>
</section>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('users', 'No contacts yet', $edit ? 'Add someone who collects parcels or sees the bills of this customer.' : 'Nobody else is recorded on this account.') ?></section>
<?php endif; ?>
<?php if ($edit): ?><button type="button" class="mx-btn sec" data-sheet="cw-contact" data-cw-contact="{}" aria-haspopup="dialog"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Add contact</button><?php endif; ?>
<p class="mx-note">Contacts use their own customer login. Access starts when the person with that e-mail accepts it<?= $biz ? '' : ', which is possible once the account type is Business' ?>.</p>

<?= str_replace('class="mx-sec"', 'class="mx-sec" id="cw-places"', sl_gSec('Saved destinations')) ?>
<?php if ($places): ?>
<section class="mx-card mx-list r3-wrap" id="cw-plist" data-r3-list data-step="25">
<?php foreach ($places as $p): $tag = $edit ? 'button' : 'div'; $who = $join([$p->contact_name, $p->contact_phone]); ?>
<<?= $tag ?> class="mx-row cw-row" data-r3-item<?php if ($edit): ?> type="button" data-sheet="cw-place" aria-haspopup="dialog" data-cw-place="<?= $json(['id' => (int) $p->id, 'version' => (int) $p->version, 'label' => $p->label, 'purpose' => $p->purpose, 'is_default' => (int) $p->is_default, 'address' => $p->address, 'who' => $who, 'note' => $p->instructions]) ?>"<?php endif; ?>><span class="mx-li"><i class="ic i-<?= $p->purpose === 'billing' ? 'receipt' : 'pin' ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($p->label) ?></b><small><?= h(ucfirst((string) $p->purpose)) ?></small><small><?= h($p->address) ?></small><?php if ($who !== ''): ?><small><?= h($who) ?></small><?php endif; ?><?php if (trim((string) $p->instructions) !== ''): ?><small><?= h($p->instructions) ?></small><?php endif; ?></span><?php if ((int) $p->is_default): ?><span class="mx-rr"><?= sl_pill('Default', 'delivered') ?></span><?php endif; ?></<?= $tag ?>>
<?php endforeach; ?>
<button type="button" class="r3-more" data-r3-more hidden>Show more</button>
</section>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('pin', 'No saved destinations yet', $edit && !$d['requests'] ? 'A destination is saved from a delivery quote. This customer has no quote with a verified address yet.' : 'A destination is saved from a verified delivery quote.') ?></section>
<?php endif; ?>
<?php if ($edit && $d['requests']): ?><button type="button" class="mx-btn sec" data-sheet="cw-newplace" aria-haspopup="dialog"><i class="ic ic-sm i-plus" aria-hidden="true"></i>Save a destination</button><?php endif; ?>
<p class="mx-note">Delivery pricing is checked again each time a destination is used.</p>

<?= str_replace('class="mx-sec"', 'class="mx-sec" id="cw-groups"', sl_gSec('Customer groups')) ?>
<?php if ($d['groups']): ?>
<?php if (count((array) $d['groups']) > 8): ?><div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" data-r3-q="#cw-glist" placeholder="Group name" aria-label="Search the groups" autocomplete="off"></label></div><?php endif; ?>
<section class="mx-card mx-list r3-wrap" id="cw-glist" data-r3-list data-step="25">
<?php foreach ((array) $d['groups'] as $g): $in = in_array((int) $g->id, $inGroups, true); $gu = 'customers_list.php?group_id=' . (int) $g->id; ?>
<div class="mx-row cw-g" data-r3-item="<?= h($g->name) ?>"><<?= sl_phoneTag($gu) ?> class="cw-gl"><span class="mx-li"><i class="ic i-tag" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($g->name) ?></b><small><?= $in ? 'Assigned' : 'Not assigned' ?></small></span></<?= sl_phoneTagEnd($gu) ?>><?php if ($edit): ?><button type="button" class="g-btn" data-sl-action="<?= h($ep) ?>" data-p-op="group" data-p-customer_id="<?= $cid ?>" data-p-group_id="<?= (int) $g->id ?>" data-p-mode="<?= $in ? 'remove' : 'add' ?>" data-sl-reload aria-label="<?= h(($in ? 'Remove from ' : 'Assign to ') . $g->name) ?>"><?= $in ? 'Remove' : 'Assign' ?></button><?php endif; ?></div>
<?php endforeach; ?>
<p class="mx-note r3-none" data-r3-none hidden>No group matches that.</p>
<button type="button" class="r3-more" data-r3-more hidden>Show more</button>
</section>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('tag', 'No customer groups yet', $edit ? 'Create the first group; this customer is added to it.' : 'Nobody has created a group.') ?></section>
<?php endif; ?>
<?php if ($edit): ?><button type="button" class="mx-btn sec" data-sheet="cw-group" aria-haspopup="dialog"><i class="ic ic-sm i-plus" aria-hidden="true"></i>New group</button><?php endif; ?>

<?= str_replace('class="mx-sec"', 'class="mx-sec" id="cw-dups"', sl_gSec('Possible duplicate accounts')) ?>
<section class="mx-card mx-list r3-wrap">
<?php foreach ((array) $d['duplicates'] as $u): ?>
<?= sl_gGo('user', html_entity_decode(trim($u->fname . ' ' . $u->lname), ENT_QUOTES, 'UTF-8') ?: 'Customer', '#' . (int) $u->id . ' · ' . $u->email, 'customer_view.php?id=' . (int) $u->id) ?>
<?php endforeach; ?>
<?php if (!$d['duplicates']): ?><?= sl_mxEmpty('check', 'No exact matches found') ?><?php endif; ?>
</section>
<p class="mx-note">Exact e-mail or phone matches among the customers you may see. Review before making changes.</p>

<?php if ($edit): ?>
<?= sl_gSec('Import contacts') ?>
<section class="mx-card mx-list r3-wrap">
<button type="button" class="mx-row" data-sheet="cw-import" aria-haspopup="dialog"><span class="mx-li"><i class="ic i-upload" aria-hidden="true"></i></span><span class="mx-rm"><b>Import from a CSV file</b><small>Up to 200 contacts, for any customer you may edit. You see them before anything is saved.</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></button>
<a class="mx-row" href="customer_contact_sample.php" download><span class="mx-li"><i class="ic i-download" aria-hidden="true"></i></span><span class="mx-rm"><b>Download the sample file</b><small>The columns the import expects</small></span></a>
</section>
<?php endif; ?>

<?= sl_gSec('Account and access history') ?>
<?php if ($d['events']):
    $known = [];
    foreach ($contacts as $c) $known['contact:' . $c->id] = trim($c->first_name . ' ' . $c->last_name);
    foreach ($places as $p) $known['location:' . $p->id] = $p->label;
    foreach ((array) $d['groups'] as $g) $known['group:' . $g->id] = $g->name;
    $words = ['account.saved' => ['shield', 'Account saved'], 'contact.saved' => ['user', 'Contact saved'], 'contact.accepted' => ['check', 'Contact accepted access'], 'location.saved' => ['pin', 'Destination saved'], 'location.archived' => ['archive', 'Destination archived'], 'group.assigned' => ['tag', 'Added to a group'], 'group.removed' => ['tag', 'Removed from a group']]; ?>
<section class="mx-card mx-list r3-wrap" data-r3-list data-step="15">
<?php foreach ((array) $d['events'] as $e): $a = (string) $e->action; $det = json_decode((string) $e->detail_json, true); $det = is_array($det) ? $det : [];
    $w = $words[$a] ?? ($a === 'contact.active' ? (!empty($det['active']) ? ['refresh', 'Contact reactivated'] : ['ban', 'Contact access revoked']) : ['activity', ucfirst(str_replace(['_', '.'], ' ', $a))]);
    $by = html_entity_decode(trim(($e->fname ?? '') . ' ' . ($e->lname ?? '')), ENT_QUOTES, 'UTF-8') ?: 'Person #' . (int) $e->actor_id; ?>
<details class="r3-pkg cw-ev" data-r3-item><summary><span class="mx-li"><i class="ic i-<?= h($w[0]) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($w[1]) ?></b><small><?= h($join([$known[(string) $e->source_key] ?? '', 'by ' . $by])) ?></small><small><?= h(sl_date($e->created_at, 'j M Y, H:i')) ?></small></span><i class="ic ic-sm i-down" aria-hidden="true"></i></summary>
<div class="mx-kv r3-pb"><?= sl_gKv('user', 'Done by', h($by . ' (#' . (int) $e->actor_id . ')')) ?><?= sl_gKv('hash', 'Record', '<span class="mono">' . h($e->source_key) . '</span>') ?><?php foreach ($det as $k => $v): $v = is_scalar($v) || $v === null ? (string) $v : (string) json_encode($v); if ($k === 'resources') $v = $resText($v); if ($k === 'active') $v = $v === '1' ? 'Yes' : 'No'; ?><?= sl_gKv('info', ucfirst(str_replace('_', ' ', (string) $k)), h($v !== '' ? $v : 'None')) ?><?php endforeach; ?></div></details>
<?php endforeach; ?>
<button type="button" class="r3-more" data-r3-more hidden>Show more</button>
</section>
<?php else: ?>
<section class="mx-card"><?= sl_mxEmpty('activity', 'No changes recorded yet') ?></section>
<?php endif; ?>
<section class="mx-card mx-list"><?= sl_gGo('user', 'Customer profile', '', $profile) ?></section>
</main>
<?php
if (!$edit) return;
$money = $GLOBALS['user']->cdp_hasPermission('view_monetary_values');

ob_start(); ?>
<form class="v2-shb" id="cw-cform" method="post" action="<?= h($ep) ?>" data-sl-form data-sl-reload novalidate><?= $ops('contact_save') ?><input type="hidden" name="id" value="0"><input type="hidden" name="version" value="0">
<p class="mx-note" data-cw-state hidden></p>
<div class="mx-two"><?= r3_in('First name', 'first_name', '', 'text', 'maxlength="100" autocomplete="off"') ?><?= r3_in('Last name', 'last_name', '', 'text', 'maxlength="100" autocomplete="off"') ?></div>
<?= r3_in('E-mail', 'email', '', 'email', 'maxlength="190" autocomplete="off" inputmode="email" autocapitalize="none" spellcheck="false"') ?>
<?= r3_in('Phone (optional)', 'phone', '', 'tel', 'maxlength="30" autocomplete="off" inputmode="tel" placeholder="+233 20 000 0000"') ?>
<?= r3_in('Position (optional)', 'position', '', 'text', 'maxlength="100" autocomplete="off"') ?>
<div class="mx-f" role="group" aria-labelledby="cw-rl" data-cw-res><small id="cw-rl">What this contact may see</small><div class="r3-checks">
<?php foreach (['shipments' => 'Parcels of this customer', 'billing' => $money ? 'Bills and payments' : 'Bills and payments. Needs the permission to see money, which you do not have.', 'support' => 'Support cases'] as $k => $sub): ?>
<label><input type="checkbox" name="resources[]" value="<?= h($k) ?>"><span><?= h($resLabel[$k]) ?><small><?= h($sub) ?></small></span></label>
<?php endforeach; ?></div></div>
<p class="mx-note" data-cw-again hidden>Changing the e-mail or the access asks this person to accept again.</p>
<div class="mx-btns"><button type="submit" class="mx-btn">Save contact</button><button type="button" class="mx-btn sec bad" data-sheet="cw-toggle" data-cw-toggle hidden>Revoke access</button></div></form>
<?php sl_phoneSheet('cw-contact', 'Contact', (string) ob_get_clean());

sl_phoneSheet('cw-toggle', 'Revoke this contact’s access?', '<div class="v2-shb"><p class="mx-note" data-cw-ask></p><div class="mx-btns"><button type="button" class="mx-btn bad" data-cw-go data-sl-action="' . h($ep) . '" data-p-op="contact_toggle" data-p-customer_id="' . $cid . '" data-p-id="0" data-p-version="0" data-sl-reload>Revoke access</button><button type="button" class="mx-btn sec" data-sheet-close>Go back</button></div></div>');

ob_start(); ?>
<form class="v2-shb" id="cw-pform" method="post" action="<?= h($ep) ?>" data-sl-form data-sl-reload novalidate><?= $ops('location_save') ?><input type="hidden" name="id" value="0"><input type="hidden" name="version" value="0"><input type="hidden" name="purpose" value="">
<div class="mx-ban info cw-addr"><i class="ic ic-sm i-pin" aria-hidden="true"></i><span><b data-cw-addr></b><small data-cw-who></small><small data-cw-note></small></span></div>
<?= r3_in('Label', 'label', '', 'text', 'maxlength="80" autocomplete="off"') ?>
<div class="r3-checks"><label data-cw-defbox><input type="checkbox" name="is_default" value="1"><span>Default for <span data-cw-purpose></span></span></label></div>
<p class="mx-note" data-cw-isdef hidden>This is the default. To change that, make another destination the default.</p>
<div class="mx-btns"><button type="submit" class="mx-btn">Save destination</button><button type="button" class="mx-btn sec bad" data-sheet="cw-archive">Archive this destination</button></div></form>
<?php sl_phoneSheet('cw-place', 'Destination', (string) ob_get_clean());

sl_phoneSheet('cw-archive', 'Archive this destination?', '<div class="v2-shb"><p class="mx-note" data-cw-ask></p><div class="mx-btns"><button type="button" class="mx-btn bad" data-cw-go data-sl-action="' . h($ep) . '" data-p-op="location_remove" data-p-customer_id="' . $cid . '" data-p-id="0" data-p-version="0" data-sl-reload>Archive it</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></div></div>');

if ($d['requests']) {
    $opt = [];
    foreach ((array) $d['requests'] as $q) $opt[(int) $q->id] = '#' . (int) $q->id . ' · ' . $q->address;
    sl_phoneSheet('cw-newplace', 'Save a destination', '<form class="v2-shb" id="cw-nform" method="post" action="' . h($ep) . '" data-sl-form data-sl-reload novalidate>' . $ops('location_save')
        . r3_sel('Verified destination', 'request_id', $opt, '', 'Choose a previous quote or delivery') . '<p class="mx-note" data-cw-full hidden></p>'
        . r3_in('Label', 'label', '', 'text', 'maxlength="80" autocomplete="off" placeholder="Home or office"')
        . r3_sel('Purpose', 'purpose', ['shipping' => 'Shipping', 'billing' => 'Billing'], 'shipping')
        . '<div class="r3-checks"><label><input type="checkbox" name="is_default" value="1"><span>Make default for this purpose</span></label></div>'
        . '<div class="mx-btns"><button type="submit" class="mx-btn">Save destination</button></div></form>');
}
sl_phoneSheet('cw-group', 'New group', '<form class="v2-shb" id="cw-gform" method="post" action="' . h($ep) . '" data-sl-form data-sl-reload novalidate>' . $ops('group') . r3_in('Group name', 'name', '', 'text', 'maxlength="80" autocomplete="off"', 'This customer is added to it. A name that already exists is used again.') . '<div class="mx-btns"><button type="submit" class="mx-btn">Create and assign</button></div></form>');

ob_start(); ?>
<div class="v2-shb cw-imp">
<form id="cw-iform" method="post" action="<?= h($ep) ?>" enctype="multipart/form-data" data-sl-form novalidate><input type="hidden" name="op" value="import_preview">
<p class="mx-note">Up to 200 contacts, under 512 KB. Portal access starts switched off. The customer IDs must be accounts you may edit. <a class="cw-lk" href="customer_contact_sample.php" download>Download the sample file</a></p>
<div class="mx-f"><small id="cw-fl">CSV file</small><label class="mx-btn sec r3-file"><i class="ic ic-sm i-upload" aria-hidden="true"></i><span data-cw-file>Choose a file</span><input type="file" name="csv" accept=".csv,text/csv" aria-labelledby="cw-fl"></label></div>
<div class="mx-btns"><button type="submit" class="mx-btn">Check the file</button></div></form>
<div data-cw-preview role="status"></div>
<form id="cw-aform" method="post" action="<?= h($ep) ?>" data-sl-form data-sl-reload novalidate hidden><input type="hidden" name="op" value="import_apply"><input type="hidden" name="source_key">
<?= r3_in('Type IMPORT to save these contacts', 'confirmation', '', 'text', 'autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="10"') ?>
<div class="mx-btns"><button type="submit" class="mx-btn">Import contacts</button></div></form>
</div>
<?php sl_phoneSheet('cw-import', 'Import contacts', (string) ob_get_clean());
