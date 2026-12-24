<?php
require_once 'loader.php';$user=new User();$core=new Core();require_once 'helpers/sl_view.php';sl_gate();
if(!sl_userIs('client')){header('Location: error403.php?from=customer_shared');exit;}
require_once 'helpers/customer_workspace.php';require_once 'helpers/customer_bill_records.php';require_once 'helpers/finance_switch.php';
$s=new CustomerWorkspace((new Conexion())->dbh,$user,(int)$_SESSION['userid']);
if(!sl_tableExists('cdb_customer_contacts')){header('Location: error403.php');exit;}
// Resolve identity and enabled resources afresh on every request. Revocation takes effect immediately.
try{$r=$s->shared((int)($_GET['contact']??0));}catch(DomainException $e){header('Location: error403.php');exit;}
$resources=explode(',',$r->resources);$d=['company'=>$r->company,'shipments'=>null,'bills'=>null,'tickets'=>null];
if(in_array('shipments',$resources,true))$d['shipments']=$s->sql("SELECT 'Air' mode,o.order_prefix,o.order_no,o.order_date,COALESCE(s.mod_style,'Status unavailable') status_label FROM cdb_add_order o LEFT JOIN cdb_styles s ON s.id=o.status_courier WHERE o.sender_id=? AND o.is_deleted=0 UNION ALL SELECT 'Sea',o.order_prefix,o.order_no,o.order_date,COALESCE(s.mod_style,'Status unavailable') FROM cdb_customers_packages o LEFT JOIN cdb_styles s ON s.id=o.status_courier WHERE o.sender_id=? ORDER BY order_date DESC LIMIT 100",[$r->customer_id,$r->customer_id])->fetchAll(PDO::FETCH_OBJ);
if(in_array('billing',$resources,true)&&cdp_financeEnabled())$d['bills']=sl_customerBillRecords((int)$r->customer_id,$core);
if(in_array('support',$resources,true)&&sl_tableExists('cdb_cs_tickets'))$d['tickets']=$s->sql('SELECT public_ref AS ref,subject,status,updated_at FROM cdb_cs_tickets WHERE customer_id=? AND is_internal=0 ORDER BY updated_at DESC LIMIT 50',[$r->customer_id])->fetchAll(PDO::FETCH_OBJ);
sl_render('CustomerShared',['id'=>'customerworkspace','title'=>'Shared account','board'=>'CustomerWorkspace','styles'=>['assets/swiftlane/customer-workspace.css']],$d);
