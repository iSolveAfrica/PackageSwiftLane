<?php
/**
 * M-RIssue: report a stop problem. Each choice writes the note of the existing failed-attempt action:
 * a door delivery -> ajax/sl/delivery_ajax.php op=fail, an assigned shipment or pickup -> ajax/sl/rider_ajax.php op=failed.
 * Left out: photo of the damage, call log, "try again at" times. The system stores none of them.
 */
include __DIR__ . '/_rk.php';
if (empty($d['isRider'])) { ro_notRider(true, 'Report a stop problem'); return; }
$s = $d['stop'];
echo rk_top('Report a stop problem', $s ? implode(' · ', array_unique([$s['name'], $s['ref']])) : '', $s ? $s['open'] : sl_route('RiderQueue'));
if (!$s || !$d['can']):
    if ($s && $s['state'] === 'failed') echo sl_phoneState('check', 'Dispatch already has this one', 'You reported it. Keep the parcels with you until dispatch decides.', [['See what goes back', rk_url('return')], ['Message dispatch', sl_route('RiderChat'), true]], 'wait');
    elseif ($s && $s['state'] === 'done') echo sl_phoneState('check', 'This stop is finished', 'Tell dispatch if something went wrong after the handover.', [['Message dispatch', sl_route('RiderChat')]], 'ok');
    elseif ($s) echo sl_phoneState('truck', 'This delivery has not started', 'If you cannot take it, tell dispatch. They can give it to somebody else.', [['Message dispatch', sl_route('RiderChat')], ['Open the job', $s['href'], true]]);
    else echo sl_phoneState('flag', ($_GET['id'] ?? '') !== '' ? 'This job is not on your list' : 'Which stop?', $d['pick'] ? 'Choose the stop you want to report.' : 'You have no stop on the way to report.', $d['pick'] ? [] : [['See my jobs', sl_route('RiderQueue')]]);
    if ($d['pick'] && !$s): ?>
