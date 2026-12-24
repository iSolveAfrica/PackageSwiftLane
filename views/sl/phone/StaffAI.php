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
require_once __DIR__ . '/_gee_now.php';
$asks = $d['msgs'] ? [] : sl_geeNow($user);
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-ops.css')) ?>">
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-desk.css')) ?>">
<?= sl_phoneTop($root ? $king : 'Ask ' . $king, $d['conv']['title'] ?? ($live ? ($d['model'] ?? '') : 'Not set up'), $root ? null : ['back' => sl_route('Main')], sl_deskMore(array_merge([['icon' => 'plus', 'label' => 'New chat', 'href' => sl_route('StaffAI')], ['icon' => 'phone', 'label' => 'Speak instead of typing', 'href' => 'gee_voice.php'], ['icon' => 'book', 'label' => 'Where the last answer came from', 'href' => 'gee_sources.php']], $d['conv'] ? [['icon' => 'trash', 'label' => 'Delete this chat', 'attrs' => 'id="ak-del"', 'bad' => true]] : []))) ?>
<main class="mx-body" id="ak" data-live="<?= $live ? 1 : 0 ?>" data-conv="<?= (int) ($d['conv']['id'] ?? 0) ?>" data-auto="<?= !empty($d['autoSend']) ? 1 : 0 ?>" data-king="<?= h($king) ?>">
<?php if (!$live): ?>
<div class="mx-ban warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><?= h($king) ?> is not set up yet. <?= !empty($d['canManage']) ? 'Choose the provider, API key and model in the Mr. GEE centre.' : 'A super admin sets it up in the Mr. GEE centre.' ?> Until then no answers are given.</span></div>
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
