<?php
// Delete a department (and its members + permission rows).
ini_set('display_errors', 0);
header('Content-type: application/json; charset=UTF-8');

require_once("../../../loader.php");
require_once(__DIR__ . '/../../../helpers/ajax_guard.php');
require_once(__DIR__ . '/../../../helpers/rbac.php');
require_login();
require_permission('view_role_assignment');

// Deletes must arrive as POST: require_login() only checks the CSRF token on
// POST, so a GET link (e.g. ?id=5 in an email) must never reach the delete.
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-type: application/json; charset=UTF-8');
    echo json_encode(['status' => 'error', 'message' => 'POST required']);
    exit;
}

$db = new Conexion;
$id = intval($_POST['id'] ?? 0);
if ($id < 1) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid department.']);
    exit;
}
if (CDP_APP_MODE_DEMO === true) {
    echo json_encode(['status' => 'error', 'message' => 'Disabled in demo mode.']);
    exit;
}

$db->cdp_query('SELECT base_role_id FROM cdb_departments WHERE id = :id');
$db->bind(':id', $id); $db->cdp_execute();
$dept = $db->cdp_registro();
if (!$dept || !cdp_canAssignRole($user, (int) $dept->base_role_id)) {
    echo json_encode(['status' => 'error', 'message' => $dept ? 'You cannot delete a department at or above your own rank. Ask a super admin.' : 'Department not found. Refresh the page.']);
    exit;
}
try {
    $db->cdp_query("DELETE FROM cdb_department_members WHERE department_id = :id");
    $db->bind(':id', $id); $db->cdp_execute();
    $db->cdp_query("DELETE FROM cdb_department_permissions WHERE department_id = :id");
    $db->bind(':id', $id); $db->cdp_execute();
    $db->cdp_query("DELETE FROM cdb_departments WHERE id = :id");
    $db->bind(':id', $id); $db->cdp_execute();
    echo json_encode(['status' => 'success', 'message' => 'Department deleted.']);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => 'Delete failed.']);
}
