<?php
/** Live Watch on a phone: the same board as the web page (views/sl/inc/cs_watch_board.php, helpers/cs_watch.php). Settings are on the web page. */
include_once __DIR__ . '/_cs_more.php';
$slPhone['scripts'][] = 'dataJs/sl/cs_watch.js';
$w = $d['w'] ?? null;
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pages/CsWatch.css')) ?>">
<?= sl_phoneTop('Live Watch', '', ['back' => sl_route('CsInbox')], cs_more('CsWatch')) ?>
<main class="mx-body">
<?php if (!$w): ?><section class="mx-card"><p>The support desk is not ready yet.</p></section><?php else: ?>
<?php if (!$w['on']): ?><div class="mx-ban info"><i class="ic ic-sm i-eye" aria-hidden="true"></i><span>The watch is off. An administrator turns it on from a computer.</span></div>
<?php elseif (!$d['aiReady']): ?><div class="mx-ban info"><i class="ic ic-sm i-ai" aria-hidden="true"></i><span><?= h($d['king']) ?> is not set up: it reminds people but cannot answer.</span></div><?php endif; ?>
<div id="cw-board" class="cw-board"><?php include CDP_ROOT . '/views/sl/inc/cs_watch_board.php'; ?></div>
<?php endif; ?>
</main>
