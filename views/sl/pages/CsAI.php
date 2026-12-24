<?php
/**
 * CsAI - Mr. GEE: the AI for customers and the team assistant, on one page with room to work.
 * Data: views/sl/data/support.php (sl_csAiData: cdb_cs_settings king_* / copilot_enabled / ai_* feature switches,
 * cdb_cs_ai_runs, the learning overview). Writes: ajax/support/admin_ajax.php action=settings (administrators),
 * ajax/support/learn_ajax.php (learning). Tabs: Overview · Settings · Learning · Activity (?tab= or #hash).
 * Never shows invented answers: every figure is a real run, or a "nothing yet" state.
 */
if (!isset($d)) { $d = []; }
$s = $d['settings'];
$admin = $d['isAdmin'];
$ready = $d['aiReady'];
$K = h($d['king']);
$mode = $s['king_mode'];
$copOn = $mode !== 'off' && $s['copilot_enabled'] === '1';
$wk = $d['week'];
$L = $d['learn'] ?? ['ready' => false];
$budget = (int) $s['king_daily_budget'];
$use = $d['kindUse'];
$on = fn(string $k): bool => (string) ($s[$k] ?? '1') === '1';
$tg = function (string $key, bool $isOn, string $label, bool $dim = false) use ($admin) {
    return '<span class="sl-toggle ' . ($isOn ? 'on' : '') . ($dim ? ' dim' : '') . '" role="switch" tabindex="0" aria-checked="' . ($isOn ? 'true' : 'false') . '" aria-label="' . h($label) . '" ' . ($admin ? 'data-ai-set="' . h($key) . '"' : 'data-static') . '></span>';
};
$lastUse = fn(string $kind): string => isset($use[$kind]) ? 'Used ' . $use[$kind]['n'] . '× in 30 days · last ' . $use[$kind]['at'] : 'Not used in the last 30 days';
$modes = ['off' => ['Off', 'Nothing runs'], 'copilot' => ['Helps the team', 'Staff tools only'], 'customer' => ['Answers customers', 'Chat + staff tools']];
$tab = preg_replace('/[^a-z]/', '', (string) ($_GET['tab'] ?? 'overview'));
$tabs = ['overview' => 'Overview'] + ($admin ? ['settings' => 'Settings'] : []) + ['learning' => 'Learning', 'activity' => 'Activity'];
if (!isset($tabs[$tab])) $tab = 'overview';
$toLearn = !empty($L['ready']) ? count($L['unanswered']) + count($L['suggested']) : 0;
$langs = array_filter(array_map('trim', explode(',', (string) $s['languages'])));
$features = [
    'ai_draft'   => ['i-reply', 'Reply suggestions', 'Reads the conversation (never the private notes) and drafts a reply your team edits and sends. Nothing is sent on its own.', $lastUse('draft'), [sl_route('CsInbox', ['view' => 'mine']), 'Review suggestions']],
    'ai_summary' => ['i-file', 'Ticket summaries', 'Long threads become a few lines for the next teammate, saved on the ticket.', ($sum = sl_scalar("SELECT summary FROM cdb_cs_tickets WHERE summary IS NOT NULL AND summary <> '' ORDER BY updated_at DESC", [], '')) ? '“' . mb_substr($sum, 0, 90) . (mb_strlen($sum) > 90 ? '…' : '') . '”' : 'No summaries written yet', [sl_route('CsInbox'), 'Open a ticket']],
    'ai_refine'  => ['i-wand', 'Text enhancements', 'Rephrase, shorten, soften, fix spelling or translate in the reply box. Preview only.', implode(' · ', array_slice(cdp_csRefineModes(), 0, 4)), [sl_route('CsInbox'), 'Open the composer']],
    'ai_lang'    => ['i-lang', 'Language detection', 'Spots the customer\'s language on new tickets. A language set by hand is never overwritten.', 'Answers in: ' . implode(', ', array_map(fn($x) => cdp_csLanguages()[$x] ?? $x, $langs)), null],
    'ai_tags'    => ['i-hash', 'Tag suggestions', 'Proposes tags and a category from the tags you already use, so routing rules fire correctly.', implode(' ', array_map(fn($t) => '#' . $t->tag, sl_rows('SELECT tag FROM cdb_cs_ticket_tags GROUP BY tag ORDER BY COUNT(*) DESC LIMIT 4'))) ?: 'No tags in use yet', [sl_route('CsRules'), 'Manage rules']],
    'ai_kb'      => ['i-book', 'Help-article drafts', 'Turns a solved case into a draft help article with personal details removed, for a person to review.', sl_num($d['kbPublished']) . ' published help articles', [sl_route('CsPlaybook'), 'Open the playbook']],
];
$kLast = array_values(array_filter($d['runs'], fn($r) => $r['kind'] === 'king'));
?>
<?php include CDP_ROOT . '/views/sl/inc/cs_nav.php'; ?>
<div class="gee">
<div class="sl-head gee-head"><div><h1 class="sl-title"><?= $K ?></h1><p class="sl-lede">Let <?= $K ?> handle the repeatable parts of support · uses <?= h($d['providerLabel']) ?><?= $d['model'] ? ' · ' . h($d['model']) : '' ?></p></div>
<div class="gee-mode" role="radiogroup" aria-label="<?= $K ?> mode"><?php foreach ($modes as $m => [$ml, $ms]): $dis = $m === 'customer' && !$ready; ?><button type="button" role="radio" aria-checked="<?= $mode === $m ? 'true' : 'false' ?>" class="<?= $mode === $m ? 'on' : '' ?>" <?= $admin && !$dis ? 'data-ai-mode="' . $m . '"' : 'disabled' ?> title="<?= $dis ? 'Needs a provider key first' : h($ms) ?>"><b><?= h($ml) ?></b><small><?= h($dis ? 'Needs a provider key' : $ms) ?></small></button><?php endforeach; ?></div></div>
<?php if (!$ready): ?><div class="sl-banner warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><b class="fw5">Mr. GEE is not set up yet.</b> <?= $K ?> and the team assistant stay off until a super admin sets the provider, API key and model in the <a href="<?= sl_route('AiCenter') ?>">Mr. GEE centre</a>. Customers are answered by people meanwhile.</span></div><?php endif; ?>
<div class="gee-stats">
  <div><span>Answered today</span><b><?= sl_num($d['today']) ?><?= $budget ? '<small> / ' . sl_num($budget) . '</small>' : '' ?></b><?php if ($budget): ?><i class="gee-bar"><i style="width:<?= min(100, (int) round($d['today'] / max(1, $budget) * 100)) ?>%"></i></i><?php else: ?><small>no daily cap</small><?php endif; ?></div>
  <div><span>Answered · 7 days</span><b><?= sl_num($wk['answered']) ?></b><small><?= sl_num($wk['handover']) ?> handed to a person</small></div>
  <div><span>Helpful · 30 days</span><b><?= !empty($L['ready']) && $L['votes']['pct'] !== null ? (int) $L['votes']['pct'] . '%' : '—' ?></b><small><?= !empty($L['ready']) ? '👍 ' . (int) $L['votes']['up'] . ' · 👎 ' . (int) $L['votes']['down'] : 'no ratings yet' ?></small></div>
  <div><span>Waiting to learn</span><b><?= sl_num($toLearn) ?></b><small><?= !empty($L['ready']) ? count($L['approved']) . ' answers taught' : 'learning not set up' ?></small></div>
  <div><span>Mr. GEE runs · 7 days</span><b><?= sl_num($wk['runs']) ?></b><small><?= $wk['ms'] !== null ? sl_num($wk['ms']) . ' ms average' : 'none yet' ?><?= $wk['errors'] ? ' · ' . sl_num($wk['errors']) . ' errors' : '' ?></small></div>
