<?php
// Consolidation status inheritance lives in helpers/querys.php.
require_once(__DIR__ . '/../../../../helpers/querys.php');
// *************************************************************************
// *                                                                       *
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *                                                                       *
// *************************************************************************
// *                                                                       *
// * This software and its source code are proprietary and confidential    *
// * property of iSolveAfrica Ltd. and were developed specifically for     *
// * Swiftlane.                                                            *
// *                                                                       *
// * The software may not be copied, reproduced, modified, distributed,    *
// * sublicensed, published, or used in whole or in part except as         *
// * expressly permitted under the applicable license or written           *
// * agreement with iSolveAfrica Ltd. Any permitted copies or derivative   *
// * works must retain this copyright notice and all applicable            *
// * proprietary notices.                                                  *
// *                                                                       *
// *************************************************************************



header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=Report-shipment_general" . date('d-m-Y') . ".xls");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Cache-Control: private", false);


$db = new Conexion;
require_once(dirname(__DIR__, 4) . '/helpers/report_access.php');
$show_money = cdp_reportShowMoney($user);
$user = new User;
$core = new Core;
$userData = $user->cdp_getUserData();



$status_courier = intval($_REQUEST['status_courier']);
$method = intval($_REQUEST['method']);
$agency = intval($_REQUEST['agency']);
$range = $_REQUEST['range'];
$customer_id = intval($_REQUEST['customer_id']);


$sWhere = "";


if ($status_courier > 0) {

	$sWhere .= " and  a.status_courier = '" . $status_courier . "'";
}

if ($customer_id > 0) {

	$sWhere .= " and a.sender_id = '" . $customer_id . "'";
}


if ($agency > 0) {

	$db->cdp_query("SELECT * FROM cdb_branchoffices where id= '" . $agency . "'");
	$agencys = $db->cdp_registro();

	$agencyFilter = $agencys->name_branch;

	$sWhere .= " and a.agency = '" . $agency . "'";
} else {

	$agencyFilter = $lang['report-text54'];
}

if ($method > 0) {

	$sWhere .= " and a.order_payment_method = '" . $method . "'";
}

// Row scope by role rank, same call as the matching ajax/reports/*_general_ajax.php list,
// so the export never holds rows the on-screen report hides (the old userlevel 3 check
// left agency-restricted staff and custom roles unscoped).
require_once(dirname(__DIR__, 4) . '/helpers/ajax_guard.php');
$sWhere .= cdp_ajaxListScopeSql('a.sender_id', 'a.driver_id', 'a.agency');



if (!empty($range)) {

	$fecha =  explode(" - ", $range);
	$fecha = str_replace('/', '-', $fecha);

	$fecha_inicio = date('Y-m-d', strtotime($fecha[0]));
	$fecha_fin = date('Y-m-d', strtotime($fecha[1]));


	$sWhere .= " and  a.order_date between '" . $fecha_inicio . "'  and '" . $fecha_fin . "'";
}

$sql = "SELECT a.total_declared_value, a.total_weight, a.total_tax_discount, a.sub_total, a.total_tax_insurance, a.total_tax_custom_tariffis, a.total_tax, a.status_invoice,  a.total_fixed_value,  a.is_consolidate, a.is_pickup,  a.total_order, a.order_id, a.order_prefix, a.order_no, a.order_date, a.sender_id, a.order_courier,a.status_courier,  b.mod_style, b.color FROM
	 cdb_add_order as a
	 INNER JOIN cdb_styles as b ON a.status_courier = b.id
	 $sWhere
	  and a.status_courier!=14 

	 order by order_id desc 
	 ";


$db->cdp_query($sql);
$db->cdp_execute();
$numrows = $db->cdp_rowCount();


$db->cdp_query($sql);
$data = $db->cdp_registros();

$fecha = str_replace('-', '/', $fecha);

$html = '
	<html>
		<body>
		
		<h2>' . $core->site_name . '<br>
		' . $lang['report-text1'] . ' <br>

		[' . $fecha[0] . ' - ' . $fecha[1] . ']
		<br>
		' . $lang['left324'] . ': ' . $agencyFilter . '

		</h2>


		<table border=1>
		<tbody>
			<tr>				
				<th><b></b></th>
				<th><b>' . $lang['ltracking'] . '</b></th>
                <th><b>' . $lang['ddate'] . '</b></th>
                <th><b>' . $lang['report-text37'] . '</b></th>
                <th><b>' . $lang['lorigin'] . '</b></th>
                <th><b>' . $lang['lstatusshipment'] . '</b></th>
                <th><b>' . $lang['report-text52'] . '</b></th>
                ' . ($show_money ? '<th><b>' . $lang['report-text39'] . '</b></th>
                <th><b>' . $lang['report-text43'] . '</b></th>
                <th><b>' . $lang['report-text44'] . '</b></th>
                <th><b>' . $lang['report-text48'] . '</b></th>
                <th><b>' . $lang['report-text49'] . '</b></th>
                <th><b>' . $lang['report-text51'] . '</b></th>
                <th><b>' . $lang['report-text50'] . '</b></th>
                <th><b>' . $lang['report-text42'] . '</b></th>' : '') . '
				<th><b></b></th>
			</tr>';

