<?php
/** T-Status messages (comms_statuses.php): every status with its four channels, and the text of one beside it. $d = sl_commsStatusesData(); ?status=ID&ch=. */
include __DIR__ . '/_care.php';
include __DIR__ . '/_care_msg.php';
$rows = $d['rows'] ?? [];
$can = !empty($d['canEdit']);
$sel = (int) ($d['open'] ?? 0) ?: (int) ($rows[0]['id'] ?? 0);
$open = null;
foreach ($rows as $r) if ((int) $r['id'] === $sel) $open = $r;
ca_msgMore('CommsStatuses');
?>
<?= sl_tabletTop('Status messages', count($rows) . ' statuses', sl_tabletIcon('more', 'More', '', 'data-sheet="more" aria-haspopup="dialog"') . '<a class="tbtn pri" href="' . h(sl_route('CommsSend')) . '"><i class="ic i-edit" aria-hidden="true"></i>Write a message</a>', sl_route('CommsHub')) ?>
<main class="tc fit"><?php if (!$rows): ?><section class="pn"><?= ca_none('layers', 'No statuses yet') ?></section><?php else: ?><div class="sp2 ca-ms2">
<section class="pn tl" data-tb-part="list" aria-label="Statuses"><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a status" placeholder="Find a status" autocomplete="off" data-ca-filter></label></div><?= ca_msgMatrix($rows, $sel, $can) ?></section>
<div class="col"><section class="pn scr" style="flex:1" data-tb-part="detail" aria-label="Text"><?= $open ? ca_msgStatus($open, $can, sl_url(['view' => 'web', 'status' => $sel, 'ch' => null])) : '' ?></section></div></div><?php endif; ?></main>
