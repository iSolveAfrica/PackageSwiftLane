<?php
/** A page of a module that is switched off (helpers/sl_modules.php sl_moduleOffPage()). Tablets show it in their frame. */
require_once CDP_ROOT . '/helpers/sl_mx.php';
$slPhone['cls'] .= ' one'; // one column on a tablet
$name = $d['label'] === 'Financial' ? 'Finance' : (string) $d['label'];
$slPhone['nav'] = sl_userIs('client') ? 'customer' : (sl_userIs('driver') ? 'rider' : 'staff');
?>
<?= sl_phoneTop($name, '', ['back' => sl_route('Main')]) ?>
<main class="mx-body"><?= sl_mxEmpty('sliders', $name . ' is switched off', $d['canSwitch'] ? 'You can switch it on again in Modules.' : 'If you need it, ask your administrator.', $d['canSwitch'] ? 'Open Modules' : 'Back to home', $d['canSwitch'] ? sl_route('ModuleController') : sl_route('Main')) ?></main>
