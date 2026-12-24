<?php
/**
 * T-Approvals: the requests, the chosen one, and the answer beside it. $d: views/sl/data/phone_admin.php pa_approvals(); tab = all|money|people|done, sel = key.
 * dataJs/sl/phone/admin.js posts the answer to the endpoint that owns the request; those endpoints check the right to decide again.
 */
require_once CDP_ROOT . '/views/sl/phone/_l.php';
require_once __DIR__ . '/_mg.php';
$slPhone['nav'] = pa_isManager() ? 'admin' : 'staff';
$slPhone['scripts'][] = 'dataJs/sl/phone/admin.js';
$items = $d['items'];
$sets = ['all' => $items, 'money' => array_values(array_filter($items, fn($i) => $i['g'] === 'money')), 'people' => array_values(array_filter($items, fn($i) => $i['g'] === 'people'))];
if (!cdp_financeEnabled() && !$sets['money']) unset($sets['money']);
$tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : 'all';
if ($tab !== 'done' && !isset($sets[$tab])) $tab = 'all';
$list = $sets[$tab] ?? [];
$key = is_string($_GET['sel'] ?? null) ? $_GET['sel'] : '';
$it = null;
foreach ($list as $i) if ($i['key'] === $key) $it = $i;
$it = $it ?? ($list[0] ?? null);
$url = fn(string $t) => sl_url(['tab' => $t === 'all' ? null : $t, 'sel' => null]);
$chips = [];
foreach (['all' => 'All', 'money' => 'Money', 'people' => 'People'] as $k => $l) if (isset($sets[$k])) $chips[] = [$l, $url($k), $k === $tab, count($sets[$k])];
$chips[] = ['Decided', $url('done'), $tab === 'done', null];
$age = fn(string $at) => $at !== '' ? ucfirst(str_replace(' ago', '', sl_ago($at))) : '';
$past = $d['past'];
$pastRows = fn(int $n) => implode('', array_map(fn($p) => mg_row($p[0], $p[1], sl_ago($p[2]), ['tone' => 'plain', 'pill' => [$p[4], $p[3] ? 'delivered' : 'overdue']]), array_slice($past, 0, $n)));
$more = mg_more([sl_deskPage('staffhub') !== '' ? ['icon' => 'warehouse', 'label' => 'Staff and branches', 'sub' => 'Ask for an approval', 'href' => sl_deskPage('staffhub')] : [], sl_moduleEnabled('hrm') ? ['icon' => 'calendar', 'label' => 'All leave', 'href' => 'hrm.php?view=leave'] : []]);
$facts = $it ? array_map(fn($l) => [$l[1], $l[2]], $it['lines']) : [];
$say = '';
foreach ($facts as $k => $x) if (in_array($x[0], ['Details', 'Reason', 'Note'], true)) { $say = (string) $x[1]; unset($facts[$k]); } // their own words stand apart from the facts
if ($it && $it['kind'] === 'claim' && ($c = sl_row('SELECT order_track, declared_value, insured_value, offer_amount, status, created_at, notes FROM cdb_insurance_claims WHERE id = :i', [':i' => (int) substr($it['key'], 1)]))) {
    $facts = array_merge([['Customer', $it['who']], ['Parcel', (string) $c->order_track], ['Sent in', sl_date($c->created_at, 'j M Y')], ['State', $c->status === 'reviewing' ? 'Being looked at' : 'Reported']],
        cdp_financeEnabled() ? [['Declared value', sl_moneyExact($c->declared_value)], ['Insured for', sl_moneyExact($c->insured_value)], $c->offer_amount !== null ? ['Offered', sl_moneyExact($c->offer_amount)] : null] : []);
    $say = trim((string) $c->notes);
}
$big = null; // the figure or the days a decision is about
foreach ($facts as $k => $x) if ($x && in_array($x[0], ['Amount', 'Take-home', 'Days', 'When', 'Hours'], true)) { $big = $x; unset($facts[$k]); break; }
?>
<?= mg_css() ?>
<?= mg_top('Approvals', $d['n'] ? pa_n($d['n'], 'request') . ' waiting for you' : 'Nothing is waiting for you', $more) ?>
<main class="tc fit"><div class="sp3">
<section class="pn tl" aria-label="Requests" data-tb-part="list"><div class="top"><?= mg_chips($chips, 'Which requests', 'mg-tight') ?></div><div class="rows" data-tb-scroll="rows">
<?php if ($tab === 'done'): ?><?= $past ? $pastRows(30) : mg_none('clock', 'Nothing decided yet') ?>
<?php else: foreach ($list as $i) echo mg_row($i['icon'], $i['title'], $i['sub'], ['href' => sl_url(['sel' => $i['key']]), 'attrs' => 'data-tb-swap', 'on' => $it && $i['key'] === $it['key'], 'tone' => $i['g'] === 'people' ? 'blue' : ($i['own'] ? 'plain' : ''), 'right' => $i['own'] ? '<span class="sl-pill plain">Not you</span>' : '<span class="rt">' . h($age($i['at'])) . '</span>']);
if (!$list) echo mg_none('check', 'Nothing is waiting'); endif; ?>
</div></section>
<?php if (!$it): ?>
<section class="pn scr mg-fit" data-tb-part="detail"><?php if ($tab === 'done' || !$past): ?><?php if ($tab === 'done' && $past): $yes = count(array_filter($past, fn($p) => $p[3])); ?><div class="ph in"><h2>Decided by you</h2></div><div class="mg-in"><?= mg_kv([['Approved', sl_num($yes)], ['Refused', sl_num(count($past) - $yes)], ['Last one', ucfirst(sl_ago($past[0][2]))]], 'c3') ?></div><?php else: ?><?= mg_none('check', 'Nothing is waiting') ?><?php endif; ?><?php else: ?><div class="ph in"><h2>Decided by you</h2></div><div class="mg-rows"><?= $pastRows(8) ?></div><?php endif; ?></section>
<section class="pn scr mg-off" data-tb-part="side"></section>
<?php else: ?>
<section class="pn scr mg-fit" aria-label="Request" data-tb-part="detail"><div class="mg-h"><?= mg_up() ?><span class="gi<?= $it['g'] === 'people' ? ' blue' : '' ?>"><i class="ic i-<?= h($it['icon']) ?>" aria-hidden="true"></i></span><div><h2><?= h($it['title']) ?></h2><small><?= h($it['sub']) ?></small></div><?php if ($it['at'] !== ''): ?><span class="sl-pill <?= $it['own'] ? 'plain' : 'pending' ?>"><?= h($it['own'] ? 'Not you' : $age($it['at'])) ?></span><?php endif; ?></div>
<div class="mg-in">
<?php if ($big): ?><div class="hero"><small><?= h($big[0]) ?></small><h2><?= h($big[1]) ?></h2></div><?php endif; ?>
<?= mg_kv(array_values(array_filter($facts))) ?>
<?php if ($say !== ''): ?><div class="mg-quote"><?= nl2br(h($say)) ?></div><?php endif; ?>
<?php if (!empty($it['more'])): ?><a class="tbtn" href="<?= h($it['more'][0]) ?>" data-tb-pane><i class="ic i-receipt" aria-hidden="true"></i><?= h($it['more'][1]) ?></a><?php endif; ?>
</div>
<?php if ($past): ?><div class="mg-past"><div class="ph in" style="border-top:1px solid var(--line)"><h2>Decided by you</h2><a class="lk" data-tb-swap href="<?= h($url('done')) ?>">All</a></div><div class="mg-rows"><?= $pastRows(4) ?></div></div><?php endif; ?>
</section>
<section class="pn clip mg-fit" aria-label="Your answer" data-tb-part="side"><div class="in-scr"><div class="ph in"><h2><?= $it['own'] ? 'Someone else decides' : 'Decide' ?></h2></div><div class="mg-in">
<?php if ($it['who'] !== ''): ?><div class="rowx"><span class="av" aria-hidden="true"><?= h(sl_initials($it['who'])) ?></span><span class="tx"><b><?= h($it['who']) ?></b><?php if ($it['at'] !== ''): ?><small><?= h('Since ' . sl_date($it['at'], 'j M, H:i')) ?></small><?php endif; ?></span></div><?php endif; ?>
<?php if ($it['own']): ?><div class="note info"><i class="ic i-shield" aria-hidden="true"></i><span>You can’t approve what you asked for or prepared yourself.</span></div>
<?php elseif ($it['href'] === ''): ?><form class="col" style="gap:14px" data-lx-decide data-url="<?= h($it['url']) ?>" data-yes="<?= h(json_encode($it['yes'])) ?>" data-no="<?= h(json_encode($it['no'])) ?>" data-note="<?= h($it['note']) ?>"<?= $it['needNo'] ? ' data-need-no' : '' ?>>
<?php if ($it['note'] !== ''): ?><label class="fld"><?= $it['needNo'] ? 'Reason, needed when you say no' : 'Note, if you like' ?><textarea name="note-<?= h($it['key']) ?>" rows="3" maxlength="250"></textarea></label><?php endif; ?>
<?php if ($it['warn'] !== ''): ?><small style="color:var(--muted);font-size:14px;line-height:1.4"><?= h($it['warn']) ?></small><?php endif; ?>
<p class="mg-err" data-lx-err role="alert" hidden></p><button type="submit" class="tbtn pri wide" value="yes"><?= h($it['yesText']) ?></button><button type="submit" class="tbtn wide" value="no"><?= h($it['noText']) ?></button></form><?php endif; ?>
<?php if ($d['hidden']): ?><div class="note info"><i class="ic i-info" aria-hidden="true"></i><span><?= h(pa_n($d['hidden'], 'money request')) ?> will show again when Finance is switched on.</span></div><?php endif; ?>
</div></div><?php if (!$it['own'] && $it['href'] !== ''): ?><div class="foot"><a class="tbtn pri wide" href="<?= h($it['href']) ?>" data-tb-pane>Open and decide</a></div><?php endif; ?></section>
<?php endif; ?>
</div></main>
