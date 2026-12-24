<?php
/**
 * ShipmentsHandler – CRUD for courier shipments (cdb_add_order).
 *
 * GET    /api/v1/shipments             list (paginated, filtered, sorted)
 * POST   /api/v1/shipments             create
 * GET    /api/v1/shipments/{id}        show
 * PATCH  /api/v1/shipments/{id}/status update status
 * DELETE /api/v1/shipments/{id}        delete
 *
 * Query params for GET /shipments:
 *   search, status, page, per_page, sort (order_id|order_date|total_order),
 *   direction (asc|desc), date_from, date_to, agency_id, sender_id
 */
class ShipmentsHandler
{
    /** Row scope of the calling account (ApiAuth::scopeSql). */
    private static function scope(): string
    {
        return ApiAuth::scopeSql('a.sender_id', 'a.driver_id', 'a.agency');
    }

    private static function requireInScope(int $id): void
    {
        ApiAuth::requireRow('SELECT 1 FROM cdb_add_order a WHERE a.order_id = :id' . self::scope(), $id);
    }

    // ── GET /api/v1/shipments ─────────────────────────────────────────────────

    public function index(): void
    {
        $authUser = ApiAuth::requirePermission('view_shipment_list');

        $db       = new Conexion();
        $page     = max(1, (int)($_GET['page']     ?? 1));
        $perPage  = min(100, max(1, (int)($_GET['per_page'] ?? 15)));
        $offset   = ($page - 1) * $perPage;

        $search    = cdp_sanitize($_GET['search']    ?? '');
        $status    = (int)($_GET['status']            ?? 0);
        $agencyId  = (int)($_GET['agency_id']         ?? 0);
        $senderId  = (int)($_GET['sender_id']         ?? 0);
        $dateFrom  = cdp_sanitize($_GET['date_from']  ?? '');
        $dateTo    = cdp_sanitize($_GET['date_to']    ?? '');
        $sortCol   = in_array($_GET['sort'] ?? '', ['order_id', 'order_date', 'total_order'])
                     ? $_GET['sort'] : 'order_id';
        $sortDir   = strtoupper($_GET['direction'] ?? '') === 'ASC' ? 'ASC' : 'DESC';

        $params = [];
        $where  = 'WHERE a.status_courier != 14';   // exclude cancelled/deleted

        // Only the rows this account may see; staff may narrow by agency.
        $where .= self::scope();
        if ($agencyId > 0 && ApiAuth::rank($authUser) >= 2) {
            $where .= ' AND a.agency = ' . $agencyId;
        }

        // Filter on the status the API REPORTS (a consolidated shipment reports
        // its consolidation's status), so ?status= agrees with what comes back.
        if ($status > 0)   $where .= ' AND ' . cdp_effectiveStatusSql('a') . ' = ' . $status;
        if ($senderId > 0) $where .= ' AND a.sender_id = '      . $senderId;

        // String filters – parameterized to prevent SQL injection
        if ($search !== '') {
            $where .= ' AND (CONCAT(a.order_prefix, a.order_no) LIKE :search_like)';
            $params[':search_like'] = '%' . $search . '%';
        }
        if ($dateFrom !== '') {
            $where .= ' AND a.order_date >= :date_from';
            $params[':date_from'] = date('Y-m-d', strtotime($dateFrom)) . ' 00:00:00';
        }
        if ($dateTo !== '') {
            $where .= ' AND a.order_date <= :date_to';
            $params[':date_to'] = date('Y-m-d', strtotime($dateTo)) . ' 23:59:59';
        }

        $baseSql = "
            SELECT a.order_id, a.order_prefix, a.order_no, a.order_date,
                   a.sender_id, a.receiver_id, a.agency, a.origin_off,
                   a.order_courier, a.order_service_options, a.order_deli_time,
                   a.order_payment_method, a.order_pay_mode, a.driver_id, a.recipient_type,
                   a.status_courier, a.status_invoice, a.is_pickup, a.is_consolidate,
                   a.total_weight, a.sub_total, a.total_tax, a.total_tax_insurance,
                   a.total_tax_discount, a.total_tax_custom_tariffis, a.total_reexp,
                   a.total_fixed_value, a.total_declared_value, a.total_order,
                   a.due_date, a.order_incomplete,
                   s.mod_style AS status_label, s.color AS status_color,
                   CONCAT(u.fname,' ',u.lname) AS sender_name,
                   CONCAT(r.fname,' ',r.lname) AS receiver_name
            FROM cdb_add_order a
            INNER JOIN cdb_styles s ON a.status_courier = s.id
            LEFT  JOIN cdb_users  u ON a.sender_id   = u.id
            LEFT  JOIN cdb_users  r ON a.receiver_id = r.id
            {$where}
        ";

        // Count
        $db->cdp_query("SELECT COUNT(*) AS total FROM cdb_add_order a {$where}");
        foreach ($params as $key => $val) { $db->bind($key, $val); }
        $db->cdp_execute();
        $countRow = $db->cdp_registro();
        $total    = (int)($countRow->total ?? 0);

        // Page (LIMIT/OFFSET are integer-safe)
        $db->cdp_query("{$baseSql} ORDER BY a.{$sortCol} {$sortDir} LIMIT {$offset}, {$perPage}");
        foreach ($params as $key => $val) { $db->bind($key, $val); }
        $rows = $db->cdp_registros();

        // Consolidation membership for the whole page in one query.
        cdp_prefetchConsolidations(array_map(function ($r) { return $r->order_no; }, $rows ?: []));

        $items = array_map([self::class, 'formatRow'], $rows ?: []);
        ApiResponse::paginated($items, $total, $page, $perPage);
    }

