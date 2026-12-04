<?php
// My account security (views/sl/pages/AccountSecurity.php): every signed-in role, own account only.
require_once 'loader.php';$user=new User();$core=new Core();require_once 'helpers/sl_view.php';require_once 'helpers/sl_mx.php';sl_gate();
require_once 'views/sl/data/account_security.php';
$d = sl_accountSecurityData((int) $_SESSION['userid']);
// Customers (M-CSecurity "Security and ID"): the same screen also carries the password age, WhatsApp number and ID
// card from the profile editor (views/sl/data/account_edit.php), so views/sl/phone/AccountSecurity.customer.php can show them.
if (sl_userIs('client')) {
    require_once 'helpers/sl_form.php';
    require_once 'views/sl/data/account_edit.php';
    $d['profile'] = sl_profileEditData($user, (int) $user->uid);
}
sl_render('AccountSecurity',sl_mxPage(['id'=>'acctsec','title'=>'My account security','board'=>'AccountSecurity','scripts'=>['dataJs/sl/account_security_mx.js']]), $d);
