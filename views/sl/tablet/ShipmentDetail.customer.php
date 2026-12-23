<?php
/** An air parcel opened by itself (from a message, a bill or a pickup): the customer's Parcels with this one chosen, so the list and the menu stay. $d comes from courier_view.php, which keeps to their own. */
$opened = 'a' . (int) ($_GET['id'] ?? 0);
include __DIR__ . '/_cust_opened.php';
