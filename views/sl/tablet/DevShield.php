<?php
/** T-DevTools, Shield opened by its own address (dev_console.php). $d = sl_phdShieldData(). */
require_once CDP_ROOT . '/views/sl/data/dev_phone.php';
require_once __DIR__ . '/_dev.php';
$slPhone['nav'] = 'dev';
$slPhone['tab'] = 'Tools';
$sh = $d;
?>
<?= sl_tabletTop('Shield', 'How safe the app is', sl_phDevMore('Open the full Shield'), 'dev_more.php') ?>
<main class="tc"><section class="pn dv-sd"><?php require __DIR__ . '/_dev_shield.php'; ?></section></main>
