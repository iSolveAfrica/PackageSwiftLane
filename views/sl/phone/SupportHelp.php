<?php
/**
 * M-CSupport: customer help and chat (support.php). Same element ids as views/sl/pages/SupportHelp.php, so the
 * unchanged dataJs/sl/support_help.js drives it against ajax/support/customer_ajax.php (chat with Mr. GEE or a person,
 * requests, earlier chats, help articles, new request, one request). The .mx-body is the chat scroller (#hp-scroll).
 */
$cfg = (array) ($d['cfg'] ?? []);
$king = (array) ($cfg['king'] ?? ['on' => false, 'name' => 'Mr. GEE']);
$kName = (string) ($king['name'] ?? 'Mr. GEE');
$slPhone['nav'] = 'none';
$slPhone['scripts'][] = 'dataJs/sl/support_help.js';
$slPhone['scripts'][] = 'dataJs/sl/phone/gee_home.js';
require_once CDP_ROOT . '/helpers/sl_mx.php';
require_once __DIR__ . '/_ca_more.php';
global $user;
$uid = (int) $_SESSION['userid'];
$kOn = !empty($king['on']);
$first = trim((string) (sl_phoneMe()['first'] ?? ''));
// What needs this customer now: their own parcels and bills only.
$need = [];
if (!empty($d['ready'])) {
    require_once CDP_ROOT . '/views/sl/data/portal.php';
    $nReady = sl_portalCount($uid, '', 'ready');
    if ($nReady > 0) {
        $one = $nReady === 1 ? (sl_portalShipments($uid, 1, 0, '', 'ready')[0] ?? null) : null;
        $need[] = ['box', $nReady . ' parcel' . ($nReady === 1 ? '' : 's') . ' ready to collect', $one ? $one['id'] : 'Bring your ID and pickup code', sl_route('PickupCodes'), 'Codes'];
    }
    foreach (sl_portalShipments($uid, 6, 0, '', 'active') as $r) {
        if (stripos($r['st'], 'ready') !== false) continue;
        $need[] = [$r['mode'] === 'Air' ? 'plane' : 'ship', $r['id'], $r['st'] . ($r['w'] !== '—' ? ' · ' . $r['w'] : ''), $r['href'], 'Track'];
        break;
    }
    if (cdp_financeEnabled() && $user->cdp_hasPermission('view_my_bills')) {
        require_once CDP_ROOT . '/helpers/customer_actions.php';
        $owe = array_values(array_filter((array) (sl_customerActions($user, $GLOBALS['core'], $uid)['items'] ?? []), fn($x) => str_starts_with((string) $x['key'], 'bill-')));
        if ($owe) $need[] = ['receipt', count($owe) . ' bill' . (count($owe) === 1 ? '' : 's') . ' to pay', count($owe) === 1 ? preg_replace('/^Unpaid bill · /u', '', (string) $owe[0]['title']) : 'Open bills on your account', sl_route('MyBills', ['filter' => 'owing']), 'See bills'];
    }
}
$asks = [['route', 'Where is my parcel?', 'Live status and arrival', 'Where is my package?', 'Where is it?'], ['key', 'How do I collect?', 'Hours, address, what to bring', 'Pickup hours and address', 'Collect']];
if (cdp_financeEnabled()) $asks[] = ['card', 'What do I owe?', 'Bills and ways to pay', 'How much do I owe?', 'What I owe'];
$asks[] = ['alert', 'Something is wrong', 'Damaged, lost or late', 'My package is lost, late or arrived damaged.', 'Problem'];
?>
<link rel="stylesheet" href="<?= h(cdp_asset('assets/swiftlane/pwa/phone-ph-cust.css')) ?>">
<?= sl_caCss() ?>
<header class="mx-top"><a class="mx-ib" href="<?= h(sl_route('Main')) ?>" data-mx-back aria-label="Back"><i class="ic i-left" aria-hidden="true"></i></a><div class="gee-top"><span class="gee-av<?= $kOn ? '' : ' hu' ?>" data-gee-face><i class="gee-ic" aria-hidden="true"></i><b><i class="ic i-user" aria-hidden="true"></i></b></span><div class="mx-ttl"><h1 id="hp-name"><?= $kOn ? h($kName) : 'Customer care team' ?></h1><small id="hp-state"><?= $kOn ? 'Automated assistant · a person any time' : 'Our team replies here' ?></small></div></div><?= sl_caMore([['icon' => 'plus', 'label' => 'New chat', 'attrs' => 'data-sheet-close data-gee-new'], ['icon' => 'phone', 'label' => 'Speak instead of typing', 'href' => 'gee_voice.php'], ['icon' => 'user', 'label' => 'Talk to a person', 'attrs' => 'data-sheet-close data-gee-human'], ['icon' => 'newdoc', 'label' => 'New request', 'href' => 'support.php?view=new']]) ?><?= sl_phoneMeButton() ?></header>
<main class="mx-body" id="hp-scroll">
<nav class="b3-ls" aria-label="Sections"><a class="on" href="support.php" aria-current="page">Chat</a><a href="support.php?view=requests">My requests <span id="hp-req-n"></span></a><a href="support.php?view=help">Help</a></nav>
<?php if (empty($d['ready'])): ?><div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span>Support is not available right now. Please try again later.</span></div><?php endif; ?>
<div class="gee-pn" data-gee-home>
<section class="gee-hi"><div class="gee-hd"><span class="gee-av" aria-hidden="true"><?= $kOn ? '<i class="gee-ic"></i>' : '<i class="ic i-user"></i>' ?></span><div><b>Hi<?= $first !== '' ? ' ' . h($first) : '' ?>, <?= $kOn ? 'I’m ' . h($kName) : 'how can we help?' ?></b><small><?= $need ? 'Here is what needs you.' : 'Nothing needs you right now. Ask me anything about your parcels.' ?></small></div></div></section>
<?php if ($need): ?><section class="mx-card mx-list"><?php foreach ($need as [$ic, $t, $s2, $hr, $act]): ?><a class="mx-row" href="<?= h($hr) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><span class="mx-rm"><b><?= h($t) ?></b><small><?= h($s2) ?></small></span><span class="mx-rr"><b><?= h($act) ?></b></span></a><?php endforeach; ?></section><?php endif; ?>
<div class="mx-sec"><h2>What do you need?</h2></div>
<div class="gee-gr" id="hp-quick"><?php foreach ($asks as [$ic, $t, $s2, $ask]): ?><button type="button" data-hp-q="<?= h($ask) ?>"><span class="mx-li"><i class="ic i-<?= h($ic) ?>" aria-hidden="true"></i></span><b><?= h($t) ?></b><small><?= h($s2) ?></small></button><?php endforeach; ?></div>
</div>
<section class="mx-chat pc-chat" id="hp-thread" role="log" aria-live="polite"></section>
<div class="mx-msg ai" id="hp-typing" hidden></div>
<button type="button" class="mx-btn ok" id="hp-solved" hidden><i class="ic ic-sm i-check" aria-hidden="true"></i>This solved it</button>
<button type="button" class="mx-btn sec" id="hp-human"><i class="ic ic-sm i-user" aria-hidden="true"></i>Talk to a person</button>
<p class="gee-dis"><span id="hp-disclose">Never share passwords, one-time codes or card numbers in chat.</span><?= !empty($cfg['hours']) ? ' Support hours: ' . h($cfg['hours']) . '.' : '' ?> Photos and PDFs up to 8 MB.</p>
<details class="mx-card ca-more" data-gee-old hidden><summary>Earlier chats<i class="ic ic-sm i-down" aria-hidden="true"></i></summary><div id="hp-chats" class="pc-list ca-chats"></div></details>
<?php /* Parts dataJs/sl/support_help.js looks up; on the phone they are the My requests and Help screens. */ ?>
<div hidden><span id="hp-av"></span><button type="button" id="hp-newchat">New chat</button><div id="hp-reqs"></div><button type="button" id="hp-help-tab">Help</button><input id="hp-help-q" aria-label="Search help"><div id="hp-help"></div></div>
</main>
<div class="mx-foot">
<div class="gee-strip" role="group" aria-label="Quick questions" data-gee-strip><?php foreach ($asks as [$ic, , , $ask, $sh]): ?><button type="button" class="gee-ch" data-gee-q="<?= h($ask) ?>"><i class="ic ic-sm i-<?= h($ic) ?>" aria-hidden="true"></i><?= h($sh) ?></button><?php endforeach; ?><button type="button" class="gee-ch" data-gee-human><i class="ic ic-sm i-user" aria-hidden="true"></i>A person</button></div>
<div id="hp-files" class="pc-files"></div><form id="hp-form" autocomplete="off" data-voice data-voice-in="#hp-text" data-voice-log="#hp-thread" data-voice-answer=".bub:not(.me)"><div class="mx-comp"><label class="mx-ib" aria-label="Attach a photo or PDF" style="cursor:pointer"><i class="ic i-paperclip" aria-hidden="true"></i><input type="file" id="hp-file" accept="image/*,application/pdf,text/plain" hidden></label><textarea id="hp-text" rows="1" maxlength="4000" placeholder="<?= $kOn ? 'Ask ' . h($kName) : 'Write to our team' ?>" aria-label="Message" class="pc-comp"></textarea><button type="submit" class="mx-send" id="hp-send" aria-label="Send"><i class="ic i-send" aria-hidden="true"></i></button></div></form></div>

