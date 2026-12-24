<?php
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
require_login();
require_once(__DIR__ . '/../../helpers/charges.php');
cdp_chargesRequireWrite();


$db = new Conexion;
$user = new User;
$core = new Core;
$userData = $user->cdp_getUserData();

$payrow = $core->cdp_getPayment();

$order_id = intval($_REQUEST['id']);
$id_charge = intval($_REQUEST['id_charge']);

$data = cdp_chargesOrder($order_id);
$charges = cdp_chargesRow($id_charge);
if (!$data || !$charges || (int) $charges->order_id !== $order_id) {
	exit('<div class="alert alert-warning">Payment not found. Refresh the page and try again.</div>');
}

$sql_customer = "SELECT * FROM cdb_users where id= '" . $data->sender_id . "'			
			 ";


$db->cdp_query($sql_customer);
$customer = $db->cdp_registro();


$db->cdp_query('SELECT  IFNULL(sum(total), 0)  as total  FROM cdb_charges_order WHERE order_id=:order_id');

$db->bind(':order_id', $data->order_id);

$db->cdp_execute();

$sum_payment = $db->cdp_registro();

$pendiente = $data->total_order - $sum_payment->total;


?>


<div class="row">

	<div class="form-group col-sm-6">
		<label for="sendto" class="control-label"><?php echo $lang['modal-text19'] ?></label>

		<input type="tracking" class="form-control" id="tracking" name="tracking" placeholder="" readonly required value="<?php echo $data->order_prefix . $data->order_no; ?>">
	</div>

	<div class="form-group col-sm-6">
		<label for="customers" class="control-label"><?php echo $lang['modal-text21'] ?></label>

		<input type="text" class="form-control" id="customers" name="customers" placeholder="" readonly required value="<?php echo $customer->fname . ' ' . $customer->lname; ?>">
	</div>
</div>
<input type="hidden" name="charge_id" id="charge_id" value="<?php echo $id_charge; ?>">


<div class="row">
	<div class="form-group col-sm-6">
		<label for="amount" class="control-label"><?php echo $lang['modal-text20'] ?></label>

		<input type="number" class="form-control" id="amount" name="amount" placeholder="" readonly required value="<?php echo $data->total_order; ?>">
	</div>
	<div class="form-group col-sm-6">
		<label for="balance" class="control-label"><?php echo $lang['modal-text16'] ?></label>

		<input type="number" class="form-control" id="balance" name="balance" placeholder="" readonly required value="<?php echo $pendiente; ?>">
	</div>
</div>


<div class="row">
	<div class="form-group col-sm-12">
		<label for="total_pay" class="control-label"><?php echo $lang['modal-text13'] ?></label>

		<input type="text" onkeypress="return cdp_soloNumeros(event)" class="form-control" id="total_pay" name="total_pay" placeholder="" required value="<?php echo $charges->total; ?>">
	</div>
</div>

<div class="row">

	<div class="form-group col-md-12">
		<label for="inputEmail3" class="control-label col-form-label"><?php echo $lang['left243'] ?></label>
		<div class="input-group mb-3">
			<select class="custom-select col-12" id="mode_pay" name="mode_pay" required="">
				<option value=""><?php echo $lang['left243'] ?></option>
				<?php foreach ($payrow as $row) : ?>
					<option value="<?php echo $row->id; ?>" <?php if ($row->id == $charges->payment_type) {
																echo 'selected';
															} ?>><?php echo $row->name_pay; ?></option>
				<?php endforeach; ?>
			</select>
		</div>
	</div>
</div>

<div class="row">
	<div class="form-group col-sm-12">
		<label for="notes" class="control-label"><?php echo $lang['modal-text18'] ?></label>

		<textarea class="form-control" id="notes" name="notes" rows="2" value="<?php echo $charges->note; ?>"><?php echo $charges->note; ?></textarea>
	</div>
</div>