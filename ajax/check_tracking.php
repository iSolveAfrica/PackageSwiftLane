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


require_once("../loader.php");
require_once("../helpers/querys.php");
require_once(__DIR__ . "/../helpers/ajax_guard.php");
require_login();

$db = new Conexion;

$response = []; // Inicializar la respuesta

// Verificar si se recibió un número de seguimiento (tracking) mediante POST
if (!empty($_POST['tracking'])) {
    // Sanitizar el número de seguimiento recibido
    $tracking = cdp_sanitize($_POST['tracking']);

    // Realizar la consulta en la base de datos para verificar si el número de seguimiento ya está en uso
    $existingPrealert = cdp_getPreAlertByTracking($tracking);

    // Verificar si se encontró un registro con el número de seguimiento
    if ($existingPrealert) {
        $response['status'] = 'error';
        $response['message'] = $lang['messagesform43'];
    } else {
        $response['status'] = 'success';
    }
} else {
    $response['status'] = 'error';
    $response['message'] = $lang['messagesform44'];
}

// Devolver la respuesta como JSON
header('Content-Type: application/json');
echo json_encode($response);