</div>
<nav class="sl-seg boxed gee-tabs" role="tablist" aria-label="<?= $K ?> sections"><?php foreach ($tabs as $k => $l): ?><a role="tab" href="<?= h(sl_url(['tab' => $k])) ?>" data-gee-tab="<?= $k ?>" aria-selected="<?= $k === $tab ? 'true' : 'false' ?>" class="<?= $k === $tab ? 'on' : '' ?>"><?= h($l) ?><?php if ($k === 'learning' && $toLearn): ?><span class="gee-n"><?= $toLearn ?></span><?php endif; ?></a><?php endforeach; ?></nav>

<section class="gee-panel" data-gee-panel="overview" role="tabpanel" <?= $tab === 'overview' ? '' : 'hidden' ?>>
<div class="gee-ov">
  <div class="sl-card gee-king">
    <div class="gee-ch"><span class="sl-tile"><i class="ic i-ai" aria-hidden="true"></i></span><div><div class="row g8 wrap"><h2 class="sl-ct"><?= $K ?> for customers</h2><span class="sl-pill <?= $mode === 'customer' && $ready ? 'delivered' : 'pending' ?>"><?= $mode === 'customer' && $ready ? 'Answering' : 'Not answering' ?></span></div><span class="mut sm">Web chat, from the customer's own records and published help</span></div></div>
    <p class="gee-p">Answers customers, then hands over to a person when needed, when asked, or when unsure.</p>
    <dl class="gee-kv">
      <div><dt>Opens new chats first</dt><dd><?= $tg('king_always', $on('king_always'), 'Opens new chats first') ?></dd></div>
      <div><dt>Takes back a waiting chat after</dt><dd><?= (int) $s['king_reclaim_min'] ? (int) $s['king_reclaim_min'] . ' min with no team reply' : 'Never' ?></dd></div>
      <div><dt>Hands over after</dt><dd><?= (int) $s['king_max_turns'] ?> answers in one chat</dd></div>
      <div><dt>Lookups per answer</dt><dd><?= (int) $s['king_max_rounds'] ?></dd></div>
      <div><dt>Daily cap</dt><dd><?= $budget ? sl_num($budget) . ' answers' : 'No cap' ?></dd></div>
      <div><dt>Languages</dt><dd><?= h(implode(', ', array_map(fn($x) => cdp_csLanguages()[$x] ?? $x, $langs))) ?></dd></div>
      <div><dt>Last answer</dt><dd><?= $kLast ? h($kLast[0]['at']) . ' · ' . h($kLast[0]['outcome']) . ($kLast[0]['ref'] ? ' · ' . h($kLast[0]['ref']) : '') : 'No customer chats answered yet' ?></dd></div>
    </dl>
    <div class="gee-greet"><span class="mut sm">Greeting</span><p><?= h($s['king_greeting']) ?></p></div>
    <div class="row g8 wrap"><a class="sl-btn ghost sm" href="support.php"><i class="ic ic-sm i-headset" aria-hidden="true"></i>Try the chat</a><?php if ($admin): ?><a class="sl-btn ghost sm" href="<?= h(sl_url(['tab' => 'settings'])) ?>" data-gee-tab="settings"><i class="ic ic-sm i-cog" aria-hidden="true"></i>Edit settings</a><?php endif; ?></div>
  </div>
  <div class="sl-card gee-team">
    <div class="row between g8"><div class="gee-ch"><span class="sl-tile"><i class="ic i-users" aria-hidden="true"></i></span><div><h2 class="sl-ct">Team assistant</h2><span class="mut sm">Tools inside tickets. Each one can be switched off on its own.</span></div></div><?= $tg('copilot_enabled', $copOn, 'Team assistant') ?></div>
    <?php if ($mode === 'off'): ?><p class="gee-note">Mode is <b>Off</b>, so none of these run. Pick “Helps the team” above.</p><?php elseif ($s['copilot_enabled'] !== '1'): ?><p class="gee-note">The team assistant is switched off, so none of these run.</p><?php endif; ?>
    <ul class="gee-feats<?= $copOn ? '' : ' off' ?>">
    <?php foreach ($features as $k => [$ic, $t, $desc, $ev, $link]): ?>
      <li><span class="gee-fi"><i class="ic ic-sm <?= $ic ?>" aria-hidden="true"></i></span><div class="gee-ft"><b><?= h($t) ?></b><span><?= h($desc) ?></span><small><?= h($ev) ?><?php if ($link): ?> · <a href="<?= h($link[0]) ?>"><?= h($link[1]) ?></a><?php endif; ?></small></div><?= $tg($k, $on($k), $t, !$copOn) ?></li>
    <?php endforeach; ?>
    </ul>
  </div>
