<?php
/**
 * T-EmailBuilder (newsletter.php): the saved designs, or with ?design=id|new the blocks, the email and the chosen block beside each other.
 * dataJs/sl/phone/na_email.js draws the blocks, uploads, tests and saves (ajax/tools/newsletter_ajax.php); care.js keeps the email up to date.
 */
include __DIR__ . '/_care.php';
require_once CDP_ROOT . '/views/sl/data/phone_msg.php';
$cfg = $d['cfg'] ?? [];
$ajax = 'ajax/tools/newsletter_ajax.php';
$new = ($_GET['design'] ?? '') === 'new';
$designs = sl_pmDesigns();
$id = (int) ($_GET['design'] ?? 0);
$look = !$new && $id <= 0 ? (int) ($_GET['look'] ?? ($designs[0]->id ?? 0)) : 0;
$one = $new ? null : sl_pmDesign($id > 0 ? $id : $look);
$r = $one['row'] ?? null;
$json = $r ? json_decode((string) $r->design_json, true) : null;
$slPhone['scripts'][] = 'dataJs/sl/email_builder.js';
$send = ca_open(sl_route('CommsSend', ['mode' => 'campaign', 'channel' => 'email']));
$sys = ca_open('templates_email.php');
$state = json_encode(['ajax' => $ajax, 'id' => (int) ($r->id ?? 0), 'cfg' => ['siteUrl' => $cfg['siteUrl'] ?? '', 'siteName' => $cfg['siteName'] ?? '', 'logo' => $cfg['logo'] ?? ''], 'design' => is_array($json) ? $json : ['settings' => new stdClass(), 'blocks' => []], 'open' => sl_url(['design' => '__ID__', 'look' => null])], JSON_HEX_TAG | JSON_HEX_AMP);
sl_phoneSheet('more', 'More', ($send ? sl_phoneSheetRow(['icon' => 'send', 'label' => 'Send a campaign', 'href' => $send]) : '') . ($sys ? sl_phoneSheetRow(['icon' => 'file', 'label' => 'System email texts', 'href' => $sys]) : '')
    . ($r ? '<button type="button" class="mx-row" data-ca-post="' . $ajax . '" data-p-action="delete" data-p-id="' . (int) $r->id . '" data-ca-go="newsletter.php" data-sl-yes="Delete the email" data-sl-confirm="Delete this email? ' . h($r->name) . ' cannot be brought back."><span class="mx-li"><i class="ic i-trash" aria-hidden="true"></i></span><span class="mx-rm"><b>Delete this email</b></span></button>' : ''));
$more = sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"');
$wide = '<button type="button" class="tbtn on" data-eb-w="0" aria-pressed="true">Wide</button><button type="button" class="tbtn" data-eb-w="1" aria-pressed="false">Phone</button>';
?>
<?php if ($new || ($id > 0 && $r)): $slPhone['scripts'][] = 'dataJs/sl/phone/na_email.js'; ?>
<?= sl_tabletTop('Email', $r->name ?? 'New email', $more . '<button type="button" class="tbtn" data-eb-do="test">Send me a test</button><button type="button" class="tbtn pri" data-eb-do="save">Save email</button>', 'newsletter.php') ?>
<main class="tc fit"><div class="ca-eb">
<section class="pn clip" aria-label="Blocks"><div class="ph in"><h2>Blocks</h2></div><div class="ca-el" data-eb-list aria-live="polite"></div><div class="ca-ea" aria-label="Add a block"><?php foreach (['heading' => ['type', 'Heading'], 'text' => ['note', 'Text'], 'image' => ['image', 'Picture'], 'button' => ['link', 'Button']] as $k => [$i, $l]): ?><button type="button" data-eb-add="<?= $k ?>" aria-label="Add: <?= $l ?>"><i class="ic i-<?= $i ?>" aria-hidden="true"></i><?= $l ?></button><?php endforeach; ?></div></section>
<section class="ca-ev" aria-label="The email"><div class="hd"><span class="tx"><b data-eb-subject><?= h($r->subject ?? '') ?></b></span><?= $wide ?></div><iframe title="The email" sandbox="" data-eb-frame></iframe><button type="button" hidden data-eb-preview></button></section>
<section class="pn clip ca-ed" aria-label="Change"><div class="ca-sb"><div data-eb-one hidden><h2 style="font-size:18px;margin:0 0 12px"></h2><form id="eb-form"></form></div>
<form id="eb-st"><h2 id="eb-st-t" style="font-size:18px;margin:0">The email</h2><label class="fld">Name, only for your team<input name="name" maxlength="150" value="<?= h($r->name ?? '') ?>"></label><label class="fld">Subject<input name="subject" maxlength="190" value="<?= h($r->subject ?? '') ?>"></label><label class="fld">Line under the subject<input name="preheader" maxlength="255" value="<?= h($r->preheader ?? '') ?>"></label><label class="fld">Send tests to<input type="email" name="emails" value="<?= h((string) ($userData->email ?? '')) ?>" autocomplete="email" inputmode="email"></label></form></div></section>
</div></main>
<script type="application/json" id="na-eb-data"><?= $state ?></script>
<?php else: ?>
<?= sl_tabletTop('Email', $designs ? count($designs) . ' saved' : '', $more . '<a class="tbtn pri" href="newsletter.php?design=new"><i class="ic i-plus" aria-hidden="true"></i>New email</a>', sl_route('CommsHub')) ?>
<main class="tc fit"><?php if (!$designs): ?><section class="pn"><?= ca_none('mail', 'No saved emails yet', '', '<a class="tbtn" href="newsletter.php?design=new">Start one</a>') ?></section><?php else: ?><div class="sp2">
<section class="pn tl" data-tb-part="list" aria-label="Saved emails"><div class="rows" data-tb-scroll="rows"><?php foreach ($designs as $x): $on = $r && (int) $x->id === (int) $r->id; ?><a class="lr<?= $on ? ' on' : '' ?>"<?= $on ? ' aria-current="true"' : '' ?> href="newsletter.php?look=<?= (int) $x->id ?>"><span class="gi"><i class="ic i-mail" aria-hidden="true"></i></span><span class="tx"><b><?= h($x->name) ?></b><small><?= h($x->subject !== '' ? $x->subject : 'No subject yet') ?></small></span><span class="rt"><span><?= $x->last_sent_at ? 'Sent' : 'Draft' ?></span><span><?= h(sl_ago($x->updated_at)) ?></span></span></a><?php endforeach; ?></div></section>
<?php if ($r): ?><section class="ca-ev" data-tb-part="detail" aria-label="The email"><div class="hd"><?= ca_up() ?><span class="tx"><b><?= h($r->subject !== '' ? $r->subject : $r->name) ?></b></span><?= $wide ?><a class="tbtn pri" href="newsletter.php?design=<?= (int) $r->id ?>"><i class="ic i-edit" aria-hidden="true"></i>Change</a></div><iframe title="The email" sandbox="" data-eb-frame></iframe></section><script type="application/json" id="na-eb-look" data-subject="<?= h($r->subject) ?>" data-pre="<?= h($r->preheader) ?>"><?= $state ?></script><?php endif; ?></div><?php endif; ?></main>
<?php endif; ?>
