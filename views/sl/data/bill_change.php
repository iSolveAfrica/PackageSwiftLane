<?php
/**
 * The last recorded change of one parcel's price, for its own customer (bill_change.php, board M-CBillChange).
 * Source: cdb_activity_log. An edit that stores the totals as changes {total_order:{old,new}, total_weight:{old,new}}
 * gives both sides; package edits store the new total in meta.total_order, so two of them in a row do too.
 * A change counts only when its new total is the total on the bill today. Nothing recorded = null, never a guess.
 */
require_once CDP_ROOT . '/views/sl/data/get_parcel.php';

function sl_billChangeData(int $uid, int $id, string $type): array
{
    $p = sl_ownParcel($uid, $id, $type);
    if (!$p) return ['missing' => true];
    $row = $p['row'];
    $now = round((float) $row->total_order, 2);
    $unpaid = in_array((int) $row->status_invoice, [2, 23], true);
    $d = ['missing' => false, 'p' => $p, 'now' => $now, 'unpaid' => $unpaid, 'paid' => in_array((int) $row->status_invoice, [1, 19], true), 'change' => null,
        'payHref' => $unpaid && $now > 0 ? ($type === 'air' ? 'add_payment_gateways_courier.php' : 'add_payment_gateways_package.php') . '?id_order=' . $id : ''];
    $log = sl_rows("SELECT created_at, user_id, changes, meta FROM cdb_activity_log WHERE entity_type = :e AND entity_id = :id AND outcome = 'ok' AND (changes LIKE '%total_order%' OR meta LIKE '%total_order%') ORDER BY id DESC LIMIT 50", [':e' => $type === 'air' ? 'shipment' : 'package', ':id' => (string) $id]);
    $seen = null; // the newer entry, whose total is known, waiting for the one before it
    foreach ($log as $e) {
        $c = json_decode((string) $e->changes, true) ?: [];
        $m = json_decode((string) $e->meta, true) ?: [];
        $new = $c['total_order']['new'] ?? $m['total_order'] ?? null;
        if ($new === null) continue;
        $new = round((float) $new, 2);
        if ($seen && abs($new - $now) >= 0.01) { $d['change'] = ['was' => $new, 'e' => $seen, 'wWas' => null, 'wNow' => null]; break; }
        if (abs($new - $now) >= 0.01) break; // the bill moved after the last record: when and why is not known
        if (isset($c['total_order']['old']) && abs((float) $c['total_order']['old'] - $new) >= 0.01) {
            $d['change'] = ['was' => round((float) $c['total_order']['old'], 2), 'e' => $e, 'wWas' => $c['total_weight']['old'] ?? null, 'wNow' => $c['total_weight']['new'] ?? null];
            break;
        }
        $seen = $e;
    }
    if ($d['change']) {
        // the office, never the person's name
        $d['change']['by'] = trim((string) sl_scalar('SELECT b.name_branch FROM cdb_users u JOIN cdb_branchoffices b ON b.id = u.agency_id WHERE u.id = :u AND u.userlevel <> 1', [':u' => (int) $d['change']['e']->user_id], ''));
        $d['change']['at'] = (string) $d['change']['e']->created_at;
        unset($d['change']['e']);
    }
    return $d;
}
