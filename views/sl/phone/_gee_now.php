<?php
/** Start of a new chat with Mr. GEE, on phones and tablets: questions about what is happening now, each with today's figure. [[icon, question, figure, address], ...] */
function sl_geeNow($user): array
{
    $asks = [];
    $scope = sl_navAgencyWhere('a');
    $askIf = function (bool $ok, string $icon, string $q, string $sql, string $unit, string $href) use (&$asks) {
        if ($ok && sl_phoneMayOpen($href)) $asks[] = [$icon, $q, sl_num((int) sl_scalar($sql, [], 0)) . ' ' . $unit, $href];
    };
    $has = fn($p) => $user->cdp_hasPermission($p);
    $askIf($has('view_shipment_list'), 'box', 'How are shipments going today?', "SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.order_date >= CURDATE() $scope", 'registered today', sl_route('AirShipments'));
    $askIf($has('view_shipment_list'), 'route', 'What is on the way, and what is late?', "SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier = 3 $scope", 'in transit', sl_route('LiveTracking'));
    $askIf($has('view_shipment_list'), 'warehouse', 'Who has parcels waiting to be collected?', "SELECT COUNT(*) FROM cdb_add_order a WHERE a.is_deleted = 0 AND a.status_courier IN (6,32) $scope", 'ready to collect', sl_route('Warehouse'));
    $askIf(sl_navAllowed('cs:agent', []) && sl_tableExists('cdb_cs_tickets'), 'ticket', 'Which customers need an answer first?', "SELECT COUNT(*) FROM cdb_cs_tickets WHERE status NOT IN ('resolved','closed') AND merged_into IS NULL", 'open tickets', sl_route('CsInbox'));
    $askIf($has('view_message_logs') && sl_tableExists('cdb_message_log'), 'bell', 'Why did messages fail today?', "SELECT COUNT(*) FROM cdb_message_log WHERE created_at >= CURDATE() AND status = 'failed'", 'failed today', sl_route('MessageLogs'));
    return $asks;
}
