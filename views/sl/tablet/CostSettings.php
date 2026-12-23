<?php
/** T-RunningCosts: what it costs to run, by kind and line by line (cost_settings). $d = views/sl/data/costs.php; saves through ajax/sl/cost_settings_ajax.php. */
require_once __DIR__ . '/_money.php';
require_once CDP_ROOT . '/helpers/finance_switch.php';
$slPhone['nav'] = 'staff';
$ajax = 'ajax/sl/cost_settings_ajax.php';
$ic = ['infra' => 'cloud', 'messages' => 'message', 'rent' => 'warehouse', 'staff' => 'users', 'fuel' => 'truck', 'software' => 'cpu', 'customs' => 'shield'];
$fin = cdp_financeEnabled();
$add = $fin && $d['ready'] && $d['canEdit'];
$back = sl_phoneMayOpen('cost_management.php') ? 'cost_management.php' : sl_route('SettingsHub');
echo sl_tmCss() . sl_tabletTop('Running costs', '', $add ? '<button type="button" class="tbtn pri" data-sheet="add" aria-haspopup="dialog"><i class="ic i-plus" aria-hidden="true"></i>Add a cost</button>' : '', $back);
if (!$fin || !$d['ready']) { echo '<main class="tc"><section class="pn pad"><div class="none"><i class="ic i-lock" aria-hidden="true"></i><b>' . ($fin ? 'Running costs are not set up yet' : 'Money tools are switched off') . '</b></div></section></main>'; return; }
if ($add) {
    $o = fn(array $a) => implode('', array_map(fn($k, $v) => '<option value="' . h($k) . '">' . h($v) . '</option>', array_keys($a), $a));
    sl_phoneSheet('add', 'Add a cost', '<form class="v2-shb" data-sl-form data-sl-reload method="post" action="' . $ajax . '"><input type="hidden" name="op" value="save"><label class="fld">Name<input name="new[name]" required maxlength="120" placeholder="Office rent" autocomplete="off"></label><div class="tm-2"><label class="fld">Amount<input name="new[amt]" required inputmode="decimal" placeholder="0.00" autocomplete="off"></label><label class="fld">Currency<select name="new[cur]"><option>GHS</option><option>USD</option></select></label></div><div class="tm-2"><label class="fld">Kind<select name="new[cat]">' . $o($d['cats']) . '</select></label><label class="fld">How often<select name="new[freq]">' . $o($d['freqs']) . '</select></label></div><button type="submit" class="tbtn red wide">Save the cost</button></form>');
}
[$sum, $byCat] = sl_tmMonth($d['rows']);
$sent = ['sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'email' => 'E-mail'];
$msg = sl_phoneMayOpen(sl_route('MessageCosts')) ? sl_route('MessageCosts') : '';
?>
<main class="tc"><div class="g">
<section class="pn pad s8" aria-label="Costs"><div class="ph"><h2>What you pay</h2></div><?php if ($d['rows']): ?><div class="tm-ls"><?php foreach ($d['rows'] as $r): ?><div class="lr still"><span class="gi"><i class="ic i-<?= $ic[$r['cat']] ?? 'dollar' ?>" aria-hidden="true"></i></span><span class="tx"><b><?= h($r['name']) ?></b><small><?= h(($d['cats'][$r['cat']] ?? ucfirst($r['cat'])) . ', ' . lcfirst($d['freqs'][$r['freq']] ?? $r['freq'])) ?></small></span><span class="rt"><b><?= h(($r['cur'] === 'USD' ? '$' : 'GH₵') . number_format((float) $r['amt'], fmod((float) $r['amt'], 1) ? 2 : 0)) ?></b></span><?php if ($d['canEdit']): ?><button type="button" class="mx-ib" aria-label="Remove <?= h($r['name']) ?>" data-sl-action="<?= $ajax ?>" data-p-op="delete" data-p-id="<?= $r['id'] ?>" data-sl-confirm="Remove <?= h($r['name']) ?>?" data-sl-reload><i class="ic i-trash" aria-hidden="true"></i></button><?php endif; ?></div><?php endforeach; ?></div><?php else: ?><div class="none"><i class="ic i-dollar" aria-hidden="true"></i><b>No cost added yet</b></div><?php endif; ?></section>
<div class="s4 tm-side"><?php if ($d['rows']): ?><section class="pn pad" aria-label="In a month"><div class="ph"><h2>In a month</h2></div><div class="tm-fig tm-sum"><?= h(implode(' and ', $sum)) ?></div><div class="tm-ls"><?php foreach ($byCat as $c => $v) echo sl_tmRow($ic[$c] ?? 'dollar', $d['cats'][$c] ?? ucfirst($c), '', '<b>' . h(implode(', ', $v)) . '</b>', '', 'plain'); ?></div></section><?php endif; ?>
<?php if ($d['msgCount']): ?><section class="pn pad" aria-label="Messages this month"><div class="ph"><h2>Messages this month</h2></div><div class="tm-ls"><?php foreach ($d['msgCount'] as $m) echo sl_tmRow('message', $sent[$m->channel] ?? ucfirst($m->channel), '', '<b>' . h(sl_num($m->n)) . ' sent</b>', $msg, 'plain'); ?></div></section><?php endif; ?>
<?php if ($d['history']): ?><section class="pn pad" aria-label="Changes"><div class="ph"><h2>Changes</h2></div><div class="tm-ls"><?php foreach ($d['history'] as $x) echo sl_tmRow('clock', str_replace(' → ', ' to ', $x['t']), str_replace(' · ', ', ', $x['who']), '', '', 'plain'); ?></div></section><?php endif; ?></div>
</div></main>
