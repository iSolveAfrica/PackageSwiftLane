<?php
/** The four parts of the studio and the small controls they share. $caPart: label | receipt | status | login. */
include_once __DIR__ . '/_care.php';
$stTabs = '';
foreach (['label' => ['tag', 'Label', sl_route('LabelStudio')], 'receipt' => ['receipt', 'Receipt', sl_route('ReceiptStudio')], 'status' => ['image', 'Status pictures', sl_route('StatusPictures')], 'login' => ['lock', 'Login pictures', 'login_settings.php?pics=1']] as $k => [$i, $l, $to]) {
    if ($k === $caPart || ca_open($to)) $stTabs .= '<a class="tbtn' . ($k === $caPart ? ' on" aria-current="page' : '') . '" href="' . h($to) . '"><i class="ic i-' . $i . '" aria-hidden="true"></i>' . $l . '</a>';
}
$stTabs = '<nav class="ca-tabs" aria-label="Studio">' . $stTabs . '</nav>';
/** Which shipment the preview shows: the newest ones, or a tracking number. */
$stWith = function (array $d, array $keep): string {
    $o = '';
    $l = $d['l'];
    $seen = false;
    foreach ($d['recent'] as $r) { $on = $l && (int) $r['id'] === (int) $l['id']; $seen = $seen || $on; $o .= '<option value="' . (int) $r['id'] . '"' . ($on ? ' selected' : '') . '>' . h($r['track']) . '</option>'; }
    if ($l && !$seen) $o = '<option value="' . (int) $l['id'] . '" selected>' . h($l['track']) . '</option>' . $o;
    $hid = '';
    foreach ($keep as $k => $v) $hid .= '<input type="hidden" name="' . h($k) . '" value="' . h((string) $v) . '">';
    return ($o !== '' ? '<form method="get">' . $hid . '<label class="fld">Show with<select name="id" data-ca-now>' . $o . '</select></label></form>' : '')
        . '<form method="get" role="search">' . $hid . '<label class="srch"><i class="ic i-search" aria-hidden="true"></i><input type="search" name="q" value="' . h($d['q']) . '" aria-label="Tracking number" placeholder="Tracking number" autocapitalize="characters" enterkeyhint="search"></label></form>'
        . ($d['q'] !== '' && !$l ? '<div class="note bad"><span>No shipment matches "' . h($d['q']) . '"</span></div>' : '');
};
/** One row of the order list: grip, name, switch and the hidden up and down buttons. */
$stRow = function (string $k, string $t, string $sub, bool $on, string $more, string $sw, bool $edit): string {
    $dis = $edit ? '' : ' disabled';
    return '<div class="nd-lo' . ($on ? '' : ' off') . '" data-k="' . h($k) . '"><button type="button" class="nd-grip" data-lo-grip data-rs-mv data-st-mv aria-label="Move ' . h($t) . ': drag, or tap for up and down"' . $dis . '><i></i><i></i><i></i><i></i><i></i><i></i></button><span class="tx"><b>' . h($t) . '</b>' . ($sub !== '' ? '<small>' . h($sub) . '</small>' : '') . '</span>'
        . '<button type="button" class="mx-sw' . ($on ? ' on' : '') . '" role="switch" aria-checked="' . ($on ? 'true' : 'false') . '" aria-label="Show ' . h($t) . '" ' . $sw . $dis . '></button>' . $more
        . '<span class="nd-mv" hidden><button type="button" data-lo-up aria-label="Move ' . h($t) . ' up"' . $dis . '><i class="ic ic-sm i-up" aria-hidden="true"></i>Move up</button><button type="button" data-lo-down aria-label="Move ' . h($t) . ' down"' . $dis . '><i class="ic ic-sm i-down" aria-hidden="true"></i>Move down</button></span></div>';
};