<section class="mx-card mx-list"><?php foreach ($d['pick'] as $p): ?><?= sl_mxRow($p['pickup'] ? 'download' : 'box', rk_who($p), $p['ref'] . ($p['addr'] !== '' ? ' · ' . $p['addr'] : ''), rk_ch(), rk_url('issue', $p['key'])) ?><?php endforeach; ?></section>
<?php endif; ?>
</main>
<?php return; endif;
$door = $s['src'] === 'request';
$action = $door ? 'ajax/sl/delivery_ajax.php' : 'ajax/sl/rider_ajax.php';
$issues = RK_ISSUES;
if ($s['pickup']) unset($issues['dam'], $issues['ref']);
$first = array_key_first($issues);
$wa = $d['contacts'][0]['wa'] ?? '';
$name = strtok($s['name'], ' ');
$send = '<div class="mx-btns"><button class="mx-btn" type="submit">Send report</button></div>';
$hidden = '<input type="hidden" name="op" value="' . ($door ? 'fail' : 'failed') . '"><input type="hidden" name="id" value="' . (int) $s['id'] . '"><input type="hidden" name="note" value="">';
$attrs = 'class="rk-f" data-sl-form action="' . $action . '" method="post" data-rk-issue data-rk-next="' . h($s['pickup'] ? sl_route('RiderQueue') : rk_url('return')) . '"' . ($d['planned'] ? ' data-rk-sync="' . (int) $s['id'] . '"' : '');
?>
<div class="mx-ban warn"><i class="ic ic-sm i-shield" aria-hidden="true"></i><span>Stop somewhere safe first.</span></div>
<div class="mx-seg" role="tablist" aria-label="What happened" data-v2-tabs><?php foreach ($issues as $k => $x): ?><button type="button" role="tab" id="rk-t-<?= $k ?>" aria-controls="rk-<?= $k ?>" aria-selected="<?= $k === $first ? 'true' : 'false' ?>" class="<?= $k === $first ? 'on' : '' ?>"><?= h($x[0]) ?></button><?php endforeach; ?><button type="button" role="tab" id="rk-t-saf" aria-controls="rk-saf" aria-selected="false">Unsafe</button></div>
<?php foreach ($issues as $k => [$label, $ask, $opts, $free]): ?>
<div class="v2-rest" role="tabpanel" id="rk-<?= $k ?>" aria-labelledby="rk-t-<?= $k ?>"<?= $k === $first ? '' : ' hidden' ?>>
<form <?= $attrs ?> data-rk-kind="<?= h($label) ?>"><?= $hidden ?>
<section class="mx-card mx-form">
<?php if ($opts): ?><label class="mx-f"><small><?= h($ask) ?></small><select class="ro-in" data-rk-why><?php foreach ($opts as $o): ?><option><?= h($o) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<label class="mx-f"><small><?= h($free) ?><?= $opts ? ' (optional)' : '' ?></small><textarea class="ro-in" data-rk-more rows="3" maxlength="<?= $door ? 300 : 150 ?>"<?= $opts ? '' : ' required minlength="3"' ?>></textarea></label>
</section>
<?php if ($k === 'dam' && $wa !== ''): ?><p class="mx-note">Take a photo of the damage and send it to dispatch on WhatsApp. This report has no photo.</p><div class="mx-btns"><a class="mx-btn sec" href="<?= h($wa) ?>" target="_blank" rel="noopener"><i class="ic ic-sm i-image" aria-hidden="true"></i>Send a photo on WhatsApp</a></div><?php endif; ?>
<?php if ($k === 'no'): ?><p class="mx-note">Call twice, a few minutes apart, before you leave.</p><?php if ($s['tel'] !== ''): ?><div class="mx-btns"><a class="mx-btn sec" href="<?= h($s['tel']) ?>"><i class="ic ic-sm i-phone" aria-hidden="true"></i>Call <?= h($name) ?> again</a></div><?php endif; ?><?php endif; ?>
<?php if ($k === 'adr'): ?><div class="mx-btns"><a class="mx-btn sec" href="<?= h(sl_route('RiderChat')) ?>"><i class="ic ic-sm i-pin" aria-hidden="true"></i>Ask dispatch for the right place</a></div><?php endif; ?>
<?= $send ?>
</form>
</div>
<?php endforeach; ?>
<div class="v2-rest" role="tabpanel" id="rk-saf" aria-labelledby="rk-t-saf" hidden>
<?= sl_phoneState('shield', 'Leave now', 'You never need a photo or a reason to leave an unsafe place.', [['Open safety help', sl_route('RiderSafety')]], 'bad') ?>
<form <?= $attrs ?> data-rk-kind="Unsafe to deliver"><?= $hidden ?><div class="mx-btns"><button class="mx-btn sec" type="submit">I am safe. Send the report</button></div></form>
</div>
<div class="mx-sec"><h2>What happens next</h2></div>
<section class="mx-card mx-list">
<?php if ($door): ?><div class="mx-row rk-w"><span class="mx-li"><i class="ic i-users" aria-hidden="true"></i></span><span class="mx-rm"><b>Dispatch decides</b><small>They send it out again or cancel it. It leaves your open stops.</small></span></div>
<div class="mx-row rk-w"><span class="mx-li"><i class="ic i-message" aria-hidden="true"></i></span><span class="mx-rm"><b>The customer is told</b><small>They can read what you write here.</small></span></div>
<?php else: ?><div class="mx-row rk-w"><span class="mx-li"><i class="ic i-note" aria-hidden="true"></i></span><span class="mx-rm"><b>It goes on the record</b><small>The stop stays on your list. You can try again.</small></span></div><?php endif; ?>
<?php if (!$s['pickup']): ?><?= sl_mxRow('reply', 'Take it back to the hub', 'See what goes back and where', rk_ch(), rk_url('return')) ?><?php endif; ?>
</section>
<section class="mx-card mx-kv"><div><span><i class="ic ic-sm i-user" aria-hidden="true"></i>Next to act</span><b><?= $door ? 'Dispatch' : 'You' ?></b></div></section>
</main>
