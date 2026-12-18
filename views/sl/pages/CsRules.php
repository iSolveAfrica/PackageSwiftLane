<?php
/**
 * CsRules - from docs/handover/artifact-source/CsRules.dc.html (templates, rule cards, channel health).
 * Data: views/sl/data/support.php (sl_csRulesData). Writes: ajax/support/admin_ajax.php (rule_save, rule_status, rule_delete, rule_template, rule_simulate).
 */
if (!isset($d)) { $d = []; }
$admin = $d['isAdmin'];
?>
<?php include CDP_ROOT . '/views/sl/inc/cs_nav.php'; ?>
<div class="sl-head"><div><h1 class="sl-title">Ticket Rules</h1><p class="sl-lede">Route every ticket to the right team without lifting a finger</p></div><div class="row g8 wrap"><?php if ($admin): ?><button class="sl-btn" type="button" data-rule-new><i class="ic ic-sm i-plus" aria-hidden="true"></i>New rule</button><?php endif; ?></div></div>
<?php if (!$admin): ?><div class="sl-banner">Rules are read-only for agents. An administrator can add or change them.</div><?php endif; ?>
<?php $tplNew = array_values(array_filter($d['templates'], fn($t) => !$t['added'])); $tplAdded = array_values(array_filter($d['templates'], fn($t) => $t['added'])); $tplItem = function ($t) use ($admin) { ob_start(); ?><?php if ($admin): ?><button class="tpl" type="button" data-cs-action="rule_template" data-cs-url="ajax/support/admin_ajax.php" data-p-key="<?= h($t['key']) ?>" data-cs-reload<?= $t['added'] ? ' title="Already added as a draft"' : '' ?>><?php else: ?><span class="tpl"><?php endif; ?><span class="sl-tile"><i class="ic <?= h($t['icon']) ?>" aria-hidden="true"></i></span><div class="grow"><div class="fw5"><?= h($t['name']) ?></div><div class="mut sm"><?= h($t['sub']) ?><?= $t['added'] ? ' · added' : '' ?></div></div><i class="ic ic-sm i-<?= $t['added'] ? 'check' : 'right' ?>" aria-hidden="true"></i><?= $admin ? '</button>' : '</span>' ?><?php return ob_get_clean(); }; ?>
<?php if ($tplNew): ?><section class="col g12"><h2 class="sl-ct">Start from a template <span class="mut sm" style="font-weight:400">· <?= count($tplNew) ?> not added yet</span></h2><div class="tpl-grid"><?php foreach ($tplNew as $t) echo $tplItem($t); ?></div></section><?php endif; ?>
<?php if ($tplAdded): ?><details class="rl-tpls"><summary><i class="ic ic-sm i-check" aria-hidden="true"></i><?= count($tplAdded) ?> ready-made <?= count($tplAdded) === 1 ? 'template is' : 'templates are' ?> already in your rules<?= $tplNew ? '' : ' (all of them)' ?>. Show them</summary><div class="tpl-grid"><?php foreach ($tplAdded as $t) echo $tplItem($t); ?></div></details><?php endif; ?>
<div class="split"><section class="a col g12"><?php $rc = array_count_values(array_map(fn($r) => (string) $r['status'], $d['rules'])); ?><div class="row between wrap g8"><h2 class="sl-ct">Your rules <span class="mut sm" style="font-weight:400">· <?= count($d['rules']) ?></span></h2><?php if ($d['rules']): ?><div class="row g8 wrap rl-tools"><div class="sl-search"><i class="ic ic-sm i-search" aria-hidden="true"></i><input type="search" data-rl-q placeholder="Search rules" aria-label="Search rules"></div><div class="sl-seg boxed" data-rl-st><button type="button" class="on" data-st="">All</button><button type="button" data-st="published">Live <?= (int) ($rc['published'] ?? 0) ?></button><button type="button" data-st="draft">Drafts <?= (int) ($rc['draft'] ?? 0) ?></button><button type="button" data-st="paused">Paused <?= (int) ($rc['paused'] ?? 0) ?></button></div></div><?php endif; ?></div><p class="mut sm rl-none" hidden>No rules match.</p><div class="rl-grid"><?php foreach ($d['rules'] as $r): ?><div class="rulecard" data-st="<?= h($r['status']) ?>" data-rule='<?= h(json_encode(array_intersect_key($r, array_flip(['id', 'name', 'kind', 'trigger_event', 'match_mode', 'conditions', 'actions', 'status', 'sort_order', 'stop_processing', 'max_per_ticket', 'version'])), JSON_UNESCAPED_UNICODE)) ?>'><div class="row between"><span class="sl-tile"><i class="ic i-sliders" aria-hidden="true"></i></span><span class="sl-toggle <?= $r['on'] ? 'on' : '' ?>" role="switch" aria-checked="<?= $r['on'] ? 'true' : 'false' ?>" aria-label="Rule on or off" <?= $admin ? 'data-rule-toggle="' . (int) $r['id'] . '"' : 'data-static' ?>></span></div><div class="fw5"><?= h($r['name']) ?> <span class="mut" style="font-weight:400;font-size:14px">· <?= h($r['kind']) ?></span></div><p><?= h($r['sentence']) ?></p><div class="ft"><span><?= h($r['footer']) ?></span><?php if ($admin): ?><span class="row g8"><a class="fw5" href="#" data-rule-edit>Edit</a><a class="fw5" href="#" data-cs-action="rule_delete" data-cs-url="ajax/support/admin_ajax.php" data-p-id="<?= (int) $r['id'] ?>" data-sl-confirm="Delete this rule? Its run history goes with it." data-cs-reload style="color:var(--red-ink)">Delete</a></span><?php endif; ?></div></div><?php endforeach; ?></div><?php if (!$d['rules']): ?><div class="sl-card"><div class="sl-empty"><span class="sl-tile"><i class="ic i-sliders" aria-hidden="true"></i></span>No rules yet. Start from a template above, or write one.</div></div><?php endif; ?></section>
<aside class="b sl-card col g8"><h2 class="sl-ct">Channels</h2><?php foreach ($d['channelsSide'] as $c): ?><div class="dv-row"><span class="chan <?= h($c['cls']) ?>"><i class="ic ic-sm i-<?= h($c['icon']) ?>" aria-hidden="true"></i></span><span class="grow col"><span><?= h($c['label']) ?></span><span class="mut" style="font-size:13.5px"><?= h($c['detail']) ?></span></span><span class="sl-pill <?= h($c['pill']) ?>"><?= h($c['state']) ?></span></div><?php endforeach; ?><a class="sm fw5" href="<?= sl_route('CsChannels') ?>">Channels &amp; teams →</a></aside></div>
<script>
(function () {
  var q = document.querySelector('[data-rl-q]'), seg = document.querySelector('[data-rl-st]'), st = '';
  if (!q || !seg) return;
  function apply() {
    var t = q.value.trim().toLowerCase(), n = 0;
    document.querySelectorAll('.rl-grid .rulecard').forEach(function (c) {
      var show = (!st || c.getAttribute('data-st') === st) && (!t || c.textContent.toLowerCase().indexOf(t) !== -1);
      c.hidden = !show; if (show) n++;
    });
    document.querySelector('.rl-none').hidden = n > 0;
  }
  q.addEventListener('input', apply);
  seg.addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; st = b.getAttribute('data-st'); seg.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); }); apply(); });
})();
</script>
<?php if ($admin): ?>
<div class="sl-dialog" id="rule-dialog" hidden><form class="sl-modal" id="rule-form" role="dialog" aria-label="Rule" style="width:min(760px,100%)" autocomplete="off">
<input type="hidden" name="id" value="0"><input type="hidden" name="version" value="0">
<div class="row g10"><span class="sl-tile"><i class="ic i-sliders" aria-hidden="true"></i></span><div class="col grow"><b class="fw5" id="rule-title">New rule</b><span class="mut sm">A trigger, ALL or ANY conditions, then actions. Test it against a real ticket before publishing.</span></div></div>
<div class="grid cols2" style="gap:10px"><label class="sl-field"><span class="sl-lab">Name</span><input class="sl-in" name="name" required maxlength="160"></label><label class="sl-field"><span class="sl-lab">When</span><label class="sl-sel native"><select name="trigger_event"><?php foreach ($d['vocab']['triggers'] as $k => $l): ?><option value="<?= h($k) ?>"><?= h($l) ?></option><?php endforeach; ?></select><i class="ic ic-sm i-down" aria-hidden="true"></i></label></label></div>
<div class="row between wrap g8"><span class="row g8 sm"><span>Conditions:</span><span class="sl-seg boxed" data-sl-filter-seg><button type="button" class="on" data-match="all">All must match</button><button type="button" data-match="any">Any may match</button></span><input type="hidden" name="match_mode" value="all"></span><button class="sl-btn ghost sm" type="button" data-add-cond>+ Condition</button></div>
<div class="col g6" id="rule-conds"></div>
<div class="row between wrap g8"><span class="sm">Then</span><button class="sl-btn ghost sm" type="button" data-add-act>+ Action</button></div>
<div class="col g6" id="rule-acts"></div>
<div class="grid cols3" style="gap:10px"><label class="sl-field"><span class="sl-lab">Kind</span><label class="sl-sel native"><select name="kind"><option value="automation">Automation</option><option value="routing">Routing</option></select><i class="ic ic-sm i-down" aria-hidden="true"></i></label></label><label class="sl-field"><span class="sl-lab">Max runs per ticket</span><input class="sl-in" name="max_per_ticket" type="number" min="1" max="50" value="1"></label><label class="sl-field"><span class="sl-lab">Order</span><input class="sl-in" name="sort_order" type="number" value="100"></label></div>
<label class="row g8 sm"><span class="sl-toggle" role="switch" aria-checked="false" aria-label="Stop after this rule"><input type="hidden" name="stop_processing" value="0"></span>Stop running later rules when this one matches</label>
<div class="sl-card col g8" style="background:var(--field);padding:12px 14px"><div class="row g8 wrap"><span class="fw5 sm">Dry run</span><input class="sl-in" id="rule-test-ref" placeholder="Ticket reference, e.g. CS-7KQ4M2" style="width:220px"><button class="sl-btn ghost sm" type="button" id="rule-test">Test</button></div><div class="sm" id="rule-test-out" style="white-space:pre-wrap"></div></div>
<div class="row g8"><button type="submit" class="sl-btn" data-status="published"><i class="ic ic-sm i-check" aria-hidden="true"></i>Save and publish</button><button type="submit" class="sl-btn ghost" data-status="draft">Save as draft</button><button type="button" class="sl-btn ghost" data-sl-close>Cancel</button></div>
</form></div>
<script>window.CS_RULE_VOCAB = <?= json_encode($d['vocab'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;</script>
<?php endif; ?>
</div></div>