</div>
</section>

<?php if ($admin): ?>
<section class="gee-panel" data-gee-panel="settings" role="tabpanel" <?= $tab === 'settings' ? '' : 'hidden' ?>>
<form class="gee-set" data-cs-form="settings" data-cs-url="ajax/support/admin_ajax.php" data-cs-reload>
  <div class="sl-card gee-sc"><h2 class="sl-ct">Who <?= $K ?> is</h2>
    <label class="sl-field"><span class="sl-lab">Name</span><input class="sl-in" name="king_name" value="<?= h($s['king_name']) ?>" maxlength="40"></label>
    <label class="sl-field"><span class="sl-lab">Greeting</span><textarea class="sl-in" name="king_greeting" rows="3"><?= h($s['king_greeting']) ?></textarea><span class="sl-hint">The first message a customer sees in the chat.</span></label>
    <label class="sl-field"><span class="sl-lab">House rules</span><textarea class="sl-in" name="king_instructions" rows="5" placeholder="e.g. Never promise a delivery date. Always give the tracking number. Refer refund questions to a person."><?= h($s['king_instructions']) ?></textarea><span class="sl-hint">Extra instructions added to every answer. Plain sentences work best.</span></label>
  </div>
  <div class="sl-card gee-sc"><h2 class="sl-ct">How it handles chats</h2>
    <label class="gee-check"><input type="hidden" name="king_always" value="0"><input type="checkbox" name="king_always" value="1" <?= $on('king_always') ? 'checked' : '' ?>><span><b>Open every new chat first</b><small><?= $K ?> greets and answers until a person takes the chat.</small></span></label>
    <div class="grid cols2" style="gap:10px">
      <label class="sl-field"><span class="sl-lab">Take back a waiting chat after (minutes)</span><input class="sl-in" type="number" min="0" name="king_reclaim_min" value="<?= h($s['king_reclaim_min']) ?>"><span class="sl-hint">0 = never take a chat back from the team.</span></label>
      <label class="sl-field"><span class="sl-lab">Hand over after (answers)</span><input class="sl-in" type="number" min="1" name="king_max_turns" value="<?= h($s['king_max_turns']) ?>"></label>
      <label class="sl-field"><span class="sl-lab">Lookups per answer</span><input class="sl-in" type="number" min="1" name="king_max_rounds" value="<?= h($s['king_max_rounds']) ?>"><span class="sl-hint">Shipments, packages and bills it may check before replying.</span></label>
      <label class="sl-field"><span class="sl-lab">Answers per day</span><input class="sl-in" type="number" min="0" name="king_daily_budget" value="<?= h($s['king_daily_budget']) ?>"><span class="sl-hint">0 = no cap. Over the cap, people answer.</span></label>
    </div>
    <label class="sl-field"><span class="sl-lab">Shown while waiting for a person</span><textarea class="sl-in" name="offline_note" rows="2"><?= h($s['offline_note']) ?></textarea></label>
  </div>
  <div class="sl-card gee-sc gee-wide"><h2 class="sl-ct">Languages it answers in</h2>
    <div class="gee-langs"><?php foreach (cdp_csLanguages() as $code => $name): ?><label class="gee-chip"><input type="checkbox" name="languages[]" value="<?= h($code) ?>" <?= in_array($code, $langs, true) ? 'checked' : '' ?>><span><?= h($name) ?></span></label><?php endforeach; ?></div>
  </div>
  <div class="gee-save"><button type="submit" class="sl-btn"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save settings</button><a class="sl-btn ghost" href="<?= h(sl_url(['tab' => 'overview'])) ?>" data-gee-tab="overview">Cancel</a><span class="mut sm">Mode and switches save as soon as you click them.</span></div>
