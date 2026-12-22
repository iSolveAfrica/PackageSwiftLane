<?php
/**
 * My offers (board M-CPromo): the promotions running now (helpers/promos.php), what they do to the usual price, and
 * how to use them. Customers only. Computers get the rate calculator, which shows the same promotion and prices.
 */
require_once 'loader.php';
$user = new User();
$core = new Core();
require_once 'helpers/sl_view.php';
require_once 'helpers/sl_device.php';
sl_gate();
if (!sl_userIs('client')) { header('Location: error403.php'); exit; }
if (!sl_isPhone()) { header('Location: ' . sl_route('QuoteCalculator')); exit; }
require_once 'views/sl/data/my_offers.php';
sl_render('MyOffers', ['id' => 'offers', 'title' => 'Offers', 'board' => ''], sl_myOffersData((int) $_SESSION['userid'], $user, $core));