    // ── POST /api/v1/shipments ────────────────────────────────────────────────

    public function create(): void
    {
        $authUser = ApiAuth::requirePermission('add_shipment');
        $data     = ApiResponse::getRequestData();
        $rank     = ApiAuth::rank($authUser);

        // Customers book for themselves; the starting status and the rider are ours to choose.
        if ($rank === 0) {
            $data['sender_id'] = (int)$authUser->id;
        }
        if ($rank < 2) {
            $defaults = cdp_getInfoShipDefault();
            $data['status_courier'] = (int)($defaults->status_default8 ?? 0) ?: 11;
            $data['driver_id']      = $rank === 1 && cdp_roleHasFlag((int)$authUser->userlevel, 'is_driver') ? (int)$authUser->id : 0;
        }

        $errors = ApiValidator::validate($data, [
            'sender_id'             => 'required|integer',
            'sender_address_id'     => 'required|integer',
            'recipient_id'          => 'required|integer',
            'recipient_address_id'  => 'required|integer',
            'agency'                => 'required|integer',
            'origin_off'            => 'required|integer',
            'order_item_category'   => 'required|integer',
            'order_package'         => 'required|integer',
            'order_courier'         => 'required|integer',
            'order_service_options' => 'required|integer',
            'order_deli_time'       => 'required|integer',
            'order_payment_method'  => 'required|integer',
            'status_courier'        => 'required|integer',
            'order_date'            => 'required|date',
            'recipient_type'        => 'nullable|in:user,recipient,sender',
        ]);

        if (!empty($errors)) {
            ApiResponse::validationError($errors);
        }
        $data['agency'] = ApiAuth::agencyForNew($authUser, (int)$data['agency']);
        if ($rank < 2) {
            self::requireOwnParties($data, $data['driver_id'] > 0);
        }

        $core       = new Core();
        require_once dirname(__DIR__, 3) . '/helpers/unique_ids.php';
        // Uniqueness: a client-supplied number is only honoured when still free.
        $orderTrack = cdp_uidClaim('order_no', $data['order_no'] ?? '');

        $payMethods = new Conexion();
        $payMethods->cdp_query('SELECT * FROM cdb_payment_methods WHERE id = :id LIMIT 1');
        $payMethods->bind(':id', (int)$data['order_payment_method']);
        $payMethods->cdp_execute();
        $pm = $payMethods->cdp_registro();

        $days          = $pm ? (int)$pm->days : 0;
        $saleDate      = date('Y-m-d H:i:s');
        $dueDate       = cdp_sumardias($saleDate, $days);
        $statusInvoice = ($days === 0) ? 1 : 2;

        $codePrefix = cdp_sanitize($data['code_prefix'] ?? $core->prefix);
        $date       = date('Y-m-d', strtotime(cdp_sanitize($data['order_date']))) . ' ' . date('H:i:s');

        $dataShipment = [
            'user_id'               => (int)$authUser->id,
            'order_prefix'          => $codePrefix,
            'is_pickup'             => 0,
            'order_incomplete'      => 1,
            'order_no'              => $orderTrack,
            'order_datetime'        => $date,
            'sender_id'             => (int)$data['sender_id'],
            'recipient_id'          => (int)$data['recipient_id'],
            'sender_address_id'     => (int)$data['sender_address_id'],
            'recipient_address_id'  => (int)$data['recipient_address_id'],
            // recipient_type discriminator: 'recipient' = separate cdb_recipients row (default),
            // 'user' = sender is their own recipient, 'sender' = pre-alert-originated shipment.
            'recipient_type'        => cdp_sanitize($data['recipient_type'] ?? 'recipient'),
            'order_date'            => $saleDate,
            'agency'                => (int)$data['agency'],
            'origin_off'            => (int)$data['origin_off'],
            'order_package'         => (int)$data['order_package'],
            'order_item_category'   => (int)$data['order_item_category'],
            'order_courier'         => (int)$data['order_courier'],
            'order_service_options' => (int)$data['order_service_options'],
            'order_deli_time'       => (int)$data['order_deli_time'],
            'order_payment_method'  => (int)$data['order_payment_method'],
            'status_courier'        => (int)$data['status_courier'],
            'driver_id'             => (int)($data['driver_id'] ?? 0),
            'due_date'              => $dueDate,
            'status_invoice'        => $statusInvoice,
            'volumetric_percentage' => (float)($data['volumetric_percentage'] ?? $core->meter),
            'manual_tariff'         => 1,
            'tracking_number'       => (int)($data['tracking_number'] ?? 0),
            'estimated_eta'         => cdp_sanitize($data['estimated_eta'] ?? ''),
        ];

        $shipmentId = cdp_insertCourierShipment($dataShipment);

        if ($shipmentId === null) {
            ApiResponse::serverError('Failed to create shipment.');
        }

        // cdb_add_order has no ETA column — a shipment's own ETA lives in
        // cdb_package_tracking_number alongside its carrier tracking number.
        if (($data['estimated_eta'] ?? '') !== '' || ($data['tracking_number'] ?? '') !== '') {
            cdp_updatePackageTracking(
                (int)$shipmentId,
                (int)($authUser->user_id ?? $authUser->id ?? 0),
                (string)($data['tracking_number'] ?? ''),
                cdp_sanitize($data['estimated_eta'] ?? '')
            );
        }

        // Insert package lines if provided
        if (!empty($data['packages']) && is_array($data['packages'])) {
            foreach ($data['packages'] as $pkg) {
                $lineData = [
                    'order_id'      => $shipmentId,
                    'qty'           => max(1, (int)($pkg['qty'] ?? 1)),
                    'description'   => cdp_sanitize($pkg['description'] ?? ''),
                    'length'        => (float)($pkg['length'] ?? 0),
                    'width'         => (float)($pkg['width'] ?? 0),
                    'height'        => (float)($pkg['height'] ?? 0),
                    'weight'        => (float)($pkg['weight'] ?? 0),
                    'declared_value'=> (float)($pkg['declared_value'] ?? 0),
                    'fixed_value'   => (float)($pkg['fixed_value'] ?? 0),
                ];
                cdp_insertCourierShipmentPackages($lineData);
            }
        }

        // Fetch the created record
        $db = new Conexion();
        $db->cdp_query('SELECT * FROM cdb_add_order WHERE order_id = :id LIMIT 1');
        $db->bind(':id', $shipmentId);
        $db->cdp_execute();
        $row = $db->cdp_registro();

        ApiResponse::created(self::formatRow($row), 'Shipment created successfully.');
    }

