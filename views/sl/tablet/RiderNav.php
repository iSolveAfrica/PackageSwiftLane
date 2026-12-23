<?php
/** One job opened by its own address: the same detail as beside the job list. */
require __DIR__ . '/_rapp.php';
$slPhone['tab'] = 'Jobs';
if (empty($d['isRider'])) { rx_notRider('Job'); return; }
rx_jobPage($d, (string) ($d['stop']['key'] ?? ''));