<div class="sl-dialog" id="hp-tk" hidden><div class="sl-modal col g12" role="dialog" aria-labelledby="hp-tk-title">
  <div class="row between"><h2 class="sl-ct" id="hp-tk-title">Request</h2><button type="button" class="mx-ib" data-sl-close aria-label="Close"><i class="ic i-x" aria-hidden="true"></i></button></div>
  <div class="sl-kv" id="hp-tk-kv"></div>
  <div id="hp-tk-rate"></div>
  <div style="max-height:40vh;overflow:auto;border-top:1px solid var(--line);padding-top:10px" id="hp-tk-scroll"><div class="mx-chat pc-chat" id="hp-tk-thread" role="log" aria-live="polite"></div></div>
  <form class="col g8" id="hp-tk-reply" autocomplete="off">
    <textarea class="mx-in mx-inp pc-ta" id="hp-tk-text" rows="3" maxlength="4000" placeholder="Write a reply…" aria-label="Your reply"></textarea>
    <input class="mx-in mx-inp" type="file" id="hp-tk-file" accept="image/*,application/pdf" aria-label="Attach a file"><span class="pc-files" id="hp-tk-files"></span>
    <button type="submit" class="b3-cta"><i class="ic ic-sm i-reply" aria-hidden="true"></i>Send reply</button>
  </form>
</div></div>
<script>window.SL_HELP = <?= json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