    /**
     * Below staff rank the recipient and both addresses must belong to the sender
     * (as in ajax/courier/add_courier_client_ajax.php), so nobody can put another
     * customer's contact or address on a label by guessing its number. An agency
     * user books for customers of the agency and may use the agency's recipients.
     */
    private static function requireOwnParties(array $data, bool $rider): void
    {
        $sender = (int)$data['sender_id'];
        $self   = ($data['recipient_type'] ?? 'recipient') === 'user';
        $to     = (int)$data['recipient_id'];
        $checks = [
            ['SELECT 1 FROM cdb_users WHERE id = :id AND id = ' . $sender . " AND userlevel = '1'"
                . ($rider ? '' : ApiAuth::scopeSql('cdb_users.id', null, 'cdb_users.agency_id')), $sender],
            ['SELECT 1 FROM cdb_senders_addresses WHERE id_addresses = :id AND user_id = ' . $sender, (int)$data['sender_address_id']],
            $self ? ['SELECT 1 FROM cdb_users WHERE id = :id AND id = ' . $sender, $to]
                  : ['SELECT 1 FROM cdb_recipients r WHERE r.id = :id AND (r.sender_id = ' . $sender
                    . ($rider ? '' : ' OR (1=1' . ApiAuth::scopeSql('r.sender_id', null, 'r.agency_id') . ')') . ')', $to],
            [$self ? 'SELECT 1 FROM cdb_senders_addresses WHERE id_addresses = :id AND user_id = ' . $sender
                   : 'SELECT 1 FROM cdb_recipients_addresses WHERE id_addresses = :id AND recipient_id = ' . $to, (int)$data['recipient_address_id']],
        ];
        foreach ($checks as [$sql, $id]) {
            ApiAuth::requireRow($sql, $id);
        }
    }

