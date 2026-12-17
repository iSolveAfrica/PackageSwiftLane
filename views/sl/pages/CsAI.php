<?php
/**
 * CsAI - from docs/handover/artifact-source/CsAI.dc.html: the AI for customers (Mr. GEE) and the agent copilot.
 * Data: views/sl/data/support.php (sl_csAiData: cdb_cs_settings king_* / copilot_enabled, cdb_cs_ai_runs).
 * Writes: ajax/support/admin_ajax.php action=settings (administrators). Never shows invented answers:
 * the demo boxes show real recent runs or a "not configured" state.
 */
if (!isset($d)) { $d = []; }
$s = $d['settings'];
$admin = $d['isAdmin'];
$ready = $d['aiReady'];
$agentOn = $s['king_mode'] === 'customer';
$copOn = $s['king_mode'] !== 'off' && $s['copilot_enabled'] === '1';
$tg = function (string $key, bool $on, string $label) use ($admin) {
    return '<span class="sl-toggle ' . ($on ? 'on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="' . h($label) . '" ' . ($admin ? 'data-ai-key="' . h($key) . '"' : 'data-static') . '></span>';
};
?>
<div class="sl-head"><div><h1 class="sl-title"><?= h($d['king']) ?></h1><p class="sl-lede">Let <?= h($d['king']) ?> handle the repeatable parts of support · <?= h($d['king']) ?> uses <?= h($d['providerLabel']) ?><?= $d['model'] ? ' · ' . h($d['model']) : '' ?></p></div><div class="row g8 wrap"><?php if ($admin): ?><button class="sl-btn" type="button" data-ai-all <?= $ready ? '' : 'aria-disabled="true"' ?>><i class="ic ic-sm i-spark" aria-hidden="true"></i>Turn on all</button><?php endif; ?></div></div>
<div class="cs-tabs"><?php foreach ($d['tabs'] as $t): ?><a class="<?= $t['on'] ? 'on' : '' ?>" href="<?= h($t['href']) ?>"><?= h($t['label']) ?></a><?php endforeach; ?></div>
<?php if (!$ready): ?><div class="sl-banner warn"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span><b class="fw5">AI provider not configured.</b> <?= h($d['king']) ?> and the copilot stay off until a super admin sets the provider, API key and model in the <a href="<?= sl_route('AiCenter') ?>">AI centre</a>. Customers are answered by people meanwhile.</span></div><?php endif; ?>
<div class="grid cols3">
<div class="aicard"><div class="row between"><span class="sl-tile"><i class="ic i-cog" aria-hidden="true"></i></span><?= $tg('agent', $agentOn, $d['king'] . ' for customers') ?></div><h3><?= h($d['king']) ?> for customers</h3><p>Answers customers in the web chat from their own records and published help, then hands over to a person when needed, when asked, or when unsure.</p><div class="demo"><?php if ($d['runs'] && ($k = array_values(array_filter($d['runs'], fn($r) => $r['kind'] === 'king')))): ?><b>Last answer</b> <?= h($k[0]['at']) ?> · <?= h($k[0]['outcome']) ?><?= $k[0]['ref'] ? ' · ' . h($k[0]['ref']) : '' ?><?php else: ?>No customer chats answered yet. Mode: <b><?= h(['off' => 'Off', 'copilot' => 'Helps agents only', 'customer' => 'Answers customers'][$s['king_mode']] ?? $s['king_mode']) ?></b>.<?php endif; ?></div><div class="row g8"><a class="sl-btn ghost sm" href="support.php">Try the agent</a><?php if ($admin): ?><button class="sl-btn ghost sm" type="button" data-sl-open="ai-limits">Set limits</button><?php endif; ?></div></div>
<div class="aicard"><div class="row between"><span class="sl-tile"><i class="ic i-reply" aria-hidden="true"></i></span><?= $tg('copilot', $copOn, 'Reply suggestions') ?></div><h3>Reply suggestions</h3><p>Reads the conversation (never the private notes) and drafts a reply your team edits and sends. Nothing is sent by the AI on its own.</p><div class="demo"><?php foreach (array_slice(cdp_csCanned($d['uid']), 0, 2) as $c): ?><span class="aipill"><?= h($c['title']) ?></span> <?php endforeach; ?><?= $copOn && $ready ? '' : '<span class="mut">Off</span>' ?></div><div class="row g8"><a class="sl-btn ghost sm" href="<?= sl_route('CsInbox', ['view' => 'mine']) ?>">Review suggestions</a></div></div>
<div class="aicard"><div class="row between"><span class="sl-tile"><i class="ic i-file" aria-hidden="true"></i></span><?= $tg('copilot', $copOn, 'Ticket summary') ?></div><h3>Ticket summary</h3><p>Long threads become a few lines for the next teammate, saved on the ticket.</p><div class="demo"><?php $sum = sl_scalar("SELECT summary FROM cdb_cs_tickets WHERE summary IS NOT NULL AND summary <> '' ORDER BY updated_at DESC", [], ''); ?><?= $sum ? h(mb_substr($sum, 0, 140)) : 'No summaries written yet.' ?></div><div class="row g8"><a class="sl-btn ghost sm" href="<?= sl_route('CsInbox') ?>">Open a ticket</a></div></div>
<div class="aicard"><div class="row between"><span class="sl-tile"><i class="ic i-wand" aria-hidden="true"></i></span><?= $tg('copilot', $copOn, 'Text enhancements') ?></div><h3>Text enhancements</h3><p>Rephrase, shorten, soften, fix spelling or translate before you hit send. Preview only.</p><div class="demo"><span class="aipop" style="width:100%"><?php foreach (array_slice(cdp_csRefineModes(), 0, 2) as $l): ?><a><i class="ic ic-sm i-wand" aria-hidden="true"></i><?= h($l) ?></a><?php endforeach; ?></span></div><div class="row g8"><a class="sl-btn ghost sm" href="<?= sl_route('CsInbox') ?>">Open in composer</a></div></div>
<div class="aicard"><div class="row between"><span class="sl-tile"><i class="ic i-lang" aria-hidden="true"></i></span><?= $tg('copilot', $copOn, 'Language detection') ?></div><h3>Language detection</h3><p>Spots the customer's language; a language set by hand is never overwritten.</p><div class="demo">Answers in: <?= h(implode(', ', array_map(fn($x) => cdp_csLanguages()[trim($x)] ?? $x, explode(',', $s['languages'])))) ?></div><div class="row g8"><?php if ($admin): ?><button class="sl-btn ghost sm" type="button" data-sl-open="ai-limits">Choose languages</button><?php endif; ?></div></div>
<div class="aicard"><div class="row between"><span class="sl-tile"><i class="ic i-hash" aria-hidden="true"></i></span><?= $tg('copilot', $copOn, 'Tag suggestions') ?></div><h3>Tag suggestions</h3><p>Proposes tags and a category so routing rules fire correctly.</p><div class="demo"><?php foreach (sl_rows('SELECT tag FROM cdb_cs_ticket_tags GROUP BY tag ORDER BY COUNT(*) DESC LIMIT 3') as $tgx): ?><span class="tg">#<?= h($tgx->tag) ?></span> <?php endforeach; ?></div><div class="row g8"><a class="sl-btn ghost sm" href="<?= sl_route('CsRules') ?>">Manage rules</a></div></div>
</div>
<?php
/* What Mr. GEE is learning (helpers/support_learn.php): questions it could not answer, staff replies to approve,
   the answers it uses, and customers' thumbs. Writes: ajax/support/learn_ajax.php (customer service administrators). */
$L = $d['learn'] ?? ['ready' => false];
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
<section class="sl-card flush"><div class="row between" style="padding:14px 16px"><h2 class="sl-ct">Recent AI runs</h2><span class="mut sm"><?php foreach ($d['runStats'] as $r): ?><?= h($r['outcome']) ?> <?= (int) $r['n'] ?> · <?php endforeach; ?>last 7 days</span></div><div class="sl-tw"><table class="sl-table"><thead><tr><th>When</th><th>Kind</th><th>Ticket</th><th>Outcome</th><th>Model</th><th class="num">Tokens</th><th class="num">Time</th></tr></thead><tbody><?php foreach ($d['runs'] as $r): ?><tr><td class="mut"><?= h($r['at']) ?></td><td><?= h($r['kind']) ?></td><td><?php if ($r['ticket_id']): ?><a class="mono" href="<?= h(sl_route('CsTicket', ['id' => $r['ticket_id']])) ?>"><?= h($r['ref']) ?></a><?php else: ?>—<?php endif; ?></td><td><span class="sl-pill <?= $r['ok'] ? 'delivered' : 'overdue' ?>"><?= h($r['outcome']) ?></span><?php if ($r['detail']): ?><div class="mut" style="font-size:13.5px"><?= h(mb_substr($r['detail'], 0, 80)) ?></div><?php endif; ?></td><td class="mono sm"><?= h($r['model'] ?: '—') ?></td><td class="num"><?= sl_num($r['tokens']) ?></td><td class="num"><?= $r['ms'] ? sl_num($r['ms']) . ' ms' : '—' ?></td></tr><?php endforeach; ?><?php if (!$d['runs']): ?><tr><td colspan="7"><div class="sl-empty"><span class="sl-tile"><i class="ic i-ai" aria-hidden="true"></i></span>No AI runs yet<?= $ready ? '' : ': the provider is not configured' ?>.</div></td></tr><?php endif; ?></tbody></table></div></section>
<?php if ($admin): ?>
<div class="sl-dialog" id="ai-limits" hidden><form class="sl-modal" data-cs-form="settings" data-cs-url="ajax/support/admin_ajax.php" data-cs-reload role="dialog" aria-label="AI limits" style="width:min(680px,100%)"><b class="fw5"><?= h($d['king']) ?> settings</b>
<div class="grid cols2" style="gap:10px"><label class="sl-field"><span class="sl-lab">Name</span><input class="sl-in" name="king_name" value="<?= h($s['king_name']) ?>" maxlength="40"></label><label class="sl-field"><span class="sl-lab">Mode</span><label class="sl-sel native"><select name="king_mode"><option value="off" <?= $s['king_mode'] === 'off' ? 'selected' : '' ?>>Off</option><option value="copilot" <?= $s['king_mode'] === 'copilot' ? 'selected' : '' ?>>Helps agents only</option><option value="customer" <?= $s['king_mode'] === 'customer' ? 'selected' : '' ?> <?= $ready ? '' : 'disabled' ?>>Answers customers<?= $ready ? '' : ' (needs a provider key)' ?></option></select><i class="ic ic-sm i-down" aria-hidden="true"></i></label></label></div>
<label class="sl-field"><span class="sl-lab">Greeting</span><textarea class="sl-in" name="king_greeting" rows="2"><?= h($s['king_greeting']) ?></textarea></label>
<label class="sl-field"><span class="sl-lab">House rules</span><textarea class="sl-in" name="king_instructions" rows="2"><?= h($s['king_instructions']) ?></textarea></label>
<div class="grid cols3" style="gap:10px"><label class="sl-field"><span class="sl-lab">Turns before handover</span><input class="sl-in" type="number" min="1" name="king_max_turns" value="<?= h($s['king_max_turns']) ?>"></label><label class="sl-field"><span class="sl-lab">Lookups per answer</span><input class="sl-in" type="number" min="1" name="king_max_rounds" value="<?= h($s['king_max_rounds']) ?>"></label><label class="sl-field"><span class="sl-lab">Answers per day (0 = no cap)</span><input class="sl-in" type="number" min="0" name="king_daily_budget" value="<?= h($s['king_daily_budget']) ?>"></label></div>
<label class="sl-field"><span class="sl-lab">Languages (codes, comma separated)</span><input class="sl-in" name="languages" value="<?= h($s['languages']) ?>"><span class="sl-hint"><?= h(implode(', ', array_map(fn($k, $v) => "$k = $v", array_keys(cdp_csLanguages()), cdp_csLanguages()))) ?></span></label>
<label class="sl-field"><span class="sl-lab">Shown while waiting for a person</span><textarea class="sl-in" name="offline_note" rows="2"><?= h($s['offline_note']) ?></textarea></label>
<div class="row g8"><button type="submit" class="sl-btn">Save</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div></form></div>
<script>
(function () {
  // The switch's new state is decided here, from its state BEFORE the click.
  // This listener runs in the capture phase, so it always sees the switch
  // before swiftlane.js flips it (that file loads after this page, so a
  // plain listener here used to read the old state and save it back: the
  // Mr. GEE switch "would not turn on").
  function setSwitch(sw, on) { sw.classList.toggle('on', on); sw.setAttribute('aria-checked', on ? 'true' : 'false'); }
  function save(data, sw, want) {
    // Flip it now and mark it busy: swiftlane.js skips busy switches, so it
    // cannot flip it a second time.
    if (sw) { setSwitch(sw, want); sw.setAttribute('aria-busy', 'true'); }
    CS.post(CS.admin, 'settings', data).then(function (j) {
      if (!j.success && sw) { setSwitch(sw, !want); sw.removeAttribute('aria-busy'); }
      SL.toast(j.success ? 'Saved' : j.message, !j.success);
      if (j.success) setTimeout(function () { location.reload(); }, 300);
    }).catch(function () {
      if (sw) { setSwitch(sw, !want); sw.removeAttribute('aria-busy'); }
      SL.toast('Network error. Please try again.', true);
    });
  }
  document.addEventListener('click', function (e) {
    var sw = e.target.closest('[data-ai-key]');
    if (sw) {
      if (sw.getAttribute('aria-busy') === 'true') return;
      var want = !sw.classList.contains('on'), key = sw.getAttribute('data-ai-key');
      if (key === 'agent') save({ king_mode: want ? 'customer' : 'copilot' }, sw, want);
      else save(want ? { copilot_enabled: 1, king_mode: '<?= $s['king_mode'] === 'off' ? 'copilot' : h($s['king_mode']) ?>' } : { copilot_enabled: 0 }, sw, want);
      return;
    }
    if (e.target.closest('[data-ai-all]')) save({ king_mode: 'customer', copilot_enabled: 1 });
  }, true);
})();
</script>
<?php endif; ?>
