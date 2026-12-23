<?php
/** One bill as a receipt on its own (my_bills.php?receipt=order:ID | consol:ID). $d = sl_cmReceiptData(). */
include __DIR__ . '/_cust.php';
$slPhone['tab'] = 'Bills';
$rc = $d;
$part = 'receipt';
?>
<?= sl_tabletTop('Receipt', (string) $d['no'], '', sl_route('MyBills')) ?>
<main class="tc fit cu-mid"><?php include __DIR__ . '/_cust_bill.php'; ?></main>
