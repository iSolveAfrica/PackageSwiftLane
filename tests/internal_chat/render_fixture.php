<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
define('CDP_ROOT',dirname(__DIR__,2));function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
$d=['ready'=>($argv[1]??'')!=='missing','uid'=>10];
?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-param" content="csrf_token"><meta name="csrf-token" content="fixture-token"><link rel="stylesheet" href="/assets/swiftlane/swiftlane.css"><link rel="stylesheet" href="/assets/swiftlane/pages/InternalChat.css"><style>body{margin:0}.fixture{padding:20px;max-width:1300px;margin:auto}</style></head><body><main class="sl-app fixture"><?php include CDP_ROOT.'/views/sl/pages/InternalChat.php';?></main><script src="/dataJs/sl/internal_chat.js"></script></body></html>
