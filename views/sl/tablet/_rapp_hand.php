<?php
/**
 * The handover of one stop on one screen: who, the customer's code, a photo, the name and the fee. Used by Proof, the page of a
 * door delivery (?step=proof) and the page of an assigned shipment (driver_app.php?job=ID). Same fields and endpoints as the phone:
 *   door delivery  ajax/sl/delivery_ajax.php op=deliver
 *   shipment       ajax/pickup_code/pickup_code_ajax.php when a code is typed, then ajax/courier/add_courier_delivered_ajax.php
 *   pickup         ajax/sl/rider_ajax.php op=collected
 * The steps, the keypad and the photo preview are dataJs/sl/tablet/rider.js.
 */
if (!function_exists('rx_hand')) {
    function rx_hand(array $s, bool $codesOn = true): string
    {
        global $d;
        $kind = $s['src'] === 'request' ? 'door' : ($s['pickup'] ? 'collect' : 'order');
        $one = $s['n'] < 2;
        $code = $kind === 'door' || ($kind === 'order' && $codesOn);
        $held = count(rk_heldParcels($s));
        $first = strtok($s['who'], ' ');
        $fee = $kind === 'door' && $s['fee'] > 0;
        $steps = array_filter(['code' => $code ? ($kind === 'door' ? 'Code' : 'Code, if they have one') : '', 'photo' => $kind === 'door' ? 'Photo' : 'Photo, if you can', 'name' => 'Name', 'fee' => $fee ? $s['feeTxt'] : '']);
        $step = '';
        foreach ($steps as $k => $l) $step .= '<li data-rx-step="' . $k . '"' . (in_array($k, ['code', 'photo'], true) && $kind !== 'door' ? ' data-free' : '') . '><i>' . rx_ic('check', 'ic-sm') . '</i>' . h($l) . '</li>';
        $kv = '';
        foreach (array_slice(rx_parcels($s), 0, 3) as [$a, $b, , , $mono]) $kv .= '<div><small>' . h($mono ? 'Parcel' : $a) . '</small><b' . ($mono ? ' class="mono"' : '') . '>' . h($mono ? $a : $b) . '</b>' . ($mono && $b !== '' ? '<small>' . h($b) . '</small>' : '') . '</div>';
        if ($s['n'] > 3) $kv .= '<div><small>And</small><b>' . ($s['n'] - 3) . ' more</b></div>';
        $wrong = '<a class="tbtn rx-big rx-wr" href="' . h(rk_url('issue', $s['key'])) . '">' . rx_ic('alert') . 'Something is wrong</a>';
        $who = '<section class="pn rx-wh" aria-label="Customer"><div class="rowx"><span class="av">' . h($s['ini'] ?? sl_initials($s['who'])) . '</span><span class="tx wr"><b>' . h($s['who']) . '</b><small>' . h($s['addr'] !== '' ? strtok($s['addr'], ',') : $s['ref']) . '</small></span>' . '<span class="rx-rh">' . rx_reach($s) . '</span></div>'
            . '<div class="kv c1 only-ls">' . $kv . '</div><ol class="rx-st">' . $step . '</ol>' . ($s['note'] !== '' ? '<p class="rx-nt">' . h($s['note']) . '</p>' : '')
            . '</section><div class="rx-do">' . $wrong . '<button type="submit" class="tbtn red rx-big">' . ($kind === 'collect' ? 'Mark collected' : 'Complete delivery') . '</button><p class="rx-bad" data-rx-bad role="alert" tabindex="-1" hidden></p></div>';
        if ($held) return '<div class="rx-hf rx-stop"><section class="pn"><div class="none">' . rx_ic('lock') . '<b>Do not hand over yet</b><span>Accounts has a hold on ' . ($held === 1 ? 'a parcel' : $held . ' parcels') . ' for ' . h($s['who']) . '.</span><a class="tbtn red" href="' . h(rk_url('hold', $s['key'])) . '" data-tb-pane>See the hold</a>' . '</div></section></div>';
        $keys = '';
        foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $n) $keys .= '<button type="button" data-rx-key="' . $n . '">' . $n . '</button>';
        $keys .= '<button type="button" class="t" data-rx-key="clear">Clear</button><button type="button" data-rx-key="0">0</button><button type="button" class="t" data-rx-key="back">Delete</button>';
        $pad = $code ? '<section class="pn rx-cd" aria-label="Customer code"><h2>Customer code</h2>' . ($one || $kind !== 'door'
            ? '<label class="rx-bx"><input name="code" aria-label="Customer code, 6 digits" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="' . ($kind === 'door' ? 'off' : 'one-time-code') . '"' . ($kind === 'door' ? ' required' : '') . '>' . str_repeat('<span aria-hidden="true"></span>', 6) . '</label>'
            : '<label class="rx-mc"><input name="code" aria-label="Customer codes" inputmode="numeric" maxlength="350" pattern="[0-9]{6}( *, *[0-9]{6})*" placeholder="6 digits" autocomplete="off" required data-many="' . (int) $s['n'] . '"></label><small class="rx-say">Different codes go one after the other.</small>') . '<div class="rx-ky">' . $keys . '</div></section>' : '';
        $photo = '<section class="pn rx-ph" aria-label="Photo"><h2>' . ($kind === 'collect' ? 'Photo of the parcel' : 'Photo at the door') . '</h2><label class="rx-cm"><img alt="The photo you took" data-rx-prev hidden><span class="sh" aria-hidden="true">' . rx_ic('image') . '</span><b data-rx-photo-say>Take a photo</b><input type="file" name="' . ($kind === 'order' ? 'miarchivo' : 'photo') . '" accept="image/jpeg,image/png,image/webp" capture="environment"' . ($kind === 'door' ? ' required' : '') . ' aria-label="Take a photo"></label></section>';
        $name = '<section class="pn rx-nm" aria-label="' . ($kind === 'collect' ? 'Who handed it over' : 'Who received it') . '"><label class="fld">' . ($kind === 'collect' ? 'Who handed it over' : 'Who received it') . '<span class="rowx"><input name="' . ['door' => 'receiver', 'order' => 'person_receives', 'collect' => 'person'][$kind] . '" required minlength="2" maxlength="150" autocomplete="off" placeholder="Full name">' . ($kind === 'collect' ? '' : '<button type="button" class="tbtn" data-rx-name="' . h($s['who']) . '">' . h($first) . '</button>') . '</span></label>'
            . ($kind === 'collect' ? '<label class="fld">Note<input name="note" maxlength="250"></label>' : '')
            . ($fee ? '<label class="rx-fe"><span class="tx"><b>' . h($s['feeTxt']) . '</b><small>delivery fee to collect</small></span><input type="checkbox" name="fee_collected" value="1"><span class="b">' . rx_ic('check', 'ic-sm') . 'I have it</span></label>' : '') . '</section>';
        if ($kind === 'door') $form = 'data-sl-form data-sl-redirect method="post" action="ajax/sl/delivery_ajax.php" data-rx-done="' . h(sl_route('RiderDone', ['id' => $s['key']])) . '"' . ($s['rp'] ? ' data-rx-sync="' . (int) $s['id'] . '"' : '') . '><input type="hidden" name="op" value="deliver"><input type="hidden" name="id" value="' . (int) $s['id'] . '">';
        elseif ($kind === 'collect') $form = 'data-sl-form method="post" action="ajax/sl/rider_ajax.php" data-rx-done="' . h(sl_route('RiderQueue')) . '"><input type="hidden" name="op" value="collected"><input type="hidden" name="id" value="' . (int) $s['id'] . '">';
        else $form = 'method="post" data-rx-order data-rx-done="' . h(sl_route('RiderDone', ['id' => $s['key']])) . '"><input type="hidden" name="shipment_id" value="' . (int) $s['id'] . '"><input type="hidden" name="driver_id" value="' . (int) $d['id'] . '"><input type="hidden" name="handover_type" value="delivered"><input type="hidden" name="deliver_date" value="' . h(date('Y-m-d')) . '"><input type="hidden" name="country" value=""><input type="hidden" name="address" value="' . h($s['addr']) . '"><input type="hidden" name="comments" value="Delivered by rider app">';
        return '<form class="rx-hf' . ($code ? '' : ' nocode') . '" data-rx-hand enctype="multipart/form-data" ' . $form . $who . $pad . $photo . $name . '</form>';
    }

    /** driver_app.php?job=ID: one assigned shipment or pickup. */
    function rx_orderPage(array $d): void
    {
        global $slPhone;
        $slPhone['tab'] = 'Jobs';
        $s = $d['job'] ? rx_find(rx_stops($d), 'o' . (int) $d['job']['id']) : null;
        if (!$s) { rx_jobPage($d, ''); return; }
        if ($d['job']['state'] !== 'open') { rx_jobPage($d, $s['key']); return; }
        echo sl_tabletTop($s['pickup'] ? 'Collect the parcel' : 'Hand over', $s['ref'] . ', ' . $s['nTxt'], rx_sos() . ($s['pickup'] ? '<a class="tbtn" href="' . h(sl_route('RiderScan', ['id' => $s['key']])) . '">' . rx_ic('scan') . 'Scan the label</a>' : ''), sl_route('RiderQueue') . '?f=all&sel=' . $s['key']);
        echo '<main class="tc fit">' . ($s['state'] === 'new' && !$s['pickup'] ? '<div class="note info">' . rx_ic('truck') . '<span>This delivery has not started.</span><button type="button" class="tbtn push" data-sl-action="ajax/sl/rider_ajax.php" data-p-op="onroute" data-p-id="' . (int) $s['id'] . '" data-sl-reload>I have the parcel, start</button></div>' : '') . rx_hand($s, !empty($d['codesOn'])) . '</main>';
    }
}