if ($numrows > 0) {

	$count = 0;
	$sumador_weight = 0;
	$sumador_subtotal = 0;
	$sumador_discount = 0;
	$sumador_insurance = 0;
	$sumador_c_tariff = 0;
	$sumador_tax = 0;
	$sumador_total = 0;
	$sumador_declared_tax = 0;
	$sumador_fixed_charge = 0;

	foreach ($data as $row) {

		$db->cdp_query("SELECT * FROM cdb_users where id= '" . $row->sender_id . "'");
		$sender_data = $db->cdp_registro();


		$db->cdp_query("SELECT * FROM cdb_courier_com where id= '" . $row->order_courier . "'");
		$courier_com = $db->cdp_registro();


		$db->cdp_query("SELECT * FROM cdb_styles where id= '14'");
		$status_style_pickup = $db->cdp_registro();

		$db->cdp_query("SELECT * FROM cdb_styles where id= '13'");
		$status_style_consolidate = $db->cdp_registro();

		$db->cdp_query("SELECT * FROM cdb_address_shipments where order_track='" . $row->order_prefix . $row->order_no . "'");
		$address_order = $db->cdp_registro();


		$status_invoice = (int) $row->status_invoice;
		if (in_array($status_invoice, [1, 19], true)) {
			$text_status = $lang['invoice_paid'];
			$label_class = "label-success";
		} else if (in_array($status_invoice, [0, 2], true)) {
			$text_status = $lang['invoice_pending'];
			$label_class = "label-warning";
		} else if ($status_invoice === 3) {
			$text_status = $lang['invoice_due'];
			$label_class = "label-danger";
		} else {
			$text_status = 'Unpaid';
			$label_class = "label-danger";
		}



		$weight = $row->total_weight;
		$sub_total = $row->sub_total;
		$discount = $row->total_tax_discount;
		$insurance = $row->total_tax_insurance;
		$custom_c = $row->total_tax_custom_tariffis;
		$tax = $row->total_tax;
		$total_declared_tax = $row->total_declared_value;
		$total_fixed_charge = $row->total_fixed_value;

		$total = $row->total_order;

		$sumador_weight += $weight;
		$sumador_subtotal += $sub_total;
		$sumador_discount += $discount;
		$sumador_insurance += $insurance;
		$sumador_c_tariff += $custom_c;
		$sumador_tax += $tax;
		$sumador_total += $total;
		$sumador_declared_tax += $total_declared_tax;
		$sumador_fixed_charge += $total_fixed_charge;

		$count++;


		$html .= '<tr>';
		$html .= '<td ><b>' . $count . '</b></td>';
		$html .= '<td>' . $row->order_prefix . $row->order_no . '</td>';
		$html .= '<td>' . $row->order_date . '</td>';
		$html .= '<td>' . $sender_data->fname . ' ' . $sender_data->lname . '</td>';
		$html .= '<td>' . ($address_order->sender_country ?? '') . '-' . ($address_order->sender_city ?? '') . '</td>';
		$html .= '<td>' . cdp_getEffectiveStatus($row->order_no, $row->status_courier, $row->is_consolidate ?? null)->mod_style . '</td>';
		$html .= '<td>' . $row->total_weight . '</td>';
		if ($show_money) {
			$html .= '<td>' . cdb_money_format_bar($row->total_fixed_value) . '</td>';
			$html .= '<td>' . cdb_money_format_bar($row->sub_total) . '</td>';
			$html .= '<td>' . cdb_money_format_bar($row->total_tax_discount) . '</td>';
			$html .= '<td>' . cdb_money_format_bar($row->total_tax_insurance) . '</td>';
			$html .= '<td>' . cdb_money_format_bar($row->total_tax_custom_tariffis) . '</td>';
			$html .= '<td>' . cdb_money_format_bar($row->total_tax) . '</td>';
			$html .= '<td>' . cdb_money_format_bar($row->total_declared_value) . '</td>';
			$html .= '<td>' . cdb_money_format_bar($row->total_order) . '</td>';
		}
		$html .= '<td>' . $text_status . '</td>';
		$html .= '</tr>';
	}

	$html .= '<tr>';
	$html .= '<td><b>' . $lang['report-text53'] . '</td> </b>';
	$html .= '<td  colspan="5"></td>';
	$html .= '<td><b>' . $sumador_weight . ' </b></td>';
	if ($show_money) {
		$html .= '<td><b>' . cdb_money_format_bar($sumador_fixed_charge) . ' </b></td>';
		$html .= '<td><b>' . cdb_money_format_bar($sumador_subtotal) . ' </b></td>';
		$html .= '<td><b>' . cdb_money_format_bar($sumador_discount) . ' </b></td>';
		$html .= '<td><b>' . cdb_money_format_bar($sumador_insurance) . ' </b></td>';
		$html .= '<td><b>' . cdb_money_format_bar($sumador_c_tariff) . ' </b></td>';
		$html .= '<td><b>' . cdb_money_format_bar($sumador_tax) . ' </b></td>';
		$html .= '<td><b>' . cdb_money_format_bar($sumador_declared_tax) . ' </b></td>';
		$html .= '<td><b>' . cdb_money_format_bar($sumador_total) . ' </b></td>';
	}
	$html .= '<td></td>';
	$html .= '</tr>';
}

$html .= '</table></html>';
echo ($html);
