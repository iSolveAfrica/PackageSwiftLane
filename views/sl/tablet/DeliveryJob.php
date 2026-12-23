<?php
/** One door delivery of the rider: its page, and with &step=proof the handover. The controller already refused deliveries of somebody else. $d = dl_jobData() plus rpStop. */
require __DIR__ . '/_rapp.php';
$slPhone['tab'] = 'Jobs';
$r = $d['request'] ?? null;
if (empty($d['ready']) || !$r) { rx_jobPage([], ''); return; }
$key = 'd' . (int) $r->id;
$rd = ro_data($user, $core);
$rd['stops'] = $rd['stops'] ?? [];
if (!ro_stop($rd, $key) && ($old = ro_pastStop(ro_me(), $key))) $rd['stops'][] = $old + ['tel' => ro_tel((string) $r->contact_phone), 'wa' => sl_riderMessageLink((string) $r->contact_phone), 'phone' => (string) $r->contact_phone, 'note' => '', 'nav' => '', 'geo' => null, 'st' => 'Delivered', 'cls' => 'delivered', 'from' => '', 'donePage' => sl_route('RiderDone', ['id' => $key])];
$s = rx_find(rx_stops($rd), $key);
if ($s && $r->state === 'onroute' && (string) ($_GET['step'] ?? '') === 'proof') {
    require __DIR__ . '/_rapp_hand.php';
    $d = $rd + $d;
    echo sl_tabletTop('Hand over', $s['ref'], rx_sos(), $s['rp'] ? sl_route('RiderMap') : sl_route('RiderQueue') . '?f=all&sel=' . $key);
    echo '<main class="tc fit">' . rx_hand($s) . '</main>';
    return;
}
rx_jobPage($rd, $key);
