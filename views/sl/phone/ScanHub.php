<?php
/**
 * M-ScanHub: one scanner. The camera reads the label where the browser can (BarcodeDetector); everywhere the number can
 * be typed or sent by a hand scanner. ajax/sl/wh_scan_ajax.php op=find says what it is and what this person may do.
 */
require_once __DIR__ . '/_wh.php';
$slPhone['nav'] = 'staff'; $slPhone['tab'] = 'Scan';
$slPhone['scripts'][] = 'dataJs/sl/phone/wh_scan.js';
$jobs = array_filter([
    ['find', 'search', 'Find', 'See what the parcel is and what you can do with it.', ''],
    $d['intake'] ? ['intake', 'box', 'Intake', 'A new parcel opens the intake form; a known one can be received.', sl_route('PackageIntake')] : null,
    $d['hand'] ? ['hand', 'key', 'Hand out', 'Opens the hand-out desk for this parcel or locker.', sl_route('HandOut')] : null,
    $d['loads'] ? ['load', 'layers', 'Load', 'Opens the load check of the consolidation the parcel is in.', 'load_check.php'] : null,
    $d['loads'] ? ['unload', 'download', 'Unload', 'Opens the unload count of the consolidation the parcel is in.', 'unload.php'] : null,
]);
$code = mb_substr(trim(is_string($_GET['code'] ?? null) ? $_GET['code'] : ''), 0, 120);
?>
<?= sl_eTop('Scan', '', sl_route('Main'), [$d['readyHref'] !== '' ? ['icon' => 'key', 'label' => 'Ready to hand over', 'href' => $d['readyHref']] : null]) ?>
<?= sl_wmCss() ?>
<main class="mx-body" data-ws="find" data-ws-receive="<?= $d['receive'] ? 1 : 0 ?>">
<?php if (!$d['see']): ?>
<?= sl_phoneState('scan', 'Scanning is not part of your access', 'Your account cannot look at parcels. Ask your manager if you need it.', [['Open my queue', 'my_queue.php']]) ?>
<?php else: ?>
<div class="mx-seg" role="tablist" aria-label="How to enter the label" data-v2-tabs><button type="button" role="tab" aria-controls="ws-cam" aria-selected="<?= $code === '' ? 'true' : 'false' ?>" class="<?= $code === '' ? 'on' : '' ?>">Scan</button><button type="button" role="tab" aria-controls="ws-type" aria-selected="<?= $code === '' ? 'false' : 'true' ?>" class="<?= $code === '' ? '' : 'on' ?>" data-ws-typetab>Type ID</button></div>
<div class="v2-rest" role="tabpanel" id="ws-cam"<?= $code === '' ? '' : ' hidden' ?>><?= sl_wmFinder('Tap to start the camera') ?></div>
<div class="v2-rest" role="tabpanel" id="ws-type"<?= $code === '' ? ' hidden' : '' ?>><?= sl_wmType('Parcel, locker or carrier number', 'Find', $code) ?></div>
<div class="wp-hits" data-ws-hits aria-live="polite"></div>
<div class="v2-rest" data-ws-hide data-ws-miss hidden>
<div class="mx-ban bad"><i class="ic ic-sm i-alert" aria-hidden="true"></i><span data-ws-misstext>No parcel has this label</span></div>
<div class="mx-btns"><?php if ($d['intake']): ?><a class="mx-btn" href="<?= h(sl_route('PackageIntake')) ?>" data-ws-intake>Add it to intake</a><?php endif; ?><button type="button" class="mx-btn sec" data-ws-totype>Type the ID</button></div>
</div>
<?= sl_mxSec('What are you doing?') ?>
<section class="mx-act wp-5" role="group" aria-label="What the scan does"><?php foreach ($jobs as [$k, $i, $l, $t, $u]): ?><button type="button" data-ws-job="<?= $k ?>" data-text="<?= h($t) ?>" data-href="<?= h($u) ?>" aria-pressed="<?= $k === 'find' ? 'true' : 'false' ?>"><span><i class="ic i-<?= $i ?>" aria-hidden="true"></i></span><small><?= $l ?></small></button><?php endforeach; ?></section>
<p class="mx-note" data-ws-jobtext aria-live="polite">See what the parcel is and what you can do with it.</p>
<div class="mx-btns" data-ws-hide data-ws-jobgo hidden><a class="mx-btn sec" href="#">Open</a></div>
<?php if ($d['receive']):
    $o = '<option value="">No bay yet</option>';
    foreach ($d['bays'] as $b) $o .= '<option>' . h($b) . '</option>';
    sl_phoneSheet('recv', 'Receive into the warehouse', '<form class="v2-shb e-form" data-ws-recv><input type="hidden" name="op" value="receive"><input type="hidden" name="tracking" value=""><p class="mx-note"><b data-ws-recvid></b> becomes “In warehouse”. The customer is not messaged.</p>' . sl_eSel('Bay', 'bay', $o) . '<div class="mx-btns"><button type="submit" class="mx-btn">Receive it</button><button type="button" class="mx-btn sec" data-sheet-close>Not now</button></div></form>');
endif; ?>
<?php endif; ?>
</main>
