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
require_once("../../helpers/querys.php");
require_once(__DIR__ . '/../../helpers/ajax_guard.php');
require_login();
require_once(__DIR__ . '/../../helpers/charges.php');
cdp_chargesRequireWrite();

session_start();


$errors = array();

// the shipment comes from the stored payment, not from the browser
$charge = cdp_chargesRow((int) ($_POST['charge_id'] ?? 0));
if (!$charge)
  $errors['charge_id'] = 'Payment not found. Refresh the page and try again.';

if (empty($_POST['total_pay']))
  $errors['total_pay'] = $lang['validate_field_ajax165'];
if (empty($_POST['mode_pay']))
  $errors['mode_pay'] = $lang['validate_field_ajax166'];

if (empty($errors)) {
  $failed = cdp_chargesSave((int) $charge->order_id, (int) $charge->id_charge, (string) $_POST['total_pay'], (int) $_POST['mode_pay'], cdp_sanitize($_POST['notes'] ?? ''));
  if ($failed === '') {
    $messages[] = $lang['message_ajax_success_updated'];
  } else {
    $errors['critical_error'] = $failed;
  }
}


if (!empty($errors)) {
?>
  <div class="alert alert-danger" id="success-alert">
    <p><span class="icon-minus-sign"></span><i class="close icon-remove-circle"></i>
      <?php echo $lang['message_ajax_error2']; ?>
    <ul class="error">
      <?php
      foreach ($errors as $error) { ?>
        <li>
          <i class="icon-double-angle-right"></i>
          <?php
          echo $error;

          ?>

        </li>
      <?php

      }
      ?>


    </ul>
    </p>
  </div>



<?php
}

if (isset($messages)) {

?>
  <div class="alert alert-info" id="success-alert">
    <p><span class="icon-info-sign"></span><i class="close icon-remove-circle"></i>
      <?php
      foreach ($messages as $message) {
        echo $message;
      }
      ?>
    </p>
  </div>

<?php
}
?>