</form>
</section>
<?php endif; ?>

<section class="gee-panel" data-gee-panel="learning" role="tabpanel" <?= $tab === 'learning' ? '' : 'hidden' ?>>
<?php
/* What Mr. GEE is learning (helpers/support_learn.php): questions it could not answer, staff replies to approve,
   the answers it uses, and customers' thumbs. Writes: ajax/support/learn_ajax.php (customer service administrators). */
if (!empty($L['ready'])):
  $LU = 'ajax/support/learn_ajax.php';
  $v = $L['votes'];
  $card = function (array $r, string $kind) use ($admin, $LU) {
    $who = $r['by'] !== '' ? h($r['by']) : '';
    $facts = [];
    if ($r['asked'] > 1) $facts[] = 'asked ' . (int) $r['asked'] . ' times';
    if ($kind === 'approved') { $facts[] = 'used ' . (int) $r['used'] . 'x'; $facts[] = '👍 ' . (int) $r['up'] . ' · 👎 ' . (int) $r['down']; }
    if ($kind === 'suggested') $facts[] = 'from ' . ($who !== '' ? $who . "'s" : 'a staff') . ' reply';
    if ($kind === 'approved' && $who !== '') $facts[] = 'by ' . $who;
    if ($r['ticket_id']) $facts[] = '<a href="' . h(sl_route('CsTicket', ['id' => $r['ticket_id']])) . '">ticket</a>';
    $facts[] = h(sl_ago($r['at']));
    $o = '<li class="lrn-item"><div class="lrn-q"><span class="lrn-tag">Q</span>' . h($r['question']) . '</div>';
    if ($admin && $kind !== 'approved') {
      $o .= '<form class="lrn-form" data-cs-form="approve" data-cs-url="' . h($LU) . '" data-cs-reload><input type="hidden" name="id" value="' . (int) $r['id'] . '">'
        . '<textarea class="sl-in" name="answer" rows="3" placeholder="Write the answer ' . h(cdp_kingName()) . ' should give">' . h($r['answer']) . '</textarea>'
        . '<div class="row g8 wrap"><button type="submit" class="sl-btn sm">' . ($kind === 'suggested' ? 'Approve answer' : 'Teach this answer') . '</button>'
        . '<button type="button" class="sl-btn ghost sm" data-cs-action="dismiss" data-cs-url="' . h($LU) . '" data-p-id="' . (int) $r['id'] . '" data-cs-reload>Dismiss</button>'
        . '<span class="mut sm">' . implode(' · ', $facts) . '</span></div></form>';
    } else {
      if ($r['answer'] !== '') $o .= '<div class="lrn-a"><span class="lrn-tag a">A</span>' . nl2br(h($r['answer'])) . '</div>';
      $o .= '<div class="row g8 wrap between"><span class="mut sm">' . implode(' · ', $facts) . '</span>'
        . ($admin ? '<button type="button" class="sl-btn ghost sm" data-cs-action="dismiss" data-cs-url="' . h($LU) . '" data-p-id="' . (int) $r['id'] . '" data-sl-confirm="Stop ' . h(cdp_kingName()) . ' using this answer?" data-cs-reload>Remove</button>' : '') . '</div>';
    }
    return $o . '</li>';
  };
