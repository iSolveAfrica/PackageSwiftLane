<?php
/**
 * Customer print centre: tick parcels (or select all) and print their receipts or labels
 * in one go. Printing opens print_my_receipts.php / print_my_labels.php in a new tab.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
sl_gate();
if (!sl_userIs('client')) { header('Location: error403.php'); exit; }
require_once 'views/sl/data/portal.php';
require_once 'views/sl/data/print_batch.php';
$pick = fn($k, $allowed, $def) => in_array($v = (string) ($_GET[$k] ?? $def), $allowed, true) ? $v : $def;
$filter = $pick('filter', ['active', 'ready', 'delivered', 'all'], 'all');
$mode = $pick('mode', ['all', 'air', 'sea'], 'all');
$pay = $pick('pay', ['all', 'paid', 'due'], 'all');
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$rows = sl_printPickerRows((int) $_SESSION['userid'], $q, $filter, $mode, $pay);
$preset = sl_printItems($_GET['items'] ?? '');
$opt = sl_labelOptions();
sl_render('MyPrint', ['id' => 'myprint', 'title' => 'Print centre', 'board' => 'MyPrint', 'scripts' => ['dataJs/sl/my_print.js']], [
    'rows' => $rows, 'q' => $q, 'filter' => $filter, 'mode' => $mode, 'pay' => $pay,
    'preset' => array_flip(array_map(fn($x) => ($x[0] === 'air' ? 'a' : 'p') . $x[1], $preset['order'])),
    'size' => $opt['big']['size'] === '12' ? '12' : '46', 'max' => SL_PRINT_BATCH_MAX,
]);
