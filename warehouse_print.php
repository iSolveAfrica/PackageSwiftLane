<?php

    require_once("loader.php");

    $user = new User();
    $core = new Core();

    if ($user->cdp_loginCheck() == true) {

        $permissions = $user->cdp_getUserPermissions();
        if (!$user->cdp_hasPermission('warehouse_view')) {
            header("location: error403.php");
            exit;
        }

        // On a phone: choose parcels and print their labels or receipts (views/sl/phone/WarehousePrint.php).
        require_once 'helpers/sl_view.php';
        require_once 'helpers/sl_device.php';
        require_once 'helpers/sl_phone.php';
        if (sl_phoneView('WarehousePrint') !== '') {
            sl_gate('warehouse_view');
            require_once 'views/sl/data/wh_phone.php';
            sl_wpStaffOnly();
            sl_render('WarehousePrint', ['title' => 'Print many', 'board' => ''], sl_wpPrintPick($_GET) + ['canLabel' => $user->cdp_hasPermission('print_label'), 'canReceipt' => $user->cdp_hasPermission('print_package')]);
            exit;
        }

        include('views/courier/warehouse_view_print.php');

    } else {
        header("location: login.php");
        exit;
    }
?>
