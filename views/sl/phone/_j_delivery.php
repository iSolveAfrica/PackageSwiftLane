<?php
/**
 * One door-delivery request that waits for the office's price or for the customer's yes (states awaiting_price, quoted):
 * the same block on delivery_request.php (signed in) and delivery_offer.php (signed link).
 * $o: action (endpoint), hidden (the fields that name the request), done (page after approving, '' = the server's redirect),
 *     first (first name), again (page to ask for a new price, '' = cancel does it), signedIn (bool), open (door delivery is switched on).
 */
if (!function_exists('j_dlRequest')) {
    function j_dlRequest(object $r, array $o): string
    {
        $b = json_decode((string) $r->breakdown_json, true) ?: [];
        $n = count(json_decode((string) $r->parcel_json, true) ?: []);
        $wait = $r->state === 'awaiting_price';
        // these times are written by the database clock (NOW()), which may run in another time zone than the site
        $skew = (int) round((strtotime((string) sl_scalar('SELECT NOW()')) - time()) / 60) * 60;
        $at = fn($v) => date('Y-m-d H:i:s', strtotime((string) $v) - $skew);
        $until = $at($r->expires_at);
        $made = $at($r->created_at);
        $exp = !$wait && strtotime($until) <= time();
        $amt = dl_money((int) $r->amount_cents, (string) $r->currency);
        $row = fn($i, $l, $v) => '<div><span><i class="ic ic-sm i-' . $i . '" aria-hidden="true"></i>' . h($l) . '</span><b>' . h($v) . '</b></div>';
        $li = fn($cls, $i, $t, $s) => '<li class="' . $cls . '"><span class="mx-td"><i class="ic ic-sm i-' . $i . '" aria-hidden="true"></i></span><div><b>' . h($t) . '</b><small>' . h($s) . '</small></div></li>';
        $act = 'action="' . h($o['action']) . '" method="post" data-sl-form data-sl-redirect';
        ob_start(); ?>
<section class="mx-hero <?= $wait || $exp ? 'h-warn' : 'h-ok' ?>"><div class="mx-hk">Request DL-<?= (int) $r->id ?><span class="mx-tag"><?= $wait ? 'Waiting for our price' : ($exp ? 'Price expired' : 'Price ready') ?></span></div><b class="mx-hv"><?= $wait ? 'Thanks' . ($o['first'] !== '' ? ', ' . h($o['first']) : '') . '.' : h($amt) ?></b><small><?= $wait ? 'We are working out the price for this spot and will message you when it is ready.' : ($exp ? 'This price ran out on ' . h(sl_date($until, 'j M, H:i')) . '.' : 'To bring ' . ($n === 1 ? 'your parcel' : 'your ' . $n . ' parcels') . ' to your door. No rider is sent until you approve.') ?></small></section>
<section class="mx-card mx-kv"><?= $row('pin', 'Drop-off point', $r->address) . ((int) $r->distance_m > 0 ? $row('route', 'Distance', number_format($r->distance_m / 1000, 1) . ' km by road') : '') . (!empty($b['zone_name']) ? $row('tag', 'Zone', $b['zone_name']) : '') . ($n ? $row('box', 'Parcels', (string) $n) : '') . $row('phone', 'Contact', trim($r->contact_name . ' · ' . $r->contact_phone, ' ·')) . ((string) $r->instructions !== '' ? $row('note', 'Note for the rider', $r->instructions) : '') ?></section>
<?php if (!$wait && !$exp): ?>
<div class="mx-sec"><h2>Your price</h2></div>
<section class="mx-card do-price"><div><small>Delivery price</small><b><?= h($amt) ?></b></div><span class="sl-pill sorting">Held until <?= h(sl_date($until, substr($until, 0, 10) === date('Y-m-d') ? 'H:i' : 'D H:i')) ?></span></section>
<?php if ((int) ($b['base_cents'] ?? 0) > 0 && isset($b['variable_cents'])): ?><section class="mx-card mx-kv"><?= $row('tag', 'Base fee', dl_money((int) $b['base_cents'], (string) $r->currency)) . $row('route', 'For this trip', dl_money((int) $b['variable_cents'], (string) $r->currency)) ?></section><?php endif; ?>
<?php endif; ?>
<?php if (!$wait && !empty($b['note'])): ?><section class="mx-card do-prev"><small>Note from us</small><p><?= h($b['note']) ?></p></section><?php endif; ?>
<?php if (!$wait && !$exp && !$o['open']): ?>
<div class="mx-ban warn" role="status"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span>Door delivery is paused right now, so you cannot approve this price yet. You can still collect with your pickup code.</span></div>
<?php elseif (!$wait && !$exp): ?>
<form class="j-stack" <?= $act ?><?= $o['done'] !== '' ? ' data-dl-done="' . h($o['done']) . '"' : '' ?>><?= $o['hidden'] ?><input type="hidden" name="op" value="approve"><button class="mx-btn go" type="submit"><i class="ic ic-sm i-check" aria-hidden="true"></i>Approve · <?= h($amt) ?></button></form>
<div class="mx-ban info"><i class="ic ic-sm i-info" aria-hidden="true"></i><span>You pay the rider's fee when the parcel reaches you. It is separate from your shipping bill.</span></div>
<?php elseif ($exp): ?>
<div class="mx-ban warn" role="status"><i class="ic ic-sm i-clock" aria-hidden="true"></i><span><?= $o['again'] !== '' ? 'Ask again to get a new price.' : 'Cancel this request, then ask again for a new price.' ?></span></div>
<?php if ($o['again'] !== ''): ?><a class="mx-btn" href="<?= h($o['again']) ?>">Get a new price</a><?php endif; ?>
<?php endif; ?>
<div class="mx-sec"><h2>What happens next</h2></div>
<section class="mx-card"><ol class="mx-tl"><?= $li('todo', 'truck', 'Rider on the way', 'After you approve') . $li($wait ? 'todo' : ($exp ? 'todo' : 'cur'), 'check', 'You approve the price', 'Nothing is sent before this') . $li($wait ? 'cur' : 'done', 'tag', $wait ? 'We set your price' : 'Price set', $wait ? 'In progress · asked ' . sl_ago($made) : $amt) . $li('done', 'pin', 'You chose the spot', sl_date($made, 'j M, H:i')) ?></ol></section>
<button type="button" class="mx-btn bad" data-sheet="jdlc"><i class="ic ic-sm i-x" aria-hidden="true"></i>Change location or cancel</button>
<?= sl_phoneSheet('jdlc', 'Cancel this request?', '<div class="v2-shb"><p style="margin:0 0 12px">To change the spot, cancel and ask again. No rider is sent and there is nothing to pay. Your parcels stay at the hub.</p><form class="j-stack" ' . $act . '>' . $o['hidden'] . '<input type="hidden" name="op" value="cancel"><button class="mx-btn bad" type="submit">Cancel request DL-' . (int) $r->id . '</button><button type="button" class="mx-btn sec" data-sheet-close>Keep it</button></form></div>') ?>
<?php if ($o['signedIn']): ?>
<section class="mx-card mx-list"><a class="mx-row" href="<?= h(sl_route('PickupCodes')) ?>"><span class="mx-li"><i class="ic i-key" aria-hidden="true"></i></span><span class="mx-rm"><b>I want to collect after all</b><small>Show my pickup codes</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a><a class="mx-row" href="support.php?q=<?= rawurlencode('A question about delivery request DL-' . (int) $r->id) ?>"><span class="mx-li"><i class="ic i-headset" aria-hidden="true"></i></span><span class="mx-rm"><b>Ask a question</b><small>Chat with support</small></span><i class="ic ic-sm mx-ch i-right" aria-hidden="true"></i></a></section>
<?php endif; ?>
<?php return (string) ob_get_clean();
    }
}
