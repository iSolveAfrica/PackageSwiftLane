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

header('Content-type: application/json; charset=UTF-8');

try {
    require_login();
    // Everyone may save their OWN account; editing someone else needs edit_user
    // (Employees lack it, which used to 403 their "My Profile" page).
    $selfEdit = isset($_POST['id']) && (int) $_POST['id'] === (int) $user->uid;
    if (!$selfEdit) {
        require_permission('edit_user');
    }
require_once(__DIR__ . '/../../helpers/rbac.php');

    $user = new User;
    $core = new Core;
    $errors = array();

    // ============================================================
    // STEP 1: SECURITY CHECKS
    // ============================================================

    if (CDP_APP_MODE_DEMO === true) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Demo mode blocked']);
        exit;
    }

    if (empty($_POST['_csrf_token'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'CSRF token missing']);
        exit;
    }

    $user_id = isset($_POST['id']) ? intval(trim($_POST['id'])) : 0;
    if (!$user_id || $user_id < 1) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid user ID']);
        exit;
    }

    // ============================================================
    // STEP 2: FETCH CURRENT USER
    // ============================================================

    $userDataEdit = cdp_getUserEdit4bozo($user_id);
    if (!$userDataEdit || $userDataEdit['rowCount'] != 1) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        exit;
    }

    $currentUser = $userDataEdit['data'];

    // ============================================================
    // STEP 3: PERMISSION CHECK
    // ============================================================

    $isSelf = ((int)$user_id === (int)$user->uid);
    if (!$isSelf && !cdp_canManageUser($user, (int)$currentUser->userlevel)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'No permission to edit this user']);
        exit;
    }

    // ============================================================
    // STEP 4: PREPARE NEW DATA & DETECT CHANGES
    // ============================================================

    // A field that is not posted, or posted blank, keeps its stored value: the
    // user may save only what they changed (e.g. just their name) and nothing
    // they left alone can block the save or be wiped. In particular the form
    // does not post the ID document fields, which used to blank them on every
    // save.
    $keep = function ($key, $current) {
        if (!isset($_POST[$key])) {
            return $current;
        }
        $v = is_string($_POST[$key]) ? trim($_POST[$key]) : $_POST[$key];
        return ($v === '' || $v === 'undefined') ? $current : $v;
    };

    $newData = array(
        'fname'         => (string) $keep('fname', (string) $currentUser->fname),
        'lname'         => (string) $keep('lname', (string) $currentUser->lname),
        'email'         => (string) $keep('email', (string) $currentUser->email),
        'phone'         => (string) $keep('phone', (string) $currentUser->phone),
        'gender'        => (string) $keep('gender', (string) $currentUser->gender),
        'active'        => isset($_POST['active']) ? intval($_POST['active']) : (int) $currentUser->active,
        'newsletter'    => isset($_POST['newsletter']) ? intval($_POST['newsletter']) : (int) $currentUser->newsletter,
        // Notes may legitimately be cleared, so only a missing key keeps them.
        'notes'         => array_key_exists('notes', $_POST) ? (string) $_POST['notes'] : (string) $currentUser->notes,
        // The field is only rendered for super admins; a missing/"undefined"
        // value must never overwrite the stored office.
        'branch_office' => (string) $keep('branch_office', (string) $currentUser->name_off),
        'password'      => $_POST['password'] ?? '',
        'document_type' => (string) $keep('document_type', (string) $currentUser->document_type),
        'document_number' => (string) $keep('document_number', (string) $currentUser->document_number),
        'userlevel'     => isset($_POST['userlevel']) ? intval($_POST['userlevel']) : (int)$currentUser->userlevel,
    );

    // Editing yourself without the rank to manage your own role: role and
    // active flag stay as they are (the form still posts them).
    if ($isSelf && !cdp_canManageUser($user, (int)$currentUser->userlevel)) {
        $newData['userlevel'] = (int)$currentUser->userlevel;
        $newData['active']    = (int)$currentUser->active;
    }

    // Role changes only downward from the editor's own rank (superadmin: any).
    if ((int)$newData['userlevel'] !== (int)$currentUser->userlevel && !cdp_canAssignRole($user, (int)$newData['userlevel'])) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'No permission to assign that role']);
        exit;
    }

    // Detect what changed
    $fieldsChanged = array(
        'fname'         => (string) $newData['fname'] !== (string) $currentUser->fname,
        'lname'         => (string) $newData['lname'] !== (string) $currentUser->lname,
        'email'         => (string) $newData['email'] !== (string) $currentUser->email,
        'phone'         => (string) $newData['phone'] !== (string) $currentUser->phone,
        'gender'        => (string) $newData['gender'] !== (string) $currentUser->gender,
        'active'        => $newData['active'] !== (int)$currentUser->active,
        'newsletter'    => $newData['newsletter'] !== (int)$currentUser->newsletter,
        'notes'         => (string) $newData['notes'] !== (string) $currentUser->notes,
        // Only counts as changed when the (super-admin-only) field was really
        // posted; NULL vs '' on accounts without an office is not a change.
        'branch_office' => isset($_POST['branch_office']) && $_POST['branch_office'] !== 'undefined'
                           && trim((string) $_POST['branch_office']) !== (string) $currentUser->name_off,
        'password'      => !empty($newData['password']),
        'document_type' => (string) $newData['document_type'] !== (string) $currentUser->document_type,
        'document_number' => (string) $newData['document_number'] !== (string) $currentUser->document_number,
        'userlevel'     => $newData['userlevel'] !== (int)$currentUser->userlevel,
    );

    // ============================================================
    // STEP 5: VALIDATE ONLY CHANGED FIELDS
    // ============================================================

    if ($fieldsChanged['fname']) {
        if (empty($newData['fname'])) {
            $errors['fname'] = 'First name is required.';
        } elseif (strlen($newData['fname']) < 2) {
            $errors['fname'] = 'First name must be at least 2 characters.';
        }
    }

    if ($fieldsChanged['lname']) {
        if (empty($newData['lname'])) {
            $errors['lname'] = 'Last name is required.';
        } elseif (strlen($newData['lname']) < 2) {
            $errors['lname'] = 'Last name must be at least 2 characters.';
        }
    }

    if ($fieldsChanged['email']) {
        if (empty($newData['email'])) {
            $errors['email'] = 'Email is required.';
        } elseif (!$user->cdp_isValidEmail($newData['email'])) {
            $errors['email'] = 'Invalid email format.';
        } elseif ($user->cdp_emailExists($newData['email'], $user_id)) {
            $errors['email'] = 'This email is already in use.';
        }
    }

    if ($fieldsChanged['phone']) {
        if (empty($newData['phone'])) {
            $errors['phone'] = 'Phone is required.';
        } elseif (strlen($newData['phone']) < 7) {
            $errors['phone'] = 'Phone is invalid.';
        }
    }

    if ($fieldsChanged['branch_office']) {
        if (empty($newData['branch_office'])) {
            $errors['branch_office'] = 'Branch office is required.';
        }
    }

    if ($fieldsChanged['password']) {
        if (strlen($newData['password']) < 6) {
            $errors['password'] = 'Password must be 6+ characters.';
        }
    }

    // ============================================================
    // STEP 6: CHECK FOR ERRORS
    // ============================================================

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode([
            'status' => 'error',
            'message' => 'Validation failed',
            'errors' => $errors
        ]);
        exit;
    }

    // What decides who can sign in: never through "View as", and on your own account only with the current password.
    if ($fieldsChanged['password'] || $fieldsChanged['email']) {
        us_refuseWhileViewing();
        if ($isSelf) {
            sc_requirePassword();
        }
    }
    sc_guardPhoneChange($currentUser->phone, $newData['phone'], $isSelf);

    // ============================================================
    // STEP 7: BUILD UPDATE ARRAY WITH ALL REQUIRED FIELDS
    // ============================================================
    // The cdp_updateUserrx0xr() function requires ALL fields to be present

    $updateData = array(
        'id'             => $user_id,
        'fname'          => $fieldsChanged['fname'] ? $newData['fname'] : $currentUser->fname,
        'lname'          => $fieldsChanged['lname'] ? $newData['lname'] : $currentUser->lname,
        'email'          => $fieldsChanged['email'] ? $newData['email'] : $currentUser->email,
        'phone'          => $fieldsChanged['phone'] ? $newData['phone'] : $currentUser->phone,
        'gender'         => $fieldsChanged['gender'] ? $newData['gender'] : $currentUser->gender,
        'active'         => $fieldsChanged['active'] ? $newData['active'] : (int)$currentUser->active,
        'newsletter'     => $fieldsChanged['newsletter'] ? $newData['newsletter'] : (int)$currentUser->newsletter,
        'notes'          => $fieldsChanged['notes'] ? $newData['notes'] : $currentUser->notes,
        'branch_office'  => $fieldsChanged['branch_office'] ? $newData['branch_office'] : $currentUser->name_off,
        'document_type'  => $fieldsChanged['document_type'] ? $newData['document_type'] : $currentUser->document_type,
        'document_number'=> $fieldsChanged['document_number'] ? $newData['document_number'] : $currentUser->document_number,
        'userlevel'      => $fieldsChanged['userlevel'] ? $newData['userlevel'] : (int)$currentUser->userlevel,
        'password'       => $fieldsChanged['password'] ? password_hash($newData['password'], PASSWORD_DEFAULT) : $currentUser->password,
    );

    // ============================================================
    // STEP 8: PERFORM UPDATE
    // ============================================================

    $result = cdp_updateUserrx0xr($updateData);

    if ($result === true || $result == 1 || !empty($result)) {
        http_response_code(200);
        if ($fieldsChanged['password']) {
            sc_credentialsChanged($user_id, !$isSelf);
        }
        cdp_activityLog([
            'module'       => 'users',
            'verb'         => 'update',
            'entity_type'  => 'user',
            'entity_id'    => (int) $user_id,
            'entity_label' => trim(($updateData['fname'] ?? '') . ' ' . ($updateData['lname'] ?? '')),
            'summary'      => 'Updated user account ' . ($updateData['username'] ?? ('#' . (int) $user_id)),
            'changes'      => cdp_activityDiff(
                $currentUser,
                $updateData,
                array_keys(array_filter($fieldsChanged))
            ),
            'meta'         => ['fields' => array_keys(array_filter($fieldsChanged))],
        ]);

        echo json_encode([
            'status' => 'success',
            'message' => 'User updated successfully',
            'data' => [
                'user_id' => $user_id,
                'changed' => array_keys(array_filter($fieldsChanged)),
                'updated_at' => date('Y-m-d H:i:s')
            ]
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'status' => 'error',
            'message' => 'Failed to update user in database'
        ]);
    }

} catch (Exception $e) {
    error_log('users_edit: ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'The user was not saved because of a server problem. Try again, and tell an administrator if it happens again.'
    ]);
}

exit;
?>