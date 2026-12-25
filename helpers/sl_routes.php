<?php
/**
 * Swift Lane design → application route map.
 *
 * The approved design (docs/handover/artifact-source/*.dc.html) links screens by
 * artboard name ("Customers.dc.html"). Every converted page links through
 * sl_route('Customers') so one table decides which PHP page serves each screen.
 * Legacy URLs are kept where a page already existed, so deep links and
 * bookmarks keep working.
 */

function sl_routes(): array
{
    static $routes = null;
    if ($routes !== null) {
        return $routes;
    }
    $routes = [
        'AccountingCurrency' => 'accounting.php',
        'Accounting' => 'accounting.php',
        // Foundation and dashboards
        'InternalChat' => 'internal_chat.php',
        'NoticeBoard' => 'notice_board.php',
        'Attendance' => 'attendance.php',
        'FileSharing' => 'file_sharing.php',
        'InvoiceBuilder' => 'invoice_builder.php',
        'CostManagement' => 'cost_management.php',
        'Main'                 => 'index.php',
        'ControlPanels'        => 'control_panels.php',
        'ControlPanelsMobile'  => 'control_panels.php',
        'ControlPanelsMobile2' => 'control_panels.php',
        'ControlPanelsMobile3' => 'control_panels.php',
        'ExecDashboard'        => 'exec_dashboard.php',
        'ClientDashboard'      => 'index.php',
        'MyParcels' => 'my_parcels.php',
        'MyPrint' => 'my_print.php',
        'UserHome'             => 'customers_profile_edit.php',
        'AccountSecurity'      => 'account_security.php',
        'ProfileSecurity'      => 'customers_profile_edit.php?edit=1#account-security',
        'CustomerContactsExport' => 'customer_contacts_export.php',
        'CustomerContactSample' => 'customer_contact_sample.php',
        'CustomerWorkspace' => 'customer_workspace.php',
        'CustomerShared' => 'customer_shared.php',
        'MyAccount'            => 'my_account.php',
        'MyNotifications'      => 'notifications.php',
        'MyRewards'            => 'my_rewards.php',
        'AppScreens'           => 'app_screens.php',
        'StatusPictures'       => 'status_pictures.php',
        'DesignSystem'         => 'design_system.php',
        'Piece-7d1a'           => 'index.php',

        // Sign in and public
        'Login'          => 'login.php',
        'LoginOtp'       => 'auth-otp.php',
        'ForgotPassword' => 'forgot-password.php',
        'PasswordReset'  => 'forgot-reset.php',
        'SignUp'         => 'sign-up.php',
        'PublicTracking' => 'track.php',
        'QuoteCalculator'=> 'cotizar.php',

        // Air freight
        'AirShipments'     => 'courier_list.php',
        'NewShipment'      => 'courier_add.php',
        'ShipmentDetail'   => 'courier_view.php',
        'ShipmentTracking' => 'courier_shipment_tracking.php',
        'LiveTracking' => 'live_tracking.php',
        'DeliveryTracking' => 'delivery_tracking.php',

        // Sea freight and pre-alerts
        'SeaPackages'   => 'customer_packages_list.php',
        'NewPackage'    => 'customer_packages_add.php',
        'PackageDetail' => 'customer_packages_view.php',
        'PackageIntake' => 'package_intake.php',
        'PreAlerts'     => 'prealert_list.php',

        // Pickups, consolidation and warehouse
        'Pickups'             => 'pickup_list.php',
        'SchedulePickup'      => 'pickup_add_full.php',
        'PickupAging'         => 'pickup_aging.php',
        'ConsolidationsAir'   => 'consolidate_list.php',
        'ConsolidationsSea'   => 'consolidate_package_list.php',
        'Consolidations'      => 'consolidate_list.php',
        'ConsolidationDetail' => 'consolidate_view.php',
        'ConsolidationAir'    => 'consolidate_view.php',
        'NewConsolidation'    => 'consolidate_add.php',
        'Warehouse'           => 'warehouse.php',
        'WarehouseDelivery'   => 'warehouse_delivery.php',
        'WarehousePickups'    => 'warehouse_pickups.php',
        'HandOut'             => 'pickup_client.php',
        'HandoverLog'         => 'handover_log.php',
        'LockerSearch'        => 'locker_search.php',
        'LabelStudio'         => 'label_studio.php',
        'ReceiptStudio'       => 'receipt_studio.php',
        'Label4x6'            => 'print_label_ship.php',
        'Label1x2'            => 'print_label_ship.php',
        'ReceiptPaid'         => 'print_invoice_package.php',
        'ReceiptNotPaid'      => 'print_invoice_package.php',

        // People
        'Customers'        => 'customers_list.php',
        'CustomerProfile'  => 'customer_view.php',
        'AddCustomer'      => 'customers_add.php',
        'Recipients'       => 'recipients_admin_list.php',
        'RecipientsMine'   => 'recipients_list.php',
        'Drivers'          => 'drivers_list.php',
        'DeliveryRequest' => 'delivery_request.php',
        'MyDeliveries' => 'my_deliveries.php',
        'MyPayments' => 'my_payments.php',
        'DeliveryDispatch' => 'delivery_dispatch.php',
        'DeliverySettings' => 'delivery_settings.php',
        'DeliveryJob' => 'delivery_job.php',
        'DeliveryPricing' => 'delivery_pricing.php',
        'DeliveryDone' => 'delivery_done.php',
        'DriverApp'        => 'driver_app.php',
        // Rider app (design: M-R* phone screens)
        'RiderHome'        => 'driver_app.php',
        'RiderOffer'       => 'rider_offer.php',
        'RiderTasks'       => 'rider_tasks.php',
        'RiderQueue'       => 'rider_jobs.php',
        'RiderMap'         => 'rider_route.php',
        'RiderNav'         => 'rider_nav.php',
        'RiderScan'        => 'rider_scan.php',
        'RiderDone'        => 'rider_done.php',
        'RiderEarnings'    => 'rider_earnings.php',
        'RiderWallet'      => 'rider_wallet.php',
        'RiderQuests'      => 'rider_quests.php',
        'RiderShifts'      => 'rider_shifts.php',
        'RiderChat'        => 'rider_chat.php',
        'RiderSafety'      => 'rider_safety.php',
        'RiderAccount'     => 'rider_account.php',
        'RiderVehicle'     => 'rider_vehicle.php',
        'RiderRatings'     => 'rider_ratings.php',
        'RiderDispatch'    => 'rider_dispatch.php',
        'RiderTracking'    => 'rider_tracking.php',
        'RiderDetail'      => 'rider_detail.php',
        'StaffRoles'       => 'users_list.php',
        'InviteStaff'      => 'users_add.php',
        'StaffPermissions' => 'manage_permissions.php',
        'StaffActivity'    => 'staff_activity.php',
        'StaffProfile'     => 'staff_profile.php',
        'PermissionCatalogue' => 'permission_catalogue.php',
        'StaffProductivity'=> 'staff_productivity.php',
        'AiStudio'         => 'ai_studio.php',

        // Finance
        'Payments'                    => 'global_payments_gateways.php',
        'RecordPayment'               => 'add_payment_gateways_courier.php',
        'AccountsReceivable'          => 'accounts_receivable.php',
        'FinancialOverview'           => 'financial_overview.php',
        'FinancialOverviewRestricted' => 'financial_overview.php',
        'Transactions'                => 'transactions.php',
        'BillingHub'                  => 'financial_sheet.php',
        'FinancialSheet'              => 'financial_sheet_consolidation.php',
        'PickupCodes' => 'pickup_codes.php',
        'MyBills'                     => 'my_bills.php',
        'PayCheckout'                 => 'pay_checkout.php',
        'CostSettings'                => 'cost_settings.php',
        'RiderSettings'               => 'rider_settings.php',
        'SendPrices'                  => 'send_prices.php',
        'Tariffs'                     => 'shipping_tariffs.php',
        'Promos'                      => 'promos.php',
        'RateEditor'                  => 'shipping_tariffs.php?edit=1',

        // Insights
        'Reports'      => 'reports.php',
        'ActivityLogs' => 'activity_logs.php',
        'Forensics'    => 'forensics.php',
        'RecycleBin'   => 'recycle_bin.php',
        'PackageForensics' => 'package_forensics.php',
        'MessageLogs'  => 'message_logs.php',
        'MessageCosts' => 'message_costs.php',
        'DevBilling'   => 'message_costs.php',
        'SystemLogs'   => 'system_logs.php',
        'LogCenter'    => 'log_center.php',
        'Documents'    => 'documents.php',

        // Messaging
        'Notifications'         => 'notifications_list.php',
        'NotificationCenter'    => 'notification_center.php',
        'NotifyStudio'          => 'notify_studio.php',
        'CustomerNotifications' => 'customer_notifications.php',
        'ComposeMessage'        => 'compose_message.php',
        'Broadcast'             => 'push_notifications.php',
        'EmailBuilder'          => 'newsletter.php',
        'MessageTemplates'      => 'templates_sms.php',
        'CommsHub'              => 'comms_hub.php',
        'Campaigns'             => 'campaigns.php',
        'Automations'           => 'automations.php',

        // Customer service
        'CsInbox'    => 'support_inbox.php',
        'CsWatch'    => 'support_watch.php',
        'CsTicket'   => 'support_ticket.php',
        'CsCustomer' => 'support_customer.php',
        'CsRules'    => 'support_rules.php',
        'CsPlaybook' => 'support_playbook.php',
        'CsKnowledgeBase' => 'support_playbook.php#knowledge-base',
        'CsReports'  => 'support_reports.php',
        'CsChannels' => 'support_channels.php',
        'CsAI'       => 'support_ai.php',
        'StaffAI'    => 'ai_assistant.php',
        'AiChatMobile' => 'ai_assistant.php',
        'AiCenter'   => 'ai_center.php',
        'SupportHub' => 'support_hub.php',

        // Freight
        'FreightHub'      => 'freight_hub.php',
        'FreightSchedule' => 'freight_schedule.php',
        'Waybills'        => 'waybills.php',
        'CargoExceptions' => 'cargo_exceptions.php',
        'InsuranceClaims' => 'insurance_claims.php',
        'FreightPartners' => 'freight_partners.php',
        'LastMile'        => 'last_mile.php',
        'SmartRouting'    => 'smart_routing.php',
        'RoutePlanner'    => 'route_planner.php',
        'LoyaltyRewards'  => 'loyalty_rewards.php',
        'SecurityCenter'  => 'security_center.php',
        'Monitor'         => 'monitor.php', // activity monitor: live visitors, session replays, heatmaps
        'DataCenter'      => 'data_center.php', // control tower: KPIs, quotes vs bookings, volume by mode, AI, exceptions, live transit

        // Settings and admin
        'SettingsHub'       => 'tools.php',
        'Catalog'           => 'catalog.php',
        'CarrierLogos'      => 'carrier_logo_settings.php',
        'ShippingAddresses' => 'shipping_addresses.php',
        'LoginSettings'     => 'login_settings.php',
        'ModuleController'  => 'module_controller.php',
        'ApiConnections'    => 'api_connections.php',
        'MapsSettings'      => 'maps_settings.php',
        'NewIntegration'    => 'api_connections.php?new=1',
        'ApiAccess'         => 'api_access.php',
        'ApiMonitor'        => 'api_monitor.php',
        'ApiTraffic'        => 'api_traffic.php',

        // Communication, management and staff operations
        'CommsCenter'       => 'comms_center.php',
        'CommsInbox'        => 'comms_inbox.php',
        'WhatsAppWeb'       => 'whatsapp_web.php',
        // Communications v2 (one Notifications area; pages built by WP-1..WP-5)
        'CommsAutomations'  => 'comms_automations.php',
        'CommsStatuses'     => 'comms_statuses.php',
        'CommsSend'         => 'comms_send.php',
        'CommsOutbox'       => 'comms_outbox.php',
        'CommsCustomers'    => 'comms_customers.php',
        'CommsSurveys'      => 'comms_surveys.php',
        'CommsSettings'     => 'comms_settings.php',
        'NotificationPrefs' => 'comms_preferences.php',
        'MasterView'        => 'master_view.php',
        'StaffHub'          => 'staff_hub.php',
        'HrmHub'            => 'hrm.php',
        'Workspace'         => 'workspace.php',
        'AgentPortal'       => 'agent_portal.php',

        // Developer
        'DevConsole'        => 'dev_console.php',
        'DevTraces' => 'dev_traces.php',
        'DevEngineering' => 'dev_engineering.php',
        'DevSecurity' => 'dev_security.php',
        'DevOverview'       => 'dev_overview.php',
        'DevServices'       => 'dev_services.php',
        'DevLogs'           => 'dev_logs.php',
        'DevMetrics'        => 'dev_metrics.php',
        'DevInfrastructure' => 'dev_infrastructure.php',
        'DevDeployments'    => 'dev_deployments.php',
        'DevDatabase'       => 'dev_database.php',
        'DevPostal'         => 'dev_postal.php',
        'DevMirror'         => 'dev_mirror.php',
        'DevAlerts'         => 'dev_alerts.php',
        'DevIssues'         => 'dev_issues.php',
        'DevIntegrations'   => 'dev_integrations.php',
        'DevAccess'         => 'dev_access.php',
        'DevMore' => 'dev_more.php',
        'DevVoice' => 'dev_voice.php',
        'DevRelease' => 'dev_release.php',
        'DevPerf' => 'dev_performance.php',
        'IsoReady' => 'iso_readiness.php',
        // Phone screens (on a computer each goes to the closest web page)
        'MyPhoto' => 'my_photo.php',
        'GetParcel' => 'get_parcel.php',
        'MyOffers' => 'my_offers.php',
        'BillChange' => 'bill_change.php',
        'MyQueue' => 'my_queue.php',
        'ScanHub' => 'scan.php',
        'LoadCheck' => 'load_check.php',
        'Unload' => 'unload.php',
        'Custody' => 'custody.php',
        'ExceptionDetail' => 'exception.php',
        'HandoverReady' => 'handover_ready.php',
        'PrintJobs' => 'print_jobs.php',
        'Approvals' => 'approvals.php',
        'GeeVoice' => 'gee_voice.php',
        'GeeSources' => 'gee_sources.php',
        'AiModels' => 'ai_models.php',
        'SupRecords' => 'support_records.php',
        'SupAuto' => 'support_automations.php',
        'SetSearch' => 'settings_search.php',
        'Sync' => 'sync.php',
        'Comfort' => 'comfort.php',
        'Appearance' => 'appearance.php',
        'Sessions' => 'sessions.php',
    ];
    return $routes;
}

/** URL of a design screen. Unknown names fall back to the overview. */
function sl_route(string $board, array $query = []): string
{
    $board = preg_replace('/\.dc\.html$/', '', $board);
    $url = sl_routes()[$board] ?? 'index.php';
    if ($query) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($query);
    }
    return $url;
}
