<?php
/**
 * M-EmailBuilder for newsletter.php. Without ?design: the saved designs. ?design=id or ?design=new: the blocks of one
 * e-mail (move, change the words, remove, add), its preview and its settings. The e-mail is drawn by the web builder's
 * own renderer (window.SLEmailCanvas, dataJs/sl/email_builder.js) and saved with ajax/tools/newsletter_ajax.php (save | test | upload).
 */
require_once CDP_ROOT . '/views/sl/data/phone_msg.php';
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['tab'] = 'Menu';
include_once __DIR__ . '/_na_more.php';
$cfg = $d['cfg'] ?? [];
$ajax = 'ajax/tools/newsletter_ajax.php';
$new = ($_GET['design'] ?? '') === 'new';
$one = !$new && (int) ($_GET['design'] ?? 0) > 0 ? sl_pmDesign((int) $_GET['design']) : null;
$r = $one['row'] ?? null;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-msg.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-na.css')) ?>">
<?php if ($one || $new):
    $slPhone['scripts'][] = 'dataJs/sl/email_builder.js';
    $slPhone['scripts'][] = 'dataJs/sl/phone/na_email.js';
    $json = $one ? json_decode((string) $r->design_json, true) : null;
?>
<?= sl_phoneTop('Email builder', $r->name ?? 'New e-mail', ['back' => sl_url(['design' => null])], na_more([
    ['icon' => 'mail', 'label' => 'Saved designs', 'href' => sl_url(['design' => null])],
    ['icon' => 'send', 'label' => 'Send a campaign', 'sub' => 'Compose message, by e-mail', 'href' => sl_route('CommsSend', ['mode' => 'campaign', 'channel' => 'email'])],
])) ?>
<main class="mx-body">
<div class="mx-seg" role="tablist" aria-label="Email" data-v2-tabs><button type="button" role="tab" id="eb-bl-t" aria-controls="eb-bl" aria-selected="true" class="on">Blocks</button><button type="button" role="tab" id="eb-pv-t" aria-controls="eb-pv" aria-selected="false" data-eb-preview>Preview</button><button type="button" role="tab" id="eb-st-t" aria-controls="eb-st" aria-selected="false">Settings</button></div>
<div role="tabpanel" id="eb-bl" aria-labelledby="eb-bl-t" class="na-stack">
<div class="mx-sec"><h2>Blocks in this email</h2></div>
<section class="mx-card mx-list" data-eb-list aria-live="polite"></section>
<section class="mx-act c4" aria-label="Add a block">
<button type="button" data-eb-add="heading"><span><i class="ic i-type" aria-hidden="true"></i></span><small>Heading</small></button>
<button type="button" data-eb-add="text"><span><i class="ic i-note" aria-hidden="true"></i></span><small>Text</small></button>
<button type="button" data-eb-add="image"><span><i class="ic i-image" aria-hidden="true"></i></span><small>Image</small></button>
<button type="button" data-eb-add="button"><span><i class="ic i-link" aria-hidden="true"></i></span><small>Button</small></button>
</section>
</div>
<div role="tabpanel" id="eb-pv" aria-labelledby="eb-pv-t" hidden><iframe class="pm-prev" title="Preview of the e-mail" sandbox="" data-eb-frame></iframe></div>
<form role="tabpanel" id="eb-st" aria-labelledby="eb-st-t" hidden>
<section class="mx-card mx-form">
<label class="mx-f"><small>Name of the design</small><input class="mx-in" name="name" maxlength="150" value="<?= h($r->name ?? '') ?>" placeholder="Only your team sees it"></label>
<label class="mx-f"><small>Subject</small><input class="mx-in" name="subject" maxlength="190" value="<?= h($r->subject ?? '') ?>"></label>
<label class="mx-f"><small>Line under the subject</small><input class="mx-in" name="preheader" maxlength="255" value="<?= h($r->preheader ?? '') ?>"></label>
<label class="mx-f"><small>Send tests to</small><input class="mx-in" type="email" name="emails" value="<?= h((string) ($userData->email ?? '')) ?>" autocomplete="email" inputmode="email"></label>
</section>
</form>
<p class="mx-note">Colours, columns and large layouts are easier on a computer. Here you move blocks, change the words and send tests.</p>
<div class="mx-btns"><button class="mx-btn" type="button" data-eb-do="test">Send me a test</button><button class="mx-btn sec" type="button" data-eb-do="save">Save</button></div>
</main>
<?php sl_phoneSheet('eb-edit', 'Change this block', '<form class="v2-shb" id="eb-form"></form>'); ?>
<script type="application/json" id="na-eb-data"><?= json_encode(['ajax' => $ajax, 'id' => (int) ($r->id ?? 0), 'cfg' => ['siteUrl' => $cfg['siteUrl'] ?? '', 'siteName' => $cfg['siteName'] ?? '', 'logo' => $cfg['logo'] ?? ''], 'design' => is_array($json) ? $json : ['settings' => new stdClass(), 'blocks' => []], 'open' => sl_url(['design' => '__ID__'])], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php else: $designs = sl_pmDesigns(); ?>
<?= sl_phoneTop('Email builder', 'Saved designs', ['back' => sl_route('CommsHub')], na_more([
    ['icon' => 'send', 'label' => 'Send a campaign', 'sub' => 'Compose message, by e-mail', 'href' => sl_route('CommsSend', ['mode' => 'campaign', 'channel' => 'email'])],
    ['icon' => 'file', 'label' => 'System e-mail texts', 'href' => 'templates_email.php'],
])) ?>
<main class="mx-body">
<?php if ($designs): ?>
<section class="mx-card mx-list">
<?php foreach ($designs as $x): ?>
<a class="mx-row" href="<?= h(sl_url(['design' => (int) $x->id])) ?>"><span class="mx-li"><i class="ic i-mail" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($x->name) ?></b><small><?= h($x->subject !== '' ? $x->subject : 'No subject yet') ?> · changed <?= h(sl_ago($x->updated_at)) ?></small></span><span class="mx-rr"><?= $x->last_sent_at ? sl_pill('Sent', 'delivered') : sl_pill('Draft', 'plain') ?></span></a>
<?php endforeach; ?>
</section>
<?php else: ?>
<?= sl_mxEmpty('mail', 'No saved designs yet', 'Build an e-mail from blocks: a heading, a text, a picture, a button.', 'Start a new e-mail', sl_url(['design' => 'new'])) ?>
<?php endif; ?>
</main>
<a class="mx-fab" href="<?= h(sl_url(['design' => 'new'])) ?>" aria-label="New e-mail"><i class="ic i-plus" aria-hidden="true"></i></a>
<?php endif; ?>
