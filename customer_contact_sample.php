<?php
require_once 'loader.php';$user=new User();$core=new Core();require_once 'helpers/sl_view.php';sl_gate('edit_client');
if(sl_userIs('client')){http_response_code(403);exit;}
header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="customer-contact-sample.csv"');header('Cache-Control: no-store');
$out=fopen('php://output','w');fputcsv($out,['customer_id','first_name','last_name','email','phone','position'],',','"','');
