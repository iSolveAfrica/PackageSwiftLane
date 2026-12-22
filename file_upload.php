<?php
/** Upload files from a phone (M-FileUpload): file_upload.php?folder=ID. Each file posts to file_sharing.php (op=upload). */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_device.php';
sl_gate();
if (sl_userIs('client')) { header('Location: error403.php'); exit; }
require_once 'views/sl/data/file_access.php';
if (!fs_can('view') || !fs_can('upload')) { header('Location: error403.php'); exit; }
$folders = sl_fileUploadFolders();
$folder = (int) ($_GET['folder'] ?? 0);
if (!isset($folders[$folder])) $folder = 0;
if (!sl_isPhone()) { header('Location: file_sharing.php?view=manager' . ($folder ? '&folder=' . $folder : '')); exit; }
[$min, $max] = fs_sizeRange((int) fs_settings()['max_upload_mb'], fs_ctx()['perm'], fs_ctx()['full']);
sl_render('FileUpload', ['id' => 'filesharing', 'title' => 'Upload files', 'board' => ''],
    ['folders' => $folders, 'folder' => $folder, 'max' => $max, 'min' => $min, 'canShare' => fs_can('download')]);
