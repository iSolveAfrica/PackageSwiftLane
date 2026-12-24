<?php
/**
 * M-Playbooks: saved replies ("Playbooks") and help articles ("Knowledge base") on a phone.
 * Same $d as the web page (sl_csPlaybookData). Read-only here: writing and editing stay on the web page.
 */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['scripts'][] = 'dataJs/sl/cs_common.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/cs_desk.js';
include_once __DIR__ . '/_cs_more.php';
$aud = ['public' => 'Shared with customers and Mr. GEE', 'customer' => 'Signed-in customers', 'staff' => 'Staff only'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-desk.css')) ?>">
<?= sl_phoneTop('Playbooks & knowledge', '', ['back' => sl_route('CsInbox')], cs_more('CsPlaybook')) ?>
<main class="mx-body" data-mx-scope>
<div class="mx-srch"><label><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Search answers" placeholder="Search answers" data-pd-filter></label></div>
<div class="mx-seg" data-v2-tabs role="tablist" aria-label="Show"><button type="button" role="tab" class="on" aria-selected="true" aria-controls="pb-a" id="pb-ta">Playbooks <?= count($d['canned']) ?></button><button type="button" role="tab" aria-selected="false" aria-controls="pb-b" id="pb-tb">Knowledge base <?= count($d['kb']) ?></button></div>
<div id="pb-a" role="tabpanel" aria-labelledby="pb-ta">
<?php if ($d['canned']): ?>
<section class="mx-card mx-list"><?php foreach ($d['canned'] as $c): ?><details class="pd-item" data-pd-item><summary class="mx-row"><span class="mx-li"><i class="ic i-book" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($c['title']) ?></b><small><?= $c['shortcut'] !== '' ? 'Type /' . h($c['shortcut']) . ' in a reply' : 'Saved reply' ?><?= $c['shared'] ? ' · shared' : ' · only you' ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></summary><p><?= h($c['body']) ?></p></details><?php endforeach; ?></section>
<?php else: ?><?= sl_mxEmpty('book', 'No saved replies yet', 'Write one on the full page and it shows here.', 'Open the full page', sl_url(['view' => 'web'])) ?><?php endif; ?>
</div>
<div id="pb-b" role="tabpanel" aria-labelledby="pb-tb" hidden>
<?php if ($d['kb']): ?>
<section class="mx-card mx-list"><?php foreach ($d['kb'] as $a): ?><details class="pd-item" data-pd-item><summary class="mx-row"><span class="mx-li"><i class="ic i-file" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($a['title']) ?></b><small>Article · <?= $a['status'] === 'published' ? h($aud[$a['audience']] ?? ucfirst($a['audience'])) : h(ucfirst($a['status'])) ?></small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></summary><p><?= h(mb_substr(strip_tags($a['body']), 0, 600)) ?></p></details><?php endforeach; ?></section>
<?php else: ?><?= sl_mxEmpty('file', 'No help articles yet', 'Write one on the full page and it shows here.', 'Open the full page', sl_url(['view' => 'web'])) ?><?php endif; ?>
</div>
<p class="mx-note" data-pd-none hidden role="status">Nothing matches that word.</p>
</main>
<script>if (location.hash === '#knowledge-base') addEventListener('load', function () { document.getElementById('pb-tb').click(); });</script>
