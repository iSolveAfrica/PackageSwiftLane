<?php
/** The price of a door delivery that waits: our price is coming, it can be approved, or it ran out. $q = the customer's own row of cdb_delivery_requests. */
if (!function_exists('sl_cuDelivery')) {
    function sl_cuDelivery(object $q, bool $open, string $back = ''): string
    {
        $b = json_decode((string) $q->breakdown_json, true) ?: [];
        $n = count(json_decode((string) $q->parcel_json, true) ?: []);
        $wait = $q->state === 'awaiting_price';
        // these times are written by the clock of the database, which may run in another time zone than the site
        $skew = (int) round((strtotime((string) sl_scalar('SELECT NOW()')) - time()) / 60) * 60;
        $at = fn($v) => date('Y-m-d H:i:s', strtotime((string) $v) - $skew);
        $until = $at($q->expires_at);
        $exp = !$wait && strtotime($until) <= time();
        $cash = fn($c) => str_replace('GHS ', 'GH₵', dl_money((int) $c, (string) $q->currency));
        $id = (int) $q->id;
        $step = fn(string $c, string $i, string $t, string $w) => '<div class="' . $c . '"><i><i class="ic ic-sm i-' . $i . '" aria-hidden="true"></i></i><div><b>' . h($t) . '</b></div><small>' . h($w) . '</small></div>';
        $o = '<div class="cu-hd">' . $back . '<span class="gi cu-gl2"><i class="ic i-' . ($wait ? 'clock' : 'tag') . '" aria-hidden="true"></i></span><div style="flex:1;min-width:0"><h2>' . ($wait ? 'We are working out your price' : h($cash($q->amount_cents))) . '</h2><div class="cu-mu" style="margin-top:4px">Delivery DL-' . $id . '</div></div><span class="sl-pill ' . ($wait ? 'pending' : ($exp ? 'overdue' : 'transit')) . '">' . ($wait ? 'Price coming' : ($exp ? 'Ran out' : 'Your answer')) . '</span></div><div class="cu-bdy" style="padding-top:4px"><div>';
        $o .= '<div class="stp">' . $step('ok', 'check', 'You chose the place', sl_date($at($q->created_at), 'j M, H:i')) . $step($wait ? 'now' : 'ok', $wait ? 'tag' : 'check', $wait ? 'We set the price' : 'Price set', $wait ? 'Now' : $cash($q->amount_cents)) . $step(!$wait && !$exp ? 'now' : '', 'check', 'You approve it', $wait ? '' : ($exp ? 'Ran out ' . sl_date($until, 'j M, H:i') : 'Until ' . sl_date($until, substr($until, 0, 10) === date('Y-m-d') ? 'H:i' : 'D H:i'))) . $step('', 'truck', 'A rider brings it', '') . '</div><div class="cu-side" style="margin-top:20px"><div class="cu-bx"><h3>Bring it to</h3><div>' . h($q->address) . '</div><small class="cu-mu">' . h(trim($q->contact_name . ' · ' . $q->contact_phone, ' ·')) . '</small></div>';
        if ((string) $q->instructions !== '') $o .= '<div class="cu-bx"><h3>Note for the rider</h3><small class="cu-mu">' . h($q->instructions) . '</small></div>';
        $o .= '</div></div><div class="cu-side"><div class="cu-bx">' . ($n ? sl_cuLine('Parcels', (string) $n) : '') . ((int) $q->distance_m > 0 ? sl_cuLine('By road', number_format($q->distance_m / 1000, 1) . ' km') : '') . (!empty($b['zone_name']) ? sl_cuLine('Zone', (string) $b['zone_name']) : '');
        if (!$wait && (int) ($b['base_cents'] ?? 0) > 0 && isset($b['variable_cents'])) $o .= sl_cuLine('Base fee', $cash($b['base_cents'])) . sl_cuLine('This trip', $cash($b['variable_cents']));
        $o .= (!$wait ? sl_cuLine('You pay the rider', $cash($q->amount_cents), 't') : '') . '</div>';
        if (!$wait && !empty($b['note'])) $o .= '<div class="note info"><i class="ic i-message" aria-hidden="true"></i><span>' . h($b['note']) . '</span></div>';
        if (!$wait && !$exp && !$open) $o .= '<div class="note"><i class="ic i-clock" aria-hidden="true"></i><span>Door delivery is paused, so this price cannot be approved now.</span></div>';
        elseif (!$wait && !$exp) $o .= '<form action="ajax/sl/delivery_ajax.php" method="post" data-sl-form data-sl-redirect data-dl-done="' . h(sl_route('DeliveryDone', ['id' => $id])) . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="op" value="approve"><button class="tbtn red wide" type="submit"><i class="ic i-check" aria-hidden="true"></i>Approve ' . h($cash($q->amount_cents)) . '</button></form>';
        elseif ($exp && $open && $q->pricing_mode !== 'direct') $o .= '<a class="tbtn pri wide" href="' . h(sl_route('DeliveryRequest')) . '">Get a new price</a>';
        $o .= '<div class="rowx"><a class="tbtn" style="flex:1" href="' . h(sl_route('PickupCodes')) . '">I collect it</a><a class="tbtn" style="flex:1" href="' . h('support.php?q=' . rawurlencode('A question about delivery request DL-' . $id)) . '">Ask</a></div>'
            . '<button type="button" class="tbtn bad wide" data-sl-action="ajax/sl/delivery_ajax.php" data-p-op="cancel" data-p-id="' . $id . '" data-sl-confirm="Cancel delivery DL-' . $id . '? Your parcels stay at the hub and there is nothing to pay." data-sl-reload>Cancel this delivery</button></div></div>';
        return $o;
    }
}