    // ── GET /api/v1/shipments/{id} ────────────────────────────────────────────

    public function show(int $id): void
    {
        ApiAuth::requirePermission('view_shipment_list');

        $db = new Conexion();
        $db->cdp_query("
            SELECT a.*, s.mod_style AS status_label, s.color AS status_color,
                   CONCAT(u.fname,' ',u.lname) AS sender_name,
                   CONCAT(r.fname,' ',r.lname) AS receiver_name
            FROM cdb_add_order a
            INNER JOIN cdb_styles s ON a.status_courier = s.id
            LEFT  JOIN cdb_users  u ON a.sender_id   = u.id
            LEFT  JOIN cdb_users  r ON a.receiver_id = r.id
            WHERE a.order_id = :id AND a.status_courier != 14
            LIMIT 1
        ");
        $db->bind(':id', $id);
        $db->cdp_execute();
        $row = $db->cdp_registro();

        if (!$row) {
            ApiResponse::notFound("Shipment #{$id} not found.");
        }

        self::requireInScope($id);

        // Package lines
        $db->cdp_query('SELECT * FROM cdb_add_order_item WHERE order_id = :id ORDER BY order_item_id ASC');
        $db->bind(':id', $id);
        $db->cdp_execute();
        $lines = $db->cdp_registros();

        // Tracking history
        $db->cdp_query("
            SELECT ct.*, s.mod_style AS status_label, s.color AS status_color
            FROM cdb_courier_track ct
            INNER JOIN cdb_styles s ON ct.status_courier = s.id
            WHERE ct.order_track = :track
            ORDER BY ct.id ASC
        ");
        $db->bind(':track', $row->order_prefix . $row->order_no);
        $db->cdp_execute();
        $tracking = $db->cdp_registros();

        $result               = self::formatRow($row);
        $result['packages']   = array_map([self::class, 'formatPackageLine'], $lines ?: []);
        $result['tracking']   = $tracking ?: [];

        ApiResponse::success($result);
    }

    // ── PATCH /api/v1/shipments/{id}/status ──────────────────────────────────

    public function updateStatus(int $id): void
    {
        $authUser = ApiAuth::requirePermission(['edit_shipment', 'select_change_status_courier']);
        // Same limit as delete(): a customer never moves a shipment, whatever the role is given.
        if (ApiAuth::rank($authUser) < 1) {
            ApiResponse::forbidden('Only staff and riders can change the status of a shipment.');
        }
        $data     = ApiResponse::getRequestData();

        $errors = ApiValidator::validate($data, [
            'status'   => 'required|integer',
            'comments' => 'nullable|string|max:500',
        ]);
        if (!empty($errors)) {
            ApiResponse::validationError($errors);
        }

        $db = new Conexion();
        $db->cdp_query('SELECT order_id, order_prefix, order_no FROM cdb_add_order WHERE order_id = :id LIMIT 1');
        $db->bind(':id', $id);
        $db->cdp_execute();
        $row = $db->cdp_registro();
        if (!$row) {
            ApiResponse::notFound("Shipment #{$id} not found.");
        }
        self::requireInScope($id);

        // Delivered (8) / Picked up (15) only after staff verified the owner's
        // pickup code in the app (helpers/pickup_code.php).
        require_once dirname(__DIR__, 3) . '/helpers/pickup_code.php';
        $gate = cdp_pickupCodeGate('air', [$id], (int) $data['status']);
        if (!$gate['ok']) {
            ApiResponse::validationError(['status' => $gate['message']], 'Pickup code not verified');
        }
        if ($held = cdp_handoverClearance('air', [$id], (int) $data['status'])) {
            ApiResponse::validationError(['status' => $held], 'Not cleared by Accounts');
        }

        // Update status_courier directly by order_id
        $db->cdp_query('UPDATE cdb_add_order SET status_courier = :status WHERE order_id = :id');
        $db->bind(':status', (int)$data['status']);
        $db->bind(':id',     $id);
        $db->cdp_execute();
        if (cdp_pickupCodeGatedStatus((int) $data['status'])) {
            cdp_pickupCodeConsume('air', [$id], (int) $authUser->id);
        }

        // Insert tracking event
        $comment = cdp_sanitize($data['comments'] ?? '');
        $date    = date('Y-m-d H:i:s');
        $db->cdp_query("
            INSERT INTO cdb_courier_track (order_track, comments, t_date, status_courier, user_id)
            VALUES (:track, :comments, :date, :status, :uid)
        ");
        $db->bind(':track',    $row->order_prefix . $row->order_no);
        $db->bind(':comments', $comment);
        $db->bind(':date',     $date);
        $db->bind(':status',   (int)$data['status']);
        $db->bind(':uid',      (int)$authUser->id);
        $db->cdp_execute();

        ApiResponse::success(['id' => $id, 'status' => (int)$data['status']]);
    }

    // ── DELETE /api/v1/shipments/{id} ─────────────────────────────────────────

    public function delete(int $id): void
    {
        $authUser = ApiAuth::requirePermission('delete_shipment');
        // The Customers role holds this permission for its own screens; cancelling by id is for staff.
        if (ApiAuth::rank($authUser) < 2) {
            ApiResponse::forbidden('Only staff can cancel a shipment here. Contact support if you need one cancelled.');
        }

        $db = new Conexion();
        $db->cdp_query('SELECT order_id FROM cdb_add_order WHERE order_id = :id LIMIT 1');
        $db->bind(':id', $id);
        $db->cdp_execute();
        $row = $db->cdp_registro();
        if (!$row) {
            ApiResponse::notFound("Shipment #{$id} not found.");
        }
        self::requireInScope($id);

        // Soft-delete: set status to 14 (deleted/cancelled)
        $db->cdp_query('UPDATE cdb_add_order SET status_courier = 14 WHERE order_id = :id');
        $db->bind(':id', $id);
        $db->cdp_execute();

        ApiResponse::success(['id' => $id, 'deleted' => true]);
    }

    // ── Formatter ─────────────────────────────────────────────────────────────

    public static function formatRow($row): array
    {
        if (!$row) {
            return [];
        }
        $eff = cdp_getEffectiveStatus($row->order_no ?? '', $row->status_courier ?? 0, $row->is_consolidate ?? null);
        return [
            'id'                   => (int)$row->order_id,
            'order_prefix'         => $row->order_prefix,
            'order_no'             => $row->order_no,
            'tracking_number'      => ($row->order_prefix ?? '') . ($row->order_no ?? ''),
            'order_date'           => $row->order_date ?? null,
            'sender_id'            => (int)$row->sender_id,
            'sender_name'          => $row->sender_name ?? null,
            'receiver_id'          => (int)$row->receiver_id,
            'receiver_name'        => $row->receiver_name ?? null,
            'recipient_type'       => $row->recipient_type ?? null,
            'agency'               => (int)($row->agency ?? 0),
            'origin_off'           => (int)($row->origin_off ?? 0),
            'order_courier'        => (int)($row->order_courier ?? 0),
            'order_service_options'=> (int)($row->order_service_options ?? 0),
            'order_deli_time'      => (int)($row->order_deli_time ?? 0),
            'order_payment_method' => (int)($row->order_payment_method ?? 0),
            'driver_id'            => (int)($row->driver_id ?? 0),
            // Inside a consolidation a shipment reports the CONSOLIDATION's
            // status and ETA — the same answer every screen gives.
            'status'               => $eff->status_id,
            'status_label'         => $eff->mod_style !== '' ? $eff->mod_style : ($row->status_label ?? null),
            'status_color'         => $eff->color,
            'in_consolidation'     => $eff->in_consolidation,
            'consolidation'        => $eff->in_consolidation ? $eff->consolidate_code : null,
            'consolidation_awb'    => $eff->in_consolidation ? (cdp_consolidationAwb($eff->consolidate_code) ?: null) : null,
            'eta'                  => cdp_getEffectiveEta(
                                          (int)$row->order_id,
                                          $row->order_no ?? '',
                                          $row->order_deli_time ?? null,
                                          $row->is_consolidate ?? null
                                      ),
            'status_invoice'       => (int)($row->status_invoice ?? 0),
            'is_pickup'            => (bool)(int)($row->is_pickup ?? 0),
            'is_consolidate'       => (bool)(int)($row->is_consolidate ?? 0),
            'total_weight'         => (float)($row->total_weight ?? 0),
            'sub_total'            => (float)($row->sub_total ?? 0),
            'total_tax'            => (float)($row->total_tax ?? 0),
            'total_tax_insurance'  => (float)($row->total_tax_insurance ?? 0),
            'total_tax_discount'   => (float)($row->total_tax_discount ?? 0),
            'total_tax_custom_tariffis' => (float)($row->total_tax_custom_tariffis ?? 0),
            'total_reexp'          => (float)($row->total_reexp ?? 0),
            'total_fixed_value'    => (float)($row->total_fixed_value ?? 0),
            'total_declared_value' => (float)($row->total_declared_value ?? 0),
            'total_order'          => (float)($row->total_order ?? 0),
            'due_date'             => $row->due_date ?? null,
            'order_incomplete'     => (bool)(int)($row->order_incomplete ?? 0),
        ];
    }

    /**
     * Normalise a cdb_add_order_item row into the public package-line shape,
     * keeping the create/show contracts symmetric.
     */
    public static function formatPackageLine($row): array
    {
        if (!$row) {
            return [];
        }
        return [
            'id'             => (int)($row->order_item_id ?? 0),
            'description'    => $row->order_item_description ?? null,
            'qty'            => (float)($row->order_item_quantity ?? 0),
            'weight'         => (float)($row->order_item_weight ?? 0),
            'length'         => (float)($row->order_item_length ?? 0),
            'width'          => (float)($row->order_item_width ?? 0),
            'height'         => (float)($row->order_item_height ?? 0),
            'fixed_value'    => (float)($row->order_item_fixed_value ?? 0),
            'declared_value' => (float)($row->order_item_declared_value ?? 0),
        ];
    }
}
