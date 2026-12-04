<?php
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
//
// Rider live-tracking helpers: schema bootstrap + shared queries.
// Locations are stored in two tables:
//   cdb_rider_locations          one row per rider, the latest fix
//   cdb_rider_location_history   breadcrumb trail (pruned to 7 days)

if (!function_exists('cdp_riderTrackingEnsureSchema')) {

    function cdp_riderTrackingEnsureSchema()
    {
        static $done = false;
        if ($done) return;
        $done = true;

        $db = new Conexion;

        $db->cdp_query("CREATE TABLE IF NOT EXISTS cdb_rider_locations (
            driver_id INT UNSIGNED NOT NULL PRIMARY KEY,
            lat DECIMAL(10,7) NOT NULL,
            lng DECIMAL(10,7) NOT NULL,
            accuracy_m DECIMAL(8,2) DEFAULT NULL,
            speed_kmh DECIMAL(6,2) DEFAULT NULL,
            heading_deg DECIMAL(6,2) DEFAULT NULL,
            battery_pct TINYINT UNSIGNED DEFAULT NULL,
            is_online TINYINT(1) NOT NULL DEFAULT 1,
            updated DATETIME NOT NULL,
            KEY idx_updated (updated)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->cdp_execute();

        $db->cdp_query("CREATE TABLE IF NOT EXISTS cdb_rider_location_history (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            driver_id INT UNSIGNED NOT NULL,
            lat DECIMAL(10,7) NOT NULL,
            lng DECIMAL(10,7) NOT NULL,
            speed_kmh DECIMAL(6,2) DEFAULT NULL,
            recorded DATETIME NOT NULL,
            KEY idx_driver_recorded (driver_id, recorded)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->cdp_execute();

        // Delivery zones with a flat rider price. Matching is by city/area name.
        $db->cdp_query("CREATE TABLE IF NOT EXISTS cdb_rider_zone_prices (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            zone_name VARCHAR(120) NOT NULL,
            price DECIMAL(12,2) NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created DATETIME NOT NULL,
            UNIQUE KEY uq_zone_name (zone_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->cdp_execute();

        // One row per rider assignment made from the dispatch board. Stage
        // timestamps make the whole last mile measurable: assigned -> picked
        // -> moving -> delivered, plus a delivery confirmation code that the
        // recipient gives the rider at the door.
        $db->cdp_query("CREATE TABLE IF NOT EXISTS cdb_rider_dispatch (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            order_id INT UNSIGNED NOT NULL,
            order_track VARCHAR(64) NOT NULL,
            driver_id INT UNSIGNED NOT NULL,
            delivery_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            zone_id INT UNSIGNED DEFAULT NULL,
            zone_name VARCHAR(120) DEFAULT NULL,
            price_source ENUM('zone','manual') NOT NULL DEFAULT 'manual',
            delivery_code VARCHAR(8) DEFAULT NULL,
            assigned_by INT UNSIGNED NOT NULL,
            assigned_at DATETIME NOT NULL,
            picked_at DATETIME DEFAULT NULL,
            moving_at DATETIME DEFAULT NULL,
            delivered_at DATETIME DEFAULT NULL,
            UNIQUE KEY uq_order (order_id),
            KEY idx_driver (driver_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $db->cdp_execute();

        // Upgrade path for installs that created cdb_rider_dispatch before
        // the stage columns existed.
        foreach (['delivery_code' => "VARCHAR(8) DEFAULT NULL",
                  'picked_at'     => "DATETIME DEFAULT NULL",
                  'moving_at'     => "DATETIME DEFAULT NULL",
                  'delivered_at'  => "DATETIME DEFAULT NULL"] as $col => $ddl) {
            $c = new Conexion;
            $c->cdp_query("SELECT COUNT(*) AS n FROM information_schema.COLUMNS
                           WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cdb_rider_dispatch' AND COLUMN_NAME = :col");
            $c->bind(':col', $col);
            $row = $c->cdp_registro();
            if ($row && (int) $row->n === 0) {
                $a = new Conexion;
                $a->cdp_query("ALTER TABLE cdb_rider_dispatch ADD COLUMN $col $ddl");
                $a->cdp_execute();
            }
        }
    }
}

if (!function_exists('cdp_riderStageSla')) {

    /**
     * SLA thresholds (minutes) per rider flow stage. A shipment that has sat
     * in a stage longer than its threshold is flagged as delayed on the
     * tracking board - far smarter than the old "older than 24h" heuristic.
     */
    function cdp_riderStageSla()
    {
        return [
            'Rider Assigned'       => 45,   // rider should pick up within 45 min
            'Rider Package Pickup' => 20,   // should start moving within 20 min
            'Rider On The Move'    => 180,  // should deliver within 3 h
        ];
    }
}

if (!function_exists('cdp_riderStageTiming')) {

    /**
     * Given the current status label and the dispatch row, return
     * [stage_started (datetime|null), minutes_in_stage, overdue(bool)].
     */
    function cdp_riderStageTiming($statusLabel, $dispatch)
    {
        $label = strtolower((string) $statusLabel);
        $start = null;
        if ($dispatch) {
            if (strpos($label, 'rider on the move') !== false)         $start = $dispatch->moving_at ?: $dispatch->picked_at ?: $dispatch->assigned_at;
            elseif (strpos($label, 'rider package pickup') !== false)  $start = $dispatch->picked_at ?: $dispatch->assigned_at;
            elseif (strpos($label, 'rider assigned') !== false)        $start = $dispatch->assigned_at;
        }
        if (!$start) return [null, null, false];

        $mins = (int) floor((time() - strtotime($start)) / 60);
        $overdue = false;
        foreach (cdp_riderStageSla() as $stage => $sla) {
            if (strpos($label, strtolower($stage)) !== false) { $overdue = $mins > $sla; break; }
        }
        return [$start, $mins, $overdue];
    }
}

if (!function_exists('cdp_riderHaversineKm')) {

    function cdp_riderHaversineKm($lat1, $lng1, $lat2, $lng2)
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}

if (!function_exists('cdp_riderEnsureStatuses')) {

    /**
     * Rider delivery flow statuses, seeded into cdb_styles if missing.
     * Returns [label => style id] in flow order.
     */
    function cdp_riderEnsureStatuses()
    {
        static $map = null;
        if ($map !== null) return $map;

        $flow = [
            'Rider Assigned'       => ['color' => '#2f6bff', 'detail' => 'A rider has been assigned to deliver this package'],
            'Rider Package Pickup' => ['color' => '#e8a23d', 'detail' => 'The rider has picked up the package'],
            'Rider On The Move'    => ['color' => '#1b2a6b', 'detail' => 'The rider is on the way to the delivery address'],
            'Rider Delivered'      => ['color' => '#19a97b', 'detail' => 'The rider has delivered the package'],
        ];

        $map = [];
        $db = new Conexion;
        foreach ($flow as $label => $cfg) {
            $db->cdp_query("SELECT id FROM cdb_styles WHERE mod_style = :mod_style LIMIT 1");
            $db->bind(':mod_style', $label);
            $row = $db->cdp_registro();
            if ($row) {
                $map[$label] = (int) $row->id;
                continue;
            }
            $db->cdp_query("INSERT INTO cdb_styles (mod_style, detail, color, status_type)
                            VALUES (:mod_style, :detail, :color, 3)");
            $db->bind(':mod_style', $label);
            $db->bind(':detail', $cfg['detail']);
            $db->bind(':color', $cfg['color']);
            $db->cdp_execute();

            $db->cdp_query("SELECT id FROM cdb_styles WHERE mod_style = :mod_style LIMIT 1");
            $db->bind(':mod_style', $label);
            $row = $db->cdp_registro();
            $map[$label] = $row ? (int) $row->id : 0;
        }
        return $map;
    }
}

if (!function_exists('cdp_riderSetOrderStatus')) {

    /**
     * Move an order to a rider flow status and append a tracking history row.
     * "Rider Delivered" also stamps order_deli_time.
     */
    function cdp_riderSetOrderStatus($orderId, $orderTrack, $statusLabel, $actorUserId, $comment = '')
    {
        $statuses = cdp_riderEnsureStatuses();
        if (empty($statuses[$statusLabel])) return false;
        $statusId = $statuses[$statusLabel];

        $db = new Conexion;
        if ($statusLabel === 'Rider Delivered') {
            $db->cdp_query("UPDATE cdb_add_order SET status_courier = :status, order_deli_time = NOW() WHERE order_id = :order_id");
        } else {
            $db->cdp_query("UPDATE cdb_add_order SET status_courier = :status WHERE order_id = :order_id");
        }
        $db->bind(':status', $statusId);
        $db->bind(':order_id', $orderId);
        if (!$db->cdp_execute()) return false;

        $t = new Conexion;
        $t->cdp_query("INSERT INTO cdb_courier_track
                (order_track, comments, t_date, status_courier, office_id, user_id)
            VALUES
                (:order_track, :comments, :t_date, :status_courier, 0, :user_id)");
        $t->bind(':order_track', $orderTrack);
        $t->bind(':comments', $comment !== '' ? $comment : $statusLabel);
        $t->bind(':t_date', date('Y-m-d H:i:s'));
        $t->bind(':status_courier', $statusId);
        $t->bind(':user_id', $actorUserId);
        $t->cdp_execute();

        // Stamp the stage on the dispatch record so every leg of the last
        // mile is measurable (assignment -> pickup -> moving -> delivered).
        $stageCol = null;
        if ($statusLabel === 'Rider Package Pickup') $stageCol = 'picked_at';
        elseif ($statusLabel === 'Rider On The Move') $stageCol = 'moving_at';
        elseif ($statusLabel === 'Rider Delivered')   $stageCol = 'delivered_at';
        if ($stageCol) {
            $d = new Conexion;
            $d->cdp_query("UPDATE cdb_rider_dispatch SET $stageCol = NOW() WHERE order_id = :order_id AND $stageCol IS NULL");
            $d->bind(':order_id', $orderId);
            $d->cdp_execute();
        }

        return true;
    }
}

if (!function_exists('cdp_riderNextStatus')) {

    /** The rider's next action in the flow given the current status label. */
    function cdp_riderNextStatus($currentLabel)
    {
        $label = strtolower((string) $currentLabel);
        if (strpos($label, 'rider assigned') !== false)       return 'Rider Package Pickup';
        if (strpos($label, 'rider package pickup') !== false) return 'Rider On The Move';
        if (strpos($label, 'rider on the move') !== false)    return 'Rider Delivered';
        return null;
    }
}

if (!function_exists('cdp_riderZoneMatch')) {

    /**
     * Find an active zone whose name appears in (or contains) the given
     * city/address text. Returns the zone row or null (out of zone).
     */
    function cdp_riderZoneMatch($cityText)
    {
        $cityText = trim(mb_strtolower((string) $cityText));
        if ($cityText === '') return null;

        cdp_riderTrackingEnsureSchema();
        $db = new Conexion;
        $db->cdp_query("SELECT * FROM cdb_rider_zone_prices WHERE active = 1 ORDER BY LENGTH(zone_name) DESC");
        foreach ($db->cdp_registros() ?: [] as $zone) {
            $z = trim(mb_strtolower($zone->zone_name));
            if ($z !== '' && (strpos($cityText, $z) !== false || strpos($z, $cityText) !== false)) {
                return $zone;
            }
        }
        return null;
    }
}

if (!function_exists('cdp_riderSaveLocation')) {

    /**
     * Upsert a rider's latest fix and append a breadcrumb.
     */
    function cdp_riderSaveLocation($driverId, $lat, $lng, $accuracy, $speedKmh, $heading, $battery, $isOnline)
    {
        cdp_riderTrackingEnsureSchema();

        $db = new Conexion;
        $db->cdp_query("INSERT INTO cdb_rider_locations
                (driver_id, lat, lng, accuracy_m, speed_kmh, heading_deg, battery_pct, is_online, updated)
            VALUES
                (:driver_id, :lat, :lng, :accuracy_m, :speed_kmh, :heading_deg, :battery_pct, :is_online, NOW())
            ON DUPLICATE KEY UPDATE
                lat = VALUES(lat),
                lng = VALUES(lng),
                accuracy_m = VALUES(accuracy_m),
                speed_kmh = VALUES(speed_kmh),
                heading_deg = VALUES(heading_deg),
                battery_pct = VALUES(battery_pct),
                is_online = VALUES(is_online),
                updated = NOW()");
        $db->bind(':driver_id', $driverId);
        $db->bind(':lat', $lat);
        $db->bind(':lng', $lng);
        $db->bind(':accuracy_m', $accuracy);
        $db->bind(':speed_kmh', $speedKmh);
        $db->bind(':heading_deg', $heading);
        $db->bind(':battery_pct', $battery);
        $db->bind(':is_online', $isOnline ? 1 : 0);
        $ok = $db->cdp_execute();

        if ($ok && $isOnline) {
            $h = new Conexion;
            $h->cdp_query("INSERT INTO cdb_rider_location_history (driver_id, lat, lng, speed_kmh, recorded)
                           VALUES (:driver_id, :lat, :lng, :speed_kmh, NOW())");
            $h->bind(':driver_id', $driverId);
            $h->bind(':lat', $lat);
            $h->bind(':lng', $lng);
            $h->bind(':speed_kmh', $speedKmh);
            $h->cdp_execute();

            // Opportunistic prune (~1 in 50 requests) so the trail stays small.
            if (random_int(1, 50) === 1) {
                $p = new Conexion;
                $p->cdp_query("DELETE FROM cdb_rider_location_history WHERE recorded < DATE_SUB(NOW(), INTERVAL 7 DAY)");
                $p->cdp_execute();
            }
        }

        return $ok;
    }
}

if (!function_exists('cdp_riderActiveShipments')) {

    /**
     * Shipments assigned to riders, with status style + route addresses.
     * $driverId = null -> all riders (staff view).
     */
    function cdp_riderActiveShipments($driverId = null, $limit = 120)
    {
        $db = new Conexion;
        $where = "a.driver_id IS NOT NULL AND a.driver_id <> 0";
        if ($driverId !== null) {
            $where .= " AND a.driver_id = :driver_id";
        }

        $db->cdp_query("SELECT
                a.order_id, a.order_prefix, a.order_no,
                CONCAT(a.order_prefix, a.order_no) AS order_track,
                a.order_date, a.order_datetime, a.order_deli_time,
                a.driver_id, a.status_courier, a.total_order,
                s.mod_style AS status_label, s.color AS status_color,
                ad.sender_address, ad.sender_city, ad.recipient_address, ad.recipient_city,
                CONCAT(u.fname, ' ', u.lname) AS driver_name
            FROM cdb_add_order a
            INNER JOIN cdb_styles s ON a.status_courier = s.id
            LEFT JOIN cdb_address_shipments ad ON ad.order_id = a.order_id
            LEFT JOIN cdb_users u ON u.id = a.driver_id
            WHERE $where
            ORDER BY a.order_id DESC
            LIMIT " . (int) $limit);
        if ($driverId !== null) {
            $db->bind(':driver_id', $driverId);
        }
        return $db->cdp_registros() ?: [];
    }
}

if (!function_exists('cdp_riderShipmentState')) {

    /**
     * Collapse a status label into a tracking bucket: delivered | cancelled |
     * on_route | delayed | loading.
     */
    function cdp_riderShipmentState($statusLabel, $orderDatetime)
    {
        $label = strtolower((string) $statusLabel);
        if (strpos($label, 'rider assigned') !== false) return 'loading';
        if (strpos($label, 'deliver') !== false || strpos($label, 'complete') !== false) return 'delivered';
        if (strpos($label, 'cancel') !== false || strpos($label, 'return') !== false)    return 'cancelled';
        if (strpos($label, 'delay') !== false || strpos($label, 'hold') !== false || strpos($label, 'fail') !== false) return 'delayed';
        if (strpos($label, 'transit') !== false || strpos($label, 'route') !== false || strpos($label, 'out for') !== false || strpos($label, 'pick') !== false || strpos($label, 'move') !== false) {
            // In motion but stale for over 24h -> flag as delayed.
            if ($orderDatetime && strtotime($orderDatetime) < strtotime('-24 hours')) return 'delayed';
            return 'on_route';
        }
        return 'loading';
    }
}
