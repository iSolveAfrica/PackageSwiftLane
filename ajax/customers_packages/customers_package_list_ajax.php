<?php
if (!function_exists('cdp_asset')) { $d = __DIR__; while ($d !== dirname($d) && !is_file($d . '/helpers/asset.php')) { $d = dirname($d); } if (is_file($d . '/helpers/asset.php')) require_once $d . '/helpers/asset.php'; }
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



require_once("../../loader.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../helpers/querys.php');
require_once(__DIR__ . '/../../helpers/pickup_code.php');
require_login();
// The rows below are limited to the customer's own packages, the rider's jobs or the agency.
require_permission(['view_client_list', 'view_package_list']);


$db = new Conexion;
$user = new User;
$core = new Core;
$userData = $user->cdp_getUserData();
$permissions = $user->cdp_getUserPermissions();

$search = cdp_sanitize($_REQUEST['search']);
$status_courier = intval(($_REQUEST['status_courier'] ?? ''));

$sWhere = "";

// Row scope by role RANK, not the seed role ids 1/3/6: a custom Customer/Driver/Agency role
// used to fall through to the unscoped branch and list every row, agency users without an
// agency matched agency 0, and agency-restricted staff were never scoped. Shared helper.
$sWhere .= cdp_ajaxListScopeSql('a.sender_id', 'a.driver_id', 'a.agency');
if ($search != null) {

	$sWhere .= " and  CONCAT(a.order_prefix,a.order_no) LIKE '%" . $search . "%'";
}
if ($status_courier > 0) {

	// Filter on the status the row is LABELLED with: a package inside a
	// consolidation reports the consolidation's status, not its own.
	$sWhere .= " and  " . cdp_effectiveStatusSql('a', true) . " = '" . $status_courier . "'";
}






// // pagination variables
$page = (isset($_REQUEST['page']) && !empty($_REQUEST['page'])) ? $_REQUEST['page'] : 1;
$per_page = (($_REQUEST['per_page'] ?? '') === 'all') ? 1000000000 : (in_array((int)($_REQUEST['per_page'] ?? 0), [25, 50, 100], true) ? (int)$_REQUEST['per_page'] : 25); //how much records you want to show
$adjacents  = 4; //gap between pages after number of adjacents
$offset = ($page - 1) * $per_page;



$sql = "SELECT a.is_prealert, a.is_consolidate, a.tracking_purchase, a.provider_purchase, a.price_purchase, a.status_invoice, a.total_order, a.order_id, a.order_prefix, a.order_no, a.order_date, a.sender_id, a.order_courier, a.order_pay_mode, a.status_courier, a.driver_id, a.order_service_options, a.total_weight,  b.mod_style, b.color FROM
			 cdb_customers_packages as a
			 INNER JOIN cdb_styles as b ON a.status_courier = b.id
			 $sWhere
			  

			 order by order_id desc 
			 ";


$db->cdp_query("SELECT COUNT(*) AS cdp_total FROM (" . $sql . ") AS cdp_cnt");
$cdp_cnt_row = $db->cdp_registro();
$numrows = $cdp_cnt_row ? (int) $cdp_cnt_row->cdp_total : 0;


$db->cdp_query($sql . " limit $offset, $per_page");
$data = $db->cdp_registros();

// Consolidation membership for this page in one query.
cdp_prefetchConsolidations(array_map(function ($r) { return $r->order_no; }, $data ?: array()), true);

$total_pages = ceil($numrows / $per_page);


if ($numrows > 0) { ?>
	<div class="table-responsive">

		<table id="zero_config" class="table table-condensed table-hover table-striped custom-table-checkbox">
			<thead>
				<tr>
					<?php if ($user->cdp_hasPermission('select_multiple_package')) { ?>

						<th>
							<div class="custom-control custom-checkbox">
								<input type="checkbox" class="custom-control-input sl-all" id="cstall">
								<label class="custom-control-label" for="cstall"></label>
							</div>
						</th>
					<?php
					}
					?>
					<th><b><?php echo $lang['ltracking'] ?></b></th>
					<th class="text-center"><b><?php echo $lang['ddate'] ?></b></th>
					<?php
					if ($userData->userlevel != 1) { ?>
						<th class="text-center"><b><?php echo $lang['ncustomer'] ?></b></th>
					<?php } ?>

					<th class="text-center"><b><?php echo $lang['ldestination'] ?></b></th>
					<?php if ($userData->userlevel == 1) { // customers see their package weight ?>
						<th class="text-center"><b>Weight</b></th>
					<?php } ?>
					<th class="text-center"><b><?php echo $lang['left47'] ?></b></th>
					<th class="text-center"><b><?php echo $lang['left48'] ?></b></th>
					<th class="text-center"><b><?php echo $lang['left46'] ?></b></th>

					<!-- <th class="text-center"><b><?php echo $lang['lshipline'] ?></b></th> -->
					<th class="text-center"><b><?php echo $lang['lstatusshipment'] ?></b></th>
					<th class=""><b><?php echo $lang['left533020007'] ?></b></th>
					<th class=""><b><?php echo $lang['ship-all5'] ?></b></th>
					<th class="text-center"></th>
					<th class="text-center"><b><?php echo $lang['global-3'] ?></b></th>


					<th class="text-center"><b><?php
												//echo $lang['aaction']
												?></b></th>
				</tr>
			</thead>
			<tbody id="projects-tbl">


				<?php if (!$data) { ?>
					<tr>
						<td colspan="6">
							<?php echo "
				<i align='center' class='display-3 text-warning d-block'><img src='assets/images/alert/ohh_shipment.png' width='150' /></i>								
				", false; ?>
						</td>
					</tr>
				<?php } else { ?>

					<?php

					$count = 0;
					foreach ($data as $row) {

						$db->cdp_query("SELECT * FROM cdb_users where id= '" . $row->sender_id . "'");
						$sender_data = $db->cdp_registro();


						$db->cdp_query("SELECT * FROM cdb_users where id= '" . $row->driver_id . "'");
						$driver_data = $db->cdp_registro();

						$db->cdp_query("SELECT * FROM cdb_courier_com where id= '" . $row->order_courier . "'");
						$courier_com = $db->cdp_registro();

						$db->cdp_query("SELECT * FROM cdb_met_payment where id= '" . $row->order_pay_mode . "'");
						$met_payment = $db->cdp_registro();

						$db->cdp_query("SELECT * FROM cdb_shipping_mode where id= '" . $row->order_service_options . "'");
						$order_service_options = $db->cdp_registro();

						$db->cdp_query("SELECT * FROM cdb_pre_alert where tracking= '" . $row->tracking_purchase . "'");
						$package_prealert = $db->cdp_registro();


						$db->cdp_query("SELECT * FROM cdb_styles where id= '13'");
						$status_style_consolidate = $db->cdp_registro();


						if ($row->status_invoice == 1) {
							$text_status = $lang['invoice_paid'];
							$label_class = "label-success";
						} else if ($row->status_invoice == 0 || $row->status_invoice == 2) {
							$text_status = $lang['invoice_pending'];
							$label_class = "label-warning";
						} else if ($row->status_invoice == 3) {
							$text_status = $lang['verify_payment'];
							$label_class = "label-info";
						}

						$db->cdp_query("SELECT * FROM cdb_address_shipments where order_track='" . $row->order_prefix . $row->order_no . "'");
						$address_order = $db->cdp_registro();

					?>
						<tr class="card-hovera">
							<?php if ($user->cdp_hasPermission('select_multiple_package')) { ?>
								<td class="chb">
									<?php if (!cdp_isHandedOver($row->status_courier)) { ?>
										<?php if ($row->status_courier != 21) { ?>

											<div class="custom-control custom-checkbox">
												<input type="checkbox" class="custom-control-input" value="<?php echo $row->order_no; ?>" name="checkbox[]" id="cst_<?php echo $count; ?>">
												<label class="custom-control-label" for="cst_<?php echo $count; ?>">&nbsp;</label>
											</div>

										<?php } ?>
									<?php } ?>

								</td>
							<?php } ?>
							<td><b><a href="customer_packages_view.php?id=<?php echo $row->order_id; ?>"><?php echo $row->order_prefix . $row->order_no; ?></a></b></td>
							<td class="text-center">
								<?php echo $row->order_date; ?>
							</td>

							<?php
							if ($userData->userlevel != 1) { ?>

								<td class="text-center">
									<?php echo $sender_data->fname; ?> <?php echo $sender_data->lname; ?>
								</td>

							<?php } ?>



							<td class="text-center"><?php echo ($address_order->sender_country ?? ''); ?>-<?php echo ($address_order->sender_city ?? ''); ?></td>
							<?php if ($userData->userlevel == 1) { ?>
								<td class="text-center text-nowrap"><?php echo ((float) $row->total_weight > 0) ? number_format((float) $row->total_weight, 2) . ' ' . htmlspecialchars((string) $core->weight_p, ENT_QUOTES, 'UTF-8') : '—'; ?></td>
							<?php } ?>
							<td class="text-center"><?php echo $courier_com->name_com; ?></td>

							<td class="text-center">
								<?php echo $row->provider_purchase; ?>
							</td>

							<td class="text-center">
								<?php echo $row->tracking_purchase; ?>
							</td>

							<td class="">

								<?php
								// Status to display: the consolidation's while the package is in one.
								$eff = cdp_getEffectiveStatus($row->order_no, $row->status_courier, $row->is_consolidate, true);
								if ($eff->in_consolidation) { ?>

									<span style="background: <?php echo $status_style_consolidate->color; ?>;" class="label label-large"><?php echo $status_style_consolidate->mod_style; ?></span>
								<?php
								}
								?>
								<br>
								<?php
								if ($row->is_prealert == 1) { ?>

									<span style="background: #ffa6a6;" class="label label-large">
										<?php echo 'Pre-alert'; ?>
									</span>

								<?php } ?>
								<span style="background: <?php echo $eff->color; ?>;" class="label label-large"><?php echo $eff->mod_style; ?></span>

							</td>

							<td>
								<?php

								if ($driver_data != null) {
									echo $driver_data->fname; ?> <?php echo $driver_data->lname;
																} ?>

							</td>


							<td class="text-center">
								<b><?php echo $core->currency; ?></b> <?php echo cdb_money_format($row->total_order); ?>
							</td>

							<td class="text-center">
								<?php if ($row->status_invoice == 2) { ?>
									<?php if ($userData->userlevel == 1) { ?>

										<a style="background: #34e89e;" class="label label" href="add_payment_gateways_package.php?id_order=<?php echo $row->order_id; ?>">
											<i style="color:#343a40" class="fas fa-dollar-sign"></i>&nbsp;
											&nbsp;<?php echo $lang['leftorder35'] ?>
										</a>
									<?php } ?>
								<?php } ?>
							</td>

							<td>
								<span class="label label-large <?php echo $label_class; ?>"><?php echo $text_status; ?></span>

							</td> 

							<td align='center'>
							    <div class="btn-group">
							        <button class="btn btn-block btn-outline-dark btn-sm dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
							            <i class="fas fa-ellipsis-v"></i> <!-- Utiliza el icono de puntos suspensivos -->
							        </button>
							        <div class="dropdown-menu" style="overflow-y: auto; max-height: 200px;">
							            <?php echo cdp_pickupCodeMenuItem('sea', $row->order_id, 'package_list', $row->status_courier ?? 0); ?>
							            <!-- VER DETALLES DEL PAQUETE PERMISO -->
							            <?php if ($user->cdp_hasPermission('view_package_details')) { ?>
							                <a class="dropdown-item" href="customer_packages_view.php?id=<?php echo $row->order_id; ?>">
							                    <i style="color:#343a40" class="fa fa-search"></i>
							                    &nbsp;<?php echo $lang['leftorder266'] ?>
							                </a>
							            <?php } ?>

							            <!-- VERIFICAR PAGOS PERMISO -->
							            <?php if ($row->status_invoice == 2) { ?>
							                <?php if ($userData->userlevel == 1) { ?>
							                    <a class="dropdown-item" href="add_payment_gateways_package.php?id_order=<?php echo $row->order_id; ?>">
							                        <i style="color:#343a40" class="fas fa-dollar-sign"></i>
							                        &nbsp;<?php echo $lang['left533020015'] ?>
							                    </a>
							                <?php } ?>
							            <?php } ?>

							            <?php if ($row->status_invoice == 3) { ?>
							                <?php if ($user->cdp_hasPermission('verify_payments') && $userData->userlevel != 1) { ?>
							                    <a class="dropdown-item" data-toggle="modal" data-target="#detail_payment_packages" data-id="<?php echo $row->order_id; ?>" data-customer="<?php echo $row->sender_id; ?>">
							                        <i style="color:#343a40" class="fas fa-dollar-sign"></i>&nbsp;
							                        <?php echo $lang['left533020016'] ?>
							                    </a>
							                <?php } ?>
							            <?php } ?>

							            <!-- EDITAR PAQUETE PERMISO -->
							            <?php if ($user->cdp_hasPermission('edit_package')) { ?>
						                    <?php if ($row->is_consolidate != 1 && !cdp_isHandedOver($row->status_courier) && $row->status_invoice != 1) { ?>
						                        <a class="dropdown-item" href="customer_package_edit.php?id=<?php echo $row->order_id; ?>">
						                            <i style="color:#343a40" class="ti-pencil"></i>&nbsp;
						                            <?php echo $lang['left533020036'] ?>
						                        </a>
						                    <?php } ?>
							            <?php } ?>

							            <!-- ELIMINAR PAQUETE PERMISO -->
							            <?php if ($user->cdp_hasPermission('delete_package')) { ?>
						                    <?php if ($row->is_consolidate != 1 && !cdp_isHandedOver($row->status_courier) && $row->status_invoice != 1) { ?>
						                        <a class="dropdown-item" data-id="<?php echo $row->order_id; ?>" href="#" data-toggle="modal" data-target="#myModalDeletesPa">
						                            <i style="color:#f62d51" class="ti-trash"></i>
						                            &nbsp;<?php echo $lang['leftorder34445'] ?>
						                        </a>
						                    <?php } ?>
							            <?php } ?>

							            <!-- ASIGNAR CONDUCTOR PERMISO -->
							            <?php if ($user->cdp_hasPermission('assign_driver_package')) { ?>
						                    <?php if ($row->is_consolidate != 1 && !cdp_isHandedOver($row->status_courier)) { ?>
						                        <a class="dropdown-item" data-toggle="modal" data-target="#modalDriver" data-id_shipment="<?php echo $row->order_id; ?>">
						                            <i style="color:#ff0000" class="fas fa-car"></i>&nbsp; <?php echo $lang['left208'] ?>
						                        </a>
						                    <?php } ?>
							            <?php } ?>

							            <!-- IMPRIMIR PAQUETE PERMISO -->
							            <?php if ($user->cdp_hasPermission('print_package')) { ?>
							                <a class="dropdown-item" target="blank" href="print_invoice_package.php?id=<?php echo $row->order_id; ?>">
							                    <i style="color:#343a40" class="ti-printer"></i>&nbsp;
							                    <?php echo $lang['toolprint'] ?>
							                </a>
							            <?php } ?>

							            <!-- IMPRIMIR ETIQUETA PERMISO -->
							            <?php if ($user->cdp_hasPermission('print_label')) { ?>
							                <a class="dropdown-item" href="print_label_package.php?id=<?php echo $row->order_id; ?>" target="_blank">
							                    <i style="color:#343a40" class="ti-printer"></i>&nbsp;<?php echo $lang['toollabel'] ?> </a>
							            <?php } ?>

							            <!-- SEGUIMIENTO PAQUETE PERMISO -->
							            <?php if ($user->cdp_hasPermission('track_package')) { ?>
							                <?php if ($row->status_invoice == 1 && !cdp_isHandedOver($row->status_courier) && $row->status_courier != 21 && $row->status_courier != 12) { ?>
							                    <a class="dropdown-item" href="customer_package_tracking.php?id=<?php echo $row->order_id; ?>">
							                        <i style="color:#20c997" class="ti-reload">&nbsp;</i>
							                        <?php echo $lang['toolupdate'] ?>
							                    </a>
							                <?php } ?>
							            <?php } ?>

							            <!-- ENTREGAR PAQUETE PERMISO -->
							            <?php if ($user->cdp_hasPermission('deliver_package')) { ?>
							                <a class="dropdown-item" href="customer_package_deliver.php?id=<?php echo $row->order_id; ?>">
							                    <i style="color:#2962FF" class="ti-package"></i>
							                    &nbsp;<?php echo $lang['tooldeliver'] ?>
							                </a>
							            <?php } ?>

							            <!-- ENVIAR CORREO PERMISO -->
							            <?php if ($user->cdp_hasPermission('send_email_attachment')) { ?>
						                    <a class="dropdown-item" href="#" data-toggle="modal" data-id="<?php echo $row->order_id; ?>" data-email="<?php echo $sender_data->email; ?>" data-order="<?php echo $row->order_prefix . $row->order_no; ?>" data-target="#myModal">
						                        <i class="fas fa-envelope"></i>
						                        &nbsp;<?php echo $lang['leftorder36'] ?>
						                    </a>
							            <?php } ?>

							        </div>
							    </div>
							</td>

						</tr>
					<?php $count++;
					} ?>

				<?php } ?>
			</tbody>

		</table>


		<div class="pull-right">
			<?php echo cdp_paginate($page, $total_pages, $adjacents, $lang, 'customers_package_list');	?>
		</div>

		<script src="<?= cdp_asset('dataJs/customers_packages_ajax.js') ?>"></script>

	</div>
<?php } ?>