<?php
/** T-CHelp, a new request (support.php?view=new, &about=type:id): the form beside the requests already sent, so nothing is asked twice. */
$about = (string) ($_GET['about'] ?? '');
$newUrl = 'support.php?view=new' . ($about !== '' ? '&about=' . rawurlencode($about) : '');
$d['req'] = !empty($d['ready']) ? sl_scRequestsData(cdp_csUid(), 'all') : ['tickets' => [], 'counts' => ['all' => 0, 'open' => 0, 'waiting' => 0, 'solved' => 0], 'filter' => 'all'];
include __DIR__ . '/SupportRequests.php';