?>
<section class="sl-card lrn" id="learning">
  <div class="row between wrap g8"><div><h2 class="sl-ct">What <?= h($d['king']) ?> is learning</h2><p class="mut sm" style="margin:2px 0 0">Questions it could not answer, your team's replies to approve, and what customers think of its answers. Nothing is used until a person approves it.</p></div>
  <div class="lrn-stats"><span><b><?= count($L['unanswered']) ?></b> to answer</span><span><b><?= count($L['suggested']) ?></b> to approve</span><span><b><?= count($L['approved']) ?></b> taught</span><span title="Customer thumbs, last 30 days"><b><?= $v['pct'] === null ? '—' : $v['pct'] . '%' ?></b> helpful <small class="mut">(👍 <?= (int) $v['up'] ?> · 👎 <?= (int) $v['down'] ?>)</small></span></div></div>
  <div class="lrn-cols">
    <div><h3 class="lrn-h">Questions it could not answer</h3><?php if ($L['unanswered']): ?><ul class="lrn-list"><?php foreach ($L['unanswered'] as $r) echo $card($r, 'unanswered'); ?></ul><?php else: ?><p class="sl-empty sm">None right now. When <?= h($d['king']) ?> finds no answer, the question lands here.</p><?php endif; ?></div>
    <div><h3 class="lrn-h">Your team's replies to approve</h3><?php if ($L['suggested']): ?><ul class="lrn-list"><?php foreach ($L['suggested'] as $r) echo $card($r, 'suggested'); ?></ul><?php else: ?><p class="sl-empty sm">None yet. The first reply your team sends in a chat <?= h($d['king']) ?> handed over shows up here.</p><?php endif; ?></div>
  </div>
  <h3 class="lrn-h">Answers <?= h($d['king']) ?> uses <span class="mut sm">(best rated first)</span></h3>
  <?php if ($L['approved']): ?><ul class="lrn-list grid2"><?php foreach ($L['approved'] as $r) echo $card($r, 'approved'); ?></ul><?php else: ?><p class="sl-empty sm">No taught answers yet.</p><?php endif; ?>
  <?php if ($admin): ?><details class="lrn-teach"><summary class="sl-btn ghost sm">Teach a new answer</summary><form class="lrn-form" data-cs-form="teach" data-cs-url="<?= h($LU) ?>" data-cs-reload>
    <input class="sl-in" name="question" placeholder="The question, as a customer would ask it" required><textarea class="sl-in" name="answer" rows="3" placeholder="The answer" required></textarea><div><button type="submit" class="sl-btn sm">Teach <?= h($d['king']) ?></button></div></form></details><?php endif; ?>
  <?php if ($L['badReplies']): ?><h3 class="lrn-h">Replies customers marked 👎</h3><ul class="lrn-list"><?php foreach ($L['badReplies'] as $b): ?><li class="lrn-item"><div class="lrn-a"><?= h(mb_substr($b['body'], 0, 280)) ?><?= mb_strlen($b['body']) > 280 ? '…' : '' ?></div><span class="mut sm"><?= h(sl_ago($b['at'])) ?><?php if ($b['ticket_id']): ?> · <a href="<?= h(sl_route('CsTicket', ['id' => $b['ticket_id']])) ?>">open the chat</a><?php endif; ?></span></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<style>
