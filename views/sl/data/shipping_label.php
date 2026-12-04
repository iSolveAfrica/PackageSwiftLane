<?php
/** Data for shipping_label.php (M-CLabel): one shipment's label as the design draws it, from the same sl_labelFor() the print page uses. */
require_once __DIR__ . '/labels.php';

function sl_shippingLabelData($user, $core, int $id, string $size, int $copies, string $type): array
{
    $type = $type === 'sea' ? 'sea' : 'air';
    $opt = sl_labelOptions();
    $size = $size === '12' || $size === '46' ? $size : ($opt['big']['size'] === '12' ? '12' : '46');
    $copies = max(1, min(10, $copies));
    $l = $id > 0 ? sl_labelFor($id, $type) : null;
    if (!$l) {
        return ['missing' => true, 'id' => $id, 'size' => $size, 'copies' => $copies];
    }
    $l += sl_labelCodes($l, $opt['big'], '1 / ' . $l['pieces']);
    $base = 'print_label_ship.php?id=' . $id . '&type=' . $type;
    return [
        'id' => $id, 'type' => $type, 'size' => $size, 'copies' => $copies, 'label' => $l,
        'qr' => sl_codeGridSvg($l['url'], 66),
        'bcBig' => sl_barcodeSvg($l['track'], 300, 64),
        'bcSmall' => sl_barcodeSvg($opt['small']['use'] === 'carrier' && $l['carrierNo'] !== '' ? $l['carrierNo'] : $l['track'], 220, 40),
        'qrSmall' => sl_codeGridSvg($l['url'], 52),
        'printUrl' => $base . '&size=' . $size . '&copies=' . $copies,
        'printBase' => $base,
        'date' => strtoupper(date('j M Y')),
        'back' => $type === 'air' ? sl_route('ShipmentDetail', ['id' => $id]) : sl_route('PackageDetail', ['id' => $id]),
        'detail' => $type === 'air' ? sl_route('ShipmentDetail', ['id' => $id]) : sl_route('PackageDetail', ['id' => $id]),
    ];
}
