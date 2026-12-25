<?php
/** Read-only owner, search and pagination checks for the unified customer list. */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__.'/../loader.php';require_once CDP_ROOT.'/views/sl/data/portal.php';
if(!preg_match('/test|audit/i',CDP_DB_NAME)){fwrite(STDERR,"Use a disposable test/audit database\n");exit(1);}
require_once CDP_ROOT . '/views/sl/phone/_pcard.php';
$core=new Core();$owners=sl_rows('SELECT DISTINCT sender_id FROM cdb_add_order WHERE sender_id>0 ORDER BY sender_id LIMIT 2');
if(!$owners)throw new RuntimeException('Seed test customers and parcels first');
foreach ($owners as $owner) {
    $id = (int) $owner->sender_id;
    foreach (['', 'Amazon', 'no-such-shop-test'] as $q) {
        $counts = sl_portalCounts($id, $q);
        foreach (['all', 'active', 'ready', 'delivered'] as $filter) {
            $rows = sl_portalShipments($id, 10000, 0, $q, $filter);
            $count = sl_portalCount($id, $q, $filter);
            if (count($rows) !== $count || $counts[$filter] !== $count) {
                throw new RuntimeException('List/count mismatch for ' . $filter);
            }
            foreach ($rows as $row) {
                $table = $row['src'] === 'air' ? 'cdb_add_order' : 'cdb_customers_packages';
                $actual = (int) sl_scalar("SELECT sender_id FROM $table WHERE order_id = :id", [':id' => $row['oid']]);
                if ($actual !== $id) throw new RuntimeException('Foreign customer parcel leaked');
            }
            $page = sl_portalShipments($id, 2, 0, $q, $filter);
            $keys = array_column($rows, 'key');
            if (array_column($page, 'key') !== array_slice($keys, 0, 2)) throw new RuntimeException('Unstable ordering');
            $ranked = sl_custParcelKeys($id, $q, $filter, 0, 10000);
            $next = sl_custParcelKeys($id, $q, $filter, 2, 2);
            if ($next !== array_slice($ranked, 2, 2)) throw new RuntimeException('Unstable phone paging');
            sort($keys);
            sort($ranked);
            if ($keys !== $ranked) throw new RuntimeException('Phone and web parcels disagree');
        }
    }
    $literal = "' OR 1=1 --";
    if (sl_portalCount($id, $literal) !== 0 || sl_portalShipments($id, 12, 0, $literal)) {
        throw new RuntimeException('Search must stay a bound literal');
    }
}
foreach (['cdb_add_order', 'cdb_customers_packages'] as $table) {
    $visible = $table === 'cdb_add_order' ? ' AND is_deleted = 0 AND status_courier <> 14' : '';
    $row = sl_row("SELECT sender_id, CONCAT(order_prefix,order_no) AS code FROM $table WHERE sender_id > 0 $visible");
    if (!$row) throw new RuntimeException('Seed both parcel sources first');
    $owner = (int) $row->sender_id;
    $private = ['owner', 'items', 'contents', 'pay', 'store', 'recipient', 'carrierNo', 'consolidation', 'weight'];
    foreach ([0, $owner + 1] as $viewer) {
        $data = sl_trackData($row->code, $core, $viewer);
        if (!$data['found'] || array_intersect($private, array_keys($data))) throw new RuntimeException('Tracking visibility');
    }
    $own = sl_trackData($row->code, $core, $owner);
    if (array_diff($private, array_keys($own))) throw new RuntimeException('Owner lost details');
}
echo "Parcel scope, filters, search, counts, pagination and tracking privacy passed.\n";
