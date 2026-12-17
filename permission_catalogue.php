<?php
// *************************************************************************
// * Swiftlane - Integrated Web Shipping System                            *
// * Copyright (c) iSolveAfrica Ltd. All rights reserved.                  *
// *************************************************************************
// Permission catalogue (Swift Lane design: views/sl/pages/PermissionCatalogue.php):
// every action of the system in plain English, where the code checks it, how risky it is,
// and which roles have it (tick to change). ?user=<id> adds one person's effective access.
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate(['view_role_assignment', 'view_permission_list', 'view_module_permissions']);
require_once 'helpers/perm_catalogue.php';
sl_permEnsureCatalogue(); // every permission the menu checks can be granted
require_once 'views/sl/data/permission_catalogue.php';
$d = sl_permissionCatalogueData($user, $core);
sl_render('PermissionCatalogue', ['id' => 'permcat', 'title' => 'Permission catalogue', 'board' => 'PermissionCatalogue', 'wide' => true], $d);
