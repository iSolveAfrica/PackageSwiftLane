<?php
/** Run every minute. No sends without --send; max 25 messages per run. Logic: dl_outboxRun() in helpers/delivery_offers.php. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../loader.php';require_once CDP_ROOT.'/helpers/delivery_service.php';
if(!in_array('--send',$argv,true)){echo "Dry run: ".sl_scalar("SELECT COUNT(*) FROM cdb_delivery_outbox WHERE state='pending'")." queued delivery notifications. Use --send to deliver.\n";exit;}
if(CDP_APP_MODE_DEMO===true){fwrite(STDERR,"Delivery messages are disabled in demo mode\n");exit(1);}
echo dl_outboxRun(25)." delivery notifications processed\n";