.lrn{display:flex;flex-direction:column;gap:14px}
.lrn-stats{display:flex;flex-wrap:wrap;gap:6px}.lrn-stats span{padding:6px 10px;border:1px solid var(--line);border-radius:999px;background:var(--field);font-size:13.5px}
.lrn-cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px}
.lrn-h{font-size:14px;font-weight:600;margin:0 0 8px}
.lrn-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:8px}.lrn-list.grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr))}
.lrn-item{border:1px solid var(--line);border-radius:12px;padding:10px 12px;background:var(--field);display:flex;flex-direction:column;gap:8px;min-width:0}
.lrn-q,.lrn-a{display:flex;gap:8px;align-items:flex-start;overflow-wrap:anywhere}.lrn-q{font-weight:500}.lrn-a{color:var(--ink-2);font-size:14.5px}
.lrn-tag{flex:none;width:20px;height:20px;border-radius:6px;display:grid;place-items:center;font-size:11.5px;font-weight:700;background:var(--sky-bg,#e0ecff);color:var(--sky-ink,#1d4ed8)}.lrn-tag.a{background:var(--green-bg,#dcfce7);color:var(--green-ink,#15803d)}
.lrn-form{display:flex;flex-direction:column;gap:8px}.lrn-teach summary{list-style:none;display:inline-flex;cursor:pointer}.lrn-teach[open] summary{margin-bottom:8px}
</style>
<?php endif; ?>
<?php if (empty($L['ready'])): ?><div class="sl-card"><p class="sl-empty">Learning turns on once customer service is set up and <?= $K ?> is set up.</p></div><?php endif; ?>
</section>

<section class="gee-panel" data-gee-panel="activity" role="tabpanel" <?= $tab === 'activity' ? '' : 'hidden' ?>>
<section class="sl-card flush"><div class="row between wrap g8" style="padding:14px 16px"><h2 class="sl-ct">Mr. GEE runs</h2>
<?php $kinds = array_values(array_unique(array_column($d['runs'], 'kind'))); $kn = ['king' => 'Customer chat', 'draft' => 'Reply suggestion', 'summary' => 'Summary', 'refine' => 'Text enhancement', 'classify' => 'Language and tags', 'kb_draft' => 'Article draft']; ?>
<div class="sl-seg boxed" data-gee-kinds><button type="button" class="on" data-kind="">All</button><?php foreach ($kinds as $k): ?><button type="button" data-kind="<?= h($k) ?>"><?= h($kn[$k] ?? ucfirst($k)) ?></button><?php endforeach; ?></div>
<span class="mut sm"><?php foreach ($d['runStats'] as $r): ?><?= h($r['outcome']) ?> <?= (int) $r['n'] ?> · <?php endforeach; ?>last 7 days</span></div>
<div class="sl-tw"><table class="sl-table"><thead><tr><th>When</th><th>Kind</th><th>Ticket</th><th>Outcome</th><th>Model</th><th class="num">Tokens</th><th class="num">Time</th></tr></thead><tbody><?php foreach ($d['runs'] as $r): ?><tr data-kind="<?= h($r['kind']) ?>"><td class="mut"><?= h($r['at']) ?></td><td><?= h($kn[$r['kind']] ?? $r['kind']) ?></td><td><?php if ($r['ticket_id']): ?><a class="mono" href="<?= h(sl_route('CsTicket', ['id' => $r['ticket_id']])) ?>"><?= h($r['ref']) ?></a><?php else: ?>—<?php endif; ?></td><td><span class="sl-pill <?= $r['ok'] ? 'delivered' : 'overdue' ?>"><?= h($r['outcome']) ?></span><?php if ($r['detail']): ?><div class="mut" style="font-size:13.5px"><?= h(mb_substr($r['detail'], 0, 120)) ?></div><?php endif; ?></td><td class="mono sm"><?= h($r['model'] ?: '—') ?></td><td class="num"><?= sl_num($r['tokens']) ?></td><td class="num"><?= $r['ms'] ? sl_num($r['ms']) . ' ms' : '—' ?></td></tr><?php endforeach; ?><?php if (!$d['runs']): ?><tr><td colspan="7"><div class="sl-empty"><span class="sl-tile"><i class="ic i-ai" aria-hidden="true"></i></span>No Mr. GEE runs yet<?= $ready ? '' : ': the provider is not configured' ?>.</div></td></tr><?php endif; ?></tbody></table></div></section>
</section>
</div>
<script>
(function () {
  /* tabs: no reload, the URL keeps ?tab= so a refresh or a shared link lands on the same tab */
  var panels = document.querySelectorAll('[data-gee-panel]');
  function show(t) {
    if (!document.querySelector('[data-gee-panel="' + t + '"]')) return false;
    panels.forEach(function (p) { p.hidden = p.getAttribute('data-gee-panel') !== t; });
    document.querySelectorAll('.gee-tabs [data-gee-tab]').forEach(function (a) { var on = a.getAttribute('data-gee-tab') === t; a.classList.toggle('on', on); a.setAttribute('aria-selected', on ? 'true' : 'false'); });
    var u = new URL(location.href); u.searchParams.set('tab', t); u.hash = ''; history.replaceState(null, '', u);
    return true;
  }
  document.addEventListener('click', function (e) { var a = e.target.closest('[data-gee-tab]'); if (a && show(a.getAttribute('data-gee-tab'))) { e.preventDefault(); window.scrollTo({ top: 0 }); } });
  if (location.hash === '#learning') show('learning');
  /* activity: filter by kind */
  var kinds = document.querySelector('[data-gee-kinds]');
  if (kinds) kinds.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    kinds.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
    var k = b.getAttribute('data-kind');
    document.querySelectorAll('tr[data-kind]').forEach(function (tr) { tr.hidden = k !== '' && tr.getAttribute('data-kind') !== k; });
  });
})();
</script>
<?php if ($admin): ?>
<script>
(function () {
  // Capture phase: this runs before swiftlane.js flips .sl-toggle, so the new state is decided from the state
  // BEFORE the click; the switch is marked busy so swiftlane.js leaves it alone.
  function setSwitch(sw, on) { sw.classList.toggle('on', on); sw.setAttribute('aria-checked', on ? 'true' : 'false'); }
  function save(data, sw, want, reload) {
    if (sw) { setSwitch(sw, want); sw.setAttribute('aria-busy', 'true'); }
    return CS.post(CS.admin, 'settings', data).then(function (j) {
      if (sw) sw.removeAttribute('aria-busy');
      if (!j.success && sw) setSwitch(sw, !want);
      SL.toast(j.success ? 'Saved' : j.message, !j.success);
      if (j.success && reload) setTimeout(function () { location.reload(); }, 300);
    }).catch(function () {
      if (sw) { setSwitch(sw, !want); sw.removeAttribute('aria-busy'); }
      SL.toast(SL.netError, true);
    });
  }
  function flip(sw) {
    if (sw.getAttribute('aria-busy') === 'true') return;
    var want = !sw.classList.contains('on'), key = sw.getAttribute('data-ai-set'), d = {};
    d[key] = want ? 1 : 0;
    if (key === 'copilot_enabled' && want && <?= json_encode($mode === 'off') ?>) d.king_mode = 'copilot';
    save(d, sw, want, key === 'copilot_enabled');
  }
  document.addEventListener('click', function (e) {
    var sw = e.target.closest('[data-ai-set]');
    if (sw) { e.stopPropagation(); flip(sw); return; }
    var m = e.target.closest('[data-ai-mode]');
    if (m && !m.classList.contains('on')) {
      var want = m.getAttribute('data-ai-mode');
      var pick = function () {
      document.querySelectorAll('[data-ai-mode]').forEach(function (b) { b.classList.toggle('on', b === m); b.setAttribute('aria-checked', b === m ? 'true' : 'false'); });
      save(want === 'off' ? { king_mode: 'off' } : { king_mode: want, copilot_enabled: 1 }, null, true, true);
      };
      if (want === 'off') SL.ask('Switch off <?= $K ?>? Customers are then answered by people only, and the team tools stop.', 'Switch off', pick); else pick();
    }
  }, true);
  document.addEventListener('keydown', function (e) {
    var sw = e.target.closest && e.target.closest('[data-ai-set]');
    if (sw && (e.key === ' ' || e.key === 'Enter')) { e.preventDefault(); flip(sw); }
  });
})();
</script>
<?php endif; ?>
</div></div>
