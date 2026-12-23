<?php
/** T-RProblems: report what went wrong at a stop. The choice becomes the note of the existing failed attempt: ajax/sl/delivery_ajax.php op=fail or ajax/sl/rider_ajax.php op=failed. $d = rk_issueData(). */
require __DIR__ . '/_rapp.php';
require __DIR__ . '/_rapp_prob.php';
$slPhone['tab'] = 'Jobs';
if (empty($d['isRider'])) { rx_notRider('Problems'); return; }
$all = rx_stops($d);
$asked = (string) ($_GET['id'] ?? '');
$pick = array_values(array_filter(array_map(fn($p) => rx_find($all, $p['key']), $d['pick'])));
usort($pick, fn($a, $b) => $b['next'] <=> $a['next']);
$s = $d['stop'] ? rx_find($all, $d['stop']['key']) : ($asked === '' ? ($pick[0] ?? null) : null);
$can = $s && ($d['stop'] ? $d['can'] : true);
$say = null;
if (!$can) $say = !$s ? ($asked !== '' ? ['box', 'This job is not on your list', 'It was finished or dispatch moved it.'] : ['check', 'No stop to report', 'You have no stop on the way.'])
    : ($s['state'] === 'failed' ? ['check', 'Dispatch already has this one', 'Keep the parcels until dispatch decides.'] : ($s['state'] === 'done' ? ['check', 'This stop is finished', 'Tell dispatch if something went wrong after it.'] : ['truck', 'This delivery has not started', 'If you cannot take it, tell dispatch.']));
echo rx_probTop($can ? $s['who'] . ', ' . $s['ref'] : 'Report what went wrong'); ?>
<main class="tc fit"><div class="sp2 rx-pb"><?= rx_probs('issue', $d) ?>
<?php if (!$can): ?><section class="pn rx-em"><div class="none"><?= rx_ic($say[0]) ?><b><?= h($say[1]) ?></b><span><?= h($say[2]) ?></span><a class="tbtn pri" href="<?= h(sl_route('RiderChat')) ?>?f=dispatch"><?= rx_ic('message') ?>Message dispatch</a></div><?php foreach (array_slice($pick, 0, 6) as $x) echo rx_row($x, rk_url('issue', $x['key']), false, ''); ?></section>
<?php else:
    $door = $s['src'] === 'request';
    $kinds = array_map(fn($x) => $x, RK_ISSUES);
    if ($s['pickup']) unset($kinds['dam'], $kinds['ref']);
    $kinds['saf'] = ['Unsafe', '', [], 'What happened'];
    $ic = ['ref' => 'x', 'dam' => 'box', 'no' => 'phone', 'adr' => 'pin', 'saf' => 'shield'];
    $say = ['saf' => 'Unsafe to deliver'];
    $first = array_key_first($kinds);
    $wa = $d['contacts'][0]['wa'] ?? ''; ?>
<form class="pn clip rx-is" data-sl-form action="ajax/sl/<?= $door ? 'delivery_ajax.php' : 'rider_ajax.php' ?>" method="post" data-rx-issue data-next="<?= h($s['pickup'] ? sl_route('RiderQueue') : rk_url('return')) ?>"<?= $d['planned'] || $s['rp'] ? ' data-sync="' . (int) $s['id'] . '"' : '' ?>><input type="hidden" name="op" value="<?= $door ? 'fail' : 'failed' ?>"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="note" value="">
<div class="bd"><h2>What went wrong?</h2>
<?php if (count($pick) > 1 || !$d['stop']): ?><nav class="chips" aria-label="Which stop"><?php foreach ($pick as $x): ?><a class="<?= $x['key'] === $s['key'] ? 'on' : '' ?>" href="<?= h(rk_url('issue', $x['key'])) ?>"<?= $x['key'] === $s['key'] ? ' aria-current="true"' : '' ?>><?= h($x['no'] . ' ' . $x['who']) ?></a><?php endforeach; ?></nav><?php endif; ?>
<div class="rx-kd" role="radiogroup" aria-label="What happened"><?php foreach ($kinds as $k => $x): ?><label><input type="radio" name="kind" value="<?= $k ?>" data-say="<?= h($say[$k] ?? $x[0]) ?>"<?= $k === $first ? ' checked' : '' ?>><span><?= rx_ic($ic[$k]) ?><?= h($x[0]) ?></span></label><?php endforeach; ?></div>
<div class="rx-i2"><div><?php foreach ($kinds as $k => [$label, $ask, $opts, $free]): ?><div class="rx-rs" data-rx-kind="<?= $k ?>"<?= $k === $first ? '' : ' hidden' ?>>
<?php if ($opts): ?><label class="fld"><?= h($ask) ?><select<?= $k === $first ? '' : ' disabled' ?>><?php foreach ($opts as $o): ?><option><?= h($o) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<?php if ($k === 'saf'): ?><div class="note bad"><?= rx_ic('shield') ?><span>Leave now. You never need a photo or a reason.</span><a class="tbtn push" href="<?= h(sl_route('RiderSafety')) ?>">Safety</a></div><?php endif; ?>
<label class="fld"><?= h($free) ?><textarea rows="3" maxlength="<?= $door ? 300 : 150 ?>"<?= $k === $first ? '' : ' disabled' ?><?= $opts || $k === 'saf' ? '' : ' required minlength="3"' ?>></textarea></label>
<?php if ($k === 'no' && $s['tel'] !== ''): ?><a class="tbtn wide" href="<?= h($s['tel']) ?>"><?= rx_ic('phone') ?>Call <?= h(strtok($s['who'], ' ')) ?> again</a><?php endif; ?>
<?php if ($k === 'dam' && $wa !== ''): ?><a class="tbtn wide" href="<?= h($wa) ?>" target="_blank" rel="noopener"><?= rx_ic('image') ?>Send dispatch a photo on WhatsApp</a><?php endif; ?>
<?php if ($k === 'adr'): ?><a class="tbtn wide" href="<?= h(sl_route('RiderChat')) ?>?f=dispatch"><?= rx_ic('pin') ?>Ask dispatch for the right place</a><?php endif; ?></div><?php endforeach; ?></div>
<div class="rx-nxt"><h3>What happens next</h3><?= $door ? rx_li('users', 'Dispatch decides', 'They send it out again or cancel it', '', '', '', 'plain') . rx_li('message', strtok($s['who'], ' ') . ' is told', 'They can read what you write', '', '', '', 'plain') : rx_li('note', 'It goes on the record', 'The stop stays on your list', '', '', '', 'plain') ?><?= $s['pickup'] ? '' : rx_li('reply', 'Take it back to the hub', $s['nTxt'], '', rk_url('return')) ?></div></div></div>
<div class="rx-ft"><button type="submit" class="tbtn red rx-go">Send report to dispatch</button></div></form>
<?php endif; ?></div></main>
