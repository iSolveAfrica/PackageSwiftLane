<?php
/**
 * T-Gee: the staff chat with Mr. GEE: earlier chats, the conversation, and what the chosen answer was based on.
 * $d = views/sl/data/ai.php sl_aiStaffData(). Sending and deleting: dataJs/sl/phone/ask_king.js, the same as on the phone.
 */
require_once CDP_ROOT . '/views/sl/data/gee.php';
require_once CDP_ROOT . '/views/sl/phone/_gee_now.php';
require_once __DIR__ . '/_dev.php';
$slPhone['tab'] = 'Home';
$slPhone['scripts'] = array_merge($slPhone['scripts'], ['assets/vendor/libs/marked/marked.min.js', 'assets/vendor/libs/dompurify/purify.min.js', 'dataJs/sl/ai_response.js', 'dataJs/sl/phone/ask_king.js']);
$live = !empty($d['configured']) && !empty($d['canUse']);
$king = cdp_kingName();
$conv = (int) ($d['conv']['id'] ?? 0);
$ids = $conv ? array_values(array_filter(cdp_aiMessages($conv), fn($m) => in_array($m['role'], ['user', 'assistant'], true))) : []; // in the order of $d['msgs']
$said = array_column(array_filter($ids, fn($m) => $m['role'] === 'assistant'), 'id');
$pick = in_array((int) ($_GET['a'] ?? 0), $said, true) ? (int) $_GET['a'] : (int) ($said ? end($said) : 0);
$s = $pick ? sl_geeSources($pick, $user) : null;
$asks = $d['msgs'] ? [] : sl_geeNow($user);
$rows = [['icon' => 'edit', 'label' => 'New chat', 'href' => sl_route('StaffAI')], ['icon' => 'phone', 'label' => 'Speak instead of typing', 'href' => 'gee_voice.php']];
if (!empty($d['canManage']) || !empty($d['canInsights'])) $rows[] = ['icon' => 'gauge', 'label' => 'Questions, ideas and facts', 'href' => 'ai_center.php'];
if ($conv) $rows[] = ['icon' => 'trash', 'label' => 'Delete this chat', 'attrs' => 'id="ak-del"', 'bad' => true];
$ask = fn(string $q, string $in, string $href = '') => $live || $href === '' ? '<button type="button" data-ak-ask="' . h($q) . '"' . ($live ? '' : ' disabled') . '>' . $in . '</button>' : '<a href="' . h($href) . '">' . $in . '</a>';
?>
<?= sl_tabletTop($king, 'Answers from your own records', sl_phoneMore($rows) . '<a class="tbtn" href="gee_voice.php"><i class="ic i-phone" aria-hidden="true"></i>Talk</a><a class="tbtn pri" href="' . h(sl_route('StaffAI')) . '"><i class="ic i-plus" aria-hidden="true"></i>New chat</a>') ?>
<main class="tc fit"><div class="dv-ge">
<section class="pn tl ge-c" aria-label="Chats" data-tb-part="chats">
<?php if ($d['convs']): ?><div class="top"><label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" aria-label="Find a chat" placeholder="Find a chat" autocomplete="off" data-dv-find="#ge-rows"></label></div><?php else: ?><div class="ph in"><h2>Chats</h2></div><?php endif; ?>
<div class="rows" id="ge-rows" data-tb-scroll="chats"><?php foreach ($d['convs'] as $c): ?><a class="lr<?= $c['on'] ? ' on' : '' ?>" style="min-height:66px"<?= $c['on'] ? ' aria-current="page"' : '' ?> href="<?= h(sl_route('StaffAI', ['c' => $c['id']])) ?>"><span class="tx"><b><?= h($c['title']) ?></b><small><?= h($c['when']) ?></small></span></a><?php endforeach; ?>
<div class="none" data-dv-none<?= $d['convs'] ? ' hidden' : '' ?>><i class="ic i-message" aria-hidden="true"></i><b><?= $d['convs'] ? 'No chat found' : 'No chats yet' ?></b><?= $d['convs'] ? '' : '<span>Your chats are kept here</span>' ?></div></div>
</section>
<section class="pn clip ge-m" aria-label="Conversation">
<?php if (!$live): ?><div class="note"><i class="ic i-alert" aria-hidden="true"></i><span><?= h($king) ?> is not set up yet, so he gives no answers.</span><?php if (!empty($d['canManage'])): ?><a class="tbtn push" href="ai_models.php">Set him up</a><?php endif; ?></div><?php endif; ?>
<div class="msgs" id="ak" data-live="<?= $live ? 1 : 0 ?>" data-conv="<?= $conv ?>" data-auto="<?= !empty($d['autoSend']) ? 1 : 0 ?>" data-king="<?= h($king) ?>">
<?php if (!$d['msgs']): ?><div class="ge-n" id="ge-now"><h2><?= $asks ? 'Happening now' : 'Ask about your records' ?></h2><div class="ge-qs"><?php
foreach ($asks as [$ic, $q, $n, $u]) echo $ask($q, '<span class="gi"><i class="ic i-' . h($ic) . '" aria-hidden="true"></i></span><span><b>' . h($q) . '</b><small>' . h($n) . '</small></span>', $u);
if (!$asks) foreach (array_slice($d['starters'], 0, 4) as $st) echo $ask($st['label'], '<span class="gi"><i class="ic ' . h($st['icon']) . '" aria-hidden="true"></i></span><span><b>' . h($st['label']) . '</b></span>');
?></div></div><?php endif; ?>
<section class="mx-chat" id="ak-th" aria-live="polite">
<?php foreach ($d['msgs'] as $i => $m): ?>
<div class="mx-msg <?= $m['me'] ? 'me' : 'ai' ?>"<?= $m['me'] ? '' : ' data-id="' . (int) ($ids[$i]['id'] ?? 0) . '"' ?>><?php foreach ($m['tools'] as $t): ?><small><i class="ic ic-sm i-search" aria-hidden="true"></i> <?= h($t) ?></small><?php endforeach; ?><?php if ($m['me']): ?><p><?= h($m['text']) ?></p><?php else: ?><div class="mx-ans" data-ai-answer><?= h($m['text']) ?></div><?php endif; ?><small><?= h($m['at']) ?></small></div>
<?php endforeach; ?>
</section></div>
<?php if ($live && ($asks || $d['msgs'])): ?><div class="ge-k"><div class="chips"><?php foreach ($d['starters'] as $st) if (substr($st['label'], -3) !== '…') echo $ask($st['label'], h($st['label'])); ?></div></div><?php endif; ?>
<form id="ak-form" class="ge-f" data-voice data-voice-in="#ak-q" data-voice-log="#ak-th" data-voice-answer=".mx-msg.ai .mx-ans" data-voice-wait=".mx-typing,.ai-typing,.wait"><div class="mx-comp"><textarea id="ak-q" aria-label="Ask <?= h($king) ?>" rows="1" maxlength="8000" placeholder="<?= h($live ? 'Shipments, customers, money' : 'Not set up yet') ?>"<?= $live ? '' : ' disabled' ?>><?= h($d['draft'] ?? '') ?></textarea><button class="mx-send" type="submit" aria-label="Ask"<?= $live ? '' : ' disabled' ?>><i class="ic i-send" aria-hidden="true"></i></button></div></form>
</section>
<section class="pn scr ge-s" aria-label="Where this came from" data-tb-part="from"><div class="ph in" data-pick="<?= $pick ?>"><h2>Where this came from</h2></div>
<?php if (!$s): ?><div class="none"><i class="ic i-book" aria-hidden="true"></i><b>No answer yet</b><span>What an answer is based on shows here</span></div>
<?php else: ?><div class="ge-l"><?php foreach ($s['used'] as [$ic, $t, $sub, $href]) echo sl_tdvRow($ic, $t, $sub, $href !== '' ? '<i class="ic ic-sm i-right" aria-hidden="true"></i>' : '', $href, '', 'wr'); ?></div>
<?php if (!$s['used']): ?><div class="ge-x"><div class="note info"><i class="ic i-info" aria-hidden="true"></i><span>No record was looked up for this answer. Check it before you rely on it.</span></div></div><?php endif; ?>
<?php if ($s['not']): ?><div class="ge-x"><small>Left out</small><?php foreach ($s['not'] as [$t, $sub]): ?><div class="rowx"><i class="ic ic-sm i-ban" aria-hidden="true"></i><span><?= h($t . ($sub !== '' ? ', ' . $sub : '')) ?></span></div><?php endforeach; ?></div><?php endif; ?>
<?php endif; ?>
</section>
</div></main>
