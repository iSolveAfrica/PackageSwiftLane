<?php
/** M-AskKing: the staff AI assistant on a phone. $d = views/sl/data/ai.php; chat posts to ajax/ai_assistant/chat_ajax.php (dataJs/sl/phone/ask_king.js). */
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_desk.php';
$slPhone['tab'] = 'Home';
$slPhone['scripts'] = array_merge($slPhone['scripts'], ['assets/vendor/libs/marked/marked.min.js', 'assets/vendor/libs/dompurify/purify.min.js', 'dataJs/sl/ai_response.js', 'dataJs/sl/phone/ask_king.js']);
$live = !empty($d['configured']) && !empty($d['canUse']);
$king = cdp_kingName();
$root = sl_phoneTabSetFor() === 'admin'; // one of the managers' five places
// Start of a new chat: questions about what is happening now, each with today's figure. Before he is set up they open the page instead.
$asks = [];
if (!$d['msgs']) {
    $scope = sl_navAgencyWhere('a');
    $askIf = function (bool $ok, string $icon, string $q, string $sql, string $unit, string $href) use (&$asks) {
        if ($ok && sl_phoneMayOpen($href)) $asks[] = [$icon, $q, sl_num((int) sl_scalar($sql, [], 0)) . ' ' . $unit, $href];
    };
    $has = fn($p) => $user->cdp_hasPermission($p);
    $askIf($has('view_shipment_list'), 'box', 'How are shipments going today?', "SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= CURDATE() $scope", 'registered today', sl_route('AirShipments'));
    $askIf($has('view_shipment_list'), 'route', 'What is on the way, and what is late?', "SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier = 3 $scope", 'in transit', sl_route('LiveTracking'));
    $askIf($has('view_shipment_list'), 'warehouse', 'Who has parcels waiting to be collected?', "SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (6,32) $scope", 'ready to collect', sl_route('Warehouse'));
    $askIf(sl_navAllowed('cs:agent', []) && sl_tableExists('cdb_cs_tickets'), 'ticket', 'Which customers need an answer first?', "SELECT COUNT(*) FROM cdb_cs_tickets WHERE status NOT IN ('resolved','closed') AND merged_into IS NULL", 'open tickets', sl_route('CsInbox'));
    $askIf($has('view_message_logs') && sl_tableExists('cdb_message_log'), 'bell', 'Why did messages fail today?', "SELECT COUNT(*) FROM cdb_message_log WHERE created_at >= CURDATE() AND status = 'failed'", 'failed today', sl_route('MessageLogs'));
}
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-ops.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<?= sl_phoneTop($root ? $king : 'Ask ' . $king, $d['conv']['title'] ?? ($live ? ($d['model'] ?? '') : 'Not set up'), $root ? null : ['back' => sl_route('Main')], sl_deskMore(array_merge([['icon' => 'plus', 'label' => 'New chat', 'href' => sl_route('StaffAI')], ['icon' => 'phone', 'label' => 'Speak instead of typing', 'href' => 'gee_voice.php'], ['icon' => 'book', 'label' => 'Where the last answer came from', 'href' => 'gee_sources.php']], $d['conv'] ? [['icon' => 'trash', 'label' => 'Delete this chat', 'attrs' => 'id="ak-del"', 'bad' => true]] : []))) ?>
<main class="mx-body" id="ak" data-live="<?= $live ? 1 : 0 ?>" data-conv="<?= (int) ($d['conv']['id'] ?? 0) ?>" data-auto="<?= !empty($d['autoSend']) ? 1 : 0 ?>" data-king="<?= h($king) ?>">
<?php if (!$live): ?>
<div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($king) ?> is not set up yet. <?= !empty($d['canManage']) ? 'Choose the provider, API key and model in the AI centre.' : 'A super admin sets it up in the AI centre.' ?> Until then no answers are given.</span></div>
<?php endif; ?>
<section class="mx-chat" id="ak-th" aria-live="polite">
<?php foreach ($d['msgs'] as $m): ?>
<div class="mx-msg <?= $m['me'] ? 'me' : 'ai' ?>"><?php foreach ($m['tools'] as $t): ?><small><i class="ic ic-sm i-search" aria-hidden="true"></i> <?= h($t) ?></small><?php endforeach; ?><?php if ($m['me']): ?><p><?= h($m['text']) ?></p><?php else: ?><div class="mx-ans" data-ai-answer><?= h($m['text']) ?></div><?php endif; ?><small><?= h($m['at']) ?></small></div>
<?php endforeach; ?>
</section>
<?php if (!$d['msgs']): ?>
<?php if ($asks): ?><section class="mx-card mx-list" id="ak-now"><?php foreach ($asks as [$ic, $q, $n, $u]): $in = '<span class="mx-li"><i class="ic i-' . h($ic) . '" aria-hidden="true"></i></span><span class="mx-rm"><b>' . h($q) . '</b><small>' . h($n) . '</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i>'; ?>
<?= $live ? '<button type="button" class="mx-row dsk-b" data-ak-ask="' . h($q) . '">' . $in . '</button>' : '<a class="mx-row" href="' . h($u) . '">' . $in . '</a>' ?>
<?php endforeach; ?></section><?php endif; ?>
<div class="mx-chips" id="ak-chips"><?php foreach ($d['starters'] as $st): ?><button type="button" data-ak-ask="<?= h($st['label']) ?>"<?= $live ? '' : ' disabled' ?>><?= h($st['label']) ?></button><?php endforeach; ?></div>
<?php endif; ?>
<?php if ($d['convs']): ?>
<details class="mx-grp"><summary><span>Recent chats</span><small><?= count($d['convs']) ?></small><i class="ic ic-sm i-down" aria-hidden="true"></i></summary><section class="mx-card mx-list">
<?php foreach (array_slice($d['convs'], 0, 15) as $c): ?><a class="mx-row" href="<?= h(sl_route('StaffAI', ['c' => $c['id']])) ?>"<?= $c['on'] ? ' aria-current="page"' : '' ?>><span class="mx-li"><i class="ic i-message" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($c['title']) ?></b><small><?= h($c['when']) ?></small></span></a><?php endforeach; ?>
</section></details>
<?php endif; ?>
</main>
<div class="mx-foot"><form id="ak-form" data-voice data-voice-in="#ak-q" data-voice-log="#ak-th" data-voice-answer=".mx-msg.ai .mx-ans" data-voice-wait=".mx-typing,.ai-typing,.wait"><div class="mx-comp"><label class="mx-compin"><span class="sl-sr">Your question</span><textarea id="ak-q" rows="1" maxlength="8000" placeholder="<?= h($live ? 'Ask about shipments, customers, money…' : $king . ' is not set up yet') ?>"<?= $live ? '' : ' disabled' ?>><?= h($d['draft'] ?? '') ?></textarea></label><button class="mx-send" type="submit" aria-label="Send"<?= $live ? '' : ' disabled' ?>><i class="ic i-send" aria-hidden="true"></i></button></div></form></div>
