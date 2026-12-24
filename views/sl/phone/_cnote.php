<?php
/** The customer's notices in plain words, for MyNotifications and CustomerNotifications: [icon, title, event] of each, and the same event of one day in one row. */
if (!function_exists('sl_custNotes')) {
    /** The last notices of this user, or the ones with these ids: id, icon, title, event ('' = stands alone), href, date, read. */
    function sl_custNotes(int $uid, array $ids = [], int $limit = 20): array
    {
        $only = $ids ? ' AND n.notification_id IN (' . implode(',', array_map('intval', $ids)) . ')' : '';
        $rows = sl_rows("SELECT n.notification_id, n.order_id, n.shipping_type, n.notification_description, n.notification_date, u.notification_read,
                COALESCE(CONCAT(a.order_prefix, a.order_no), CONCAT(p.order_prefix, p.order_no), '') AS no
            FROM cdb_notifications_users u INNER JOIN cdb_notifications n ON n.notification_id = u.notification_id
            LEFT JOIN cdb_add_order a ON a.order_id = n.order_id AND n.shipping_type NOT IN (4, 99) AND a.sender_id = :a
            LEFT JOIN cdb_customers_packages p ON p.order_id = n.order_id AND n.shipping_type = 4 AND p.sender_id = :p
            WHERE u.user_id = :u$only ORDER BY n.notification_id DESC LIMIT " . max(1, $limit), [':u' => $uid, ':a' => $uid, ':p' => $uid]);
        $out = [];
        foreach ($rows as $r) {
            $text = trim(strip_tags((string) $r->notification_description));
            $no = (string) $r->no !== '' ? (string) $r->no : (preg_match('/\b[A-Z]{2,5}-?\d{4,}\b/', $text, $m) ? $m[0] : '');
            [$icon, $title, $ev] = ['bell', rtrim(preg_replace('/,?\s*please check it\.?$/i', '', $text), '.'), ''];
            if ((int) $r->shipping_type === 99) {
                $icon = 'truck';
                if (preg_match('/^Delivery #(\d+): (assigned|onroute|delivered|failed)/i', $text, $m)) $title = 'Delivery ' . $m[1] . ' ' . ['assigned' => 'has a rider', 'onroute' => 'is on the way', 'delivered' => 'is done', 'failed' => 'did not go through'][strtolower($m[2])];
            } elseif (stripos($text, 'could not confirm your payment') !== false) [$icon, $title] = ['alert', 'Payment for ' . ($no ?: 'a bill') . ' not confirmed'];
            elseif ($no !== '') {
                foreach (['payment has been confirmed' => ['card', 'paid'], 'has been delivered' => ['check', 'delivered'], 'ready' => ['key', 'ready to collect'], 'received' => ['warehouse', 'received'], 'new package registered' => ['box', 'registered'], 'new shipment' => ['box', 'registered']] as $find => [$ic, $word]) {
                    if (stripos($text, $find) === false) continue;
                    [$icon, $title, $ev] = [$ic, $no . ' ' . $word, $word];
                    break;
                }
            } elseif (stripos($text, 'pre-alert') !== false) $icon = 'inbox';
            $out[] = ['id' => (int) $r->notification_id, 'icon' => $icon, 'title' => $title, 'event' => $ev, 'no' => $no, 'text' => $text, 'date' => (string) $r->notification_date, 'read' => (int) $r->notification_read === 1];
        }
        return $out;
    }

    /** ['Today' => [[title, icon, items], ...], 'Earlier' => ...]: one parcel twice with the same news counts once in the title. */
    function sl_custNoteGroups(array $notes): array
    {
        $g = [];
        foreach ($notes as $n) {
            $day = substr($n['date'], 0, 10);
            $g[$day === date('Y-m-d') ? 'Today' : 'Earlier'][$n['event'] !== '' ? $n['event'] . $day : 'n' . $n['id']][] = $n;
        }
        foreach ($g as &$rows) {
            $rows = array_map(function (array $items) {
                $nos = array_unique(array_column($items, 'no'));
                return ['title' => count($nos) > 1 ? count($nos) . ' parcels ' . $items[0]['event'] : $items[0]['title'], 'nos' => $nos, 'icon' => $items[0]['icon'], 'items' => $items, 'unread' => count(array_filter($items, fn($i) => !$i['read']))];
            }, array_values($rows));
        }
        unset($rows);
        return array_filter(['Today' => $g['Today'] ?? [], 'Earlier' => $g['Earlier'] ?? []]);
    }
}
/** A notice of staff or a rider in short words. */
if (!function_exists('sl_staffNoteKind')) {
function sl_staffNoteKind(string $t, int $type): array
{ // [short title, icon, many, page of the list]
    $sea = $type === 4;
    $list = $sea ? sl_route('SeaPackages') : sl_route('AirShipments');
    if (preg_match('/^Delivery assigned|^Delivery #\d+: assigned/i', $t)) return ['New delivery', 'truck', 'new deliveries', sl_userIs('driver') ? sl_route('RiderHome') : sl_route('DeliveryDispatch')];
    if (stripos($t, 'new package registered') !== false) return [$sea ? 'New sea package' : 'New package', $sea ? 'ship' : 'box', $sea ? 'new sea packages' : 'new parcels', $list];
    if (stripos($t, 'new shipment') !== false) return ['New air shipment', 'plane', 'new air shipments', $list];
    if (preg_match('/has been paid|payment has been confirmed/i', $t)) return ['Payment made', 'dollar', 'payments made', $list];
    if (preg_match('/ is in transit/i', $t)) return ['In transit', $sea ? 'ship' : 'plane', 'parcels in transit', $list];
    if (stripos($t, 'is being sorted') !== false) return ['Being sorted', 'warehouse', 'parcels being sorted', $list];
    if (stripos($t, 'has been picked up') !== false) return ['Picked up', 'check', 'parcels picked up', $list];
    if (stripos($t, 'has been delivered') !== false) return ['Handed over', 'check', 'parcels handed over', $list];
    if (stripos($t, 'status has been updated') !== false) return ['Status changed', 'refresh', 'parcels with a new status', $list];
    if (preg_match('/received at our .*warehouse/i', $t)) return ['At the warehouse', 'warehouse', 'parcels at the warehouse', $list];
    return [$t, '', '', ''];
}
}
