<?php
/** Who can open one file (M-FileAccess): file_access.php?id=ID. The file's owner and file managers only; changes post to file_sharing.php. */
require_once 'loader.php';
$user = new User(); $core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_device.php';
sl_gate();
if (sl_userIs('client')) { header('Location: error403.php'); exit; }
require_once 'views/sl/data/file_access.php';
$f = fs_file((int) ($_GET['id'] ?? 0));
if (!sl_fileAccessAllowed($f)) { header('Location: error403.php'); exit; }
$d = sl_fileAccessData($f);
if (!sl_isPhone()) { header('Location: ' . $d['back']); exit; }
sl_render('FileAccess', ['id' => 'filesharing', 'title' => 'Who can open it', 'board' => ''], $d);
